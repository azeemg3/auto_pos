<?php
/**
 * Share a sale invoice on WhatsApp.
 * GET invId=<id> [&phone=03xx...]  -> redirects to WhatsApp with the invoice summary and a view link.
 * Without a phone (and none found in the customer's name/address) WhatsApp asks which chat to send it to.
 */
require_once 'inc.func.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['sessionId'])) { header('Location: login'); exit; }

$invId = isset($_GET['invId']) ? (int) $_GET['invId'] : 0;
$row = null;
if ($invId > 0) {
    $res = $cm->selectData('sale_invoice', 's_id=' . $invId);
    $row = $res ? $res->fetch_assoc() : null;
}
if (!$row) { http_response_code(404); exit('Invoice not found.'); }

$biz = $cm->biz();
$pay = $biz['payment'];
$rs  = function ($v) use ($cm) { return 'Rs ' . $cm->show_bal_format($v); };

$cid        = (int) $row['client_id'];
$clientName = (string) $cm->u_value('trans_acc', 'trans_acc_name', 'trans_acc_id=' . $cid);
$clientAddr = (string) $cm->u_value('trans_acc', 'trans_acc_address', 'trans_acc_id=' . $cid);
$clientPhone = (string) $cm->u_value('trans_acc', 'trans_acc_phone', 'trans_acc_id=' . $cid);
$invDate    = $row['date_time'] ? date('Y-m-d', strtotime($row['date_time'])) : $row['sale_date'];

// ---- items (show the first 15, then a count) ----
$items = [];
$q = $cm->selectData('stock_details', 'si_id=' . $invId);
while ($q && $s = $q->fetch_assoc()) {
    $items[] = $s + ['name' => (string) $cm->u_value('products', 'product_name', 'product_id=' . (int) $s['product_id'])];
}
$MAX = 15;
$lines = [];
foreach (array_slice($items, 0, $MAX) as $i => $it) {
    $lines[] = ($i + 1) . '. ' . $it['name'] . ' - ' . ($it['qty'] + 0) . ' x ' . $rs($it['rate']) . ' = ' . $rs($it['qty'] * $it['rate']);
}
if (count($items) > $MAX) $lines[] = '+ ' . (count($items) - $MAX) . ' more item(s)';

$net = (float) $row['net_total'];
$rec = (float) $row['receive'];
$bal = $net - $rec;

// ---- message (WhatsApp: *bold*) ----
$m   = [];
$m[] = '*' . $biz['name'] . '*';
$m[] = 'Invoice #' . $cm->serial($invId) . ' | ' . $invDate;
$m[] = 'Customer: ' . $clientName;
$m[] = '';
$m   = array_merge($m, $lines);
$m[] = '';
if ((float) $row['discount'] > 0) $m[] = 'Discount: ' . $rs($row['discount']);
if ((float) $row['gst'] > 0)      $m[] = 'GST: ' . $rs($row['gst']);
$m[] = '*Total: ' . $rs($net) . '*';
if ($rec > 0)      $m[] = 'Received: ' . $rs($rec);
if ($bal > 0.004)  $m[] = '*Udhaar (Balance): ' . $rs($bal) . '*';
$m[] = '';
$m[] = 'View / download invoice:';
$m[] = $cm->invoice_share_url($invId);
$m[] = '';
$m[] = '*Payment details*';
$m[] = $pay['bank'] . ' - ' . $pay['title'];
$m[] = 'A/C: ' . $pay['account'];
$m[] = 'IBAN: ' . $pay['iban'];
$m[] = '';
$m[] = $biz['thanks_ur'];
$m[] = $biz['name'] . ' | ' . $biz['phone'];
$text = implode("\n", $m);

// ---- who to send to ----
$phone = isset($_GET['phone']) ? $cm->wa_phone($_GET['phone']) : '';
if ($phone === '') $phone = $cm->wa_phone($clientPhone);
if ($phone === '') $phone = $cm->wa_phone($clientAddr);
if ($phone === '') $phone = $cm->wa_phone($clientName);

$url = 'https://wa.me/' . $phone . '?text=' . rawurlencode($text);
header('Location: ' . $url);
exit;
