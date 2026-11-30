<?php
require_once'../inc.func.php';
$fd=""; $count=1;
$db=$cm->db();
$sWhere=""; $rid="";

// Build WHERE clause for product search
if(!empty($_POST['ser_product']))
{
	$search_term = $db->real_escape_string($_POST['ser_product']);
	$sWhere="AND p.product_name LIKE '%".$search_term."%'";
}
else
{
	$sWhere="";
}

// Pagination setup
if(isset($_GET['page'])){
	$page=$_GET['page'];
}else{
	$page=1;
}
if(isset($_POST['per_page']) && !empty($_POST['per_page'])){
	$per_page=$_POST['per_page'];
}else{
	$per_page=20;
}
$cur_page=$page;
$page -=1;
$start=$page*$per_page;

// OPTIMIZED QUERY: Single query with proper JOINs instead of N+1 queries
$query = "SELECT 
    p.product_id,
    p.product_name,
    COALESCE(os.qty, 0) as opening_qty,
    COALESCE(SUM(CASE WHEN sd.pi_id > 0 THEN sd.qty ELSE 0 END), 0) AS purchase_qty,
    COALESCE(SUM(CASE WHEN sd.si_id > 0 THEN sd.qty ELSE 0 END), 0) AS sale_qty,
    COALESCE(AVG(CASE WHEN sd.pi_id > 0 THEN sd.rate ELSE NULL END), 0) AS avg_purchase_rate
FROM products p
INNER JOIN opening_stock os ON p.product_id = os.product_id
LEFT JOIN stock_details sd ON p.product_id = sd.product_id
WHERE 1=1 {$sWhere}
GROUP BY p.product_id, p.product_name, os.qty
ORDER BY p.product_id DESC
LIMIT $start, $per_page";

$result = $db->query($query);

// Count total records for pagination
$count_query = "SELECT COUNT(DISTINCT p.product_id) as total
FROM products p
INNER JOIN opening_stock os ON p.product_id = os.product_id
WHERE 1=1 {$sWhere}";
$count_result = $db->query($count_query);
$count_row = $count_result->fetch_assoc();
$total_rec = $count_row['total'];

// Generate output rows
while($row = $result->fetch_assoc())
{
	$rid = $row['product_id'];
	
	// Calculate remaining quantity: opening + purchases - sales
	$rq = $row['opening_qty'] + $row['purchase_qty'] - $row['sale_qty'];
	$avg_price = $row['avg_purchase_rate'];
	$stock_value = $rq * $avg_price;
	
	$fd.='<tr>
			<td>'.$count.'</td>
			<td>'.$row['product_name'].'</td>
			<td>N/A</td>
			<td>'.$rq.'</td>
			<td>'.number_format($stock_value, 2).'</td>
		  </tr>
		';
	$count++;
}

$fd.=$cm->nothing_found($rid, 5);
$fd.='<tr><td colspan="5">'.$cm->pagination($total_rec,$cur_page,$per_page,"get_stockList").'</td></tr>';
echo $fd;
?>