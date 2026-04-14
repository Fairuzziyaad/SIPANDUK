<?php
/**
 * SIPANDUK - Detail & Verifikasi Pengajuan (Admin)
 * 
 * Halaman untuk admin melihat detail dan memverifikasi pengajuan
 */

require_once '../auth_check.php';
require_once '../config.php';

// Cek autentikasi - hanya admin yang bisa akses
checkAuth('admin');

$user = getCurrentUser(true);
$conn = connectDatabase();

$pengajuan_id = $_GET['id'] ?? 0;
$error = '';
$success = '';

// Ambil data pengajuan (dipindah ke awal agar bisa digunakan untuk email)
$stmt = $conn->prepare("SELECT p.*, u.username, u.email as user_email, u.nama_lengkap as user_nama, u.no_telepon as user_phone FROM pengajuan p LEFT JOIN users u ON p.user_id = u.id WHERE p.id = ?");
$stmt->bind_param("i", $pengajuan_id);
$stmt->execute();
$result = $stmt->get_result();
$pengajuan = $result->fetch_assoc();
$stmt->close();

if (!$pengajuan) {
    header('Location: pengajuan.php');
    exit();
}

// Proses update status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $catatan = trim($_POST['catatan'] ?? '');
    
    if ($action == 'verifikasi') {
        $stmt = $conn->prepare("UPDATE pengajuan SET status = 'diverifikasi', catatan_admin = ? WHERE id = ?");
        $stmt->bind_param("si", $catatan, $pengajuan_id);
        
        if ($stmt->execute()) {
            // Insert log
            $log_stmt = $conn->prepare("INSERT INTO log_aktivitas (pengajuan_id, aktivitas, keterangan, status_lama, status_baru, user_role) VALUES (?, 'Status Diubah', 'Pengajuan diverifikasi oleh admin', 'pending', 'diverifikasi', 'admin')");
            $log_stmt->bind_param("i", $pengajuan_id);
            $log_stmt->execute();
            
            // Kirim notifikasi email
            // Gunakan email dari pengajuan atau dari users table
            $email_penerima = $pengajuan['email'] ?? $pengajuan['user_email'];
            $nama_penerima = $pengajuan['user_nama'] ?? $pengajuan['nama_lengkap'];
            
            if (!empty($email_penerima)) {
                kirimNotifikasiEmail(
                    $email_penerima,
                    $nama_penerima,
                    $pengajuan['nomor_pengajuan'],
                    'diverifikasi',
                    $catatan
                );
            }
            
            $success = 'Pengajuan berhasil diverifikasi!';
            
            // Redirect untuk memastikan halaman menampilkan data terbaru
            header('Location: detail_pengajuan.php?id=' . $pengajuan_id);
            exit();
        }
    } elseif ($action == 'proses') {
        $stmt = $conn->prepare("UPDATE pengajuan SET status = 'diproses', catatan_admin = ? WHERE id = ?");
        $stmt->bind_param("si", $catatan, $pengajuan_id);
        
        if ($stmt->execute()) {
            // Insert log
            $log_stmt = $conn->prepare("INSERT INTO log_aktivitas (pengajuan_id, aktivitas, keterangan, status_lama, status_baru, user_role) VALUES (?, 'Status Diubah', 'Pengajuan sedang diproses', 'diverifikasi', 'diproses', 'admin')");
            $log_stmt->bind_param("i", $pengajuan_id);
            $log_stmt->execute();
            
            // Kirim notifikasi email
            $email_penerima = $pengajuan['email'] ?? $pengajuan['user_email'];
            $nama_penerima = $pengajuan['user_nama'] ?? $pengajuan['nama_lengkap'];
            
            if (!empty($email_penerima)) {
                kirimNotifikasiEmail(
                    $email_penerima,
                    $nama_penerima,
                    $pengajuan['nomor_pengajuan'],
                    'diproses',
                    $catatan
                );
            }
            
            $success = 'Status diubah menjadi Diproses!';
            
            // Redirect untuk memastikan halaman menampilkan data terbaru
            header('Location: detail_pengajuan.php?id=' . $pengajuan_id);
            exit();
        }
    } elseif ($action == 'selesai') {
        $stmt = $conn->prepare("UPDATE pengajuan SET status = 'selesai', tanggal_selesai = NOW(), catatan_admin = ? WHERE id = ?");
        $stmt->bind_param("si", $catatan, $pengajuan_id);
        
        if ($stmt->execute()) {
            // Insert log
            $log_stmt = $conn->prepare("INSERT INTO log_aktivitas (pengajuan_id, aktivitas, keterangan, status_lama, status_baru, user_role) VALUES (?, 'Status Diubah', 'Pengajuan selesai diproses', 'diproses', 'selesai', 'admin')");
            $log_stmt->bind_param("i", $pengajuan_id);
            $log_stmt->execute();
            
            // Kirim notifikasi email
            $email_penerima = $pengajuan['email'] ?? $pengajuan['user_email'];
            $nama_penerima = $pengajuan['user_nama'] ?? $pengajuan['nama_lengkap'];
            
            if (!empty($email_penerima)) {
                kirimNotifikasiEmail(
                    $email_penerima,
                    $nama_penerima,
                    $pengajuan['nomor_pengajuan'],
                    'selesai',
                    $catatan
                );
            }
            
            $success = 'Pengajuan selesai diproses!';
            
            // Redirect untuk memastikan halaman menampilkan data terbaru
            header('Location: detail_pengajuan.php?id=' . $pengajuan_id);
            exit();
        }
    } elseif ($action == 'tolak') {
        if (empty($catatan)) {
            $error = 'Catatan penolakan wajib diisi!';
        } else {
            $stmt = $conn->prepare("UPDATE pengajuan SET status = 'ditolak', catatan_admin = ? WHERE id = ?");
            $stmt->bind_param("si", $catatan, $pengajuan_id);
            
            if ($stmt->execute()) {
                // Insert log
                $log_stmt = $conn->prepare("INSERT INTO log_aktivitas (pengajuan_id, aktivitas, keterangan, status_lama, status_baru, user_role) VALUES (?, 'Status Diubah', ?, NULL, 'ditolak', 'admin')");
                $log_stmt->bind_param("is", $pengajuan_id, $catatan);
                $log_stmt->execute();
                
                // Kirim notifikasi email
                $email_penerima = $pengajuan['email'] ?? $pengajuan['user_email'];
                $nama_penerima = $pengajuan['user_nama'] ?? $pengajuan['nama_lengkap'];
                
                if (!empty($email_penerima)) {
                    kirimNotifikasiEmail(
                        $email_penerima,
                        $nama_penerima,
                        $pengajuan['nomor_pengajuan'],
                        'ditolak',
                        $catatan
                    );
                }
                
                $success = 'Pengajuan ditolak!';
                
                // Redirect untuk memastikan halaman menampilkan data terbaru
                header('Location: detail_pengajuan.php?id=' . $pengajuan_id);
                exit();
            }
        }
    }
}

