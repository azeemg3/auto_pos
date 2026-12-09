<?php
require_once'../../inc.func.php';
header('Content-Type: application/json');
if(isset($_POST['trans_acc_id']) && !empty($_POST['trans_acc_id']))
{
	// NOTE: $cm->db() opens a NEW MySQL connection on every call. The old version of this
	// file called it once per transaction row (+28 times for the opening balance), which on
	// shared hosting exceeded the connection limit / time limit and returned HTTP 500.
	// Here we use one connection for the main queries and compute the opening balance once.
	$db=$cm->db();
	$trans_acc_id=(int)$_POST['trans_acc_id'];
	$dt_frm=isset($_POST['dt_frm']) ? $db->real_escape_string(trim($_POST['dt_frm'])) : '';
	$dt_to=isset($_POST['dt_to']) ? $db->real_escape_string(trim($_POST['dt_to'])) : '';

	$array=array('ob'=>array(),'allData'=>"");
	$balance=0;
	$acc_name='';

	$ob_result=$db->query("SELECT * FROM trans_acc WHERE trans_acc_id=".$trans_acc_id." LIMIT 1");
	if($ob_row=$ob_result->fetch_assoc())
	{
		$acc_name=$ob_row['trans_acc_name'];
		$ob=(float)$cm->ob($dt_frm,$dt_to,$trans_acc_id); // compute once (was 4x)
		$balance+=$ob;
		$array['ob'][]=array(
			'trans_acc_name'=>$acc_name,
			"description"=>'Opening Balance As At '.$dt_frm,
			"debit"=>($ob>0)?$cm->show_bal_format($ob):"0.00",
			"credit"=>($ob<0)?number_format(abs($ob),2):"0.00",
			"balance"=>$cm->show_bal($balance));
	}

	$sWhere="status='approved' AND trans_acc_id=".$trans_acc_id;
	if($dt_frm!=='' && $dt_to!=='')
	{
		$sWhere="STR_TO_DATE(trans_date, '%d-%m-%Y') BETWEEN STR_TO_DATE('$dt_frm', '%d-%m-%Y') AND STR_TO_DATE('$dt_to', '%d-%m-%Y') AND ".$sWhere;
	}

	$bal=0; $tdr=0; $tcr=0;
	$newArray=array();
	$result=$db->query("SELECT * FROM trans WHERE ".$sWhere);
	while($row=$result->fetch_assoc())
	{
		$amount=(float)str_replace(',','',$row['amount']);
		if($row['dr_cr']=='dr'){$bal+=$amount; $tdr+=$amount;}
		elseif($row['dr_cr']=='cr'){$bal-=$amount; $tcr+=$amount;}
		$newArray[]=array(
			"trans_date"=>$row['trans_date'],
			"trans_acc_name"=>$acc_name, // every row belongs to this same account
			"narration"=>$row['narration'],
			"debit"=>($row['dr_cr']=='dr')?$cm->show_bal_format($amount):"0.00",
			"credit"=>($row['dr_cr']=='cr')?$cm->show_bal_format($amount):"0.00",
			"balance"=>$cm->show_bal($bal+$balance),
			"voucher"=>$cm->serial($row['trans_code']));
	}
	if(!empty($newArray)){$array['allData']=$newArray;}
	$array['total_balance']=array("t_dr"=>$cm->show_bal_format($tdr),"t_cr"=>$cm->show_bal_format($tcr),
	"tbal"=>$cm->show_bal($balance+$tdr-$tcr));
	echo json_encode($array);
}
?>
