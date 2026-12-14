<?php 
require_once'../inc.func.php';
// Voucher pages (receipt_voucher / payment_voucher / journal_voucher) set $voucherVt and include this page.
$voucherTypes = [
    'RV' => ['name' => 'Receipt Voucher', 'fromTypes' => ['Client'], 'toTypes' => ['Cash', 'Bank'], 'narration' => 'Payment received from {from} to {to}', 'from' => 'Received From (A/C credited)', 'to' => 'Received In - Cash / Bank (A/C debited)'],
    'PV' => ['name' => 'Payment Voucher', 'from' => 'Paid From - Cash / Bank (A/C credited)', 'to' => 'Paid To (A/C debited)'],
    'JV' => ['name' => 'Journal Voucher', 'from' => 'Credit A/C', 'to' => 'Debit A/C'],
];
$voucherVt = (isset($voucherVt) && isset($voucherTypes[$voucherVt])) ? $voucherVt : '';
$vMeta = $voucherVt ? $voucherTypes[$voucherVt] : ['name' => 'Transaction', 'from' => 'From', 'to' => 'To'];
$fromTypes = isset($vMeta['fromTypes']) ? $vMeta['fromTypes'] : []; // limits the "From" and search account lists
$toTypes   = isset($vMeta['toTypes']) ? $vMeta['toTypes'] : [];     // limits the "To" account list
$narrTpl   = isset($vMeta['narration']) ? $vMeta['narration'] : '';  // auto narration once From and To are picked
$cm->get_header("../");
?>
<style type="text/css">
  
  .select2-container .select2-selection--single {
    box-sizing: border-box;
    cursor: pointer;
    display: block;
    height: 34px;
    user-select: none;
    -webkit-user-select: none;
    border-radius: 0px;
	height: 30px !important;
}
.select2
{
	width:100% !important;
}
</style>
<script>
document.title=<?php echo json_encode($voucherVt ? $vMeta['name'] . 's' : 'Transaction A/C'); ?>;
</script>
<body>
<?php echo $cm->loader(); ?>
<!-- ==================Modal for Edit trans account====================-->
<div class="modal fade" id="transaction" role="dialog">
    <div class="modal-dialog">
      <!-- Modal content-->
      <div class="modal-content">
        <div class="modal-header">
          <?php $newTitle = $voucherVt ? 'New ' . $vMeta['name'] : 'New Transaction'; ?>
          <h4 class="modal-title" data-new-title="<?php echo htmlspecialchars($newTitle); ?>"><?php echo htmlspecialchars($newTitle); ?></h4>
        </div>
        <div class="col-sm-8 col-sm-offset-2 alert alert-success alert-dismissable success-load" style="display:none;">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4>	<i class="icon fa fa-check"></i> Alert!</h4>
            Transaction Successfully.
        </div>
        <div class="col-sm-8 col-sm-offset-2 alert alert-danger alert-dismissable error-load" style="display:none;">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4><i class="icon fa fa-ban"></i> Alert!</h4>
              Something Wrong With your Query.      
        </div>
        <div class="clearfix"></div>
         <form id="trans_acc_form">
         <input type="hidden" name="trans_code">
        <div class="modal-body">
          <p><div class="panel panel-default">
            <div class="panel-body">
                <div class="col-sm-6">
                	<div class="form-group">
                    	<label>Transaction Date</label>
                    	<input type="text" class="form-control input-sm date" name="trans_date" placeholder="Transaction Date"
                        value="<?php echo $cm->today(); ?>">
                    </div>
                </div>
                <div class="col-sm-6">
                	<div class="form-group">
                    	<label>Voucher Type</label>
                    <?php if ($voucherVt) { ?>
                    	<input type="hidden" name="vt" value="<?php echo $voucherVt; ?>">
                    	<input type="text" class="form-control input-sm" value="<?php echo $voucherVt . ' - ' . htmlspecialchars($vMeta['name']); ?>" readonly>
                    <?php } else { ?>
                    	<select class="form-control input-sm" name="vt">
                        	<?php echo $cm->vt(); ?>
                        </select>
                    <?php } ?>
                    </div>
                </div>
                <div class="clearfix"></div>
                <div class="col-sm-12">
                	<div class="form-group">
                    	<select class="form-control select2 trans_from" name="trans_from">
                        	<option value=""><?php echo htmlspecialchars($vMeta['from']); ?></option>
                          	<?php echo $cm->trans_acc('', $fromTypes); ?>
                        </select>
                    </div>
                </div>
                 <div class="col-sm-12">
                	<div class="form-group">
                    	<select  class="form-control select2 trans_to" name="trans_to" data-types="<?php echo htmlspecialchars(implode(',', $toTypes)); ?>">
                        	<option value=""><?php echo htmlspecialchars($vMeta['to']); ?></option>
                            <?php if (!$toTypes) { ?><option value="">Select A/C</option><?php } ?>
                          	<?php echo $cm->trans_acc('', $toTypes); ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-12">
                	<div class="form-group">
                        <input type="text" class="form-control input-sm number" placeholder="Amount" name="amount">
                    </div>
                </div>
                <div class="clearfix"></div>
                <div class="col-sm-12">
                	<div class="form-group">
                    	<label>Narration </label>
                    	<input type="text" class="form-control input-sm" name="short_address" data-template="<?php echo htmlspecialchars($narrTpl); ?>">
                    </div>
                </div>
            </div>
            <!-- panel-body-->
          </div>
          <!--panel-default-->
          </p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-success input-sm" onClick="trans_action()" >Submit</button>
          <button type="button" class="btn btn-warning input-sm" data-dismiss="modal" onClick="empty_fields('new-vendor')">Cancel</button>
        </div>
        </form>
      </div>
      
    </div>
