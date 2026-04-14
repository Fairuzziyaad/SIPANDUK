<?php
/**
 * SIPANDUK - Daftar Pengajuan Admin (Redesigned)
 */

require_once '../auth_check.php';
require_once '../config.php';

checkAuth('admin');
$user = getCurrentUser(true);
$conn = connectDatabase();

$filter_status = $_GET['status'] ?? 'all';
$search        = $_GET['search'] ?? '';

$query = "SELECT p.*, u.username, u.email,
          (SELECT COUNT(*) FROM dokumen_upload d WHERE d.pengajuan_id = p.id) as file_count
          FROM pengajuan p
          LEFT JOIN users u ON p.user_id = u.id
          WHERE 1=1";

if ($filter_status !== 'all') {
    $query .= " AND p.status = '" . $conn->real_escape_string($filter_status) . "'";
}
if (!empty($search)) {
    $s = $conn->real_escape_string($search);
    $query .= " AND (p.nomor_pengajuan LIKE '%$s%' OR p.nik LIKE '%$s%' OR p.nama_lengkap LIKE '%$s%')";
}
$query .= " ORDER BY p.tanggal_pengajuan DESC";

$pengajuan_list = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
foreach ($pengajuan_list as &$p) {
    $fs = $conn->prepare("SELECT * FROM dokumen_upload WHERE pengajuan_id = ?");
    $fs->bind_param('i', $p['id']);
    $fs->execute();
    $p['files'] = $fs->get_result()->fetch_all(MYSQLI_ASSOC);
    $p['file_count'] = count($p['files']);
    $fs->close();
}

$stats = [];
$stats['total']        = $conn->query("SELECT COUNT(*) as c FROM pengajuan")->fetch_assoc()['c'];
$stats['pending']      = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status='pending'")->fetch_assoc()['c'];
$stats['diverifikasi'] = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status='diverifikasi'")->fetch_assoc()['c'];
$stats['diproses']     = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status='diproses'")->fetch_assoc()['c'];
$stats['selesai']      = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status='selesai'")->fetch_assoc()['c'];
$stats['ditolak']      = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status='ditolak'")->fetch_assoc()['c'];

closeDatabase($conn);
$active_page = 'pengajuan';

function statusBadge($s) {
    $map = [
        'pending'      => ['Menunggu',    'badge-pending'],
        'diverifikasi' => ['Diverifikasi','badge-diverifikasi'],
        'diproses'     => ['Diproses',    'badge-diproses'],
        'selesai'      => ['Selesai',     'badge-selesai'],
        'ditolak'      => ['Ditolak',     'badge-ditolak'],
    ];
    [$label,$cls] = $map[$s] ?? [ucfirst($s),'badge-pending'];
    return "<span class=\"badge $cls\">$label</span>";
}

