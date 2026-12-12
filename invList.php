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
  columns: [null, null, null, { className: 'text-right' }, { orderable: false, searchable: false, width: '15%' }],
  language: { searchPlaceholder: 'Invoice no or client', emptyTable: 'No invoices yet', zeroRecords: 'No matching invoices found' }
});
$('#serchForm').on('submit', function (e) { e.preventDefault(); invTable.ajax.reload(); });
</script>
