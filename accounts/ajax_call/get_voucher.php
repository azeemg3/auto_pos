<?php
/**
 * Load one voucher (trans_code) for the edit modal on the Transactions / voucher pages.
 * GET: trans_code. Returns JSON { ok, trans_code, trans_date, vt, from:{id,name}, to:{id,name}, amount, narration }
 * or { ok:false, error }. Only two-sided vouchers (one approved CR row + one approved DR row) can be edited.
 */
require_once '../../inc.func.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

$fail = function ($msg, $code = 200) { http_response_code($code); echo json_encode(['ok' => false, 'error' => $msg]); exit; };
if (empty($_SESSION['sessionId'])) $fail('Your session has expired. Please log in again.', 401);

$code = isset($_GET['trans_code']) ? (int) $_GET['trans_code'] : 0;
if ($code <= 0) $fail('Voucher not found.');

$db = $cm->db();
$st = $db->prepare("SELECT t.dr_cr, t.trans_date, t.vt, t.amount, t.narration, t.trans_acc_id, a.trans_acc_name
                    FROM trans t LEFT JOIN trans_acc a ON a.trans_acc_id = t.trans_acc_id
                    WHERE t.trans_code = ? AND t.status = 'approved' ORDER BY t.trans_id");
$st->bind_param('i', $code);
$st->execute();
$res = $st->get_result();
$rows = ['cr' => [], 'dr' => []];
while ($r = $res->fetch_assoc()) { if (isset($rows[$r['dr_cr']])) $rows[$r['dr_cr']][] = $r; }

if (count($rows['cr']) !== 1 || count($rows['dr']) !== 1) $fail('This voucher cannot be edited here.');
$cr = $rows['cr'][0]; $dr = $rows['dr'][0];
if (in_array($cr['vt'], ['SV', 'P_V', 'SR'], true)) $fail('Sale / purchase vouchers are edited from their invoice.');

// The save adds "-To:<debit account>" to the narration; show the user only their own text.
$narr = (string) $cr['narration'];
$suffix = '-To:' . $dr['trans_acc_name'];
if ($dr['trans_acc_name'] !== null && substr($narr, -strlen($suffix)) === $suffix) $narr = substr($narr, 0, -strlen($suffix));

echo json_encode([
    'ok'         => true,
    'trans_code' => $code,
    'serial'     => $cm->serial((string) $code),
    'trans_date' => $cr['trans_date'],
    'vt'         => $cr['vt'],
    'from'       => ['id' => (int) $cr['trans_acc_id'], 'name' => (string) $cr['trans_acc_name']],
    'to'         => ['id' => (int) $dr['trans_acc_id'], 'name' => (string) $dr['trans_acc_name']],
    'amount'     => $cr['amount'],
    'narration'  => $narr,
]);
