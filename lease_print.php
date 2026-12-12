<?php
/**
 * Lease plan print (A4): plan statement with full schedule, or a payment receipt (&pay=ID).
 */
require_once 'inc.func.php';
require_once 'php_classes/LeaseHelper.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['sessionId'])) { header('Location: login'); exit; }
date_default_timezone_set('Asia/Karachi');

$db = $cm->db();
$db->set_charset('utf8mb4');
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$p = $id ? lease_load($db, $id) : null;
if (!$p) { http_response_code(404); exit('Plan not found.'); }
$payId = isset($_GET['pay']) ? (int) $_GET['pay'] : 0;
$pay = null;
if ($payId) {
    foreach ($p['payments'] as $x) if ((int) $x['pay_id'] === $payId) $pay = $x;
    if (!$pay) { http_response_code(404); exit('Payment not found.'); }
}
$biz = $cm->biz();
$h  = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$rs = function ($v) { return 'Rs ' . number_format((float) $v, 2); };
$no = lease_no($id);
$labels = ['pending' => 'Pending', 'partial' => 'Partial', 'paid' => 'Paid'];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $pay ? 'Receipt' : 'Installment Plan' ?> <?= $h($no) ?> · <?= $h($biz['name']) ?></title>
<link rel="icon" href="<?= $h($biz['favicon']) ?>">
<style>
  @page { size: A4; margin: 14mm; }
  * { box-sizing: border-box; }
  body { margin: 0; font-family: Roboto, "Segoe UI", Arial, sans-serif; color: #111; font-size: 13px; background: #e5e7eb; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .sheet { width: 210mm; min-height: 297mm; margin: 16px auto; background: #fff; padding: 14mm; box-shadow: 0 2px 12px rgba(0,0,0,.15); }
  .top { display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 12px; border-bottom: 3px solid #111; }
  .brand { display: flex; gap: 14px; align-items: center; }
  .brand img { width: 70px; height: 70px; object-fit: contain; }
  .brand .name { font-size: 22px; font-weight: 700; color: #14532d; }
  .brand .meta { color: #555; line-height: 1.5; }
  .doc { text-align: right; } .doc h1 { margin: 0 0 6px; font-size: 24px; letter-spacing: .02em; }
  .doc .kv { line-height: 1.6; } .doc .kv span { color: #888; font-size: 10.5px; text-transform: uppercase; letter-spacing: .06em; margin-right: 6px; }
  .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin: 16px 0; }
  .box { border: 1px solid #ddd; border-radius: 6px; padding: 10px 12px; }
  .box .lbl { color: #777; font-size: 10.5px; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 4px; }
  .box .kv { display: grid; grid-template-columns: 90px 1fr; gap: 2px 8px; }
  .box .kv span { color: #666; }
  .figs { display: grid; grid-template-columns: repeat(5, 1fr); border: 1px solid #ddd; border-radius: 6px; margin-bottom: 16px; }
  .figs div { padding: 9px 10px; border-right: 1px solid #eee; } .figs div:last-child { border-right: 0; }
  .figs small { display: block; color: #777; font-size: 10px; text-transform: uppercase; letter-spacing: .05em; }
  .figs b { font-size: 14px; }
  table.t { width: 100%; border-collapse: collapse; }
  table.t th { background: #f1f1f1; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; padding: 8px 10px; border-bottom: 2px solid #ddd; }
  table.t td { padding: 7px 10px; border-bottom: 1px solid #eee; }
  table.t .r { text-align: right; white-space: nowrap; }
  table.t tr { page-break-inside: avoid; }
  .st-paid { color: #15803d; font-weight: 600; } .st-partial { color: #b45309; font-weight: 600; } .st-late { color: #b91c1c; font-weight: 600; }
  .big { text-align: center; margin: 26px 0; padding: 18px; border: 2px dashed #14532d; border-radius: 8px; }
  .big small { display: block; color: #555; text-transform: uppercase; letter-spacing: .08em; font-size: 11px; }
  .big b { font-size: 30px; }
  .terms { margin-top: 18px; font-size: 11.5px; color: #444; line-height: 1.6; }
  .signs { display: flex; justify-content: space-between; margin-top: 50px; gap: 20px; }
  .signs div { flex: 1; border-top: 2px solid #111; text-align: center; padding-top: 6px; }
  .bar { position: sticky; top: 0; display: flex; gap: 8px; justify-content: center; padding: 10px; background: #111827; }
  .bar button { font: 600 13px "Segoe UI", Arial, sans-serif; padding: 8px 14px; border-radius: 6px; border: 0; cursor: pointer; color: #fff; background: #374151; }
  .bar .primary { background: #15803d; }
  @media print { body { background: #fff; } .bar { display: none; } .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; } }
</style>
</head>
<body>
<div class="bar"><button class="primary" onclick="window.print()">Print</button><button onclick="window.close()">Close</button></div>
<div class="sheet">
  <div class="top">
    <div class="brand">
      <img src="<?= $h($biz['logo']) ?>" alt="">
      <div><div class="name"><?= $h($biz['name']) ?></div><div class="meta"><?= $h($biz['address']) ?><br>Ph: <?= $h($biz['phone']) ?></div></div>
    </div>
    <div class="doc">
      <h1><?= $pay ? 'PAYMENT RECEIPT' : 'INSTALLMENT PLAN' ?></h1>
      <div class="kv"><span>Plan</span><b><?= $h($no) ?></b></div>
      <?php if ($pay): ?>
        <div class="kv"><span>Receipt</span>#<?= $h($cm->serial($pay['trans_code'])) ?></div>
        <div class="kv"><span>Date</span><?= $h(lease_nice($pay['pay_date'])) ?></div>
      <?php else: ?>
        <div class="kv"><span>Date</span><?= $h(lease_nice($p['plan_date'])) ?></div>
        <div class="kv"><span>Status</span><?= $h(ucfirst($p['view_status'])) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="cols">
    <div class="box"><div class="lbl">Customer</div><div class="kv">
      <span>Name</span><b><?= $h($p['client_name']) ?></b>
      <span>Phone</span><div><?= $h($p['cust_phone'] ?: '—') ?></div>
      <span>CNIC</span><div><?= $h($p['cust_cnic'] ?: '—') ?></div>
      <span>Address</span><div><?= $h($p['cust_address'] ?: '—') ?></div>
    </div></div>
    <div class="box"><div class="lbl"><?= $pay ? 'Product' : 'Guarantor' ?></div><div class="kv">
      <?php if ($pay): ?>
        <span>Product</span><b><?= $h($p['product_name']) ?> × <?= (int) $p['qty'] ?></b>
        <span>Total price</span><div><?= $rs($p['total_price']) ?></div>
        <span>Monthly</span><div><?= $rs($p['monthly_amount']) ?> × <?= (int) $p['tenure_months'] ?></div>
      <?php else: ?>
        <span>Name</span><b><?= $h($p['guarantor_name'] ?: '—') ?></b>
        <span>Phone</span><div><?= $h($p['guarantor_phone'] ?: '—') ?></div>
        <span>CNIC</span><div><?= $h($p['guarantor_cnic'] ?: '—') ?></div>
      <?php endif; ?>
    </div></div>
  </div>

<?php if ($pay): ?>
  <div class="big"><small>Amount received<?= $pay['status'] !== 'ok' ? ' — CANCELLED' : '' ?></small><b><?= $rs((float) $pay['amount'] + (float) $pay['fine']) ?></b>
    <?php if ((float) $pay['fine'] > 0): ?><div>Installment <?= $rs($pay['amount']) ?> + late fine <?= $rs($pay['fine']) ?></div><?php endif; ?>
    <div style="color:#555;margin-top:4px">Received in: <?= $h($pay['cash_acc_name']) ?><?= $pay['note'] !== '' ? ' · ' . $h($pay['note']) : '' ?></div></div>
  <div class="figs">
    <div><small>Total price</small><b><?= $rs($p['total_price']) ?></b></div>
    <div><small>Paid to date</small><b><?= $rs($p['total_paid']) ?></b></div>
    <div><small>Remaining</small><b><?= $rs($p['remaining']) ?></b></div>
    <div><small>Installments</small><b><?= (int) $p['paid_count'] ?> / <?= (int) $p['tenure_months'] ?></b></div>
    <div><small>Next due</small><b><?= $p['next'] ? $h(lease_nice($p['next']['due_date'])) : 'Fully paid' ?></b></div>
  </div>
  <div class="signs"><div>Customer</div><div>Received by<?= $pay['user_name'] ? ': ' . $h($pay['user_name']) : '' ?></div></div>
<?php else: ?>
  <table class="t" style="margin-bottom:14px"><thead><tr><th>Product</th><th class="r">Qty</th><th class="r">Total price</th><th class="r">Advance</th><th class="r">On installments</th><th class="r">Monthly</th></tr></thead>
    <tbody><tr><td><b><?= $h($p['product_name']) ?></b></td><td class="r"><?= (int) $p['qty'] ?></td><td class="r"><?= $rs($p['total_price']) ?></td>
      <td class="r"><?= $rs($p['advance']) ?></td><td class="r"><?= $rs($p['financed_amount']) ?></td><td class="r"><b><?= $rs($p['monthly_amount']) ?></b> × <?= (int) $p['tenure_months'] ?></td></tr></tbody></table>
  <div class="figs">
    <div><small>Paid to date</small><b><?= $rs($p['total_paid']) ?></b></div>
    <div><small>Remaining</small><b><?= $rs($p['remaining']) ?></b></div>
    <div><small>Overdue</small><b><?= $rs($p['overdue_amount']) ?></b></div>
    <div><small>Installments paid</small><b><?= (int) $p['paid_count'] ?> / <?= (int) $p['tenure_months'] ?></b></div>
    <div><small>Last due date</small><b><?= $p['installments'] ? $h(lease_nice(end($p['installments'])['due_date'])) : '—' ?></b></div>
  </div>
  <table class="t">
    <thead><tr><th>#</th><th>Due date</th><th class="r">Amount</th><th class="r">Paid</th><th class="r">Balance</th><th>Status</th><th>Paid on</th></tr></thead>
    <tbody>
    <?php foreach ($p['installments'] as $i): ?>
      <tr><td><?= (int) $i['inst_no'] ?></td><td><?= $h(lease_nice($i['due_date'])) ?></td>
        <td class="r"><?= $rs($i['amount']) ?></td><td class="r"><?= (float) $i['paid_amount'] > 0 ? $rs($i['paid_amount']) : '—' ?></td>
        <td class="r"><?= $i['balance'] > 0 ? $rs($i['balance']) : '—' ?></td>
        <td class="<?= $i['overdue'] ? 'st-late' : 'st-' . $h($i['status']) ?>"><?= $i['overdue'] ? 'Overdue' : $h($labels[$i['status']]) ?></td>
        <td><?= $i['paid_date'] ? $h(lease_nice($i['paid_date'])) : '' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (trim((string) $p['notes']) !== ''): ?><div class="terms"><b>Notes:</b> <?= nl2br($h($p['notes'])) ?></div><?php endif; ?>
  <div class="terms">The customer agrees to pay each installment on or before its due date. Late payments may be charged a fine. Ownership passes to the customer after the full price is paid.</div>
  <div class="signs"><div>Customer</div><div>Guarantor</div><div>For <?= $h($biz['short'] ?: $biz['name']) ?></div></div>
<?php endif; ?>
</div>
</body>
</html>
