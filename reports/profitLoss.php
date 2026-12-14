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
/* Print: report heading + table only */
.pl-print-head { display: none; }
@media print {
  #serchForm, .content-header, .page-header, .ph { display: none !important; }
  .pl-print-head { display: block; text-align: center; margin-bottom: 12px; }
  .pl-print-head h2 { margin: 0; font-size: 20px; }
  .pl-print-head h3 { margin: 4px 0 0; font-size: 15px; }
  .pl-print-head p { margin: 4px 0 0; color: #555; }
  table { font-size: 12px; }
  thead tr { background: #e5e5e5 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  tbody tr:last-child td { font-weight: 700; border-top: 2px solid #000 !important; }
}
</style>
<script>
document.title='Profit & Loss';
</script>
<body onLoad="call_ajax('ajax_call/get_profit_loss','', 'get_profit_loss')">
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
     <input type="text" class="form-control input-sm" placeholder="Invoice No" name="inv_no" />
    </div>
   </div>--> 
   <div class="col-md-1">
    <div class="form-group">
     <button type="button" class="btn btn-sm btn-primary" onClick="call_ajax('ajax_call/get_profit_loss','serchForm', 'get_profit_loss')"><i class="fa fa-search"></i> Search</button>
    </div>
   </div> 
   <div class="col-md-1">
    <div class="form-group">
     <button type="button" class="btn btn-sm btn-default" onClick="printProfitLoss()"><i class="fa fa-print"></i> Print</button>
    </div>
   </div>   
  </form>
   <div class="clearfix"></div>
   <div class="pl-print-head">
     <h2><?php $biz = $cm->biz(); echo htmlspecialchars($biz['name']); ?></h2>
     <h3>Profit &amp; Loss Report</h3>
     <p id="plPeriod"></p>
   </div>
   <div class="table-responsive">
  <table class="table table-bordered table-striped">
    <thead>
      <tr style="background:#cdcccc; box-shadow:0px 0 1px #777 inset; font-size:12px;">
      	<th>Invoice No</th>
        <th>Date</th>
        <th>Purchase Amount</th>
        <th>Sale Amount</th>
        <th>Profit / Loss</th>
      </tr>
    </thead>
    <tbody class="get_profit_loss"></tbody>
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
$cm->get_footer("../");
?>
<script>
// Print the report shown on screen (search form hidden, heading with the period added by the print CSS above).
function printProfitLoss() {
  var df = $('#serchForm [name=df]').val(), dt = $('#serchForm [name=dt]').val();
  $('#plPeriod').text(df && dt ? 'From ' + df + ' to ' + dt : 'Today: <?php echo $cm->today(); ?>');
  if (!$.trim($('.get_profit_loss').text())) { notify('Nothing to print yet', 'warning', 'Search a date range first.'); return; }
  window.print();
}
</script>
