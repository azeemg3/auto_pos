<?php
/**
 * Sale return API (JSON). Used by sale_return.php.
 *   GET  action=load &s_id=      -> invoice, its items with sold / returned / returnable qty, past returns
 *   POST action=save              -> s_id, return_date (dd-mm-yyyy), refund, notes,
 *                                    items[n][product_id], items[n][rate], items[n][qty]
 *
 * A return:
 *   - puts the items back in stock (stock_details rows, type = 'r', si_id = 0, sr_id = return id)
 *   - credits the customer with the returned value (trans vt 'SR'); the invoice's discount / tax is
 *     applied proportionally, so returning everything credits exactly the invoice net total
 *   - if cash is handed back, debits the customer with the refund (trans vt 'SRP')
 * Undo a return with del_rec?type=saleRet&id=<sr_id>.
 */
require_once '../inc.func.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

function out($d, $code = 200) { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
if (empty($_SESSION['sessionId'])) out(['ok' => false, 'msg' => 'Your session has expired. Please log in again.'], 401);

if (!$cm->has_sale_returns()) out(['ok' => false, 'msg' => 'Sale returns are not set up on this server yet. Ask your developer to run migrations/2026_12_12_sale_returns.sql on the database.'], 503);

$uid = (int) $_SESSION['sessionId'];
$db  = $cm->db();
$db->set_charset('utf8mb4');

function q($db, $sql, $types = '', $params = []) {
    $st = $db->prepare($sql);
    if (!$st) throw new RuntimeException($db->error);
    if ($params) $st->bind_param($types, ...$params);
    $st->execute();
    return $st;
}
function rows($db, $sql, $types = '', $params = []) { return q($db, $sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC); }
function one($db, $sql, $types = '', $params = []) { $r = rows($db, $sql, $types, $params); return $r ? $r[0] : null; }
function key_of($pid, $rate) { return (int) $pid . '|' . number_format((float) $rate, 2, '.', ''); }

/**
 * Invoice + items grouped by product and rate, with what has already been returned.
 * Returns null if the invoice does not exist.
 */
function invoice_state($db, $sId) {
    $inv = one($db, "SELECT s.s_id, s.client_id, s.sale_date, s.sub_total, s.discount, s.gst, s.net_total, s.receive,
                            t.trans_acc_name client_name
                     FROM sale_invoice s LEFT JOIN trans_acc t ON t.trans_acc_id = s.client_id
                     WHERE s.s_id = ?", 'i', [$sId]);
    if (!$inv) return null;

    $sold = rows($db, "SELECT sd.product_id, sd.rate, SUM(sd.qty) qty, SUM(sd.total) total, MAX(sd.p_rate) p_rate,
                              MAX(sd.batch) batch, p.product_name, p.product_name_ur, p.unit
                       FROM stock_details sd LEFT JOIN products p ON p.product_id = sd.product_id
                       WHERE sd.si_id = ? AND sd.type = 's'
                       GROUP BY sd.product_id, sd.rate, p.product_name, p.product_name_ur, p.unit
                       ORDER BY MIN(sd.id)", 'i', [$sId]);

    $ret = [];
    foreach (rows($db, "SELECT sd.product_id, sd.rate, SUM(sd.qty) qty
                        FROM stock_details sd JOIN sale_return r ON r.sr_id = sd.sr_id
                        WHERE r.s_id = ? AND sd.type = 'r'
                        GROUP BY sd.product_id, sd.rate", 'i', [$sId]) as $r) {
        $ret[key_of($r['product_id'], $r['rate'])] = round((float) $r['qty'], 3);
    }

    $linesTotal = 0; $items = [];
    foreach ($sold as $s) {
        $k = key_of($s['product_id'], $s['rate']);
        $returned = isset($ret[$k]) ? $ret[$k] : 0;
        $linesTotal += (float) $s['total'];
        $items[] = [
            'product_id' => (int) $s['product_id'],
            'name'       => $s['product_name'] !== null ? $s['product_name'] : ('Product #' . $s['product_id']),
            'ur'         => $s['product_name_ur'],
            'unit'       => $s['unit'],
            'rate'       => (float) $s['rate'],
            'p_rate'     => (float) $s['p_rate'],
            'batch'      => (string) $s['batch'],
            'sold'       => round((float) $s['qty'], 3),
            'returned'   => $returned,
            'returnable' => max(0, round((float) $s['qty'] - $returned, 3)),
        ];
    }
    // Invoice-level discount / tax spread over the items: credit = items value x factor.
    $factor = $linesTotal > 0 ? (float) $inv['net_total'] / $linesTotal : 1.0;

    $returns = rows($db, "SELECT r.sr_id, r.return_date, r.sub_total, r.net_total, r.refund, r.notes, u.name user_name,
                                 (SELECT SUM(qty) FROM stock_details WHERE sr_id = r.sr_id AND type = 'r') qty
                          FROM sale_return r LEFT JOIN user u ON u.id = r.userId
                          WHERE r.s_id = ? ORDER BY r.sr_id DESC", 'i', [$sId]);

    return ['invoice' => $inv, 'items' => $items, 'factor' => $factor, 'returns' => $returns];
}

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
$sId    = (int) (isset($_REQUEST['s_id']) ? $_REQUEST['s_id'] : 0);
if ($sId <= 0) out(['ok' => false, 'msg' => 'Invoice number is missing.'], 400);

try {
    if ($action === 'load') {
        $state = invoice_state($db, $sId);
        if (!$state) out(['ok' => false, 'msg' => 'Invoice #' . $sId . ' was not found. It may have been deleted.'], 404);
        out(['ok' => true] + $state);
    }

    if ($action !== 'save' || $_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok' => false, 'msg' => 'Unknown action.'], 400);

    $date = trim(isset($_POST['return_date']) ? $_POST['return_date'] : '');
    $d = DateTime::createFromFormat('d-m-Y', $date);
    if (!$d || $d->format('d-m-Y') !== $date) out(['ok' => false, 'msg' => 'Please enter the return date as dd-mm-yyyy.'], 422);

    $refund = round((float) (isset($_POST['refund']) ? $_POST['refund'] : 0), 2);
    if ($refund < 0) out(['ok' => false, 'msg' => 'Cash refund cannot be negative.'], 422);
    $notes = trim(isset($_POST['notes']) ? (string) $_POST['notes'] : '');
    if (mb_strlen($notes) > 1000) $notes = mb_substr($notes, 0, 1000);

    $want = [];
    foreach ((isset($_POST['items']) && is_array($_POST['items']) ? $_POST['items'] : []) as $it) {
        $qty = isset($it['qty']) ? round((float) str_replace(',', '', (string) $it['qty']), 3) : 0;   // decimal qty allowed (2.5)
        if ($qty <= 0) continue;
        $k = key_of(isset($it['product_id']) ? $it['product_id'] : 0, isset($it['rate']) ? $it['rate'] : 0);
        $want[$k] = round((isset($want[$k]) ? $want[$k] : 0) + $qty, 3);
    }
    if (!$want) out(['ok' => false, 'msg' => 'Enter a return quantity for at least one item.'], 422);

    $db->begin_transaction();
    // Lock this invoice so two people cannot return the same items at the same time.
    q($db, 'SELECT s_id FROM sale_invoice WHERE s_id = ? FOR UPDATE', 'i', [$sId]);
    $state = invoice_state($db, $sId);
    if (!$state) { $db->rollback(); out(['ok' => false, 'msg' => 'Invoice #' . $sId . ' was not found. It may have been deleted.'], 404); }

    $byKey = [];
    foreach ($state['items'] as $it) $byKey[key_of($it['product_id'], $it['rate'])] = $it;

    $lines = []; $sub = 0;
    foreach ($want as $k => $qty) {
        if (!isset($byKey[$k])) { $db->rollback(); out(['ok' => false, 'msg' => 'One of the items is not on this invoice. Reload the page and try again.'], 422); }
        $it = $byKey[$k];
        if ($qty > $it['returnable'] + 0.0005) {
            $db->rollback();
            out(['ok' => false, 'msg' => '"' . $it['name'] . '": only ' . $it['returnable'] . ' can be returned (sold ' . $it['sold'] . ', already returned ' . $it['returned'] . ').'], 422);
        }
        $total = round($qty * $it['rate'], 2);
        $sub += $total;
        $lines[] = $it + ['qty' => $qty, 'total' => $total];
    }
    $net = round($sub * $state['factor'], 2);
    if ($refund > $net) { $db->rollback(); out(['ok' => false, 'msg' => 'Cash refund (' . number_format($refund, 2) . ') cannot be more than the return value (' . number_format($net, 2) . ').'], 422); }

    $inv  = $state['invoice'];
    $code = (int) one($db, 'SELECT COALESCE(MAX(trans_code), 0) + 1 c FROM trans')['c'];

    q($db, 'INSERT INTO sale_return (s_id, client_id, return_date, sub_total, net_total, refund, notes, trans_code, userId, date_time)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())', 'iisdddsii',
      [$sId, (int) $inv['client_id'], $date, $sub, $net, $refund, $notes, $code, $uid]);
    $srId = (int) $db->insert_id;

    $ins = $db->prepare("INSERT INTO stock_details (product_id, batch, rate, p_rate, qty, bonus_qty, total, userId, purchase_date,
                         sale_date, date_time, type, si_id, pi_id, sr_id, trans_code)
                         VALUES (?, ?, ?, ?, ?, 0, ?, ?, '', ?, NOW(), 'r', 0, 0, ?, ?)");
    foreach ($lines as $l) {
        $ins->bind_param('isddddisii', $l['product_id'], $l['batch'], $l['rate'], $l['p_rate'], $l['qty'], $l['total'], $uid, $date, $srId, $code);
        $ins->execute();
    }

    $client = $inv['client_name'] !== null ? $inv['client_name'] : ('A/C #' . $inv['client_id']);
    $ref    = 'Return #' . $cm->serial($srId) . ' Against Invoice #' . $cm->serial($sId);
    $tr = $db->prepare("INSERT INTO trans (amount, dr_cr, trans_date, status, narration, create_date, trans_acc_id, branch_id, userId, trans_code, vt)
                        VALUES (?, ?, ?, 'approved', ?, NOW(), ?, 0, ?, ?, ?)");
    $post = function ($amount, $drCr, $narration, $vt) use ($tr, $date, $inv, $uid, $code) {
        $acc = (int) $inv['client_id'];
        $tr->bind_param('dsssiiis', $amount, $drCr, $date, $narration, $acc, $uid, $code, $vt);
        $tr->execute();
    };
    $post($net, 'cr', 'Sale Return From: ' . $client . ' ' . $ref, 'SR');
    if ($refund > 0) $post($refund, 'dr', 'Cash Refunded To: ' . $client . ' ' . $ref, 'SRP');

    $db->commit();
    out(['ok' => true, 'sr_id' => $srId, 'net_total' => $net, 'refund' => $refund,
         'msg' => 'Return #' . $cm->serial($srId) . ' saved. ' . $cm->qty_fmt(array_sum(array_column($lines, 'qty'))) . ' item(s) back in stock, '
                . number_format($net, 2) . ' credited to ' . $client . ($refund > 0 ? ', ' . number_format($refund, 2) . ' paid back in cash.' : '.')]);
} catch (Throwable $e) {
    try { $db->rollback(); } catch (Throwable $ignore) {}
    out(['ok' => false, 'msg' => 'Could not save the return: ' . $e->getMessage()], 500);
}
