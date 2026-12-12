<?php
/**
 * Server-side DataTables list for lease plans (lease_list).
 * POST: DataTables params + st (all|active|overdue|completed|cancelled) + client_id.
 * Search box: plan number, client, product, phone or CNIC.
 */
require_once '../inc.func.php';
require_once '../php_classes/DataTableHelper.php';
require_once '../php_classes/LeaseHelper.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$dt = dt_request([
    0 => 'lp.plan_id',
    1 => 't.trans_acc_name',
    2 => 'pr.product_name',
    3 => 'lp.total_price',
    4 => '(lp.advance + COALESCE(x.paid, 0))',
    5 => '(lp.financed_amount - COALESCE(x.paid, 0))',
    6 => 'x.next_due',
], 'lp.plan_id DESC');

if (empty($_SESSION['sessionId'])) {
    http_response_code(401);
    dt_output($dt, 0, 0, [], 'Your session has expired. Please log in again.');
}

$db = $cm->db();
$db->set_charset('utf8mb4');
$h  = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };

$from = ' FROM lease_plans lp
  LEFT JOIN trans_acc t ON t.trans_acc_id = lp.client_id
  LEFT JOIN products pr ON pr.product_id = lp.product_id
  LEFT JOIN (SELECT plan_id, SUM(paid_amount) paid,
                    MIN(CASE WHEN status <> \'paid\' THEN due_date END) next_due,
                    SUM(status <> \'paid\' AND due_date < CURDATE()) od_cnt,
                    SUM(CASE WHEN status <> \'paid\' AND due_date < CURDATE() THEN amount - paid_amount ELSE 0 END) od_amt,
                    SUM(status = \'paid\') paid_cnt
             FROM lease_installments GROUP BY plan_id) x ON x.plan_id = lp.plan_id';

$where = []; $types = ''; $params = [];
$st = isset($_POST['st']) ? $_POST['st'] : '';
if ($st === 'overdue')       $where[] = "lp.status = 'active' AND x.od_cnt > 0";
elseif ($st === 'active')    $where[] = "lp.status = 'active'";
elseif (in_array($st, ['completed', 'cancelled'], true)) { $where[] = 'lp.status = ?'; $types .= 's'; $params[] = $st; }
else                         $where[] = "lp.status <> 'cancelled'";
$cid = isset($_POST['client_id']) ? (int) $_POST['client_id'] : 0;
if ($cid) { $where[] = 'lp.client_id = ?'; $types .= 'i'; $params[] = $cid; }

$baseSql = ' WHERE ' . implode(' AND ', $where);
$total = dt_scalar($db, 'SELECT COUNT(*)' . $from . $baseSql, $types, $params);

if ($dt['search'] !== '') {
    $s = $dt['search'];
    $like = dt_like($s);
    $idNum = (int) preg_replace('/\D/', '', $s);
    $where[] = '(lp.plan_id = ? OR t.trans_acc_name LIKE ? OR pr.product_name LIKE ? OR lp.cust_phone LIKE ? OR lp.cust_cnic LIKE ?)';
    $types .= 'issss'; array_push($params, $idNum, $like, $like, $like, $like);
}
$whereSql = ' WHERE ' . implode(' AND ', $where);
$filtered = $dt['search'] === '' ? $total : dt_scalar($db, 'SELECT COUNT(*)' . $from . $whereSql, $types, $params);

$sql = 'SELECT lp.plan_id, lp.status, lp.total_price, lp.advance, lp.financed_amount, lp.tenure_months, lp.qty, lp.cust_phone,
               t.trans_acc_name, pr.product_name, COALESCE(x.paid,0) paid, x.next_due, COALESCE(x.od_cnt,0) od_cnt,
               COALESCE(x.od_amt,0) od_amt, COALESCE(x.paid_cnt,0) paid_cnt' . $from . $whereSql
     . ' ORDER BY ' . $dt['order'] . ', lp.plan_id DESC LIMIT ?, ?';
$res = dt_query($db, $sql, $types . 'ii', array_merge($params, [$dt['start'], $dt['length']]));

$data = [];
while ($r = $res->fetch_assoc()) {
    $id = (int) $r['plan_id'];
    $paid = (float) $r['advance'] + (float) $r['paid'];
    $remaining = (float) $r['financed_amount'] - (float) $r['paid'];
    $pct = (float) $r['total_price'] > 0 ? min(100, round($paid / (float) $r['total_price'] * 100)) : 0;
    $vs = lease_view_status($r['status'], (int) $r['od_cnt']);
    $next = '—';
    if ($r['status'] === 'active' && $r['next_due']) {
        $late = $r['next_due'] < date('Y-m-d');
        $next = '<span class="' . ($late ? 'text-danger' : '') . '">' . $h(lease_nice($r['next_due'])) . '</span>';
    }
    $data[] = [
        'DT_RowId' => 'lp' . $id,
        '<a href="lease_view?id=' . $id . '"><b>' . $h(lease_no($id)) . '</b></a>',
        '<b>' . $h($r['trans_acc_name']) . '</b>' . ($r['cust_phone'] ? '<div class="ls-muted" style="font-size:11.5px">' . $h($r['cust_phone']) . '</div>' : ''),
        $h($r['product_name']) . ((int) $r['qty'] > 1 ? ' × ' . (int) $r['qty'] : '') . '<div class="ls-muted" style="font-size:11.5px">' . (int) $r['tenure_months'] . ' months</div>',
        '<span class="ls-num">' . lease_money($r['total_price']) . '</span>',
        '<span class="ls-num">' . lease_money($paid) . '</span>',
        '<span class="ls-num"><b>' . lease_money($remaining) . '</b></span>' . ((float) $r['od_amt'] > 0 ? '<div class="text-danger" style="font-size:11.5px">' . lease_money($r['od_amt']) . ' overdue</div>' : ''),
        $next,
        '<div style="display:flex;align-items:center;gap:8px"><div class="ls-prog" style="flex:1"><i style="width:' . $pct . '%"></i></div><span class="ls-num" style="font-size:11.5px">' . (int) $r['paid_cnt'] . '/' . (int) $r['tenure_months'] . '</span></div>',
        lease_badge($vs, (int) $r['od_cnt'] > 0 ? (string) (int) $r['od_cnt'] : ''),
        '<a class="btn btn-default btn-xs" href="lease_view?id=' . $id . '" title="Open"><i class="fa fa-eye"></i></a> '
      . '<a class="btn btn-default btn-xs" target="_blank" href="lease_print?id=' . $id . '" title="Print"><i class="fa fa-print"></i></a>',
    ];
}
dt_output($dt, $total, $filtered, $data);
