<?php
/**
 * Products API (JSON)
 * action = list | stats | get | save | toggle_status | add_category
 */
require_once '../inc.func.php';
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
header('Content-Type: application/json; charset=utf-8');

function respond($data, $code = 200)
{
	http_response_code($code);
	echo json_encode($data, JSON_UNESCAPED_UNICODE);
	exit;
}

if (empty($_SESSION['sessionId'])) {
	respond(['ok' => false, 'msg' => 'Session expired. Please log in again.'], 401);
}

$db     = $cm->db();
$db->set_charset('utf8mb4');
$userId = (int) $_SESSION['sessionId'];
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : 'list';

/* Stock per product = opening + purchases - sales + sale returns - purchase returns (same rule as Stock List). */
$STOCK_SQL = "
	FROM products p
	LEFT JOIN brands b      ON b.brand_id = p.brand_id
	LEFT JOIN categories c  ON c.category_id = p.category_id
	LEFT JOIN (SELECT product_id, SUM(qty) AS qty FROM opening_stock GROUP BY product_id) os
	       ON os.product_id = p.product_id
	LEFT JOIN (SELECT product_id,
	                  SUM(CASE WHEN pi_id > 0 THEN qty ELSE 0 END) AS pq,
	                  SUM(CASE WHEN si_id > 0 THEN qty ELSE 0 END) AS sq,
	                  SUM(CASE WHEN type = 'r' THEN qty ELSE 0 END) AS rq,
	                  SUM(CASE WHEN type = 'v' THEN qty ELSE 0 END) AS vq
	           FROM stock_details GROUP BY product_id) sd
	       ON sd.product_id = p.product_id";
$STOCK_EXPR = "(COALESCE(os.qty,0) + COALESCE(sd.pq,0) - COALESCE(sd.sq,0) + COALESCE(sd.rq,0) - COALESCE(sd.vq,0))";

/** Run a prepared statement with string-typed params; returns mysqli_stmt. */
function run($db, $sql, $params = [])
{
	$stmt = $db->prepare($sql);
	if (!$stmt) {
		respond(['ok' => false, 'msg' => 'Query error: ' . $db->error], 500);
	}
	if ($params) {
		$stmt->bind_param(str_repeat('s', count($params)), ...$params);
	}
	$stmt->execute();
	return $stmt;
}

