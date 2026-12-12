<?php 
require_once'../inc.func.php';
session_start();
$db=$cm->db();
$db->set_charset("utf8");
$data[]=""; $id=""; $query="";
if(isset($_POST) && !empty($_POST['product_id']) && !empty($_POST['rate']))
{
	$data=$_POST;
	$id=$_POST['stock_id'];
	if($id==0 || $id=="")
	{
		$data['userId']=$_SESSION['sessionId'];
		$query=$cm->insert_array("opening_stock", $data, 'date_time', 'NOW()');
	}
	else
	{
		$query=$cm->update_array("opening_stock",$data, "stock_id=".$id."");
	}
}
// The list is loaded by os_list.php (DataTables); the page reloads it after a save.
echo $query,"~";
?>