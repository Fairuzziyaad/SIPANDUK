<?php
/**
 * SIPANDUK - Form Pengajuan Baru
 * Responsive Web Layout — iOS-Inspired Design
 */

require_once '../auth_check.php';
require_once '../config.php';
require_once '../upload_handler.php';

checkAuth('pemohon');

$user = getCurrentUser(true);
$conn = connectDatabase();

$error   = '';
$success = '';
$pending = 0;

// ─── STRICT Requirements Map: ONLY required documents ─────────────────────────
// All entries here are mandatory (Wajib). No optional documents included.
// Keys match file_<key> input name sent by the dynamic JS upload renderer.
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

// Proses form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $jenis_dokumen   = trim($_POST['jenis_dokumen'] ?? '');
    $jenis_pengajuan = trim($_POST['jenis_pengajuan'] ?? '');
    $nik             = trim($_POST['nik'] ?? '');
    $nama_lengkap    = trim($_POST['nama_lengkap'] ?? '');
    $tempat_lahir    = trim($_POST['tempat_lahir'] ?? '');
    $tanggal_lahir   = trim($_POST['tanggal_lahir'] ?? '');
    $jenis_kelamin   = trim($_POST['jenis_kelamin'] ?? '');
    $no_telepon      = trim($_POST['no_telepon'] ?? '');
    $alamat          = trim($_POST['alamat'] ?? '');
    $keterangan      = trim($_POST['keterangan'] ?? '');

    if (empty($jenis_dokumen) || empty($jenis_pengajuan) || empty($nik) ||
        empty($nama_lengkap) || empty($tempat_lahir) || empty($tanggal_lahir) ||
        empty($jenis_kelamin) || empty($no_telepon) || empty($alamat)) {
        $error = 'Semua field wajib diisi!';
    } elseif (strlen($nik) != 16 || !ctype_digit($nik)) {
        $error = 'NIK harus 16 digit angka!';
    } else {
        // ─── Backend: validate ALL required files exist BEFORE saving to DB ────
        $required_for_combo = $REQUIRED_MAP[$jenis_dokumen][$jenis_pengajuan] ?? [];
        $missing_required   = [];
        foreach ($required_for_combo as $req_type => $req_label) {
            $file_field = 'file_' . $req_type;
            if (!isset($_FILES[$file_field]) || $_FILES[$file_field]['error'] === UPLOAD_ERR_NO_FILE) {
                $missing_required[] = $req_label;
            }
        }
        if (!empty($missing_required)) {
            $error = 'Semua dokumen wajib harus diupload. Dokumen yang belum diupload: ' . implode(', ', $missing_required);
        }

        if (empty($error)) {
        $tanggal_str     = date('Ymd');
        $random          = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        $nomor_pengajuan = "PGJ-{$tanggal_str}-{$random}";

        $stmt = $conn->prepare("INSERT INTO pengajuan (nomor_pengajuan, jenis_dokumen, jenis_pengajuan, nik, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin, no_telepon, alamat, keterangan, status, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
        $stmt->bind_param("sssssssssssi",
            $nomor_pengajuan, $jenis_dokumen, $jenis_pengajuan,
            $nik, $nama_lengkap, $tempat_lahir, $tanggal_lahir,
            $jenis_kelamin, $no_telepon, $alamat, $keterangan, $user['id']
        );

        if ($stmt->execute()) {
            $pengajuan_id = $stmt->insert_id;
            $log = $conn->prepare("INSERT INTO log_aktivitas (pengajuan_id, aktivitas, keterangan, status_baru, user_role) VALUES (?, 'Pengajuan Dibuat', 'Pengajuan baru dibuat oleh pemohon', 'pending', 'pemohon')");
            $log->bind_param("i", $pengajuan_id);
            $log->execute();

            // $REQUIRED_MAP is defined at global scope above the POST block

            // All uploaded field → jenis_dokumen mapping (same as before)
            $file_fields_mapping = [
                'file_ktp_pemohon'=>'ktp_pemohon','file_kk_lama'=>'kk_lama','file_akta_perkawinan'=>'akta_perkawinan',
                'file_surat_kehilangan'=>'surat_kehilangan','file_kk'=>'kk','file_ktp_lama'=>'ktp_lama',
                'file_surat_pindah'=>'surat_pindah','file_akta_terkait'=>'akta_terkait','file_ktp_rusak'=>'ktp_rusak',
                'file_surat_kehilangan_ktp'=>'surat_kehilangan_ktp','file_akta_kelahiran'=>'akta_kelahiran',
                'file_kk_orang_tua'=>'kk_orang_tua','file_ktp_orang_tua'=>'ktp_orang_tua','file_berita_acara'=>'berita_acara',
                'file_sptjm'=>'sptjm','file_ktp_saksi'=>'ktp_saksi','file_surat_kematian'=>'surat_kematian',
                'file_kk_almarhum'=>'kk_almarhum','file_ktp_almarhum'=>'ktp_almarhum','file_paspor'=>'paspor',
                'file_surat_nikah'=>'surat_nikah','file_pasfoto'=>'pasfoto','file_ktp_suami'=>'ktp_suami',
                'file_ktp_istri'=>'ktp_istri','file_kk_suami'=>'kk_suami','file_kk_istri'=>'kk_istri',
                'file_akta_cerai_kematian'=>'akta_cerai_kematian','file_putusan_pengadilan'=>'putusan_pengadilan',
                'file_akta_perkawinan_cerai'=>'akta_perkawinan_cerai','file_ktp_suami_cerai'=>'ktp_suami_cerai',
                'file_ktp_istri_cerai'=>'ktp_istri_cerai','file_kk_suami_cerai'=>'kk_suami_cerai',
                'file_kk_istri_cerai'=>'kk_istri_cerai','file_utama_1'=>'dokumen_utama',
                'file_pendukung_1'=>'dokumen_pendukung','file_tambahan_1'=>'dokumen_tambahan','file_lainnya_1'=>'dokumen_lainnya'
            ];

            // Track which jenis_dokumen have been successfully uploaded
            $uploaded_types = [];
            $upload_messages = [];

            foreach ($file_fields_mapping as $field => $type) {
                if (isset($_FILES[$field])) {
                    $file = $_FILES[$field];
                    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
                        // Not submitted — will handle via missing check below
                        continue;
                    }
                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        // Upload error (e.g., too large, partial, no tmp dir)
                        $err_msgs = [
                            UPLOAD_ERR_INI_SIZE   => 'File melebihi batas ukuran server',
                            UPLOAD_ERR_FORM_SIZE  => 'File melebihi batas ukuran form',
                            UPLOAD_ERR_PARTIAL    => 'File hanya terupload sebagian',
                            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara tidak ditemukan',
                            UPLOAD_ERR_CANT_WRITE => 'Gagal menyimpan file ke disk',
                            UPLOAD_ERR_EXTENSION  => 'Upload dihentikan oleh ekstensi PHP',
                        ];
                        $err_detail = $err_msgs[$file['error']] ?? 'Error tidak diketahui (kode ' . $file['error'] . ')';
                        // Insert FAILED placeholder
                        $ph_conn = connectDatabase();
                        $ph_stmt = $ph_conn->prepare("INSERT INTO dokumen_upload (pengajuan_id, jenis_dokumen, nama_file, path_file, ukuran_file) VALUES (?, ?, ?, '', 0)");
                        $failed_name = '[FAILED: ' . $err_detail . ']';
                        $ph_stmt->bind_param('iss', $pengajuan_id, $type, $failed_name);
                        $ph_stmt->execute();
                        $ph_stmt->close();
                        closeDatabase($ph_conn);
                        $uploaded_types[] = $type; // counted as "handled"
                        $upload_messages[] = 'Gagal: ' . ucfirst(str_replace('_',' ',$type)) . ' — ' . $err_detail;
                        continue;
                    }
                    // Normal upload
                    $r = uploadDokumen($file, $pengajuan_id, $type);
                    if ($r['success']) {
                        $uploaded_types[] = $type;
                        $upload_messages[] = 'Berhasil: ' . ucfirst(str_replace('_',' ',$type));
                    } else {
                        // Insert FAILED placeholder
                        $ph_conn = connectDatabase();
                        $ph_stmt = $ph_conn->prepare("INSERT INTO dokumen_upload (pengajuan_id, jenis_dokumen, nama_file, path_file, ukuran_file) VALUES (?, ?, ?, '', 0)");
                        $failed_name = '[FAILED: ' . $r['message'] . ']';
                        $ph_stmt->bind_param('iss', $pengajuan_id, $type, $failed_name);
                        $ph_stmt->execute();
                        $ph_stmt->close();
                        closeDatabase($ph_conn);
                        $uploaded_types[] = $type;
                        $upload_messages[] = 'Gagal: ' . ucfirst(str_replace('_',' ',$type)) . ' — ' . $r['message'];
                    }
                }
            }

            // ─── Insert MISSING placeholders for required docs not submitted ─────
            $required_for_combo_inner = $REQUIRED_MAP[$jenis_dokumen][$jenis_pengajuan] ?? [];
            foreach ($required_for_combo_inner as $req_type => $req_label) {
                if (!in_array($req_type, $uploaded_types)) {
                    $ph_conn = connectDatabase();
                    $ph_stmt = $ph_conn->prepare("INSERT INTO dokumen_upload (pengajuan_id, jenis_dokumen, nama_file, path_file, ukuran_file) VALUES (?, ?, '[MISSING]', '', 0)");
                    $ph_stmt->bind_param('is', $pengajuan_id, $req_type);
                    $ph_stmt->execute();
                    $ph_stmt->close();
                    closeDatabase($ph_conn);
                }
            }

            $upload_info = !empty($upload_messages) ? '<br><br><strong>Status Upload:</strong><br>' . implode('<br>', $upload_messages) : '';
            $success = "Pengajuan berhasil dibuat dengan nomor: <strong>{$nomor_pengajuan}</strong>{$upload_info}";
            $_POST = [];
        } else {
            $error = 'Gagal membuat pengajuan: ' . $conn->error;
        }
        $stmt->close();
        } // end if (empty($error)) — required-file validation passed
    }
}

