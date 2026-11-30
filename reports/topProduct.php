<?php 
require_once'../inc.func.php';
$cm->get_header("../");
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
<body onLoad="call_ajax('ajax_call/get_top_productSale','', 'get_top_productSale')">
<?php echo $cm->loader() ?>
<div class="content-wrapper" id="loadpage">
<section class="content">
    <?php $cm->page_header(); ?>
<div class="panel panel-default">
  <div class="panel-body">
  <form id="serchForm">
   <div class="col-md-2">
    <div class="form-group">
     <input type="text" name="df" class="form-control input-sm date" placeholder="Date From" />
    </div>
   </div>
   <div class="col-md-2">
    <div class="form-group">
     <input type="text" name="dt" class="form-control input-sm date" placeholder="Date To" />
    </div>
   </div>
   <!--<div class="col-md-2">
    <div class="form-group">
     <select class="form-control input-sm select2" name="client_id">
     	<option value="">Select Client</option>
        <?php echo $cm->all_clients() ?>
     </select>
    </div>
   </div> -->
   <div class="col-md-1">
    <div class="form-group">
     <button type="button" class="btn btn-sm btn-primary" onClick="call_ajax('ajax_call/get_top_productSale','serchForm', 'get_top_productSale')"><i class="fa fa-search"></i> Search</button>
    </div>
   </div> 
   <div class="col-md-1">
    <div class="form-group">
     <button type="button" class="btn btn-sm btn-default" onClick="print_report()"><i class="fa fa-print"></i> Print</button>
    </div>
   </div>   
  </form>
   <div class="clearfix"></div>
   <div class="table-responsive">
  <table class="table table-bordered table-striped">
    <thead>
      <tr style="background:#cdcccc; box-shadow:0px 0 1px #777 inset; font-size:12px;">
      	<th>#</th>
        <th>Product Name</th>
        <th>Quantity</th>
      </tr>
    </thead>
    <tbody class="get_top_productSale"></tbody>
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
      
     // Print report function
     function print_report() {
        var df = $('input[name="df"]').val();
        var dt = $('input[name="dt"]').val();
        
        // Build query string
        var params = '';
        if(df && dt) {
            params = '?df=' + encodeURIComponent(df) + '&dt=' + encodeURIComponent(dt);
        }
        
        // Open print window
        var printWindow = window.open('print_top_products.php' + params, '_blank', 'width=900,height=700');
        if (printWindow) {
            printWindow.focus();
        } else {
            alert('Please allow popups for this website to print the report.');
        }
     }
    </script>
 <?php 
$cm->get_footer("../");
?>