switch ($action) {

	/* ------------------------------------------------------------ LIST */
	case 'list':
		$where  = ['1=1'];
		$params = [];

		$q = trim(isset($_POST['q']) ? $_POST['q'] : '');
		if ($q !== '') {
			$like = '%' . $q . '%';
			$where[] = '(p.product_name LIKE ? OR p.product_name_ur LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ? OR p.oem_number LIKE ? OR p.vehicle_model LIKE ?)';
			array_push($params, $like, $like, $like, $like, $like, $like);
		}
		if (!empty($_POST['brand_id'])) {
			$where[] = 'p.brand_id = ?';
			$params[] = (int) $_POST['brand_id'];
		}
		if (!empty($_POST['category_id'])) {
			$where[] = 'p.category_id = ?';
			$params[] = (int) $_POST['category_id'];
		}
		$status = isset($_POST['status']) ? $_POST['status'] : '';
		if (in_array($status, ['active', 'inactive'], true)) {
			$where[] = 'p.status = ?';
			$params[] = $status;
		}
		$stock = isset($_POST['stock']) ? $_POST['stock'] : '';
		if ($stock === 'out') {
			$where[] = "$STOCK_EXPR <= 0";
		} elseif ($stock === 'low') {
			$where[] = "p.reorder_level > 0 AND $STOCK_EXPR > 0 AND $STOCK_EXPR <= p.reorder_level";
		} elseif ($stock === 'in') {
			$where[] = "$STOCK_EXPR > 0";
		}

		$sorts = [
			'newest'     => 'p.product_id DESC',
			'name'       => 'p.product_name ASC',
			'stock_asc'  => 'stock ASC',
			'stock_desc' => 'stock DESC',
			'price_desc' => 'p.sale_price DESC',
		];
		$sort = isset($_POST['sort'], $sorts[$_POST['sort']]) ? $sorts[$_POST['sort']] : $sorts['newest'];

		$maxPer  = !empty($_POST['export']) ? 10000 : 200;
		$perPage = isset($_POST['per_page']) ? max(10, min($maxPer, (int) $_POST['per_page'])) : 20;
		$page    = isset($_POST['page']) ? max(1, (int) $_POST['page']) : 1;
		$offset  = ($page - 1) * $perPage;
		$whereSql = implode(' AND ', $where);

		$total = run($db, "SELECT COUNT(*) AS n $STOCK_SQL WHERE $whereSql", $params)
			->get_result()->fetch_assoc()['n'];

		$rows = run($db, "SELECT p.product_id, p.sku, p.barcode, p.product_name, p.product_name_ur,
				p.purchase_price, p.sale_price, p.wholesale_price, p.unit, p.reorder_level,
				p.rack_location, p.vehicle_model, p.image, p.status, p.batch, p.exp_date,
				b.brand_name, c.category_name, $STOCK_EXPR AS stock
			$STOCK_SQL WHERE $whereSql ORDER BY $sort LIMIT $offset, $perPage", $params)
			->get_result()->fetch_all(MYSQLI_ASSOC);

		respond(['ok' => true, 'rows' => $rows, 'total' => (int) $total, 'page' => $page, 'per_page' => $perPage]);

	/* ----------------------------------------------------------- STATS */
	case 'stats':
		$s = $db->query("SELECT
				COUNT(*) AS total,
				SUM(p.status = 'active') AS active,
				SUM($STOCK_EXPR <= 0) AS out_of_stock,
				SUM(p.reorder_level > 0 AND $STOCK_EXPR > 0 AND $STOCK_EXPR <= p.reorder_level) AS low_stock,
				SUM(GREATEST($STOCK_EXPR, 0) * p.purchase_price) AS stock_value
			$STOCK_SQL")->fetch_assoc();
		respond(['ok' => true, 'stats' => $s]);

	/* ------------------------------------------------------------- GET */
	case 'get':
		$id  = (int) (isset($_REQUEST['product_id']) ? $_REQUEST['product_id'] : 0);
		$row = run($db, "SELECT p.*, $STOCK_EXPR AS stock $STOCK_SQL WHERE p.product_id = ?", [$id])
			->get_result()->fetch_assoc();
		if (!$row) {
			respond(['ok' => false, 'msg' => 'Product not found'], 404);
		}
		respond(['ok' => true, 'product' => $row]);

	/* ------------------------------------------------------------ SAVE */
	case 'save':
		$id   = (int) (isset($_POST['product_id']) ? $_POST['product_id'] : 0);
		$name = trim(isset($_POST['product_name']) ? $_POST['product_name'] : '');
		if ($name === '') {
			respond(['ok' => false, 'msg' => 'Product name is required.', 'field' => 'product_name'], 422);
		}

		// Whitelisted fields => type (s = string / nullable string, d = decimal, i = int)
		$fields = [
			'product_name' => 's', 'product_name_ur' => 'n', 'sku' => 'n', 'barcode' => 'n',
			'brand_id' => 'i', 'category_id' => 'i', 'supplier_id' => 'i',
			'vehicle_model' => 'n', 'oem_number' => 'n',
			'purchase_price' => 'd', 'sale_price' => 'd', 'wholesale_price' => 'd', 'min_sale_price' => 'd',
			'tax_percent' => 'd', 'discount_percent' => 'd',
			'unit' => 's', 'reorder_level' => 'i', 'rack_location' => 'n', 'warranty_days' => 'i',
			'batch' => 's', 'exp_date' => 's', 'description' => 'n', 'status' => 's',
		];
		$data = [];
		foreach ($fields as $f => $t) {
			$v = isset($_POST[$f]) ? trim($_POST[$f]) : '';
			if ($t === 'd') {
				$v = (string) round((float) str_replace(',', '', $v), 2);
			} elseif ($t === 'i') {
				$v = (string) (int) $v;
			} elseif ($t === 'n' && $v === '') {
				$v = null; // keeps UNIQUE sku/barcode free for blanks
			}
			$data[$f] = $v;
		}
		if (!in_array($data['status'], ['active', 'inactive'], true)) {
			$data['status'] = 'active';
		}
		if (!in_array($data['unit'], ['pcs', 'set', 'pair', 'box', 'litre', 'kg', 'metre'], true)) {
			$data['unit'] = 'pcs';
		}
		$data['batch']   = substr($data['batch'], 0, 20);
		$data['exp_date'] = substr($data['exp_date'], 0, 30);

		if ((float) $data['sale_price'] > 0 && (float) $data['min_sale_price'] > (float) $data['sale_price']) {
			respond(['ok' => false, 'msg' => 'Minimum sale price cannot exceed sale price.', 'field' => 'min_sale_price'], 422);
		}

		try {
			if ($id > 0) {
				$set = implode(', ', array_map(function ($f) { return "`$f` = ?"; }, array_keys($data)));
				$vals = array_values($data);
				$vals[] = $id;
				run($db, "UPDATE products SET $set WHERE product_id = ?", $vals);
			} else {
				$data['userId'] = $userId;
				$cols = '`' . implode('`,`', array_keys($data)) . '`';
				$ph   = implode(',', array_fill(0, count($data), '?'));
				run($db, "INSERT INTO products ($cols, date_time) VALUES ($ph, NOW())", array_values($data));
				$id = $db->insert_id;
			}
		} catch (mysqli_sql_exception $e) {
			if ($e->getCode() == 1062) {
				$msg = 'A product with this name already exists.';
				if (stripos($e->getMessage(), 'uq_sku') !== false)     $msg = 'This SKU / part number is already used.';
				if (stripos($e->getMessage(), 'uq_barcode') !== false) $msg = 'This barcode is already used.';
				respond(['ok' => false, 'msg' => $msg], 409);
			}
			respond(['ok' => false, 'msg' => 'Save failed: ' . $e->getMessage()], 500);
		}

		// Optional image upload
		if (!empty($_FILES['image']['tmp_name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
			$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
			$info = @getimagesize($_FILES['image']['tmp_name']);
			if (!$info || !isset($allowed[$info['mime']])) {
				respond(['ok' => false, 'msg' => 'Image must be JPG, PNG or WEBP.', 'id' => $id], 422);
			}
			if ($_FILES['image']['size'] > 2 * 1024 * 1024) {
				respond(['ok' => false, 'msg' => 'Image must be under 2 MB.', 'id' => $id], 422);
			}
			$dir = dirname(__DIR__) . '/images/products';
			if (!is_dir($dir)) {
				mkdir($dir, 0755, true);
			}
			$file = 'p' . $id . '_' . time() . '.' . $allowed[$info['mime']];
			if (move_uploaded_file($_FILES['image']['tmp_name'], "$dir/$file")) {
				$old = run($db, "SELECT image FROM products WHERE product_id = ?", [$id])->get_result()->fetch_assoc();
				if (!empty($old['image']) && is_file($dir . '/' . basename($old['image']))) {
					@unlink($dir . '/' . basename($old['image']));
				}
				run($db, "UPDATE products SET image = ? WHERE product_id = ?", ["images/products/$file", $id]);
			}
		} elseif (!empty($_POST['remove_image'])) {
			run($db, "UPDATE products SET image = NULL WHERE product_id = ?", [$id]);
		}

		respond(['ok' => true, 'msg' => 'Product saved.', 'id' => $id]);

	/* --------------------------------------------------- TOGGLE STATUS */
	case 'toggle_status':
		$id = (int) (isset($_POST['product_id']) ? $_POST['product_id'] : 0);
		run($db, "UPDATE products SET status = IF(status = 'active', 'inactive', 'active') WHERE product_id = ?", [$id]);
		$row = run($db, "SELECT status FROM products WHERE product_id = ?", [$id])->get_result()->fetch_assoc();
		respond(['ok' => (bool) $row, 'status' => $row ? $row['status'] : null]);

	/* ---------------------------------------------------- ADD CATEGORY */
	case 'add_category':
		$name = trim(isset($_POST['category_name']) ? $_POST['category_name'] : '');
		if ($name === '') {
			respond(['ok' => false, 'msg' => 'Category name is required.'], 422);
		}
		try {
			run($db, "INSERT INTO categories (category_name, userId) VALUES (?, ?)", [$name, $userId]);
			respond(['ok' => true, 'id' => $db->insert_id, 'name' => $name]);
		} catch (mysqli_sql_exception $e) {
			respond(['ok' => false, 'msg' => $e->getCode() == 1062 ? 'Category already exists.' : $e->getMessage()], 409);
		}

	default:
		respond(['ok' => false, 'msg' => 'Unknown action'], 400);
}
