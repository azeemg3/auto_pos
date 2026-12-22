<?php
require_once'../inc.func.php';
$db=$cm->db();
$db->set_charset('utf8');
// Last 30 days range based on sale_invoice.sale_date (string d-m-Y)
$today = date('d-m-Y');
$df = date('d-m-Y', strtotime('-30 days'));

// Build WHERE clause converting string dates, only SALES rows
$where = "STR_TO_DATE(sd.sale_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$df','%d-%m-%Y') AND STR_TO_DATE('$today','%d-%m-%Y')"
  ." AND sd.type='s' AND sd.si_id > 0 AND sd.qty > 0";

// Query top 10 sold items (excluding bonus qty if exist, only real qty)
$query = "SELECT 
  sd.product_id,
  SUM(sd.qty) AS qty_sold,
  COALESCE(p.product_name,'Unknown') AS product_name
FROM stock_details sd
LEFT JOIN products p ON p.product_id = sd.product_id
WHERE $where
GROUP BY sd.product_id, p.product_name
ORDER BY qty_sold DESC, sd.product_id ASC
LIMIT 10";

$result = $db->query($query);
if(!$result){
  echo '<li class="item"><div class="product-info"><span class="product-title">Database error<span class="label label-danger pull-right">Fail</span></span><span class="product-description">'.htmlspecialchars($db->error).'</span></div></li>';
  exit;
}

if($result->num_rows === 0){
  echo '<li class="item"><div class="product-info"><span class="product-title">No sales in last 30 days<span class="label label-default pull-right">0</span></span><span class="product-description">Try adjusting date range in detailed report.</span></div></li>';
  exit;
}

$count = 1; $total=0; $out='';
while($row = $result->fetch_assoc()){
  $total += (float)$row['qty_sold'];
  $badgeClass = $count===1 ? 'label-danger' : ($count<=3 ? 'label-warning' : 'label-success');
  $out .= '<li class="item">'
        .'<div class="product-img"><span class="badge '.$badgeClass.'" style="background:#3c8dbc;">'.$count.'</span></div>'
        .'<div class="product-info">'
        .'<span class="product-title">'.htmlspecialchars($row['product_name'])
        .'<span class="label '.$badgeClass.' pull-right">'.$cm->qty_fmt($row['qty_sold']).'</span></span>'
        .'<span class="product-description">Total units sold</span>'
        .'</div>'
        .'</li>';
  $count++;
}
echo $out;
?>