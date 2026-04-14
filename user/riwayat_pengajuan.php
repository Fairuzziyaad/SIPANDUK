<?php
/**
 * SIPANDUK - Riwayat & Status Pengajuan
 * Responsive Web Layout — iOS-Inspired Design
 */

require_once '../auth_check.php';
require_once '../config.php';

checkAuth('pemohon');

$user = getCurrentUser(true);
$conn = connectDatabase();

$pengajuan_list = [];

if ($user && isset($user['id'])) {
    $stmt = $conn->prepare("SELECT * FROM pengajuan WHERE user_id = ? ORDER BY tanggal_pengajuan DESC");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    $pengajuan_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

if (empty($pengajuan_list) && $user && !empty($user['nik'])) {
    $stmt = $conn->prepare("SELECT * FROM pengajuan WHERE nik = ? ORDER BY tanggal_pengajuan DESC");
    $stmt->bind_param("s", $user['nik']);
    $stmt->execute();
    $pengajuan_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Count pending for badge
$pending = 0;
foreach ($pengajuan_list as $p) {
    if ($p['status'] === 'pending') $pending++;
}

closeDatabase($conn);

function formatJenisDokumen($jenis) {
    $f = ['ktp'=>'KTP Elektronik','kk'=>'Kartu Keluarga','akta_kelahiran'=>'Akta Kelahiran','akta_kematian'=>'Akta Kematian','akta_nikah'=>'Akta Nikah','akta_cerai'=>'Akta Cerai'];
    return $f[$jenis] ?? $jenis;
}
function getDocIcon($jenis) {
    $i = ['ktp'=>'credit-card','kk'=>'users','akta_kelahiran'=>'file-text','akta_kematian'=>'file-x','akta_nikah'=>'heart','akta_cerai'=>'heart-crack'];
    return $i[$jenis] ?? 'file';
}
function statusMeta($s) {
    // [badge-class, label, color, bg-color, pipe-stages(0-3)]
    $m = [
        'pending'      => ['badge-pending',  'Menunggu',     '#6B7280',       '#F3F4F6',             0],
        'diverifikasi' => ['badge-verified', 'Verifikasi',   'var(--blue)',   'var(--blue-light)',   1],
        'diproses'     => ['badge-process',  'Proses',       'var(--yellow)', 'var(--yellow-light)', 2],
        'selesai'      => ['badge-done',     'Selesai',      'var(--green)',  'var(--green-light)',  3],
        'ditolak'      => ['badge-rejected', 'Ditolak',      'var(--red)',    'var(--red-light)',    -1],
    ];
    return $m[$s] ?? $m['pending'];
}

$active_page = 'riwayat';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Status Pengajuan — SIPANDUK</title>
  <meta name="description" content="Pantau status pengajuan dokumen kependudukan Anda secara real-time di SIPANDUK.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/web.css">
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body>
<div class="site-layout">

  <?php require_once '../assets/sidebar_nav.php'; ?>

  <div class="main-wrap">

    <!-- Top Header -->
    <header class="top-header">
      <button class="mobile-menu-btn" onclick="openSidebar()" aria-label="Buka menu">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div class="top-header-title">Status Pengajuan</div>
      <div class="top-header-actions">
        <a href="pengajuan_baru.php" class="btn btn-primary btn-sm" id="btn-buat-baru">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Pengajuan Baru
        </a>
      </div>
    </header>

    <main class="page-content">

      <div class="page-header" style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div>
          <h1 class="page-title">Status Pengajuan</h1>
          <p class="page-subtitle"><?= count($pengajuan_list) ?> pengajuan tercatat di akun Anda</p>
        </div>
        <!-- Filter bar -->
        <div id="filter-bar" style="display:flex;gap:8px;flex-wrap:wrap;">
          <button class="btn btn-outline btn-sm filter-btn active" data-filter="all" onclick="filterTable('all',this)">Semua</button>
          <button class="btn btn-outline btn-sm filter-btn" data-filter="pending" onclick="filterTable('pending',this)">Menunggu</button>
          <button class="btn btn-outline btn-sm filter-btn" data-filter="diproses" onclick="filterTable('diproses',this)">Proses</button>
          <button class="btn btn-outline btn-sm filter-btn" data-filter="selesai" onclick="filterTable('selesai',this)">Selesai</button>
          <button class="btn btn-outline btn-sm filter-btn" data-filter="ditolak" onclick="filterTable('ditolak',this)">Ditolak</button>
        </div>
      </div>

      <?php if (empty($pengajuan_list)): ?>

      <div class="card">
        <div class="empty-state">
          <div class="empty-icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
          </div>
          <div class="empty-title">Belum Ada Pengajuan</div>
          <div class="empty-desc">Anda belum membuat pengajuan dokumen apapun. Mulai dengan membuat pengajuan baru.</div>
          <a href="pengajuan_baru.php" class="btn btn-primary mt-3" id="btn-empty-pengajuan">Buat Pengajuan Baru</a>
        </div>
      </div>

      <?php else: ?>

      <!-- Desktop Table View -->
      <div class="table-container" id="submissions-table" style="display:block;">
        <table class="data-table">
          <thead>
            <tr>
              <th>Dokumen</th>
              <th>Nomor Pengajuan</th>
              <th>Jenis</th>
              <th>Tanggal</th>
              <th>Tahap</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="table-body">
            <?php foreach ($pengajuan_list as $p):
              [$cls, $label, $color, $bg, $progress] = statusMeta($p['status']);
            ?>
            <tr data-status="<?= $p['status'] ?>" class="table-row">
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <div style="width:36px;height:36px;background:<?= $bg ?>;border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i data-lucide="<?= getDocIcon($p['jenis_dokumen']) ?>" style="width:16px;height:16px;color:<?= $color ?>;"></i>
                  </div>
                  <div>
                    <div style="font-weight:600;font-size:14px;"><?= formatJenisDokumen($p['jenis_dokumen']) ?></div>
                  </div>
                </div>
              </td>
              <td><span style="font-family:monospace;font-size:12px;color:var(--text-muted);"><?= htmlspecialchars($p['nomor_pengajuan']) ?></span></td>
              <td style="font-size:13px;"><?= ucfirst($p['jenis_pengajuan'] ?? '-') ?></td>
              <td style="font-size:13px;color:var(--text-muted);white-space:nowrap;"><?= date('d M Y', strtotime($p['tanggal_pengajuan'])) ?></td>
              <td style="min-width:120px;">
                <?php if ($p['status'] === 'ditolak'): ?>
                  <div class="status-pipe">
                    <div class="status-pipe-step reject"></div>
                    <div class="status-pipe-step reject"></div>
                    <div class="status-pipe-step reject"></div>
                  </div>
                  <div style="font-size:10px;color:var(--red);margin-top:4px;font-weight:600;">Ditolak</div>
                <?php else: ?>
                  <?php
                  $stageLabels = ['Verifikasi', 'Proses', 'Selesai'];
                  $activeStage = $progress; // 0=pending,1=verifikasi,2=diproses,3=selesai
                  ?>
                  <div class="status-pipe">
                    <?php for ($si = 1; $si <= 3; $si++): ?>
                    <div class="status-pipe-step <?= $si < $activeStage ? 'done' : ($si === $activeStage ? 'active' : '') ?>"></div>
                    <?php endfor; ?>
                  </div>
                  <div style="font-size:10px;color:var(--text-faint);margin-top:4px;">
                    <?= $activeStage >= 3 ? 'Selesai' : ($activeStage > 0 ? $stageLabels[$activeStage - 1] : 'Menunggu') ?>
                  </div>
                <?php endif; ?>
              </td>
              <td><span class="badge <?= $cls ?>"><span class="badge-dot"></span><?= $label ?></span></td>
              <td>
                <a href="detail_pengajuan.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-sm" id="btn-detail-<?= $p['id'] ?>">
                  Detail
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Mobile Card View (hidden on desktop, shown on mobile) -->
      <div id="card-view" style="display:none; flex-direction:column; gap:12px;">
        <?php foreach ($pengajuan_list as $p):
          [$cls, $label, $color, $bg, $progress] = statusMeta($p['status']);
        ?>
        <a href="detail_pengajuan.php?id=<?= $p['id'] ?>" class="card card-clickable" data-status-card="<?= $p['status'] ?>" style="display:block;text-decoration:none;">
          <div class="card-body">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:40px;height:40px;background:<?= $bg ?>;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                  <i data-lucide="<?= getDocIcon($p['jenis_dokumen']) ?>" style="width:18px;height:18px;color:<?= $color ?>;"></i>
                </div>
                <div>
                  <div style="font-weight:700;font-size:15px;color:var(--text-base);"><?= formatJenisDokumen($p['jenis_dokumen']) ?></div>
                  <div style="font-size:11px;color:var(--text-muted);font-family:monospace;"><?= htmlspecialchars($p['nomor_pengajuan']) ?></div>
                </div>
              </div>
              <span class="badge <?= $cls ?>"><span class="badge-dot"></span><?= $label ?></span>
            </div>
            <?php if ($p['status'] === 'ditolak'): ?>
            <div class="status-pipe" style="margin-bottom:5px;">
              <div class="status-pipe-step reject"></div>
              <div class="status-pipe-step reject"></div>
              <div class="status-pipe-step reject"></div>
            </div>
            <?php else: ?>
            <div class="status-pipe" style="margin-bottom:5px;">
              <?php for ($si = 1; $si <= 3; $si++): ?>
              <div class="status-pipe-step <?= $si < $progress ? 'done' : ($si === $progress ? 'active' : '') ?>"></div>
              <?php endfor; ?>
            </div>
            <?php endif; ?>
            <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--text-faint);">
              <span><?= date('d M Y', strtotime($p['tanggal_pengajuan'])) ?></span>
              <?php if ($p['status'] === 'ditolak'): ?>
              <span style="color:var(--red);font-weight:600;">Ditolak</span>
              <?php elseif ($p['status'] === 'selesai'): ?>
              <span style="color:var(--green);font-weight:600;">Selesai</span>
              <?php else: ?>
              <span>Tahap <?= $progress ?> / 3</span>
              <?php endif; ?>
            </div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>

      <?php endif; ?>

    </main>
  </div>
</div>

<style>
.filter-btn.active {
  background: var(--blue);
  color: white;
  border-color: var(--blue);
}
@media (max-width: 768px) {
  #submissions-table { display: none !important; }
  #card-view { display: flex !important; }
}
</style>

<script>
lucide.createIcons();

function filterTable(status, btn) {
  // Update button states
  document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');

  // Filter table rows
  document.querySelectorAll('.table-row').forEach(row => {
    const s = row.dataset.status;
    const show = status === 'all'
      || s === status
      || (status === 'diproses' && ['diverifikasi','diproses'].includes(s));
    row.style.display = show ? '' : 'none';
  });

  // Filter mobile cards
  document.querySelectorAll('[data-status-card]').forEach(card => {
    const s = card.dataset.statusCard;
    const show = status === 'all'
      || s === status
      || (status === 'diproses' && ['diverifikasi','diproses'].includes(s));
    card.style.display = show ? '' : 'none';
  });
}
</script>
</body>
</html>
