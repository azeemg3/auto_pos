<?php
/**
 * Server-side DataTables list for sale invoices (invList).
 * POST: DataTables params + df (single sale date, dd-mm-yyyy).
 * Search box: invoice number or client name.
 */
require_once '../inc.func.php';
require_once '../php_classes/DataTableHelper.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$dt = dt_request([
    0 => 's.s_id',
    1 => "STR_TO_DATE(s.sale_date, '%d-%m-%Y')",
    2 => 't.trans_acc_name',
    3 => 's.net_total',
], 's.s_id DESC');

if (empty($_SESSION['sessionId'])) {
    http_response_code(401);
    dt_output($dt, 0, 0, [], 'Your session has expired. Please log in again.');
}

$db   = $cm->db();
$h    = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$from = ' FROM sale_invoice s LEFT JOIN trans_acc t ON t.trans_acc_id = s.client_id';

// Date filter (counts toward recordsTotal so the "filtered from" text stays about the search box).
$where = []; $types = ''; $params = [];
$df = isset($_POST['df']) ? trim($_POST['df']) : '';
if ($df !== '') {
    $where[] = "STR_TO_DATE(s.sale_date, '%d-%m-%Y') = STR_TO_DATE(?, '%d-%m-%Y')";
    $types .= 's'; $params[] = $df;
}
$baseSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$total   = dt_scalar($db, 'SELECT COUNT(*) FROM sale_invoice s' . $baseSql, $types, $params);

if ($dt['search'] !== '') {
    $like = dt_like($dt['search']);
    if (ctype_digit($dt['search'])) {
        $where[] = '(s.s_id = ? OR t.trans_acc_name LIKE ?)';
        $types .= 'is'; array_push($params, (int) $dt['search'], $like);
    } else {
        $where[] = 't.trans_acc_name LIKE ?';
        $types .= 's'; $params[] = $like;
    }
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$filtered = $dt['search'] === '' ? $total : dt_scalar($db, 'SELECT COUNT(*)' . $from . $whereSql, $types, $params);

$sql = 'SELECT s.s_id, s.sale_date, s.net_total, t.trans_acc_name' . $from . $whereSql
     . ' ORDER BY ' . $dt['order'] . ', s.s_id DESC LIMIT ?, ?';
$res = dt_query($db, $sql, $types . 'ii', array_merge($params, [$dt['start'], $dt['length']]));

$data = [];
while ($row = $res->fetch_assoc()) {
    $id = (int) $row['s_id'];
    $data[] = [
        'DT_RowId' => (string) $id, // del_rec() finds the row by this id
        $h($cm->serial($id)),
        $h($row['sale_date']),
        $h($row['trans_acc_name']),
        $h($cm->show_bal_format($row['net_total'])),
        '<a class="btn btn-app" target="_blank" title="A4 invoice" href="print_inv_a4?invId=' . $id . '"><i class="fa fa-print"></i></a>'
      . '<a class="btn btn-app" target="_blank" title="Share on WhatsApp" style="color:#25d366" href="print_inv_a4?invId=' . $id . '&share=1"><i class="fa fa-whatsapp"></i></a>'
      . '<a class="btn btn-app" href="javascript:void(0)" title="View" onClick="sale_invoice_view(' . $id . ')"><i class="fa fa-eye"></i></a>'
      . '<a class="btn btn-app" title="Edit" href="edit_si?id=' . $id . '"><i class="fa fa-edit"></i></a>'
      . '<a class="btn btn-app" href="javascript:void(0)" title="Delete" onclick="del_rec(\'' . $id . '\', \'saleInv\',\'\')"><i class="fa fa-remove"></i></a>',
    ];
}
dt_output($dt, $total, $filtered, $data);
