<?php
/**
 * Server-side DataTables list for opening stock (opening_stock page). Saving stays in os_action.php.
 * POST: DataTables params + ser_product (product filter dropdown). Search box: product name.
 */
require_once '../inc.func.php';
require_once '../php_classes/DataTableHelper.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$dt = dt_request([
    1 => 'b.product_name',
    2 => 'a.rate',
    3 => 'a.qty',
], 'a.stock_id DESC');

if (empty($_SESSION['sessionId'])) {
    http_response_code(401);
    dt_output($dt, 0, 0, [], 'Your session has expired. Please log in again.');
}

$db = $cm->db();
$db->set_charset('utf8');
$h    = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$from = ' FROM opening_stock a JOIN products b ON a.product_id = b.product_id';

$where = []; $types = ''; $params = [];
if (!empty($_POST['ser_product'])) {
    $where[] = 'a.product_id = ?';
    $types .= 'i'; $params[] = (int) $_POST['ser_product'];
}
$baseSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$total   = dt_scalar($db, 'SELECT COUNT(*)' . $from . $baseSql, $types, $params);

if ($dt['search'] !== '') {
    $where[] = 'b.product_name LIKE ?';
    $types .= 's'; $params[] = dt_like($dt['search']);
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$filtered = $dt['search'] === '' ? $total : dt_scalar($db, 'SELECT COUNT(*)' . $from . $whereSql, $types, $params);

$res = dt_query($db, 'SELECT a.stock_id, a.rate, a.qty, b.product_name' . $from . $whereSql
    . ' ORDER BY ' . $dt['order'] . ', a.stock_id DESC LIMIT ?, ?', $types . 'ii', array_merge($params, [$dt['start'], $dt['length']]));

$data = []; $n = $dt['start'];
while ($row = $res->fetch_assoc()) {
    $data[] = [
        ++$n,
        $h($row['product_name']),
        $h($row['rate']),
        $h($row['qty']),
        '<a class="btn btn-default btn-sm" title="Edit" onclick="edit_opeining_stock(' . (int) $row['stock_id'] . ')"><span class="glyphicon glyphicon-edit"></span></a>',
    ];
}
dt_output($dt, $total, $filtered, $data);