// Ambil log aktivitas
$log_stmt = $conn->prepare("SELECT * FROM log_aktivitas WHERE pengajuan_id = ? ORDER BY created_at DESC");
$log_stmt->bind_param("i", $pengajuan_id);
$log_stmt->execute();
$log_result = $log_stmt->get_result();
$log_list = $log_result->fetch_all(MYSQLI_ASSOC);
$log_stmt->close();

// Ambil dokumen upload
$doc_stmt = $conn->prepare("SELECT * FROM dokumen_upload WHERE pengajuan_id = ? ORDER BY created_at DESC");
$doc_stmt->bind_param("i", $pengajuan_id);
$doc_stmt->execute();
$doc_result = $doc_stmt->get_result();
$dokumen_list = $doc_result->fetch_all(MYSQLI_ASSOC);
$doc_stmt->close();

$active_page = 'pengajuan';

closeDatabase($conn);

// Fungsi untuk format tanggal Indonesia
function formatTanggalIndo($datetime) {
    if (!$datetime) return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $timestamp = strtotime($datetime);
    $d = date('d', $timestamp);
    $m = date('n', $timestamp);
    $y = date('Y', $timestamp);
    $time = date('H:i', $timestamp);
    return "$d {$bulan[$m]} $y &bull; $time";
}

// Fungsi untuk badge status
function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="px-3 py-1 bg-gray-100 text-gray-700 text-xs font-bold uppercase tracking-wider rounded-full border border-gray-200">Menunggu</span>',
        'diverifikasi' => '<span class="px-3 py-1 bg-blue-100 text-blue-700 text-xs font-bold uppercase tracking-wider rounded-full border border-blue-200">Verifikasi</span>',
        'diproses' => '<span class="px-3 py-1 bg-yellow-100 text-yellow-700 text-xs font-bold uppercase tracking-wider rounded-full border border-yellow-200">Proses</span>',
        'selesai' => '<span class="px-3 py-1 bg-green-100 text-green-700 text-xs font-bold uppercase tracking-wider rounded-full border border-green-200">Selesai</span>',
        'ditolak' => '<span class="px-3 py-1 bg-red-100 text-red-700 text-xs font-bold uppercase tracking-wider rounded-full border border-red-200">Ditolak</span>'
    ];
    return $badges[$status] ?? '<span class="px-3 py-1 bg-gray-100 text-gray-700 text-xs font-bold uppercase tracking-wider rounded-full">' . $status . '</span>';
}

// Fungsi untuk format jenis dokumen
function formatJenisDokumen($jenis) {
    $format = [
        'ktp' => 'KTP (Kartu Tanda Penduduk)',
        'kk' => 'Kartu Keluarga',
        'akta_kelahiran' => 'Akta Kelahiran',
        'akta_kematian' => 'Akta Kematian',
        'akta_nikah' => 'Akta Nikah',
        'akta_cerai' => 'Akta Cerai'
    ];
    return $format[$jenis] ?? $jenis;
}

