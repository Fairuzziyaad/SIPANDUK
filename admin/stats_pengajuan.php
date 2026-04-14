<?php
require_once '../auth_check.php';
require_once '../config.php';

checkAuth('admin');

header('Content-Type: application/json; charset=utf-8');

function respondJson($payload, $code = 200) {
    http_response_code($code);
    echo json_encode($payload);
    exit();
}

function isValidDate($date) {
    if (!is_string($date) || $date === '') {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt && $dt->format('Y-m-d') === $date;
}

$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';
$group = $_GET['group'] ?? 'day';

if ($start === '' || $end === '') {
    $endDt = new DateTime('today');
    $startDt = (clone $endDt)->modify('-29 days');
    $start = $startDt->format('Y-m-d');
    $end = $endDt->format('Y-m-d');
}

if (!isValidDate($start) || !isValidDate($end)) {
    respondJson(['success' => false, 'message' => 'Format tanggal harus Y-m-d'], 400);
}

$startDt = DateTime::createFromFormat('Y-m-d', $start);
$endDt = DateTime::createFromFormat('Y-m-d', $end);
if ($startDt > $endDt) {
    respondJson(['success' => false, 'message' => 'Tanggal awal tidak boleh lebih besar dari tanggal akhir'], 400);
}

$group = strtolower(trim($group));
if (!in_array($group, ['day', 'month', 'year'], true)) {
    $group = 'day';
}

$conn = connectDatabase();
if (!$conn) {
    respondJson(['success' => false, 'message' => 'Koneksi database gagal'], 500);
}

$rangeStart = $start . ' 00:00:00';
$rangeEnd = $end . ' 23:59:59';

if ($group === 'month') {
    $bucketExpr = "DATE_FORMAT(tanggal_pengajuan, '%Y-%m')";
} elseif ($group === 'year') {
    $bucketExpr = "YEAR(tanggal_pengajuan)";
} else {
    $bucketExpr = "DATE(tanggal_pengajuan)";
}

$sql = "SELECT $bucketExpr AS bucket, COUNT(*) AS total
        FROM pengajuan
        WHERE tanggal_pengajuan BETWEEN ? AND ?
        GROUP BY bucket
        ORDER BY bucket ASC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    closeDatabase($conn);
    respondJson(['success' => false, 'message' => 'Gagal menyiapkan query statistik'], 500);
}

$stmt->bind_param('ss', $rangeStart, $rangeEnd);
$stmt->execute();
$result = $stmt->get_result();
$rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
$stmt->close();

$statusSql = "SELECT status, COUNT(*) AS total
              FROM pengajuan
              WHERE tanggal_pengajuan BETWEEN ? AND ?
              GROUP BY status";
$statusStmt = $conn->prepare($statusSql);
$statusRows = [];
if ($statusStmt) {
    $statusStmt->bind_param('ss', $rangeStart, $rangeEnd);
    $statusStmt->execute();
    $statusResult = $statusStmt->get_result();
    $statusRows = $statusResult ? $statusResult->fetch_all(MYSQLI_ASSOC) : [];
    $statusStmt->close();
}

closeDatabase($conn);

$labels = [];
$values = [];
foreach ($rows as $r) {
    $labels[] = (string)($r['bucket'] ?? '');
    $values[] = (int)($r['total'] ?? 0);
}

$statusSummary = [];
foreach ($statusRows as $sr) {
    $key = (string)($sr['status'] ?? '');
    if ($key === '') {
        continue;
    }
    $statusSummary[$key] = (int)($sr['total'] ?? 0);
}

respondJson([
    'success' => true,
    'range' => ['start' => $start, 'end' => $end],
    'group' => $group,
    'labels' => $labels,
    'values' => $values,
    'status_summary' => $statusSummary
]);
