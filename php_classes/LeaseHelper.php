<?php
/**
 * Leasing (installment plans) – shared helpers.
 * Used by ajax_call/lease_action.php, ajax_call/get_lease_list.php and the lease_*.php pages.
 *
 * Money flow (see lease_action.php):
 *   plan created  -> sale_invoice + stock_details ('s') + trans Dr client (SV)
 *   advance       -> trans Cr client + Dr cash/bank (RV), own voucher
 *   payment       -> trans Cr client + Dr cash/bank (RV); late fine adds Dr client (JV) in the same voucher
 * Installment status is rebuilt from the payment rows by lease_reallocate().
 */

/** Prepared query. Returns mysqli_result for SELECT, true/affected rows otherwise. */
function lease_q(mysqli $db, $sql, $types = '', array $params = []) {
    $st = $db->prepare($sql);
    if (!$st) throw new RuntimeException('DB prepare failed: ' . $db->error);
    if ($types !== '') $st->bind_param($types, ...$params);
    if (!$st->execute()) throw new RuntimeException('DB error: ' . $st->error);
    $res = $st->get_result();
    return $res === false ? $st : $res;
}
function lease_row(mysqli $db, $sql, $types = '', array $params = []) {
    $r = lease_q($db, $sql, $types, $params);
    return $r instanceof mysqli_result ? $r->fetch_assoc() : null;
}
function lease_all(mysqli $db, $sql, $types = '', array $params = []) {
    $r = lease_q($db, $sql, $types, $params);
    return $r instanceof mysqli_result ? $r->fetch_all(MYSQLI_ASSOC) : [];
}

/** Plan number shown to users, e.g. L-0007 */
function lease_no($id) { return 'L-' . str_pad((string) (int) $id, 4, '0', STR_PAD_LEFT); }

function lease_money($v) { return number_format((float) $v, 0); }

/** 'dd-mm-yyyy' (app date fields) -> 'Y-m-d', or null if invalid. */
function lease_ymd($dmy) {
    $d = DateTime::createFromFormat('!d-m-Y', trim((string) $dmy));
    return ($d && $d->format('d-m-Y') === trim((string) $dmy)) ? $d->format('Y-m-d') : null;
}
/** 'Y-m-d' -> 'dd-mm-yyyy' (the format the ledger/trans tables use). */
function lease_dmy($ymd) { return $ymd ? date('d-m-Y', strtotime($ymd)) : ''; }
/** Friendly date, e.g. 12 Jan 2027 */
function lease_nice($ymd) { return $ymd ? date('d M Y', strtotime($ymd)) : '—'; }

/** Due date of installment $i (0-based): first due + i months, same day of month (clamped to month end). */
function lease_add_months($firstYmd, $i) {
    $d = new DateTime($firstYmd);
    $day = (int) $d->format('d');
    $m = new DateTime($d->format('Y-m-01'));
    $m->modify('+' . (int) $i . ' month');
    $last = (int) $m->format('t');
    return $m->format('Y-m-') . str_pad((string) min($day, $last), 2, '0', STR_PAD_LEFT);
}

/**
 * Installment amounts: all = $monthly, the last one takes what is left so the total is exact.
 * Returns null if $monthly is so high that some installment would be zero or negative.
 */
function lease_schedule_amounts($financed, $tenure, $monthly) {
    $financed = round((float) $financed, 2); $tenure = (int) $tenure; $monthly = round((float) $monthly, 2);
    if ($tenure < 1 || $monthly <= 0) return null;
    $out = array_fill(0, $tenure - 1, $monthly);
    $last = round($financed - $monthly * ($tenure - 1), 2);
    if ($last <= 0) return null;
    $out[] = $last;
    return $out;
}

/** Next trans_code (shared voucher number space with the rest of the app). */
function lease_next_trans_code(mysqli $db) {
    $r = lease_row($db, 'SELECT COALESCE(MAX(trans_code), 0) + 1 AS c FROM trans');
    return (int) $r['c'];
}

/** Insert one ledger row. */
function lease_trans(mysqli $db, $accId, $amount, $drCr, $dmy, $code, $vt, $narration, $uid) {
    lease_q($db, "INSERT INTO trans (amount, dr_cr, trans_date, status, narration, create_date, trans_acc_id, branch_id, userId, trans_code, vt)
                  VALUES (?, ?, ?, 'approved', ?, NOW(), ?, 0, ?, ?, ?)",
        'dsssiiis', [round($amount, 2), $drCr, $dmy, mb_substr($narration, 0, 250), (int) $accId, (int) $uid, (int) $code, $vt]);
}

/**
 * Rebuild installment paid amounts / status / paid date from the plan's active payments,
 * oldest payment first, filling installments in order. Also sets the plan completed/active.
 */
