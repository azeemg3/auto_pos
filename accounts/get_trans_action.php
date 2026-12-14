<?php
require_once'../inc.func.php';
session_start();
$msg="";
// ---- Edit an existing voucher (modal sends its trans_code) ----
if(!empty($_POST['trans_code']))
{
	$code = (int) $_POST['trans_code'];
	$from = isset($_POST['trans_from']) ? (int) $_POST['trans_from'] : 0;
	$to   = isset($_POST['trans_to']) ? (int) $_POST['trans_to'] : 0;
	$amt  = isset($_POST['amount']) ? (float) str_replace(',', '', $_POST['amount']) : 0;
	$date = isset($_POST['trans_date']) ? trim($_POST['trans_date']) : '';
	$narr = isset($_POST['short_address']) ? trim($_POST['short_address']) : '';
	if (empty($_SESSION['sessionId'])) { echo 'Your session has expired. Please log in again.'; exit; }
	if ($code <= 0 || $from <= 0 || $to <= 0 || $amt <= 0 || $date === '') { echo 2; exit; }
	if ($from === $to) { echo 'From and To accounts must be different.'; exit; }
	$db = $cm->db();
	// must be a two-sided voucher (one CR + one DR row), and not a sale / purchase / return voucher
	$q = $db->prepare("SELECT SUM(dr_cr='cr') c, SUM(dr_cr='dr') d, MAX(vt) vt FROM trans WHERE trans_code=? AND status='approved'");
	$q->bind_param('i', $code); $q->execute();
	$cur = $q->get_result()->fetch_assoc();
	if ((int) $cur['c'] !== 1 || (int) $cur['d'] !== 1 || in_array($cur['vt'], array('SV', 'P_V', 'SR'), true)) { echo 'This voucher cannot be edited here.'; exit; }
	// keep the stored voucher type unless a valid one was sent
	$vt = (isset($_POST['vt']) && in_array($_POST['vt'], array('RV', 'PV', 'CD', 'JV'), true)) ? $_POST['vt'] : $cur['vt'];
	$fromName = (string) $cm->u_value("trans_acc", "trans_acc_name", "trans_acc_id=" . $from);
	$toName   = (string) $cm->u_value("trans_acc", "trans_acc_name", "trans_acc_id=" . $to);
	$uid = (int) $_SESSION['sessionId'];
	$up = $db->prepare("UPDATE trans SET trans_date=?, trans_acc_id=?, amount=?, vt=?, narration=?, userId=? WHERE trans_code=? AND status='approved' AND dr_cr=?");
	$db->begin_transaction();
	$side = 'cr'; $acc = $from; $text = $narr . '-To:' . $toName;
	$up->bind_param('sidssiis', $date, $acc, $amt, $vt, $text, $uid, $code, $side);
	$ok = $up->execute();
	$side = 'dr'; $acc = $to; $text = $narr . '-FROM:' . $fromName;
	$ok = $ok && $up->execute();
	if ($ok) { $db->commit(); echo 1; } else { $db->rollback(); echo 'Could not update the voucher. Please try again.'; }
	exit;
}
if(isset($_POST) && !empty($_POST['trans_from']) && !empty($_POST['trans_to']) && !empty($_POST['amount']))
{
	//affect credit sites of the transaction account
	$data=array();
	$thisData=array();
	$data['trans_date']=$_POST['trans_date'];
	$data['trans_acc_id']=$_POST['trans_from'];
	$data['amount']=$_POST['amount'];
	$data['userId']=$_SESSION['sessionId'];
	$data['branch_id']=$_SESSION['branch_id'];
	$data['status']='approved';
	$data['dr_cr']='cr';
	$data['vt']=$_POST['vt'];
	$data['trans_code']=$cm->trans_code();
	$data['narration']=$_POST['short_address'].'-To:'.$cm->u_value("trans_acc","trans_acc_name","trans_acc_id=".$_POST['trans_to']."").'';
	$cm->insert_array("trans", $data, "create_date", "NOW()");
	// affect debit site of the transaction account
	$thisData['trans_date']=$_POST['trans_date'];
	$thisData['trans_acc_id']=$_POST['trans_to'];
	$thisData['amount']=$_POST['amount'];
	$thisData['userId']=$_SESSION['sessionId'];
	$thisData['branch_id']=$_SESSION['branch_id'];
	$thisData['status']='approved';
	$thisData['dr_cr']='dr';
	$thisData['vt']=$_POST['vt'];
	$thisData['trans_code']=$cm->u_value("trans","trans_code","1 ORDER BY trans_id DESC LIMIT 1");
	$thisData['narration']=$_POST['short_address'].'-FROM:'.$cm->u_value("trans_acc","trans_acc_name","trans_acc_id=".$_POST['trans_from']."").'';
	$cm->insert_array("trans", $thisData, "create_date", "NOW()");
	echo $msg=1;
}
else
{
	echo $msg=2;
}
?>