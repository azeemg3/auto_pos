<?php
/**
 * Server-side DataTables list for users (userlist page).
 * Search box: user name, account name, phone or email.
 */
require_once '../inc.func.php';
require_once '../php_classes/DataTableHelper.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$dt = dt_request([
    1 => 'name',
    2 => 'account_name',
    3 => 'phone',
    4 => 'email',
    5 => 'status',
    6 => 'date_created',
], 'id DESC');

if (empty($_SESSION['sessionId'])) {
    http_response_code(401);
    dt_output($dt, 0, 0, [], 'Your session has expired. Please log in again.');
}

$db = $cm->db();
$h  = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };

$canEdit = $cm->user_access('edit', $_SESSION['sessionId']);
$canDel  = $cm->user_access('delete', $_SESSION['sessionId']);

$total = dt_scalar($db, 'SELECT COUNT(*) FROM user');

$where = ''; $types = ''; $params = [];
if ($dt['search'] !== '') {
    $like  = dt_like($dt['search']);
    $where = ' WHERE (name LIKE ? OR account_name LIKE ? OR phone LIKE ? OR email LIKE ?)';
    $types = 'ssss'; $params = [$like, $like, $like, $like];
}
$filtered = $where === '' ? $total : dt_scalar($db, 'SELECT COUNT(*) FROM user' . $where, $types, $params);

$res = dt_query($db, 'SELECT id, name, account_name, phone, email, status, date_created FROM user' . $where
    . ' ORDER BY ' . $dt['order'] . ', id DESC LIMIT ?, ?', $types . 'ii', array_merge($params, [$dt['start'], $dt['length']]));

$data = []; $n = $dt['start'];
while ($row = $res->fetch_assoc()) {
    $id = (int) $row['id'];
    $data[] = [
        'DT_RowId' => (string) $id, // del_rec() finds the row by this id
        ++$n,
        $h($row['name']),
        $h($row['account_name']),
        $h($row['phone']),
        $h($row['email']),
        $h($row['status']),
        $h($row['date_created']),
        ($canEdit || $canDel) ? $cm->action_menu([
            $canEdit ? ['label' => 'Edit user',   'icon' => 'fa-edit',    'href' => "register?userid=$id"] : null,
            $canDel  ? ['label' => 'Delete user', 'icon' => 'fa-trash-o', 'onclick' => "del_rec('$id', 'users', '')", 'danger' => true, 'divider' => true] : null,
        ]) : '',
    ];
}
dt_output($dt, $total, $filtered, $data);