function lease_reallocate(mysqli $db, $planId) {
    $planId = (int) $planId;
    $inst = lease_all($db, 'SELECT inst_id, amount FROM lease_installments WHERE plan_id = ? ORDER BY inst_no', 'i', [$planId]);
    $pays = lease_all($db, "SELECT amount, pay_date FROM lease_payments WHERE plan_id = ? AND status = 'ok' ORDER BY pay_date, pay_id", 'i', [$planId]);

    $paid = array_fill(0, count($inst), 0.0);
    $paidDate = array_fill(0, count($inst), null);
    $k = 0;
    foreach ($pays as $p) {
        $left = (float) $p['amount'];
        while ($left > 0.004 && $k < count($inst)) {
            $need = (float) $inst[$k]['amount'] - $paid[$k];
            $take = min($need, $left);
            $paid[$k] = round($paid[$k] + $take, 2);
            $left = round($left - $take, 2);
            if ($paid[$k] >= (float) $inst[$k]['amount'] - 0.004) { $paidDate[$k] = $p['pay_date']; $k++; }
        }
    }
    $allPaid = count($inst) > 0;
    foreach ($inst as $i => $row) {
        $amt = (float) $row['amount'];
        $status = $paid[$i] >= $amt - 0.004 ? 'paid' : ($paid[$i] > 0.004 ? 'partial' : 'pending');
        if ($status !== 'paid') $allPaid = false;
        lease_q($db, 'UPDATE lease_installments SET paid_amount = ?, status = ?, paid_date = ? WHERE inst_id = ?',
            'dssi', [$paid[$i], $status, $status === 'paid' ? $paidDate[$i] : null, (int) $row['inst_id']]);
    }
    lease_q($db, "UPDATE lease_plans SET status = ? WHERE plan_id = ? AND status <> 'cancelled'",
        'si', [$allPaid ? 'completed' : 'active', $planId]);
}

/**
 * Full plan with figures: plan row + client/product names + totals + next due + overdue info.
 * Returns null if not found.
 */