closeDatabase($conn);

$active_page = 'pengajuan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Buat Pengajuan — SIPANDUK</title>
  <meta name="description" content="Ajukan permohonan dokumen kependudukan baru melalui SIPANDUK secara online.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/web.css">
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body>
<div class="site-layout">

  <?php require_once '../assets/sidebar_nav.php'; ?>

  <div class="main-wrap">
    <header class="top-header">
      <button class="mobile-menu-btn" onclick="openSidebar()" aria-label="Buka menu">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div class="top-header-title">Buat Pengajuan Baru</div>
    </header>

    <main class="page-content">

      <div class="page-header">
        <h1 class="page-title">Form Pengajuan Dokumen</h1>
        <p class="page-subtitle">Isi formulir dengan lengkap dan pastikan data sesuai dokumen resmi Anda.</p>
      </div>

      <?php if ($success): ?>
      <div class="alert alert-success mb-6" id="success-alert">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <div>
          <?= $success ?>
          <div style="margin-top:10px;">
            <a href="riwayat_pengajuan.php" class="btn btn-success btn-sm" id="btn-lihat-status">Lihat Status Pengajuan →</a>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($error): ?>
      <div class="alert alert-error mb-6" id="error-alert">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data" id="pengajuan-form">

        <div style="display:grid; grid-template-columns: 1fr 320px; gap:24px; align-items:start;" id="form-layout">

          <!-- Left: Main form -->
          <div style="display:flex;flex-direction:column;gap:20px;">

            <!-- Section 1: Jenis Dokumen -->
            <div class="form-section" id="section-jenis">
              <div class="form-section-header">
                <div style="width:26px;height:26px;background:var(--blue-light);border-radius:7px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--blue)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/></svg>
                </div>
                <div class="form-section-title">Jenis Dokumen yang Diajukan</div>
              </div>
              <div class="form-section-body">

                <!-- Document type visual selector -->
                <div class="doc-type-grid" id="doc-type-grid">
                  <?php
                  $docTypes = [
                    'ktp'           => ['KTP Elektronik',   'credit-card', 'var(--blue)',   'var(--blue-light)'],
                    'kk'            => ['Kartu Keluarga',   'users',       'var(--green)',  'var(--green-light)'],
                    'akta_kelahiran'=> ['Akta Kelahiran',   'file-text',   'var(--yellow)', 'var(--yellow-light)'],
                    'akta_kematian' => ['Akta Kematian',    'file-x',      'var(--red)',    'var(--red-light)'],
                    'akta_nikah'    => ['Akta Nikah',       'heart',       'var(--purple)', 'var(--purple-light)'],
                    'akta_cerai'    => ['Akta Cerai',       'heart-crack', '#d97706',       '#FEF3C7'],
                  ];
                  foreach ($docTypes as $val => [$label, $icon, $color, $bg]):
                  ?>
                  <div class="doc-type-card" id="doc-card-<?= $val ?>" onclick="selectDocType('<?= $val ?>')">
                    <div class="icon" style="background:<?= $bg ?>;">
                      <i data-lucide="<?= $icon ?>" style="color:<?= $color ?>;"></i>
                    </div>
                    <div class="label"><?= $label ?></div>
                  </div>
                  <?php endforeach; ?>
                </div>

                <input type="hidden" name="jenis_dokumen" id="jenis_dokumen" required>

                <div class="form-grid mt-4">
                  <div class="form-group">
                    <label class="form-label" for="jenis_pengajuan">Jenis Pengajuan <span class="required">*</span></label>
                    <select id="jenis_pengajuan" name="jenis_pengajuan" class="form-control" required>
                      <option value="">-- Pilih Jenis --</option>
                      <option value="baru">Baru</option>
                      <option value="perbarui">Perbarui / Perpanjang</option>
                      <option value="hilang">Hilang / Rusak</option>
                    </select>
                  </div>
                </div>

                <!-- Dynamic Requirements Panel -->
                <div id="req-panel" style="display:none;margin-top:16px;border-radius:12px;border:1.5px solid var(--blue-light, #DBEAFE);background:#F0F7FF;overflow:hidden;">
                  <div style="padding:12px 16px;border-bottom:1px solid var(--blue-light, #DBEAFE);display:flex;align-items:center;justify-content:space-between;">
                    <span style="font-size:13px;font-weight:700;color:var(--blue, #153B68);">Persyaratan Dokumen</span>
                    <span id="req-summary-badge" style="font-size:11px;font-weight:700;background:var(--blue, #153B68);color:#fff;padding:2px 10px;border-radius:20px;letter-spacing:.04em;"></span>
                  </div>
                  <div id="req-list" style="padding:12px 16px;display:flex;flex-direction:column;gap:8px;"></div>
                </div>

              </div>
            </div>

            <!-- Section 2: Data Pemohon -->
            <div class="form-section" id="section-pemohon">
              <div class="form-section-header">
                <div style="width:26px;height:26px;background:var(--green-light);border-radius:7px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--green)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </div>
                <div class="form-section-title">Data Pemohon</div>
              </div>
              <div class="form-section-body">
                <div class="form-grid">
                  <div class="form-group form-full">
                    <label class="form-label" for="nik">NIK (Nomor Induk Kependudukan) <span class="required">*</span></label>
                    <input type="text" id="nik" name="nik" maxlength="16" pattern="[0-9]{16}" required
                           class="form-control" placeholder="Masukkan 16 digit NIK"
                           value="<?= htmlspecialchars($_POST['nik'] ?? $user['nik'] ?? '') ?>">
                    <div class="form-hint">NIK terdiri dari 16 digit angka sesuai KTP</div>
                  </div>

                  <div class="form-group">
                    <label class="form-label" for="nama_lengkap">Nama Lengkap <span class="required">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" required
                           class="form-control" placeholder="Sesuai KTP"
                           value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? $user['nama_lengkap'] ?? '') ?>">
                  </div>

                  <div class="form-group">
                    <label class="form-label" for="no_telepon">No. Telepon / HP <span class="required">*</span></label>
                    <input type="tel" id="no_telepon" name="no_telepon" required
                           class="form-control" placeholder="08xx-xxxx-xxxx"
                           value="<?= htmlspecialchars($_POST['no_telepon'] ?? $user['no_telepon'] ?? '') ?>">
                  </div>

                  <div class="form-group">
                    <label class="form-label" for="tempat_lahir">Tempat Lahir <span class="required">*</span></label>
                    <input type="text" id="tempat_lahir" name="tempat_lahir" required
                           class="form-control" placeholder="Kota/Kabupaten"
                           value="<?= htmlspecialchars($_POST['tempat_lahir'] ?? '') ?>">
                  </div>

                  <div class="form-group">
                    <label class="form-label" for="tanggal_lahir">Tanggal Lahir <span class="required">*</span></label>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" required
                           class="form-control"
                           value="<?= htmlspecialchars($_POST['tanggal_lahir'] ?? '') ?>">
                  </div>

                  <div class="form-group">
                    <label class="form-label" for="jenis_kelamin">Jenis Kelamin <span class="required">*</span></label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required class="form-control">
                      <option value="">-- Pilih --</option>
                      <option value="L" <?= ($_POST['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                      <option value="P" <?= ($_POST['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                  </div>

                  <div class="form-group form-full">
                    <label class="form-label" for="alamat">Alamat Lengkap (sesuai KTP) <span class="required">*</span></label>
                    <textarea id="alamat" name="alamat" rows="3" required
                              class="form-control" placeholder="Jalan, RT/RW, Kel/Desa, Kecamatan, Kota/Kab, Provinsi"><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
                  </div>

                  <div class="form-group form-full">
                    <label class="form-label" for="keterangan">Keterangan Tambahan <span style="font-size:10px;color:var(--text-faint);font-weight:400;text-transform:none;">(opsional)</span></label>
                    <textarea id="keterangan" name="keterangan" rows="2"
                              class="form-control" placeholder="Informasi tambahan yang perlu diketahui petugas..."><?= htmlspecialchars($_POST['keterangan'] ?? '') ?></textarea>
                  </div>
                </div>
              </div>
            </div>

            <!-- Section 3: Upload Dokumen (Dynamic) -->
            <div class="form-section" id="section-upload">
              <div class="form-section-header">
                <div style="width:26px;height:26px;background:var(--yellow-light);border-radius:7px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--yellow)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                </div>
                <div class="form-section-title">Upload Dokumen</div>
              </div>
              <div class="form-section-body">

                <div class="info-banner info-banner-blue mb-4" id="upload-info-banner" style="display:none;">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                  <div>
                    Semua dokumen di bawah ini <strong>wajib diupload</strong> sebelum pengajuan dapat diproses.<br>
                    <strong>Format: JPG, PNG, PDF</strong> | Maksimal <strong>2 MB</strong> per file.
                  </div>
                </div>

                <!-- Upload error alert -->
                <div id="upload-error-alert" style="display:none;margin-bottom:12px;padding:12px 16px;background:#FEE2E2;border:1.5px solid #FECACA;border-radius:10px;color:#991B1B;font-size:13px;font-weight:600;">
                  Semua dokumen wajib harus diupload sebelum pengajuan dapat dikirim.
                </div>

                <!-- Dynamic placeholder: select document type first -->
                <div id="upload-placeholder" style="text-align:center;padding:32px 20px;background:#F9FAFB;border-radius:12px;border:1.5px dashed #D1D5DB;color:#9CA3AF;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 10px;display:block;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                  <div style="font-size:13px;font-weight:600;">Pilih Jenis Dokumen dan Jenis Pengajuan</div>
                  <div style="font-size:12px;margin-top:4px;">Dokumen yang harus diupload akan muncul di sini secara otomatis</div>
                </div>

                <!-- Dynamic upload fields rendered by JS -->
                <div id="upload-fields-container" style="display:none;display:flex;flex-direction:column;gap:14px;"></div>

              </div>
            </div>

            <!-- Submit -->
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
              <a href="dashboard.php" class="btn btn-outline" id="btn-batal">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                Kembali
              </a>
              <button type="submit" id="btn-submit" class="btn btn-success btn-lg" style="font-size:15px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                Ajukan Permohonan
              </button>
            </div>

          </div><!-- /left -->

          <!-- Right: Checklist sidebar -->
          <div style="display:flex;flex-direction:column;gap:16px;position:sticky;top:80px;" id="form-sidebar">

            <!-- Progress tracker -->
            <div class="card" id="progress-card">
              <div class="card-header"><div class="card-title">Kelengkapan Form</div></div>
              <div class="card-body" style="display:flex;flex-direction:column;gap:10px;">
                <div style="display:flex;justify-content:space-between;align-items:center;font-size:13px;">
                  <span style="color:var(--text-muted);">Progress</span>
                  <span id="progress-pct" style="font-weight:700;color:var(--blue);">0%</span>
                </div>
                <div class="progress-bar" style="height:8px;">
                  <div class="progress-fill" id="progress-fill" style="width:0%;background:var(--blue);"></div>
                </div>
                <div style="display:flex;flex-direction:column;gap:6px;margin-top:4px;" id="checklist">
                  <?php
                  $checks = [
                    'jenis_dokumen'  => 'Jenis dokumen dipilih',
                    'jenis_pengajuan'=> 'Jenis pengajuan dipilih',
                    'nik'            => 'NIK diisi (16 digit)',
                    'nama_lengkap'   => 'Nama lengkap diisi',
                    'tempat_lahir'   => 'Tempat lahir diisi',
                    'tanggal_lahir'  => 'Tanggal lahir dipilih',
                    'jenis_kelamin'  => 'Jenis kelamin dipilih',
                    'no_telepon'     => 'No. telepon diisi',
                    'alamat'         => 'Alamat lengkap diisi',
                  ];
                  foreach ($checks as $id => $label):
                  ?>
                  <div class="check-item" id="check-<?= $id ?>" style="display:flex;align-items:center;gap:8px;font-size:12px;color:var(--text-muted);">
                    <div class="check-dot" style="width:16px;height:16px;border-radius:50%;background:var(--border);flex-shrink:0;display:flex;align-items:center;justify-content:center;transition:all 0.2s;">
                    </div>
                    <?= $label ?>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>

            <!-- Requirements sidebar card -->
            <div class="card" id="req-sidebar-card" style="display:none;">
              <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;">
                <div class="card-title">Persyaratan Wajib</div>
                <span id="req-missing-count" style="font-size:11px;font-weight:700;background:var(--red,#dc2626);color:#fff;padding:2px 10px;border-radius:20px;">0</span>
              </div>
              <div class="card-body" id="req-sidebar-list" style="display:flex;flex-direction:column;gap:6px;padding-top:4px;"></div>
            </div>

            <!-- Important info -->
            <div class="card" id="info-sidebar-card">
              <div class="card-header"><div class="card-title">Informasi Penting</div></div>
              <div class="card-body" style="font-size:13px;color:var(--text-muted);line-height:1.7;display:flex;flex-direction:column;gap:8px;">
                <div>✅ Pastikan data sesuai dokumen asli</div>
                <div>⏱ Proses verifikasi <strong style="color:var(--text-base);">1–3 hari kerja</strong></div>
                <div>📧 Notifikasi akan dikirim ke email Anda</div>
                <div>📋 Simpan nomor pengajuan untuk tracking</div>
                <div>📞 Bantuan: <strong style="color:var(--blue);">(021) 1500-148</strong></div>
              </div>
            </div>

          </div><!-- /right sidebar -->

        </div>
      </form>

    </main>
  </div>
</div>

<style>
@media (max-width: 1100px) {
  #form-layout { grid-template-columns: 1fr !important; }
  #form-sidebar { position: static !important; }
}
.check-item.done { color: var(--green) !important; }
.check-item.done .check-dot { background: var(--green) !important; }

/* ─── Dynamic upload card ─── */
.dyn-upload-card {
  background: #FFFFFF;
  border: 1.5px solid #E5E7EB;
  border-radius: 12px;
  overflow: hidden;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.dyn-upload-card.has-file {
  border-color: var(--green, #1F8942);
  box-shadow: 0 0 0 3px rgba(31,137,66,0.08);
}
.dyn-upload-card.missing {
  border-color: #FCA5A5;
  box-shadow: 0 0 0 3px rgba(220,38,38,0.06);
}
.dyn-upload-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 11px 14px 10px;
  border-bottom: 1px solid #F3F4F6;
  background: #FAFAFA;
}
.dyn-upload-name {
  font-size: 13px;
  font-weight: 700;
  color: #1C1C1E;
  flex: 1;
  min-width: 0;
  padding-right: 8px;
}
.dyn-badge-wajib {
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.07em;
  text-transform: uppercase;
  padding: 2px 9px;
  border-radius: 20px;
  background: #FEE2E2;
  color: #991B1B;
  flex-shrink: 0;
}
.dyn-badge-wajib.uploaded {
  background: #DCFCE7;
  color: #166534;
}
.dyn-upload-body {
  padding: 12px 14px;
}
.dyn-upload-zone {
  position: relative;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  border: 1.5px dashed #D1D5DB;
  border-radius: 8px;
  cursor: pointer;
  transition: border-color 0.2s, background 0.2s;
  background: #F9FAFB;
}
.dyn-upload-zone:hover {
  border-color: var(--blue, #153B68);
  background: #EFF6FF;
}
.dyn-upload-zone input[type="file"] {
  position: absolute;
  inset: 0;
  opacity: 0;
  cursor: pointer;
  width: 100%;
  height: 100%;
}
.dyn-upload-zone-icon {
  flex-shrink: 0;
  color: #9CA3AF;
}
.dyn-upload-zone-text {
  font-size: 12.5px;
  color: #6B7280;
  font-weight: 500;
  transition: color 0.2s;
}
.dyn-upload-zone-text.selected {
  color: var(--green, #1F8942);
  font-weight: 600;
}
</style>

<script>
lucide.createIcons();

// ─── Requirements map from PHP (single source of truth) ─────────────────────
// Value is a plain string label (all required — no optional docs)
const REQUIREMENTS_MAP = <?php echo json_encode($REQUIRED_MAP, JSON_UNESCAPED_UNICODE); ?>;

// ─── Upload SVG icon string ───────────────────────────────────────────────────
const UPLOAD_ICON_SVG = `<svg class="dyn-upload-zone-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>`;
const CHECK_ICON_SVG  = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1F8942" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>`;

// ─── Render dynamic upload fields ────────────────────────────────────────────
function renderUploadFields() {
  const jenisDok = document.getElementById('jenis_dokumen').value;
  const jenisPgj = document.getElementById('jenis_pengajuan').value;
  const container   = document.getElementById('upload-fields-container');
  const placeholder = document.getElementById('upload-placeholder');
  const infoBanner  = document.getElementById('upload-info-banner');
  const errorAlert  = document.getElementById('upload-error-alert');

  // Reset error
  errorAlert.style.display = 'none';

  if (!jenisDok || !jenisPgj) {
    container.innerHTML = '';
    container.style.display = 'none';
    placeholder.style.display = 'block';
    infoBanner.style.display  = 'none';
    updateSidebarRequirements();
    return;
  }

  const docs = (REQUIREMENTS_MAP[jenisDok] || {})[jenisPgj] || {};
  const keys = Object.keys(docs);

  if (keys.length === 0) {
    container.innerHTML = '<div style="text-align:center;padding:24px;color:#6B7280;font-size:13px;">Tidak ada dokumen yang dipersyaratkan untuk kombinasi ini.</div>';
    container.style.display = 'flex';
    placeholder.style.display = 'none';
    infoBanner.style.display  = 'block';
    updateSidebarRequirements();
    return;
  }

  placeholder.style.display = 'none';
  infoBanner.style.display  = 'block';

  container.innerHTML = keys.map(key => {
    const label    = docs[key];
    const inputId  = 'dyn_file_' + key;
    const inputName = 'file_' + key;
    return `
      <div class="dyn-upload-card" id="dyn-card-${key}">
        <div class="dyn-upload-header">
          <div class="dyn-upload-name">${label}</div>
          <span class="dyn-badge-wajib" id="dyn-badge-${key}">Wajib</span>
        </div>
        <div class="dyn-upload-body">
          <div class="dyn-upload-zone" id="dyn-zone-${key}">
            <input type="file" name="${inputName}" id="${inputId}" accept=".jpg,.jpeg,.png,.pdf"
              onchange="onDynFileChange('${key}', this)">
            ${UPLOAD_ICON_SVG}
            <div class="dyn-upload-zone-text" id="dyn-text-${key}">Klik untuk upload file — JPG, PNG, PDF maks. 2 MB</div>
          </div>
        </div>
      </div>`;
  }).join('');

  container.style.display = 'flex';
  container.style.flexDirection = 'column';
  container.style.gap = '14px';

  updateSidebarRequirements();
}

// ─── Handle file selection on dynamic inputs ─────────────────────────────────
function onDynFileChange(key, input) {
  const card   = document.getElementById('dyn-card-' + key);
  const badge  = document.getElementById('dyn-badge-' + key);
  const zone   = document.getElementById('dyn-zone-' + key);
  const textEl = document.getElementById('dyn-text-' + key);

  if (input.files && input.files.length > 0) {
    const fname = input.files[0].name;
    textEl.textContent = fname;
    textEl.classList.add('selected');
    card.classList.add('has-file');
    card.classList.remove('missing');
    badge.textContent = 'Terupload';
    badge.classList.add('uploaded');
    zone.style.borderColor = 'var(--green, #1F8942)';
    zone.style.background  = '#F0FDF4';
  } else {
    textEl.textContent = 'Klik untuk upload file — JPG, PNG, PDF maks. 2 MB';
    textEl.classList.remove('selected');
    card.classList.remove('has-file');
    badge.textContent = 'Wajib';
    badge.classList.remove('uploaded');
    zone.style.borderColor = '';
    zone.style.background  = '';
  }
  // Hide error alert when user is fixing
  document.getElementById('upload-error-alert').style.display = 'none';
  updateSidebarRequirements();
}

// ─── Sidebar requirements tracker ────────────────────────────────────────────
function updateSidebarRequirements() {
  const jenisDok = document.getElementById('jenis_dokumen').value;
  const jenisPgj = document.getElementById('jenis_pengajuan').value;
  const sbCard   = document.getElementById('req-sidebar-card');
  const sbList   = document.getElementById('req-sidebar-list');
  const sbCount  = document.getElementById('req-missing-count');

  if (!jenisDok || !jenisPgj) {
    sbCard.style.display = 'none';
    return;
  }

  const docs = (REQUIREMENTS_MAP[jenisDok] || {})[jenisPgj] || {};
  const keys = Object.keys(docs);

  if (keys.length === 0) {
    sbCard.style.display = 'none';
    return;
  }

  let missingCount = 0;
  sbList.innerHTML = keys.map(key => {
    const label     = docs[key];
    const fileInput = document.querySelector(`input[name="file_${key}"]`);
    const uploaded  = fileInput && fileInput.files && fileInput.files.length > 0;
    if (!uploaded) missingCount++;
    const dotColor = uploaded ? '#1F8942' : '#dc2626';
    const dotTitle = uploaded ? 'Sudah diupload' : 'Belum diupload';
    return `<div style="display:flex;align-items:center;gap:8px;font-size:12px;color:var(--text-muted);">
      <div title="${dotTitle}" style="width:8px;height:8px;border-radius:50%;background:${dotColor};flex-shrink:0;"></div>
      ${label}
    </div>`;
  }).join('');

  sbCount.textContent = missingCount;
  sbCount.style.background = missingCount > 0 ? '#dc2626' : '#1F8942';
  sbCard.style.display = 'block';
}

// ─── Doc type card selection ───────────────────────────────────────────────────
function selectDocType(type) {
  document.getElementById('jenis_dokumen').value = type;
  document.querySelectorAll('.doc-type-card').forEach(c => c.classList.remove('selected'));
  const card = document.getElementById('doc-card-' + type);
  if (card) card.classList.add('selected');
  renderUploadFields();
  updateProgress();
}

// ─── Jenis Pengajuan dropdown change ─────────────────────────────────────────
document.getElementById('jenis_pengajuan').addEventListener('change', function() {
  renderUploadFields();
  updateProgress();
});

// ─── Form submit: block if ANY required file is missing ──────────────────────
document.getElementById('pengajuan-form').addEventListener('submit', function(e) {
  const jenisDok = document.getElementById('jenis_dokumen').value;
  const jenisPgj = document.getElementById('jenis_pengajuan').value;

  if (!jenisDok || !jenisPgj) return; // Let PHP handle missing fields

  const docs    = (REQUIREMENTS_MAP[jenisDok] || {})[jenisPgj] || {};
  const keys    = Object.keys(docs);
  const missing = [];

  keys.forEach(key => {
    const fileInput = document.querySelector(`input[name="file_${key}"]`);
    if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
      missing.push(docs[key]);
      // Highlight missing card
      const card = document.getElementById('dyn-card-' + key);
      if (card) {
        card.classList.add('missing');
        card.classList.remove('has-file');
        const zone = document.getElementById('dyn-zone-' + key);
        if (zone) { zone.style.borderColor = '#EF4444'; zone.style.background = '#FEF2F2'; }
      }
    }
  });

  if (missing.length > 0) {
    e.preventDefault();
    const alertEl = document.getElementById('upload-error-alert');
    alertEl.textContent = 'Semua dokumen wajib harus diupload. Dokumen yang belum diupload: ' + missing.join(', ');
    alertEl.style.display = 'block';
    // Scroll to upload section
    document.getElementById('section-upload').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
});

// ─── Progress tracker ───────────────────────────────────────────────────────
const checkFields = ['jenis_dokumen','jenis_pengajuan','nik','nama_lengkap','tempat_lahir','tanggal_lahir','jenis_kelamin','no_telepon','alamat'];

function updateProgress() {
  let done = 0;
  checkFields.forEach(id => {
    const el      = document.getElementById(id) || document.querySelector('[name="' + id + '"]');
    const checkEl = document.getElementById('check-' + id);
    const filled  = el && el.value.trim().length > 0 && (id !== 'nik' || el.value.trim().length === 16);
    if (filled) {
      done++;
      checkEl?.classList.add('done');
      if (checkEl) checkEl.querySelector('.check-dot').innerHTML = '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
    } else {
      checkEl?.classList.remove('done');
      if (checkEl) checkEl.querySelector('.check-dot').innerHTML = '';
    }
  });
  const pct = Math.round((done / checkFields.length) * 100);
  document.getElementById('progress-pct').textContent = pct + '%';
  document.getElementById('progress-fill').style.width = pct + '%';
  document.getElementById('progress-fill').style.background = pct === 100 ? 'var(--green)' : 'var(--blue)';
}

checkFields.forEach(id => {
  const el = document.getElementById(id) || document.querySelector('[name="' + id + '"]');
  if (el) el.addEventListener('input', updateProgress);
  if (el) el.addEventListener('change', updateProgress);
});

updateProgress();
</script>
</body>
</html>
