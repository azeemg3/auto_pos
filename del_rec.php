<?php
/**
 * Delete / cancel a record. Called by del_rec() in js/inc.func.js.
 * GET id, type  →  JSON {ok: bool, msg: string}
 */
require_once 'inc.func.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

function reply($ok, $msg, $code = 200) {
	http_response_code($code);
	echo json_encode(['ok' => $ok, 'msg' => $msg]);
	exit;
}

$uid = (int) ($_SESSION['sessionId'] ?? 0);
if (!$uid) reply(false, 'Your session has expired. Please log in again.', 401);

$type = $_GET['type'] ?? '';
$id   = preg_match('/^\d+$/', $_GET['id'] ?? '') ? $_GET['id'] : ''; // ids/trans codes are digits only
if ($id === '' || $id === '0') reply(false, 'Nothing to delete — the record id is missing.', 400);

$db = $cm->db();
$one = function ($sql, $types, ...$args) use ($db) {
	$st = $db->prepare($sql);
	$st->bind_param($types, ...$args);
	$st->execute();
	$r = $st->get_result();
	return $r ? $r->fetch_row() : null;
};
$run = function ($sql, $types, ...$args) use ($db) {
	$st = $db->prepare($sql);
	$st->bind_param($types, ...$args);
	$st->execute();
	return $st->affected_rows;
};

