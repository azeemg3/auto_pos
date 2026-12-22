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
  document.title='Stock List';
</script>
<body>
<?php echo $cm->loader();
$opening_qty=$cm->u_total("opening_stock","qty","1");
$purchased_qty=$cm->u_total("stock_details","qty","pi_id!=''");
$sold_qty=$cm->u_total("stock_details","qty","si_id!=''");
$sale_ret_qty=$cm->u_total("stock_details","qty","type='r'");  // sale returns come back into stock
$pur_ret_qty=$cm->u_total("stock_details","qty","type='v'");   // purchase returns go back to the vendor
$rem_qty=$opening_qty+$purchased_qty-$sold_qty+$sale_ret_qty-$pur_ret_qty;
$avg_price=$cm->u_value("stock_details","avg(rate)","pi_id!=''");
$total=$rem_qty*$avg_price;
?>
<div class="content-wrapper" id="loadpage">
<section class="content">
    <?php $cm->page_header(); ?>
<div class="panel panel-default">
  <div class="panel-body">
   <div class="clearfix"></div>
   <div class="table-responsive">
  <h4 class="text-center">Total Stock Value is: <?=number_format($total, 2)?></h4>
  <table class="table table-bordered table-striped" id="stockTable" style="width:100%">
    <thead>
      <tr style="background:#cdcccc; box-shadow:0px 0 1px #777 inset; font-size:12px;">
        <th>#</th>
        <th>Product Name</th>
        <th>Brand Name</th>
        <th>Quantity</th>
        <th>Stock Value</th>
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
    function get_services()
    {
    services=$(".select2-selection__choice").text();
    service=services.replace(/×/g, ",");
    cus_ser=service.substring(1);
    $("#services").val(cus_ser);
    }
    </script>
 <?php 
$cm->get_footer("");
?>
<script>
// Server-side paged stock list (DataTables). Search box: product name.
window.stockTable = initServerTable('#stockTable', 'ajax_call/get_stockList', {
  columns: [{ orderable: false, searchable: false }, null, { orderable: false, searchable: false }, { className: 'text-right' }, { className: 'text-right' }],
  language: { searchPlaceholder: 'Product name', emptyTable: 'No stock yet', zeroRecords: 'No matching products found' }
});
</script>
