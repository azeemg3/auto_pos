<?php
/**
 * ONE-TIME DATABASE UPGRADE (Dec 12 - Dec 22 updates).
 * Uses the site's own DB connection, so it always upgrades the database the site really uses.
 * Works on MySQL and MariaDB. Safe to run more than once (skips what already exists).
 *   GET  -> shows what is missing (changes nothing)
 *   POST -> applies the missing parts
 * Must be logged in. DELETE THIS FILE FROM THE SERVER AFTER USE.
 */
require_once 'inc.func.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['sessionId'])) { header('Location: login'); exit; }

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = $cm->db();
$dbName = $db->query('SELECT DATABASE()')->fetch_row()[0];

function u_scalar($db, $sql, $types, array $p) { $st = $db->prepare($sql); $st->bind_param($types, ...$p); $st->execute(); $r = $st->get_result()->fetch_row(); return $r ? $r[0] : null; }
function has_table($db, $t)      { return (bool) u_scalar($db, 'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', 's', [$t]); }
function has_col($db, $t, $c)    { return (bool) u_scalar($db, 'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', 'ss', [$t, $c]); }
function has_idx($db, $t, $i)    { return (bool) u_scalar($db, 'SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?', 'ss', [$t, $i]); }
function col_type($db, $t, $c)   { return strtolower((string) u_scalar($db, 'SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', 'ss', [$t, $c])); }

$RET_COLS = "`sub_total` decimal(20,2) NOT NULL DEFAULT 0, `net_total` decimal(20,2) NOT NULL DEFAULT 0, `refund` decimal(20,2) NOT NULL DEFAULT 0,
             `notes` text NULL, `trans_code` bigint(20) NOT NULL, `userId` int(11) NOT NULL, `date_time` datetime NOT NULL";

