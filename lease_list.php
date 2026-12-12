<?php
require_once 'inc.func.php';
require_once 'php_classes/LeaseHelper.php';
$cm->get_header("");
date_default_timezone_set('Asia/Karachi');
$db = $cm->db();
$db->set_charset('utf8mb4');

// KPI tiles
$k = lease_row($db, "SELECT
    SUM(lp.status = 'active') active,
    SUM(lp.status = 'completed') completed,
    COALESCE(SUM(CASE WHEN lp.status = 'active' THEN lp.financed_amount - COALESCE(x.paid, 0) END), 0) receivable,
    COALESCE(SUM(CASE WHEN lp.status = 'active' THEN x.od_amt END), 0) od_amt,
    SUM(lp.status = 'active' AND x.od_cnt > 0) od_plans
  FROM lease_plans lp
  LEFT JOIN (SELECT plan_id, SUM(paid_amount) paid,
                    SUM(status <> 'paid' AND due_date < CURDATE()) od_cnt,
                    SUM(CASE WHEN status <> 'paid' AND due_date < CURDATE() THEN amount - paid_amount ELSE 0 END) od_amt
             FROM lease_installments GROUP BY plan_id) x ON x.plan_id = lp.plan_id");
$month = lease_row($db, "SELECT COALESCE(SUM(p.amount + p.fine), 0) got, COUNT(*) n FROM lease_payments p
                         WHERE p.status = 'ok' AND p.pay_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
$monthAdv = lease_row($db, "SELECT COALESCE(SUM(advance), 0) a FROM lease_plans WHERE status <> 'cancelled' AND plan_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
$dueWeek = lease_row($db, "SELECT COUNT(*) n, COALESCE(SUM(li.amount - li.paid_amount), 0) amt FROM lease_installments li
                           JOIN lease_plans lp ON lp.plan_id = li.plan_id
                           WHERE lp.status = 'active' AND li.status <> 'paid' AND li.due_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY");
$st = isset($_GET['st']) ? $_GET['st'] : '';
echo lease_css();
?>
<style>
  .ll-filters { display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:12px; }
  .ll-tabs { display:flex; gap:6px; flex-wrap:wrap; }
  .ll-tabs button { border:1px solid #cbd5e1; background:#fff; border-radius:999px; padding:5px 14px; font-weight:600; font-size:12.5px; color:#475569; }
  .ll-tabs button.on { background:#0f766e; border-color:#0f766e; color:#fff; }
  .ls-kpi { cursor:pointer; transition:.15s; } .ls-kpi:hover { border-color:#14b8a6; }
  #leaseTable td { vertical-align:middle; }
</style>
<div class="content-wrapper ls" id="loadpage">
 <section class="content">
  <?php $cm->page_header(null, null,
      '<a class="btn btn-default" href="lease_due"><i class="fa fa-bell-o"></i> Due installments</a> '
    . '<a class="btn btn-primary" href="lease_new" style="background:#0f766e;border-color:#0f766e"><i class="fa fa-plus"></i> New lease plan</a>'); ?>

  <div class="ls-kpis">
    <div class="ls-kpi" data-st="active"><div class="ic" style="background:#ccfbf1;color:#0f766e"><i class="fa fa-calendar-check-o"></i></div>
      <div><small>Active plans</small><b><?= (int) $k['active'] ?></b><em><?= (int) $k['completed'] ?> completed</em></div></div>
    <div class="ls-kpi" data-st="active"><div class="ic" style="background:#eff6ff;color:#1d4ed8"><i class="fa fa-hourglass-half"></i></div>
      <div><small>To be collected</small><b>Rs <?= lease_money($k['receivable']) ?></b><em>remaining on active plans</em></div></div>
    <div class="ls-kpi" data-st="overdue"><div class="ic" style="background:#fee2e2;color:#b91c1c"><i class="fa fa-exclamation-triangle"></i></div>
      <div><small>Overdue</small><b style="color:#b91c1c">Rs <?= lease_money($k['od_amt']) ?></b><em><?= (int) $k['od_plans'] ?> plan<?= (int) $k['od_plans'] == 1 ? '' : 's' ?> late</em></div></div>
    <a class="ls-kpi" href="lease_due" style="text-decoration:none"><div class="ic" style="background:#fef3c7;color:#b45309"><i class="fa fa-bell"></i></div>
      <div><small>Due next 7 days</small><b>Rs <?= lease_money($dueWeek['amt']) ?></b><em><?= (int) $dueWeek['n'] ?> installment<?= (int) $dueWeek['n'] == 1 ? '' : 's' ?></em></div></a>
    <div class="ls-kpi" style="cursor:default"><div class="ic" style="background:#dcfce7;color:#15803d"><i class="fa fa-money"></i></div>
      <div><small>Collected this month</small><b>Rs <?= lease_money((float) $month['got'] + (float) $monthAdv['a']) ?></b><em><?= (int) $month['n'] ?> payment<?= (int) $month['n'] == 1 ? '' : 's' ?> + advances</em></div></div>
  </div>

  <div class="ls-card"><div class="bd">
    <div class="ll-filters">
      <div class="ll-tabs" id="llTabs">
        <button data-st="" class="<?= $st === '' ? 'on' : '' ?>">All</button>
        <button data-st="active" class="<?= $st === 'active' ? 'on' : '' ?>">Active</button>
        <button data-st="overdue" class="<?= $st === 'overdue' ? 'on' : '' ?>">Overdue</button>
        <button data-st="completed" class="<?= $st === 'completed' ? 'on' : '' ?>">Completed</button>
        <button data-st="cancelled" class="<?= $st === 'cancelled' ? 'on' : '' ?>">Cancelled</button>
      </div>
      <div style="min-width:240px;margin-left:auto"><select id="llClient" style="width:100%"><option value="">All clients</option><?= $cm->all_clients() ?></select></div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover" id="leaseTable" style="width:100%">
        <thead><tr><th>Plan</th><th>Client</th><th>Product</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Remaining</th><th>Next due</th><th style="min-width:120px">Progress</th><th>Status</th><th></th></tr></thead>
        <tbody></tbody>
      </table>
    </div>
  </div></div>
 </section>
</div>
<?php $cm->get_footer(""); ?>
<script>
(function ($) {
  var st = <?= json_encode($st) ?>;
  $('#llClient').select2({ width: '100%', placeholder: 'All clients', allowClear: true });
  var table = initServerTable('#leaseTable', 'ajax_call/get_lease_list', {
    extraData: function (d) { d.st = st; d.client_id = $('#llClient').val() || ''; },
    columns: [null, null, null, { className: 'text-right' }, { className: 'text-right' }, { className: 'text-right' }, null,
              { orderable: false }, { orderable: false }, { orderable: false, className: 'text-right', width: '70px' }],
    language: { searchPlaceholder: 'Plan no, client, product, phone, CNIC', emptyTable: 'No lease plans yet — create one with “New lease plan”.', zeroRecords: 'No matching plans' },
    createdRow: function (row) { $(row).css('cursor', 'pointer'); }
  });
  function setSt(v) { st = v; $('#llTabs button').removeClass('on').filter('[data-st="' + v + '"]').addClass('on'); table.ajax.reload(); }
  $('#llTabs').on('click', 'button', function () { setSt($(this).data('st')); });
  $('.ls-kpi[data-st]').on('click', function () { setSt($(this).data('st')); });
  $('#llClient').on('change', function () { table.ajax.reload(); });
  $('#leaseTable tbody').on('click', 'tr', function (e) {
    if ($(e.target).closest('a,button').length) return;
    var id = (this.id || '').replace('lp', ''); if (id) location.href = 'lease_view?id=' + id;
  });
})(jQuery);
</script>