// ─── STRICT 2D Requirements Map (must match pengajuan_baru.php exactly) ────────
// Keyed by [jenis_dokumen][jenis_pengajuan] → required document labels.
// All entries are mandatory — no optional documents included.
$REQUIRED_MAP = [
    'ktp' => [
        'baru' => [
            'kk'                   => 'Fotokopi Kartu Keluarga (KK)',
        ],
        'perbarui' => [
            'ktp_lama'             => 'KTP-el Lama / Asli',
            'kk'                   => 'Kartu Keluarga (KK)',
        ],
        'hilang' => [
            'surat_kehilangan_ktp' => 'Surat Kehilangan dari Kepolisian',
            'kk'                   => 'Fotokopi Kartu Keluarga (KK)',
        ],
    ],
    'kk' => [
        'baru' => [
            'ktp_pemohon'          => 'KTP-el Pemohon (Kepala Keluarga)',
            'akta_perkawinan'      => 'Akta Perkawinan / Surat Nikah',
        ],
        'perbarui' => [
            'kk_lama'              => 'KK Lama / Asli',
            'ktp_pemohon'          => 'KTP-el Asli Pemohon',
        ],
        'hilang' => [
            'surat_kehilangan'     => 'Surat Kehilangan dari Kepolisian / KK Rusak',
            'ktp_pemohon'          => 'KTP-el Asli Pemohon',
        ],
    ],
    'akta_kelahiran' => [
        'baru' => [
            'akta_kelahiran'       => 'Surat Keterangan Kelahiran (RS/Bidan/Dukun)',
            'kk_orang_tua'         => 'Kartu Keluarga Orang Tua',
            'ktp_orang_tua'        => 'KTP-el Kedua Orang Tua',
        ],
        'perbarui' => [
            'akta_kelahiran'       => 'Akta Kelahiran Asli (Lama)',
            'kk_orang_tua'         => 'Kartu Keluarga Orang Tua',
            'ktp_orang_tua'        => 'KTP-el Orang Tua',
        ],
        'hilang' => [
            'kk_orang_tua'         => 'Kartu Keluarga Orang Tua',
            'ktp_orang_tua'        => 'KTP-el Orang Tua',
        ],
    ],
    'akta_kematian' => [
        'baru' => [
            'surat_kematian'       => 'Surat Keterangan Kematian (dokter/lurah/polisi)',
            'kk_almarhum'          => 'Kartu Keluarga Almarhum/Almarhumah',
            'ktp_almarhum'         => 'KTP-el Almarhum/Almarhumah',
        ],
        'perbarui' => [
            'surat_kematian'       => 'Akta Kematian Asli (Lama)',
            'kk_almarhum'          => 'Kartu Keluarga Almarhum/Almarhumah',
            'ktp_almarhum'         => 'KTP-el Almarhum/Almarhumah',
        ],
        'hilang' => [
            'kk_almarhum'          => 'Kartu Keluarga Almarhum/Almarhumah',
            'ktp_almarhum'         => 'KTP-el Almarhum/Almarhumah',
        ],
    ],
    'akta_nikah' => [
        'baru' => [
            'surat_nikah'          => 'Surat Keterangan Nikah dari Pemuka Agama',
            'pasfoto'              => 'Pas Foto Berdampingan 4x6 (2 lembar)',
            'ktp_suami'            => 'KTP-el Asli Suami',
            'ktp_istri'            => 'KTP-el Asli Istri',
            'kk_suami'             => 'Kartu Keluarga Asli Suami',
            'kk_istri'             => 'Kartu Keluarga Asli Istri',
        ],
        'perbarui' => [
            'surat_nikah'          => 'Akta Nikah Asli (Lama)',
            'ktp_suami'            => 'KTP-el Asli Suami',
            'ktp_istri'            => 'KTP-el Asli Istri',
        ],
        'hilang' => [
            'ktp_suami'            => 'KTP-el Asli Suami',
            'ktp_istri'            => 'KTP-el Asli Istri',
        ],
    ],
    'akta_cerai' => [
        'baru' => [
            'putusan_pengadilan'    => 'Salinan Putusan Pengadilan (Inkracht)',
            'akta_perkawinan_cerai' => 'Akta Perkawinan Asli',
            'ktp_suami_cerai'       => 'KTP-el Asli Suami',
            'ktp_istri_cerai'       => 'KTP-el Asli Istri',
            'kk_suami_cerai'        => 'Kartu Keluarga Asli Suami',
            'kk_istri_cerai'        => 'Kartu Keluarga Asli Istri',
        ],
        'perbarui' => [
            'putusan_pengadilan'    => 'Akta Cerai Asli (Lama)',
            'ktp_suami_cerai'       => 'KTP-el Asli Suami',
            'ktp_istri_cerai'       => 'KTP-el Asli Istri',
        ],
        'hilang' => [
            'ktp_suami_cerai'       => 'KTP-el Asli Suami',
            'ktp_istri_cerai'       => 'KTP-el Asli Istri',
        ],
    ],
];

// ─── Lookup required docs using BOTH jenis_dokumen AND jenis_pengajuan ─────────
$required_for_this = ($REQUIRED_MAP[$pengajuan['jenis_dokumen']] ?? [])[$pengajuan['jenis_pengajuan']] ?? [];

