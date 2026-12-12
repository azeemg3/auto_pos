<?php
require_once 'inc.func.php';
require_once 'php_classes/LeaseHelper.php';
$cm->get_header("");
date_default_timezone_set('Asia/Karachi');
$db = $cm->db();
$db->set_charset('utf8mb4');
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$p = $id ? lease_load($db, $id) : null;
$h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$rs = function ($v) { return 'Rs ' . lease_money($v); };
echo lease_css();
?>
<style>
  .lv-top { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:14px; }
  .lv-fig small { display:block; font-size:11px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#64748b; }
  .lv-fig b { font-size:20px; font-variant-numeric:tabular-nums; color:#0f172a; }
  .lv-fig.red b { color:#b91c1c; } .lv-fig.green b { color:#15803d; }
  .lv-prog { display:flex; align-items:center; gap:12px; margin-top:16px; }
  .lv-prog .ls-prog { flex:1; height:12px; }
  .lv-grid { display:grid; grid-template-columns:minmax(0,1fr) 340px; gap:20px; align-items:start; }
  .lv-kv { display:grid; grid-template-columns:120px 1fr; gap:6px 10px; font-size:13px; }
  .lv-kv span { color:#64748b; } .lv-kv b { font-weight:600; word-break:break-word; }
  .lv-next { background:linear-gradient(135deg,#0f766e,#14b8a6); color:#fff; border-radius:12px; padding:16px 18px; margin-bottom:20px; }
  .lv-next small { color:#ccfbf1; font-size:11px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; }
  .lv-next b { display:block; font-size:26px; font-variant-numeric:tabular-nums; margin:2px 0; }
  .lv-next .btn { margin-top:10px; background:#fff; color:#0f766e; border:0; font-weight:700; width:100%; height:40px; }
  .lv-next.late { background:linear-gradient(135deg,#b91c1c,#ef4444); } .lv-next.late small { color:#fee2e2; } .lv-next.late .btn { color:#b91c1c; }
  .pay-quick { display:flex; flex-wrap:wrap; gap:6px; margin:6px 0 2px; }
  .pay-quick button { border:1px solid #cbd5e1; background:#fff; border-radius:999px; font-size:11.5px; font-weight:600; padding:3px 10px; color:#475569; }
  .pay-quick button:hover { border-color:#0f766e; color:#0f766e; }
  .pay-prev { background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:10px 12px; font-size:12.5px; margin-top:10px; }
  .pay-prev div { display:flex; justify-content:space-between; padding:2px 0; }
  .lv-pay-cx { color:#94a3b8; text-decoration:line-through; }
  @media (max-width:1100px) { .lv-grid { grid-template-columns:1fr; } }
</style>
<div class="content-wrapper ls" id="loadpage">
 <section class="content">
<?php if (!$p): ?>
  <?php $cm->page_header('Lease plan', ''); ?>
  <div class="ls-card"><div class="bd text-center" style="padding:50px">
    <i class="fa fa-search" style="font-size:36px;color:#cbd5e1"></i><h4>Plan not found</h4>
    <a class="btn btn-default" href="lease_list">Back to lease plans</a></div></div>
 </section></div>
<?php $cm->get_footer(""); exit; endif;

$late = $p['overdue_count'] > 0;
$actions = '<a class="btn btn-default" href="lease_list"><i class="fa fa-list"></i> All plans</a> '
         . '<a class="btn btn-default" target="_blank" href="lease_print?id=' . $id . '"><i class="fa fa-print"></i> Print schedule</a>';
if ($p['status'] !== 'cancelled' && !array_filter($p['payments'], function ($x) { return $x['status'] === 'ok'; }))
    $actions .= ' <button class="btn btn-default text-danger" id="lvCancelPlan"><i class="fa fa-ban"></i> Cancel plan</button>';
$cm->page_header('Plan ' . lease_no($id) . ' · ' . $p['client_name'], $p['product_name'] . ' × ' . (int) $p['qty'] . ' — ' . (int) $p['tenure_months'] . ' monthly installments', $actions);
?>
  <!-- Figures -->
  <div class="ls-card"><div class="bd">
   <div class="lv-top">
     <div class="lv-fig"><small>Status</small><?= lease_badge($p['view_status'], $late ? $p['overdue_count'] . ' late' : '') ?></div>
     <div class="lv-fig"><small>Total price</small><b><?= $rs($p['total_price']) ?></b></div>
     <div class="lv-fig"><small>Advance</small><b><?= $rs($p['advance']) ?></b></div>
     <div class="lv-fig green"><small>Paid so far</small><b><?= $rs($p['total_paid']) ?></b></div>
     <div class="lv-fig<?= $p['remaining'] > 0 ? ' red' : '' ?>"><small>Remaining</small><b><?= $rs($p['remaining']) ?></b></div>
     <?php if ($late): ?><div class="lv-fig red"><small>Overdue</small><b><?= $rs($p['overdue_amount']) ?></b></div><?php endif; ?>
     <?php if ($p['fines'] > 0): ?><div class="lv-fig"><small>Fines collected</small><b><?= $rs($p['fines']) ?></b></div><?php endif; ?>
   </div>
   <div class="lv-prog"><div class="ls-prog"><i style="width:<?= (int) $p['progress'] ?>%"></i></div>
     <b class="ls-num"><?= (int) $p['progress'] ?>%</b><span class="ls-muted"><?= (int) $p['paid_count'] ?> of <?= (int) $p['tenure_months'] ?> installments paid</span></div>
  </div></div>

  <div class="lv-grid">
   <div>
    <!-- Schedule -->
    <div class="ls-card">
     <div class="hd"><h3>Installment schedule <small><?= $rs($p['monthly_amount']) ?> / month</small></h3></div>
     <div class="table-responsive" style="border:0;margin:0">
      <table class="ls-tbl">
       <thead><tr><th>#</th><th>Due date</th><th class="r">Amount</th><th class="r">Paid</th><th class="r">Balance</th><th>Status</th><th>Paid on</th></tr></thead>
       <tbody>
       <?php foreach ($p['installments'] as $i):
           $st = $i['overdue'] ? 'overdue' : $i['status'];
           $isNext = $p['next'] && $p['next']['inst_id'] === $i['inst_id'] && !$i['overdue'];
           $cls = $i['overdue'] ? 'is-overdue' : ($i['status'] === 'paid' ? 'is-paid' : ($isNext ? 'is-next' : '')); ?>
         <tr class="<?= $cls ?>">
           <td class="ls-muted"><?= (int) $i['inst_no'] ?></td>
           <td><?= $h(lease_nice($i['due_date'])) ?><?= $isNext ? ' <span class="ls-b ls-b-blue">Next</span>' : '' ?></td>
           <td class="r ls-num"><?= lease_money($i['amount']) ?></td>
           <td class="r ls-num"><?= (float) $i['paid_amount'] > 0 ? lease_money($i['paid_amount']) : '—' ?></td>
           <td class="r ls-num"><?= $i['balance'] > 0 ? '<b>' . lease_money($i['balance']) . '</b>' : '—' ?></td>
           <td><?= lease_badge($p['status'] === 'cancelled' ? 'cancelled' : $st, $i['overdue'] ? $i['days_late'] . ' day' . ($i['days_late'] == 1 ? '' : 's') . ' late' : ($i['status'] === 'partial' && !$i['overdue'] ? '' : '')) ?></td>
           <td class="ls-muted"><?= $i['paid_date'] ? $h(lease_nice($i['paid_date'])) : '' ?></td>
         </tr>
       <?php endforeach; ?>
       </tbody>
       <tfoot><tr><th></th><th>Total</th><th class="r ls-num"><?= lease_money($p['financed_amount']) ?></th><th class="r ls-num"><?= lease_money($p['inst_paid']) ?></th><th class="r ls-num"><?= lease_money($p['remaining']) ?></th><th colspan="2"></th></tr></tfoot>
      </table>
     </div>
    </div>

    <!-- Payments -->
    <div class="ls-card">
     <div class="hd"><h3>Payments received <small><?= count(array_filter($p['payments'], function ($x) { return $x['status'] === 'ok'; })) ?></small></h3></div>
     <div class="table-responsive" style="border:0;margin:0">
      <table class="ls-tbl">
       <thead><tr><th>Date</th><th class="r">Installment</th><th class="r">Fine</th><th>Received in</th><th>Voucher</th><th>Note</th><th></th></tr></thead>
       <tbody>
       <?php if ((float) $p['advance'] > 0): ?>
         <tr><td><?= $h(lease_nice($p['plan_date'])) ?></td><td class="r ls-num"><?= lease_money($p['advance']) ?> <span class="ls-b ls-b-blue">Advance</span></td><td class="r">—</td>
             <td><?= $h($p['advance_acc_name']) ?></td><td class="ls-muted">#<?= $h($cm->serial($p['advance_trans_code'])) ?></td><td></td><td></td></tr>
       <?php endif; ?>
       <?php foreach ($p['payments'] as $pay): $cx = $pay['status'] !== 'ok'; ?>
         <tr class="<?= $cx ? 'lv-pay-cx' : '' ?>">
           <td><?= $h(lease_nice($pay['pay_date'])) ?></td>
           <td class="r ls-num"><?= lease_money($pay['amount']) ?></td>
           <td class="r ls-num"><?= (float) $pay['fine'] > 0 ? lease_money($pay['fine']) : '—' ?></td>
           <td><?= $h($pay['cash_acc_name']) ?></td>
           <td class="ls-muted">#<?= $h($cm->serial($pay['trans_code'])) ?></td>
           <td class="ls-muted"><?= $h($pay['note']) ?><?= $cx ? ' <span class="ls-b ls-b-grey">Cancelled</span>' : '' ?></td>
           <td class="text-right" style="white-space:nowrap"><?php if (!$cx): ?>
             <a class="btn btn-default btn-xs" target="_blank" href="lease_print?id=<?= $id ?>&pay=<?= (int) $pay['pay_id'] ?>" title="Receipt"><i class="fa fa-print"></i></a>
             <?php if ($p['status'] !== 'cancelled'): ?><button class="btn btn-default btn-xs text-danger lv-cxpay" data-id="<?= (int) $pay['pay_id'] ?>" title="Cancel payment"><i class="fa fa-undo"></i></button><?php endif; ?>
           <?php endif; ?></td>
         </tr>
       <?php endforeach; ?>
       <?php if (!$p['payments'] && (float) $p['advance'] <= 0): ?><tr><td colspan="7" class="text-center ls-muted" style="padding:24px">No payments yet.</td></tr><?php endif; ?>
       </tbody>
      </table>
     </div>
    </div>
   </div>

   <!-- Side -->
   <div>
    <?php if ($p['status'] === 'active' && $p['next']): $n = $p['next']; ?>
    <div class="lv-next<?= $late ? ' late' : '' ?>">
      <small><?= $late ? 'Overdue — ' . $p['overdue_count'] . ' installment' . ($p['overdue_count'] > 1 ? 's' : '') : 'Next installment' ?></small>
      <b><?= $rs($late ? $p['overdue_amount'] : $n['balance']) ?></b>
      <span><?= $late ? 'Oldest is ' . $p['max_days_late'] . ' days late' : 'Due ' . $h(lease_nice($n['due_date'])) . ' (#' . (int) $n['inst_no'] . ')' ?></span>
      <button class="btn" id="lvPayBtn"><i class="fa fa-money"></i> Receive payment</button>
    </div>
    <?php elseif ($p['status'] === 'completed'): ?>
    <div class="lv-next"><small>Plan completed</small><b><i class="fa fa-check-circle"></i> Fully paid</b><span>All <?= (int) $p['tenure_months'] ?> installments received.</span></div>
    <?php endif; ?>

    <div class="ls-card"><div class="hd"><h3><i class="fa fa-user"></i> Customer</h3><a class="btn btn-default btn-xs" href="accounts/ledger" target="_blank"><i class="fa fa-book"></i> Ledger</a></div><div class="bd lv-kv">
      <span>Name</span><b><?= $h($p['client_name']) ?></b>
      <span>Phone</span><b><?= $p['cust_phone'] ? '<a href="tel:' . $h($p['cust_phone']) . '">' . $h($p['cust_phone']) . '</a>' : '—' ?></b>
      <span>CNIC</span><b><?= $h($p['cust_cnic'] ?: '—') ?></b>
      <span>Address</span><b><?= $h($p['cust_address'] ?: '—') ?></b>
    </div></div>
    <div class="ls-card"><div class="hd"><h3><i class="fa fa-shield"></i> Guarantor</h3></div><div class="bd lv-kv">
      <span>Name</span><b><?= $h($p['guarantor_name'] ?: '—') ?></b>
      <span>Phone</span><b><?= $p['guarantor_phone'] ? '<a href="tel:' . $h($p['guarantor_phone']) . '">' . $h($p['guarantor_phone']) . '</a>' : '—' ?></b>
      <span>CNIC</span><b><?= $h($p['guarantor_cnic'] ?: '—') ?></b>
    </div></div>
    <div class="ls-card"><div class="hd"><h3><i class="fa fa-file-text-o"></i> Plan details</h3></div><div class="bd lv-kv">
      <span>Product</span><b><?= $h($p['product_name']) ?> × <?= (int) $p['qty'] ?></b>
      <span>Plan date</span><b><?= $h(lease_nice($p['plan_date'])) ?></b>
      <span>First due</span><b><?= $h(lease_nice($p['first_due_date'])) ?></b>
      <span>Sale invoice</span><b><?= $p['s_id'] && $p['status'] !== 'cancelled' ? '<a target="_blank" href="print_inv_a4?invId=' . (int) $p['s_id'] . '&noprint=1">#' . $h($cm->serial($p['s_id'])) . '</a>' : '—' ?></b>
      <span>Created by</span><b><?= $h($p['created_by'] ?: '—') ?></b>
      <?php if (trim((string) $p['notes']) !== ''): ?><span>Notes</span><b><?= nl2br($h($p['notes'])) ?></b><?php endif; ?>
    </div></div>
   </div>
  </div>
 </section>

 <!-- Receive payment -->
 <div class="modal fade" id="lvPay" tabindex="-1"><div class="modal-dialog" style="max-width:460px"><div class="modal-content" style="border-radius:12px">
  <form id="lvPayForm" onsubmit="return false" autocomplete="off">
   <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title"><i class="fa fa-money"></i> Receive payment — <?= $h(lease_no($id)) ?></h4></div>
   <div class="modal-body">
     <input type="hidden" name="plan_id" value="<?= $id ?>"><input type="hidden" name="action" value="pay">
     <label>Amount (Rs)</label>
     <input class="form-control input-lg text-right" name="amount" id="payAmt" inputmode="decimal">
     <div class="pay-quick" id="payQuick"></div>
     <div class="row" style="margin-top:10px">
       <div class="col-xs-6"><label>Late fine (Rs)</label><input class="form-control text-right" name="fine" id="payFine" inputmode="decimal" placeholder="0"></div>
       <div class="col-xs-6"><label>Date</label><input class="form-control date" name="pay_date" value="<?= date('d-m-Y') ?>"></div>
     </div>
     <div style="margin-top:10px"><label>Received in</label><?php $cashOpts = trim($cm->cashBank_acc((int) $p['advance_acc_id'])); ?>
       <select class="form-control" name="cash_acc_id" id="payAcc"><option value=""><?= $cashOpts === '' ? 'No Cash / Bank account yet' : 'Cash / Bank…' ?></option><?= $cashOpts ?></select>
       <?php if ($cashOpts === ''): ?><div class="text-danger" style="font-size:12px;margin-top:4px">Add a <b>Cash</b> or <b>Bank</b> account in <a href="accounts/transacc" target="_blank">Chart of Accounts</a> first, then reload this page.</div><?php endif; ?></div>
     <div style="margin-top:10px"><label>Note</label><input class="form-control" name="note" maxlength="200" placeholder="Optional (receipt no., who paid…)"></div>
     <div class="pay-prev" id="payPrev"></div>
   </div>
   <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
     <button type="button" class="btn btn-primary" id="paySave" style="background:#0f766e;border-color:#0f766e"><i class="fa fa-check"></i> Save payment</button></div>
  </form>
 </div></div></div>
</div>
<?php $cm->get_footer(""); ?>
<script>
(function ($) {
  var API = 'ajax_call/lease_action', PLAN = <?= (int) $id ?>;
  var INST = <?= json_encode(array_map(function ($i) {
      return ['no' => (int) $i['inst_no'], 'due' => lease_nice($i['due_date']), 'bal' => (float) $i['balance'], 'late' => (bool) $i['overdue']];
  }, $p['installments'])) ?>;
  var REMAINING = <?= json_encode((float) $p['remaining']) ?>, OVERDUE = <?= json_encode((float) $p['overdue_amount']) ?>;
  function num(v) { v = parseFloat(String(v == null ? '' : v).replace(/,/g, '')); return isFinite(v) ? v : 0; }
  function fmt(n) { return 'Rs ' + num(n).toLocaleString('en-PK', { maximumFractionDigits: 2 }); }
  function fail(x) { if (x && x.status === 401) { location.href = 'login'; return; } notify('Could not save', 'error', (x && x.responseJSON && x.responseJSON.msg) || 'Please try again.'); }

  var next = INST.filter(function (i) { return i.bal > 0.004; })[0];
  $('#lvPayBtn').on('click', function () {
    var q = '';
    if (next) q += '<button type="button" data-v="' + next.bal + '">This installment ' + fmt(next.bal) + '</button>';
    if (OVERDUE > 0.004 && (!next || Math.abs(OVERDUE - next.bal) > 0.004)) q += '<button type="button" data-v="' + OVERDUE + '">All overdue ' + fmt(OVERDUE) + '</button>';
    q += '<button type="button" data-v="' + REMAINING + '">Full balance ' + fmt(REMAINING) + '</button>';
    $('#payQuick').html(q);
    $('#payAmt').val(OVERDUE > 0.004 ? OVERDUE : (next ? next.bal : ''));
    preview(); $('#lvPay').modal('show');
    setTimeout(function () { $('#payAmt').focus().select(); }, 400);
  });
  if (/[?&]pay=1/.test(location.search)) $('#lvPayBtn').click();
  $('#payQuick').on('click', 'button', function () { $('#payAmt').val($(this).data('v')); preview(); });
  $('#payAmt, #payFine').on('input', preview);

  /* Shows which installments this amount clears (oldest first, same rule as the server). */
  function preview() {
    var left = num($('#payAmt').val()), fine = num($('#payFine').val()), h = '';
    if (left > REMAINING + 0.004) { $('#payPrev').html('<span class="text-danger"><b>More than the remaining balance (' + fmt(REMAINING) + ').</b></span>'); return; }
    INST.forEach(function (i) {
      if (left <= 0.004 || i.bal <= 0.004) return;
      var take = Math.min(i.bal, left); left -= take;
      h += '<div><span>#' + i.no + ' · ' + i.due + (i.late ? ' <span class="ls-b ls-b-red">late</span>' : '') + '</span><b>' + fmt(take) +
           (take < i.bal - 0.004 ? ' <span class="ls-b ls-b-amber">Partial</span>' : ' <span class="ls-b ls-b-green">Paid</span>') + '</b></div>';
    });
    if (fine > 0) h += '<div><span>Late fine</span><b>' + fmt(fine) + '</b></div>';
    var tot = num($('#payAmt').val()) + fine;
    $('#payPrev').html(h ? h + '<div style="border-top:1px dashed #cbd5e1;margin-top:4px;padding-top:4px"><span><b>Total received</b></span><b>' + fmt(tot) + '</b></div>' : '<span class="ls-muted">Enter an amount.</span>');
  }

  $('#paySave').on('click', function () {
    var $b = $(this);
    if (!$('#payAcc').val() && $('#payAcc option').length < 2) return notify('No Cash / Bank account yet', 'warning', 'Create a Cash or Bank account in Accounts › Chart of Accounts, then reload this page.');
    if (!$('#payAcc').val()) return notify('Select where the money was received', 'warning', 'Cash or bank account.');
    $b.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving…');
    $.post(API, $('#lvPayForm').serialize(), null, 'json').done(function (r) {
      notify('Payment saved', 'success', r.msg);
      setTimeout(function () { location.reload(); }, 700);
    }).fail(function (x) { fail(x); $b.prop('disabled', false).html('<i class="fa fa-check"></i> Save payment'); });
  });

  $('.lv-cxpay').on('click', function () {
    var id = $(this).data('id');
    confirmBox({ title: 'Cancel this payment?', message: 'It is removed from the ledger and the installments are recalculated.', ok: 'Cancel payment', danger: true }, function () {
      $.post(API, { action: 'cancel_payment', pay_id: id }, null, 'json').done(function (r) { notify('Payment cancelled', 'success', r.msg); setTimeout(function () { location.reload(); }, 700); }).fail(fail);
    });
  });
  $('#lvCancelPlan').on('click', function () {
    confirmBox({ title: 'Cancel this plan?', message: 'The sale invoice is removed, the product goes back into stock and the ledger entries are reversed. This cannot be undone.', ok: 'Cancel plan', danger: true }, function () {
      $.post(API, { action: 'cancel_plan', plan_id: PLAN }, null, 'json').done(function (r) { notify('Plan cancelled', 'success', r.msg); setTimeout(function () { location.reload(); }, 900); }).fail(fail);
    });
  });
})(jQuery);
</script>
