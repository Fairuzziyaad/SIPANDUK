<?php
/**
 * SIPANDUK - Detail Pengajuan (Pemohon)
 * Responsive Web Layout — iOS-Inspired Design
 */

require_once '../auth_check.php';
require_once '../config.php';

checkAuth('pemohon');

$user = getCurrentUser(true);
$conn = connectDatabase();

$pengajuan_id = $_GET['id'] ?? 0;
$pengajuan = null;
$pending = 0;

if ($user && $pengajuan_id) {
    $stmt = $conn->prepare("SELECT * FROM pengajuan WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $pengajuan_id, $user['id']);
    $stmt->execute();
    $pengajuan = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$pengajuan && !empty($user['nik'])) {
        $stmt = $conn->prepare("SELECT * FROM pengajuan WHERE id = ? AND nik = ?");
        $stmt->bind_param("is", $pengajuan_id, $user['nik']);
        $stmt->execute();
        $pengajuan = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

if (!$pengajuan) {
    header('Location: riwayat_pengajuan.php');
    exit();
}

// Ambil log aktivitas
$log_stmt = $conn->prepare("SELECT * FROM log_aktivitas WHERE pengajuan_id = ? ORDER BY created_at ASC");
$log_stmt->bind_param("i", $pengajuan_id);
$log_stmt->execute();
$log_list = $log_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$log_stmt->close();

closeDatabase($conn);

function formatJenisDokumen($j) {
    $f = ['ktp'=>'KTP Elektronik','kk'=>'Kartu Keluarga','akta_kelahiran'=>'Akta Kelahiran','akta_kematian'=>'Akta Kematian','akta_nikah'=>'Akta Nikah','akta_cerai'=>'Akta Cerai'];
    return $f[$j] ?? $j;
}
function getDocIcon($j) {
    $i = ['ktp'=>'credit-card','kk'=>'users','akta_kelahiran'=>'file-text','akta_kematian'=>'file-x','akta_nikah'=>'heart','akta_cerai'=>'heart-crack'];
    return $i[$j] ?? 'file';
}

// --- Status metadata ---
$statusMeta = [
    'pending'      => ['badge-pending',  'Setuju',       '#6B7280', '#F3F4F6'], // gray for initial state
    'diverifikasi' => ['badge-verified', 'Verifikasi',   'var(--blue)',   'var(--blue-light)'], // blue
    'diproses'     => ['badge-process',  'Proses',       'var(--yellow)', 'var(--yellow-light)'], // yellow/orange
    'selesai'      => ['badge-done',     'Selesai',      'var(--green)',  'var(--green-light)'], // green
    'ditolak'      => ['badge-rejected', 'Ditolak',      'var(--red)',    'var(--red-light)'], // red
];
$curr = $statusMeta[$pengajuan['status']] ?? $statusMeta['pending'];
[$cls, $label, $color, $bg] = $curr;

$isRejected = $pengajuan['status'] === 'ditolak';

/*
 * Step indicator logic:
 * Steps: diverifikasi → diproses → selesai
 * Map each status to an integer index (0-based)
 */
$stepOrder = ['diverifikasi' => 0, 'diproses' => 1, 'selesai' => 2];
$currentStep = $stepOrder[$pengajuan['status']] ?? -1;

$steps = [
    ['key' => 'diverifikasi', 'label' => 'Verifikasi',  'short' => '1'],
    ['key' => 'diproses',     'label' => 'Proses',      'short' => '2'],
    ['key' => 'selesai',      'label' => 'Selesai',     'short' => '3'],
];

$active_page = 'riwayat';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detail Pengajuan — SIPANDUK</title>
  <meta name="description" content="Detail dan riwayat proses pengajuan dokumen kependudukan di SIPANDUK.">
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
      <div class="top-header-breadcrumb">
        <a href="riwayat_pengajuan.php" style="color:var(--blue);font-weight:600;">Status Pengajuan</a>
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
        Detail
      </div>
    </header>

    <main class="page-content">

      <!-- Page Header -->
      <div class="page-header" style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;">
        <div>
          <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
            <div style="width:48px;height:48px;background:<?= $bg ?>;border-radius:14px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
              <i data-lucide="<?= getDocIcon($pengajuan['jenis_dokumen']) ?>" style="width:24px;height:24px;color:<?= $color ?>;"></i>
            </div>
            <div>
              <h1 class="page-title" style="font-size:22px;"><?= formatJenisDokumen($pengajuan['jenis_dokumen']) ?></h1>
              <div style="display:flex;align-items:center;gap:8px;margin-top:2px;">
                <span style="font-family:monospace;font-size:12px;color:var(--text-muted);"><?= htmlspecialchars($pengajuan['nomor_pengajuan']) ?></span>
                <span style="color:var(--border);font-size:12px;">•</span>
                <span style="font-size:12px;color:var(--text-muted);"><?= date('d M Y', strtotime($pengajuan['tanggal_pengajuan'])) ?></span>
              </div>
            </div>
          </div>
        </div>
        <div>
          <span class="badge" style="background:<?= $bg ?>;color:<?= $color ?>;border:1px solid <?= $color ?>33;font-size:13px;padding:6px 14px;border-radius:20px;font-weight:600;">
            <?= $label ?>
          </span>
        </div>
      </div>

      <?php if ($isRejected): ?>
      <!-- ═══ REJECTION DISPLAY ═══ -->
      <div class="card mb-6" style="border: 1.5px solid var(--red-light); overflow: hidden;">
        <div class="card-header" style="background: #FEF2F2; padding: 16px 20px; border-bottom: 1px solid var(--red-light); display: flex; align-items: center; gap: 12px;">
          <div style="width: 32px; height: 32px; background: var(--red); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </div>
          <div>
            <div style="font-size: 13px; color: var(--red); font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Status</div>
            <div style="font-size: 18px; font-weight: 700; color: #7F1D1D;">Ditolak</div>
          </div>
        </div>
        <div class="card-body" style="padding: 20px;">
          <div style="font-size: 14px; font-weight: 600; color: var(--text-main); margin-bottom: 8px;">Alasan Penolakan:</div>
          <div style="background: white; border: 1px solid var(--border); border-radius: 8px; padding: 16px; font-size: 14px; line-height: 1.6; color: #4B5563;">
            <?= !empty($pengajuan['catatan_admin']) ? htmlspecialchars($pengajuan['catatan_admin']) : '<span style="font-style:italic;color:#9CA3AF;">Tidak ada keterangan spesifik dari admin.</span>' ?>
          </div>
        </div>
      </div>

      <?php else: ?>
      <!-- ═══ NORMAL FLOW: STATUS STEP INDICATOR ═══ -->
      <div class="card mb-6" id="status-steps-card">
        <div class="card-header" style="justify-content: flex-start; gap: 12px;">
          <div style="width:32px;height:32px;background:var(--blue-light);border-radius:10px;display:flex;align-items:center;justify-content:center;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--blue)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
          </div>
          <div class="card-title" style="flex: 1;">Progress Pengajuan</div>
        </div>

        <div class="status-steps" id="step-indicator">
          <?php foreach ($steps as $idx => $step):
            $stepIdx = $stepOrder[$step['key']] ?? -1;
            if ($stepIdx < $currentStep)       $state = 'done';
            elseif ($stepIdx === $currentStep) $state = 'active';
            else                              $state = 'future';
            
            $isLast = ($idx === count($steps) - 1);
            
            // Custom colors for states to match requirements
            $circleStyle = '';
            if ($state === 'done') {
                $circleStyle = 'background: var(--green); color: white; border-color: var(--green);';
            } elseif ($state === 'active') {
                if ($step['key'] === 'diverifikasi') $circleStyle = 'background: var(--blue); color: white; border-color: var(--blue); box-shadow: 0 0 0 4px var(--blue-light);';
                if ($step['key'] === 'diproses')     $circleStyle = 'background: var(--yellow); color: white; border-color: var(--yellow); box-shadow: 0 0 0 4px var(--yellow-light);';
                if ($step['key'] === 'selesai')      $circleStyle = 'background: var(--green); color: white; border-color: var(--green); box-shadow: 0 0 0 4px var(--green-light);';
            }
          ?>
          <div class="status-step <?= $state ?>">
            <div class="status-step-circle" style="<?= $circleStyle ?>">
              <?php if ($state === 'done'): ?>
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
              <?php elseif ($state === 'active'): ?>
                <!-- active state doesn't need an icon, or we can put the number -->
                <span style="font-weight:700; font-size:14px;"><?= $step['short'] ?></span>
              <?php else: ?>
                <span style="font-weight:600; font-size:14px;"><?= $step['short'] ?></span>
              <?php endif; ?>
            </div>
            <div class="status-step-label" style="<?= $state === 'active' ? 'font-weight:700; color:var(--text-main);' : '' ?>"><?= $step['label'] ?></div>
          </div>
          <?php if (!$isLast): ?>
          <div class="status-step-connector <?= ($stepIdx < $currentStep) ? 'done' : '' ?>" style="<?= ($stepIdx < $currentStep) ? 'background-color: var(--green);' : '' ?>"></div>
          <?php endif; ?>
          <?php endforeach; ?>
        </div>

        <?php
        // Human-readable current status text
        $statusDesc = [
            'pending'      => 'Pengajuan Anda telah diterima sistem dan sedang menunggu verifikasi dari petugas.',
            'diverifikasi' => 'Petugas sedang melakukan verifikasi kelengkapan dokumen Anda.',
            'diproses'     => 'Dokumen Anda sedang dalam proses penerbitan oleh Dinas Dukcapil.',
            'selesai'      => 'Pengajuan Anda telah selesai diproses. Dokumen siap diambil atau dikirimkan.',
        ];
        $desc = $statusDesc[$pengajuan['status']] ?? '';
        ?>
        <?php if ($desc): ?>
        <div style="padding:0 24px 18px;">
          <div class="info-banner info-banner-blue" style="border-radius:var(--r-md);">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <div><?= $desc ?></div>
          </div>
        </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <!-- Two column -->
      <div style="display:grid; grid-template-columns: 1fr 360px; gap:24px; align-items:start;" id="detail-layout">

        <!-- Left: Applicant details -->
        <div style="display:flex;flex-direction:column;gap:20px;">

          <!-- Applicant Info -->
          <div class="card" id="applicant-info">
            <div class="card-header">
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:30px;height:30px;background:var(--blue-light);border-radius:8px;display:flex;align-items:center;justify-content:center;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--blue)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </div>
                <div class="card-title">Data Pemohon</div>
              </div>
            </div>
            <div class="card-body">
              <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:16px;" id="applicant-grid">
                <div>
                  <div class="form-label" style="margin-bottom:4px;">Nama Lengkap</div>
                  <div style="font-size:15px;font-weight:600;"><?= htmlspecialchars($pengajuan['nama_lengkap']) ?></div>
                </div>
                <div>
                  <div class="form-label" style="margin-bottom:4px;">NIK</div>
                  <div style="font-size:15px;font-weight:600;font-family:monospace;"><?= htmlspecialchars($pengajuan['nik']) ?></div>
                </div>
                <div>
                  <div class="form-label" style="margin-bottom:4px;">Tempat Lahir</div>
                  <div style="font-size:15px;font-weight:600;"><?= htmlspecialchars($pengajuan['tempat_lahir']) ?></div>
                </div>
                <div>
                  <div class="form-label" style="margin-bottom:4px;">Tanggal Lahir</div>
                  <div style="font-size:15px;font-weight:600;"><?= date('d M Y', strtotime($pengajuan['tanggal_lahir'])) ?></div>
                </div>
                <div>
                  <div class="form-label" style="margin-bottom:4px;">Jenis Kelamin</div>
                  <div style="font-size:15px;font-weight:600;"><?= $pengajuan['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></div>
                </div>
                <div>
                  <div class="form-label" style="margin-bottom:4px;">No. Telepon</div>
                  <div style="font-size:15px;font-weight:600;"><?= htmlspecialchars($pengajuan['no_telepon'] ?? '—') ?></div>
                </div>
                <div style="grid-column:1/-1;">
                  <div class="form-label" style="margin-bottom:4px;">Alamat Lengkap</div>
                  <div style="font-size:15px;font-weight:600;line-height:1.6;"><?= htmlspecialchars($pengajuan['alamat']) ?></div>
                </div>
                <?php if ($pengajuan['keterangan']): ?>
                <div style="grid-column:1/-1;">
                  <div class="form-label" style="margin-bottom:4px;">Keterangan Tambahan</div>
                  <div style="font-size:14px;color:var(--text-muted);line-height:1.6;"><?= htmlspecialchars($pengajuan['keterangan']) ?></div>
                </div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Document upload info (read-only) -->
          <div class="info-banner info-banner-blue">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <div>
              Dokumen pendukung Anda telah diupload dan sedang dalam proses verifikasi oleh tim Dukcapil. Hubungi kami jika diperlukan dokumen tambahan.
            </div>
          </div>

        </div>

        <!-- Right: Summary + Activity Log -->
        <div style="display:flex;flex-direction:column;gap:20px;">

          <!-- Submission Summary -->
          <div class="card" id="submission-summary">
            <div class="card-header">
              <div class="card-title">Ringkasan Pengajuan</div>
            </div>
            <div class="card-body">
              <div class="info-row">
                <div class="info-label">Jenis Dokumen</div>
                <div class="info-value"><?= formatJenisDokumen($pengajuan['jenis_dokumen']) ?></div>
              </div>
              <div class="info-row">
                <div class="info-label">Jenis Pengajuan</div>
                <div class="info-value"><?= ucfirst($pengajuan['jenis_pengajuan'] ?? '—') ?></div>
              </div>
              <div class="info-row">
                <div class="info-label">Tgl. Pengajuan</div>
                <div class="info-value"><?= date('d M Y', strtotime($pengajuan['tanggal_pengajuan'])) ?></div>
              </div>
              <div class="info-row" style="border-bottom:none;">
                <div class="info-label">Status</div>
                <div class="info-value">
                  <span class="badge" style="background:<?= $bg ?>;color:<?= $color ?>;border:1px solid <?= $color ?>33;font-size:12px;padding:4px 10px;border-radius:20px;font-weight:600;">
                    <?= $label ?>
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Activity Log / Riwayat Proses -->
          <div class="card" id="process-timeline">
            <div class="card-header">
              <div class="card-title">Riwayat Aktivitas</div>
            </div>
            <div class="card-body">
              <?php if (empty($log_list)): ?>
              <div style="text-align:center;padding:24px 0;color:var(--text-muted);font-size:13px;">
                <i data-lucide="clock" style="width:32px;height:32px;opacity:0.3;margin:0 auto 8px;"></i>
                <p>Belum ada riwayat aktivitas.</p>
              </div>
              <?php else: ?>
              <div class="timeline">
                <?php
                $total = count($log_list);
                foreach ($log_list as $idx => $log):
                  $isLast = ($idx === $total - 1);
                ?>
                <div class="timeline-item">
                  <div class="timeline-left">
                    <div class="timeline-dot <?= $isLast ? 'current' : 'done' ?>">
                      <?php if ($isLast): ?>
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4" fill="currentColor"/></svg>
                      <?php else: ?>
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                      <?php endif; ?>
                    </div>
                    <?php if (!$isLast): ?><div class="timeline-line"></div><?php endif; ?>
                  </div>
                  <div class="timeline-content">
                    <div class="timeline-title"><?= htmlspecialchars($log['aktivitas']) ?></div>
                    <?php if ($log['keterangan']): ?>
                    <div class="timeline-desc"><?= htmlspecialchars($log['keterangan']) ?></div>
                    <?php endif; ?>
                    <div class="timeline-date"><?= date('d M Y, H:i', strtotime($log['created_at'])) ?></div>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Back button -->
          <a href="riwayat_pengajuan.php" class="btn btn-outline w-full" id="btn-kembali">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            Kembali ke Daftar
          </a>

        </div>
      </div>

    </main>
  </div>
</div>

<style>
@media (max-width: 1024px) {
  #detail-layout { grid-template-columns: 1fr !important; }
}
@media (max-width: 600px) {
  #applicant-grid { grid-template-columns: 1fr !important; }
  .status-steps { padding: 16px 12px 20px; }
  .status-step-label { font-size: 10px; max-width: 56px; }
  .status-step-circle { width: 30px; height: 30px; }
  .status-step-connector { margin-top: 15px; }
}
</style>

<script>lucide.createIcons();</script>
</body>
</html>
