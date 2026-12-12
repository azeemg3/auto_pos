<?php
/**
 * Small helpers for DataTables server-side processing (DataTables 1.10 request format).
 *
 *   $dt = dt_request([0 => 'name', 1 => 'city'], 'id DESC');
 *   ... run COUNT queries + SELECT ... ORDER BY {$dt['order']} LIMIT {$dt['start']}, {$dt['length']}
 *   dt_output($dt, $total, $filtered, $rows);
 */

/**
 * Read paging, search and sort from the DataTables request.
 * $orderable maps column index => trusted SQL expression; anything else falls back to $defaultOrder.
 */
function dt_request(array $orderable, $defaultOrder)
{
    $r = $_POST ?: $_GET;
    $length = isset($r['length']) ? (int) $r['length'] : 25;
    if ($length < 1 || $length > 500) $length = 25;

    $order = $defaultOrder;
    if (isset($r['order'][0]['column'])) {
        $col = (int) $r['order'][0]['column'];
        $dir = (isset($r['order'][0]['dir']) && strtolower($r['order'][0]['dir']) === 'asc') ? 'ASC' : 'DESC';
        if (isset($orderable[$col])) $order = $orderable[$col] . ' ' . $dir;
    }

    return [
        'draw'   => isset($r['draw']) ? (int) $r['draw'] : 0,
        'start'  => max(0, isset($r['start']) ? (int) $r['start'] : 0),
        'length' => $length,
        'search' => isset($r['search']['value']) ? trim((string) $r['search']['value']) : '',
        'order'  => $order,
    ];
}

/** Run a prepared statement with optional bound params and return the mysqli_result. */
function dt_query(mysqli $db, $sql, $types = '', array $params = [])
{
    $st = $db->prepare($sql);
    if ($params) $st->bind_param($types, ...$params);
    $st->execute();
    return $st->get_result();
}

/** First column of the first row (for COUNT queries). */
function dt_scalar(mysqli $db, $sql, $types = '', array $params = [])
{
    $row = dt_query($db, $sql, $types, $params)->fetch_row();
    return $row ? (int) $row[0] : 0;
}

/** Send the DataTables JSON reply and stop. */
function dt_output(array $dt, $total, $filtered, array $data, $error = null, array $extra = [])
{
    header('Content-Type: application/json; charset=utf-8');
    $out = [
        'draw'            => $dt['draw'],
        'recordsTotal'    => (int) $total,
        'recordsFiltered' => (int) $filtered,
        'data'            => $data,
    ];
    if ($error !== null) $out['error'] = $error;
    $out += $extra; // page-specific extras, e.g. a footer total
    echo json_encode($out, defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0);
    exit;
}

/** Escape LIKE wildcards in user search text. */
function dt_like($s)
{
    return '%' . addcslashes($s, '%_\\') . '%';
}
