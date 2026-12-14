<?php
require_once'../../inc.func.php';
$db=$cm->db();
$db->set_charset("utf8");
$data="";
$sWhere="";$whereArray=array();

// Build WHERE clause with SQL injection protection
if(!empty($_POST))
{
	if(!empty($_POST['df']) && !empty($_POST['dt']))
	{
		$df = $db->real_escape_string($_POST['df']);
		$dt = $db->real_escape_string($_POST['dt']);
		$whereArray[]="STR_TO_DATE(si.sale_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$df', '%d-%m-%Y') AND STR_TO_DATE('$dt', '%d-%m-%Y')";
	}
	$sWhere = implode(" AND ", $whereArray);
}
else
{
	$today = $cm->today();
	$sWhere="STR_TO_DATE(si.sale_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$today', '%d-%m-%Y') AND STR_TO_DATE('$today', '%d-%m-%Y')";
}

// OPTIMIZED QUERY: Single query with JOIN instead of N+1 queries
$query = "SELECT 
	si.s_id,
	si.sale_date,
	si.net_total,
	si.bonus,
	COALESCE(SUM(sd.p_rate * sd.qty), 0) as total_purchase,
	COALESCE(SUM(sd.p_rate * sd.bonus_qty), 0) as total_bonus,
	COALESCE(MAX(ret.ret_value), 0) as ret_value,
	COALESCE(MAX(ret.ret_cost), 0) as ret_cost
FROM sale_invoice si
LEFT JOIN stock_details sd ON si.s_id = sd.si_id AND sd.type = 's'
{$cm->sale_returns_join()}
WHERE {$sWhere}
GROUP BY si.s_id, si.sale_date, si.net_total, si.bonus
ORDER BY si.s_id DESC";

try {
	$result = $db->query($query);
} catch (Throwable $e) {
	$result = false;
}
if(!$result) {
	error_log('get_profit_loss: ' . $db->error);
	exit('<tr><td colspan="5" class="text-danger">Could not load the report: ' . htmlspecialchars($db->error ?: (isset($e) ? $e->getMessage() : 'unknown error')) . '</td></tr>');
}

$net_sale = 0; $stp = 0; $sts = 0; $tpl = 0;
while($row = $result->fetch_assoc())
{
	// Items returned on this invoice: take their value off the sale and their cost off the purchase cost.
	$tp = $row['total_purchase'] - $row['ret_cost'];
	$tb = $row['total_bonus'];
	$net_sale = ($row['net_total']) - ($row['bonus']) - $row['ret_value'];
	
	$data.='
			<tr>
				<td>'.$cm->serial($row['s_id']).'</td>
				<td>'.$row['sale_date'].'</td>
				<td>'.$cm->show_bal_format($tp).'</td>
				<td>'.$cm->show_bal_format($net_sale).'</td>
				<td>'.$cm->show_bal_format($net_sale-$tp).'</td>
			</tr>
		';
	$stp += $tp;
	$sts += $net_sale;
	$tpl += $net_sale - $tp;
}

$data.='<tr>
		<td align="right" colspan="2"><strong>Total</strong></td>
		<td>'.$cm->show_bal_format($stp).'</td>
		<td>'.$cm->show_bal_format($sts).'</td>
		<td>'.$cm->show_bal_format($tpl).'</td>
	</tr>';

echo $data;
?>