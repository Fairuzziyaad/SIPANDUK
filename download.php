<?php
/**
 * SIPANDUK - Download Handler
 * 
 * Handler untuk download file dokumen
 */

require_once 'auth_check.php';
require_once 'config.php';

// Cek autentikasi
checkAuth();

$user = getCurrentUser(true);
$dokumen_id = $_GET['id'] ?? 0;

if (!$dokumen_id) {
    http_response_code(400);
    die('ID dokumen tidak valid');
}

$conn = connectDatabase();
if (!$conn) {
    http_response_code(500);
    die('Koneksi database gagal');
}

// Ambil info dokumen
$stmt = $conn->prepare("
    SELECT d.*, p.user_id, p.nik 
    FROM dokumen_upload d 
    JOIN pengajuan p ON d.pengajuan_id = p.id 
    WHERE d.id = ?
");
$stmt->bind_param("i", $dokumen_id);
$stmt->execute();
$result = $stmt->get_result();
$dokumen = $result->fetch_assoc();
$stmt->close();

if (!$dokumen) {
    http_response_code(404);
    die('Dokumen tidak ditemukan');
}

// Cek akses (admin bisa akses semua, user hanya miliknya)
if ($user['role'] !== 'admin') {
    if ($dokumen['user_id'] != $user['id'] && $dokumen['nik'] != $user['nik']) {
        http_response_code(403);
        die('Akses ditolak');
    }
}

// Cek apakah file fisik ada
$file_path = $dokumen['path_file'];
if (!file_exists($file_path)) {
    http_response_code(404);
    die('File tidak ditemukan di server: ' . basename($file_path));
}

// Set headers untuk download
$file_name = $dokumen['nama_file'];
$file_size = filesize($file_path);
$file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

// Tentukan content type
$content_types = [
    'pdf' => 'application/pdf',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif'
];
$content_type = $content_types[$file_ext] ?? 'application/octet-stream';

// Headers
header('Content-Type: ' . $content_type);
header('Content-Length: ' . $file_size);
header('Content-Disposition: inline; filename="' . $file_name . '"');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// Output file
readfile($file_path);

$conn->close();
exit;