function lease_load(mysqli $db, $planId) {
    $p = lease_row($db, "SELECT lp.*, t.trans_acc_name AS client_name, t.trans_acc_address AS client_address,
                                pr.product_name, pr.product_name_ur, pr.sku, u.name AS created_by,
                                ca.trans_acc_name AS advance_acc_name
                         FROM lease_plans lp
                         LEFT JOIN trans_acc t ON t.trans_acc_id = lp.client_id
                         LEFT JOIN products pr ON pr.product_id = lp.product_id
                         LEFT JOIN user u ON u.id = lp.userId
                         LEFT JOIN trans_acc ca ON ca.trans_acc_id = lp.advance_acc_id
                         WHERE lp.plan_id = ?", 'i', [(int) $planId]);
    if (!$p) return null;
    $p['installments'] = lease_all($db, 'SELECT * FROM lease_installments WHERE plan_id = ? ORDER BY inst_no', 'i', [(int) $planId]);
    $p['payments'] = lease_all($db, "SELECT lp.*, a.trans_acc_name AS cash_acc_name, u.name AS user_name
                                     FROM lease_payments lp
                                     LEFT JOIN trans_acc a ON a.trans_acc_id = lp.cash_acc_id
                                     LEFT JOIN user u ON u.id = lp.userId
                                     WHERE lp.plan_id = ? ORDER BY lp.pay_date DESC, lp.pay_id DESC", 'i', [(int) $planId]);
    $today = date('Y-m-d');
    $instPaid = 0; $overdueAmt = 0; $overdueCnt = 0; $next = null; $maxLate = 0;
    foreach ($p['installments'] as &$i) {
        $instPaid += (float) $i['paid_amount'];
        $bal = round((float) $i['amount'] - (float) $i['paid_amount'], 2);
        $i['balance'] = $bal;
        $i['overdue'] = $i['status'] !== 'paid' && $i['due_date'] < $today && $p['status'] !== 'cancelled';
        $i['days_late'] = $i['overdue'] ? (int) ((strtotime($today) - strtotime($i['due_date'])) / 86400) : 0;
        if ($i['overdue']) { $overdueAmt += $bal; $overdueCnt++; $maxLate = max($maxLate, $i['days_late']); }
        if ($next === null && $i['status'] !== 'paid') $next = $i;
    }
    unset($i);
    $p['fines'] = array_sum(array_map(function ($x) { return $x['status'] === 'ok' ? (float) $x['fine'] : 0; }, $p['payments']));
    $p['inst_paid'] = round($instPaid, 2);
    $p['total_paid'] = round($instPaid + (float) $p['advance'], 2);       // toward the price
    $p['remaining'] = round((float) $p['financed_amount'] - $instPaid, 2);
    $p['overdue_amount'] = round($overdueAmt, 2);
    $p['overdue_count'] = $overdueCnt;
    $p['max_days_late'] = $maxLate;
    $p['next'] = $next;
    $p['paid_count'] = count(array_filter($p['installments'], function ($x) { return $x['status'] === 'paid'; }));
    $p['progress'] = (float) $p['total_price'] > 0 ? min(100, round($p['total_paid'] / (float) $p['total_price'] * 100)) : 0;
    $p['view_status'] = lease_view_status($p['status'], $overdueCnt);
    return $p;
}

/** Status shown to users: active plans with late installments show as Overdue. */
function lease_view_status($status, $overdueCount) {
    if ($status === 'active' && $overdueCount > 0) return 'overdue';
    return $status;
}

/** Coloured badge HTML for a plan or installment status. */
function lease_badge($status, $extra = '') {
    $map = [
        'active'    => ['Active', 'ls-b-blue'],
        'completed' => ['Completed', 'ls-b-green'],
        'cancelled' => ['Cancelled', 'ls-b-grey'],
        'overdue'   => ['Overdue', 'ls-b-red'],
        'pending'   => ['Pending', 'ls-b-grey'],
        'partial'   => ['Partial', 'ls-b-amber'],
        'paid'      => ['Paid', 'ls-b-green'],
    ];
    $m = isset($map[$status]) ? $map[$status] : [ucfirst($status), 'ls-b-grey'];
    return '<span class="ls-b ' . $m[1] . '">' . $m[0] . ($extra !== '' ? ' <small>' . htmlspecialchars($extra, ENT_QUOTES, 'UTF-8') . '</small>' : '') . '</span>';
}

/** Shared CSS for the lease pages (badges, cards, progress). */
function lease_css() {
    return '<style>
  .ls { --line:#e2e8f0; }
  .ls-card { background:#fff; border:1px solid var(--line); border-radius:12px; box-shadow:0 1px 3px rgba(15,23,42,.06); margin-bottom:20px; }
  .ls-card > .hd { padding:14px 18px; border-bottom:1px solid var(--line); display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; }
  .ls-card > .hd h3 { margin:0; font-size:15px; font-weight:700; }
  .ls-card > .hd h3 small { color:#64748b; font-weight:500; font-size:12.5px; margin-left:6px; }
  .ls-card > .bd { padding:16px 18px; }
  .ls-b { display:inline-flex; align-items:center; gap:4px; font-size:11.5px; font-weight:700; padding:3px 10px; border-radius:999px; white-space:nowrap; letter-spacing:.01em; }
  .ls-b small { font-weight:600; opacity:.85; font-size:10.5px; }
  .ls-b-blue { background:#eff6ff; color:#1d4ed8; } .ls-b-green { background:#dcfce7; color:#15803d; }
  .ls-b-grey { background:#f1f5f9; color:#475569; } .ls-b-red { background:#fee2e2; color:#b91c1c; }
  .ls-b-amber { background:#fef3c7; color:#b45309; }
  .ls-prog { height:8px; background:#e2e8f0; border-radius:999px; overflow:hidden; min-width:80px; }
  .ls-prog > i { display:block; height:100%; background:linear-gradient(90deg,#14b8a6,#22c55e); border-radius:999px; }
  .ls-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:14px; margin-bottom:20px; }
  .ls-kpi { background:#fff; border:1px solid var(--line); border-radius:12px; padding:14px 16px; display:flex; gap:12px; align-items:center; box-shadow:0 1px 3px rgba(15,23,42,.05); }
  .ls-kpi .ic { width:42px; height:42px; border-radius:10px; display:grid; place-items:center; font-size:18px; flex:none; }
  .ls-kpi small { display:block; font-size:11px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#64748b; }
  .ls-kpi b { font-size:20px; font-variant-numeric:tabular-nums; color:#0f172a; }
  .ls-kpi em { font-style:normal; font-size:12px; color:#64748b; display:block; }
  .ls-num { font-variant-numeric:tabular-nums; white-space:nowrap; }
  .ls-tbl { width:100%; border-collapse:separate; border-spacing:0; }
  .ls-tbl th { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#64748b; padding:9px 12px; border-bottom:1px solid var(--line); background:#f8fafc; text-align:left; white-space:nowrap; }
  .ls-tbl td { padding:10px 12px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
  .ls-tbl .r { text-align:right; }
  .ls-tbl tr.is-overdue td { background:#fff7f7; }
  .ls-tbl tr.is-paid td { color:#64748b; }
  .ls-tbl tr.is-next td { background:#f0fdfa; }
  .ls-muted { color:#64748b; }
  .ls-toast { position:fixed; bottom:24px; left:50%; transform:translateX(-50%); }
</style>';
}
