<?php
require_once'../../inc.func.php';
$db=$cm->db();
$db->set_charset("utf8");
$whereArray = array();

// Build WHERE clause with SQL injection protection
if(!empty($_POST))
{
	if(!empty($_POST['df']) && !empty($_POST['dt']))
	{
		$df = $db->real_escape_string($_POST['df']);
		$dt = $db->real_escape_string($_POST['dt']);
		$whereArray[]="STR_TO_DATE(sd.sale_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$df', '%d-%m-%Y') AND STR_TO_DATE('$dt', '%d-%m-%Y')";
	}
}
else
{
	$today = $cm->today();
	$whereArray[]="STR_TO_DATE(sd.sale_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$today', '%d-%m-%Y') AND STR_TO_DATE('$today', '%d-%m-%Y')";
}

$count = 1;
$sWhere = implode(" AND ", $whereArray);

// OPTIMIZED QUERY: Single query with JOIN instead of N+1 queries
$query = "SELECT 
	SUM(sd.qty) AS total_qty,
	sd.product_id,
	COALESCE(p.product_name, 'Unknown Product') as product_name
FROM stock_details sd
LEFT JOIN products p ON sd.product_id = p.product_id
WHERE {$sWhere}
GROUP BY sd.product_id, p.product_name
ORDER BY total_qty DESC
LIMIT 50";

$result = $db->query($query);

if(!$result) {
	die("Query Error: " . $db->error);
}

$data = "";
while($row = $result->fetch_assoc())
{
	$data.='
			<tr>
				<td>'.$count++.'</td>
				<td>'.$row['product_name'].'</td>
				<td>'.number_format($row['total_qty']).'</td>
			</tr>
		';
}

if(empty($data)) {
	$data = '<tr><td colspan="3" align="center">No data found</td></tr>';
}

echo $data;
?>