<?php
require_once'inc.func.php';
session_start();
$obRow=""; $row=NULL;
if(isset($_GET['invId']) && !empty($_GET['invId']))
{
    $invId=$_GET['invId'];
    $result=$cm->selectData("sale_invoice","s_id=".$invId."");
    $row=$result->fetch_assoc();
    $receive=0;
}
?>
<link href="bootstrap/css/printXo.css" type="text/css" rel="stylesheet">
<script type="text/javascript">
    function print_data() {
        window.print();
        setTimeout(function() {window.close();},0);
    };
</script>
<style media="print">
@page {
 size: 3in;
 margin:0 auto;
}
table {
    font-size: 8px;
    width: 100% !important;
}
table {
    caption-side: bottom;
}
</style>
<meta charset="utf-8">
<title>Sale Invoice</title>
<body onLoad="print_data()" style="margin-top:0px;">
<br>
<br>
<table border="0" align="center" style="border-collapse:collapse;" cellpadding="2">
  <caption><br>
  <?php echo htmlspecialchars($cm->biz('thanks_ur')); ?><br>Thanks for your visit.
  </caption>
  <thead>
    <tr>
        <td align="center" colspan="5" style="border: 0px;">
            <?php $biz = $cm->biz(); ?>
            <img src="<?php echo $biz['logo_sm']; ?>" width="48" alt="" style="display:block;margin:0 auto 2px;">
       <div style="font-size:10px;font-weight:bold;"><?php echo htmlspecialchars($biz['name']); ?><br> <span style="font-size: 8px;font-weight:normal;"><?php echo htmlspecialchars($biz['tagline']); ?></span> </div>
        <p align="center" style="font-size:6px;"><?php echo htmlspecialchars($biz['address']); ?><br>Ph: <?php echo htmlspecialchars($biz['phone']); ?>
 </p>
        <br>
        <span style="float:left;">Client Name: <?php echo $cm->u_value("trans_acc", "trans_acc_name", "trans_acc_id=".$row['client_id'].""); ?></span>
        <span style="float:right;">#Invoice:<?php echo $cm->serial($invId) ?> </span>
        <br> 
        <span style="float:left;">Cashier: <?php echo $cm->u_value("user","name", "id=".$row['userId'].""); ?></span> 
        <span style="float:right;">Time:<?php echo $cm->current_dt(); ?> </span>
        </td>
    </tr>
    <tr style="background:#cdcccc; box-shadow:0px 0 1px #777 inset;">
      <th>Sr#</th>
      <th>Items</th>
      <th>Rate</th>
      <th>Quantity</th>
      <th>Total</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $count=1;
    $query=$cm->selectData("stock_details", "si_id=".$invId."");
    while($sRow=$query->fetch_assoc())
    {
     ?>
    <tr>
      <td width="5%" align="center" style="border:1px solid #E7E4E4;"><?php echo $count++; ?></td>
      <td style="width: 50%; border: 1px solid #E7E4E4"><?php echo $cm->u_value("products","product_name", "product_id=".$sRow['product_id']."")  ?></td>
      <td width="10%" align="center" style="border:1px solid lightgray;"><?php echo $sRow['rate'] ?></td>
      <td width="5%" align="center" style="border:1px solid #E7E4E4;"><?php echo $cm->qty_fmt($sRow['qty']);?></td>
      <td width="10%" align="right" style="border:1px solid #E7E4E4;"><?php echo $cm->show_bal_format($sRow['qty']*$sRow['rate']) ?></td>
    </tr>
    <?php } ?>
    <tr>
            <td colspan="3" align="left">Total Item: <?php echo $count-1; ?></td>
            <td width="30%"><strong>Sub Total</strong></td>
            <td align="right"><strong><?php echo $cm->show_bal_format($row['sub_total']) ?></strong></td>
    </tr>
    <tr>
            <td colspan="3"></td>
            <td align="left"><strong>Discount</strong></td>
            <td align="right"><strong><?php echo $cm->show_bal_format($row['discount']) ?></strong></td>
        </tr>
    <tr>
            <td colspan="3"></td>
            <td align="left"><strong>GST</strong></td>
            <td align="right"><?php echo $cm->show_bal_format($row['gst']) ?></td>
        </tr>
    <tr>
    <tr>
        <td colspan="3"></td>
        <td align="left"><strong>Net Total</strong></td>
        <td align="right"><strong><?php echo $cm->show_bal_format($row['net_total']) ?></strong></td>
    </tr>
     <tr>
            <td colspan="3"></td>
            <td align="left"><strong>Received</strong></td>
            <td align="right"><?php echo $cm->show_bal_format($row['receive']+$receive) ?></td>
        </tr>
        <tr>
            <td colspan="3"></td>
            <td align="left"><strong>Balance</strong></td>
            <td align="right"><?php echo $cm->show_bal_format($row['net_total']-$row['receive']-$receive) ?></td>
        </tr>
  </tbody>
</table>