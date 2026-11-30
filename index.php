<?php
require_once 'inc.func.php';
$cm->get_header();

$db = $cm->db();
$db->set_charset('utf8mb4');
$SD = "STR_TO_DATE(sale_date, '%d-%m-%Y')";
$PD = "STR_TO_DATE(purchase_date, '%d-%m-%Y')";

// Anchor on the latest month that has sales (or the current month if it has any).
$last = $db->query("SELECT MAX($SD) d FROM sale_invoice")->fetch_assoc()['d'];
$anchor = ($last && $last < date('Y-m-01')) ? $last : date('Y-m-d');
$mStart = date('Y-m-01', strtotime($anchor));
$mEnd   = date('Y-m-t', strtotime($anchor));
$pStart = date('Y-m-01', strtotime("$mStart -1 month"));
$pEnd   = date('Y-m-t', strtotime($pStart));
$isCurrent = $mStart === date('Y-m-01');
$monthLabel = date('F Y', strtotime($mStart));

function one($db, $sql) { return $db->query($sql)->fetch_assoc(); }
$sale  = one($db, "SELECT COALESCE(SUM(net_total),0) t, COUNT(*) n FROM sale_invoice WHERE $SD BETWEEN '$mStart' AND '$mEnd'");
$saleP = one($db, "SELECT COALESCE(SUM(net_total),0) t FROM sale_invoice WHERE $SD BETWEEN '$pStart' AND '$pEnd'");
$pur   = one($db, "SELECT COALESCE(SUM(net_total),0) t, COUNT(*) n FROM purchase_invoice WHERE $PD BETWEEN '$mStart' AND '$mEnd'");
$purP  = one($db, "SELECT COALESCE(SUM(net_total),0) t FROM purchase_invoice WHERE $PD BETWEEN '$pStart' AND '$pEnd'");

