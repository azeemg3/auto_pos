<?php
require_once 'inc.func.php';
session_start();

$invId = isset($_GET['invId']) ? (int) $_GET['invId'] : 0;
// Staff must be logged in; customers can open it only with the share link token (?t=...).
$loggedIn = !empty($_SESSION['sessionId']);
if (!$loggedIn && !$cm->invoice_token_ok($invId, isset($_GET['t']) ? $_GET['t'] : '')) {
    http_response_code(403); exit('This invoice link is not valid. Please ask the shop to send it again.');
}
$row = null;
if ($invId > 0) {
    $result = $cm->selectData("sale_invoice", "s_id=" . $invId);
    $row = $result ? $result->fetch_assoc() : null;
}
if (!$row) { http_response_code(404); exit('Invoice not found.'); }

header('Cache-Control: no-store, no-cache, must-revalidate'); // always show the latest invoice layout
$biz = $cm->biz();
$pay = $biz['payment'];
$h   = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$rs  = function ($v) use ($cm) { return 'Rs ' . $cm->show_bal_format($v); };

$clientName = $cm->u_value("trans_acc", "trans_acc_name", "trans_acc_id=" . (int) $row['client_id']);
$clientAddr = $cm->u_value("trans_acc", "trans_acc_address", "trans_acc_id=" . (int) $row['client_id']);
$clientPhone = $cm->u_value("trans_acc", "trans_acc_phone", "trans_acc_id=" . (int) $row['client_id']);
$cashier    = $cm->u_value("user", "name", "id=" . (int) $row['userId']);
$invDate    = $row['date_time'] ? date('Y-m-d', strtotime($row['date_time'])) : $row['sale_date'];

$lines = [];
$q = $cm->selectData("stock_details", "si_id=" . $invId);
while ($q && $s = $q->fetch_assoc()) {
    $s['name'] = $cm->u_value("products", "product_name", "product_id=" . (int) $s['product_id']);
    $lines[] = $s;
}

$net      = (float) $row['net_total'];
$received = (float) $row['receive'];
$balance  = $net - $received;

