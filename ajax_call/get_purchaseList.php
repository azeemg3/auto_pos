<?php
/**
 * Server-side DataTables list for purchase invoices (purchaseList).
 * POST: DataTables params + df (single purchase date, dd-mm-yyyy).
 * Search box: invoice number or vendor name. Also returns sumTotal: net total of all matching invoices.
 */
require_once '../inc.func.php';
require_once '../php_classes/DataTableHelper.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$dt = dt_request([
    0 => 'p.p_id',
    1 => "STR_TO_DATE(p.purchase_date, '%d-%m-%Y')",
    2 => 't.trans_acc_name',
    3 => 'p.net_total',
], 'p.p_id DESC');

if (empty($_SESSION['sessionId'])) {
    http_response_code(401);
    dt_output($dt, 0, 0, [], 'Your session has expired. Please log in again.');
}

$db   = $cm->db();
$hasReturns = $cm->has_purchase_returns(); // purchase returns need migrations/2026_12_15_purchase_returns.sql
$h    = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$from = ' FROM purchase_invoice p LEFT JOIN trans_acc t ON t.trans_acc_id = p.vendor_id';

$where = []; $types = ''; $params = [];
$df = isset($_POST['df']) ? trim($_POST['df']) : '';
if ($df !== '') {
    $where[] = "STR_TO_DATE(p.purchase_date, '%d-%m-%Y') = STR_TO_DATE(?, '%d-%m-%Y')";
    $types .= 's'; $params[] = $df;
}
$baseSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$total   = dt_scalar($db, 'SELECT COUNT(*) FROM purchase_invoice p' . $baseSql, $types, $params);

if ($dt['search'] !== '') {
    $like = dt_like($dt['search']);
    if (ctype_digit($dt['search'])) {
        $where[] = '(p.p_id = ? OR t.trans_acc_name LIKE ?)';
        $types .= 'is'; array_push($params, (int) $dt['search'], $like);
    } else {
        $where[] = 't.trans_acc_name LIKE ?';
        $types .= 's'; $params[] = $like;
    }
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$agg      = dt_query($db, 'SELECT COUNT(*), COALESCE(SUM(p.net_total), 0)' . $from . $whereSql, $types, $params)->fetch_row();
$filtered = (int) $agg[0];

$sql = 'SELECT p.p_id, p.purchase_date, p.net_total, t.trans_acc_name' . $from . $whereSql
     . ' ORDER BY ' . $dt['order'] . ', p.p_id DESC LIMIT ?, ?';
$res = dt_query($db, $sql, $types . 'ii', array_merge($params, [$dt['start'], $dt['length']]));

$data = [];
while ($row = $res->fetch_assoc()) {
    $id = (int) $row['p_id'];
    $data[] = [
        'DT_RowId' => (string) $id, // del_rec() finds the row by this id
        $id,
        $h($row['purchase_date']),
        $h($row['trans_acc_name']),
        $h($cm->show_bal_format($row['net_total'])),
        $cm->action_menu([
            ['label' => 'View items',     'icon' => 'fa-eye',     'onclick' => "purchase_invoice_view($id)"],
            ['label' => 'Print invoice',  'icon' => 'fa-print',   'href' => "print_purInv?invId=$id", 'target' => '_blank'],
            ['label' => 'Edit invoice',   'icon' => 'fa-edit',    'href' => "edit_pi?id=$id", 'divider' => true],
            $hasReturns ? ['label' => 'Return items to vendor', 'icon' => 'fa-reply', 'href' => "purchase_return?id=$id", 'color' => '#ea580c'] : null,
            ['label' => 'Delete invoice', 'icon' => 'fa-trash-o', 'onclick' => "del_rec('$id', 'purInv', '')", 'danger' => true, 'divider' => true],
        ]),
    ];
}
dt_output($dt, $total, $filtered, $data, null, ['sumTotal' => $cm->show_bal_format($agg[1])]);
