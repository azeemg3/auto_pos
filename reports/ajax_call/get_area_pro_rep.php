<?php
require_once'../../inc.func.php';
$db=$cm->db();
$db->set_charset("utf8");
$sWhere=""; $whereArr=array(); $id="";

if(isset($_POST['area_name']))
{
	$area_name = $db->real_escape_string($_POST['area_name']);
	$dates = "";
	
	if(!empty($_POST['df']) && !empty($_POST['dt']))
	{
		$df = $db->real_escape_string($_POST['df']);
		$dt = $db->real_escape_string($_POST['dt']);
		$dates = "AND STR_TO_DATE(si.sale_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$df', '%d-%m-%Y') AND STR_TO_DATE('$dt', '%d-%m-%Y')";
	}
	
	// OPTIMIZED QUERY: Single query with JOINs instead of N+1 queries
	$query = "SELECT 
		sd.product_id,
		SUM(sd.qty) as total,
		si.client_id,
		COALESCE(p.product_name, 'Unknown') as product_name,
		COALESCE(ta.area_name, 'N/A') as area_name
	FROM sale_invoice si
	LEFT JOIN stock_details sd ON sd.si_id = si.s_id
	LEFT JOIN products p ON sd.product_id = p.product_id
	LEFT JOIN trans_acc ta ON si.client_id = ta.trans_acc_id
	WHERE si.client_id IN (
		SELECT trans_acc_id FROM trans_acc WHERE area_name = '$area_name'
	) $dates
	GROUP BY sd.product_id, si.client_id, p.product_name, ta.area_name
	ORDER BY total DESC";
	
	$result = $db->query($query);
	
	if(!$result) {
		die("Query Error: " . $db->error);
	}
	
	$data = "";
	$st = 0;
	$count = 1;
	
	while($row = $result->fetch_assoc())
	{
		$id = $row['product_id'];
		$data.='
			<tr>
				<td>'.$count++.'</td>
				<td>'.$row['product_name'].'</td>
				<td>'.$row['area_name'].'</td>
				<td>'.number_format($row['total']).'</td>
			</tr>
		';
	}
	
	$data .= $cm->nothing_found($id, 4);
	echo $data;
}
?>