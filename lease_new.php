<?php
require_once 'inc.func.php';
require_once 'php_classes/LeaseHelper.php';
$cm->get_header("");
date_default_timezone_set('Asia/Karachi');
$today = date('d-m-Y');
$firstDue = date('d-m-Y', strtotime(lease_add_months(date('Y-m-d'), 1)));
$preClient = isset($_GET['client']) ? (int) $_GET['client'] : 0;
echo lease_css();
?>
<style>
  .ln-grid { display:grid; grid-template-columns:minmax(0,1fr) 360px; gap:20px; align-items:start; }
  .ln-row { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:14px; }
  .ln-row + .ln-row { margin-top:14px; }
  .ln-row label { display:block; font-weight:600; font-size:12.5px; color:#334155; margin-bottom:5px; }
  .ln-row .form-control { height:38px; border-radius:8px; }
  .ln-row textarea.form-control { height:auto; }
  .ln-step { display:inline-grid; place-items:center; width:22px; height:22px; border-radius:50%; background:#14b8a6; color:#fff; font-size:12px; font-weight:700; margin-right:8px; }
  .ln-chips { display:flex; flex-wrap:wrap; gap:8px; }
  .ln-chip { border:1.5px solid #cbd5e1; background:#fff; border-radius:999px; padding:6px 14px; font-weight:600; font-size:13px; cursor:pointer; color:#334155; }
  .ln-chip:hover { border-color:#14b8a6; color:#0f766e; }
  .ln-chip.on { background:#14b8a6; border-color:#14b8a6; color:#fff; }
  .ln-chip-in { width:90px; height:34px; border:1.5px solid #cbd5e1; border-radius:999px; padding:0 12px; text-align:center; outline:none; }
  .ln-chip-in:focus { border-color:#14b8a6; }
  .ln-cust { display:flex; gap:10px; flex-wrap:wrap; margin-top:12px; }
  .ln-cust .c { padding:8px 12px; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc; font-size:12px; }
  .ln-cust .c small { display:block; font-size:10.5px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#64748b; }
  .ln-cust .c b { font-size:14px; font-variant-numeric:tabular-nums; }
  .ln-cust .c.red { background:#fef2f2; border-color:#fecaca; } .ln-cust .c.red b { color:#b91c1c; }
  .ln-prod { margin-top:10px; font-size:12.5px; color:#475569; display:flex; gap:12px; flex-wrap:wrap; }
  .ln-prod .out { color:#b91c1c; font-weight:600; }
  .ln-hint { font-size:11.5px; color:#64748b; margin-top:4px; }
  .ln-hint.warn { color:#b45309; font-weight:600; } .ln-hint.bad { color:#b91c1c; font-weight:600; }
  .ln-sum { position:sticky; top:16px; }
  .sm-r { display:flex; justify-content:space-between; padding:6px 0; font-variant-numeric:tabular-nums; gap:10px; }
  .sm-r span { color:#475569; } .sm-r b { font-size:14px; }
  .sm-big { margin:10px -18px; padding:14px 18px; background:#0f766e; color:#fff; }
  .sm-big span { color:#ccfbf1; font-size:11.5px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; display:block; }
  .sm-big b { font-size:28px; font-variant-numeric:tabular-nums; } .sm-big em { font-style:normal; color:#ccfbf1; font-size:13px; }
  .ln-sched { max-height:340px; overflow:auto; border:1px solid #e2e8f0; border-radius:10px; margin-top:12px; }
  .ln-sched table { width:100%; font-size:12.5px; } .ln-sched th { position:sticky; top:0; }
  .ln-actions { display:grid; gap:8px; margin-top:14px; } .ln-actions .btn { height:44px; font-size:15px; }
  .ls-done .modal-content { text-align:center; padding:30px 24px 24px; }
  .ls-done .ok { width:64px; height:64px; border-radius:50%; background:#ccfbf1; color:#0f766e; display:grid; place-items:center; font-size:30px; margin:0 auto 14px; }
  .ls-done .btns { display:flex; gap:8px; justify-content:center; flex-wrap:wrap; margin-top:18px; }
  @media (max-width:1200px) { .ln-grid { grid-template-columns:1fr; } .ln-sum { position:static; } }
</style>

<div class="content-wrapper ls" id="loadpage">
 <section class="content">
  <?php $cm->page_header(null, null,
      '<a class="btn btn-default" href="lease_list"><i class="fa fa-list"></i> Lease plans</a> '
    . '<a class="btn btn-default" href="lease_due"><i class="fa fa-bell-o"></i> Due installments</a>'); ?>

  <form id="lnForm" onsubmit="return false" autocomplete="off">
  <div class="ln-grid">
   <div>
    <!-- 1. Customer -->
    <div class="ls-card">
     <div class="hd"><h3><span class="ln-step">1</span>Customer</h3><a href="accounts/clients" target="_blank" class="btn btn-default btn-xs"><i class="fa fa-user-plus"></i> Add new client</a></div>
     <div class="bd">
      <div class="ln-row">
        <div style="grid-column:1/-1">
          <label for="lnClient">Client <span class="text-danger">*</span></label>
          <select name="client_id" id="lnClient" style="width:100%"><option value="">Select client…</option><?php echo $cm->all_clients($preClient); ?></select>
          <div class="ln-cust" id="lnCust"></div>
        </div>
      </div>
      <div class="ln-row">
        <div><label>Phone</label><input class="form-control" name="cust_phone" id="cPhone" placeholder="03xx-xxxxxxx" maxlength="20"></div>
        <div><label>CNIC</label><input class="form-control cnic" name="cust_cnic" id="cCnic" placeholder="12345-1234567-1" maxlength="15"></div>
        <div style="grid-column:span 2"><label>Address</label><input class="form-control" name="cust_address" id="cAddr" placeholder="House, street, area, city" maxlength="255"></div>
      </div>
     </div>
    </div>

    <!-- 2. Guarantor -->
    <div class="ls-card">
     <div class="hd"><h3><span class="ln-step">2</span>Guarantor <small>optional</small></h3></div>
     <div class="bd"><div class="ln-row">
        <div><label>Name</label><input class="form-control" name="guarantor_name" id="gName" maxlength="150"></div>
        <div><label>Phone</label><input class="form-control" name="guarantor_phone" id="gPhone" placeholder="03xx-xxxxxxx" maxlength="20"></div>
        <div><label>CNIC</label><input class="form-control cnic" name="guarantor_cnic" id="gCnic" placeholder="12345-1234567-1" maxlength="15"></div>
     </div></div>
    </div>

    <!-- 3. Product & price -->
    <div class="ls-card">
     <div class="hd"><h3><span class="ln-step">3</span>Product &amp; price</h3></div>
     <div class="bd">
      <div class="ln-row">
        <div style="grid-column:1/-1">
          <label>Product <span class="text-danger">*</span></label>
          <select id="lnProduct" style="width:100%"></select>
          <div class="ln-prod" id="lnProdInfo"></div>
        </div>
      </div>
      <div class="ln-row">
        <div><label>Quantity</label><input class="form-control text-right" name="qty" id="lnQty" value="1" inputmode="numeric"></div>
        <div><label>Total price (Rs) <span class="text-danger">*</span></label><input class="form-control text-right" name="total_price" id="lnTotal" inputmode="decimal" placeholder="0"><div class="ln-hint" id="lnTotalHint"></div></div>
        <div><label>Advance / down payment (Rs)</label><input class="form-control text-right" name="advance" id="lnAdv" inputmode="decimal" placeholder="0"><div class="ln-hint" id="lnAdvHint"></div></div>
        <div id="lnAdvAccWrap" style="display:none"><label>Advance received in <span class="text-danger">*</span></label>
          <?php $cashOpts = trim($cm->cashBank_acc()); ?>
          <select class="form-control" name="advance_acc_id" id="lnAdvAcc"><option value=""><?php echo $cashOpts === '' ? 'No Cash / Bank account yet' : 'Cash / Bank…'; ?></option><?php echo $cashOpts; ?></select>
          <?php if ($cashOpts === ''): ?><div class="ln-hint bad">Add a <b>Cash</b> or <b>Bank</b> account in <a href="accounts/transacc" target="_blank">Chart of Accounts</a>, then reload this page.</div><?php endif; ?></div>
      </div>
     </div>
    </div>

    <!-- 4. Tenure -->
    <div class="ls-card">
     <div class="hd"><h3><span class="ln-step">4</span>Installments</h3></div>
     <div class="bd">
      <label style="font-weight:600;font-size:12.5px;color:#334155">Tenure (months) <span class="text-danger">*</span></label>
      <div class="ln-chips" id="lnTenureChips">
        <?php foreach ([3, 6, 9, 12, 18, 24, 36] as $m) echo '<button type="button" class="ln-chip" data-m="' . $m . '">' . $m . ' months</button>'; ?>
        <input class="ln-chip-in" id="lnTenureCustom" placeholder="Other" inputmode="numeric" maxlength="2">
      </div>
      <input type="hidden" name="tenure" id="lnTenure">
      <div class="ln-row" style="margin-top:16px">
        <div><label>Monthly installment (Rs) <span class="text-danger">*</span></label><input class="form-control text-right" name="monthly" id="lnMonthly" inputmode="decimal" placeholder="0"><div class="ln-hint" id="lnMonthlyHint">Calculated automatically — you can change it.</div></div>
        <div><label>Plan date</label><input class="form-control date" name="plan_date" id="lnDate" value="<?php echo $today; ?>"></div>
        <div><label>First installment due</label><input class="form-control date" name="first_due_date" id="lnFirst" value="<?php echo $firstDue; ?>"></div>
      </div>
      <div class="ln-row"><div style="grid-column:1/-1"><label>Notes</label><textarea class="form-control" name="notes" rows="2" maxlength="2000" placeholder="Serial / IMEI / chassis no., terms agreed…"></textarea></div></div>
     </div>
    </div>
   </div>

   <!-- Summary -->
   <div class="ln-sum">
    <div class="ls-card">
     <div class="hd"><h3>Plan summary</h3><span id="smState"></span></div>
     <div class="bd">
      <div class="sm-r"><span>Total price</span><b id="smTotal">0</b></div>
      <div class="sm-r"><span>− Advance</span><b id="smAdv">0</b></div>
      <div class="sm-r" style="border-top:1px dashed #e2e8f0;margin-top:4px;padding-top:8px"><span>On installments</span><b id="smFin">0</b></div>
      <div class="sm-big"><span>Monthly installment</span><b id="smMonthly">—</b> <em id="smTenure"></em></div>
      <div class="sm-r"><span>Last installment</span><b id="smLast">—</b></div>
      <div class="sm-r"><span>Last due date</span><b id="smEnd">—</b></div>
      <div class="ln-sched"><table class="ls-tbl"><thead><tr><th>#</th><th>Due date</th><th class="r">Amount</th></tr></thead><tbody id="smSched"><tr><td colspan="3" class="ls-muted text-center" style="padding:20px">Enter a price and choose a tenure to see the schedule.</td></tr></tbody></table></div>
      <div class="ln-actions">
        <button type="button" class="btn btn-primary" id="lnSave" style="background:#0f766e;border-color:#0f766e"><i class="fa fa-check"></i> Create plan</button>
      </div>
     </div>
    </div>
   </div>
  </div>
  </form>
 </section>

 <div class="modal fade ls-done" id="lnDone" tabindex="-1"><div class="modal-dialog" style="max-width:440px"><div class="modal-content">
   <div class="ok"><i class="fa fa-check"></i></div>
   <h3 style="margin:0 0 6px;font-weight:700">Plan created</h3>
   <p class="ls-muted" id="lnDoneTxt"></p>
   <div class="btns">
     <a class="btn btn-default" id="lnDonePrint" target="_blank"><i class="fa fa-print"></i> Print schedule</a>
     <a class="btn btn-primary" id="lnDoneView" style="background:#0f766e;border-color:#0f766e"><i class="fa fa-eye"></i> Open plan</a>
     <a class="btn btn-default" href="lease_new"><i class="fa fa-plus"></i> New plan</a>
   </div>
 </div></div></div>
</div>

<?php $cm->get_footer(""); ?>
<script>
(function ($) {
  var API = 'ajax_call/lease_action', SALE = 'ajax_call/sale_helper';
  var product = null, monthlyTouched = false, saving = false;
  var MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

  function esc(s) { return s == null ? '' : String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function num(v) { v = parseFloat(String(v == null ? '' : v).replace(/,/g, '')); return isFinite(v) ? v : 0; }
  function r2(n) { return Math.round(n * 100) / 100; }
  function fmt(n) { return 'Rs ' + num(n).toLocaleString('en-PK', { maximumFractionDigits: 2 }); }
  function parseDmy(s) { var m = /^(\d{2})-(\d{2})-(\d{4})$/.exec(String(s || '').trim()); return m ? new Date(+m[3], +m[2] - 1, +m[1]) : null; }
  function addMonths(d, i) { var y = d.getFullYear(), m = d.getMonth() + i, day = d.getDate(); var last = new Date(y, m + 1, 0).getDate(); return new Date(y, m, Math.min(day, last)); }
  function nice(d) { return ('0' + d.getDate()).slice(-2) + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear(); }
  function fail(x) { if (x && x.status === 401) { location.href = 'login'; return; } notify('Could not save', 'error', (x && x.responseJSON && x.responseJSON.msg) || 'Please try again.'); }

  /* ---------- client ---------- */
  var $client = $('#lnClient').select2({ width: '100%', placeholder: 'Select client…' });
  $client.on('change', function () {
    var id = $client.val(); $('#lnCust').empty();
    if (!id) return;
    $('#lnCust').html('<span class="ls-muted"><i class="fa fa-spinner fa-spin"></i> Loading…</span>');
    $.post(API, { action: 'client_info', client_id: id }, null, 'json').done(function (r) {
      var b = r.balance, h = '<div class="c' + (b > 0.5 ? ' red' : '') + '"><small>Ledger balance</small><b>' + (b > 0.5 ? 'Dr ' : b < -0.5 ? 'Cr ' : '') + fmt(Math.abs(b)) + '</b></div>' +
        '<div class="c"><small>Lease plans</small><b>' + r.plans + '</b> <span class="ls-muted">(' + r.active + ' active)</span></div>';
      if (r.overdue_count) h += '<div class="c red"><small>Overdue now</small><b>' + fmt(r.overdue_amount) + '</b> <span>· ' + r.overdue_count + ' inst.</span></div>';
      $('#lnCust').html(h);
      var L = r.last || {};
      fillIfEmpty('#cPhone', L.cust_phone); fillIfEmpty('#cCnic', L.cust_cnic); fillIfEmpty('#cAddr', L.cust_address || r.address);
      fillIfEmpty('#gName', L.guarantor_name); fillIfEmpty('#gPhone', L.guarantor_phone); fillIfEmpty('#gCnic', L.guarantor_cnic);
      if (r.last) notify('Details filled from the last plan', 'info', 'Check that they are still correct.');
    }).fail(fail);
  });
  function fillIfEmpty(sel, v) { if (v && !$(sel).val()) $(sel).val(v); }
  if ($client.val()) $client.trigger('change');

  /* CNIC mask 12345-1234567-1 */
  $('.cnic').on('input', function () {
    var d = this.value.replace(/\D/g, '').slice(0, 13), out = d.slice(0, 5);
    if (d.length > 5) out += '-' + d.slice(5, 12);
    if (d.length > 12) out += '-' + d.slice(12);
    this.value = out;
  });

  /* ---------- product ---------- */
  $('#lnProduct').select2({
    width: '100%', placeholder: 'Search product by name, SKU or barcode…',
    ajax: { url: SALE, dataType: 'json', delay: 200,
      data: function (p) { return { action: 'search', q: p.term || '' }; },
      processResults: function (r) { return { results: $.map(r.results || [], function (x) { x.text = x.name; return x; }) }; } },
    templateResult: function (x) {
      if (x.loading || !x.id) return x.text;
      var s = +x.stock;
      return $('<div style="display:flex;justify-content:space-between;gap:10px"><div><b>' + esc(x.name) + '</b><div style="font-size:11.5px;opacity:.75">' +
        (x.sku ? esc(x.sku) + ' · ' : '') + (+x.sale_price ? fmt(x.sale_price) : 'No list price') + '</div></div>' +
        '<span class="ls-b ' + (s <= 0 ? 'ls-b-red' : 'ls-b-green') + '">' + (s <= 0 ? 'Out of stock' : s + ' ' + esc(x.unit)) + '</span></div>');
    }
  }).on('select2:select', function (e) {
    $.getJSON(SALE, { action: 'product', product_id: e.params.data.id }).done(function (r) {
      product = r.product;
      $('#lnTotal').val(r2(num(product.sale_price) * Math.max(1, num($('#lnQty').val()))) || '');
      showProduct(); recalc(true);
    });
  });
  function showProduct() {
    if (!product) { $('#lnProdInfo').empty(); return; }
    var s = +product.stock, q = Math.max(1, num($('#lnQty').val()));
    $('#lnProdInfo').html('<span class="' + (s < q ? 'out' : '') + '"><i class="fa fa-cubes"></i> ' + s + ' ' + esc(product.unit) + ' in stock' + (s < q ? ' — not enough!' : '') + '</span>' +
      (+product.sale_price ? '<span>List price ' + fmt(product.sale_price) + '</span>' : '') +
      (+product.cost ? '<span>Cost ' + fmt(product.cost) + '</span>' : ''));
  }
  $('#lnQty').on('input', function () {
    if (product && num(product.sale_price)) $('#lnTotal').val(r2(num(product.sale_price) * Math.max(1, num(this.value))));
    showProduct(); recalc(true);
  });

  /* ---------- tenure ---------- */
  $('#lnTenureChips').on('click', '.ln-chip', function () {
    $('.ln-chip').removeClass('on'); $(this).addClass('on'); $('#lnTenureCustom').val('');
    $('#lnTenure').val($(this).data('m')); recalc(true);
  });
  $('#lnTenureCustom').on('input', function () {
    this.value = this.value.replace(/\D/g, ''); $('.ln-chip').removeClass('on');
    $('#lnTenure').val(this.value); recalc(true);
  });
  $('#lnTotal, #lnAdv').on('input', function () { recalc(true); });
  $('#lnMonthly').on('input', function () { monthlyTouched = true; recalc(false); });
  $('#lnFirst, #lnDate').on('change input', function () { recalc(false); });
  $('#lnDate').on('changeDate', function () {
    var d = parseDmy(this.value); if (!d) return;
    var f = addMonths(d, 1); $('#lnFirst').val(('0' + f.getDate()).slice(-2) + '-' + ('0' + (f.getMonth() + 1)).slice(-2) + '-' + f.getFullYear());
    recalc(false);
  });

  /* ---------- live calculation & schedule preview ---------- */
  function recalc(resetMonthly) {
    var total = num($('#lnTotal').val()), adv = num($('#lnAdv').val()), n = parseInt($('#lnTenure').val(), 10) || 0;
    var fin = r2(total - adv), ok = true;
    $('#lnAdvAccWrap').toggle(adv > 0);
    $('#lnAdvHint').text(adv > 0 && total > 0 ? Math.round(adv / total * 100) + '% of the price' : '').removeClass('bad');
    if (adv > 0 && adv >= total) { $('#lnAdvHint').text('Advance must be less than the total price').addClass('bad'); ok = false; }
    $('#lnTotalHint').text(product && total > 0 && +product.cost > 0 && total < +product.cost * Math.max(1, num($('#lnQty').val())) ? 'Below cost price' : '').toggleClass('warn', true);

    if (resetMonthly || !monthlyTouched) {
      monthlyTouched = false;
      $('#lnMonthly').val(n > 0 && fin > 0 ? Math.ceil(fin / n) : '');
    }
    var m = num($('#lnMonthly').val()), last = n > 0 ? r2(fin - m * (n - 1)) : 0;
    var $mh = $('#lnMonthlyHint').removeClass('warn bad');
    if (n > 0 && m > 0 && last <= 0) { $mh.text('Too high: the last installment would be ' + fmt(last) + '.').addClass('bad'); ok = false; }
    else if (n > 0 && m > 0 && Math.abs(last - m) > 0.004) $mh.text('Last installment will be ' + fmt(last) + ' so the total is exact.').addClass('warn');
    else $mh.text('Calculated automatically — you can change it.');

    $('#smTotal').text(fmt(total)); $('#smAdv').text(fmt(adv)); $('#smFin').text(fmt(fin > 0 ? fin : 0));
    $('#smMonthly').text(m > 0 ? fmt(m) : '—'); $('#smTenure').text(n > 0 ? '× ' + n + ' months' : '');
    $('#smLast').text(n > 0 && m > 0 ? fmt(last) : '—');

    var first = parseDmy($('#lnFirst').val()), rows = '';
    if (n > 0 && m > 0 && fin > 0 && first && n <= 60) {
      for (var i = 0; i < n; i++) {
        var d = addMonths(first, i), a = i === n - 1 ? last : m;
        rows += '<tr><td class="ls-muted">' + (i + 1) + '</td><td>' + nice(d) + '</td><td class="r ls-num' + (a <= 0 ? ' text-danger' : '') + '">' + fmt(a) + '</td></tr>';
      }
      $('#smEnd').text(nice(addMonths(first, n - 1)));
    } else { $('#smEnd').text('—'); }
    if (n > 60) { ok = false; rows = '<tr><td colspan="3" class="text-danger text-center">Maximum tenure is 60 months.</td></tr>'; }
    $('#smSched').html(rows || '<tr><td colspan="3" class="ls-muted text-center" style="padding:20px">Enter a price and choose a tenure to see the schedule.</td></tr>');
    var ready = ok && total > 0 && fin > 0 && n > 0 && m > 0 && !!$client.val() && !!product;
    $('#smState').html(ready ? '<span class="ls-b ls-b-green">Ready</span>' : '<span class="ls-b ls-b-grey">Incomplete</span>');
    return ok;
  }
  $client.on('change', function () { recalc(false); });

  /* ---------- save ---------- */
  $('#lnSave').on('click', function () {
    if (saving) return;
    if (!$client.val()) return notify('Select a client', 'warning');
    if (!product) return notify('Select a product', 'warning');
    if (!$('#lnTenure').val()) return notify('Choose the tenure', 'warning', 'How many months will the customer pay?');
    if (!recalc(false)) return notify('Please fix the highlighted values', 'warning');
    if (num($('#lnAdv').val()) > 0 && !$('#lnAdvAcc').val()) {
      if ($('#lnAdvAcc option').length < 2) return notify('No Cash / Bank account yet', 'warning', 'Create a Cash or Bank account in Accounts › Chart of Accounts, then reload this page. Or set the advance to 0.');
      return notify('Select where the advance was received', 'warning', 'Cash or bank account.');
    }
    var q = Math.max(1, num($('#lnQty').val()));
    var go = function () {
      saving = true; $('#lnSave').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving…');
      $.post(API, $('#lnForm').serialize() + '&action=create&product_id=' + product.id, null, 'json').done(function (r) {
        $('#lnDoneTxt').text(r.msg);
        $('#lnDoneView').attr('href', 'lease_view?id=' + r.plan_id);
        $('#lnDonePrint').attr('href', 'lease_print?id=' + r.plan_id);
        $('#lnDone').modal({ backdrop: 'static' });
      }).fail(fail).always(function () { saving = false; $('#lnSave').prop('disabled', false).html('<i class="fa fa-check"></i> Create plan'); });
    };
    if (+product.stock < q && typeof confirmBox === 'function') {
      confirmBox({ title: 'Not enough stock', message: 'Only ' + product.stock + ' in stock. Create the plan anyway?', ok: 'Create anyway' }, go);
    } else go();
  });
  $(document).on('keydown', function (e) { if (e.ctrlKey && e.key === 'Enter') { e.preventDefault(); $('#lnSave').click(); } });
})(jQuery);
</script>
