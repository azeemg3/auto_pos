<?php
require_once'../inc.func.php';
$cm->get_header("../");
// clients.php / vendors.php set $ACC_TYPE to lock this page to one account type.
$ACC_TYPE = isset($ACC_TYPE) && in_array($ACC_TYPE, ['Client', 'Vendor'], true) ? $ACC_TYPE : '';
$accLabel = $ACC_TYPE ?: 'A/C';
$defDrCr  = $ACC_TYPE === 'Vendor' ? 'cr' : 'dr'; // client owes us (DR), we owe vendor (CR)
$typeField = $ACC_TYPE
  ? '<input class="form-control input-sm" value="' . $ACC_TYPE . '" readonly>'
    . '<input type="hidden" name="trans_acc_type" value="' . $ACC_TYPE . '">'
  : '<select class="form-control input-sm" name="trans_acc_type"><option value="">Select A/C Type</option>' . $cm->trans_acc_type() . '</select>';
$listTypeField = '<input type="hidden" name="list_type" value="' . $ACC_TYPE . '">';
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
document.title='Transaction A/C';
</script>
<body>
<!-- ==================Modal for Edit trans account====================-->
<div class="modal fade" id="transacc" role="dialog">
    <div class="modal-dialog">
    
      <!-- Modal content-->
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" onClick="reset_form('editForm')">&times;</button>
          <h4 class="modal-title">Update <?= $ACC_TYPE ?: 'Account' ?></h4>
        </div>
        <form id="editForm">
          <input type="hidden" name="trans_acc_id" value="0">
          <?= $listTypeField ?>
        <div class="modal-body">
          <div class="col-md-6">
            <div class="form-group">
              <label>A/C Type</label>
              <?= $typeField ?>
            </div>
          </div>
          <!--col-md-5-->
          <div class="col-md-6">
            <div class="form-group">
              <label><?= $accLabel ?> Name</label>
              <input type="text" class="form-control input-sm" name="trans_acc_name">
            </div>
          </div>
          <!--col-md-5-->
          <div class="col-md-6">
          <div class="form-group">
            <label>Balance Type</label>
             <select class="form-control input-sm" name="dr_cr">
             	<?php echo $cm->dr_cr() ?>
             </select>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label>Amount</label>
             <input type="text" name="amount" class="form-control input-sm">
          </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
            <label>City</label>
             <select class="form-control input-sm" name="city_name">
             	<option value="">Select City</option>
                <?php echo $cm->cities() ?>
             </select>
            </div>
        </div>
        <!-- col-lg-6-->
        <div class="col-md-6">
            <div class="form-group">
            <label>Area</label>
             <select class="form-control input-sm" name="area_name">
             	<option value="">Select Area</option>
                <?php echo $cm->areas() ?>
             </select>
            </div>
        </div>
        <!-- col-lg-6-->
        <div class="col-md-4">
          <div class="form-group">
             <input type="tel" name="trans_acc_phone" class="form-control input-sm" placeholder="Phone (03XX XXXXXXX)">
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
             <input type="text" name="trans_acc_address" class="form-control input-sm" placeholder="Description">
          </div>
        </div>
          <div class="col-md-2">
            <div class="form-group">
              <div class="clearfix"></div>
               <button type="button" class="btn btn-sm btn-success" onClick="add_new_acc('editForm')">Update</button>
            </div>
          </div>
        </div>
      </form>
        <div class="clearfix"></div>
        <div class="modal-footer">
          
        </div>
      </div>
      
    </div>
  </div>
<!-- ==================Modal for Edit trans account====================-->
<div class="content-wrapper" id="loadpage">
<section class="content">
    <?php $cm->page_header(); ?>