// 12 months of sales ending at the anchor month
$from = date('Y-m-01', strtotime("$mStart -11 months"));
$months = [];
for ($i = 0; $i < 12; $i++) { $k = date('Y-m', strtotime("$from +$i months")); $months[$k] = ['t' => 0, 'n' => 0]; }
$r = $db->query("SELECT DATE_FORMAT($SD, '%Y-%m') ym, SUM(net_total) t, COUNT(*) n FROM sale_invoice
                 WHERE $SD BETWEEN '$from' AND '$mEnd' GROUP BY ym");
while ($x = $r->fetch_assoc()) if (isset($months[$x['ym']])) $months[$x['ym']] = ['t' => (float) $x['t'], 'n' => (int) $x['n']];
$yearTotal = array_sum(array_column($months, 't'));

// Top items in the anchor month
$top = $db->query("SELECT p.product_name, SUM(sd.qty) q, SUM(sd.qty * sd.rate) v
    FROM stock_details sd JOIN products p ON p.product_id = sd.product_id
    WHERE sd.si_id > 0 AND STR_TO_DATE(sd.sale_date, '%d-%m-%Y') BETWEEN '$mStart' AND '$mEnd'
    GROUP BY sd.product_id ORDER BY q DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);

// Recent invoices
$recent = $db->query("SELECT si.s_id, si.sale_date, si.net_total, si.receive, ta.trans_acc_name
    FROM sale_invoice si LEFT JOIN trans_acc ta ON ta.trans_acc_id = si.client_id
    ORDER BY si.s_id DESC LIMIT 7")->fetch_all(MYSQLI_ASSOC);

$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
$rs = function ($n) { return 'Rs ' . number_format((float) $n, 0); };
$short = function ($n) { $n = (float) $n; return $n >= 1e7 ? 'Rs ' . round($n / 1e7, 2) . ' Cr' : ($n >= 1e5 ? 'Rs ' . round($n / 1e5, 2) . ' Lac' : 'Rs ' . number_format($n)); };
$delta = function ($cur, $prev) {
    if ($prev <= 0) return '<span class="db-delta">No data for previous month</span>';
    $p = ($cur - $prev) / $prev * 100;
    return '<span class="db-delta ' . ($p >= 0 ? 'up' : 'down') . '"><i class="fa fa-arrow-' . ($p >= 0 ? 'up' : 'down') . '"></i> '
         . number_format(abs($p), 1) . '%</span> vs ' . date('M', strtotime($GLOBALS['pStart']));
};
$max = max(1, max(array_column($months, 't')));
$step = pow(10, floor(log10($max)));
$niceMax = ceil($max / $step) * $step; if ($niceMax / $step <= 3) { $step /= 2; $niceMax = ceil($max / $step) * $step; }
$ticks = []; for ($t = 0; $t <= $niceMax + 1; $t += $niceMax / 4) $ticks[] = $t;
?>
<style>
  .db-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }
  .db-kpi { background: #fff; border: 1px solid var(--line); border-radius: 12px; padding: 16px 18px; box-shadow: var(--sh); }
  .db-kpi .top { display: flex; justify-content: space-between; align-items: center; color: var(--ink-3); font-size: 12px; font-weight: 600; }
  .db-kpi .ic { width: 34px; height: 34px; border-radius: 9px; display: grid; place-items: center; font-size: 15px; }
  .db-kpi .val { font-size: 25px; font-weight: 700; margin: 8px 0 4px; letter-spacing: -.01em; font-variant-numeric: tabular-nums; }
  .db-kpi .sub { font-size: 12px; color: var(--ink-3); }
  .db-delta { font-weight: 700; } .db-delta.up { color: var(--ok); } .db-delta.down { color: var(--bad); }
  a.db-kpi { color: inherit; display: block; transition: .15s; } a.db-kpi:hover { border-color: #cbd5e1; box-shadow: 0 6px 16px rgba(15,23,42,.08); }
  .db-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
  .db-card { background: #fff; border: 1px solid var(--line); border-radius: 12px; box-shadow: var(--sh); margin-bottom: 20px; }
  .db-card > .hd { padding: 14px 18px; border-bottom: 1px solid var(--line); display: flex; justify-content: space-between; align-items: baseline; gap: 10px; }
  .db-card > .hd h3 { margin: 0; font-size: 15px; font-weight: 700; }
  .db-card > .hd small { color: var(--ink-3); font-size: 12px; }
  .db-card > .bd { padding: 16px 18px; }
  .db-quick { display: flex; gap: 8px; }
  /* bar chart */
  .ch { position: relative; display: grid; grid-template-columns: 64px 1fr; height: 270px; }
  .ch-y { position: relative; } .ch-y span { position: absolute; right: 10px; transform: translateY(50%); font-size: 11px; color: var(--mute); font-variant-numeric: tabular-nums; }
  .ch-plot { position: relative; border-bottom: 1px solid #cbd5e1; }
  .ch-grid { position: absolute; left: 0; right: 0; border-top: 1px solid var(--line-2); }
  .ch-bars { position: absolute; inset: 0; display: flex; align-items: flex-end; gap: 2px; }
  .ch-col { flex: 1; height: 100%; display: flex; align-items: flex-end; justify-content: center; cursor: default; position: relative; }
  .ch-bar { width: 58%; max-width: 34px; background: #2563eb; border-radius: 4px 4px 0 0; min-height: 2px; transition: background .15s; }
  .ch-col:hover .ch-bar { background: #1d4ed8; } .ch-col.cur .ch-bar { background: #1e40af; }
  .ch-col:hover { background: rgba(37,99,235,.05); border-radius: 6px 6px 0 0; }
  .ch-x { display: flex; gap: 2px; margin-left: 64px; } .ch-x span { flex: 1; text-align: center; font-size: 11px; color: var(--ink-3); padding-top: 6px; }
  .ch-tip { position: absolute; pointer-events: none; background: #0f172a; color: #fff; border-radius: 8px; padding: 8px 11px; font-size: 12px; white-space: nowrap;
            transform: translate(-50%, -100%); margin-top: -8px; opacity: 0; transition: opacity .12s; z-index: 5; }
  .ch-tip b { display: block; font-size: 13px; } .ch-tip span { color: #94a3b8; }
  /* lists */
  .db-list { list-style: none; margin: 0; padding: 0; }
  .db-list li { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--line-2); }
  .db-list li:last-child { border-bottom: 0; }
  .db-rank { width: 26px; height: 26px; border-radius: 7px; background: var(--line-2); color: var(--ink-3); font-weight: 700; font-size: 12px; display: grid; place-items: center; flex: none; }
  .db-list li:first-child .db-rank { background: #fef3c7; color: #b45309; }
  .db-list .nm { flex: 1; min-width: 0; } .db-list .nm div { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .db-list .nm small { color: var(--ink-3); }
  .db-meter { height: 4px; border-radius: 2px; background: var(--line-2); margin-top: 5px; } .db-meter i { display: block; height: 100%; border-radius: 2px; background: #2563eb; }
  .db-list .v { font-weight: 700; font-variant-numeric: tabular-nums; text-align: right; }
  .db-pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; }
  .db-pill.ok { background: var(--ok-50); color: var(--ok); } .db-pill.due { background: var(--warn-50); color: var(--warn); }
  .db-note { background: var(--warn-50); border: 1px solid #fde68a; color: #92400e; border-radius: 10px; padding: 9px 14px; margin-bottom: 16px; font-size: 12.5px; }
  @media (max-width: 1200px) { .db-kpis { grid-template-columns: repeat(2, 1fr); } .db-grid { grid-template-columns: 1fr; } }
  @media (max-width: 600px)  { .db-kpis { grid-template-columns: 1fr; } }
</style>

<div class="content-wrapper" id="loadpage">
 <section class="content">
  <?php $cm->page_header('Dashboard', 'Welcome back — here is how the business is doing.',
      '<a class="btn btn-default" href="purchase"><i class="fa fa-truck"></i> New Purchase</a>'
    . '<a class="btn btn-primary" href="sale_invoice"><i class="fa fa-plus"></i> New Sale</a>'); ?>

  <?php if (!$isCurrent): ?>
  <div class="db-note"><i class="fa fa-info-circle"></i> No sales recorded yet in <?= date('F Y') ?>. Showing <b><?= $e($monthLabel) ?></b>, the latest month with sales.</div>
  <?php endif; ?>

  <div class="db-kpis">
    <div class="db-kpi">
      <div class="top">Sales · <?= $e(date('M Y', strtotime($mStart))) ?><span class="ic" style="background:#eff6ff;color:#2563eb"><i class="fa fa-shopping-cart"></i></span></div>
      <div class="val"><?= $short($sale['t']) ?></div>
      <div class="sub"><?= $delta($sale['t'], $saleP['t']) ?> · <?= number_format($sale['n']) ?> invoices</div>
    </div>
    <div class="db-kpi">
      <div class="top">Purchases · <?= $e(date('M Y', strtotime($mStart))) ?><span class="ic" style="background:#fffbeb;color:#d97706"><i class="fa fa-truck"></i></span></div>
      <div class="val"><?= $short($pur['t']) ?></div>
      <div class="sub"><?= $delta($pur['t'], $purP['t']) ?> · <?= number_format($pur['n']) ?> bills</div>
    </div>
    <a class="db-kpi" href="stockList">
      <div class="top">Stock value (at cost)<span class="ic" style="background:#f0fdf4;color:#16a34a"><i class="fa fa-cubes"></i></span></div>
      <div class="val" id="kStock">…</div>
      <div class="sub" id="kStockSub">Quantity in hand × purchase price</div>
    </a>
    <a class="db-kpi" href="products">
      <div class="top">Out of stock<span class="ic" style="background:#fef2f2;color:#dc2626"><i class="fa fa-exclamation-triangle"></i></span></div>
      <div class="val" id="kOut">…</div>
      <div class="sub" id="kOutSub">Products with zero or less in hand</div>
    </a>
  </div>

  <div class="db-grid">
    <div>
      <div class="db-card">
        <div class="hd"><h3>Monthly sales</h3><small><?= $e(date('M Y', strtotime($from))) ?> – <?= $e(date('M Y', strtotime($mStart))) ?> · total <?= $rs($yearTotal) ?></small></div>
        <div class="bd">
          <div class="ch" id="chart" role="img" aria-label="Monthly sales for the last 12 months">
            <div class="ch-y"><?php foreach ($ticks as $t): ?><span style="bottom:<?= $t / $niceMax * 100 ?>%"><?= $t >= 1e5 ? round($t / 1e5, 1) . 'L' : ($t >= 1e3 ? round($t / 1e3) . 'k' : $t) ?></span><?php endforeach; ?></div>
            <div class="ch-plot">
              <?php foreach ($ticks as $t) if ($t > 0): ?><div class="ch-grid" style="bottom:<?= $t / $niceMax * 100 ?>%"></div><?php endif; ?>
              <div class="ch-bars">
                <?php foreach ($months as $k => $m): ?>
                <div class="ch-col<?= $k === date('Y-m', strtotime($mStart)) ? ' cur' : '' ?>"
                     data-m="<?= $e(date('F Y', strtotime("$k-01"))) ?>" data-t="<?= $e($rs($m['t'])) ?>" data-n="<?= $m['n'] ?>">
                  <div class="ch-bar" style="height:<?= $m['t'] / $niceMax * 100 ?>%"></div>
                </div>
                <?php endforeach; ?>
              </div>
              <div class="ch-tip" id="chTip"></div>
            </div>
          </div>
          <div class="ch-x"><?php foreach ($months as $k => $m): ?><span><?= date('M', strtotime("$k-01")) ?></span><?php endforeach; ?></div>
        </div>
      </div>

      <div class="db-card">
        <div class="hd"><h3>Recent sale invoices</h3><a href="invList">View all <i class="fa fa-angle-right"></i></a></div>
        <div class="table-responsive" style="border:0;margin:0;border-radius:0 0 12px 12px">
          <table class="table">
            <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th class="num">Amount</th><th>Payment</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $x): $paid = (float) $x['receive'] >= (float) $x['net_total']; ?>
              <tr>
                <td><b>#<?= (int) $x['s_id'] ?></b></td>
                <td><?= $e($x['sale_date']) ?></td>
                <td><?= $e($x['trans_acc_name'] ?: 'Walk-in customer') ?></td>
                <td class="num"><?= $rs($x['net_total']) ?></td>
                <td><span class="db-pill <?= $paid ? 'ok' : 'due' ?>"><?= $paid ? 'Paid' : 'Due ' . $rs($x['net_total'] - $x['receive']) ?></span></td>
              </tr>
            <?php endforeach; if (!$recent): ?>
              <tr><td colspan="5" class="text-center text-muted" style="padding:30px">No invoices yet.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div>
      <div class="db-card">
        <div class="hd"><h3>Top selling items</h3><small><?= $e($monthLabel) ?></small></div>
        <div class="bd" style="padding-top:6px;padding-bottom:6px">
          <ul class="db-list">
          <?php $tq = $top ? max(1, (float) $top[0]['q']) : 1; foreach ($top as $i => $t): ?>
            <li><span class="db-rank"><?= $i + 1 ?></span>
              <div class="nm"><div title="<?= $e($t['product_name']) ?>"><?= $e($t['product_name']) ?></div>
                <div class="db-meter"><i style="width:<?= round($t['q'] / $tq * 100) ?>%"></i></div></div>
              <div class="v"><?= number_format($t['q']) ?><br><small class="text-muted" style="font-weight:500">units</small></div></li>
          <?php endforeach; if (!$top): ?>
            <li class="text-muted">No items sold in this month.</li>
          <?php endif; ?>
          </ul>
        </div>
        <div style="padding:10px 18px;border-top:1px solid var(--line);text-align:center"><a href="reports/topProduct">Full report <i class="fa fa-angle-right"></i></a></div>
      </div>

      <div class="db-card">
        <div class="hd"><h3>Quick actions</h3></div>
        <div class="bd" style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <a class="btn btn-default" href="sale_invoice"><i class="fa fa-shopping-cart"></i> Sale</a>
          <a class="btn btn-default" href="purchase"><i class="fa fa-truck"></i> Purchase</a>
          <a class="btn btn-default" href="products"><i class="fa fa-cube"></i> Products</a>
          <a class="btn btn-default" href="accounts/transactions"><i class="fa fa-exchange"></i> Transaction</a>
          <a class="btn btn-default" href="accounts/ledger"><i class="fa fa-book"></i> Ledger</a>
          <a class="btn btn-default" href="reports/profitLoss"><i class="fa fa-balance-scale"></i> Profit &amp; Loss</a>
        </div>
      </div>
    </div>
  </div>
 </section>
</div>
<?php $cm->get_footer(); ?>
<script>
(function ($) {
  // KPI: stock figures from the products API
  $.post('ajax_call/product_action', { action: 'stats' }).done(function (r) {
    var s = r.stats, v = +s.stock_value;
    $('#kStock').text(v >= 1e7 ? 'Rs ' + (v / 1e7).toFixed(2) + ' Cr' : v >= 1e5 ? 'Rs ' + (v / 1e5).toFixed(2) + ' Lac' : 'Rs ' + Math.round(v).toLocaleString());
    $('#kOut').text((+s.out_of_stock).toLocaleString());
    $('#kOutSub').text('of ' + (+s.total).toLocaleString() + ' products' + (+s.low_stock ? ' · ' + s.low_stock + ' low' : ''));
  }).fail(function () { $('#kStock,#kOut').text('—'); });

  // Chart tooltip
  var $tip = $('#chTip'), $plot = $('.ch-plot');
  $('.ch-col').on('mouseenter', function () {
    var $c = $(this), bar = $c.find('.ch-bar')[0], p = $plot[0].getBoundingClientRect(), b = bar.getBoundingClientRect();
    $tip.html('<b>' + $c.data('t') + '</b>' + $c.data('m') + ' <span>· ' + $c.data('n') + ' invoices</span>')
        .css({ left: b.left - p.left + b.width / 2, top: b.top - p.top, opacity: 1 });
  }).on('mouseleave', function () { $tip.css('opacity', 0); });
})(jQuery);
</script>
