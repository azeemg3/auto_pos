<?php
/**
 * "Receive payment" popup on the Sale Invoices list.
 *
 *   GET  action=info&s_id=N            -> invoice summary + what is still owed on it
 *   POST action=save s_id, amount, acc_id (Cash/Bank account), pay_date (dd-mm-yyyy), note
 *
 * Remaining on an invoice = net_total - receive - (returns value - cash refunded on returns).
 *
 * Saving a payment:
 *   - sale_invoice.receive goes up by the amount (the invoice now shows the new received / balance);
 *   - the invoice's own "received" ledger row for the client (vt RV, CR, the invoice's trans_code) is set to
 *     the new total received, or created if the invoice had none. The invoice edit screen keeps this one
 *     row equal to sale_invoice.receive, so it is updated, not duplicated;
 *   - the Cash / Bank account is debited with a dated entry per payment (vt 'IP', same trans_code, so
 *     deleting the invoice cancels it as well).
 */
require_once '../inc.func.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

function rp_out($a, $code = 200) { http_response_code($code); echo json_encode($a); exit; }
if (empty($_SESSION['sessionId'])) rp_out(['ok' => false, 'msg' => 'Your session has expired. Please log in again.'], 401);

$db  = $cm->db();
$one = function ($sql, $types, $params) use ($db) {
    $st = $db->prepare($sql); $st->bind_param($types, ...$params); $st->execute();
    $r = $st->get_result()->fetch_assoc(); $st->close(); return $r;
};
// Invoice + amount still owed. $lock = true inside the save transaction.
$invoice = function ($sId, $lock = false) use ($one) {
    $inv = $one('SELECT s.s_id, s.client_id, s.sale_date, s.net_total, s.receive, s.trans_code, a.trans_acc_name client
                 FROM sale_invoice s LEFT JOIN trans_acc a ON a.trans_acc_id = s.client_id WHERE s.s_id = ?' . ($lock ? ' FOR UPDATE' : ''), 'i', [$sId]);
    if (!$inv) return null;
    static $hasReturns = null; // sale_return exists once migrations/2026_12_12_sale_returns.sql has run
    if ($hasReturns === null) $hasReturns = (bool) $GLOBALS['db']->query("SHOW TABLES LIKE 'sale_return'")->num_rows;
    $ret = $hasReturns ? $one('SELECT COALESCE(SUM(net_total), 0) v, COALESCE(SUM(refund), 0) r FROM sale_return WHERE s_id = ?', 'i', [$sId]) : ['v' => 0, 'r' => 0];
    $inv['returned']  = round((float) $ret['v'] - (float) $ret['r'], 2);
    $inv['remaining'] = round((float) $inv['net_total'] - (float) $inv['receive'] - $inv['returned'], 2);
    return $inv;
};
$fmt = function ($v) use ($cm) { return $cm->show_bal_format($v); };

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
$sId    = isset($_REQUEST['s_id']) ? (int) $_REQUEST['s_id'] : 0;

if ($action === 'info') {
    $inv = $invoice($sId);
    if (!$inv) rp_out(['ok' => false, 'msg' => 'Invoice not found.'], 404);
    rp_out(['ok' => true, 's_id' => (int) $inv['s_id'], 'serial' => $cm->serial($inv['s_id']), 'date' => $inv['sale_date'],
            'client' => (string) $inv['client'], 'total' => $fmt($inv['net_total']), 'received' => $fmt($inv['receive']),
            'returned' => $inv['returned'] > 0 ? $fmt($inv['returned']) : '', 'remaining' => max(0, $inv['remaining']),
            'remaining_fmt' => $fmt(max(0, $inv['remaining'])), 'today' => date('d-m-Y')]);
}

if ($action !== 'save' || $_SERVER['REQUEST_METHOD'] !== 'POST') rp_out(['ok' => false, 'msg' => 'Bad request.'], 400);

$amount = round((float) str_replace(',', '', isset($_POST['amount']) ? $_POST['amount'] : 0), 2);
$accId  = isset($_POST['acc_id']) ? (int) $_POST['acc_id'] : 0;
$date   = isset($_POST['pay_date']) ? trim($_POST['pay_date']) : '';
$note   = isset($_POST['note']) ? trim(mb_substr($_POST['note'], 0, 150)) : ''; // popup fills "Payment received from X to Y"
$d = DateTime::createFromFormat('d-m-Y', $date);
if (!$d || $d->format('d-m-Y') !== $date) rp_out(['ok' => false, 'msg' => 'Please enter a valid date (dd-mm-yyyy).'], 422);
if ($amount <= 0) rp_out(['ok' => false, 'msg' => 'Please enter the amount received.'], 422);
$acc = $one("SELECT trans_acc_name FROM trans_acc WHERE trans_acc_id = ? AND trans_acc_type IN ('Cash', 'Bank')", 'i', [$accId]);
if (!$acc) rp_out(['ok' => false, 'msg' => 'Please choose the Cash or Bank account the money went into.'], 422);

$uid = (int) $_SESSION['sessionId'];
$branch = isset($_SESSION['branch_id']) ? (int) $_SESSION['branch_id'] : 0;
$db->begin_transaction();
try {
    $inv = $invoice($sId, true);
    if (!$inv) { $db->rollback(); rp_out(['ok' => false, 'msg' => 'Invoice not found.'], 404); }
    if ($amount > $inv['remaining'] + 0.004) {
        $db->rollback();
        rp_out(['ok' => false, 'msg' => 'Amount (' . $fmt($amount) . ') is more than the remaining balance (' . $fmt(max(0, $inv['remaining'])) . ').'], 422);
    }
    $newReceive = round((float) $inv['receive'] + $amount, 2);
    $code   = (int) $inv['trans_code'];
    $client = (int) $inv['client_id'];
    $ref    = 'Against Invoice #' . $cm->serial($inv['s_id']);

    $st = $db->prepare('UPDATE sale_invoice SET receive = ? WHERE s_id = ?');
    $st->bind_param('di', $newReceive, $sId); $st->execute(); $st->close();

    // client side: the invoice's single "received" row = total received
    $cr = $one("SELECT trans_id FROM trans WHERE trans_code = ? AND dr_cr = 'cr' AND vt = 'RV' AND status = 'approved' AND trans_acc_id = ? ORDER BY trans_id LIMIT 1", 'ii', [$code, $client]);
    $ins = $db->prepare("INSERT INTO trans (amount, dr_cr, trans_date, status, narration, create_date, trans_acc_id, branch_id, userId, trans_code, vt)
                         VALUES (?, ?, ?, 'approved', ?, NOW(), ?, ?, ?, ?, ?)");
    if ($cr) {
        $st = $db->prepare('UPDATE trans SET amount = ? WHERE trans_id = ?');
        $st->bind_param('di', $newReceive, $cr['trans_id']); $st->execute(); $st->close();
    } else {
        $side = 'cr'; $vt = 'RV'; $text = 'Receive From: ' . $inv['client'] . ' ' . $ref; $tDate = $inv['sale_date'];
        $ins->bind_param('dsssiiiis', $newReceive, $side, $tDate, $text, $client, $branch, $uid, $code, $vt);
        $ins->execute();
    }
    // cash / bank side: one dated entry per payment
    $side = 'dr'; $vt = 'IP';
    $text = ($note !== '' ? $note : 'Payment received from ' . $inv['client'] . ' to ' . $acc['trans_acc_name']) . ' ' . $ref;
    $ins->bind_param('dsssiiiis', $amount, $side, $date, $text, $accId, $branch, $uid, $code, $vt);
    $ins->execute();
    $db->commit();
} catch (Throwable $e) {
    $db->rollback();
    rp_out(['ok' => false, 'msg' => 'Could not save the payment. Please try again.'], 500);
}

$left = round($inv['remaining'] - $amount, 2);
rp_out(['ok' => true, 'msg' => 'Rs ' . $fmt($amount) . ' received on Invoice #' . $cm->serial($sId) . '. '
        . ($left > 0.004 ? 'Remaining: Rs ' . $fmt($left) . '.' : 'The invoice is now fully paid.'), 'remaining' => max(0, $left)]);