// Index uploaded docs by jenis_dokumen (last one wins for display)
$uploaded_by_type = [];
foreach ($dokumen_list as $dok) {
    $uploaded_by_type[$dok['jenis_dokumen']] = $dok;
}

// Resolve status per required doc
$doc_statuses = [];
$has_missing  = false;
$has_failed   = false;

foreach ($required_for_this as $req_type => $req_label) {
    if (!isset($uploaded_by_type[$req_type])) {
        // Tidak ada record sama sekali — legacy submission sebelum fitur ini
        $doc_statuses[$req_type] = ['label' => $req_label, 'status' => 'missing', 'doc' => null];
        $has_missing = true;
    } else {
        $dok = $uploaded_by_type[$req_type];
        if ($dok['nama_file'] === '[MISSING]') {
            $doc_statuses[$req_type] = ['label' => $req_label, 'status' => 'missing', 'doc' => $dok];
            $has_missing = true;
        } elseif (str_starts_with($dok['nama_file'], '[FAILED:')) {
            $fail_reason = trim(str_replace(['[FAILED:', ']'], '', $dok['nama_file']));
            $doc_statuses[$req_type] = ['label' => $req_label, 'status' => 'failed', 'doc' => $dok, 'reason' => $fail_reason];
            $has_failed = true;
        } else {
            $doc_statuses[$req_type] = ['label' => $req_label, 'status' => 'uploaded', 'doc' => $dok];
        }
    }
}

// Extra docs (non-required types or general docs)
$extra_docs = [];
foreach ($dokumen_list as $dok) {
    if (!isset($required_for_this[$dok['jenis_dokumen']])
        && $dok['nama_file'] !== '[MISSING]'
        && !str_starts_with($dok['nama_file'], '[FAILED:')) {
        $extra_docs[] = $dok;
    }
}