<div class="panel panel-default">
  <div class="panel-body">
  <form id="form">
   <input type="hidden" name="trans_acc_id" value="0">
   <?= $listTypeField ?>
  <div class="col-md-2">
            <div class="form-group">
            <label>A/c Type</label>
            <?= $typeField ?>
            </div>
        </div>
        <!-- col-lg-2-->
        <div class="col-md-2">
            <div class="form-group">
            <label><?= $accLabel ?> Name</label>
            <input type="text" name="trans_acc_name" class="form-control input-sm" placeholder="<?= $ACC_TYPE ? $ACC_TYPE . ' name' : 'Account Name' ?>"
            value="">
            </div>
        </div>
        <!-- col-lg-2-->
         <div class="col-md-2">
            <div class="form-group">
            <label>Balance Type</label>
             <select class="form-control input-sm" name="dr_cr">
             	<?php echo $cm->dr_cr($defDrCr) ?>
             </select>
            </div>
        </div>
        <!-- col-lg-2-->
        <div class="col-md-2">
            <div class="form-group">
            <label>Amount</label>
             <input type="text" name="amount" class="form-control input-sm " name="amount" placeholder="OB Amount">
            </div>
        </div>
        <!-- col-lg-2-->
        <div class="col-md-2">
            <div class="form-group">
            <label>City</label>
             <select class="form-control input-sm" name="city_name">
             	<option value="">Select City</option>
                <?php echo $cm->cities() ?>
             </select>
            </div>
        </div>
        <!-- col-lg-2-->
        <div class="col-md-2">
            <div class="form-group">
            <label>Area</label>
             <select class="form-control input-sm" name="area_name">
             	<option value="">Select Area</option>
                <?php echo $cm->areas() ?>
             </select>
            </div>
        </div>
        <!-- col-lg-2-->
        <div class="clearfix"></div>
        <div class="col-md-3">
          <div class="form-group">
            <input type="tel" name="trans_acc_phone" class="form-control input-sm" placeholder="Phone (03XX XXXXXXX)">
          </div>
        </div>
        <div class="col-md-5">
          <div class="form-group">
            <input type="text" name="trans_acc_address" class="form-control input-sm" placeholder="Description">
          </div>
        </div>
        <div class="col-md-2">
          <div class="form-group">
            <button type="button" class="btn btn-sm btn-primary" onClick="add_new_acc('form')">Submit</button>
          </div>
        </div>
   </form>
  <div class="clearfix"></div>
  <hr><hr>
  <form id="searchForm">
        <?= $listTypeField ?>
        <?php if ($ACC_TYPE): ?>
         <input type="hidden" name="ser_trans_acc_type" value="<?= $ACC_TYPE ?>">
        <?php else: ?>
         <div class="col-md-2">
            <div class="form-group">
             <select class="form-control input-sm" name="ser_trans_acc_type">
             	<option value="">A/C Type</option>
             	 <?php echo $cm->trans_acc_type() ?>
             </select>
            </div>
        </div>
        <?php endif; ?>
        <!-- name search: use the Search box above the table -->
   </form>
   <div class="clearfix"></div>
   <div class="table-responsive">
  <table class="table table-bordered table-striped" id="accTable" style="width:100%">
    <thead>
      <tr style="background:#cdcccc; box-shadow:0px 0 1px #777 inset; font-size:12px;">
            	<th width="16%">A/C Name</th>
                <th>A/C </th>
                <th>City</th>
                <th>Area</th>
                <th width="12%">Amount</th>
                <th>Description</th>
                <th width="10%">Action</th>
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
// Server-side paged account list (DataTables).
(function ($) {
  $.fn.dataTable.ext.errMode = 'none';
  var $type = $('#searchForm [name=ser_trans_acc_type]');
  window.accTable = $('#accTable').on('error.dt', function (e, s, t, msg) {
      var x = s.jqXHR || {};
      if (x.status === 401) { window.location = '../login'; return; }
      if (typeof notify === 'function') notify('Could not load the list', 'error', (x.responseJSON && x.responseJSON.error) || 'Please refresh the page and try again.');
    }).DataTable({
    serverSide: true, processing: true, searchDelay: 400,
    pageLength: 25, lengthMenu: [10, 25, 50, 100], order: [],
    ajax: { url: '../ajax_call/trans_acc_list', type: 'POST',
            data: function (d) { d.list_type = $('#searchForm [name=list_type]').val() || ''; d.ser_trans_acc_type = $type.val() || ''; } },
    columns: [null, null, null, null, { className: 'text-right' }, null, { orderable: false, searchable: false }],
    language: { search: 'Search:', searchPlaceholder: 'Name, city, area…', processing: '<i class="fa fa-spinner fa-spin"></i> Loading…',
                emptyTable: 'No accounts yet', zeroRecords: 'No matching accounts found', lengthMenu: 'Show _MENU_' }
  });
  $type.on('change', function () { accTable.ajax.reload(); });
})(jQuery);
</script>
