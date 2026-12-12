<?php
/**
 * Server-side DataTables list for brands (brands page). Saving stays in brand_action.php.
 * Search box: brand name.
 */
require_once '../inc.func.php';
require_once '../php_classes/DataTableHelper.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$dt = dt_request([1 => 'brand_name'], 'brand_id DESC');

if (empty($_SESSION['sessionId'])) {
    http_response_code(401);
    dt_output($dt, 0, 0, [], 'Your session has expired. Please log in again.');
}

$db = $cm->db();
$h  = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };

$total = dt_scalar($db, 'SELECT COUNT(*) FROM brands');
$where = ''; $types = ''; $params = [];
if ($dt['search'] !== '') {
    $where = ' WHERE brand_name LIKE ?';
    $types = 's'; $params[] = dt_like($dt['search']);
}
$filtered = $where === '' ? $total : dt_scalar($db, 'SELECT COUNT(*) FROM brands' . $where, $types, $params);

$res = dt_query($db, 'SELECT brand_id, brand_name FROM brands' . $where . ' ORDER BY ' . $dt['order'] . ', brand_id DESC LIMIT ?, ?',
    $types . 'ii', array_merge($params, [$dt['start'], $dt['length']]));

$data = []; $n = $dt['start'];
while ($row = $res->fetch_assoc()) {
    $data[] = [
        ++$n,
        $h($row['brand_name']),
        '<a class="btn btn-default btn-sm" title="Edit" onclick="edit_brnads(' . (int) $row['brand_id'] . ')"><span class="glyphicon glyphicon-edit"></span></a>',
    ];
}
dt_output($dt, $total, $filtered, $data);
