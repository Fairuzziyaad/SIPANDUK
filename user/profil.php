<?php
/**
 * SIPANDUK - Profil User
 * Responsive Web Layout — iOS-Inspired Design
 */

require_once '../auth_check.php';
require_once '../config.php';

checkAuth('pemohon');

$user = getCurrentUser(true);
$pending = 0; // for sidebar badge

$active_page = 'profil';
$user_initial = strtoupper(substr($user['nama_lengkap'] ?? 'U', 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profil Saya — SIPANDUK</title>
  <meta name="description" content="Kelola profil dan akun SIPANDUK Anda.">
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
      <div class="top-header-title">Profil Saya</div>
    </header>

    <main class="page-content">

      <div style="display:grid; grid-template-columns: 320px 1fr; gap:24px; align-items:start;" id="profile-layout">

        <!-- Left: Profile Card -->
        <div style="display:flex;flex-direction:column;gap:20px;" id="profile-left">

          <!-- Identity Card -->
          <div class="card">
            <div class="card-body" style="text-align:center; padding:32px 24px;">
              <div class="profile-avatar-lg" style="margin: 0 auto 16px;" id="profile-avatar">
                <?= $user_initial ?>
              </div>
              <h2 style="font-size:20px;font-weight:800;letter-spacing:-0.01em;margin-bottom:4px;"><?= htmlspecialchars($user['nama_lengkap']) ?></h2>
              <p style="font-size:13px;color:var(--text-muted);"><?= htmlspecialchars($user['email']) ?></p>
              <div style="margin-top:12px;">
                <span class="badge badge-done"><span class="badge-dot"></span>Akun Aktif</span>
              </div>
            </div>
            <div style="border-top:1px solid var(--border);padding:16px 24px;display:flex;flex-direction:column;gap:10px;">
              <a href="riwayat_pengajuan.php" class="btn btn-outline btn-sm w-full" id="btn-dokumen-saya">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
                Dokumen Saya
              </a>
              <a href="../logout.php" class="btn btn-sm w-full" id="btn-logout"
                 style="background:var(--red-light);color:var(--red);border:1px solid rgba(229,57,53,0.2);"
                 onclick="return confirm('Yakin ingin keluar dari akun?')">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Keluar dari Akun
              </a>
            </div>
          </div>

          <!-- App Info -->
          <div class="card">
            <div class="card-body" style="font-size:12px;color:var(--text-faint);text-align:center;line-height:1.8;">
              <div style="font-weight:600;color:var(--text-muted);margin-bottom:4px;">SIPANDUK v2.4.1</div>
              Sistem Pelayanan Administrasi<br>Kependudukan Terpadu
              <div style="margin-top:8px;">🔒 Terhubung secara aman</div>
            </div>
          </div>

        </div>

        <!-- Right: Info Sections -->
        <div style="display:flex;flex-direction:column;gap:20px;" id="profile-right">

          <!-- Personal Information -->
          <div class="card" id="personal-info-card">
            <div class="card-header">
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:32px;height:32px;background:var(--blue-light);border-radius:8px;display:flex;align-items:center;justify-content:center;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--blue)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </div>
                <div class="card-title">Informasi Pribadi</div>
              </div>
            </div>
            <div class="card-body">
              <div class="info-row">
                <div class="info-label">Username</div>
                <div class="info-value"><?= htmlspecialchars($user['username']) ?></div>
              </div>
              <div class="info-row">
                <div class="info-label">Nama Lengkap</div>
                <div class="info-value"><?= htmlspecialchars($user['nama_lengkap']) ?></div>
              </div>
              <div class="info-row">
                <div class="info-label">NIK</div>
                <div class="info-value" style="font-family:monospace;font-size:13px;"><?= htmlspecialchars($user['nik'] ?? '—') ?></div>
              </div>
              <div class="info-row">
                <div class="info-label">Email</div>
                <div class="info-value"><?= htmlspecialchars($user['email']) ?></div>
              </div>
              <div class="info-row">
                <div class="info-label">No. Telepon</div>
                <div class="info-value"><?= htmlspecialchars($user['no_telepon'] ?? '—') ?></div>
              </div>
              <?php if (!empty($user['alamat'])): ?>
              <div class="info-row">
                <div class="info-label">Alamat</div>
                <div class="info-value" style="text-align:right;max-width:340px;"><?= htmlspecialchars($user['alamat']) ?></div>
              </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Account Settings -->
          <div class="card" id="account-settings-card">
            <div class="card-header">
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:32px;height:32px;background:var(--green-light);border-radius:8px;display:flex;align-items:center;justify-content:center;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--green)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                </div>
                <div class="card-title">Pengaturan Akun</div>
              </div>
            </div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:3px;">

              <div class="service-card" onclick="" style="cursor:default;opacity:0.6;" title="Segera hadir">
                <div class="service-icon" style="background:var(--yellow-light);">
                  <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--yellow)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </div>
                <div class="service-info">
                  <div class="service-title">Ubah Password</div>
                  <div class="service-sub">Segera hadir</div>
                </div>
                <div class="service-arrow"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg></div>
              </div>

              <div class="service-card" onclick="" style="cursor:default;opacity:0.6;" title="Segera hadir">
                <div class="service-icon" style="background:var(--purple-light);">
                  <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--purple)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                </div>
                <div class="service-info">
                  <div class="service-title">Notifikasi</div>
                  <div class="service-sub">Segera hadir</div>
                </div>
                <div class="service-arrow"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg></div>
              </div>

            </div>
          </div>

          <!-- Info Banner -->
          <div class="info-banner info-banner-blue" id="security-notice">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            <div>
              <strong>Data Anda aman.</strong><br>
              Semua informasi pribadi dienkripsi dan hanya digunakan untuk keperluan layanan administrasi kependudukan resmi.
            </div>
          </div>

        </div>
      </div>

    </main>
  </div>
</div>

<style>
@media (max-width: 900px) {
  #profile-layout { grid-template-columns: 1fr !important; }
}
</style>

<script>lucide.createIcons();</script>
</body>
</html>
