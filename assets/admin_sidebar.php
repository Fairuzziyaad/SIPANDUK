<?php
/**
 * SIPANDUK - Admin Sidebar Navigation (Shared Include)
 * Usage: include '../assets/admin_sidebar.php';
 * Requires: $active_page (string), $user (array), $stats (array) optionally
 */
$active      = $active_page ?? '';
$admin_name  = htmlspecialchars($user['nama_lengkap'] ?? 'Admin');
$admin_initial = strtoupper(substr($user['nama_lengkap'] ?? 'A', 0, 1));
$badge_count = isset($stats['pending']) && $stats['pending'] > 0 ? $stats['pending'] : 0;
?>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<aside class="sidebar" id="adminSidebar">
  <!-- Brand -->
  <div class="sidebar-brand">
    <div class="sidebar-brand-icon" style="padding:0;overflow:hidden;background:rgba(255,255,255,0.12);border:1.5px solid rgba(255,255,255,0.2);border-radius:12px;flex-shrink:0;">
      <img src="../assets/disdukcapil_dki.png" alt="Logo Disdukcapil DKI" style="width:44px;height:44px;object-fit:contain;display:block;padding:4px;">
    </div>
    <div>
      <div class="sidebar-brand-name">SIPANDUK</div>
      <div class="sidebar-brand-sub">Admin Panel</div>
    </div>
  </div>

  <!-- Main nav -->
  <div class="sidebar-section-label">Menu Utama</div>
  <nav class="sidebar-nav">

    <a href="dashboard.php" class="nav-item <?= $active === 'dashboard' ? 'active' : '' ?>">
      <span class="nav-icon">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
      </span>
      Dashboard
    </a>

    <a href="pengajuan.php" class="nav-item <?= $active === 'pengajuan' ? 'active' : '' ?>">
      <span class="nav-icon">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
      </span>
      Pengajuan
      <?php if ($badge_count > 0): ?>
      <span class="nav-badge"><?= $badge_count ?></span>
      <?php endif; ?>
    </a>

    <a href="users.php" class="nav-item <?= $active === 'users' ? 'active' : '' ?>">
      <span class="nav-icon">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </span>
      Pengguna
    </a>

  </nav>

  <!-- Account nav -->
  <div class="sidebar-section-label" style="margin-top:auto;padding-top:20px;">Akun</div>
  <nav class="sidebar-nav" style="padding-top:0;">
    <a href="../logout.php" class="nav-item" style="color:rgba(255,255,255,0.5);">
      <span class="nav-icon">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      </span>
      Keluar
    </a>
  </nav>

  <!-- User info footer -->
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="sidebar-user-avatar"><?= $admin_initial ?></div>
      <div>
        <div class="sidebar-user-name"><?= $admin_name ?></div>
        <div class="sidebar-user-role">Administrator</div>
      </div>
    </div>
  </div>
</aside>

<script>
function openSidebar()  {
  document.getElementById('adminSidebar').classList.add('open');
  document.getElementById('sidebarOverlay').classList.add('show');
}
function closeSidebar() {
  document.getElementById('adminSidebar').classList.remove('open');
  document.getElementById('sidebarOverlay').classList.remove('show');
}
</script>