</div>
<!-- ==================Modal for Edit trans account====================-->
<div class="content-wrapper">
<section class="content">
    <?php $cm->page_header(); ?>
<div class="panel panel-default">
  <div class="panel-body">
  <form id="searchForm">
         <div class="col-md-2">
            <div class="form-group">
             <input type="text" name="df" placeholder="Search From Date" class="form-control input-sm date">
            </div>
        </div>
        <!-- col-lg-2-->
        <div class="col-md-2">
            <div class="form-group">
             <input type="text" name="dt" placeholder="Search To Date" class="form-control input-sm date">
            </div>
        </div>
        <!-- col-lg-2-->
        <div class="col-md-3">
            <div class="form-group">
             <select class="form-control input-sm select2" name="trans_acc">
             	<option value=""><?php echo $fromTypes ? 'Select Client' : 'Select A/C'; ?></option>
                <?php echo $cm->trans_acc('', $fromTypes) ?>
             </select>
            </div>
        </div>
        <!-- col-lg-2-->
        <div class="col-md-1">
            <div class="form-group">
             <button type="button" class="btn btn-sm btn-primary" id="transSearch">
             <i class="fa fa-search"></i> Search</button>
            </div>
        </div>
        <!-- col-lg-2-->
        <div class="col-md-4">
            <div class="form-group">
             <button type="button" class="btn btn-sm btn-success pull-right" onClick="addNew_trans()">New <?php echo htmlspecialchars($vMeta['name']); ?></button>
            </div>
        </div>
        <!-- col-lg-2-->
   </form>
   <div class="clearfix"></div>
   <div class="table-responsive">
  <table class="table table-bordered table-striped" id="transTable" style="width:100%">
    <thead>
      <tr style="background:#cdcccc; box-shadow:0px 0 1px #777 inset; font-size:12px;">
            	<th>Voucher#</th>
                <th>Date</th>
                <th>A/C Name</th>
                <th>Description</th>
                <th>Amount</th>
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
   <script src="../plugins/jQuery/jQuery-2.1.4.min.js"></script>
    <script>
     $(function () {
        //Initialize Select2 Elements
        $(".select2").select2();
      });
    </script>
 <?php 
$cm->get_footer("../");
?>
<script>
// Server-side paged transaction list (DataTables).
(function ($) {
  $.fn.dataTable.ext.errMode = 'none';
  var $f = $('#searchForm');
  window.transTable = $('#transTable').on('error.dt', function (e, s, t, msg) {
      var x = s.jqXHR || {};
      if (x.status === 401) { window.location = '../login'; return; }
      if (typeof notify === 'function') notify('Could not load transactions', 'error', (x.responseJSON && x.responseJSON.error) || 'Please refresh the page and try again.');
    }).DataTable({
    serverSide: true, processing: true, searchDelay: 400,
    pageLength: 25, lengthMenu: [10, 25, 50, 100], order: [[0, 'desc']],
    ajax: { url: 'ajax_call/transaction_list', type: 'POST',
            data: function (d) { d.df = $f.find('[name=df]').val(); d.dt = $f.find('[name=dt]').val(); d.trans_acc = $f.find('[name=trans_acc]').val(); d.vt = <?php echo json_encode($voucherVt); ?>; } },
    columns: [{ width: '8%' }, { width: '10%' }, null, null, { className: 'text-right', width: '10%' }, { orderable: false, searchable: false, width: '110px', className: 'text-center' }],
    language: { search: 'Search:', searchPlaceholder: 'A/C, narration, voucher…', processing: '<i class="fa fa-spinner fa-spin"></i> Loading…',
                emptyTable: 'No transactions found', zeroRecords: 'No matching transactions found', lengthMenu: 'Show _MENU_' }
  });
  $('#transSearch').on('click', function () { transTable.ajax.reload(); });
  // Auto narration (e.g. Receipt Voucher): filled from the From / To names until the user types their own text.
  var $narr = $('#trans_acc_form [name=short_address]'), tpl = $narr.attr('data-template');
  if (tpl) {
    var accName = function (sel) { var $o = $('#trans_acc_form [name=' + sel + '] option:selected'); return $o.val() ? $.trim($o.text()) : ''; };
    var fillNarr = function () {
      if ($narr.data('manual')) return;
      var from = accName('trans_from'), to = accName('trans_to');
      $narr.val(from && to ? tpl.replace('{from}', from).replace('{to}', to) : '');
    };
    $('#trans_acc_form').on('change', '[name=trans_from], [name=trans_to]', fillNarr);
    // typing your own narration stops auto-fill; clearing the box turns it back on
    $narr.on('input', function () { $narr.data('manual', $.trim($narr.val()) !== ''); if (!$narr.data('manual')) fillNarr(); });
    $('#transaction').on('show.bs.modal', function () { $narr.data('manual', false); fillNarr(); });
    // edit: a voucher was loaded into the form; fill the narration only if it was saved empty
    $narr.on('narration:loaded', function () { if ($.trim($narr.val()) === '') fillNarr(); });
  }
  // refresh the list after a new transaction is saved from the modal
  $(document).ajaxSuccess(function (e, xhr, opt) { if (opt.url && opt.url.indexOf('get_trans_action') === 0 && $.trim(xhr.responseText) === '1') transTable.ajax.reload(null, false); });
})(jQuery);
</script>
