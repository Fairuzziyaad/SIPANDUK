<?php
/**
 * SIPANDUK - Export PDF
 * 
 * Script untuk export data pengajuan ke PDF
 */

require_once '../auth_check.php';
require_once '../config.php';

// Cek autentikasi - hanya admin yang bisa akses
checkAuth('admin');

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    http_response_code(500);
    echo "Dependency belum terpasang (vendor/autoload.php tidak ditemukan). Jalankan composer di folder project SIPANDUK: c:/laragon/www/SIPANDUK, lalu jalankan: composer install (atau composer require dompdf/dompdf)";
    exit;
}

require_once $autoload;

if (!class_exists('Dompdf\\Dompdf')) {
    http_response_code(500);
    echo "Dompdf belum terpasang. Jalankan composer di folder project SIPANDUK: c:/laragon/www/SIPANDUK, lalu jalankan: composer require dompdf/dompdf";
    exit;
}

use Dompdf\Dompdf;
use Dompdf\Options;

$conn = connectDatabase();
if (!$conn) {
    http_response_code(500);
    echo 'Koneksi database gagal';
    exit;
}

// Filter
$filter_status = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT p.*, u.username, u.email, 
          (SELECT COUNT(*) FROM dokumen_upload d WHERE d.pengajuan_id = p.id) as file_count
          FROM pengajuan p 
          LEFT JOIN users u ON p.user_id = u.id 
          WHERE 1=1";

if ($filter_status != 'all') {
    $query .= " AND p.status = '" . $conn->real_escape_string($filter_status) . "'";
}

if (!empty($search)) {
    $search_term = $conn->real_escape_string($search);
    $query .= " AND (p.nomor_pengajuan LIKE '%{$search_term}%' 
                OR p.nik LIKE '%{$search_term}%' 
                OR p.nama_lengkap LIKE '%{$search_term}%')";
}

$query .= " ORDER BY p.tanggal_pengajuan DESC";

$result = $conn->query($query);
$pengajuan_list = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Fungsi untuk format jenis dokumen
function formatJenisDokumen($jenis) {
    $format = [
        'ktp' => 'KTP',
        'kk' => 'KK',
        'akta_kelahiran' => 'Akta Kelahiran',
        'akta_kematian' => 'Akta Kematian',
        'akta_nikah' => 'Akta Nikah',
        'akta_cerai' => 'Akta Cerai'
    ];
    return $format[$jenis] ?? $jenis;
}

// Fungsi untuk format status
function formatStatus($status) {
    $format = [
        'pending' => 'Pending',
        'diverifikasi' => 'Diverifikasi',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak'
    ];
    return $format[$status] ?? $status;
}

$title = 'Laporan Pengajuan';
$subtitleParts = [];
if ($filter_status !== 'all') {
    $subtitleParts[] = 'Status: ' . formatStatus($filter_status);
}
if (!empty($search)) {
    $subtitleParts[] = 'Pencarian: ' . htmlspecialchars($search, ENT_QUOTES, 'UTF-8');
}
$subtitle = implode(' | ', $subtitleParts);

$generatedAt = date('d/m/Y H:i:s');

$html = "<!DOCTYPE html>
<html lang='id'>
<head>
<meta charset='UTF-8'>
<style>
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111; }
    .header { margin-bottom: 12px; }
    .title { font-size: 16px; font-weight: bold; }
    .meta { font-size: 10px; color: #555; margin-top: 2px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #999; padding: 6px; vertical-align: top; }
    th { background: #f3f4f6; font-weight: bold; }
    .nowrap { white-space: nowrap; }
</style>
</head>
<body>
<div class='header'>
    <div class='title'>{$title}</div>
    <div class='meta'>Dibuat: {$generatedAt}" . (!empty($subtitle) ? "<br>" . $subtitle : "") . "</div>
</div>
<table>
    <thead>
        <tr>
            <th class='nowrap'>No</th>
            <th class='nowrap'>Nomor Pengajuan</th>
            <th class='nowrap'>NIK</th>
            <th>Nama Lengkap</th>
            <th>Email</th>
            <th class='nowrap'>Jenis Dokumen</th>
            <th class='nowrap'>Jenis Pengajuan</th>
            <th class='nowrap'>Status</th>
            <th class='nowrap'>Jumlah File</th>
            <th class='nowrap'>Tanggal Pengajuan</th>
        </tr>
    </thead>
    <tbody>";

$no = 1;
foreach ($pengajuan_list as $pengajuan) {
    $nomor = htmlspecialchars($pengajuan['nomor_pengajuan'] ?? '', ENT_QUOTES, 'UTF-8');
    $nik = htmlspecialchars($pengajuan['nik'] ?? '', ENT_QUOTES, 'UTF-8');
    $nama = htmlspecialchars($pengajuan['nama_lengkap'] ?? '', ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars($pengajuan['email'] ?? '-', ENT_QUOTES, 'UTF-8');
    $jenisDok = htmlspecialchars(formatJenisDokumen($pengajuan['jenis_dokumen'] ?? ''), ENT_QUOTES, 'UTF-8');
    $jenisPeng = htmlspecialchars(ucfirst($pengajuan['jenis_pengajuan'] ?? ''), ENT_QUOTES, 'UTF-8');
    $status = htmlspecialchars(formatStatus($pengajuan['status'] ?? ''), ENT_QUOTES, 'UTF-8');
    $fileCount = (int)($pengajuan['file_count'] ?? 0);
    $tgl = '';
    if (!empty($pengajuan['tanggal_pengajuan'])) {
        $tgl = date('d/m/Y H:i:s', strtotime($pengajuan['tanggal_pengajuan']));
    }
    $tgl = htmlspecialchars($tgl, ENT_QUOTES, 'UTF-8');

    $html .= "<tr>";
    $html .= "<td class='nowrap'>" . $no++ . "</td>";
    $html .= "<td class='nowrap'>{$nomor}</td>";
    $html .= "<td class='nowrap'>{$nik}</td>";
    $html .= "<td>{$nama}</td>";
    $html .= "<td>{$email}</td>";
    $html .= "<td class='nowrap'>{$jenisDok}</td>";
    $html .= "<td class='nowrap'>{$jenisPeng}</td>";
    $html .= "<td class='nowrap'>{$status}</td>";
    $html .= "<td class='nowrap'>{$fileCount}</td>";
    $html .= "<td class='nowrap'>{$tgl}</td>";
    $html .= "</tr>";
}

if (empty($pengajuan_list)) {
    $html .= "<tr><td colspan='10' style='text-align:center; padding: 14px;'>Tidak ada data</td></tr>";
}

$html .= "</tbody></table></body></html>";

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

$filename = 'laporan_pengajuan_' . date('Y-m-d_H-i-s') . '.pdf';
$dompdf->stream($filename, ['Attachment' => true]);

closeDatabase($conn);
exit;
