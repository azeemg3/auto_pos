<?php
/**
 * Purchase return API (JSON). Used by purchase_return.php.
 *   GET  action=load &p_id=      -> purchase invoice, its items with bought / returned / returnable qty and stock in hand, past returns
 *   POST action=save              -> p_id, return_date (dd-mm-yyyy), refund, notes,
 *                                    items[n][product_id], items[n][rate], items[n][qty]
 *
 * A purchase return:
 *   - takes the items out of stock (stock_details rows, type = 'v', pi_id = 0, pr_id = return id)
 *   - debits the vendor with the returned value (trans vt 'PR'), so we owe them less; the invoice's tax is
 *     applied proportionally, so returning everything debits exactly the invoice net total
 *   - if the vendor pays cash back, credits the vendor with that amount (trans vt 'PRC')
 * Undo a return with del_rec?type=purRet&id=<pr_id>.
 */
require_once '../inc.func.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

function out($d, $code = 200) { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
if (empty($_SESSION['sessionId'])) out(['ok' => false, 'msg' => 'Your session has expired. Please log in again.'], 401);

if (!$cm->has_purchase_returns()) out(['ok' => false, 'msg' => 'Purchase returns are not set up on this server yet. Ask your developer to run migrations/2026_12_15_purchase_returns.sql on the database.'], 503);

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

/** Stock in hand per product (same rule as ajax_call/sale_helper.php). */
function stock_of($db, array $pids) {
    if (!$pids) return [];
    $in = implode(',', array_map('intval', array_unique($pids)));
    $out = [];
    foreach (rows($db, "SELECT p.product_id,
              COALESCE((SELECT SUM(qty) FROM opening_stock WHERE product_id = p.product_id), 0)
            + COALESCE((SELECT SUM(qty) FROM stock_details WHERE product_id = p.product_id AND type = 'p'), 0)
            - COALESCE((SELECT SUM(qty + bonus_qty) FROM stock_details WHERE product_id = p.product_id AND type = 's'), 0)
            + COALESCE((SELECT SUM(qty) FROM stock_details WHERE product_id = p.product_id AND type = 'r'), 0)
            - COALESCE((SELECT SUM(qty) FROM stock_details WHERE product_id = p.product_id AND type = 'v'), 0) stock
            FROM products p WHERE p.product_id IN ($in)") as $r) {
        $out[(int) $r['product_id']] = round((float) $r['stock'], 3);
    }
    return $out;
}

/**
 * Purchase invoice + items grouped by product and rate, with what has already been returned.
 * Returns null if the invoice does not exist.
 */
function purchase_state($db, $pId) {
    $inv = one($db, "SELECT p.p_id, p.vendor_id, p.purchase_date, p.sub_total, p.gst, p.net_total, p.paid,
                            t.trans_acc_name vendor_name
                     FROM purchase_invoice p LEFT JOIN trans_acc t ON t.trans_acc_id = p.vendor_id
                     WHERE p.p_id = ?", 'i', [$pId]);
    if (!$inv) return null;

    $bought = rows($db, "SELECT sd.product_id, sd.rate, SUM(sd.qty) qty, SUM(sd.total) total,
                                p.product_name, p.product_name_ur, p.unit
                         FROM stock_details sd LEFT JOIN products p ON p.product_id = sd.product_id
                         WHERE sd.pi_id = ? AND sd.type = 'p'
                         GROUP BY sd.product_id, sd.rate, p.product_name, p.product_name_ur, p.unit
                         ORDER BY MIN(sd.id)", 'i', [$pId]);

    $ret = [];
    foreach (rows($db, "SELECT sd.product_id, sd.rate, SUM(sd.qty) qty
                        FROM stock_details sd JOIN purchase_return r ON r.pr_id = sd.pr_id
                        WHERE r.p_id = ? AND sd.type = 'v'
                        GROUP BY sd.product_id, sd.rate", 'i', [$pId]) as $r) {
        $ret[key_of($r['product_id'], $r['rate'])] = round((float) $r['qty'], 3);
    }
    $stock = stock_of($db, array_column($bought, 'product_id'));

    $linesTotal = 0; $items = [];
    foreach ($bought as $b) {
        $k = key_of($b['product_id'], $b['rate']);
        $returned = isset($ret[$k]) ? $ret[$k] : 0;
        $linesTotal += (float) $b['total'];
        $items[] = [
            'product_id' => (int) $b['product_id'],
            'name'       => $b['product_name'] !== null ? $b['product_name'] : ('Product #' . $b['product_id']),
            'ur'         => $b['product_name_ur'],
            'unit'       => $b['unit'],
            'rate'       => (float) $b['rate'],
            'bought'     => round((float) $b['qty'], 3),
            'returned'   => $returned,
            'returnable' => max(0, round((float) $b['qty'] - $returned, 3)),
            'stock'      => isset($stock[(int) $b['product_id']]) ? $stock[(int) $b['product_id']] : 0,
        ];
    }
    // Invoice-level tax spread over the items: debit = items value x factor.
    $factor = $linesTotal > 0 ? (float) $inv['net_total'] / $linesTotal : 1.0;

    $returns = rows($db, "SELECT r.pr_id, r.return_date, r.sub_total, r.net_total, r.refund, r.notes, u.name user_name,
                                 (SELECT SUM(qty) FROM stock_details WHERE pr_id = r.pr_id AND type = 'v') qty
                          FROM purchase_return r LEFT JOIN user u ON u.id = r.userId
                          WHERE r.p_id = ? ORDER BY r.pr_id DESC", 'i', [$pId]);

    return ['invoice' => $inv, 'items' => $items, 'factor' => $factor, 'returns' => $returns];
}

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
$pId    = (int) (isset($_REQUEST['p_id']) ? $_REQUEST['p_id'] : 0);
if ($pId <= 0) out(['ok' => false, 'msg' => 'Purchase invoice number is missing.'], 400);

try {
    if ($action === 'load') {
        $state = purchase_state($db, $pId);
        if (!$state) out(['ok' => false, 'msg' => 'Purchase invoice #' . $pId . ' was not found. It may have been deleted.'], 404);
        out(['ok' => true] + $state);
    }

    if ($action !== 'save' || $_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok' => false, 'msg' => 'Unknown action.'], 400);

    $date = trim(isset($_POST['return_date']) ? $_POST['return_date'] : '');
    $d = DateTime::createFromFormat('d-m-Y', $date);
    if (!$d || $d->format('d-m-Y') !== $date) out(['ok' => false, 'msg' => 'Please enter the return date as dd-mm-yyyy.'], 422);

    $refund = round((float) (isset($_POST['refund']) ? $_POST['refund'] : 0), 2);
    if ($refund < 0) out(['ok' => false, 'msg' => 'Cash received back cannot be negative.'], 422);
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
    // Lock this purchase so two people cannot return the same items at the same time.
    q($db, 'SELECT p_id FROM purchase_invoice WHERE p_id = ? FOR UPDATE', 'i', [$pId]);
    $state = purchase_state($db, $pId);
    if (!$state) { $db->rollback(); out(['ok' => false, 'msg' => 'Purchase invoice #' . $pId . ' was not found. It may have been deleted.'], 404); }

    $byKey = [];
    foreach ($state['items'] as $it) $byKey[key_of($it['product_id'], $it['rate'])] = $it;

    $lines = []; $sub = 0; $perProduct = [];
    foreach ($want as $k => $qty) {
        if (!isset($byKey[$k])) { $db->rollback(); out(['ok' => false, 'msg' => 'One of the items is not on this purchase. Reload the page and try again.'], 422); }
        $it = $byKey[$k];
        if ($qty > $it['returnable'] + 0.0005) {
            $db->rollback();
            out(['ok' => false, 'msg' => '"' . $it['name'] . '": only ' . $it['returnable'] . ' can be returned (bought ' . $it['bought'] . ', already returned ' . $it['returned'] . ').'], 422);
        }
        $perProduct[$it['product_id']] = round((isset($perProduct[$it['product_id']]) ? $perProduct[$it['product_id']] : 0) + $qty, 3);
        if ($perProduct[$it['product_id']] > $it['stock'] + 0.0005) {
            $db->rollback();
            out(['ok' => false, 'msg' => '"' . $it['name'] . '": only ' . max(0, $it['stock']) . ' in stock, so you cannot send back ' . $perProduct[$it['product_id']] . '.'], 422);
        }
        $total = round($qty * $it['rate'], 2);
        $sub += $total;
        $lines[] = $it + ['qty' => $qty, 'total' => $total];
    }
    $net = round($sub * $state['factor'], 2);
    if ($refund > $net) { $db->rollback(); out(['ok' => false, 'msg' => 'Cash received back (' . number_format($refund, 2) . ') cannot be more than the return value (' . number_format($net, 2) . ').'], 422); }

    $inv  = $state['invoice'];
    $code = (int) one($db, 'SELECT COALESCE(MAX(trans_code), 0) + 1 c FROM trans')['c'];

    q($db, 'INSERT INTO purchase_return (p_id, vendor_id, return_date, sub_total, net_total, refund, notes, trans_code, userId, date_time)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())', 'iisdddsii',
      [$pId, (int) $inv['vendor_id'], $date, $sub, $net, $refund, $notes, $code, $uid]);
    $prId = (int) $db->insert_id;

    $ins = $db->prepare("INSERT INTO stock_details (product_id, batch, rate, p_rate, qty, bonus_qty, total, userId, purchase_date,
                         sale_date, date_time, type, si_id, pi_id, sr_id, pr_id, trans_code)
                         VALUES (?, '', ?, ?, ?, 0, ?, ?, ?, '', NOW(), 'v', 0, 0, 0, ?, ?)");
    foreach ($lines as $l) {
        $ins->bind_param('iddddisii', $l['product_id'], $l['rate'], $l['rate'], $l['qty'], $l['total'], $uid, $date, $prId, $code);
        $ins->execute();
    }

    $vendor = $inv['vendor_name'] !== null ? $inv['vendor_name'] : ('A/C #' . $inv['vendor_id']);
    $ref    = 'Purchase Return #' . $cm->serial($prId) . ' Against Purchase #' . $cm->serial($pId);
    $tr = $db->prepare("INSERT INTO trans (amount, dr_cr, trans_date, status, narration, create_date, trans_acc_id, branch_id, userId, trans_code, vt)
                        VALUES (?, ?, ?, 'approved', ?, NOW(), ?, 0, ?, ?, ?)");
    $post = function ($amount, $drCr, $narration, $vt) use ($tr, $date, $inv, $uid, $code) {
        $acc = (int) $inv['vendor_id'];
        $tr->bind_param('dsssiiis', $amount, $drCr, $date, $narration, $acc, $uid, $code, $vt);
        $tr->execute();
    };
    $post($net, 'dr', 'Purchase Return To: ' . $vendor . ' ' . $ref, 'PR');
    if ($refund > 0) $post($refund, 'cr', 'Cash Received Back From: ' . $vendor . ' ' . $ref, 'PRC');

    $db->commit();
    out(['ok' => true, 'pr_id' => $prId, 'net_total' => $net, 'refund' => $refund,
         'msg' => 'Purchase return #' . $cm->serial($prId) . ' saved. ' . $cm->qty_fmt(array_sum(array_column($lines, 'qty'))) . ' item(s) taken out of stock, '
                . number_format($net, 2) . ' adjusted in ' . $vendor . '\'s account' . ($refund > 0 ? ', ' . number_format($refund, 2) . ' received back in cash.' : '.')]);
} catch (Throwable $e) {
    try { $db->rollback(); } catch (Throwable $ignore) {}
    out(['ok' => false, 'msg' => 'Could not save the return: ' . $e->getMessage()], 500);
}
