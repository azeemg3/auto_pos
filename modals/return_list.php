<?php
/**
 * Shared body of sale_returns.php and purchase_returns.php (set $RET_KIND to 'sale' or 'purchase' before including).
 * List of returns with date range, search, totals, and a box to start a new return by invoice number.
 */
$sale = $RET_KIND === 'sale';
$L = $sale
    ? ['inv' => 'Invoice', 'party' => 'Customer', 'net' => 'Credited', 'refund' => 'Cash paid back', 'page' => 'sale_return',
       'list' => 'invList', 'listLabel' => 'Sale invoices', 'new' => 'New sale return', 'icon' => 'fa-undo',
       'undoMsg' => 'The items come out of stock again and the credit (and any cash refund) is cancelled in the customer ledger.']
    : ['inv' => 'Purchase', 'party' => 'Vendor', 'net' => 'Adjusted', 'refund' => 'Cash received back', 'page' => 'purchase_return',
       'list' => 'purchaseList', 'listLabel' => 'Purchase invoices', 'new' => 'New purchase return', 'icon' => 'fa-reply',
       'undoMsg' => 'The items come back into stock and the vendor ledger entries (and any cash received back) are cancelled.'];
?>
<style>
  .rl-new { display:flex; gap:6px; align-items:center; }
  .rl-new input { width:150px; }
  .rl-sum { display:flex; gap:10px; flex-wrap:wrap; margin:4px 0 14px; }
  .rl-sum div { padding:8px 14px; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc; min-width:140px; }
  .rl-sum small { display:block; font-size:11px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#64748b; }
  .rl-sum b { font-size:16px; font-variant-numeric:tabular-nums; }
</style>
<div class="content-wrapper" id="loadpage">
<section class="content">
  <?php $cm->page_header(null, null, '<a class="btn btn-default" href="' . $L['list'] . '"><i class="fa fa-list"></i> ' . $L['listLabel'] . '</a>'); ?>
<div class="panel panel-default">
  <div class="panel-body">
  <form id="rlForm" onsubmit="return false" autocomplete="off">
     <div class="col-md-2"><div class="form-group">
        <input type="text" name="df" class="form-control input-sm date" placeholder="Date from">
     </div></div>
     <div class="col-md-2"><div class="form-group">
        <input type="text" name="dt" class="form-control input-sm date" placeholder="Date to">
     </div></div>
     <div class="col-md-2"><div class="form-group">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-search"></i> Search</button>
        <button type="button" class="btn btn-sm btn-default" id="rlReset">Clear</button>
     </div></div>
     <div class="col-md-6"><div class="form-group rl-new pull-right">
        <input type="text" id="rlInv" class="form-control input-sm" inputmode="numeric" placeholder="<?= $L['inv'] ?> no.">
        <button type="button" class="btn btn-sm btn-warning" id="rlGo"><i class="fa <?= $L['icon'] ?>"></i> <?= $L['new'] ?></button>
     </div></div>
  </form>
  <div class="clearfix"></div>
  <div class="rl-sum">
    <div><small>Returns</small><b id="rlCount">0</b></div>
    <div><small>Items</small><b id="rlQty">0</b></div>
    <div><small><?= $L['net'] ?></small><b id="rlNet">0.00</b></div>
    <div><small><?= $L['refund'] ?></small><b id="rlRefund">0.00</b></div>
  </div>
  <div class="table-responsive">
  <table class="table table-bordered table-striped" id="rlTable" style="width:100%">
    <thead>
      <tr style="background:#cdcccc; box-shadow:0px 0 1px #777 inset; font-size:12px;">
        <th>Return #</th>
        <th>Date</th>
        <th><?= $L['inv'] ?> #</th>
        <th><?= $L['party'] ?></th>
        <th>Qty</th>
        <th><?= $L['net'] ?></th>
        <th><?= $L['refund'] ?></th>
        <th>By</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody></tbody>
  </table>
  </div>
  </div>
</div>
</section>
</div>
<?php $cm->get_footer(""); ?>
<script>
(function ($) {
  var KIND = <?= json_encode($RET_KIND) ?>, PAGE = <?= json_encode($L['page']) ?>;
  window.rlTable = initServerTable('#rlTable', 'ajax_call/get_returnList', {
    extraData: function (d) { d.kind = KIND; d.df = $('#rlForm [name=df]').val() || ''; d.dt = $('#rlForm [name=dt]').val() || ''; },
    columns: [null, null, null, null, { className: 'text-right', orderable: false }, { className: 'text-right' }, { className: 'text-right' },
              { orderable: false }, { orderable: false, searchable: false, width: '110px', className: 'text-center' }],
    language: { searchPlaceholder: 'Return / invoice no, name, notes', emptyTable: 'No returns yet', zeroRecords: 'No matching returns found' }
  });
  $('#rlTable').on('xhr.dt', function (e, s, json) {
    if (!json) return;
    $('#rlCount').text(json.recordsFiltered || 0); $('#rlQty').text(json.sumQty || 0);
    $('#rlNet').text(json.sumNet || '0.00'); $('#rlRefund').text(json.sumRefund || '0.00');
  });
  $('#rlForm').on('submit', function () { rlTable.ajax.reload(); });
  $('#rlReset').on('click', function () { $('#rlForm [name=df], #rlForm [name=dt]').val(''); rlTable.ajax.reload(); });

  // Start a new return: type the invoice number, go to its return page.
  var go = function () {
    var n = parseInt(String($('#rlInv').val()).replace(/\D/g, ''), 10);
    if (!n) { notify('Enter the <?= strtolower($L['inv']) ?> number', 'warning', 'Type the number of the invoice the items came from.'); $('#rlInv').focus(); return; }
    location.href = PAGE + '?id=' + n;
  };
  $('#rlGo').on('click', go);
  $('#rlInv').on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); go(); } });

  window.undo_return = function (id) {
    confirmBox({ title: 'Undo return #' + id + '?', message: <?= json_encode($L['undoMsg']) ?>, ok: 'Undo return', danger: true }, function () {
      $.getJSON('del_rec', { id: id, type: <?= json_encode($sale ? 'saleRet' : 'purRet') ?> })
        .done(function (r) { if (r && r.ok) { notify('Return undone', 'success', r.msg); rlTable.ajax.reload(null, false); } else notify('Could not undo', 'error', (r && r.msg) || 'Please try again.'); })
        .fail(function (x) { notify('Could not undo', 'error', (x.responseJSON && x.responseJSON.msg) || 'Server error ' + x.status + '.'); });
    });
  };
})(jQuery);
</script>
