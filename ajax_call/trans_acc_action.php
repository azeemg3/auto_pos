<?php
/**
 * Transaction accounts: save (insert/update) + list.
 * Response format (kept for js/inc.func.js add_new_acc / call_ajax):  "<code>~<rows html>"
 *   code = 1 saved | 1062 duplicate name | other text = error message | empty = list only
 */
require_once '../inc.func.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['sessionId'])) {
	http_response_code(401);
	echo 'Your session has expired. Please log in again.~';
	exit;
}

$db = $cm->db();
$h  = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$TYPES = ['Client', 'Vendor', 'Bank', 'Expense', 'Cash', 'Staff'];

$code = '';
$isSave = isset($_POST['trans_acc_type'], $_POST['trans_acc_name']) && !isset($_POST['ser_trans_acc_type']);

if ($isSave) {
	$id   = (int) ($_POST['trans_acc_id'] ?? 0);
	$type = trim($_POST['trans_acc_type']);
	$name = trim(preg_replace('/\s+/', ' ', $_POST['trans_acc_name']));
	$drcr = ($_POST['dr_cr'] ?? '') === 'cr' ? 'cr' : 'dr';
	$amt  = (string) round((float) str_replace(',', '', $_POST['amount'] ?? '0'));
	$city = trim($_POST['city_name'] ?? '');
	$area = trim($_POST['area_name'] ?? '');
	$addr = trim($_POST['trans_acc_address'] ?? '');
	$phone = trim(preg_replace('/\s+/', ' ', $_POST['trans_acc_phone'] ?? ''));

	if (!in_array($type, $TYPES, true)) {
		$code = 'Please select an A/C type.';
	} elseif ($name === '') {
		$code = 'Please enter an A/C name.';
	} else {
		// Name is UNIQUE (case-insensitive) — check first so the user gets a clear message.
		$st = $db->prepare('SELECT trans_acc_id, trans_acc_type FROM trans_acc WHERE trans_acc_name = ? AND trans_acc_id <> ? LIMIT 1');
		$st->bind_param('si', $name, $id);
		$st->execute();
		$dup = $st->get_result()->fetch_assoc();
		if ($dup) {
			$code = '1062';
		} else {
			try {
				if ($id === 0) {
					$uid = (int) $_SESSION['sessionId'];
					$st = $db->prepare("INSERT INTO trans_acc
						(trans_acc_type, trans_acc_name, city_name, area_name, trans_acc_address, trans_acc_phone, dr_cr, amount, create_date, status, userId)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'active', ?)");
					$st->bind_param('ssssssssi', $type, $name, $city, $area, $addr, $phone, $drcr, $amt, $uid);
				} else {
					$st = $db->prepare('UPDATE trans_acc SET trans_acc_type = ?, trans_acc_name = ?, city_name = ?, area_name = ?,
						trans_acc_address = ?, trans_acc_phone = ?, dr_cr = ?, amount = ? WHERE trans_acc_id = ?');
					$st->bind_param('ssssssssi', $type, $name, $city, $area, $addr, $phone, $drcr, $amt, $id);
				}
				$st->execute();
				$code = '1';
			} catch (mysqli_sql_exception $e) {
				$code = $e->getCode() == 1062 ? '1062' : 'Could not save: ' . $e->getMessage();
			}
		}
	}
}

// ---- list (search filters only apply to the search form, not to a save) ----
$where = []; $params = []; $types = '';
// Clients / Vendors pages send list_type so the list stays limited to that type, also after a save.
if (in_array($_POST['list_type'] ?? '', $TYPES, true)) {
	$where[] = 'trans_acc_type = ?'; $params[] = $_POST['list_type']; $types .= 's';
}
if (!$isSave) {
	if (!empty($_POST['ser_trans_acc_type'])) { $where[] = 'trans_acc_type = ?'; $params[] = $_POST['ser_trans_acc_type']; $types .= 's'; }
	if (!empty($_POST['trans_acc_name']))     { $where[] = 'trans_acc_name LIKE ?'; $params[] = '%' . $_POST['trans_acc_name'] . '%'; $types .= 's'; }
}
$sql = 'SELECT * FROM trans_acc' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY trans_acc_id DESC';
$st = $db->prepare($sql);
if ($params) $st->bind_param($types, ...$params);
$st->execute();
$result = $st->get_result();

$fd = ''; $rid = '';
while ($row = $result->fetch_assoc()) {
	$rid = $row['trans_acc_id'];
	$fd .= '<tr>
			<td>' . $h($row['trans_acc_name']) . '</td>
			<td>' . $h($row['trans_acc_type']) . '</td>
			<td>' . $h($row['city_name']) . '</td>
			<td>' . $h($row['area_name']) . '</td>
			<td>' . $h($row['amount']) . ' ' . strtoupper($h($row['dr_cr'])) . '</td>
			<td>' . $h($row['trans_acc_address']) . '</td>
			<td><a class="btn btn-default btn-sm" onclick="edit_trans_acc(' . (int) $row['trans_acc_id'] . ')">
				<span class="glyphicon glyphicon-edit"></span>
				</a>
			</td>
		  </tr>';
}
if ($rid === '') { // (cm->nothing_found() echoes, which would break the "code~html" reply)
	$fd = '<tr><td colspan="7" align="center">No Record Found</td></tr>';
}
echo $code, '~', $fd;
