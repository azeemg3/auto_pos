<?php
require_once 'inc.func.php';
require_once 'php_classes/LeaseHelper.php';
$cm->get_header("");
date_default_timezone_set('Asia/Karachi');
$db = $cm->db();
$db->set_charset('utf8mb4');
$h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };

$days = isset($_GET['days']) ? max(0, min(90, (int) $_GET['days'])) : 7;
$upto = date('Y-m-d', strtotime("+$days days"));
$rows = lease_all($db, "SELECT li.inst_no, li.due_date, li.amount, li.paid_amount, li.status, lp.plan_id, lp.tenure_months, lp.cust_phone,
                               t.trans_acc_name, pr.product_name
                        FROM lease_installments li
                        JOIN lease_plans lp ON lp.plan_id = li.plan_id
                        LEFT JOIN trans_acc t ON t.trans_acc_id = lp.client_id
                        LEFT JOIN products pr ON pr.product_id = lp.product_id
                        WHERE lp.status = 'active' AND li.status <> 'paid' AND li.due_date <= ?
                        ORDER BY li.due_date, lp.plan_id, li.inst_no", 's', [$upto]);
$today = date('Y-m-d');
$sum = ['late' => 0, 'today' => 0, 'soon' => 0]; $cnt = ['late' => 0, 'today' => 0, 'soon' => 0];
foreach ($rows as &$r) {
    $r['bal'] = (float) $r['amount'] - (float) $r['paid_amount'];
    $r['diff'] = (int) round((strtotime($r['due_date']) - strtotime($today)) / 86400);
    $r['grp'] = $r['diff'] < 0 ? 'late' : ($r['diff'] === 0 ? 'today' : 'soon');
    $sum[$r['grp']] += $r['bal']; $cnt[$r['grp']]++;
}
unset($r);
$biz = $cm->biz('name');
echo lease_css();
?>
<div class="content-wrapper ls" id="loadpage">
 <section class="content">
  <?php $cm->page_header(null, null, '<a class="btn btn-default" href="lease_list"><i class="fa fa-list"></i> Lease plans</a>'); ?>

  <div class="ls-kpis">
    <div class="ls-kpi"><div class="ic" style="background:#fee2e2;color:#b91c1c"><i class="fa fa-exclamation-triangle"></i></div>
      <div><small>Overdue</small><b style="color:#b91c1c">Rs <?= lease_money($sum['late']) ?></b><em><?= $cnt['late'] ?> installments</em></div></div>
    <div class="ls-kpi"><div class="ic" style="background:#fef3c7;color:#b45309"><i class="fa fa-clock-o"></i></div>
      <div><small>Due today</small><b>Rs <?= lease_money($sum['today']) ?></b><em><?= $cnt['today'] ?> installments</em></div></div>
    <div class="ls-kpi"><div class="ic" style="background:#eff6ff;color:#1d4ed8"><i class="fa fa-calendar"></i></div>
      <div><small>Next <?= $days ?> days</small><b>Rs <?= lease_money($sum['soon']) ?></b><em><?= $cnt['soon'] ?> installments</em></div></div>
  </div>

  <div class="ls-card">
   <div class="hd"><h3>Installments to collect <small><?= count($rows) ?></small></h3>
     <form method="get" class="form-inline" style="display:flex;gap:6px;align-items:center">
       <span class="ls-muted">Show due up to</span>
       <select name="days" class="form-control input-sm" onchange="this.form.submit()">
         <?php foreach ([0 => 'today (overdue + today)', 7 => '7 days ahead', 15 => '15 days ahead', 30 => '30 days ahead', 60 => '60 days ahead'] as $v => $l)
             echo '<option value="' . $v . '"' . ($v === $days ? ' selected' : '') . '>' . $l . '</option>'; ?>
       </select></form>
   </div>
   <div class="table-responsive" style="border:0;margin:0">
    <table class="ls-tbl">
     <thead><tr><th>Due date</th><th>Plan</th><th>Client</th><th>Product</th><th>Inst.</th><th class="r">Amount due</th><th>Status</th><th></th></tr></thead>
     <tbody>
     <?php foreach ($rows as $r):
        $id = (int) $r['plan_id'];
        $badge = $r['grp'] === 'late' ? lease_badge('overdue', -$r['diff'] . ' day' . (-$r['diff'] == 1 ? '' : 's') . ' late')
               : ($r['grp'] === 'today' ? '<span class="ls-b ls-b-amber">Due today</span>' : '<span class="ls-b ls-b-blue">In ' . $r['diff'] . ' day' . ($r['diff'] == 1 ? '' : 's') . '</span>');
        if ($r['status'] === 'partial') $badge .= ' ' . lease_badge('partial');
        $wa = $cm->wa_phone($r['cust_phone']);
        $msg = "Assalam o Alaikum " . $r['trans_acc_name'] . ",\nYour installment #" . $r['inst_no'] . " of Rs " . lease_money($r['bal'])
             . " for " . $r['product_name'] . ($r['grp'] === 'late' ? " was due on " : " is due on ") . lease_nice($r['due_date'])
             . ".\nPlan " . lease_no($id) . "\n" . $biz; ?>
       <tr class="<?= $r['grp'] === 'late' ? 'is-overdue' : '' ?>">
         <td><b><?= $h(lease_nice($r['due_date'])) ?></b></td>
         <td><a href="lease_view?id=<?= $id ?>"><?= $h(lease_no($id)) ?></a></td>
         <td><b><?= $h($r['trans_acc_name']) ?></b><?= $r['cust_phone'] ? '<div class="ls-muted" style="font-size:11.5px"><a href="tel:' . $h($r['cust_phone']) . '">' . $h($r['cust_phone']) . '</a></div>' : '' ?></td>
         <td><?= $h($r['product_name']) ?></td>
         <td class="ls-muted"><?= (int) $r['inst_no'] ?> / <?= (int) $r['tenure_months'] ?></td>
         <td class="r ls-num"><b><?= lease_money($r['bal']) ?></b></td>
         <td><?= $badge ?></td>
         <td class="text-right" style="white-space:nowrap">
           <?php if ($wa): ?><a class="btn btn-default btn-xs" style="color:#16a34a" target="_blank" title="WhatsApp reminder" href="https://wa.me/<?= $h($wa) ?>?text=<?= rawurlencode($msg) ?>"><i class="fa fa-whatsapp"></i></a><?php endif; ?>
           <a class="btn btn-primary btn-xs" style="background:#0f766e;border-color:#0f766e" href="lease_view?id=<?= $id ?>&pay=1"><i class="fa fa-money"></i> Receive</a>
         </td>
       </tr>
     <?php endforeach; ?>
     <?php if (!$rows): ?><tr><td colspan="8" class="text-center" style="padding:40px"><i class="fa fa-check-circle" style="font-size:32px;color:#22c55e"></i><br><b>Nothing due</b><div class="ls-muted">No unpaid installments in this period.</div></td></tr><?php endif; ?>
     </tbody>
    </table>
   </div>
  </div>
 </section>
</div>
<?php $cm->get_footer(""); ?>