// [label, is it already done?, SQL to run] - in this order (sr_id must exist before pr_id).
$steps = [
  ['Sale returns table (sale_return)', function ($db) { return has_table($db, 'sale_return'); },
   "CREATE TABLE IF NOT EXISTS `sale_return` (`sr_id` int(11) NOT NULL AUTO_INCREMENT, `s_id` int(11) NOT NULL, `client_id` int(11) NOT NULL,
    `return_date` varchar(30) NOT NULL, $RET_COLS, PRIMARY KEY (`sr_id`), KEY `idx_sr_sid` (`s_id`), KEY `idx_sr_client` (`client_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"],
  ['stock_details.sr_id column', function ($db) { return has_col($db, 'stock_details', 'sr_id'); },
   "ALTER TABLE `stock_details` ADD COLUMN `sr_id` int(11) NOT NULL DEFAULT 0 AFTER `pi_id`"],
  ['stock_details.sr_id index', function ($db) { return has_idx($db, 'stock_details', 'idx_sr_id'); },
   "ALTER TABLE `stock_details` ADD KEY `idx_sr_id` (`sr_id`)"],
  ['Purchase returns table (purchase_return)', function ($db) { return has_table($db, 'purchase_return'); },
   "CREATE TABLE IF NOT EXISTS `purchase_return` (`pr_id` int(11) NOT NULL AUTO_INCREMENT, `p_id` int(11) NOT NULL, `vendor_id` int(11) NOT NULL,
    `return_date` varchar(30) NOT NULL, $RET_COLS, PRIMARY KEY (`pr_id`), KEY `idx_pr_pid` (`p_id`), KEY `idx_pr_vendor` (`vendor_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"],
  ['stock_details.pr_id column', function ($db) { return has_col($db, 'stock_details', 'pr_id'); },
   "ALTER TABLE `stock_details` ADD COLUMN `pr_id` int(11) NOT NULL DEFAULT 0 AFTER `sr_id`"],
  ['stock_details.pr_id index', function ($db) { return has_idx($db, 'stock_details', 'idx_pr_id'); },
   "ALTER TABLE `stock_details` ADD KEY `idx_pr_id` (`pr_id`)"],
  ['Customer / vendor phone (trans_acc.trans_acc_phone)', function ($db) { return has_col($db, 'trans_acc', 'trans_acc_phone'); },
   "ALTER TABLE `trans_acc` ADD COLUMN `trans_acc_phone` varchar(30) NOT NULL DEFAULT '' AFTER `trans_acc_address`"],
  ['Decimal qty on sale / purchase lines (stock_details)', function ($db) {
       return col_type($db, 'stock_details', 'qty') === 'decimal(20,3)' && col_type($db, 'stock_details', 'bonus_qty') === 'decimal(20,3)'; },
   "ALTER TABLE `stock_details` MODIFY `qty` DECIMAL(20,3) NOT NULL DEFAULT 0, MODIFY `bonus_qty` DECIMAL(20,3) NOT NULL DEFAULT 0"],
  ['Decimal qty on opening stock (opening_stock)', function ($db) { return col_type($db, 'opening_stock', 'qty') === 'decimal(20,3)'; },
   "ALTER TABLE `opening_stock` MODIFY `qty` DECIMAL(20,3) NOT NULL DEFAULT 0"],
];

$run = $_SERVER['REQUEST_METHOD'] === 'POST';
$rows = []; $missing = 0; $failed = 0;
foreach ($steps as $s) {
    list($label, $done, $sql) = $s;
    if ($done($db)) { $rows[] = [$label, 'ok', 'Already done']; continue; }
    if (!$run) { $rows[] = [$label, 'todo', 'Missing']; $missing++; continue; }
    try {
        $db->query($sql);
        $rows[] = $done($db) ? [$label, 'ok', 'Added now'] : [$label, 'bad', 'Ran, but still missing'];
        if (!$done($db)) $failed++;
    } catch (Throwable $e) {
        $rows[] = [$label, 'bad', 'Error: ' . $e->getMessage()]; $failed++;
    }
}
$h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
?><!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Database upgrade</title>
<style>
 body { font-family: system-ui, Segoe UI, Arial, sans-serif; background:#f1f5f9; color:#0f172a; margin:0; padding:32px; }
 .box { max-width:760px; margin:auto; background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:24px 28px; }
 h1 { font-size:20px; margin:0 0 4px; } .sub { color:#64748b; margin:0 0 18px; }
 table { width:100%; border-collapse:collapse; } td { padding:9px 8px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
 .ok { color:#15803d; font-weight:600; } .todo { color:#b45309; font-weight:600; } .bad { color:#b91c1c; font-weight:600; }
 .msg { margin-top:18px; padding:12px 14px; border-radius:8px; }
 .msg.g { background:#f0fdf4; color:#166534; } .msg.y { background:#fffbeb; color:#92400e; } .msg.r { background:#fef2f2; color:#991b1b; }
 button { margin-top:18px; background:#2563eb; color:#fff; border:0; border-radius:8px; padding:11px 20px; font-size:15px; font-weight:600; cursor:pointer; }
</style></head><body><div class="box">
 <h1>Database upgrade</h1>
 <p class="sub">Database: <b><?= $h($dbName) ?></b> · Server: <?= $h($db->server_info) ?></p>
 <table>
 <?php foreach ($rows as $r): ?>
  <tr><td><?= $h($r[0]) ?></td><td class="<?= $r[1] ?>"><?= $h($r[2]) ?></td></tr>
 <?php endforeach; ?>
 </table>
 <?php if ($failed): ?>
  <div class="msg r"><b><?= $failed ?> step(s) failed.</b> Copy the red error text and send it to your developer.</div>
 <?php elseif ($missing): ?>
  <div class="msg y"><b><?= $missing ?> update(s) missing.</b> Click the button to apply them. Existing data is kept.</div>
  <form method="post"><button type="submit">Run upgrade now</button></form>
 <?php else: ?>
  <div class="msg g"><b>Database is up to date.</b> Please delete <code>upgrade_db.php</code> from the server now.</div>
 <?php endif; ?>
</div></body></html>
