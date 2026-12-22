<?php
/**
 * Server-side DataTables list for accounts (Chart of Accounts, Clients, Vendors).
 * POST: DataTables params + list_type (page lock) + ser_trans_acc_type (type filter on Chart of Accounts).
 */
require_once '../inc.func.php';
require_once '../php_classes/DataTableHelper.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$dt = dt_request([
    0 => 'trans_acc_name',
    1 => 'trans_acc_type',
    2 => 'city_name',
    3 => 'area_name',
    4 => 'amount',
    5 => 'trans_acc_address',
], 'trans_acc_id DESC');

if (empty($_SESSION['sessionId'])) {
    http_response_code(401);
    dt_output($dt, 0, 0, [], 'Your session has expired. Please log in again.');
}

$db    = $cm->db();
$h     = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
// Any DB error (e.g. a migration not run on this server) comes back as a readable message instead of a blank 500.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_exception_handler(function ($e) use ($dt, $db) {
    error_log('trans_acc_list: ' . $e->getMessage());
    $dbName = '';
    try { $r = $db->query('SELECT DATABASE()'); $dbName = $r ? (string) $r->fetch_row()[0] : ''; } catch (Throwable $ignore) {}
    dt_output($dt, 0, 0, [], 'Could not load accounts: ' . $e->getMessage() . ($dbName !== '' ? ' (database: ' . $dbName . ')' : ''));
});
// Self-repair: the phone column (migration 2026_12_15_trans_acc_phone.sql) is added here if this server never got it.
$hasPhone = (int) $db->query("SELECT COUNT(*) FROM information_schema.COLUMNS
                              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'trans_acc' AND COLUMN_NAME = 'trans_acc_phone'")->fetch_row()[0];
if (!$hasPhone) {
    try {
        $db->query("ALTER TABLE `trans_acc` ADD COLUMN `trans_acc_phone` varchar(30) NOT NULL DEFAULT '' AFTER `trans_acc_address`");
    } catch (Throwable $e) {
        error_log('trans_acc_list: could not add trans_acc_phone: ' . $e->getMessage());
        dt_output($dt, 0, 0, [], 'The phone column is missing and could not be added automatically. Database said: ' . $e->getMessage());
    }
}
$TYPES = ['Client', 'Vendor', 'Bank', 'Expense', 'Cash', 'Staff'];

// Base filter: page lock (Clients / Vendors) and the type dropdown on Chart of Accounts.
$where = []; $types = ''; $params = [];
foreach (['list_type', 'ser_trans_acc_type'] as $k) {
    $v = isset($_POST[$k]) ? $_POST[$k] : '';
    if (in_array($v, $TYPES, true)) { $where[] = 'trans_acc_type = ?'; $types .= 's'; $params[] = $v; }
}
$baseSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$total   = dt_scalar($db, 'SELECT COUNT(*) FROM trans_acc' . $baseSql, $types, $params);

// Search box: name, type, city, area, description, phone.
if ($dt['search'] !== '') {
    $where[] = '(trans_acc_name LIKE ? OR trans_acc_type LIKE ? OR city_name LIKE ? OR area_name LIKE ? OR trans_acc_address LIKE ? OR trans_acc_phone LIKE ?)';
    $like = dt_like($dt['search']);
    $types .= 'ssssss';
    array_push($params, $like, $like, $like, $like, $like, $like);
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$filtered = $dt['search'] === '' ? $total : dt_scalar($db, 'SELECT COUNT(*) FROM trans_acc' . $whereSql, $types, $params);

$sql = 'SELECT trans_acc_id, trans_acc_name, trans_acc_type, city_name, area_name, amount, dr_cr, trans_acc_address, trans_acc_phone
        FROM trans_acc' . $whereSql . ' ORDER BY ' . $dt['order'] . ' LIMIT ?, ?';
$res = dt_query($db, $sql, $types . 'ii', array_merge($params, [$dt['start'], $dt['length']]));

$data = [];
while ($row = $res->fetch_assoc()) {
    $id = (int) $row['trans_acc_id'];
    $data[] = [
        'DT_RowId' => 'acc_' . $id,
        $h($row['trans_acc_name']) . ($row['trans_acc_phone'] !== '' ? '<br><small class="text-muted"><i class="fa fa-phone"></i> ' . $h($row['trans_acc_phone']) . '</small>' : ''),
        $h($row['trans_acc_type']),
        $h($row['city_name']),
        $h($row['area_name']),
        $h($cm->show_bal_format($row['amount'])) . ' ' . strtoupper($h($row['dr_cr'])),
        $h($row['trans_acc_address']),
        $cm->action_btn('Edit', 'fa-edit', ['onclick' => 'edit_trans_acc(' . $id . ')']),
    ];
}
dt_output($dt, $total, $filtered, $data);
