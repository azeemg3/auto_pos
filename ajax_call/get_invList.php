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
// Show the real reason instead of a blank "500 Internal Server Error" if a query fails.
set_exception_handler(function ($e) use ($dt) {
    error_log('get_invList: ' . $e->getMessage());
    http_response_code(500);
    dt_output($dt, 0, 0, [], 'Could not load invoices: ' . $e->getMessage());
});
// sale_return comes from migrations/2026_12_12_sale_returns.sql; until it is run, list invoices without returns.
$hasReturns = (bool) $db->query("SHOW TABLES LIKE 'sale_return'")->num_rows;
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

$sql = 'SELECT s.s_id, s.sale_date, s.net_total, s.receive, t.trans_acc_name,'
     . ($hasReturns
        ? ' (SELECT SUM(r.net_total) FROM sale_return r WHERE r.s_id = s.s_id) returned,'
        . ' (SELECT SUM(r.refund) FROM sale_return r WHERE r.s_id = s.s_id) refunded'
        : ' 0 returned, 0 refunded') . $from . $whereSql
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
        $h($cm->show_bal_format($row['net_total']))
          . ($row['returned'] > 0 ? '<br><small style="color:#c2410c;font-weight:600" title="Value of items returned on this invoice">Returned: ' . $h($cm->show_bal_format($row['returned'])) . '</small>' : ''),
        $cm->action_menu([
            // still owed = total - received - (returns - cash refunded on returns); same rule as ajax_call/receive_payment.php
            ($row['net_total'] - $row['receive'] - ($row['returned'] - $row['refunded']) > 0.004
                ? ['label' => 'Receive payment', 'icon' => 'fa-money', 'onclick' => "receive_payment($id)", 'color' => '#16a34a']
                : null),
            ['label' => 'Print invoice',     'icon' => 'fa-print',    'href' => "print_inv_a4?invId=$id", 'target' => '_blank'],
            ['label' => 'Send on WhatsApp',  'icon' => 'fa-whatsapp', 'href' => "print_inv_a4?invId=$id&share=1", 'target' => '_blank', 'color' => '#25d366'],
            ['label' => 'Edit invoice',      'icon' => 'fa-edit',     'href' => "edit_si?id=$id", 'divider' => true],
            $hasReturns ? ['label' => 'Return items', 'icon' => 'fa-undo', 'href' => "sale_return?id=$id", 'color' => '#ea580c'] : null,
            ['label' => 'Delete invoice',    'icon' => 'fa-trash-o',  'onclick' => "del_rec('$id', 'saleInv', '')", 'danger' => true, 'divider' => true],
        ]),
    ];
}
dt_output($dt, $total, $filtered, $data);
