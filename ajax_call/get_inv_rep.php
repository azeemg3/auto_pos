<?php
require_once'../inc.func.php';
$db=$cm->db();
$db->set_charset("utf8");
$sWhere="";$whereArray=array();
$df=""; $dt="";

// Build WHERE clause with SQL injection protection
if(!empty($_POST))
{
	if(!empty($_POST['df']) && !empty($_POST['dt']))
	{
		$df = $db->real_escape_string($_POST['df']);
		$dt = $db->real_escape_string($_POST['dt']);
		$whereArray[]="STR_TO_DATE(si.sale_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$df', '%d-%m-%Y') AND STR_TO_DATE('$dt', '%d-%m-%Y')";
	}
	if(!empty($_POST['inv_no'])) {
		$inv_no = (int)$_POST['inv_no'];
		$whereArray[]="si.s_id=".$inv_no;
	}
	if(!empty($_POST['client_id'])) {
		$client_id = (int)$_POST['client_id'];
		$whereArray[]="si.client_id=".$client_id;
	}
}
else
{
	$today = $cm->today();
	$whereArray[]="STR_TO_DATE(si.sale_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$today', '%d-%m-%Y') AND STR_TO_DATE('$today', '%d-%m-%Y')";
}

$sWhere = implode(" AND ", $whereArray);

// OPTIMIZED QUERY: Single query with JOIN instead of N+1 queries
$query = "SELECT 
	si.s_id,
	si.sale_date,
	si.sub_total,
	si.discount,
	si.net_total,
	COALESCE(ta.trans_acc_name, 'N/A') as client_name
FROM sale_invoice si
LEFT JOIN trans_acc ta ON si.client_id = ta.trans_acc_id
WHERE {$sWhere}
ORDER BY si.s_id DESC";

$result = $db->query($query);

if(!$result) {
	die("Query Error: " . $db->error);
}

$data=""; $st=0;
while($row=$result->fetch_assoc())
{
	$data.='
			<tr>
				<td>'.$cm->serial($row['s_id']).'</td>
				<td>'.$row['sale_date'].'</td>
				<td>'.$row['client_name'].'</td>
				<td>'.$cm->show_bal_format($row['sub_total']-$row['discount']).'</td>
			</tr>
		';
	$st+=$row['net_total'];
}
$data.='<tr>
			<td colspan="3" align="right"><strong>Total Amount</strong></td>
			<td colspan="2"><strong>'.$cm->show_bal_format($st).'</strong></td>
		</tr>';
echo $data;
?>