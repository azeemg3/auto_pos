<?php
/**
 * Server-side DataTables list for stock (stockList).
 * Remaining qty = opening + purchased - sold + returned by customers; value = remaining qty x average purchase rate.
 * Search box: product name.
 */
require_once '../inc.func.php';
require_once '../php_classes/DataTableHelper.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$dt = dt_request([
    1 => 'p.product_name',
    3 => 'rem_qty',
    4 => 'stock_value',
], 'p.product_id DESC');

if (empty($_SESSION['sessionId'])) {
    http_response_code(401);
    dt_output($dt, 0, 0, [], 'Your session has expired. Please log in again.');
}

$db = $cm->db();
$h  = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };

$countSql = 'SELECT COUNT(DISTINCT p.product_id) FROM products p INNER JOIN opening_stock os ON p.product_id = os.product_id';
$total    = dt_scalar($db, $countSql);

$where = ''; $types = ''; $params = [];
if ($dt['search'] !== '') {
    $where = ' WHERE p.product_name LIKE ?';
    $types = 's'; $params[] = dt_like($dt['search']);
}
$filtered = $where === '' ? $total : dt_scalar($db, $countSql . $where, $types, $params);

$sql = "SELECT
    p.product_id,
    p.product_name,
    COALESCE(os.qty, 0)
      + COALESCE(SUM(CASE WHEN sd.pi_id > 0 THEN sd.qty ELSE 0 END), 0)
      - COALESCE(SUM(CASE WHEN sd.si_id > 0 THEN sd.qty ELSE 0 END), 0)
      + COALESCE(SUM(CASE WHEN sd.type = 'r' THEN sd.qty ELSE 0 END), 0)
      - COALESCE(SUM(CASE WHEN sd.type = 'v' THEN sd.qty ELSE 0 END), 0) AS rem_qty,
    COALESCE(AVG(CASE WHEN sd.pi_id > 0 THEN sd.rate ELSE NULL END), 0) AS avg_purchase_rate,
    (COALESCE(os.qty, 0)
      + COALESCE(SUM(CASE WHEN sd.pi_id > 0 THEN sd.qty ELSE 0 END), 0)
      - COALESCE(SUM(CASE WHEN sd.si_id > 0 THEN sd.qty ELSE 0 END), 0)
      + COALESCE(SUM(CASE WHEN sd.type = 'r' THEN sd.qty ELSE 0 END), 0)
      - COALESCE(SUM(CASE WHEN sd.type = 'v' THEN sd.qty ELSE 0 END), 0))
      * COALESCE(AVG(CASE WHEN sd.pi_id > 0 THEN sd.rate ELSE NULL END), 0) AS stock_value
FROM products p
INNER JOIN opening_stock os ON p.product_id = os.product_id
LEFT JOIN stock_details sd ON p.product_id = sd.product_id
{$where}
GROUP BY p.product_id, p.product_name, os.qty
ORDER BY {$dt['order']}, p.product_id DESC
LIMIT ?, ?";
$res = dt_query($db, $sql, $types . 'ii', array_merge($params, [$dt['start'], $dt['length']]));

$data = []; $n = $dt['start'];
while ($row = $res->fetch_assoc()) {
    $data[] = [
        ++$n,
        $h($row['product_name']),
        'N/A',
        $h($cm->qty_fmt($row['rem_qty'])),
        number_format((float) $row['stock_value'], 2),
    ];
}
dt_output($dt, $total, $filtered, $data);
