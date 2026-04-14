<?php
/**
 * SIPANDUK - User Dashboard (Web Redesign)
 */

require_once '../auth_check.php';
require_once '../config.php';

checkAuth('pemohon');

$user = getCurrentUser(true);
$conn = connectDatabase();

// Stats
$userId = $user['id'];
$q_total   = $conn->prepare("SELECT COUNT(*) as c FROM pengajuan WHERE user_id=?"); $q_total->bind_param('i',$userId); $q_total->execute(); $total   = $q_total->get_result()->fetch_assoc()['c'];
$q_pending = $conn->prepare("SELECT COUNT(*) as c FROM pengajuan WHERE user_id=? AND status='pending'"); $q_pending->bind_param('i',$userId); $q_pending->execute(); $pending = $q_pending->get_result()->fetch_assoc()['c'];
$q_proses  = $conn->prepare("SELECT COUNT(*) as c FROM pengajuan WHERE user_id=? AND status IN ('diverifikasi','diproses')"); $q_proses->bind_param('i',$userId); $q_proses->execute(); $proses  = $q_proses->get_result()->fetch_assoc()['c'];
$q_selesai = $conn->prepare("SELECT COUNT(*) as c FROM pengajuan WHERE user_id=? AND status='selesai'"); $q_selesai->bind_param('i',$userId); $q_selesai->execute(); $selesai = $q_selesai->get_result()->fetch_assoc()['c'];
$q_ditolak = $conn->prepare("SELECT COUNT(*) as c FROM pengajuan WHERE user_id=? AND status='ditolak'"); $q_ditolak->bind_param('i',$userId); $q_ditolak->execute(); $ditolak = $q_ditolak->get_result()->fetch_assoc()['c'];

// Recent submissions
$q_recent = $conn->prepare("SELECT * FROM pengajuan WHERE user_id=? ORDER BY tanggal_pengajuan DESC LIMIT 5");
$q_recent->bind_param('i',$userId);
$q_recent->execute();
$recent = $q_recent->get_result()->fetch_all(MYSQLI_ASSOC);

closeDatabase($conn);

$nama    = htmlspecialchars($user['nama_lengkap']);
$initial = strtoupper(substr($user['nama_lengkap'], 0, 1));

function statusBadge($s) {
    $map = [
        'pending'      => ['Setuju',     'badge-pending'],
        'diverifikasi' => ['Verifikasi', 'badge-diverifikasi'],
        'diproses'     => ['Proses',     'badge-diproses'],
        'selesai'      => ['Selesai',    'badge-selesai'],
        'ditolak'      => ['Tolak',      'badge-ditolak'],
    ];
    [$label,$cls] = $map[$s] ?? [ucfirst($s),'badge-pending'];
    return "<span class=\"badge $cls\">$label</span>";
}

