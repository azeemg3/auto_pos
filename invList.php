<?php 
require_once'inc.func.php';
$cm->get_header("");
?>
<style type="text/css">
  
  .select2-container .select2-selection--single {
    box-sizing: border-box;
    cursor: pointer;
    display: block;
    height: 30px;
    user-select: none;
    -webkit-user-select: none;
    border-radius: 0px;
}
</style>
<script>
document.title='Invoices List';
</script>
<body>
<?php require_once'modals/sale_invoice_view.php'; ?>
<!-- ================== Receive payment against an invoice ================== -->
<style>
  #rpModal .rp-sum { background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px 14px; margin-bottom:14px; }
  #rpModal .rp-sum table { width:100%; }
  #rpModal .rp-sum td { padding:3px 0; }
  #rpModal .rp-sum td:last-child { text-align:right; font-weight:600; }
  #rpModal .rp-sum .rp-due td { border-top:1px dashed #cbd5e1; padding-top:7px; font-size:15px; color:#b91c1c; font-weight:700; }
  #rpModal .rp-after { font-size:13px; margin-top:-6px; margin-bottom:10px; }
  #rpModal .rp-after b { font-size:14px; }
</style>
<div class="modal fade" id="rpModal" role="dialog">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title"><i class="fa fa-money" style="color:#16a34a"></i> Receive Payment &middot; Invoice #<span data-rp="serial"></span></h4>
      </div>
      <form id="rpForm" autocomplete="off" onsubmit="return false">
      <input type="hidden" name="s_id">
      <div class="modal-body">
        <div class="rp-sum"><table>
          <tr><td>Customer</td><td data-rp="client"></td></tr>
          <tr><td>Invoice date</td><td data-rp="date"></td></tr>
          <tr><td>Invoice total</td><td>Rs <span data-rp="total"></span></td></tr>
          <tr><td>Already received</td><td>Rs <span data-rp="received"></span></td></tr>
          <tr class="rp-ret"><td>Items returned</td><td>Rs <span data-rp="returned"></span></td></tr>
          <tr class="rp-due"><td>Remaining balance</td><td>Rs <span data-rp="remaining_fmt"></span></td></tr>
        </table></div>
        <div class="row">
          <div class="col-sm-6"><div class="form-group">
            <label>Amount received</label>
            <input type="text" class="form-control input-sm number" name="amount" placeholder="0.00">
          </div></div>
          <div class="col-sm-6"><div class="form-group">
            <label>Date</label>
            <input type="text" class="form-control input-sm date" name="pay_date">
          </div></div>
        </div>
        <div class="rp-after">Remaining after this payment: <b>Rs <span id="rpLeft">0.00</span></b></div>
        <div class="form-group">
          <label>Received in (Cash / Bank)</label>
          <select class="form-control input-sm" name="acc_id">
            <option value="">Select Cash / Bank account</option>
            <?php echo $cm->trans_acc('', ['Cash', 'Bank']); ?>
          </select>
        </div>
        <div class="form-group">
          <label>Note <small class="text-muted">(filled in for you, you can change it)</small></label>
          <input type="text" class="form-control input-sm" name="note" maxlength="150">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default input-sm" data-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success input-sm" id="rpSave"><i class="fa fa-check"></i> Save Payment</button>
      </div>
      </form>
    </div>
  </div>
</div>
<div class="content-wrapper" id="loadpage">
<section class="content">
    <?php $cm->page_header(); ?>
<div class="panel panel-default">
  <div class="panel-body">
  <form id="serchForm">
     <div class="col-md-2">
     	<div class="form-group">
        	<input type="text" name="df" class="form-control input-sm date" placeholder="Date From">
        </div>
     </div>
     <!--col-md-2-->
     <div class="col-md-1">
      <button type="button" class="btn btn-sm btn-primary" onClick="reloadServerTable('#invTable')">
      <i class="fa fa-search"></i> Search</button>
     </div>
   </form>
   <div class="clearfix"></div>
   <div class="table-responsive">
  <table class="table table-bordered table-striped" id="invTable" style="width:100%">
    <thead>
      <tr style="background:#cdcccc; box-shadow:0px 0 1px #777 inset; font-size:12px;">
      	<th>Invoice No</th>
        <th>Date</th>
        <th>Client Name</th>
        <th>Total Amount</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody></tbody>
    </table>
  </div>
</div>
<!--panel panel-default-->

  </div>
    <!--panel-body-->
    </section>
