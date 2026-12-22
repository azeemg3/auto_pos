<?php
/**
 * Sale invoice helper API (JSON)
 *   action=customer  &client_id=   -> previous balance + last invoice info
 *   action=search    &q=           -> product search for the picker
 *   action=product   &product_id= &client_id=  -> stock, prices, last rate to this customer
 */
require_once '../inc.func.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

function out($d, $code = 200) { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
if (empty($_SESSION['sessionId'])) out(['ok' => false, 'msg' => 'Session expired. Please log in again.'], 401);

$db = $cm->db();
$db->set_charset('utf8mb4');
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

function q($db, $sql, $params = []) {
    $st = $db->prepare($sql);
    if ($params) $st->bind_param(str_repeat('s', count($params)), ...$params);
    $st->execute();
    return $st->get_result();
}

/* Stock = opening + purchases - sales - bonus given + sale returns - purchase returns (same rule as rem_product). */
$STOCK = "(COALESCE((SELECT SUM(qty) FROM opening_stock WHERE product_id = p.product_id), 0)
         + COALESCE((SELECT SUM(qty) FROM stock_details WHERE product_id = p.product_id AND type = 'p'), 0)
         - COALESCE((SELECT SUM(qty + bonus_qty) FROM stock_details WHERE product_id = p.product_id AND type = 's'), 0)
         + COALESCE((SELECT SUM(qty) FROM stock_details WHERE product_id = p.product_id AND type = 'r'), 0)
         - COALESCE((SELECT SUM(qty) FROM stock_details WHERE product_id = p.product_id AND type = 'v'), 0))";

switch ($action) {

case 'customer':
    $id = (int) (isset($_REQUEST['client_id']) ? $_REQUEST['client_id'] : 0);
    $acc = q($db, "SELECT trans_acc_id, trans_acc_name, dr_cr, amount, city_name, area_name, trans_acc_address
                   FROM trans_acc WHERE trans_acc_id = ?", [$id])->fetch_assoc();
    if (!$acc) out(['ok' => false, 'msg' => 'Customer not found'], 404);

    $opening = ($acc['dr_cr'] === 'cr' ? -1 : 1) * (float) $acc['amount'];
    $t = q($db, "SELECT COALESCE(SUM(CASE WHEN dr_cr = 'dr' THEN amount END), 0) dr,
                        COALESCE(SUM(CASE WHEN dr_cr = 'cr' THEN amount END), 0) cr
                 FROM trans WHERE trans_acc_id = ? AND status = 'approved'", [$id])->fetch_assoc();
    $balance = $opening + (float) $t['dr'] - (float) $t['cr'];   // + = customer owes us (Dr)

    $last = q($db, "SELECT s_id, sale_date, net_total FROM sale_invoice WHERE client_id = ? ORDER BY s_id DESC LIMIT 1", [$id])->fetch_assoc();
    $cnt  = q($db, "SELECT COUNT(*) n FROM sale_invoice WHERE client_id = ?", [$id])->fetch_assoc();

    out(['ok' => true, 'customer' => [
        'id' => (int) $acc['trans_acc_id'], 'name' => $acc['trans_acc_name'],
        'place' => trim(implode(', ', array_filter([$acc['area_name'], $acc['city_name']]))),
        'balance' => round($balance, 2),
        'invoices' => (int) $cnt['n'],
        'last_invoice' => $last ? ['id' => (int) $last['s_id'], 'date' => $last['sale_date'], 'total' => (float) $last['net_total']] : null,
    ]]);

case 'search':
    $term = trim(isset($_REQUEST['q']) ? $_REQUEST['q'] : '');
    $params = [];
    $where = "p.status = 'active'";
    if ($term !== '') {
        $like = '%' . $term . '%';
        $where .= " AND (p.product_name LIKE ? OR p.product_name_ur LIKE ? OR p.sku LIKE ? OR p.barcode = ? OR p.vehicle_model LIKE ?)";
        $params = [$like, $like, $like, $term, $like];
    }
    $rows = q($db, "SELECT p.product_id id, p.product_name name, p.product_name_ur ur, p.sku, p.sale_price, p.unit, $STOCK stock
                    FROM products p WHERE $where
                    ORDER BY (p.product_name LIKE ?) DESC, p.product_name LIMIT 30",
              array_merge($params, [$term . '%']))->fetch_all(MYSQLI_ASSOC);
    out(['ok' => true, 'results' => $rows]);

case 'product':
    $pid = (int) (isset($_REQUEST['product_id']) ? $_REQUEST['product_id'] : 0);
    $cid = (int) (isset($_REQUEST['client_id']) ? $_REQUEST['client_id'] : 0);
    $p = q($db, "SELECT p.product_id id, p.product_name name, p.product_name_ur ur, p.sku, p.unit,
                        p.purchase_price cost, p.sale_price, p.min_sale_price, $STOCK stock
                 FROM products p WHERE p.product_id = ?", [$pid])->fetch_assoc();
    if (!$p) out(['ok' => false, 'msg' => 'Product not found'], 404);

    $customerLast = null;
    if ($cid) {
        $customerLast = q($db, "SELECT sd.rate, sd.qty, si.sale_date date, si.s_id invoice
                                FROM stock_details sd JOIN sale_invoice si ON si.s_id = sd.si_id
                                WHERE si.client_id = ? AND sd.product_id = ? AND sd.type = 's'
                                ORDER BY si.s_id DESC LIMIT 1", [$cid, $pid])->fetch_assoc();
    }
    $anyLast = q($db, "SELECT sd.rate, si.sale_date date FROM stock_details sd JOIN sale_invoice si ON si.s_id = sd.si_id
                       WHERE sd.product_id = ? AND sd.type = 's' ORDER BY sd.id DESC LIMIT 1", [$pid])->fetch_assoc();
    $p['customer_last'] = $customerLast;
    $p['last_sold'] = $anyLast;
    out(['ok' => true, 'product' => $p]);

default:
    out(['ok' => false, 'msg' => 'Unknown action'], 400);
}
