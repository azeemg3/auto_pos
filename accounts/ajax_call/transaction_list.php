<?php
/**
 * Server-side DataTables list for the Transactions page: one row per voucher (trans_code).
 * POST: DataTables params + df / dt (dd-mm-yyyy) + trans_acc (account id).
 * Same rules as the old get_transaction.php: without an account filter, only approved
 * vouchers that are not sale (SV) or purchase (P_V) vouchers are listed.
 */
require_once '../../inc.func.php';
require_once '../../php_classes/DataTableHelper.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$dt = dt_request([
    0 => 't.trans_code',
    1 => "STR_TO_DATE(t.trans_date, '%d-%m-%Y')",
    2 => 'a.trans_acc_name',
    3 => 't.narration',
    4 => 't.amount',
], 't.trans_code DESC');

if (empty($_SESSION['sessionId'])) {
    http_response_code(401);
    dt_output($dt, 0, 0, [], 'Your session has expired. Please log in again.');
}

$db = $cm->db();
$h  = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };

// ---- filters from the search form (applied inside the per-voucher subquery) ----
$fw = []; $ft = ''; $fp = [];
$df = isset($_POST['df']) ? trim($_POST['df']) : '';
$to = isset($_POST['dt']) ? trim($_POST['dt']) : '';
if ($df !== '') { $fw[] = "STR_TO_DATE(trans_date, '%d-%m-%Y') >= STR_TO_DATE(?, '%d-%m-%Y')"; $ft .= 's'; $fp[] = $df; }
if ($to !== '') { $fw[] = "STR_TO_DATE(trans_date, '%d-%m-%Y') <= STR_TO_DATE(?, '%d-%m-%Y')"; $ft .= 's'; $fp[] = $to; }
$acc = isset($_POST['trans_acc']) ? (int) $_POST['trans_acc'] : 0;
if ($acc > 0) {
    $fw[] = 'trans_acc_id = ?'; $ft .= 'i'; $fp[] = $acc;
} else {
    $fw[] = "status = 'approved' AND vt <> 'SV' AND vt <> 'P_V'";
}
// Voucher pages (Receipt / Payment / Journal) only list their own voucher type.
$vt = isset($_POST['vt']) ? strtoupper(trim($_POST['vt'])) : '';
if (in_array($vt, ['RV', 'PV', 'JV'], true)) { $fw[] = 'vt = ?'; $ft .= 's'; $fp[] = $vt; }

// One representative row per voucher (the first entry of the voucher that matches the filters).
$from = ' FROM trans t
          JOIN (SELECT MIN(trans_id) AS id FROM trans WHERE ' . implode(' AND ', $fw) . ' GROUP BY trans_code) g ON g.id = t.trans_id
          LEFT JOIN trans_acc a ON a.trans_acc_id = t.trans_acc_id';

$total = dt_scalar($db, 'SELECT COUNT(*)' . $from, $ft, $fp);

$sw = ''; $st = $ft; $sp = $fp;
if ($dt['search'] !== '') {
    $sw = ' WHERE (a.trans_acc_name LIKE ? OR t.narration LIKE ? OR t.trans_date LIKE ? OR t.trans_code LIKE ? OR t.amount LIKE ?)';
    $like = dt_like($dt['search']);
    $st .= 'sssss';
    array_push($sp, $like, $like, $like, $like, $like);
}
$filtered = $sw === '' ? $total : dt_scalar($db, 'SELECT COUNT(*)' . $from . $sw, $st, $sp);

$sql = 'SELECT t.trans_code, t.trans_date, t.narration, t.amount, a.trans_acc_name' . $from . $sw
     . ' ORDER BY ' . $dt['order'] . ', t.trans_id DESC LIMIT ?, ?';
$res = dt_query($db, $sql, $st . 'ii', array_merge($sp, [$dt['start'], $dt['length']]));

$data = [];
while ($row = $res->fetch_assoc()) {
    $code = (string) $row['trans_code'];
    $data[] = [
        'DT_RowId' => $code,  // del_rec() removes the row by this id
        $h($cm->serial($code)),
        $h($row['trans_date']),
        $h($row['trans_acc_name']),
        $h($row['narration']),
        $h($cm->show_bal_format($row['amount'])),
        $cm->action_menu([
            ['label' => 'Edit transaction',   'icon' => 'fa-edit',    'onclick' => "edit_transaction('" . $code . "')"],
            ['label' => 'Cancel transaction', 'icon' => 'fa-trash-o', 'onclick' => "del_rec('" . $code . "', 'trans', '../')", 'danger' => true, 'divider' => true],
        ]),
    ];
}
dt_output($dt, $total, $filtered, $data);
