<?php
/**
 * Server-side DataTables list of returns, for sale_returns.php and purchase_returns.php.
 * POST: DataTables params + kind (sale | purchase) + df, dt (return date range, dd-mm-yyyy, both optional).
 * Search box: return number, invoice number, customer / vendor name or notes.
 * Also returns sums of the matching returns: sumQty, sumNet, sumRefund.
 */
require_once '../inc.func.php';
require_once '../php_classes/DataTableHelper.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$sale = (isset($_POST['kind']) ? $_POST['kind'] : '') !== 'purchase';
// Per kind: return table, its id, invoice id, party column, stock link column and stock type.
$K = $sale
    ? ['tbl' => 'sale_return',     'id' => 'sr_id', 'inv' => 's_id', 'party' => 'client_id', 'link' => 'sr_id', 'type' => 'r',
       'page' => 'sale_return',     'print' => 'print_inv_a4', 'undo' => 'saleRet']
    : ['tbl' => 'purchase_return', 'id' => 'pr_id', 'inv' => 'p_id', 'party' => 'vendor_id', 'link' => 'pr_id', 'type' => 'v',
       'page' => 'purchase_return', 'print' => 'print_purInv', 'undo' => 'purRet'];

$dt = dt_request([
    0 => "r.{$K['id']}",
    1 => "STR_TO_DATE(r.return_date, '%d-%m-%Y')",
    2 => "r.{$K['inv']}",
    3 => 't.trans_acc_name',
    5 => 'r.net_total',
    6 => 'r.refund',
], "r.{$K['id']} DESC");

if (empty($_SESSION['sessionId'])) {
    http_response_code(401);
    dt_output($dt, 0, 0, [], 'Your session has expired. Please log in again.');
}
if (!($sale ? $cm->has_sale_returns() : $cm->has_purchase_returns())) {
    dt_output($dt, 0, 0, [], 'Returns are not set up on this server yet. Ask your developer to run migrations/'
        . ($sale ? '2026_12_12_sale_returns.sql' : '2026_12_15_purchase_returns.sql') . ' on the database.');
}

$db = $cm->db();
$db->set_charset('utf8mb4');
$h  = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$from = " FROM {$K['tbl']} r LEFT JOIN trans_acc t ON t.trans_acc_id = r.{$K['party']}";

// Date range (counts toward recordsTotal so "filtered from" stays about the search box).
$where = []; $types = ''; $params = [];
foreach (['df' => '>=', 'dt' => '<='] as $k => $op) {
    $v = isset($_POST[$k]) ? trim($_POST[$k]) : '';
    if ($v !== '') {
        $where[] = "STR_TO_DATE(r.return_date, '%d-%m-%Y') $op STR_TO_DATE(?, '%d-%m-%Y')";
        $types .= 's'; $params[] = $v;
    }
}
$baseSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$total   = dt_scalar($db, "SELECT COUNT(*) FROM {$K['tbl']} r" . $baseSql, $types, $params);

if ($dt['search'] !== '') {
    $like = dt_like($dt['search']);
    if (ctype_digit($dt['search'])) {
        $where[] = "(r.{$K['id']} = ? OR r.{$K['inv']} = ? OR t.trans_acc_name LIKE ?)";
        $types .= 'iis'; array_push($params, (int) $dt['search'], (int) $dt['search'], $like);
    } else {
        $where[] = '(t.trans_acc_name LIKE ? OR r.notes LIKE ?)';
        $types .= 'ss'; array_push($params, $like, $like);
    }
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$qtySql   = "(SELECT COALESCE(SUM(sd.qty), 0) FROM stock_details sd WHERE sd.{$K['link']} = r.{$K['id']} AND sd.type = '{$K['type']}')";
$agg = dt_query($db, "SELECT COUNT(*), COALESCE(SUM(r.net_total), 0), COALESCE(SUM(r.refund), 0), COALESCE(SUM($qtySql), 0)"
                   . $from . $whereSql, $types, $params)->fetch_row();
$filtered = (int) $agg[0];

$sql = "SELECT r.{$K['id']} id, r.{$K['inv']} inv, r.return_date, r.net_total, r.refund, r.notes, t.trans_acc_name party,
               u.name user_name, $qtySql qty"
     . $from . ' LEFT JOIN user u ON u.id = r.userId' . $whereSql
     . ' ORDER BY ' . $dt['order'] . ", r.{$K['id']} DESC LIMIT ?, ?";
$res = dt_query($db, $sql, $types . 'ii', array_merge($params, [$dt['start'], $dt['length']]));

$data = [];
while ($row = $res->fetch_assoc()) {
    $id = (int) $row['id']; $inv = (int) $row['inv'];
    $data[] = [
        'DT_RowId' => 'ret' . $id,
        '<b>#' . $h($cm->serial($id)) . '</b>',
        $h($row['return_date']),
        '<a href="' . $K['page'] . '?id=' . $inv . '">#' . $h($cm->serial($inv)) . '</a>',
        $h($row['party']) . ($row['notes'] !== null && $row['notes'] !== '' ? '<br><small class="text-muted">' . $h($row['notes']) . '</small>' : ''),
        $cm->qty_fmt($row['qty']),
        $h($cm->show_bal_format($row['net_total'])),
        (float) $row['refund'] > 0 ? $h($cm->show_bal_format($row['refund'])) : '<span class="text-muted">0</span>',
        $h($row['user_name']),
        $cm->action_menu([
            ['label' => 'Open return page', 'icon' => 'fa-folder-open-o', 'href' => $K['page'] . '?id=' . $inv],
            ['label' => 'Print original invoice', 'icon' => 'fa-print', 'href' => $K['print'] . '?invId=' . $inv, 'target' => '_blank'],
            ['label' => 'Undo this return', 'icon' => 'fa-trash-o', 'onclick' => "undo_return($id)", 'danger' => true, 'divider' => true],
        ]),
    ];
}
dt_output($dt, $total, $filtered, $data, null, [
    'sumQty'    => (int) $agg[3],
    'sumNet'    => $cm->show_bal_format($agg[1]),
    'sumRefund' => $cm->show_bal_format($agg[2]),
]);
