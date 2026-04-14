<?php
/**
 * SIPANDUK - File Upload Handler
 * 
 * Handler untuk menangani upload file dokumen pendukung
 */

require_once 'config.php';

/**
 * Fungsi untuk upload file dokumen
 * 
 * @param array $file File dari $_FILES
 * @param int $pengajuan_id ID pengajuan
 * @param string $jenis_dokumen Jenis dokumen
 * @return array ['success' => bool, 'message' => string, 'file_path' => string]
 */
function uploadDokumen($file, $pengajuan_id, $jenis_dokumen) {
    // Validasi file
    $validation = validateFileUpload($file);
    if (!$validation['success']) {
        return $validation;
    }
    
    // Generate nama file unik
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = 'DOK_' . $pengajuan_id . '_' . $jenis_dokumen . '_' . time() . '.' . $fileExtension;
    
    // Tentukan folder tujuan
    $uploadDir = UPLOAD_DIR . $jenis_dokumen . '/';
    
    // Buat folder jika belum ada
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            return ['success' => false, 'message' => 'Gagal membuat folder upload'];
        }
    }
    
    $filePath = $uploadDir . $fileName;
    
    // Upload file
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        // Simpan info file ke database
        $conn = connectDatabase();
        if ($conn) {
            $stmt = $conn->prepare("INSERT INTO dokumen_upload (pengajuan_id, jenis_dokumen, nama_file, path_file, ukuran_file) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("isssi", $pengajuan_id, $jenis_dokumen, $file['name'], $filePath, $file['size']);
            
            if ($stmt->execute()) {
                $stmt->close();
                closeDatabase($conn);
                return [
                    'success' => true, 
                    'message' => 'File berhasil diupload',
                    'file_path' => $filePath
                ];
            } else {
                $stmt->close();
                closeDatabase($conn);
                // Hapus file jika gagal simpan ke database
                unlink($filePath);
                return ['success' => false, 'message' => 'Gagal menyimpan info file ke database'];
            }
        } else {
            // Hapus file jika gagal koneksi database
            unlink($filePath);
            return ['success' => false, 'message' => 'Gagal koneksi database'];
        }
    } else {
        return ['success' => false, 'message' => 'Gagal upload file'];
    }
}

/**
 * Fungsi untuk mendapatkan daftar file dokumen pengajuan
 * 
 * @param int $pengajuan_id ID pengajuan
 * @return array Daftar file dokumen
 */
function getDokumenPengajuan($pengajuan_id) {
    $conn = connectDatabase();
    if (!$conn) {
        return [];
    }
    
    $stmt = $conn->prepare("SELECT * FROM dokumen_upload WHERE pengajuan_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $pengajuan_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $dokumen = $result->fetch_all(MYSQLI_ASSOC);
    
    $stmt->close();
    closeDatabase($conn);
    
    return $dokumen;
}

/**
 * Fungsi untuk hapus file dokumen
 * 
 * @param int $dokumen_id ID dokumen
 * @return array ['success' => bool, 'message' => string]
 */
function hapusDokumen($dokumen_id) {
    $conn = connectDatabase();
    if (!$conn) {
        return ['success' => false, 'message' => 'Gagal koneksi database'];
    }
    
    // Ambil info file
    $stmt = $conn->prepare("SELECT * FROM dokumen_upload WHERE id = ?");
    $stmt->bind_param("i", $dokumen_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $dokumen = $result->fetch_assoc();
    $stmt->close();
    
    if (!$dokumen) {
        closeDatabase($conn);
        return ['success' => false, 'message' => 'File tidak ditemukan'];
    }
    
    // Hapus dari database
    $stmt = $conn->prepare("DELETE FROM dokumen_upload WHERE id = ?");
    $stmt->bind_param("i", $dokumen_id);
    
    if ($stmt->execute()) {
        $stmt->close();
        closeDatabase($conn);
        
        // Hapus file fisik
        if (file_exists($dokumen['path_file'])) {
            unlink($dokumen['path_file']);
        }
        
        return ['success' => true, 'message' => 'File berhasil dihapus'];
    } else {
        $stmt->close();
        closeDatabase($conn);
        return ['success' => false, 'message' => 'Gagal hapus file dari database'];
    }
}

/**
 * Fungsi untuk download file dokumen
 * 
 * @param int $dokumen_id ID dokumen
 * @param int $user_id ID user yang request (untuk validasi akses)
 * @return void
 */
function downloadDokumen($dokumen_id, $user_id = null) {
    $conn = connectDatabase();
    if (!$conn) {
        http_response_code(500);
        die('Gagal koneksi database');
    }
    
    // Ambil info file dengan validasi akses
    if ($user_id) {
        // User biasa hanya bisa download file pengajuan sendiri
        $stmt = $conn->prepare("SELECT d.*, p.user_id FROM dokumen_upload d 
                               JOIN pengajuan p ON d.pengajuan_id = p.id 
                               WHERE d.id = ? AND p.user_id = ?");
        $stmt->bind_param("ii", $dokumen_id, $user_id);
    } else {
        // Admin bisa download semua file
        $stmt = $conn->prepare("SELECT * FROM dokumen_upload WHERE id = ?");
        $stmt->bind_param("i", $dokumen_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $dokumen = $result->fetch_assoc();
    $stmt->close();
    closeDatabase($conn);
    
    if (!$dokumen) {
        http_response_code(404);
        die('File tidak ditemukan atau tidak memiliki akses');
    }
    
    $filePath = $dokumen['path_file'];
    
    if (!file_exists($filePath)) {
        http_response_code(404);
        die('File tidak ditemukan di server');
    }
    
    // Set headers untuk download
    $fileName = $dokumen['nama_file'];
    $fileSize = filesize($filePath);
    $mimeType = mime_content_type($filePath);
    
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . $fileSize);
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    
    // Output file
    readfile($filePath);
    exit;
}
?>