function fmtDoc($d) {
    return ['ktp'=>'KTP Elektronik','kk'=>'Kartu Keluarga','akta_kelahiran'=>'Akta Kelahiran','akta_kematian'=>'Akta Kematian','akta_nikah'=>'Akta Nikah','akta_cerai'=>'Akta Cerai'][$d] ?? $d;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beranda — SIPANDUK</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/admin.css">
  <style>
    /* User sidebar nav links adjusted for relative paths */
    .nav-item[href="riwayat_pengajuan.php"],
    .nav-item[href="pengajuan_baru.php"],
    .nav-item[href="profil.php"] { color: rgba(255,255,255,0.65); }

    /* Hero banner */
    .hero-banner {
      background: linear-gradient(135deg, #153B68 0%, #1B4B8A 70%, #1F5799 100%);
      border-radius: 16px;
      padding: 24px 28px;
      position: relative;
      overflow: hidden;
      margin-bottom: 24px;
    }
    .hero-banner::after {
      content: '';
      position: absolute;
      right: -30px; top: -30px;
      width: 200px; height: 200px;
      border-radius: 50%;
      background: rgba(255,255,255,0.04);
    }
    .hero-banner::before {
      content: '';
      position: absolute;
      right: 40px; bottom: -50px;
      width: 160px; height: 160px;
      border-radius: 50%;
      background: rgba(255,255,255,0.04);
    }
  </style>
</head>
<body>
<div class="site-layout">

  <!-- Sidebar -->
  <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
  <aside class="sidebar" id="userSidebar">
    <div class="sidebar-brand">
      <div class="sidebar-brand-icon" style="padding:0;overflow:hidden;background:rgba(255,255,255,0.12);border:1.5px solid rgba(255,255,255,0.2);border-radius:12px;flex-shrink:0;">
        <img src="../assets/disdukcapil_dki.png" alt="Logo Disdukcapil DKI" style="width:44px;height:44px;object-fit:contain;display:block;padding:4px;">
      </div>
      <div>
        <div class="sidebar-brand-name">SIPANDUK</div>
        <div class="sidebar-brand-sub">Dukcapil Online</div>
      </div>
    </div>

    <div class="sidebar-section-label">Menu Utama</div>
    <nav class="sidebar-nav">
      <a href="dashboard.php" class="nav-item active">
        <span class="nav-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg></span>
        Beranda
      </a>
      <a href="pengajuan_baru.php" class="nav-item">
        <span class="nav-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></span>
        Buat Pengajuan
      </a>
      <a href="riwayat_pengajuan.php" class="nav-item">
        <span class="nav-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></span>
        Status Pengajuan
        <?php if ($pending > 0): ?>
        <span class="nav-badge"><?= $pending ?></span>
        <?php endif; ?>
      </a>
      <a href="profil.php" class="nav-item">
        <span class="nav-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>
        Profil Saya
      </a>
    </nav>

    <div class="sidebar-section-label" style="margin-top: auto; padding-top: 20px;">Akun</div>
    <nav class="sidebar-nav" style="padding-top: 0;">
      <a href="../logout.php" class="nav-item" style="color:rgba(255,255,255,0.5);">
        <span class="nav-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></span>
        Keluar
      </a>
    </nav>

    <div class="sidebar-footer">
      <div class="sidebar-user">
        <div class="sidebar-user-avatar"><?= $initial ?></div>
        <div>
          <div class="sidebar-user-name"><?= $nama ?></div>
          <div class="sidebar-user-role">Pemohon</div>
        </div>
      </div>
    </div>
  </aside>

  <div class="main-wrapper">
    <!-- Header -->
    <header class="top-header">
      <button class="header-menu-btn" onclick="openSidebar()" aria-label="Buka menu">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div>
        <div class="header-title">Beranda</div>
        <div class="header-sub">Selamat datang, <?= $nama ?></div>
      </div>
      <div class="header-actions">
        <a href="pengajuan_baru.php" class="btn btn-success btn-sm">+ Pengajuan Baru</a>
      </div>
    </header>

    <div class="page-content">

      <!-- Hero Banner -->
      <div class="hero-banner">
        <div style="position:relative;z-index:1;">
          <p style="color:rgba(255,255,255,0.55);font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:6px;">Dinas Dukcapil DKI Jakarta</p>
          <h2 style="color:#fff;font-size:22px;font-weight:800;letter-spacing:-0.02em;margin-bottom:6px;">SIPANDUK Online</h2>
          <p style="color:rgba(255,255,255,0.65);font-size:13px;max-width:480px;line-height:1.6;margin-bottom:18px;">
            Layanan pengajuan dokumen kependudukan — KTP, Kartu Keluarga, Akta Kelahiran, dan lainnya — secara online.
          </p>
          <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="pengajuan_baru.php" class="btn btn-success btn-sm">Buat Pengajuan Baru</a>
            <a href="riwayat_pengajuan.php" style="display:inline-flex;align-items:center;gap:6px;padding:7px 16px;background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.2);color:#fff;border-radius:10px;font-size:13px;font-weight:600;text-decoration:none;transition:background 0.15s;" onmouseover="this.style.background='rgba(255,255,255,0.18)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">
              Cek Status Pengajuan
            </a>
          </div>
        </div>
      </div>

      <!-- Stats -->
      <div class="stats-grid mb-24">
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#E8EFF7;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#153B68" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div>
          <div class="stat-card-value" style="color:#153B68;"><?= $total ?></div>
          <div class="stat-card-label">Total Pengajuan</div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#FEF3C7;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#92400e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
          <div class="stat-card-value" style="color:#92400e;"><?= $pending ?></div>
          <div class="stat-card-label">Menunggu</div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#EDE9FE;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#5b21b6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/><path d="M4.93 4.93a10 10 0 0 0 0 14.14"/></svg></div>
          <div class="stat-card-value" style="color:#5b21b6;"><?= $proses ?></div>
          <div class="stat-card-label">Diproses</div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#E6F4EA;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#14532d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></div>
          <div class="stat-card-value" style="color:#14532d;"><?= $selesai ?></div>
          <div class="stat-card-label">Selesai</div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#FDECEA;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#991b1b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg></div>
          <div class="stat-card-value" style="color:#991b1b;"><?= $ditolak ?></div>
          <div class="stat-card-label">Ditolak</div>
        </div>
      </div>

      <!-- 2-col grid: recent + quick actions -->
      <div class="grid-2-3">
        <!-- Recent submissions -->
        <div class="card">
          <div class="card-header">
            <span class="card-title">Pengajuan Terbaru</span>
            <a href="riwayat_pengajuan.php" class="btn btn-outline btn-xs">Lihat Semua</a>
          </div>
          <div class="card-body-flush">
            <?php if (empty($recent)): ?>
            <div style="text-align:center;padding:40px;color:#9CA3AF;">
              <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 12px;display:block;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
              <div style="font-size:14px;font-weight:600;">Belum ada pengajuan</div>
              <div style="font-size:12px;margin-top:4px;">
                <a href="pengajuan_baru.php" style="color:#1F8942;text-decoration:none;font-weight:600;">Buat pengajuan pertama Anda</a>
              </div>
            </div>
            <?php else: ?>
            <table style="width:100%;border-collapse:collapse;">
              <thead>
                <tr style="background:#F9FAFB;">
                  <th style="padding:11px 16px;font-size:11px;font-weight:700;color:#6B7280;text-transform:uppercase;letter-spacing:0.06em;text-align:left;border-bottom:1px solid #F3F4F6;">Dokumen</th>
                  <th style="padding:11px 16px;font-size:11px;font-weight:700;color:#6B7280;text-transform:uppercase;letter-spacing:0.06em;text-align:left;border-bottom:1px solid #F3F4F6;">Tanggal</th>
                  <th style="padding:11px 16px;font-size:11px;font-weight:700;color:#6B7280;text-transform:uppercase;letter-spacing:0.06em;text-align:left;border-bottom:1px solid #F3F4F6;">Status</th>
                  <th style="padding:11px 16px;border-bottom:1px solid #F3F4F6;"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recent as $p): ?>
                <tr style="border-bottom:1px solid #F9FAFB;" onmouseover="this.style.background='#F9FAFB'" onmouseout="this.style.background=''">
                  <td style="padding:12px 16px;">
                    <div class="cell-primary"><?= fmtDoc($p['jenis_dokumen']) ?></div>
                    <div class="cell-mono"><?= htmlspecialchars($p['nomor_pengajuan']) ?></div>
                  </td>
                  <td style="padding:12px 16px;font-size:12px;color:#6B7280;"><?= date('d M Y', strtotime($p['tanggal_pengajuan'])) ?></td>
                  <td style="padding:12px 16px;"><?= statusBadge($p['status']) ?></td>
                  <td style="padding:12px 16px;">
                    <a href="detail_pengajuan.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-xs">Detail</a>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php endif; ?>
          </div>
        </div>

        <!-- Right sidebar -->
        <div style="display:flex;flex-direction:column;gap:16px;">
          <!-- Quick actions -->
          <div class="card">
            <div class="card-header"><span class="card-title">Layanan Cepat</span></div>
            <div class="card-body" style="padding:12px;">
              <?php
              $quickLinks = [
                ['pengajuan_baru.php', 'M12 5v14M5 12h14', 'Buat Pengajuan', 'Ajukan dokumen baru', '#E8EFF7', '#153B68'],
                ['riwayat_pengajuan.php', 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M16 13H8M16 17H8', 'Status Pengajuan', "$pending menunggu verifikasi", '#FEF3C7', '#92400e'],
                ['profil.php', 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z', 'Profil Saya', 'Kelola data akun', '#E6F4EA', '#14532d'],
              ];
              foreach ($quickLinks as [$href, $svgPath, $title, $desc, $bg, $color]): ?>
              <a href="<?= $href ?>" style="display:flex;align-items:center;gap:12px;padding:10px;border-radius:12px;text-decoration:none;transition:background 0.15s;" onmouseover="this.style.background='#F9FAFB'" onmouseout="this.style.background=''">
                <div style="width:38px;height:38px;border-radius:10px;background:<?= $bg ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="<?= $color ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $svgPath ?>"/></svg>
                </div>
                <div style="flex:1;min-width:0;">
                  <div style="font-size:13px;font-weight:700;color:#1C1C1E;"><?= $title ?></div>
                  <div style="font-size:11px;color:#6B7280;"><?= $desc ?></div>
                </div>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#D1D5DB" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
              </a>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Info layanan -->
          <div class="card">
            <div class="card-header"><span class="card-title">Info Layanan</span></div>
            <div class="card-body">
              <div class="info-row">
                <span class="info-label">Proses verifikasi</span>
                <span class="info-value">1–3 hari kerja</span>
              </div>
              <div class="info-row">
                <span class="info-label">Jam layanan</span>
                <span class="info-value">Sen–Jum 08.00–16.00</span>
              </div>
              <div class="info-row">
                <span class="info-label">Hotline</span>
                <span class="info-value" style="color:#153B68;">(021) 1500-148</span>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<script>
function openSidebar()  { document.getElementById('userSidebar').classList.add('open'); document.getElementById('sidebarOverlay').classList.add('show'); }
function closeSidebar() { document.getElementById('userSidebar').classList.remove('open'); document.getElementById('sidebarOverlay').classList.remove('show'); }
</script>
</body>
</html>
