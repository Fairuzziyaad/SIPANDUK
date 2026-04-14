<?php
/**
 * SIPANDUK - Export Excel
 * 
 * Script untuk export data pengajuan ke Excel
 */

require_once '../auth_check.php';
require_once '../config.php';

// Cek autentikasi - hanya admin yang bisa akses
checkAuth('admin');

$conn = connectDatabase();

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
$pengajuan_list = $result->fetch_all(MYSQLI_ASSOC);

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

// Set headers untuk download Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="laporan_pengajuan_' . date('Y-m-d_H-i-s') . '.xls"');

// Output Excel content
echo "<table border='1'>";
echo "<tr>";
echo "<th>No</th>";
echo "<th>Nomor Pengajuan</th>";
echo "<th>NIK</th>";
echo "<th>Nama Lengkap</th>";
echo "<th>Email</th>";
echo "<th>Jenis Dokumen</th>";
echo "<th>Jenis Pengajuan</th>";
echo "<th>Status</th>";
echo "<th>Jumlah File</th>";
echo "<th>Tanggal Pengajuan</th>";
echo "<th>Tempat Lahir</th>";
echo "<th>Tanggal Lahir</th>";
echo "<th>Jenis Kelamin</th>";
echo "<th>No Telepon</th>";
echo "<th>Alamat</th>";
echo "<th>Keterangan</th>";
echo "</tr>";

$no = 1;
foreach ($pengajuan_list as $pengajuan) {
    echo "<tr>";
    echo "<td>" . $no++ . "</td>";
    echo "<td>" . htmlspecialchars($pengajuan['nomor_pengajuan']) . "</td>";
    echo "<td>" . htmlspecialchars($pengajuan['nik']) . "</td>";
    echo "<td>" . htmlspecialchars($pengajuan['nama_lengkap']) . "</td>";
    echo "<td>" . htmlspecialchars($pengajuan['email'] ?? '-') . "</td>";
    echo "<td>" . formatJenisDokumen($pengajuan['jenis_dokumen']) . "</td>";
    echo "<td>" . ucfirst($pengajuan['jenis_pengajuan']) . "</td>";
    echo "<td>" . formatStatus($pengajuan['status']) . "</td>";
    echo "<td>" . $pengajuan['file_count'] . "</td>";
    echo "<td>" . date('d/m/Y H:i:s', strtotime($pengajuan['tanggal_pengajuan'])) . "</td>";
    echo "<td>" . htmlspecialchars($pengajuan['tempat_lahir'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($pengajuan['tanggal_lahir'] ?? '') . "</td>";
    echo "<td>" . ($pengajuan['jenis_kelamin'] == 'L' ? 'Laki-laki' : ($pengajuan['jenis_kelamin'] == 'P' ? 'Perempuan' : '')) . "</td>";
    echo "<td>" . htmlspecialchars($pengajuan['no_telepon'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($pengajuan['alamat'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($pengajuan['keterangan'] ?? '') . "</td>";
    echo "</tr>";
}

echo "</table>";

closeDatabase($conn);
exit;
?>