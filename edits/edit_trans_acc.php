<?php
require_once '../inc.func.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
$id = (int) ($_GET['trans_acc_id'] ?? 0);
if (empty($_SESSION['sessionId']) || $id <= 0) { echo 'null'; exit; }
$db = $cm->db(); // keep the connection alive while the statement runs
$st = $db->prepare('SELECT * FROM trans_acc WHERE trans_acc_id = ?');
$st->bind_param('i', $id);
$st->execute();
echo json_encode($st->get_result()->fetch_assoc());