// Previous balance: the client's ledger balance just before this invoice was posted
// (opening balance + approved entries entered before this invoice's own ledger entry).
$clientId = (int) $row['client_id'];
$invCode  = (int) $row['trans_code'];
$db = $cm->db();
$st = $db->prepare("SELECT MIN(trans_id) FROM trans WHERE trans_code = ? AND trans_acc_id = ?");
$st->bind_param('ii', $invCode, $clientId); $st->execute(); $st->bind_result($anchorId); $st->fetch(); $st->close();
$st = $db->prepare("SELECT dr_cr, amount FROM trans_acc WHERE trans_acc_id = ?");
$st->bind_param('i', $clientId); $st->execute(); $st->bind_result($obSide, $obAmt);
$prevBalance = $st->fetch() ? ($obSide === 'cr' ? -1 : 1) * (float) $obAmt : 0.0;
$st->close();
if ($anchorId) {
    $st = $db->prepare("SELECT COALESCE(SUM(CASE WHEN dr_cr = 'dr' THEN amount ELSE -amount END), 0) FROM trans
                        WHERE trans_acc_id = ? AND status = 'approved' AND trans_id < ? AND trans_code <> ?");
    $st->bind_param('iii', $clientId, $anchorId, $invCode); $st->execute(); $st->bind_result($prevMoves); $st->fetch(); $st->close();
    $prevBalance += (float) $prevMoves;
}
$totalBalance = $prevBalance + $balance;
// amounts the customer owes show as "Rs 1,000.00"; money we owe them (advance) as "Rs 1,000.00 (Advance)"
$rsBal = function ($v) use ($rs) { return $rs($v) . ($v < -0.004 ? ' (Advance)' : ''); };
$autoPrint = $loggedIn && !isset($_GET['noprint']) && !isset($_GET['share']);
// WhatsApp number box: the customer's saved phone first, else a number written in their description/name.
$waPhone = $cm->wa_phone($clientPhone) ?: $cm->wa_phone($clientAddr) ?: $cm->wa_phone($clientName);
$waShow = $waPhone ? '0' . substr($waPhone, 2) : '';
$shareInfo = [
    'id'       => $invId,
    'file'     => 'Invoice-' . $cm->serial($invId) . '.pdf',
    'customer' => htmlspecialchars((string) $clientName, ENT_QUOTES, 'UTF-8'),
    'text'     => $biz['name'] . ' - Invoice #' . $cm->serial($invId) . "\nTotal: Rs " . $cm->show_bal_format($net)
                . ($balance > 0.004 ? "\nUdhaar: Rs " . $cm->show_bal_format($balance) : '')
                . ($prevBalance > 0.004 ? "\nPrevious Balance: Rs " . $cm->show_bal_format($prevBalance)
                   . "\nTotal Balance: Rs " . $cm->show_bal_format($totalBalance) . ($totalBalance < -0.004 ? ' (Advance)' : '') : '')
                . "\n" . $biz['thanks_ur'],
];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Invoice #<?= $h($cm->serial($invId)) ?> · <?= $h($biz['name']) ?></title>
<link rel="icon" href="<?= $h($biz['favicon']) ?>">
<style>
  @page { size: A4; margin: 14mm 14mm 1mm; }
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; }
  body { font-family: Roboto, "Segoe UI", Arial, "Noto Nastaliq Urdu", "Jameel Noori Nastaleeq", sans-serif; color: #111; font-size: 13px; background: #e5e7eb;
         -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .sheet { width: 210mm; min-height: 297mm; margin: 16px auto; background: #fff; padding: 14mm; box-shadow: 0 2px 12px rgba(0,0,0,.15); }
  .urdu { font-family: "Noto Nastaliq Urdu", "Jameel Noori Nastaleeq", "Urdu Typesetting", serif; direction: rtl; }

  .top { display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 12px; border-bottom: 3px solid #111; }
  .brand { display: flex; gap: 14px; align-items: center; }
  .brand img { width: 74px; height: 74px; object-fit: contain; }
  .brand .name { font-size: 24px; font-weight: 700; color: #14532d; }
  .brand .meta { color: #555; font-size: 13px; line-height: 1.5; margin-top: 2px; }
  .doc { text-align: right; }
  .doc h1 { margin: 0 0 6px; font-size: 30px; letter-spacing: .02em; }
  .doc .kv { font-size: 13px; color: #111; line-height: 1.6; }
  .doc .kv span { color: #888; font-size: 10.5px; text-transform: uppercase; letter-spacing: .06em; margin-right: 6px; }

  .billto { margin: 16px 0 18px; }
  .billto .lbl { color: #777; font-size: 10.5px; text-transform: uppercase; letter-spacing: .06em; }
  .billto .who { font-size: 16px; font-weight: 700; margin-top: 3px; }
  .billto .addr { color: #333; margin-top: 2px; }

  table.items { width: 100%; border-collapse: collapse; }
  table.items th { background: #f1f1f1; text-align: left; font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; padding: 10px 12px; border-bottom: 2px solid #ddd; }
  table.items td { padding: 10px 12px; border-bottom: 1px solid #e5e5e5; vertical-align: top; }
  table.items .n { width: 40px; color: #888; }
  table.items .r { text-align: right; white-space: nowrap; }
  table.items tr { page-break-inside: avoid; }

  .totals { display: flex; justify-content: flex-end; margin-top: 10px; }
  .totals table { width: 300px; border-collapse: collapse; }
  .totals td { padding: 7px 4px; }
  .totals td:last-child { text-align: right; white-space: nowrap; }
  .totals tr.grand td { border-top: 3px solid #111; font-size: 17px; font-weight: 700; padding-top: 10px; }
  .totals tr.bal td { font-weight: 600; color: #b91c1c; }
  .totals tr.prev td { border-top: 1px dashed #bbb; padding-top: 9px; }
  .totals tr.tbal td { border-top: 2px solid #111; border-bottom: 2px solid #111; font-size: 15px; font-weight: 700; background: #fef2f2; color: #991b1b; }

  .notes { margin-top: 16px; color: #333; }
  .notes b { display: block; color: #777; font-size: 10.5px; text-transform: uppercase; letter-spacing: .06em; font-weight: 400; margin-bottom: 3px; }

  .pay { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-top: 26px; background: #f5f5f2; border-left: 4px solid #6b7280; padding: 14px 16px; page-break-inside: avoid; }
  .pay .lbl { color: #777; font-size: 10.5px; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 4px; }
  .pay .line { line-height: 1.6; }
  .pay .line span { color: #666; display: inline-block; min-width: 92px; }
  .pay .qr { text-align: center; font-size: 10.5px; color: #555; }
  .pay .qr img { width: 104px; height: 104px; display: block; margin: 0 auto 3px; }

  .foot { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 34px; page-break-inside: avoid; }
  .foot .thanks { color: #555; font-size: 15px; }
  .foot .thanks small { display: block; font-family: inherit; direction: ltr; font-size: 11px; color: #888; }
  .foot .sign { width: 200px; border-top: 2px solid #111; text-align: center; padding-top: 6px; }
  .sheet { display: flex; flex-direction: column; }
  .by { margin-top: auto; padding-top: 28px; text-align: center; color: #888; font-size: 9.5px; white-space: nowrap; page-break-inside: avoid; }
  .by .rule { border-top: 1px dashed #ccc; margin-bottom: 4px; }
  .by b { color: #444; font-weight: 600; }
  .by a { color: inherit; text-decoration: none; }

  .bar { position: sticky; top: 0; z-index: 5; display: flex; gap: 8px; justify-content: center; padding: 10px; background: #111827; }
  .bar button, .bar a { font: 600 13px "Segoe UI", Arial, sans-serif; padding: 8px 14px; border-radius: 6px; border: 0; cursor: pointer; text-decoration: none; color: #fff; background: #374151; }
  .bar .primary { background: #15803d; }
  .bar form { display: flex; gap: 0; margin: 0; }
  .bar input { font: 13px "Segoe UI", Arial, sans-serif; width: 150px; padding: 7px 10px; border: 0; border-radius: 6px 0 0 6px; }
  .bar .wa { background: #25d366; color: #0b3d1f; border-radius: 0 6px 6px 0; }
  .bar .wa[disabled] { opacity: .6; cursor: wait; }
  .share-msg { flex-basis: 100%; text-align: center; color: #d1fae5; font: 13px "Segoe UI", Arial, sans-serif; }
  .share-msg:empty { display: none; }
  .share-msg a { color: #86efac; padding: 0; background: none; }
  .bar { flex-wrap: wrap; }
  .pdf-capture .sheet { margin: 0 !important; box-shadow: none !important; min-height: 0 !important; width: 210mm !important; padding: 14mm !important; }
  /* phone layout; switched off (body.pdf-capture) while the PDF is made so the PDF is always full A4 */
  @media screen and (max-width: 820px) {
    body:not(.pdf-capture) { font-size: 12px; }
    body:not(.pdf-capture) .sheet { width: auto; min-height: 0; margin: 0; padding: 16px 12px; box-shadow: none; }
    body:not(.pdf-capture) .top { flex-direction: column; gap: 10px; }
    body:not(.pdf-capture) .doc { text-align: left; } body:not(.pdf-capture) .doc h1 { font-size: 22px; }
    body:not(.pdf-capture) .brand img { width: 56px; height: 56px; } body:not(.pdf-capture) .brand .name { font-size: 18px; }
    body:not(.pdf-capture) table.items th, body:not(.pdf-capture) table.items td { padding: 7px 5px; }
    body:not(.pdf-capture) .totals table { width: 100%; }
    body:not(.pdf-capture) .pay { flex-direction: column; align-items: flex-start; }
    body:not(.pdf-capture) .foot { gap: 20px; } body:not(.pdf-capture) .foot .sign { width: 130px; }
    .bar { flex-wrap: wrap; }
  }

  @media print {
    body { background: #fff; }
    .bar { display: none; }
    .sheet { width: auto; min-height: 0; margin: 0; padding: 0 0 14mm; box-shadow: none; }
    /* developer credit pinned to the very bottom of the printed page */
    .by { position: fixed; left: 0; right: 0; bottom: 0; margin: 0; padding: 0; font-size: 9px; color: #555; }
    .by .rule { display: none; }
  }
</style>
</head>
<body>
<div class="bar">
<?php if ($loggedIn): ?>
  <button class="primary" onclick="window.print()">Print</button>
  <?php /* Thermal receipt (disabled): <a href="print_inv?invId=<?= $invId ?>">Thermal receipt</a> */ ?>
  <form onsubmit="return false" title="Customer's WhatsApp number">
    <input type="tel" id="waPhone" value="<?= $h($waShow) ?>" placeholder="Customer 03XX XXXXXXX">
    <button type="button" class="wa" id="waPdf">Send PDF on WhatsApp</button>
  </form>
  <button onclick="window.close()">Close</button>
<?php else: ?>
  <button class="primary" onclick="window.print()">Download / Print</button>
<?php endif; ?>
  <div class="share-msg" id="shareMsg"></div>
</div>

<div class="sheet">
  <div class="top">
    <div class="brand">
      <img src="<?= $h($biz['logo']) ?>" alt="">
      <div>
        <div class="name"><?= $h($biz['name']) ?></div>
        <div class="meta"><?= $h($biz['address']) ?><br>Ph: <?= $h($biz['phone']) ?></div>
      </div>
    </div>
    <div class="doc">
      <h1>INVOICE</h1>
      <div class="kv"><span>Invoice #</span><b><?= $h($cm->serial($invId)) ?></b></div>
      <div class="kv"><span>Date</span><?= $h($invDate) ?></div>
    </div>
  </div>

  <div class="billto">
    <div class="lbl">Bill to</div>
    <div class="who"><?= $h($clientName) ?></div>
    <?php if (trim((string) $clientAddr) !== ''): ?><div class="addr"><?= $h($clientAddr) ?></div><?php endif; ?>
  </div>

  <table class="items">
    <thead><tr><th class="n">#</th><th>Item</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">Amount</th></tr></thead>
    <tbody>
    <?php foreach ($lines as $i => $l): ?>
      <tr>
        <td class="n"><?= $i + 1 ?></td>
        <td><?= $h($l['name']) ?></td>
        <td class="r"><?= $h($l['qty'] + 0) ?></td>
        <td class="r"><?= $rs($l['rate']) ?></td>
        <td class="r"><?= $rs($l['qty'] * $l['rate']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="totals"><table>
    <tr><td>Subtotal</td><td><?= $rs($row['sub_total']) ?></td></tr>
    <?php if ((float) $row['discount'] > 0): ?><tr><td>Discount</td><td>- <?= $rs($row['discount']) ?></td></tr><?php endif; ?>
    <?php if ((float) $row['gst'] > 0): ?><tr><td>GST</td><td><?= $rs($row['gst']) ?></td></tr><?php endif; ?>
    <tr class="grand"><td>Total</td><td><?= $rs($net) ?></td></tr>
    <?php if ($received > 0): ?><tr><td>Received</td><td><?= $rs($received) ?></td></tr><?php endif; ?>
    <?php if ($balance > 0.004): ?><tr class="bal"><td>Udhaar (This Invoice)</td><td><?= $rs($balance) ?></td></tr><?php endif; ?>
    <?php if ($prevBalance > 0.004): // only when the customer already owed money before this invoice ?>
    <tr class="prev"><td>Previous Balance</td><td><?= $rsBal($prevBalance) ?></td></tr>
    <tr class="tbal"><td>Total Balance</td><td><?= $rsBal($totalBalance) ?></td></tr>
    <?php endif; ?>
  </table></div>

  <?php if (trim((string) $row['descriptions']) !== ''): ?>
    <div class="notes"><b>Notes</b><?= nl2br($h($row['descriptions'])) ?></div>
  <?php endif; ?>

  <div class="pay">
    <div>
      <div class="lbl">Payment details</div>
      <div class="line"><span>Bank</span><b><?= $h($pay['bank']) ?></b> &middot; <?= $h($pay['branch']) ?></div>
      <div class="line"><span>Account title</span><?= $h($pay['title']) ?></div>
      <div class="line"><span>Account no.</span><?= $h($pay['account']) ?></div>
      <div class="line"><span>IBAN</span><?= $h($pay['iban']) ?></div>
    </div>
    <?php if (!empty($pay['qr'])): ?>
      <div class="qr"><img src="<?= $h($pay['qr']) ?>" alt="Payment QR">Scan to pay</div>
    <?php endif; ?>
  </div>

  <div class="foot">
    <div class="thanks"><span class="urdu"><?= $h($biz['thanks_ur']) ?></span><small>Served by <?= $h($cashier) ?></small></div>
    <div class="sign">Signature</div>
  </div>

  <div class="by">
    <div class="rule"></div>
    Software Designed &amp; Developed by <b>Muhammad Azeem Khalid</b> &middot;
    <a href="https://wa.me/923244659501" target="_blank" rel="noopener"><b>+92 324 4659501</b></a>
  </div>
</div>

<?php if ($autoPrint): ?>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
<?php endif; ?>
<?php if ($loggedIn): ?>
<script src="plugins/html2pdf/html2pdf.bundle.min.js"></script>
<script>
// "Send PDF on WhatsApp": make the A4 PDF in the browser, then open the phone/PC share menu with the file.
(function () {
  var INV = <?= json_encode($shareInfo, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var btn = document.getElementById('waPdf'), msg = document.getElementById('shareMsg'), phoneIn = document.getElementById('waPhone');
  var pdfFile = null, making = null;
  function say(t) { msg.innerHTML = t || ''; }

  function makePdf() {
    if (pdfFile) return Promise.resolve(pdfFile);
    if (making) return making;
    if (typeof html2pdf === 'undefined') return Promise.reject(new Error('html2pdf not loaded'));
    document.body.classList.add('pdf-capture');
    making = new Promise(function (resolve, reject) {
      html2pdf().set({
        margin: 0, filename: INV.file,
        image: { type: 'jpeg', quality: 0.95 },
        html2canvas: { scale: 2, useCORS: true, scrollX: 0, scrollY: 0 },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
        pagebreak: { mode: ['css', 'legacy'] }
      }).from(document.querySelector('.sheet')).outputPdf('blob').then(function (blob) {
        document.body.classList.remove('pdf-capture');
        pdfFile = new File([blob], INV.file, { type: 'application/pdf' });
        resolve(pdfFile);
      }, function (e) { document.body.classList.remove('pdf-capture'); making = null; reject(e); });
    });
    return making;
  }

  function fallback(file) {
    var a = document.createElement('a');
    a.href = URL.createObjectURL(file); a.download = file.name;
    document.body.appendChild(a); a.click(); a.remove();
    var url = 'share_inv_wa?invId=' + INV.id + '&phone=' + encodeURIComponent(phoneIn.value);
    say('PDF downloaded. <a href="' + url + '" target="_blank">Open the customer\'s WhatsApp chat</a> and attach it with the 📎 button.');
  }

  function share(file) {
    if (navigator.canShare && navigator.share && navigator.canShare({ files: [file] })) {
      say('In the share menu choose <b>WhatsApp</b>, then <b>' + INV.customer + (phoneIn.value ? ' (' + phoneIn.value.replace(/</g, '') + ')' : '') + '</b>.');
      navigator.share({ files: [file], title: INV.file, text: INV.text }).then(function () {
        say('Done.');
      }, function (e) {
        if (e && e.name === 'AbortError') { say(''); return; }                       // user closed the menu
        if (e && e.name === 'NotAllowedError') { say('PDF is ready. Tap <b>Send PDF on WhatsApp</b> again.'); return; }
        fallback(file);
      });
    } else {
      fallback(file);                                                                   // browser cannot share files
    }
  }

  btn.addEventListener('click', function () {
    if (pdfFile) { share(pdfFile); return; }
    btn.disabled = true; say('Preparing PDF…');
    makePdf().then(function (f) { btn.disabled = false; share(f); },
      function () { btn.disabled = false; say('Could not create the PDF. Use <b>Print</b> and choose “Save as PDF”.'); });
  });

  // Opened from the invoice list / save popup: get the PDF ready so one tap sends it.
  if (/[?&]share=1/.test(location.search)) {
    window.addEventListener('load', function () {
      say('Preparing PDF…');
      makePdf().then(function () { say('PDF ready. Tap <b>Send PDF on WhatsApp</b>.'); }, function (e) { if (window.console) console.error(e); say(''); });
    });
  }
})();
</script>
<?php endif; ?>
</body>
</html>
