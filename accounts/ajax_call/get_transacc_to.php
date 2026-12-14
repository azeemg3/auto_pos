<?php
require_once('../../inc.func.php');
session_start();
if(isset($_GET['trans_id']) && !empty($_GET['trans_id']))
{
	$trans_id=$_GET['trans_id'];
	// optional comma-separated account types (e.g. "Cash,Bank"); trans_acc() ignores unknown types
	$types = !empty($_GET['types']) ? explode(',', $_GET['types']) : array();
	echo $cm->trans_acc($trans_id, $types);
}
?>