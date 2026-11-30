<?php
require_once'../inc.func.php';
$db=$cm->db();
$db->set_charset("utf8");
$sWhere="";$whereArray=array();

// Build WHERE clause with SQL injection protection
if(isset($_POST) && !empty($_POST))
{
	if(!empty($_POST['df']) && !empty($_POST['dt']))
	{
		$df = $db->real_escape_string($_POST['df']);
		$dt = $db->real_escape_string($_POST['dt']);
		$whereArray[]="STR_TO_DATE(pi.purchase_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$df', '%d-%m-%Y') AND STR_TO_DATE('$dt', '%d-%m-%Y')";
	}
	if(!empty($_POST['vendor_id'])) {
		$vendor_id = (int)$_POST['vendor_id'];
		$whereArray[]="pi.vendor_id=".$vendor_id;
	}
	else {
		$today = $cm->today();
		$whereArray[]="STR_TO_DATE(pi.purchase_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$today', '%d-%m-%Y') AND STR_TO_DATE('$today', '%d-%m-%Y')";
	}
}
else
{
	$today = $cm->today();
	$whereArray[]="STR_TO_DATE(pi.purchase_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$today', '%d-%m-%Y') AND STR_TO_DATE('$today', '%d-%m-%Y')";
}

$sWhere = implode(" AND ", $whereArray);

// OPTIMIZED QUERY: Single query with JOIN instead of N+1 queries
$query = "SELECT 
	pi.purchase_date,
	pi.net_total,
	COALESCE(ta.trans_acc_name, 'N/A') as vendor_name
FROM purchase_invoice pi
LEFT JOIN trans_acc ta ON pi.vendor_id = ta.trans_acc_id
WHERE {$sWhere}
ORDER BY pi.p_id DESC";

$result = $db->query($query);

if(!$result) {
	die("Query Error: " . $db->error);
}

$data=""; $st=0;
while($row=$result->fetch_assoc())
{
	$data.='
			<tr>
				<td>'.$row['purchase_date'].'</td>
				<td>'.$row['vendor_name'].'</td>
				<td>'.$cm->show_bal_format($row['net_total']).'</td>
			</tr>
		';
	$st+=$row['net_total'];
}
$data.='<tr>
			<td colspan="2" align="right"><strong>Total Amount</strong></td>
			<td colspan="2"><strong>'.$cm->show_bal_format($st).'</strong></td>
		</tr>';
echo $data;
?>