try {
	$db->begin_transaction();
	switch ($type) {
		case 'saleInv':
		case 'purInv':
			$sale  = $type === 'saleInv';
			$table = $sale ? 'sale_invoice' : 'purchase_invoice';
			$pk    = $sale ? 's_id' : 'p_id';
			$fk    = $sale ? 'si_id' : 'pi_id';
			$row = $one("SELECT trans_code FROM $table WHERE $pk = ?", 'i', $id);
			if (!$row) { $db->rollback(); reply(false, 'This invoice no longer exists. It may already have been deleted.', 404); }
			$run("UPDATE trans SET status = 'cancel' WHERE trans_code = ?", 's', $row[0]);
			$run("DELETE FROM stock_details WHERE $fk = ?", 'i', $id);
			$run("DELETE FROM $table WHERE $pk = ?", 'i', $id);
			$msg = ($sale ? 'Sale' : 'Purchase') . " invoice #$id deleted. Its stock and ledger entries were reversed.";
			if ($sale && $cm->has_sale_returns()) {
				// Returns against this invoice go with it: their stock and ledger entries are reversed too.
				$run("UPDATE trans t JOIN sale_return r ON r.trans_code = t.trans_code SET t.status = 'cancel' WHERE r.s_id = ?", 'i', $id);
				$run("DELETE sd FROM stock_details sd JOIN sale_return r ON r.sr_id = sd.sr_id WHERE r.s_id = ? AND sd.type = 'r'", 'i', $id);
				if ($n = $run('DELETE FROM sale_return WHERE s_id = ?', 'i', $id)) $msg .= " Its $n return(s) were cancelled as well.";
			}
			if (!$sale && $cm->has_purchase_returns()) {
				// Returns to the vendor against this purchase go with it.
				$run("UPDATE trans t JOIN purchase_return r ON r.trans_code = t.trans_code SET t.status = 'cancel' WHERE r.p_id = ?", 'i', $id);
				$run("DELETE sd FROM stock_details sd JOIN purchase_return r ON r.pr_id = sd.pr_id WHERE r.p_id = ? AND sd.type = 'v'", 'i', $id);
				if ($n = $run('DELETE FROM purchase_return WHERE p_id = ?', 'i', $id)) $msg .= " Its $n return(s) were cancelled as well.";
			}
			break;

		case 'saleRet':
			$row = $one('SELECT trans_code, s_id FROM sale_return WHERE sr_id = ?', 'i', $id);
			if (!$row) { $db->rollback(); reply(false, 'This return no longer exists. It may already have been undone.', 404); }
			$run("UPDATE trans SET status = 'cancel' WHERE trans_code = ?", 's', $row[0]);
			$run("DELETE FROM stock_details WHERE sr_id = ? AND type = 'r'", 'i', $id);
			$run('DELETE FROM sale_return WHERE sr_id = ?', 'i', $id);
			$msg = "Return #$id on invoice #{$row[1]} undone. The items are out of stock again and its ledger entries were cancelled.";
			break;

		case 'purRet':
			$row = $one('SELECT trans_code, p_id FROM purchase_return WHERE pr_id = ?', 'i', $id);
			if (!$row) { $db->rollback(); reply(false, 'This return no longer exists. It may already have been undone.', 404); }
			$run("UPDATE trans SET status = 'cancel' WHERE trans_code = ?", 's', $row[0]);
			$run("DELETE FROM stock_details WHERE pr_id = ? AND type = 'v'", 'i', $id);
			$run('DELETE FROM purchase_return WHERE pr_id = ?', 'i', $id);
			$msg = "Purchase return #$id on purchase invoice #{$row[1]} undone. The items are back in stock and its ledger entries were cancelled.";
			break;

		case 'trans':
			if (!$run("UPDATE trans SET status = 'cancel' WHERE trans_code = ? AND status <> 'cancel'", 's', $id)) {
				$db->rollback(); reply(false, 'This transaction was not found or is already cancelled.', 404);
			}
			$msg = 'Transaction cancelled.';
			break;

		case 'area':
			$row = $one('SELECT area_name FROM areas WHERE area_id = ?', 'i', $id);
			if (!$row) { $db->rollback(); reply(false, 'This area no longer exists.', 404); }
			$used = $one('SELECT COUNT(*) FROM trans_acc WHERE area_name = ?', 's', $row[0])[0];
			if ($used) { $db->rollback(); reply(false, "\"{$row[0]}\" is used by $used account(s). Change those accounts first.", 409); }
			$run('DELETE FROM areas WHERE area_id = ?', 'i', $id);
			$msg = "Area \"{$row[0]}\" deleted.";
			break;

		case 'city':
			$row = $one('SELECT city_name FROM cities WHERE city_id = ?', 'i', $id);
			if (!$row) { $db->rollback(); reply(false, 'This city no longer exists.', 404); }
			$areas = $one('SELECT COUNT(*) FROM areas WHERE city_id = ?', 'i', $id)[0];
			$accs  = $one('SELECT COUNT(*) FROM trans_acc WHERE city_name = ?', 's', $id)[0];
			if ($areas || $accs) {
				$db->rollback();
				reply(false, "\"{$row[0]}\" is still used by " . ($areas ? "$areas area(s)" : '') . ($areas && $accs ? ' and ' : '') . ($accs ? "$accs account(s)" : '') . '.', 409);
			}
			$run('DELETE FROM cities WHERE city_id = ?', 'i', $id);
			$msg = "City \"{$row[0]}\" deleted.";
			break;

		case 'users':
			if (!$cm->user_access('delete', $uid)) { $db->rollback(); reply(false, 'You do not have permission to delete users.', 403); }
			if ((int) $id === $uid) { $db->rollback(); reply(false, 'You cannot delete the account you are logged in with.', 409); }
			$row = $one('SELECT name FROM user WHERE id = ?', 'i', $id);
			if (!$row) { $db->rollback(); reply(false, 'This user no longer exists.', 404); }
			$run('DELETE FROM action WHERE user_id = ?', 'i', $id);
			$run('DELETE FROM user WHERE id = ?', 'i', $id);
			$msg = "User \"{$row[0]}\" deleted.";
			break;

		default:
			$db->rollback();
			reply(false, 'Unknown record type.', 400);
	}
	$db->commit();
	reply(true, $msg);
} catch (Throwable $e) {
	try { $db->rollback(); } catch (Throwable $ignore) {}
	reply(false, 'Could not delete: ' . $e->getMessage(), 500);
}
