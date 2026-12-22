<?php
require_once 'inc.func.php';
$cm->get_header("");
$pId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
?>
<style>
  .sr { --line:#e2e8f0; }
  .sr-card { background:#fff; border:1px solid var(--line); border-radius:12px; box-shadow:0 1px 3px rgba(15,23,42,.06); margin-bottom:20px; }
  .sr-card > .hd { padding:14px 18px; border-bottom:1px solid var(--line); display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; }
  .sr-card > .hd h3 { margin:0; font-size:15px; font-weight:700; }
  .sr-card > .bd { padding:16px 18px; }
  .sr-info { display:flex; gap:10px; flex-wrap:wrap; }
  .sr-chip { display:flex; flex-direction:column; gap:2px; padding:10px 14px; border:1px solid var(--line); border-radius:10px; background:#f8fafc; min-width:130px; }
  .sr-chip small { font-size:11px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#64748b; }
  .sr-chip b { font-size:15px; font-variant-numeric:tabular-nums; }
  .sr-chip.warn { background:#fffbeb; border-color:#fde68a; } .sr-chip.warn b { color:#b45309; }
  .sr-grid { display:grid; grid-template-columns: minmax(0,1fr) 340px; gap:20px; align-items:start; }
  .sr-lines { width:100%; border-collapse:separate; border-spacing:0; }
  .sr-lines th { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#64748b; padding:9px 10px; border-bottom:1px solid var(--line); background:#f8fafc; text-align:left; white-space:nowrap; }
  .sr-lines td { padding:10px; border-bottom:1px solid #f1f5f9; vertical-align:middle; font-variant-numeric:tabular-nums; }
  .sr-lines .r { text-align:right; }
  .sr-lines tr.on td { background:#fff7ed; }
  .sr-lines tr.done td { color:#94a3b8; }
  .ln-n { font-weight:600; color:#0f172a; } .ln-ur { direction:rtl; unicode-bidi:plaintext; color:#475569; font-size:13px; }
  .sr-qty { display:flex; align-items:center; gap:4px; justify-content:flex-end; }
  .sr-qty input { width:64px; height:34px; border:1px solid #cbd5e1; border-radius:8px; padding:0 8px; text-align:right; outline:none; font-variant-numeric:tabular-nums; }
  .sr-qty input:focus { border-color:#ea580c; box-shadow:0 0 0 3px rgba(234,88,12,.15); }
  .sr-qty input.bad { border-color:#ef4444; background:#fef2f2; }
  .sr-qty button { border:1px solid #cbd5e1; background:#fff; border-radius:6px; font-size:11px; font-weight:600; padding:3px 7px; color:#475569; cursor:pointer; white-space:nowrap; }
  .sr-qty button:hover { border-color:#ea580c; color:#ea580c; }
  .tag { display:inline-block; font-size:11px; font-weight:700; padding:2px 8px; border-radius:999px; background:#f1f5f9; color:#475569; }
  .tag.ret { background:#fff7ed; color:#c2410c; }
  .sr-sum { position:sticky; top:16px; }
  .sm-row { display:flex; justify-content:space-between; align-items:center; padding:7px 0; gap:10px; font-variant-numeric:tabular-nums; }
  .sm-row span { color:#475569; } .sm-row b { font-size:14px; }
  .sm-row input { width:120px; height:34px; border:1px solid #cbd5e1; border-radius:8px; padding:0 9px; text-align:right; outline:none; font-variant-numeric:tabular-nums; }
  .sm-net { margin:10px -18px; padding:14px 18px; background:#7c2d12; color:#fff; display:flex; justify-content:space-between; align-items:baseline; }
  .sm-net span { color:#fed7aa; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; }
  .sm-net b { font-size:26px; font-variant-numeric:tabular-nums; }
  .sm-note { font-size:11.5px; color:#64748b; margin:-4px 0 6px; }
  .sm-quick { display:flex; gap:6px; justify-content:flex-end; margin:-2px 0 6px; }
  .sm-quick button { border:1px solid #cbd5e1; background:#fff; border-radius:6px; font-size:11px; font-weight:600; padding:2px 8px; color:#475569; cursor:pointer; }
  .sm-quick button:hover { border-color:#ea580c; color:#ea580c; }
  .sr-save { width:100%; height:46px; font-size:15px; margin-top:12px; background:#ea580c; border-color:#c2410c; color:#fff; }
  .sr-save:hover, .sr-save:focus { background:#c2410c; color:#fff; }
  .sr-empty { text-align:center; padding:40px 20px; color:#64748b; }
  .sr-empty i { font-size:34px; color:#cbd5e1; display:block; margin-bottom:10px; }
  @media (max-width:1200px) { .sr-grid { grid-template-columns:1fr; } .sr-sum { position:static; } }
  @media (max-width:768px) { .sr-lines .hide-sm { display:none; } }
</style>

<div class="content-wrapper sr" id="loadpage">
 <section class="content">
  <?php $cm->page_header(null, null,
      '<a class="btn btn-default" href="purchase_returns"><i class="fa fa-list"></i> Purchase returns</a>'
    . ' <a class="btn btn-default" href="purchaseList"><i class="fa fa-file-text-o"></i> Purchase invoices</a>'
    . ($pId ? ' <a class="btn btn-default" target="_blank" href="print_purInv?invId=' . $pId . '"><i class="fa fa-print"></i> Original purchase</a>' : '')); ?>

  <div id="srLoading" class="sr-card"><div class="sr-empty"><i class="fa fa-spinner fa-spin"></i>Loading purchase invoice…</div></div>
  <div id="srError" class="sr-card" style="display:none"><div class="sr-empty"><i class="fa fa-exclamation-circle"></i><b id="srErrorTxt"></b><br><a href="purchaseList">Back to purchase invoices</a></div></div>

  <div id="srMain" style="display:none">
   <div class="sr-card"><div class="bd"><div class="sr-info" id="srInfo"></div></div></div>

   <form id="srForm" onsubmit="return false" autocomplete="off">
   <input type="hidden" name="action" value="save">
   <input type="hidden" name="p_id" value="<?php echo $pId; ?>">
   <div class="sr-grid">
    <div>
     <div class="sr-card">
      <div class="hd"><h3>Items on this purchase</h3>
        <button type="button" class="btn btn-default btn-xs" id="srAll"><i class="fa fa-undo"></i> Return everything left</button></div>
      <div class="table-responsive" style="border:0;margin:0">
       <table class="sr-lines">
        <thead><tr>
          <th style="width:34px">#</th><th>Product</th>
          <th class="r" style="width:90px">Rate</th>
          <th class="r hide-sm" style="width:80px">Bought</th>
          <th class="r hide-sm" style="width:90px">Returned</th>
          <th class="r hide-sm" style="width:80px">In stock</th>
          <th class="r" style="width:150px">Return qty</th>
          <th class="r" style="width:110px">Value</th>
        </tr></thead>
        <tbody id="srLines"></tbody>
       </table>
      </div>
      <div class="bd" style="border-top:1px solid #e2e8f0">
        <label for="srNotes">Reason / notes</label>
        <input type="text" name="notes" id="srNotes" class="form-control" maxlength="1000" placeholder="Optional: why the items are going back (damaged, wrong part, extra stock…)">
      </div>
     </div>

     <div class="sr-card">
      <div class="hd"><h3>Earlier returns on this purchase</h3></div>
      <div id="srHistory"></div>
     </div>
    </div>

    <div class="sr-sum">
     <div class="sr-card">
      <div class="hd"><h3>Return summary</h3><span class="text-muted" id="srQtyTot" style="font-size:12px"></span></div>
      <div class="bd">
        <div class="sm-row"><span>Return date</span><input type="text" name="return_date" class="date" value="<?php echo $cm->today(); ?>"></div>
        <div class="sm-row"><span>Items value</span><b id="smSub">0.00</b></div>
        <div class="sm-note" id="smAdj"></div>
        <div class="sm-net"><span>Less owed to vendor</span><b id="smNet">0.00</b></div>
        <div class="sm-row"><span>Cash received back now</span><input name="refund" id="smRefund" placeholder="0.00" inputmode="decimal"></div>
        <div class="sm-quick"><button type="button" id="smFull">Full amount</button><button type="button" id="smNone">Adjust in account (0)</button></div>
        <div class="sm-row"><span>Vendor balance goes down by</span><b id="smBal">0.00</b></div>
        <div class="sm-note">The items leave your stock. The value is posted to the vendor's ledger as a debit (you owe them less); any cash the vendor pays back is posted against it.</div>
        <button type="button" class="btn sr-save" id="srSave"><i class="fa fa-reply"></i> Save purchase return</button>
      </div>
     </div>
    </div>
   </div>
   </form>
  </div>
 </section>
</div>

<?php $cm->get_footer(""); ?>
<script>
(function () {
  var P_ID = <?php echo json_encode($pId); ?>;
  var state = null, factor = 1;
  var esc = function (s) { return $('<div>').text(s == null ? '' : String(s)).html(); };
  var num = function (v) { v = parseFloat(String(v || '').replace(/,/g, '')); return isFinite(v) ? v : 0; };
  var fmt = function (n) { return (Math.round(num(n) * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  /* Decimal quantities (2.5 kg) are allowed: round to 3 places like the server, show without trailing zeros. */
  var r3 = function (n) { n = num(n); var v = Math.round(+(+Math.abs(n).toPrecision(15) + 'e3')); return (n < 0 ? -1 : 1) * (isFinite(v) ? +(v + 'e-3') : Math.round(Math.abs(n) * 1000) / 1000); };
  var fq = function (n) { return r3(n).toLocaleString('en-US', { maximumFractionDigits: 3 }); };
  var pad = function (n) { return n < 10 ? '00' + n : String(n); };

  function fail(msg) { $('#srLoading, #srMain').hide(); $('#srErrorTxt').text(msg); $('#srError').show(); }

  function load() {
    if (!P_ID) return fail('No purchase invoice selected. Open a return from the Purchase Invoices list or the Purchase Returns page.');
    $.getJSON('ajax_call/pr_action', { action: 'load', p_id: P_ID })
      .done(function (r) { if (r && r.ok) render(r); else fail((r && r.msg) || 'Could not load the purchase invoice.'); })
      .fail(function (x) { fail((x.responseJSON && x.responseJSON.msg) || 'Server error ' + x.status + '. Please reload.'); });
  }

  function render(r) {
    state = r; factor = r.factor || 1;
    var inv = r.invoice, left = 0, returnedVal = 0;
    r.items.forEach(function (it) { left = r3(left + it.returnable); });
    r.returns.forEach(function (x) { returnedVal += num(x.net_total); });

    $('#srInfo').html(
      chip('Purchase', '#' + pad(inv.p_id)) + chip('Date', esc(inv.purchase_date)) + chip('Vendor', esc(inv.vendor_name || ('A/C #' + inv.vendor_id))) +
      chip('Purchase total', fmt(inv.net_total)) + chip('Paid', fmt(inv.paid)) +
      (num(inv.gst) ? chip('Tax', fmt(inv.gst)) : '') +
      (r.returns.length ? chip('Already returned', fmt(returnedVal), 'warn') : ''));

    var html = '';
    r.items.forEach(function (it, i) {
      var full = it.returnable <= 0, max = Math.max(0, Math.min(it.returnable, it.stock));
      html += '<tr class="' + (full ? 'done' : '') + '" data-i="' + i + '">' +
        '<td>' + (i + 1) + '</td>' +
        '<td><div class="ln-n">' + esc(it.name) + '</div>' + (it.ur ? '<div class="ln-ur">' + esc(it.ur) + '</div>' : '') + '</td>' +
        '<td class="r">' + fmt(it.rate) + '</td>' +
        '<td class="r hide-sm">' + it.bought + '</td>' +
        '<td class="r hide-sm">' + (it.returned ? '<span class="tag ret">' + it.returned + '</span>' : '<span class="text-muted">0</span>') + '</td>' +
        '<td class="r hide-sm">' + (it.stock > 0 ? it.stock : '<span class="tag ret">' + it.stock + '</span>') + '</td>' +
        '<td class="r">' + (full ? '<span class="tag">All returned</span>' : max <= 0 ? '<span class="tag ret" title="Nothing left in stock to send back">None in stock</span>' :
          '<div class="sr-qty"><input type="number" min="0" max="' + max + '" step="any" placeholder="0" data-i="' + i + '" title="Up to ' + max + '">' +
          '<button type="button" data-max="' + i + '">All ' + max + '</button></div>') + '</td>' +
        '<td class="r ln-v">—</td></tr>';
    });
    $('#srLines').html(html || '<tr><td colspan="8"><div class="sr-empty">This purchase has no items.</div></td></tr>');
    $('#srAll').toggle(left > 0);
    $('#srSave').prop('disabled', left <= 0).html(left > 0 ? '<i class="fa fa-reply"></i> Save purchase return' : '<i class="fa fa-check"></i> Everything on this purchase has been returned');

    var h = '';
    if (!r.returns.length) h = '<div class="sr-empty" style="padding:24px"><i class="fa fa-history" style="font-size:24px"></i>No returns yet.</div>';
    else {
      h = '<div class="table-responsive" style="border:0;margin:0"><table class="sr-lines"><thead><tr><th>Return #</th><th>Date</th><th class="r">Qty</th>' +
          '<th class="r">Adjusted</th><th class="r">Cash back</th><th class="hide-sm">Notes</th><th class="hide-sm">By</th><th></th></tr></thead><tbody>';
      r.returns.forEach(function (x) {
        h += '<tr id="ret' + x.pr_id + '"><td><b>#' + pad(+x.pr_id) + '</b></td><td>' + esc(x.return_date) + '</td><td class="r">' + fq(x.qty || 0) + '</td>' +
             '<td class="r">' + fmt(x.net_total) + '</td><td class="r">' + fmt(x.refund) + '</td>' +
             '<td class="hide-sm">' + esc(x.notes || '') + '</td><td class="hide-sm">' + esc(x.user_name || '') + '</td>' +
             '<td class="r"><button type="button" class="btn btn-default btn-xs" data-undo="' + x.pr_id + '" title="Undo this return"><i class="fa fa-trash"></i> Undo</button></td></tr>';
      });
      h += '</tbody></table></div>';
    }
    $('#srHistory').html(h);

    $('#srLoading, #srError').hide(); $('#srMain').show();
    $('#smRefund').val(''); $('#srNotes').val('');
    calc();
  }

  function chip(label, value, cls) { return '<div class="sr-chip ' + (cls || '') + '"><small>' + label + '</small><b>' + value + '</b></div>'; }

  function calc() {
    if (!state) return;
    var sub = 0, qty = 0, bad = false;
    $('#srLines input[data-i]').each(function () {
      var it = state.items[$(this).data('i')], q = r3(this.value), $tr = $(this).closest('tr');
      var over = q > Math.min(it.returnable, it.stock) || q < 0 || (this.value !== '' && Math.abs(num(this.value) - q) > 1e-9);
      $(this).toggleClass('bad', over); bad = bad || over;
      if (q > 0 && !over) { sub += q * it.rate; qty = r3(qty + q); }
      $tr.toggleClass('on', q > 0).find('.ln-v').text(q > 0 && !over ? fmt(q * it.rate) : '—');
    });
    var net = Math.round(sub * factor * 100) / 100, refund = num($('#smRefund').val());
    $('#smSub').text(fmt(sub)); $('#smNet').text(fmt(net));
    $('#smAdj').text(sub > 0 && Math.abs(factor - 1) > 0.0001
      ? 'Purchase tax applied proportionally (' + (factor < 1 ? '−' : '+') + fmt(Math.abs(net - sub)) + ').' : '');
    $('#smRefund').toggleClass('bad', refund > net + 0.001);
    $('#smBal').text(fmt(Math.max(0, net - refund)));
    $('#srQtyTot').text(qty ? fq(qty) + ' item' + (qty > 1 ? 's' : '') + ' selected' : '');
    return { net: net, qty: qty, refund: refund, bad: bad };
  }

  $('#srLines').on('input change', 'input', calc)
    .on('click', 'button[data-max]', function () { var i = $(this).data('max'); $('#srLines input[data-i="' + i + '"]').val(Math.min(state.items[i].returnable, state.items[i].stock)); calc(); });
  $('#srAll').on('click', function () { $('#srLines input[data-i]').each(function () { var it = state.items[$(this).data('i')]; this.value = Math.min(it.returnable, it.stock); }); calc(); });
  $('#smRefund').on('input', calc);
  $('#smFull').on('click', function () { $('#smRefund').val(calc().net.toFixed(2)); calc(); });
  $('#smNone').on('click', function () { $('#smRefund').val(''); calc(); });

  $('#srSave').on('click', function () {
    var c = calc();
    if (c.bad) return notify('Check the quantities', 'warning', 'A return quantity is more than what is left to return, or more than you have in stock.');
    if (!c.qty) return notify('Nothing to return', 'warning', 'Enter how many of each item you are sending back to the vendor.');
    if (c.refund > c.net + 0.001) return notify('Check the cash received', 'warning', 'Cash received back cannot be more than the return value (' + fmt(c.net) + ').');

    var data = { action: 'save', p_id: P_ID, return_date: $('[name=return_date]').val(), refund: c.refund, notes: $('#srNotes').val() }, n = 0;
    $('#srLines input[data-i]').each(function () {
      var q = r3(this.value); if (q <= 0) return;
      var it = state.items[$(this).data('i')];
      data['items[' + n + '][product_id]'] = it.product_id; data['items[' + n + '][rate]'] = it.rate; data['items[' + n + '][qty]'] = q; n++;
    });

    confirmBox({ title: 'Send back ' + fq(c.qty) + ' item' + (c.qty > 1 ? 's' : '') + '?',
                 message: 'They leave your stock. You will owe the vendor ' + fmt(c.net) + ' less' + (c.refund ? ', and ' + fmt(c.refund) + ' is received back in cash.' : '.'),
                 ok: 'Save purchase return' }, function () {
      var $b = $('#srSave').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving…');
      $.post('ajax_call/pr_action', data, null, 'json')
        .done(function (r) {
          if (r && r.ok) { notify('Return saved', 'success', r.msg); load(); }
          else { notify('Could not save', 'error', (r && r.msg) || 'Please try again.'); $b.prop('disabled', false).html('<i class="fa fa-reply"></i> Save purchase return'); }
        })
        .fail(function (x) {
          notify('Could not save', 'error', (x.responseJSON && x.responseJSON.msg) || 'Server error ' + x.status + '. Please try again.');
          $b.prop('disabled', false).html('<i class="fa fa-reply"></i> Save purchase return');
        });
    });
  });

  $('#srHistory').on('click', 'button[data-undo]', function () {
    var id = $(this).data('undo');
    confirmBox({ title: 'Undo return #' + pad(id) + '?', message: 'The items come back into stock and the vendor ledger entries (and any cash received back) are cancelled.', ok: 'Undo return', danger: true }, function () {
      $.getJSON('del_rec', { id: id, type: 'purRet' })
        .done(function (r) { if (r && r.ok) { notify('Return undone', 'success', r.msg); load(); } else notify('Could not undo', 'error', (r && r.msg) || 'Please try again.'); })
        .fail(function (x) { notify('Could not undo', 'error', (x.responseJSON && x.responseJSON.msg) || 'Server error ' + x.status + '.'); });
    });
  });

  load();
})();
</script>
