<?php
require_once'../../inc.func.php';
$db=$cm->db();
$db->set_charset("utf8");

if(!empty($_POST['df']) && !empty($_POST['dt']))
{
	$df = $db->real_escape_string($_POST['df']);
	$dt = $db->real_escape_string($_POST['dt']);
	
	// Calculate gross profit and total expenses (now optimized in inc.func.php)
	$gp = $cm->gp($df, $dt);
	$texp = $cm->texp($df, $dt);
	$netincome = $gp - $texp;
	
	echo number_format($gp, 2), "~", number_format($texp, 2), "~", number_format($netincome, 2);
}
?>