function fmtDoc($d) {
    return ['ktp'=>'KTP','kk'=>'Kartu Keluarga','akta_kelahiran'=>'Akta Kelahiran','akta_kematian'=>'Akta Kematian','akta_nikah'=>'Akta Nikah','akta_cerai'=>'Akta Cerai'][$d] ?? $d;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Pengajuan — SIPANDUK Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/admin.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <link rel="stylesheet" href="https://cdn.datatables.net/2.3.7/css/dataTables.dataTables.min.css">
  <script src="https://cdn.datatables.net/2.3.7/js/dataTables.min.js"></script>
</head>
<body>
<div class="site-layout">

  <?php include '../assets/admin_sidebar.php'; ?>

  <div class="main-wrapper">
    <!-- Top Header -->
    <header class="top-header">
      <button class="header-menu-btn" onclick="openSidebar()" aria-label="Buka menu">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div>
        <div class="header-title">Daftar Pengajuan</div>
        <div class="header-sub"><?= count($pengajuan_list) ?> data ditemukan</div>
      </div>
      <div class="header-actions">
        <a href="export_pdf.php?status=<?= urlencode($filter_status) ?>&search=<?= urlencode($search) ?>" class="btn btn-primary btn-sm">Export PDF</a>
        <a href="export_excel.php?status=<?= urlencode($filter_status) ?>&search=<?= urlencode($search) ?>" class="btn btn-outline btn-sm">Export Excel</a>
      </div>
    </header>

    <div class="page-content">

      <!-- Filter Tabs -->
      <div class="filter-tabs mb-16">
        <?php
        $tabs = [
          'all'          => ['Semua',      $stats['total']],
          'pending'      => ['Menunggu',   $stats['pending']],
          'diverifikasi' => ['Diverifikasi',$stats['diverifikasi']],
          'diproses'     => ['Diproses',   $stats['diproses']],
          'selesai'      => ['Selesai',    $stats['selesai']],
          'ditolak'      => ['Ditolak',    $stats['ditolak']],
        ];
        foreach ($tabs as $key => [$label, $count]):
          $base_url = "pengajuan.php?status=$key" . (!empty($search) ? "&search=" . urlencode($search) : '');
        ?>
        <a href="<?= $base_url ?>" class="filter-tab <?= $filter_status === $key ? 'active' : '' ?>">
          <?= $label ?> <span class="tab-count">(<?= $count ?>)</span>
        </a>
        <?php endforeach; ?>
      </div>

      <!-- Search -->
      <div class="search-bar mb-16">
        <form method="GET" style="display:flex;gap:10px;flex:1;flex-wrap:wrap;">
          <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status) ?>">
          <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
            placeholder="Cari nomor pengajuan, NIK, atau nama…" class="search-input">
          <button type="submit" class="btn btn-primary btn-sm">Cari</button>
          <?php if (!empty($search)): ?>
            <a href="pengajuan.php?status=<?= $filter_status ?>" class="btn btn-outline btn-sm">✕ Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Table -->
      <div class="table-wrapper">
        <?php if (empty($pengajuan_list)): ?>
        <div style="text-align:center;padding:60px 20px;color:#9CA3AF;">
          <div style="font-size:48px;margin-bottom:12px;">📋</div>
          <div style="font-size:15px;font-weight:600;">Tidak ada pengajuan ditemukan</div>
          <div style="font-size:13px;margin-top:4px;">Coba ubah filter atau kata pencarian</div>
        </div>
        <?php else: ?>
        <table id="pengajuanTable" class="display" style="width:100%">
          <thead>
            <tr>
              <th>No. Pengajuan</th>
              <th>Pemohon</th>
              <th>Jenis Dokumen</th>
              <th>Status</th>
              <th>File</th>
              <th>Tanggal</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pengajuan_list as $p): ?>
            <tr>
              <td>
                <div class="cell-mono"><?= htmlspecialchars($p['nomor_pengajuan']) ?></div>
                <div class="cell-secondary"><?= htmlspecialchars($p['nik']) ?></div>
              </td>
              <td>
                <div class="cell-primary"><?= htmlspecialchars($p['nama_lengkap']) ?></div>
                <div class="cell-secondary"><?= htmlspecialchars($p['email'] ?? '—') ?></div>
              </td>
              <td>
                <div class="cell-primary"><?= fmtDoc($p['jenis_dokumen']) ?></div>
                <div class="cell-secondary"><?= ucfirst($p['jenis_pengajuan']) ?></div>
              </td>
              <td><?= statusBadge($p['status']) ?></td>
              <td>
                <?php if ($p['file_count'] > 0): ?>
                  <span style="background:#E8EFF7;color:#153B68;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:600;">
                    <?= $p['file_count'] ?> file
                  </span>
                <?php else: ?>
                  <span class="cell-secondary">—</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="cell-primary"><?= date('d M Y', strtotime($p['tanggal_pengajuan'])) ?></div>
                <div class="cell-secondary"><?= date('H:i', strtotime($p['tanggal_pengajuan'])) ?></div>
              </td>
              <td>
                <div class="action-group">
                  <a href="detail_pengajuan.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-xs">Detail</a>
                  <?php if ($p['status'] === 'pending'): ?>
                    <a href="detail_pengajuan.php?id=<?= $p['id'] ?>" class="btn btn-success btn-xs">Setujui</a>
                    <a href="detail_pengajuan.php?id=<?= $p['id'] ?>" class="btn btn-danger btn-xs">Tolak</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<script>
$(document).ready(function() {
  $('#pengajuanTable').DataTable({
    responsive: true,
    pageLength: 10,
    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
    order: [[5, 'desc']],
    language: {
      search: '', searchPlaceholder: 'Cari...',
      lengthMenu: 'Tampilkan _MENU_ data',
      info: 'Data _START_–_END_ dari _TOTAL_',
      paginate: { previous: '‹', next: '›' },
      zeroRecords: 'Tidak ada data', emptyTable: 'Tidak ada data',
    },
    dom: '<"dt-toolbar"fl>rtip',
  });
});
</script>
</body>
</html>