</div>
<!-- container-->
<!-- jQuery 2.1.4 -->
  <script src="plugins/jQuery/jQuery-2.1.4.min.js"></script> 
    <script>
     $(function () {
        //Initialize Select2 Elements
        $(".select2").select2();
      });
    </script>
 <?php 
$cm->get_footer("");
?>
<script>
// Server-side paged invoice list (DataTables). Search box: invoice number or client name.
window.invTable = initServerTable('#invTable', 'ajax_call/get_invList', {
  extraData: function (d) { d.df = $('#serchForm [name=df]').val() || ''; },
  columns: [null, null, null, { className: 'text-right' }, { orderable: false, searchable: false, width: '110px', className: 'text-center' }],
  language: { searchPlaceholder: 'Invoice no or client', emptyTable: 'No invoices yet', zeroRecords: 'No matching invoices found' }
});
$('#serchForm').on('submit', function (e) { e.preventDefault(); invTable.ajax.reload(); });

// ---- Receive payment popup ----
(function ($) {
  var $m = $('#rpModal'), $f = $('#rpForm'), due = 0, busy = false, client = '';
  var $note = $f.find('[name=note]'), $acc = $f.find('[name=acc_id]');
  // Auto note: "Payment received from <customer> to <cash/bank>", until the user types their own text.
  var fillNote = function () {
    if ($note.data('manual')) return;
    var acc = $acc.val() ? $.trim($acc.find('option:selected').text()) : '';
    $note.val('Payment received from ' + client + (acc ? ' to ' + acc : ''));
  };
  $acc.on('change', fillNote);
  $note.on('input', function () { $note.data('manual', $.trim($note.val()) !== ''); if (!$note.data('manual')) fillNote(); });
  var num = function (v) { var n = parseFloat(String(v).replace(/,/g, '')); return isNaN(n) ? 0 : n; };
  var money = function (n) { return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var showLeft = function () {
    var left = due - num($f.find('[name=amount]').val());
    $('#rpLeft').text(money(Math.max(0, left))).css('color', left < -0.004 ? '#b91c1c' : (left <= 0.004 ? '#15803d' : '#111'));
  };
  window.receive_payment = function (sId) {
    $.getJSON('ajax_call/receive_payment', { action: 'info', s_id: sId }).done(function (d) {
      if (!d.ok) { notify('Cannot receive payment', 'error', d.msg); return; }
      $f[0].reset();
      $.each(d, function (k, v) { $m.find('[data-rp=' + k + ']').text(v); });
      $m.find('.rp-ret').toggle(!!d.returned);
      due = num(d.remaining);
      $f.find('[name=s_id]').val(d.s_id);
      $f.find('[name=amount]').val(due.toFixed(2));   // default: pay off the whole balance
      $f.find('[name=pay_date]').val(d.today);
      if ($f.find('[name=acc_id] option').length === 2) $f.find('[name=acc_id]').prop('selectedIndex', 1); // only one Cash/Bank account
      client = d.client; $note.data('manual', false); fillNote();
      showLeft();
      $m.modal({ backdrop: 'static' });
    }).fail(function (x) {
      if (x.status === 401) { window.location = 'login'; return; }
      notify('Cannot receive payment', 'error', (x.responseJSON && x.responseJSON.msg) || 'Please refresh the page and try again.');
    });
  };
  $m.on('shown.bs.modal', function () { $f.find('[name=amount]').focus().select(); });
  $f.on('input', '[name=amount]', showLeft);
  $f.on('keydown', 'input', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('#rpSave').click(); } });
  $('#rpSave').on('click', function () {
    var amt = num($f.find('[name=amount]').val());
    if (amt <= 0) { notify('Enter the amount received', 'warning'); return; }
    if (amt > due + 0.004) { notify('Amount is more than the remaining balance', 'warning', 'Remaining: Rs ' + money(due)); return; }
    if (!$f.find('[name=acc_id]').val()) { notify('Choose the Cash / Bank account', 'warning', 'Where did the money go?'); return; }
    if (busy) return; busy = true;
    var $b = $(this).prop('disabled', true);
    $.post('ajax_call/receive_payment', $f.serialize() + '&action=save', null, 'json').done(function (d) {
      if (!d.ok) { notify('Payment not saved', 'error', d.msg); return; }
      $m.modal('hide');
      notify('Payment received', 'success', d.msg);
      invTable.ajax.reload(null, false);
    }).fail(function (x) {
      if (x.status === 401) { window.location = 'login'; return; }
      notify('Payment not saved', 'error', (x.responseJSON && x.responseJSON.msg) || 'Please try again.');
    }).always(function () { busy = false; $b.prop('disabled', false); });
  });
})(jQuery);
</script>
