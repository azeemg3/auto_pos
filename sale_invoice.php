<?php
require_once 'inc.func.php';
$cm->get_header("");
// Default customer = the walk-in / daily-sale client account (looked up by name, not a fixed id).
$DEFAULT_CLIENT = 0;
$wr = $cm->db()->query("SELECT trans_acc_id FROM trans_acc
	WHERE trans_acc_type = 'Client' AND status = 'active'
	  AND (REPLACE(REPLACE(trans_acc_name, ' ', ''), '-', '') LIKE '%walkin%' OR trans_acc_name LIKE '%daily sale%')
	ORDER BY trans_acc_id LIMIT 1");
if ($wr && ($w = $wr->fetch_assoc())) $DEFAULT_CLIENT = (int) $w['trans_acc_id'];
?>
<style>
  .si { --line:#e2e8f0; }
  .si-top { display:grid; grid-template-columns: minmax(260px,2fr) 170px 1fr; gap:16px; align-items:end; }
  .si-top label { display:block; }
  .si-cust { display:flex; gap:10px; flex-wrap:wrap; margin-top:14px; }
  .si-chip { display:flex; flex-direction:column; gap:2px; padding:10px 14px; border:1px solid var(--line); border-radius:10px; background:#f8fafc; min-width:150px; }
  .si-chip small { font-size:11px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#64748b; }
  .si-chip b { font-size:16px; font-variant-numeric:tabular-nums; }
  .si-chip.dr { background:#fef2f2; border-color:#fecaca; } .si-chip.dr b { color:#b91c1c; }
  .si-chip.cr { background:#f0fdf4; border-color:#bbf7d0; } .si-chip.cr b { color:#15803d; }
  .si-chip a { font-size:12px; font-weight:600; }
  .si-grid { display:grid; grid-template-columns: minmax(0,1fr) 340px; gap:20px; align-items:start; }
  .si-card { background:#fff; border:1px solid var(--line); border-radius:12px; box-shadow:0 1px 3px rgba(15,23,42,.06); margin-bottom:20px; }
  .si-card > .hd { padding:14px 18px; border-bottom:1px solid var(--line); display:flex; justify-content:space-between; align-items:center; gap:10px; }
  .si-card > .hd h3 { margin:0; font-size:15px; font-weight:700; }
  .si-card > .bd { padding:16px 18px; }
  .si-search .select2-container .select2-selection--single { height:44px !important; border-radius:10px !important; border:1.5px dashed #93c5fd !important; background:#f8fbff; }
  .si-search .select2-selection__rendered { line-height:42px !important; padding-left:40px !important; color:#64748b !important; font-size:14px; }
  .si-search .select2-selection__arrow { height:42px !important; }
  .si-search { position:relative; } .si-search > i { position:absolute; left:15px; top:14px; z-index:2; color:#3b82f6; pointer-events:none; }
  .si-kbd { font-size:11px; color:#94a3b8; } .si-kbd kbd { background:#f1f5f9; color:#475569; box-shadow:none; border:1px solid #e2e8f0; font-size:10.5px; padding:1px 5px; }
  /* product results */
  .pr { display:flex; justify-content:space-between; gap:12px; align-items:center; }
  .pr-n { font-weight:600; } .pr-s { font-size:11.5px; opacity:.75; }
  .pr-st { font-size:11px; font-weight:700; padding:2px 8px; border-radius:999px; white-space:nowrap; background:#f0fdf4; color:#15803d; }
  .pr-st.out { background:#fef2f2; color:#b91c1c; }
  .select2-results__option--highlighted .pr-st { background:rgba(255,255,255,.2); color:#fff; }
  /* lines */
  .si-lines { width:100%; border-collapse:separate; border-spacing:0; }
  .si-lines th { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#64748b; padding:9px 10px; border-bottom:1px solid var(--line); background:#f8fafc; text-align:left; white-space:nowrap; }
  .si-lines td { padding:10px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
  .si-lines .r { text-align:right; }
  .si-lines tr.flash td { animation:siflash 1s; } @keyframes siflash { from { background:#eff6ff; } to { background:transparent; } }
  .ln-n { font-weight:600; color:#0f172a; } .ln-ur { direction:rtl; unicode-bidi:plaintext; color:#475569; font-size:13px; }
  .ln-meta { font-size:11.5px; color:#64748b; margin-top:3px; display:flex; flex-wrap:wrap; gap:4px 10px; }
  .ln-meta .st-out { color:#b91c1c; font-weight:600; }
  .ln-last { display:inline-block; line-height:1.5; text-align:left; margin-top:6px; padding:3px 9px; border-radius:999px; background:#eff6ff; color:#1d4ed8; font-size:11.5px; font-weight:600; cursor:pointer; border:0; }
  .ln-last:hover { background:#dbeafe; } .ln-last.none { background:#f1f5f9; color:#64748b; cursor:default; font-weight:500; }
  .ln-in { width:100%; height:36px; border:1px solid #cbd5e1; border-radius:8px; padding:0 9px; text-align:right; font-variant-numeric:tabular-nums; outline:none; font-size:13.5px; }
  .ln-in:focus { border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,.15); }
  .ln-in.warn { border-color:#f59e0b; background:#fffbeb; } .ln-in.bad { border-color:#ef4444; background:#fef2f2; }
  .ln-src { font-size:10.5px; color:#94a3b8; margin-top:3px; text-align:right; white-space:nowrap; }
  .ln-src.bad { color:#b91c1c; font-weight:600; }
  .ln-tot { font-weight:700; font-variant-numeric:tabular-nums; padding-top:9px !important; white-space:nowrap; }
  .ln-x { width:32px; height:32px; border-radius:8px; border:1px solid transparent; background:none; color:#94a3b8; cursor:pointer; margin-top:2px; }
  .ln-x:hover { background:#fef2f2; color:#dc2626; border-color:#fecaca; }
  .si-empty { text-align:center; padding:46px 20px; color:#64748b; }
  .si-empty i { font-size:36px; color:#cbd5e1; display:block; margin-bottom:10px; }
  /* summary */
  .si-sum { position:sticky; top:16px; }
  .sm-row { display:flex; justify-content:space-between; align-items:center; padding:7px 0; gap:10px; font-variant-numeric:tabular-nums; }
  .sm-row span { color:#475569; } .sm-row b { font-size:14px; }
  .sm-in { display:flex; align-items:center; gap:6px; }
  .sm-in input { width:110px; height:34px; border:1px solid #cbd5e1; border-radius:8px; padding:0 9px; text-align:right; outline:none; font-variant-numeric:tabular-nums; }
  .sm-in input.pct { width:58px; }
  .sm-in input:focus { border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,.15); }
  .sm-net { margin:10px -18px; padding:14px 18px; background:#0f172a; color:#fff; display:flex; justify-content:space-between; align-items:baseline; }
  .sm-net span { color:#94a3b8; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; }
  .sm-net b { font-size:26px; font-variant-numeric:tabular-nums; letter-spacing:-.01em; }
  .sm-sep { border-top:1px dashed #e2e8f0; margin:8px 0; }
  .sm-close { background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:10px 12px; margin-top:8px; }
  .sm-close .sm-row { padding:4px 0; font-size:12.5px; }
  .sm-close .final b { font-size:16px; }
  .dr-t { color:#b91c1c; } .cr-t { color:#15803d; }
  .sm-quick { display:flex; gap:6px; margin:-2px 0 6px; justify-content:flex-end; }
  .sm-quick button { border:1px solid #cbd5e1; background:#fff; border-radius:6px; font-size:11px; font-weight:600; padding:2px 8px; color:#475569; cursor:pointer; }
  .sm-quick button:hover { border-color:#2563eb; color:#2563eb; }
  .si-actions { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:14px; }
  .si-actions .btn { height:42px; }
  .si-actions .main { grid-column:1/-1; height:46px; font-size:15px; }
  .si-done .modal-content { text-align:center; padding:30px 24px 24px; }
  .si-done .ok { width:64px; height:64px; border-radius:50%; background:#dcfce7; color:#16a34a; display:grid; place-items:center; font-size:30px; margin:0 auto 14px; }
  .si-done h3 { margin:0 0 6px; font-weight:700; } .si-done p { color:#64748b; margin-bottom:20px; }
  .si-done .btns { display:flex; gap:8px; justify-content:center; flex-wrap:wrap; }
  .si-toast { position:fixed; bottom:24px; left:50%; transform:translateX(-50%) translateY(30px); background:#0f172a; color:#fff; padding:10px 16px; border-radius:8px; font-weight:600; z-index:2000; opacity:0; transition:.25s; pointer-events:none; }
  .si-toast.show { opacity:1; transform:translateX(-50%); } .si-toast.bad { background:#dc2626; }
  @media (max-width:1200px) { .si-grid { grid-template-columns:1fr; } .si-sum { position:static; } }
  @media (max-width:768px) { .si-top { grid-template-columns:1fr; } .si-lines .hide-sm { display:none; } }
</style>

<div class="content-wrapper si" id="loadpage">
 <section class="content">
  <?php $cm->page_header(null, null,
      '<a class="btn btn-default" href="invList"><i class="fa fa-list"></i> Sale invoices</a>'); ?>

  <form id="siForm" onsubmit="return false" autocomplete="off">
   <!-- Customer -->
   <div class="si-card">
    <div class="bd">
      <div class="si-top">
        <div>
          <label for="siClient">Customer <span class="text-danger">*</span></label>
          <select name="client_id" id="siClient" style="width:100%">
            <option value="">Select customer…</option>
            <?php echo $cm->all_clients($DEFAULT_CLIENT); ?>
          </select>
        </div>
        <div>
          <label>Invoice date</label>
          <input type="text" name="sale_date" class="form-control date" value="<?php echo $cm->today(); ?>">
        </div>
        <div class="si-kbd text-right hidden-xs">
          <kbd>F2</kbd> add product &nbsp; <kbd>Enter</kbd> next &nbsp; <kbd>Ctrl</kbd>+<kbd>Enter</kbd> save
        </div>
      </div>
      <div class="si-cust" id="siCust"></div>
    </div>
   </div>

   <div class="si-grid">
    <!-- Items -->
    <div>
     <div class="si-card">
      <div class="hd"><h3>Items <span class="text-muted" id="siCount" style="font-weight:500;font-size:13px"></span></h3>
        <button type="button" class="btn btn-default btn-xs" id="siClear" style="display:none"><i class="fa fa-eraser"></i> Clear items</button></div>
      <div class="bd" style="padding-bottom:6px">
        <div class="si-search"><i class="fa fa-barcode"></i>
          <select id="siProduct" style="width:100%"></select>
        </div>
      </div>
      <div class="table-responsive" style="border:0;border-radius:0;margin:0">
        <table class="si-lines">
          <thead><tr>
            <th style="width:34px">#</th><th>Product</th>
            <th style="width:96px" class="r">Qty</th><th style="width:130px" class="r">Rate</th>
            <th style="width:120px" class="r">Total</th><th style="width:44px"></th>
          </tr></thead>
          <tbody id="siLines"></tbody>
        </table>
        <div class="si-empty" id="siEmpty"><i class="fa fa-shopping-basket"></i><b>No items yet</b><br>Search a product above (or press <kbd>F2</kbd>) to add it to the invoice.</div>
      </div>
      <div class="bd" style="border-top:1px solid #e2e8f0">
        <label for="siDesc">Notes</label>
        <input type="text" name="descriptions" id="siDesc" class="form-control" placeholder="Optional note printed on the invoice (vehicle no., reference…)">
      </div>
     </div>
    </div>

    <!-- Summary -->
    <div class="si-sum">
     <div class="si-card">
      <div class="hd"><h3>Summary</h3><span class="text-muted" id="siQtyTot" style="font-size:12px"></span></div>
      <div class="bd">
        <div class="sm-row"><span>Sub total</span><b id="smSub">0.00</b></div>
        <div class="sm-row"><span>Discount</span>
          <div class="sm-in"><input class="pct" id="smDiscPct" placeholder="%" inputmode="decimal"><input id="smDisc" placeholder="0.00" inputmode="decimal"></div></div>
        <div class="sm-row"><span>GST / Tax</span><div class="sm-in"><input id="smGst" placeholder="0.00" inputmode="decimal"></div></div>
        <div class="sm-net"><span>Net total</span><b id="smNet">0.00</b></div>
        <div class="sm-row"><span>Received now</span><div class="sm-in"><input id="smRec" placeholder="0.00" inputmode="decimal"></div></div>
        <div class="sm-quick"><button type="button" id="smFull">Full amount</button><button type="button" id="smNone">Credit (0)</button></div>
        <div class="sm-row"><span>This invoice due</span><b id="smDue">0.00</b></div>

        <div class="sm-close">
          <div class="sm-row"><span>Previous balance</span><b id="smPrev">—</b></div>
          <div class="sm-row"><span>+ This invoice due</span><b id="smDue2">0.00</b></div>
          <div class="sm-sep"></div>
          <div class="sm-row final"><span><b style="font-size:13px">Closing balance</b></span><b id="smClose">—</b></div>
        </div>

        <!-- posted fields (names expected by ajax_call/s_action.php) -->
        <input type="hidden" name="sub_total" id="fSub"><input type="hidden" name="discount" id="fDisc">
        <input type="hidden" name="gst" id="fGst"><input type="hidden" name="net_total" id="fNet"><input type="hidden" name="receive" id="fRec">

        <div class="si-actions">
          <button type="button" class="btn btn-primary main" id="siSave"><i class="fa fa-check"></i> Save invoice</button>
          <button type="button" class="btn btn-default" id="siSavePrint"><i class="fa fa-print"></i> Save &amp; print</button>
          <button type="button" class="btn btn-default" id="siReset"><i class="fa fa-refresh"></i> New</button>
        </div>
      </div>
     </div>
    </div>
   </div>
  </form>
 </section>

 <div class="modal fade si-done" id="siDone" tabindex="-1"><div class="modal-dialog" style="max-width:420px"><div class="modal-content">
   <div class="ok"><i class="fa fa-check"></i></div>
   <h3>Invoice saved</h3>
   <p id="siDoneTxt"></p>
   <div class="btns">
     <!-- Thermal receipt (disabled, A4 is the default) <a class="btn btn-default" id="siDonePrint" target="_blank"><i class="fa fa-print"></i> Receipt</a> -->
     <a class="btn btn-default" id="siDonePrintA4" target="_blank"><i class="fa fa-print"></i> Print</a>
     <a class="btn btn-success" id="siDoneWa" target="_blank" style="background:#25d366;border-color:#1fb855"><i class="fa fa-whatsapp"></i> WhatsApp</a>
     <a class="btn btn-default" href="invList"><i class="fa fa-list"></i> All invoices</a>
     <button type="button" class="btn btn-primary" id="siDoneNew"><i class="fa fa-plus"></i> New invoice</button>
   </div>
 </div></div></div>
 <div class="si-toast" id="siToast"></div>
</div>

<?php $cm->get_footer(""); ?>
<script>
(function ($) {
  var API = 'ajax_call/sale_helper', DEFAULT_CLIENT = '<?php echo (int) $DEFAULT_CLIENT; ?>';
  var customer = null, saving = false, seq = 0;
  var $lines = $('#siLines'), $client = $('#siClient'), $product = $('#siProduct');

  /* ---------- helpers ---------- */
  function esc(s) { return s == null ? '' : String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function num(v) { v = parseFloat(String(v == null ? '' : v).replace(/,/g, '')); return isFinite(v) ? v : 0; }
  function fmt(n) { return num(n).toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  /* Round half away from zero to d places without float drift (2.5 x 33.33 = 83.33, same as PHP round()). */
  function rnd(n, d) { n = num(n); var s = n < 0 ? -1 : 1, v = Math.round(+(+Math.abs(n).toPrecision(15) + 'e' + d)); return isFinite(v) ? s * +(v + 'e-' + d) : s * Math.round(Math.abs(n) * Math.pow(10, d)) / Math.pow(10, d); }
  /* Quantity for display: up to 3 decimals, no trailing zeros (2.500 -> 2.5, 10 -> 10). */
  function fq(n) { return rnd(n, 3).toLocaleString('en-PK', { maximumFractionDigits: 3 }); }
  function bal(n) { n = num(n); if (Math.abs(n) < 0.005) return '<b>0.00</b>'; return '<b class="' + (n > 0 ? 'dr-t' : 'cr-t') + '">' + (n > 0 ? 'Dr ' : 'Cr ') + fmt(Math.abs(n)) + '</b>'; }
  function toast(m, bad) { $('#siToast').text(m).toggleClass('bad', !!bad).addClass('show'); clearTimeout(toast.t); toast.t = setTimeout(function () { $('#siToast').removeClass('show'); }, 2800); }
  function fail(x) { if (x && x.statusText === "abort") return; if (x && x.status === 401) { location.href = 'login'; return; } toast((x && x.responseJSON && x.responseJSON.msg) || 'Request failed', true); }

  /* ---------- customer ---------- */
  $client.select2({ width: '100%', placeholder: 'Select customer…' });
  function loadCustomer() {
    var id = $client.val();
    customer = null; renderCustomer(); calc();
    if (!id) return;
    $('#siCust').html('<span class="text-muted"><i class="fa fa-spinner fa-spin"></i> Loading balance…</span>');
    $.getJSON(API, { action: 'customer', client_id: id }).done(function (r) {
      customer = r.customer; renderCustomer(); calc();
      refreshLineHistory();
    }).fail(fail);
  }
  function renderCustomer() {
    if (!customer) { $('#siCust').empty(); return; }
    var b = customer.balance, cls = b > 0.005 ? 'dr' : (b < -0.005 ? 'cr' : '');
    var label = b > 0.005 ? 'Receivable (customer owes)' : (b < -0.005 ? 'Advance / payable' : 'Previous balance');
    var h = '<div class="si-chip ' + cls + '"><small>' + label + '</small>' + bal(b) + '</div>' +
            '<div class="si-chip"><small>Invoices</small><b>' + customer.invoices.toLocaleString() + '</b></div>';
    if (customer.last_invoice) {
      h += '<div class="si-chip"><small>Last invoice</small><b>Rs ' + fmt(customer.last_invoice.total) + '</b>' +
           '<span class="text-muted" style="font-size:12px">#' + customer.last_invoice.id + ' · ' + esc(customer.last_invoice.date) + '</span></div>';
    }
    h += '<div class="si-chip" style="justify-content:center"><a href="accounts/ledger" target="_blank"><i class="fa fa-book"></i> Open ledger</a></div>';
    $('#siCust').html(h);
  }
  $client.on('change', loadCustomer);

  /* ---------- product picker ---------- */
  $product.select2({
    width: '100%', placeholder: 'Search product by name, Urdu name, SKU, barcode or vehicle…', minimumInputLength: 0,
    ajax: { url: API, dataType: 'json', delay: 200,
      data: function (p) { return { action: 'search', q: p.term || '' }; },
      processResults: function (r) { return { results: $.map(r.results || [], function (x) { x.text = x.name; return x; }) }; },
      transport: function (params, success, failure) { return $.ajax(params).done(success).fail(function (x) { fail(x); failure(); }); }
    },
    templateResult: function (x) {
      if (x.loading || !x.id) return x.text;
      var s = +x.stock;
      return $('<div class="pr"><div><div class="pr-n">' + esc(x.name) + (x.ur ? ' <span class="ln-ur">' + esc(x.ur) + '</span>' : '') + '</div>' +
        '<div class="pr-s">' + (x.sku ? esc(x.sku) + ' · ' : '') + (+x.sale_price ? 'Rs ' + fmt(x.sale_price) : 'No list price') + '</div></div>' +
        '<span class="pr-st' + (s <= 0 ? ' out' : '') + '">' + (s <= 0 ? 'Out of stock' : s.toLocaleString() + ' ' + esc(x.unit)) + '</span></div>');
    },
    templateSelection: function () { return 'Search product by name, Urdu name, SKU, barcode or vehicle…'; }
  });
  $product.on('select2:select', function (e) {
    var id = e.params.data.id;
    $product.val(null).trigger('change.select2');
    addProduct(id);
  });

  function addProduct(id) {
    var $ex = $lines.find('tr[data-pid="' + id + '"]');
    if ($ex.length) {                          // already on the invoice -> bump qty
      var $q = $ex.find('.ln-qty'); $q.val(num($q.val()) + 1); flash($ex); calc(); $q.focus().select(); return;
    }
    $.getJSON(API, { action: 'product', product_id: id, client_id: $client.val() || '' }).done(function (r) {
      var p = r.product, k = ++seq;
      var $tr = $('<tr data-pid="' + p.id + '" data-k="' + k + '">' +
        '<td class="ln-i text-muted"></td>' +
        '<td><div class="ln-n">' + esc(p.name) + '</div>' + (p.ur ? '<div class="ln-ur">' + esc(p.ur) + '</div>' : '') +
          '<div class="ln-meta"></div><div class="ln-hist"></div>' +
          '<input type="hidden" name="product_id[]" value="' + p.id + '"></td>' +
        '<td><input class="ln-in ln-qty" name="qty[]" value="1" inputmode="decimal"></td>' +
        '<td><input class="ln-in ln-rate" name="rate[]" inputmode="decimal" placeholder="0.00"><div class="ln-src"></div></td>' +
        '<td class="r ln-tot">0.00<input type="hidden" name="total[]" class="ln-total"></td>' +
        '<td><button type="button" class="ln-x" title="Remove"><i class="fa fa-trash-o"></i></button></td></tr>');
      $tr.data('p', p);
      $lines.append($tr);
      applyHistory($tr, true);
      renumber(); calc(); flash($tr);
      $tr.find($tr.find('.ln-rate').val() ? '.ln-qty' : '.ln-rate').focus().select();
    }).fail(fail);
  }

  /* Fill rate + show "last rate to this customer" hint. setRate=true only for new lines / untouched rates. */
  function applyHistory($tr, setRate) {
    var p = $tr.data('p'), cl = p.customer_last, $rate = $tr.find('.ln-rate'), rate = '', src = '';
    var stock = +p.stock;
    $tr.find('.ln-meta').html(
      (p.sku ? '<span>' + esc(p.sku) + '</span>' : '') +
      '<span class="' + (stock <= 0 ? 'st-out' : '') + '"><i class="fa fa-cubes"></i> ' + (stock <= 0 ? 'Out of stock' : stock.toLocaleString() + ' ' + esc(p.unit) + ' in stock') + '</span>' +
      (+p.cost ? '<span>Purchase Rs ' + fmt(p.cost) + '</span>' : '') +
      (+p.sale_price ? '<span>List Rs ' + fmt(p.sale_price) + '</span>' : '') +
      (p.last_sold ? '<span>Last sold Rs ' + fmt(p.last_sold.rate) + '</span>' : ''));
    if (cl) {
      $tr.find('.ln-hist').html('<button type="button" class="ln-last" title="Use this rate"><i class="fa fa-history"></i> ' +
        'Previous rate for ' + esc(customer ? customer.name : 'this customer') + ': <b>Rs ' + fmt(cl.rate) + '</b> · ' + esc(cl.date) + ' · qty ' + fq(cl.qty) + '</button>');
      rate = cl.rate; src = 'Customer\'s previous rate';
    } else {
      $tr.find('.ln-hist').html($client.val() ? '<span class="ln-last none"><i class="fa fa-info-circle"></i> Not sold to this customer before</span>' : '');
      if (+p.sale_price) { rate = p.sale_price; src = 'List price'; }
      else if (p.last_sold) { rate = p.last_sold.rate; src = 'Last sold rate'; }
    }
    if (setRate && !$rate.data('touched')) { $rate.val(rate ? num(rate) : ''); $tr.data('src', src); }
    calcLine($tr);
  }
  function refreshLineHistory() {
    $lines.find('tr').each(function () {
      var $tr = $(this);
      $.getJSON(API, { action: 'product', product_id: $tr.data('pid'), client_id: $client.val() || '' }).done(function (r) {
        $tr.data('p', r.product); applyHistory($tr, true); calc();
      });
    });
  }

  $lines.on('click', '.ln-last:not(.none)', function () {
    var $tr = $(this).closest('tr'); $tr.find('.ln-rate').val(num($tr.data('p').customer_last.rate)).data('touched', true);
    $tr.data('src', 'Customer\'s previous rate'); calc(); $tr.find('.ln-qty').focus().select();
  });
  $lines.on('input', '.ln-rate', function () { $(this).data('touched', true); $(this).closest('tr').data('src', 'Manual'); calc(); });
  $lines.on('input', '.ln-qty', calc);
  /* Decimals allowed: tidy to max 3 (qty) / 2 (rate) places when leaving the box, e.g. 2.5555 -> 2.556, 120.5 stays 120.5. */
  $lines.on('blur', '.ln-qty, .ln-rate', function () {
    var v = $.trim(this.value); if (v === '' || !isFinite(num(v))) return;
    var d = $(this).hasClass('ln-qty') ? 3 : 2;
    if ((v.split('.')[1] || '').length > d) { this.value = rnd(v, d); calc(); }
  });
  $lines.on('click', '.ln-x', function () { $(this).closest('tr').remove(); renumber(); calc(); });
  $lines.on('keydown', '.ln-in', function (e) {
    if (e.key !== 'Enter' || e.ctrlKey) return;
    e.preventDefault();
    if ($(this).hasClass('ln-qty')) $(this).closest('tr').find('.ln-rate').focus().select();
    else $product.select2('open');
  });

  function flash($tr) { $tr.removeClass('flash'); setTimeout(function () { $tr.addClass('flash'); }, 10); }
  function renumber() {
    $lines.find('tr').each(function (i) { $(this).find('.ln-i').text(i + 1); });
    var n = $lines.find('tr').length;
    $('#siEmpty').toggle(!n); $('#siClear').toggle(n > 0);
    $('#siCount').text(n ? '· ' + n + ' product' + (n > 1 ? 's' : '') : '');
  }

  /* ---------- totals ---------- */
  function calcLine($tr) {
    // qty: up to 3 decimals, rate: 2 decimals, total rounded the same way the server does.
    var p = $tr.data('p'), q = rnd($tr.find('.ln-qty').val(), 3), r = rnd($tr.find('.ln-rate').val(), 2), t = rnd(q * r, 2);
    $tr.find('.ln-tot').contents().first()[0].nodeValue = fmt(t);
    $tr.find('.ln-total').val(t ? t.toFixed(2) : '');
    var $q = $tr.find('.ln-qty'), $r = $tr.find('.ln-rate'), $src = $tr.find('.ln-src');
    $q.toggleClass('warn', q > +p.stock).attr('title', q > +p.stock ? 'More than stock in hand (' + fq(p.stock) + ')' : '');
    var belowCost = r > 0 && +p.cost > 0 && r < +p.cost, belowMin = r > 0 && +p.min_sale_price > 0 && r < +p.min_sale_price;
    $r.toggleClass('bad', belowCost || belowMin);
    if (belowCost) $src.addClass('bad').text('Below cost (Rs ' + fmt(p.cost) + ')');
    else if (belowMin) $src.addClass('bad').text('Below min. price (Rs ' + fmt(p.min_sale_price) + ')');
    else $src.removeClass('bad').text($tr.data('src') || '');
    return { q: q, t: t };
  }
  var discFromPct = false;
  function calc() {
    var sub = 0, qty = 0;
    $lines.find('tr').each(function () { var x = calcLine($(this)); sub = rnd(sub + x.t, 2); qty = rnd(qty + x.q, 3); });
    if (discFromPct) $('#smDisc').val(sub ? rnd(sub * num($('#smDiscPct').val()) / 100, 2).toFixed(2) : '');
    var disc = rnd($('#smDisc').val(), 2), gst = rnd($('#smGst').val(), 2), net = Math.max(0, rnd(sub - disc + gst, 2)), rec = rnd($('#smRec').val(), 2);
    var due = rnd(net - rec, 2), prev = customer ? customer.balance : 0;
    $('#smSub').text(fmt(sub)); $('#smNet').text('Rs ' + fmt(net)); $('#smDue').html(bal(due)); $('#smDue2').html(bal(due));
    $('#smPrev').html(customer ? bal(prev) : '—'); $('#smClose').html(customer ? bal(prev + due) : '—');
    $('#siQtyTot').text(qty ? fq(qty) + ' units' : '');
    $('#fSub').val(sub.toFixed(2)); $('#fDisc').val(disc ? disc.toFixed(2) : ''); $('#fGst').val(gst ? gst.toFixed(2) : '');
    $('#fNet').val(net.toFixed(2)); $('#fRec').val(rec ? rec.toFixed(2) : '');
  }
  $('#smDiscPct').on('input', function () { discFromPct = $(this).val() !== ''; calc(); });
  $('#smDisc').on('input', function () { discFromPct = false; var s = num($('#fSub').val()); $('#smDiscPct').val(s && num(this.value) ? (num(this.value) / s * 100).toFixed(1) : ''); calc(); });
  $('#smGst, #smRec').on('input', calc);
  $('#smFull').on('click', function () { $('#smRec').val(num($('#fNet').val()).toFixed(2)); calc(); });
  $('#smNone').on('click', function () { $('#smRec').val(''); calc(); });

  /* ---------- save ---------- */
  function validate() {
    if (!$client.val()) { toast('Please select a customer', true); $client.select2('open'); return false; }
    var $rows = $lines.find('tr');
    if (!$rows.length) { toast('Add at least one product', true); $product.select2('open'); return false; }
    var bad = null;
    $rows.each(function () {
      var $t = $(this);
      if (rnd($t.find('.ln-qty').val(), 3) <= 0) { bad = $t.find('.ln-qty'); return false; }
      if (rnd($t.find('.ln-rate').val(), 2) <= 0 || rnd($t.find('.ln-total').val(), 2) <= 0) { bad = $t.find('.ln-rate'); return false; }
    });
    if (bad) { toast('Enter a quantity and rate for every item', true); bad.focus().select(); return false; }
    if (num($('#fNet').val()) <= 0) { toast('Net total must be more than 0', true); return false; }
    return true;
  }
  function save(print) {
    if (saving || !validate()) return;
    calc(); saving = true;
    var win = print ? window.open('', '_blank') : null;
    var $b = $('#siSave, #siSavePrint').prop('disabled', true);
    $('#siSave').html('<i class="fa fa-spinner fa-spin"></i> Saving…');
    $.post('ajax_call/s_action', $('#siForm').serialize()).done(function (data) {
      var rec = String(data).split('~');
      if ($.trim(rec[0]) === '1') {
        var id = $.trim(rec[1]), url = 'print_inv_a4?invId=' + id; // A4 by default (thermal: 'print_inv?invId=')
        if (win) win.location = url;
        // $('#siDonePrint').attr('href', 'print_inv?invId=' + id); // thermal receipt, disabled
        $('#siDonePrintA4').attr('href', url);
        $('#siDoneWa').attr('href', 'print_inv_a4?invId=' + id + '&share=1');
        $('#siDoneTxt').html('Invoice <b>#' + esc(id) + '</b> for <b>' + esc($client.find(':selected').text().trim()) + '</b> · Rs ' + fmt($('#fNet').val()));
        $('#siDone').modal({ backdrop: 'static' });
      } else { if (win) win.close(); toast($.trim(rec[0]) || 'Could not save the invoice', true); }
    }).fail(function () { if (win) win.close(); toast('Could not save the invoice. Check your connection.', true); })
      .always(function () { saving = false; $b.prop('disabled', false); $('#siSave').html('<i class="fa fa-check"></i> Save invoice'); });
  }
  $('#siSave').on('click', function () { save(false); });
  $('#siSavePrint').on('click', function () { save(true); });

  function resetAll(keepCustomer) {
    $lines.empty(); $('#smDisc,#smDiscPct,#smGst,#smRec,#siDesc').val(''); discFromPct = false;
    if (!keepCustomer) $client.val(DEFAULT_CLIENT).trigger('change'); else loadCustomer();
    renumber(); calc();
  }
  $('#siReset').on('click', function () { if (!$lines.find('tr').length || confirm('Start a new invoice? Current items will be cleared.')) resetAll(); });
  $('#siClear').on('click', function () { if (confirm('Remove all items?')) { $lines.empty(); renumber(); calc(); } });
  $('#siDoneNew').on('click', function () { $('#siDone').modal('hide'); resetAll(); setTimeout(function () { $product.select2('open'); }, 300); });

  /* ---------- keyboard ---------- */
  $(document).on('keydown', function (e) {
    if (e.key === 'F2') { e.preventDefault(); $product.select2('open'); }
    else if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); save(false); }
  });
  window.addEventListener('beforeunload', function (e) { if ($lines.find('tr').length && !saving && !$('#siDone').is(':visible')) { e.preventDefault(); e.returnValue = ''; } });

  renumber(); loadCustomer();
})(jQuery);
</script>
