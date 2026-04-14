<?php
/**
 * SIPANDUK — Shared Sidebar Navigation Include
 * Usage: require_once '../assets/sidebar_nav.php';
 * Expects: $active_page = 'dashboard' | 'pengajuan' | 'riwayat' | 'profil'
 */
$active_page = $active_page ?? 'dashboard';
$user_initial = strtoupper(substr($user['nama_lengkap'] ?? 'U', 0, 1));
$user_name    = htmlspecialchars($user['nama_lengkap'] ?? 'Pengguna');
?>

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebar-overlay" onclick="closeSidebar()"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="sidebar-brand-icon" style="padding:0;overflow:hidden;background:rgba(255,255,255,0.12);border:1.5px solid rgba(255,255,255,0.2);border-radius:12px;flex-shrink:0;">
      <img src="../assets/disdukcapil_dki.png" alt="Logo Disdukcapil DKI" style="width:44px;height:44px;object-fit:contain;display:block;padding:4px;">
    </div>
    <div class="sidebar-brand-text">
      <div class="sidebar-brand-title">SIPANDUK</div>
      <div class="sidebar-brand-sub">Dukcapil Online</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="sidebar-group-label">Menu Utama</div>

    <a href="dashboard.php" class="nav-item <?= $active_page === 'dashboard' ? 'active' : '' ?>">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
      Beranda
    </a>

    <a href="pengajuan_baru.php" class="nav-item <?= $active_page === 'pengajuan' ? 'active' : '' ?>">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
      Buat Pengajuan
    </a>

    <a href="riwayat_pengajuan.php" class="nav-item <?= $active_page === 'riwayat' ? 'active' : '' ?>">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      Status Pengajuan
      <?php if(isset($pending) && $pending > 0): ?>
        <span class="nav-item-badge"><?= $pending ?></span>
      <?php endif; ?>
    </a>

    <div class="sidebar-group-label">Akun</div>

    <a href="profil.php" class="nav-item <?= $active_page === 'profil' ? 'active' : '' ?>">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      Profil Saya
    </a>

    <a href="../logout.php" class="nav-item" onclick="return confirm('Yakin ingin keluar?')">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Keluar
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="profil.php" class="sidebar-user" style="text-decoration:none;">
      <div class="sidebar-avatar"><?= $user_initial ?></div>
      <div class="sidebar-user-info">
        <div class="sidebar-user-name"><?= $user_name ?></div>
        <div class="sidebar-user-role">Pemohon</div>
      </div>
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
    </a>
  </div>
</aside>

<script>
function openSidebar() {
  document.getElementById('sidebar').classList.add('open');
  document.getElementById('sidebar-overlay').classList.add('show');
  document.body.style.overflow = 'hidden';
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sidebar-overlay').classList.remove('show');
  document.body.style.overflow = '';
}
</script>
