<?php
/**
 * Leasing API (JSON). POST action=
 *   create          -> new plan (+ sale invoice, stock out, ledger, optional advance receipt)
 *   pay             -> receive an installment payment (partial / extra / late fine)
 *   cancel_payment  -> reverse one payment
 *   cancel_plan     -> cancel a plan that has no payments (stock comes back, ledger reversed)
 *   client_info     -> details from the client's last plan + current balance (to pre-fill the form)
 */
require_once '../inc.func.php';
require_once '../php_classes/LeaseHelper.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Karachi');

function out($d, $code = 200) { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function fail($msg, $code = 422) { out(['ok' => false, 'msg' => $msg], $code); }

$uid = (int) ($_SESSION['sessionId'] ?? 0);
if (!$uid) fail('Your session has expired. Please log in again.', 401);

$db = $cm->db();
$db->set_charset('utf8mb4');
$P = function ($k, $d = '') { return isset($_POST[$k]) ? (is_string($_POST[$k]) ? trim($_POST[$k]) : $_POST[$k]) : $d; };
$num = function ($k) use ($P) { $v = str_replace(',', '', (string) $P($k, '0')); return is_numeric($v) ? round((float) $v, 2) : 0.0; };
$action = $P('action');

/** Cash/Bank account check. */
$cashAcc = function ($id) use ($db) {
    return lease_row($db, "SELECT trans_acc_id, trans_acc_name FROM trans_acc WHERE trans_acc_id = ? AND trans_acc_type IN ('Cash','Bank')", 'i', [(int) $id]);
};

try {
switch ($action) {

/* ------------------------------------------------------------------ */
case 'client_info':
    $cid = (int) $P('client_id', 0);
    $acc = lease_row($db, "SELECT trans_acc_id, trans_acc_name, trans_acc_address, dr_cr, amount FROM trans_acc WHERE trans_acc_id = ? AND trans_acc_type = 'Client'", 'i', [$cid]);
    if (!$acc) fail('Client not found.', 404);
    $t = lease_row($db, "SELECT COALESCE(SUM(CASE WHEN dr_cr='dr' THEN amount END),0) dr, COALESCE(SUM(CASE WHEN dr_cr='cr' THEN amount END),0) cr
                         FROM trans WHERE trans_acc_id = ? AND status = 'approved'", 'i', [$cid]);
    $balance = ($acc['dr_cr'] === 'cr' ? -1 : 1) * (float) $acc['amount'] + (float) $t['dr'] - (float) $t['cr'];
    $last = lease_row($db, 'SELECT cust_phone, cust_cnic, cust_address, guarantor_name, guarantor_phone, guarantor_cnic
                            FROM lease_plans WHERE client_id = ? ORDER BY plan_id DESC LIMIT 1', 'i', [$cid]);
    $stats = lease_row($db, "SELECT COUNT(*) n, SUM(status='active') active FROM lease_plans WHERE client_id = ? AND status <> 'cancelled'", 'i', [$cid]);
    $overdue = lease_row($db, "SELECT COUNT(*) n, COALESCE(SUM(li.amount - li.paid_amount),0) amt
                               FROM lease_installments li JOIN lease_plans lp ON lp.plan_id = li.plan_id
                               WHERE lp.client_id = ? AND lp.status = 'active' AND li.status <> 'paid' AND li.due_date < CURDATE()", 'i', [$cid]);
    out(['ok' => true,
         'balance' => round($balance, 2),
         'address' => $acc['trans_acc_address'],
         'plans' => (int) $stats['n'], 'active' => (int) $stats['active'],
         'overdue_count' => (int) $overdue['n'], 'overdue_amount' => round((float) $overdue['amt'], 2),
         'last' => $last]);

/* ------------------------------------------------------------------ */
case 'create':
    $clientId = (int) $P('client_id', 0);
    $productId = (int) $P('product_id', 0);
    $qty = max(0, (int) $P('qty', 1));
    $total = $num('total_price');
    $advance = $num('advance');
    $tenure = (int) $P('tenure', 0);
    $monthly = $num('monthly');
    $planDate = lease_ymd($P('plan_date'));
    $firstDue = lease_ymd($P('first_due_date'));
    $advAccId = (int) $P('advance_acc_id', 0);

    $client = lease_row($db, "SELECT trans_acc_id, trans_acc_name FROM trans_acc WHERE trans_acc_id = ? AND trans_acc_type = 'Client'", 'i', [$clientId]);
    if (!$client) fail('Please select a client.');
    $product = lease_row($db, 'SELECT product_id, product_name, purchase_price, batch FROM products WHERE product_id = ?', 'i', [$productId]);
    if (!$product) fail('Please select a product.');
    if ($qty < 1) fail('Quantity must be at least 1.');
    if ($total <= 0) fail('Enter the total price.');
    if ($advance < 0 || $advance >= $total) fail('Advance must be less than the total price.');
    if ($tenure < 1 || $tenure > 60) fail('Tenure must be between 1 and 60 months.');
    if (!$planDate) fail('Enter a valid plan date (dd-mm-yyyy).');
    if (!$firstDue) fail('Enter a valid first installment date (dd-mm-yyyy).');
    if ($firstDue < $planDate) fail('The first installment cannot be before the plan date.');
    $advAcc = null;
    if ($advance > 0) {
        $advAcc = $cashAcc($advAccId);
        if (!$advAcc) fail('Select the Cash/Bank account that received the advance.');
    }
    $financed = round($total - $advance, 2);
    $amounts = lease_schedule_amounts($financed, $tenure, $monthly);
    if ($amounts === null) fail('The monthly installment is too high for this tenure: the last installment would be zero or less.');

    $phoneRe = '/^[0-9+\-\s]{0,20}$/';
    foreach (['cust_phone' => 'Customer phone', 'guarantor_phone' => 'Guarantor phone'] as $k => $label)
        if (!preg_match($phoneRe, $P($k))) fail("$label has invalid characters.");
    foreach (['cust_cnic' => 'Customer CNIC', 'guarantor_cnic' => 'Guarantor CNIC'] as $k => $label)
        if ($P($k) !== '' && !preg_match('/^\d{5}-\d{7}-\d$/', $P($k))) fail("$label must look like 12345-1234567-1.");

    $unitPrice = round($total / $qty, 2);
    $planDmy = lease_dmy($planDate);

    $db->begin_transaction();
    // 1) Sale invoice (so stock, ledger, sale & P/L reports include the lease)
    $saleCode = lease_next_trans_code($db);
    lease_q($db, "INSERT INTO sale_invoice (client_id, sale_date, date_time, sub_total, bonus, gst, net_total, receive, discount, descriptions, trans_code, userId)
                  VALUES (?, ?, NOW(), ?, 0, 0, ?, ?, 0, ?, ?, ?)",
        'isdddsii', [$clientId, $planDmy, $total, $total, $advance, 'Installment plan', $saleCode, $uid]);
    $sId = (int) $db->insert_id;
    lease_q($db, "INSERT INTO stock_details (product_id, batch, rate, p_rate, qty, bonus_qty, total, userId, purchase_date, sale_date, date_time, type, si_id, pi_id, trans_code)
                  VALUES (?, ?, ?, ?, ?, 0, ?, ?, '', ?, NOW(), 's', ?, 0, ?)",
        'isddidisii', [$productId, (string) $product['batch'], $unitPrice, (float) $product['purchase_price'], $qty, $total, $uid, $planDmy, $sId, $saleCode]);

    // 2) Plan + schedule
    lease_q($db, "INSERT INTO lease_plans (client_id, product_id, qty, unit_price, total_price, advance, advance_acc_id, financed_amount, tenure_months, monthly_amount,
                    plan_date, first_due_date, cust_phone, cust_cnic, cust_address, guarantor_name, guarantor_phone, guarantor_cnic, notes, status, s_id, trans_code, userId)
                  VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'active',?,?,?)",
        'iiidddidid' . 'sssssssss' . 'iii',
        [$clientId, $productId, $qty, $unitPrice, $total, $advance, $advance > 0 ? $advAccId : 0, $financed, $tenure, round($monthly, 2),
         $planDate, $firstDue, $P('cust_phone'), $P('cust_cnic'), mb_substr($P('cust_address'), 0, 255),
         mb_substr($P('guarantor_name'), 0, 150), $P('guarantor_phone'), $P('guarantor_cnic'), mb_substr($P('notes'), 0, 2000),
         $sId, $saleCode, $uid]);
    $planId = (int) $db->insert_id;
    $no = lease_no($planId);
    foreach ($amounts as $i => $amt) {
        lease_q($db, 'INSERT INTO lease_installments (plan_id, inst_no, due_date, amount) VALUES (?, ?, ?, ?)',
            'iisd', [$planId, $i + 1, lease_add_months($firstDue, $i), $amt]);
    }
    lease_q($db, 'UPDATE sale_invoice SET descriptions = ? WHERE s_id = ?', 'si', ['Installment plan ' . $no, $sId]);

    // 3) Ledger: customer owes the full price
    lease_trans($db, $clientId, $total, 'dr', $planDmy, $saleCode, 'SV',
        'Installment Sale To: ' . $client['trans_acc_name'] . ' Plan ' . $no . ' Invoice #' . $cm->serial($sId), $uid);

    // 4) Advance received
    if ($advance > 0) {
        $advCode = lease_next_trans_code($db);
        lease_trans($db, $clientId, $advance, 'cr', $planDmy, $advCode, 'RV', 'Advance From: ' . $client['trans_acc_name'] . ' Plan ' . $no, $uid);
        lease_trans($db, $advAccId, $advance, 'dr', $planDmy, $advCode, 'RV', 'Advance From: ' . $client['trans_acc_name'] . ' Plan ' . $no, $uid);
        lease_q($db, 'UPDATE lease_plans SET advance_trans_code = ? WHERE plan_id = ?', 'ii', [$advCode, $planId]);
    }
    $db->commit();
    out(['ok' => true, 'plan_id' => $planId, 'plan_no' => $no, 'msg' => "Plan $no created for " . $client['trans_acc_name'] . '.']);

/* ------------------------------------------------------------------ */
case 'pay':
    $planId = (int) $P('plan_id', 0);
    $amount = $num('amount');
    $fine = $num('fine');
    $payDate = lease_ymd($P('pay_date'));
    $accId = (int) $P('cash_acc_id', 0);
    $note = mb_substr($P('note'), 0, 255);

    $db->begin_transaction();
    $plan = lease_row($db, 'SELECT lp.*, t.trans_acc_name FROM lease_plans lp JOIN trans_acc t ON t.trans_acc_id = lp.client_id WHERE lp.plan_id = ? FOR UPDATE', 'i', [$planId]);
    if (!$plan) { $db->rollback(); fail('Plan not found.', 404); }
    if ($plan['status'] !== 'active') { $db->rollback(); fail('This plan is ' . $plan['status'] . '; it cannot take payments.'); }
    $remaining = (float) lease_row($db, 'SELECT COALESCE(SUM(amount - paid_amount),0) r FROM lease_installments WHERE plan_id = ?', 'i', [$planId])['r'];
    if ($amount <= 0 && $fine <= 0) { $db->rollback(); fail('Enter the amount received.'); }
    if ($amount < 0 || $fine < 0) { $db->rollback(); fail('Amounts cannot be negative.'); }
    if ($amount > round($remaining, 2) + 0.004) { $db->rollback(); fail('Amount is more than the remaining balance of Rs ' . lease_money($remaining) . '.'); }
    if (!$payDate) { $db->rollback(); fail('Enter a valid payment date (dd-mm-yyyy).'); }
    if (!$cashAcc($accId)) { $db->rollback(); fail('Select the Cash/Bank account that received the money.'); }

    $no = lease_no($planId);
    $dmy = lease_dmy($payDate);
    $code = lease_next_trans_code($db);
    $name = $plan['trans_acc_name'];
    if ($fine > 0) lease_trans($db, $plan['client_id'], $fine, 'dr', $dmy, $code, 'JV', 'Late Fine: ' . $name . ' Plan ' . $no, $uid);
    $got = round($amount + $fine, 2);
    $narr = 'Installment From: ' . $name . ' Plan ' . $no . ($fine > 0 ? ' (incl. fine ' . lease_money($fine) . ')' : '') . ($note !== '' ? ' - ' . $note : '');
    lease_trans($db, $plan['client_id'], $got, 'cr', $dmy, $code, 'RV', $narr, $uid);
    lease_trans($db, $accId, $got, 'dr', $dmy, $code, 'RV', $narr, $uid);
    lease_q($db, 'INSERT INTO lease_payments (plan_id, pay_date, amount, fine, cash_acc_id, trans_code, note, userId) VALUES (?,?,?,?,?,?,?,?)',
        'isddiisi', [$planId, $payDate, $amount, $fine, $accId, $code, $note, $uid]);
    $payId = (int) $db->insert_id;
    lease_reallocate($db, $planId);
    $db->commit();
    $after = lease_load($db, $planId);
    out(['ok' => true, 'pay_id' => $payId,
         'msg' => 'Rs ' . lease_money($got) . ' received.' . ($after['status'] === 'completed' ? ' The plan is now fully paid.' : ' Remaining: Rs ' . lease_money($after['remaining']) . '.')]);

/* ------------------------------------------------------------------ */
case 'cancel_payment':
    $payId = (int) $P('pay_id', 0);
    $db->begin_transaction();
    $pay = lease_row($db, "SELECT p.*, lp.status AS plan_status FROM lease_payments p JOIN lease_plans lp ON lp.plan_id = p.plan_id WHERE p.pay_id = ? FOR UPDATE", 'i', [$payId]);
    if (!$pay || $pay['status'] !== 'ok') { $db->rollback(); fail('Payment not found or already cancelled.', 404); }
    if ($pay['plan_status'] === 'cancelled') { $db->rollback(); fail('The plan is cancelled.'); }
    lease_q($db, "UPDATE lease_payments SET status = 'cancelled' WHERE pay_id = ?", 'i', [$payId]);
    lease_q($db, "UPDATE trans SET status = 'cancel' WHERE trans_code = ?", 'i', [(int) $pay['trans_code']]);
    lease_reallocate($db, (int) $pay['plan_id']);
    $db->commit();
    out(['ok' => true, 'msg' => 'Payment cancelled and removed from the ledger.']);

/* ------------------------------------------------------------------ */
case 'cancel_plan':
    $planId = (int) $P('plan_id', 0);
    $db->begin_transaction();
    $plan = lease_row($db, 'SELECT * FROM lease_plans WHERE plan_id = ? FOR UPDATE', 'i', [$planId]);
    if (!$plan) { $db->rollback(); fail('Plan not found.', 404); }
    if ($plan['status'] === 'cancelled') { $db->rollback(); fail('This plan is already cancelled.'); }
    $n = (int) lease_row($db, "SELECT COUNT(*) n FROM lease_payments WHERE plan_id = ? AND status = 'ok'", 'i', [$planId])['n'];
    if ($n > 0) { $db->rollback(); fail("This plan has $n payment(s). Cancel those payments first, then cancel the plan."); }
    lease_q($db, "UPDATE trans SET status = 'cancel' WHERE trans_code IN (?, ?)", 'ii', [(int) $plan['trans_code'], (int) $plan['advance_trans_code'] ?: -1]);
    lease_q($db, 'DELETE FROM stock_details WHERE si_id = ? AND type = \'s\'', 'i', [(int) $plan['s_id']]);
    lease_q($db, 'DELETE FROM sale_invoice WHERE s_id = ?', 'i', [(int) $plan['s_id']]);
    lease_q($db, "UPDATE lease_plans SET status = 'cancelled' WHERE plan_id = ?", 'i', [$planId]);
    $db->commit();
    out(['ok' => true, 'msg' => 'Plan ' . lease_no($planId) . ' cancelled. The product is back in stock' . ((float) $plan['advance'] > 0 ? ', and the advance was reversed in the ledger (return it to the customer)' : '') . '.']);

default:
    fail('Unknown action.', 400);
}
} catch (Throwable $e) {
    try { $db->rollback(); } catch (Throwable $x) {}
    error_log('lease_action: ' . $e->getMessage());
    fail('Could not save: ' . $e->getMessage(), 500);
}