$has_doc_issues = $has_missing || $has_failed;
$prefill_rejection = $has_doc_issues ? 'Dokumen tidak lengkap / tidak valid' : '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pengajuan - SIPANDUK Admin</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Small overrides to harmonise Tailwind and admin.css */
        body { font-family: 'Inter', sans-serif; background: #F2F2F7; }
        .page-content { padding: 24px; max-width: 1200px; margin: 0 auto; }
        .top-header { display: none; } /* HIDDEN ON DESKTOP */
        @media (max-width: 1024px) {
            .top-header { display: flex; } /* Show mobile header to trigger sidebar */
            .page-content { padding: 16px; }
        }
    </style>
</head>
<body>
<div class="site-layout">

    <?php include '../assets/admin_sidebar.php'; ?>

    <div class="main-wrapper">
        <header class="top-header">
            <button class="header-menu-btn" onclick="openSidebar()" aria-label="Buka menu">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <div class="header-title">Detail Pengajuan</div>
        </header>

        <!-- Main Content -->
        <div class="page-content">
        
        <!-- Header & Back Button -->
        <div class="mb-6">
            <a href="pengajuan.php" class="inline-flex items-center text-[#153B68] hover:text-blue-800 font-medium transition-colors mb-2">
                <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali
            </a>
            <h1 class="text-2xl font-bold text-gray-900 mt-2">Detail Pengajuan</h1>
        </div>

        <!-- Alert Messages -->
        <?php if ($error): ?>
        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded mb-6">
            <p class="text-red-700"><?php echo $error; ?></p>
        </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded mb-6">
            <p class="text-green-700"><?php echo $success; ?></p>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Main Info -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Status & Timeline Section -->
                <?php if ($pengajuan['status'] === 'ditolak'): ?>
                <div class="bg-white rounded-xl shadow-sm border border-red-200 overflow-hidden">
                    <div class="bg-[#FEF2F2] px-6 py-4 border-b border-red-100 flex items-center space-x-4">
                        <div class="w-10 h-10 rounded-full bg-red-600 flex items-center justify-center text-white shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-red-600 uppercase tracking-widest mb-1">Status</p>
                            <p class="text-lg font-bold text-[#7F1D1D]">Ditolak</p>
                        </div>
                    </div>
                    <div class="p-6">
                        <p class="text-sm font-semibold text-gray-800 mb-3">Alasan Penolakan:</p>
                        <div class="bg-white p-4 rounded-lg border border-gray-200 text-gray-700 text-sm leading-relaxed">
                            <?php echo !empty($pengajuan['catatan_admin']) ? htmlspecialchars($pengajuan['catatan_admin']) : '<span class="italic text-gray-400">Tidak ada keterangan spesifik dari admin.</span>'; ?>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <!-- Timeline Normal Case -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <div class="flex items-center justify-between mb-8">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                            </div>
                            <h3 class="text-base font-bold text-gray-800">Status Pengajuan</h3>
                        </div>
                        <?php echo getStatusBadge($pengajuan['status']); ?>
                    </div>
                    
                    <?php
                    $steps = [
                        ['id' => 'diverifikasi', 'label' => 'Verifikasi', 'num' => '1'],
                        ['id' => 'diproses',     'label' => 'Proses',     'num' => '2'],
                        ['id' => 'selesai',      'label' => 'Selesai',    'num' => '3']
                    ];
                    $stepOrder = ['diverifikasi' => 0, 'diproses' => 1, 'selesai' => 2];
                    // If pending, current step is effectively before step 0
                    $currentIdx = isset($stepOrder[$pengajuan['status']]) ? $stepOrder[$pengajuan['status']] : -1;
                    ?>
                    
                    <div class="relative flex justify-between mx-4">
                        <!-- Horizontal Connecting Line -->
                        <div class="absolute top-4 left-0 w-full h-[2px] bg-gray-100 rounded-full z-0"></div>
                        
                        <?php foreach ($steps as $idx => $step): 
                            if ($idx < $currentIdx) {
                                $state = 'done';
                                $circleClasses = 'bg-[#1F8942] text-white border-transparent';
                                $labelClasses = 'font-semibold text-gray-800';
                            } elseif ($idx === $currentIdx) {
                                $state = 'active';
                                if ($step['id'] === 'diverifikasi') $circleClasses = 'bg-blue-600 text-white border-blue-600 ring-4 ring-blue-50';
                                elseif ($step['id'] === 'diproses') $circleClasses = 'bg-yellow-500 text-white border-yellow-500 ring-4 ring-yellow-50';
                                elseif ($step['id'] === 'selesai') $circleClasses = 'bg-[#1F8942] text-white border-[#1F8942] ring-4 ring-green-50';
                                $labelClasses = 'font-bold text-gray-900';
                            } else {
                                $state = 'future';
                                $circleClasses = 'bg-white text-gray-400 border-gray-300';
                                $labelClasses = 'font-medium text-gray-500';
                            }
                        ?>
                        <div class="flex flex-col items-center flex-1 relative z-10 w-full">
                            <!-- Filled Connecting Line Logic for "done" items (drawing path to the next node) -->
                            <?php if ($idx < count($steps) - 1 && $idx < $currentIdx): ?>
                            <div class="absolute top-4 left-1/2 w-full h-[2px] bg-[#1F8942] z-[-1]"></div>
                            <?php endif; ?>
                            
                            <div class="w-8 h-8 rounded-full border-2 flex items-center justify-center text-xs font-bold transition-all duration-300 <?php echo $circleClasses; ?>">
                                <?php if ($state === 'done'): ?>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                <?php else: ?>
                                    <?php echo $step['num']; ?>
                                <?php endif; ?>
                            </div>
                            <span class="mt-3 text-xs <?php echo $labelClasses; ?>"><?php echo $step['label']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Detail Pengajuan -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h3 class="text-base font-bold text-gray-800 mb-5 pb-3 border-b border-gray-100">Detail Layanan</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-5 gap-x-6">
                        <div>
                            <p class="text-[13px] text-gray-500 font-medium mb-1">Nomor Pengajuan</p>
                            <p class="text-sm font-semibold text-gray-900 font-mono"><?php echo htmlspecialchars($pengajuan['nomor_pengajuan']); ?></p>
                        </div>
                        <div>
                            <p class="text-[13px] text-gray-500 font-medium mb-1">Jenis Dokumen</p>
                            <p class="text-sm font-semibold text-gray-900"><?php echo formatJenisDokumen($pengajuan['jenis_dokumen']); ?></p>
                        </div>
                        <div>
                            <p class="text-[13px] text-gray-500 font-medium mb-1">Jenis Pengajuan</p>
                            <p class="text-sm font-semibold text-gray-900"><?php echo ucfirst($pengajuan['jenis_pengajuan']); ?></p>
                        </div>
                        <div>
                            <p class="text-[13px] text-gray-500 font-medium mb-1">Tanggal Pengajuan</p>
                            <p class="text-sm font-semibold text-gray-900"><?php echo formatTanggalIndo($pengajuan['tanggal_pengajuan']); ?></p>
                        </div>
                        <?php if ($pengajuan['tanggal_selesai']): ?>
                        <div>
                            <p class="text-[13px] text-gray-500 font-medium mb-1">Tanggal Selesai</p>
                            <p class="text-sm font-semibold text-gray-900"><?php echo formatTanggalIndo($pengajuan['tanggal_selesai']); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Data Pemohon -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h3 class="text-base font-bold text-gray-800 mb-5 pb-3 border-b border-gray-100">Data Pemohon</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-y-5 gap-x-6">
                        <div>
                            <p class="text-[13px] text-gray-500 font-medium mb-1">NIK</p>
                            <p class="text-sm font-semibold text-gray-900 font-mono"><?php echo htmlspecialchars($pengajuan['nik']); ?></p>
                        </div>
                        <div>
                            <p class="text-[13px] text-gray-500 font-medium mb-1">Nama Lengkap</p>
                            <p class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($pengajuan['nama_lengkap']); ?></p>
                        </div>
                        <div>
                            <p class="text-[13px] text-gray-500 font-medium mb-1">Tempat, Tanggal Lahir</p>
                            <p class="text-sm font-semibold text-gray-900">
                                <?php echo htmlspecialchars($pengajuan['tempat_lahir']); ?>, 
                                <?php echo formatTanggalIndo($pengajuan['tanggal_lahir']); ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-[13px] text-gray-500 font-medium mb-1">Jenis Kelamin</p>
                            <p class="text-sm font-semibold text-gray-900"><?php echo $pengajuan['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?></p>
                        </div>
                        <div>
                            <p class="text-[13px] text-gray-500 font-medium mb-1">No. Telepon</p>
                            <p class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($pengajuan['no_telepon']); ?></p>
                        </div>
                        <div>
                            <p class="text-[13px] text-gray-500 font-medium mb-1">Email</p>
                            <p class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($pengajuan['email'] ?? '-'); ?></p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-[13px] text-gray-500 font-medium mb-1">Alamat Lengkap</p>
                            <p class="text-sm font-semibold text-gray-900 leading-relaxed"><?php echo htmlspecialchars($pengajuan['alamat']); ?></p>
                        </div>
                        <?php if ($pengajuan['keterangan']): ?>
                        <div class="md:col-span-2 p-4 bg-gray-50 rounded-lg border border-gray-100">
                            <p class="text-[13px] text-gray-500 font-medium mb-1">Keterangan Tambahan</p>
                            <p class="text-sm text-gray-800 leading-relaxed"><?php echo htmlspecialchars($pengajuan['keterangan']); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Catatan Admin -->
                <?php if ($pengajuan['catatan_admin']): ?>
                <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded-lg">
                    <p class="font-semibold text-blue-800 mb-1">Catatan Admin:</p>
                    <p class="text-blue-700"><?php echo htmlspecialchars($pengajuan['catatan_admin']); ?></p>
                </div>
                <?php endif; ?>

                <!-- Dokumen Upload -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h3 class="text-base font-bold text-gray-800 mb-5 pb-3 border-b border-gray-100">Dokumen Pendukung</h3>

                    <?php if ($has_doc_issues): ?>
                    <!-- Warning Banner: Missing/Failed Docs -->
                    <div class="mb-5 flex items-start gap-3 rounded-xl bg-[#FFF7ED] border border-orange-200 p-4">
                        <div class="flex-shrink-0 w-8 h-8 rounded-full bg-orange-100 flex items-center justify-center">
                            <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-orange-800 mb-1">Dokumen tidak lengkap atau gagal diupload</p>
                            <p class="text-xs text-orange-600 leading-relaxed">
                                <?php
                                $issue_parts = [];
                                if ($has_missing) $issue_parts[] = 'dokumen yang tidak diunggah';
                                if ($has_failed)  $issue_parts[] = 'dokumen yang gagal diupload';
                                echo 'Terdapat ' . implode(' dan ', $issue_parts) . '. Pertimbangkan untuk menolak pengajuan ini.';
                                ?>
                            </p>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($doc_statuses)): ?>
                    <!-- Required Documents Checklist -->
                    <div class="mb-4">
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-3">Dokumen yang Diperlukan</p>
                        <div class="divide-y divide-gray-50 border border-gray-100 rounded-xl overflow-hidden">
                            <?php foreach ($doc_statuses as $req_type => $info): ?>
                            <div class="flex items-center gap-4 px-4 py-3.5 hover:bg-gray-50 transition-colors">
                                <!-- Status Icon -->
                                <?php if ($info['status'] === 'uploaded'): ?>
                                <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <?php elseif ($info['status'] === 'failed'): ?>
                                <div class="w-8 h-8 rounded-full bg-orange-100 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01"/><circle cx="12" cy="12" r="10" stroke-width="2"/></svg>
                                </div>
                                <?php else: ?>
                                <div class="w-8 h-8 rounded-full bg-red-100 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                </div>
                                <?php endif; ?>

                                <!-- Label -->
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($info['label']); ?></p>
                                    <?php if ($info['status'] === 'uploaded' && $info['doc']): ?>
                                    <p class="text-xs text-gray-400 truncate mt-0.5"><?php echo htmlspecialchars($info['doc']['nama_file']); ?></p>
                                    <?php elseif ($info['status'] === 'failed'): ?>
                                    <p class="text-xs text-orange-500 mt-0.5"><?php echo htmlspecialchars($info['reason']); ?></p>
                                    <?php else: ?>
                                    <p class="text-xs text-red-400 mt-0.5">Tidak diunggah oleh pemohon</p>
                                    <?php endif; ?>
                                </div>

                                <!-- Badge -->
                                <?php if ($info['status'] === 'uploaded'): ?>
                                <span class="flex-shrink-0 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide bg-green-100 text-green-700 rounded-full border border-green-200">Uploaded</span>
                                <?php elseif ($info['status'] === 'failed'): ?>
                                <span class="flex-shrink-0 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide bg-orange-100 text-orange-700 rounded-full border border-orange-200">Gagal Upload</span>
                                <?php else: ?>
                                <span class="flex-shrink-0 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide bg-red-100 text-red-700 rounded-full border border-red-200">Missing</span>
                                <?php endif; ?>

                                <!-- Action buttons for uploaded files -->
                                <?php if ($info['status'] === 'uploaded' && $info['doc']): ?>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    <a href="../download.php?id=<?php echo $info['doc']['id']; ?>"
                                       class="px-3 py-1.5 text-xs font-bold text-gray-600 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        Unduh
                                    </a>
                                    <?php if (in_array(strtolower(pathinfo($info['doc']['nama_file'], PATHINFO_EXTENSION)), ['jpg','jpeg','png','pdf'])): ?>
                                    <button onclick="previewImage('../download.php?id=<?php echo $info['doc']['id']; ?>', '<?php echo htmlspecialchars($info['doc']['nama_file']); ?>')"
                                            class="px-3 py-1.5 text-xs font-bold text-white bg-[#153B68] rounded-lg hover:bg-blue-800 transition-colors flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        Lihat
                                    </button>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($extra_docs)): ?>
                    <!-- Extra / non-required uploaded docs -->
                    <div class="<?php echo !empty($doc_statuses) ? 'mt-5' : ''; ?>">
                        <?php if (!empty($doc_statuses)): ?>
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-3">Dokumen Tambahan</p>
                        <?php endif; ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php foreach ($extra_docs as $dokumen): ?>
                            <div class="border border-gray-200 rounded-lg p-5 hover:shadow-sm transition duration-300">
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="font-semibold text-gray-800 text-sm capitalize">
                                        <?php echo str_replace('_', ' ', $dokumen['jenis_dokumen']); ?>
                                    </h4>
                                    <span class="px-2 py-1 bg-gray-100 text-gray-600 rounded text-xs font-mono">
                                        <?php echo number_format($dokumen['ukuran_file'] / 1024, 1); ?> KB
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 mb-4 whitespace-nowrap overflow-hidden text-ellipsis"><?php echo htmlspecialchars($dokumen['nama_file']); ?></p>
                                <div class="flex space-x-3">
                                    <a href="../download.php?id=<?php echo $dokumen['id']; ?>"
                                       class="flex-1 bg-gray-50 hover:bg-gray-100 text-gray-700 text-xs font-bold py-2.5 px-3 rounded-lg border border-gray-200 transition duration-300 flex items-center justify-center space-x-1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        <span>Unduh</span>
                                    </a>
                                    <?php if (in_array(strtolower(pathinfo($dokumen['nama_file'], PATHINFO_EXTENSION)), ['jpg','jpeg','png','pdf'])): ?>
                                    <button onclick="previewImage('../download.php?id=<?php echo $dokumen['id']; ?>', '<?php echo htmlspecialchars($dokumen['nama_file']); ?>')"
                                            class="bg-[#153B68] hover:bg-blue-800 text-white text-xs font-bold py-2.5 px-3 rounded-lg transition duration-300 flex items-center justify-center space-x-1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat</span>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (empty($doc_statuses) && empty($extra_docs)): ?>
                    <div class="text-center py-10 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                        <svg class="w-10 h-10 text-gray-400 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <p class="text-sm font-medium text-gray-500">Tidak ada dokumen yang diupload</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Log Aktivitas -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h3 class="text-base font-bold text-gray-800 mb-5 pb-3 border-b border-gray-100">Riwayat Aktivitas</h3>
                    <div class="space-y-4">
                        <?php foreach ($log_list as $log): ?>
                        <div class="flex items-start space-x-3">
                            <div class="flex-shrink-0 w-8 h-8 bg-blue-50 rounded-full flex items-center justify-center mt-0.5">
                                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <div class="flex-1 bg-gray-50 p-3 rounded-lg border border-gray-100">
                                <p class="font-bold text-gray-800 text-sm mb-1"><?php echo htmlspecialchars($log['aktivitas']); ?></p>
                                <p class="text-xs text-gray-600 leading-relaxed"><?php echo htmlspecialchars($log['keterangan']); ?></p>
                                <div class="mt-2 text-xs font-semibold text-gray-400 font-mono">
                                    <?php echo formatTanggalIndo($log['created_at']); ?> · <?php echo ucfirst($log['user_role']); ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>

            <!-- Sidebar Actions -->
            <div class="space-y-6">
                
                <!-- Action Panel -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 sticky top-6">
                    <h3 class="text-base font-bold text-gray-800 mb-5 pb-3 border-b border-gray-100">Evaluasi Pengajuan</h3>
                    
                    <?php if ($pengajuan['status'] == 'pending'): ?>
                    <!-- Verifikasi -->

                    <?php if ($has_doc_issues): ?>
                    <!-- Doc Issues Warning in Sidebar -->
                    <div class="mb-4 p-3.5 rounded-xl bg-orange-50 border border-orange-200">
                        <p class="text-xs font-bold text-orange-800 mb-1">Perhatian: Dokumen Tidak Lengkap</p>
                        <p class="text-xs text-orange-600 leading-relaxed">
                            Terdapat <?php echo ($has_missing ? 'dokumen missing' : '') . ($has_missing && $has_failed ? ' dan ' : '') . ($has_failed ? 'dokumen gagal upload' : ''); ?>.
                            Pertimbangkan untuk menolak pengajuan ini.
                        </p>
                    </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-2 uppercase tracking-wide">Catatan Administrator</label>
                            <textarea name="catatan" rows="4" placeholder="Masukkan catatan opsional..."
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg text-sm bg-gray-50 focus:bg-white focus:ring-2 focus:ring-[#153B68] focus:border-transparent transition-all outline-none resize-none"><?php echo htmlspecialchars($prefill_rejection); ?></textarea>
                        </div>
                        <div class="flex flex-col space-y-3 pt-2">
                            <button type="submit" name="action" value="verifikasi"
                                    class="w-full bg-[#153B68] hover:bg-blue-900 text-white text-sm font-bold py-3.5 px-4 rounded-xl transition duration-300 flex items-center justify-center space-x-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                <span>Lanjut Verifikasi</span>
                            </button>
                            <button type="submit" name="action" value="tolak"
                                    onclick="return confirm('Apakah Anda yakin ingin menolak pengajuan ini?')"
                                    class="w-full <?php echo $has_doc_issues ? 'bg-red-600 hover:bg-red-700 text-white' : 'bg-red-50 hover:bg-red-100 text-red-600 border border-red-200'; ?> text-sm font-bold py-3.5 px-4 rounded-xl transition duration-300 flex items-center justify-center space-x-2">
                                <span>Tolak Pengajuan</span>
                            </button>
                        </div>
                    </form>
                    
                    <?php elseif ($pengajuan['status'] == 'diverifikasi'): ?>
                    <!-- Proses -->
                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-2 uppercase tracking-wide">Catatan Administrator</label>
                            <textarea name="catatan" rows="4" placeholder="Masukkan catatan opsional..." 
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg text-sm bg-gray-50 focus:bg-white focus:ring-2 focus:ring-[#153B68] focus:border-transparent transition-all outline-none resize-none"></textarea>
                        </div>
                        <button type="submit" name="action" value="proses" 
                                class="w-full bg-[#153B68] hover:bg-blue-900 text-white text-sm font-bold py-3.5 px-4 rounded-xl transition duration-300 flex items-center justify-center space-x-2">
                            <span>Lanjut Proses</span>
                        </button>
                    </form>
                    
                    <?php elseif ($pengajuan['status'] == 'diproses'): ?>
                    <!-- Selesai -->
                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-2 uppercase tracking-wide">Catatan Penyelesaian</label>
                            <textarea name="catatan" rows="4" placeholder="Masukkan keterangan tambahan jika ada..." 
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg text-sm bg-gray-50 focus:bg-white focus:ring-2 focus:ring-[#1F8942] focus:border-transparent transition-all outline-none resize-none"></textarea>
                        </div>
                        <button type="submit" name="action" value="selesai" 
                                class="w-full bg-[#1F8942] hover:bg-green-700 text-white text-sm font-bold py-3.5 px-4 rounded-xl transition duration-300 flex items-center justify-center space-x-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            <span>Tandai Selesai</span>
                        </button>
                    </form>
                    
                    <?php elseif ($pengajuan['status'] == 'selesai'): ?>
                    <div class="bg-green-50 border border-green-200 p-5 rounded-xl text-center">
                        <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        </div>
                        <p class="text-green-800 font-bold">Pengajuan Selesai</p>
                        <p class="text-green-600 text-sm mt-1">Sistem menandai proses telah rampung secara menyeluruh.</p>
                    </div>
                    
                    <?php elseif ($pengajuan['status'] == 'ditolak'): ?>
                    <div class="bg-red-50 border border-red-200 p-5 rounded-xl text-center">
                        <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </div>
                        <p class="text-red-800 font-bold">Pengajuan Ditolak</p>
                        <p class="text-red-600 text-sm mt-1">Pengajuan telah dibatalkan atau ditolak admin.</p>
                    </div>
                    <?php endif; ?>
                </div>

            </div>

        </div>

    </div>
    </div>
</div>

    <!-- Image Preview Modal -->
    <div id="imageModal" class="fixed inset-0 bg-black bg-opacity-75 hidden z-50 flex items-center justify-center">
        <div class="max-w-4xl max-h-full p-4">
            <div class="bg-white rounded-lg overflow-hidden">
                <div class="flex items-center justify-between p-4 border-b">
                    <h3 id="imageTitle" class="text-lg font-semibold"></h3>
                    <button onclick="closeImageModal()" class="text-gray-500 hover:text-gray-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <div class="p-4">
                    <img id="previewImage" src="" alt="" class="max-w-full max-h-96 mx-auto">
                </div>
            </div>
        </div>
    </div>

    <script>
        function openSidebar()  { document.getElementById('adminSidebar').classList.add('open'); document.getElementById('sidebarOverlay').classList.add('show'); }
        function closeSidebar() { document.getElementById('adminSidebar').classList.remove('open'); document.getElementById('sidebarOverlay').classList.remove('show'); }

        function previewImage(imagePath, fileName) {
            document.getElementById('imageTitle').textContent = fileName;
            document.getElementById('previewImage').src = imagePath;
            document.getElementById('imageModal').classList.remove('hidden');
        }

        function closeImageModal() {
            document.getElementById('imageModal').classList.add('hidden');
        }

        // Close modal when clicking outside
        document.getElementById('imageModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeImageModal();
            }
        });
    </script>

</body>
</html>
