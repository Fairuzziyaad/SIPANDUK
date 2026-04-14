<?php
/**
 * SIPANDUK - Dashboard Admin
 * Integrated chart with year/month/date-range filter (dynamic via API)
 */

require_once '../auth_check.php';
require_once '../config.php';

checkAuth('admin');

$user = getCurrentUser(true);
$conn = connectDatabase();

// Summary stats (always global)
$stats = [];
$stats['total_pengajuan'] = $conn->query("SELECT COUNT(*) as c FROM pengajuan")->fetch_assoc()['c'];
$stats['pending']         = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status = 'pending'")->fetch_assoc()['c'];
$stats['diproses']        = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status IN ('diverifikasi','diproses')")->fetch_assoc()['c'];
$stats['selesai']         = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status = 'selesai'")->fetch_assoc()['c'];
$stats['ditolak']         = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status = 'ditolak'")->fetch_assoc()['c'];
$stats['total_user']      = $conn->query("SELECT COUNT(*) as c FROM users WHERE role = 'pemohon'")->fetch_assoc()['c'];
$stats['hari_ini']        = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE DATE(tanggal_pengajuan) = CURDATE()")->fetch_assoc()['c'];

// Initial chart data — current year by month
$tahun = (int)date('Y');
$monthly_raw = $conn->query("
  SELECT MONTH(tanggal_pengajuan) AS bulan, COUNT(*) AS total,
         SUM(status='selesai') AS selesai, SUM(status='ditolak') AS ditolak
  FROM   pengajuan
  WHERE  YEAR(tanggal_pengajuan) = $tahun
  GROUP  BY bulan ORDER BY bulan
")->fetch_all(MYSQLI_ASSOC);

$init_total   = array_fill(0, 12, 0);
$init_selesai = array_fill(0, 12, 0);
$init_ditolak = array_fill(0, 12, 0);
foreach ($monthly_raw as $r) {
    $init_total[$r['bulan'] - 1]   = (int)$r['total'];
    $init_selesai[$r['bulan'] - 1] = (int)$r['selesai'];
    $init_ditolak[$r['bulan'] - 1] = (int)$r['ditolak'];
}

// Year list for dropdown
$years_raw = $conn->query("SELECT DISTINCT YEAR(tanggal_pengajuan) y FROM pengajuan ORDER BY y DESC")->fetch_all(MYSQLI_ASSOC);
$years = array_column($years_raw, 'y');
if (!in_array($tahun, $years)) array_unshift($years, $tahun);

// Recent submissions
$pengajuan_terbaru = $conn->query("
  SELECT p.*, u.email FROM pengajuan p
  LEFT JOIN users u ON p.user_id = u.id
  ORDER BY p.tanggal_pengajuan DESC LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

closeDatabase($conn);

$active_page = 'dashboard';

function statusBadge($s) {
    $map = ['pending'=>['Menunggu','badge-pending'],'diverifikasi'=>['Diverifikasi','badge-diverifikasi'],'diproses'=>['Diproses','badge-diproses'],'selesai'=>['Selesai','badge-selesai'],'ditolak'=>['Ditolak','badge-ditolak']];
    [$label,$cls] = $map[$s] ?? [ucfirst($s),'badge-pending'];
    return "<span class=\"badge $cls\">$label</span>";
}
function fmtDoc($d) {
    return ['ktp'=>'KTP','kk'=>'KK','akta_kelahiran'=>'Akta Kelahiran','akta_kematian'=>'Akta Kematian','akta_nikah'=>'Akta Nikah','akta_cerai'=>'Akta Cerai'][$d] ?? $d;
}

// PHP-side Indonesian month names (for server-side date label)
function bulanId(int $n): string {
    return ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$n - 1] ?? '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — SIPANDUK Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/admin.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <link rel="stylesheet" href="https://cdn.datatables.net/2.3.7/css/dataTables.dataTables.min.css">
  <script src="https://cdn.datatables.net/2.3.7/js/dataTables.min.js"></script>
  <style>
    /* ── Chart filter panel ── */
    .chart-filter-bar {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-end;
      gap: 10px;
      padding: 14px 16px;
      background: #F9FAFB;
      border-bottom: 1px solid var(--border);
    }

    .filter-mode-tabs {
      display: flex;
      gap: 4px;
      background: var(--border);
      border-radius: 8px;
      padding: 3px;
    }

    .filter-mode-tab {
      padding: 5px 13px;
      border-radius: 6px;
      font-size: 12px; font-weight: 600;
      border: none; cursor: pointer;
      background: transparent; color: var(--text-muted);
      transition: all 0.15s;
    }
    .filter-mode-tab.active {
      background: #fff; color: var(--blue);
      box-shadow: 0 1px 3px rgba(0,0,0,0.10);
    }

    .filter-group {
      display: flex; align-items: center; gap: 6px;
      flex-wrap: wrap;
    }

    .filter-label {
      font-size: 11px; font-weight: 700; color: var(--text-faint);
      text-transform: uppercase; letter-spacing: 0.06em;
      white-space: nowrap;
    }

    .filter-select, .filter-date {
      padding: 7px 10px;
      border: 1.5px solid var(--border);
      border-radius: 8px;
      font-size: 13px; font-family: inherit;
      color: var(--text-base);
      background: #fff; outline: none;
      cursor: pointer;
      transition: border-color 0.15s;
    }
    .filter-select:focus, .filter-date:focus {
      border-color: var(--blue);
      box-shadow: 0 0 0 3px rgba(21,59,104,0.08);
    }

    .filter-pane { display: none; }
    .filter-pane.active { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

    .filter-separator { color: var(--text-faint); font-size: 13px; }

    .btn-apply-filter {
      padding: 7px 16px;
      background: var(--blue); color: #fff;
      border: none; border-radius: 8px;
      font-size: 12px; font-weight: 700;
      cursor: pointer; font-family: inherit;
      transition: background 0.15s;
      white-space: nowrap;
    }
    .btn-apply-filter:hover { background: var(--blue-mid); }

    /* Active range label */
    .chart-range-label {
      font-size: 12px; color: var(--text-muted);
      background: var(--blue-light); color: var(--blue);
      padding: 3px 10px; border-radius: 999px;
      font-weight: 600; white-space: nowrap;
    }

    /* Chart loading overlay */
    .chart-loading {
      position: absolute; inset: 0;
      display: flex; align-items: center; justify-content: center;
      background: rgba(255,255,255,0.75);
      border-radius: 8px;
      z-index: 10;
      font-size: 13px; color: var(--text-faint); font-weight: 600;
    }

    /* Quick action card icons */
    .qa-icon {
      width: 44px; height: 44px;
      border-radius: 12px;
      display: flex; align-items: center; justify-content: center;
      margin-bottom: 12px;
    }
  </style>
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
        <div class="header-title">Dashboard</div>
        <div class="header-sub">Selamat datang, <?= htmlspecialchars($user['nama_lengkap']) ?></div>
      </div>
      <div class="header-actions">
        <a href="export_pdf.php" class="btn btn-primary btn-sm">Export PDF</a>
        <a href="pengajuan.php" class="btn btn-outline btn-sm">Kelola Pengajuan</a>
      </div>
    </header>

    <div class="page-content">

      <!-- Stats -->
      <div class="stats-grid mb-24">
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#E8EFF7;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#153B68" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          </div>
          <div class="stat-card-value" style="color:#153B68;"><?= $stats['total_pengajuan'] ?></div>
          <div class="stat-card-label">Total Pengajuan</div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#FEF3C7;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#92400e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          </div>
          <div class="stat-card-value" style="color:#92400e;"><?= $stats['pending'] ?></div>
          <div class="stat-card-label">Menunggu Verifikasi</div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#EDE9FE;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#5b21b6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/><path d="M4.93 4.93a10 10 0 0 0 0 14.14"/></svg>
          </div>
          <div class="stat-card-value" style="color:#5b21b6;"><?= $stats['diproses'] ?></div>
          <div class="stat-card-label">Sedang Diproses</div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#E6F4EA;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#14532d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
          </div>
          <div class="stat-card-value" style="color:#14532d;"><?= $stats['selesai'] ?></div>
          <div class="stat-card-label">Selesai</div>
          <?php if ($stats['total_pengajuan'] > 0): ?>
          <div class="stat-card-trend up"><?= round($stats['selesai'] / $stats['total_pengajuan'] * 100) ?>% tingkat selesai</div>
          <?php endif; ?>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#FDECEA;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#991b1b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
          </div>
          <div class="stat-card-value" style="color:#991b1b;"><?= $stats['ditolak'] ?></div>
          <div class="stat-card-label">Ditolak</div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#E8EFF7;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#153B68" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          </div>
          <div class="stat-card-value" style="color:#153B68;"><?= $stats['hari_ini'] ?></div>
          <div class="stat-card-label">Masuk Hari Ini</div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#E6F4EA;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#14532d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
          <div class="stat-card-value" style="color:#14532d;"><?= $stats['total_user'] ?></div>
          <div class="stat-card-label">Total Pengguna</div>
        </div>
      </div>

      <!-- ════════════════════════════════════════════
           INTEGRATED CHART SECTION
           ════════════════════════════════════════════ -->
      <div class="grid-2-3 mb-24">

        <!-- Trend Chart with Filters -->
        <div class="card" style="overflow:hidden;">

          <!-- Filter bar -->
          <div class="chart-filter-bar">
            <!-- Mode tabs -->
            <div class="filter-mode-tabs" role="tablist" aria-label="Mode filter">
              <button class="filter-mode-tab active" data-mode="year" role="tab" onclick="switchMode('year',this)">Tahun</button>
              <button class="filter-mode-tab" data-mode="month" role="tab" onclick="switchMode('month',this)">Bulan</button>
              <button class="filter-mode-tab" data-mode="range" role="tab" onclick="switchMode('range',this)">Rentang</button>
            </div>

            <!-- Year pane -->
            <div class="filter-pane active" id="pane-year">
              <div class="filter-group">
                <span class="filter-label">Tahun</span>
                <select class="filter-select" id="sel-year">
                  <?php foreach ($years as $y): ?>
                  <option value="<?= $y ?>" <?= $y == $tahun ? 'selected' : '' ?>><?= $y ?></option>
                  <?php endforeach; ?>
                  <?php if (empty($years)): ?>
                  <option value="<?= $tahun ?>"><?= $tahun ?></option>
                  <?php endif; ?>
                </select>
              </div>
              <button class="btn-apply-filter" onclick="applyFilter()">Terapkan</button>
            </div>

            <!-- Month pane -->
            <div class="filter-pane" id="pane-month">
              <div class="filter-group">
                <span class="filter-label">Bulan</span>
                <select class="filter-select" id="sel-month-m">
                  <?php
                  $bulan_id = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                  foreach ($bulan_id as $i => $nm): ?>
                  <option value="<?= $i+1 ?>" <?= ($i+1) == (int)date('n') ? 'selected' : '' ?>><?= $nm ?></option>
                  <?php endforeach; ?>
                </select>
                <select class="filter-select" id="sel-month-y">
                  <?php foreach ($years as $y): ?>
                  <option value="<?= $y ?>" <?= $y == $tahun ? 'selected' : '' ?>><?= $y ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <button class="btn-apply-filter" onclick="applyFilter()">Terapkan</button>
            </div>

            <!-- Range pane -->
            <div class="filter-pane" id="pane-range">
              <div class="filter-group">
                <span class="filter-label">Dari</span>
                <input type="date" class="filter-date" id="range-start">
                <span class="filter-separator">—</span>
                <span class="filter-label">Sampai</span>
                <input type="date" class="filter-date" id="range-end">
              </div>
              <button class="btn-apply-filter" onclick="applyFilter()">Terapkan</button>
            </div>
          </div>

          <!-- Card header with dynamic label -->
          <div class="card-header">
            <span class="card-title" id="chart-title">Tren Pengajuan <?= $tahun ?></span>
            <span class="chart-range-label" id="chart-range-label"><?= $tahun ?></span>
          </div>

          <!-- Chart -->
          <div class="card-body">
            <div class="chart-container" style="height:240px;position:relative;">
              <div class="chart-loading" id="chartLoading" style="display:none;">Memuat data…</div>
              <canvas id="trendChart"></canvas>
            </div>
          </div>
        </div>

        <!-- Donut chart -->
        <div class="card">
          <div class="card-header">
            <span class="card-title">Distribusi Status</span>
          </div>
          <div class="card-body">
            <div class="chart-container" style="height:190px;">
              <canvas id="donutChart"></canvas>
            </div>
            <div style="display:flex;flex-direction:column;gap:6px;margin-top:14px;">
              <?php
              $dot_data = [
                ['Selesai',  $stats['selesai'],  '#1F8942'],
                ['Diproses', $stats['diproses'], '#153B68'],
                ['Menunggu', $stats['pending'],  '#FAAC1B'],
                ['Ditolak',  $stats['ditolak'],  '#E53935'],
              ];
              foreach ($dot_data as [$label, $val, $color]): ?>
              <div style="display:flex;align-items:center;justify-content:space-between;font-size:12px;">
                <div style="display:flex;align-items:center;gap:6px;">
                  <span style="width:10px;height:10px;border-radius:50%;background:<?= $color ?>;display:inline-block;flex-shrink:0;"></span>
                  <span style="color:#6B7280;"><?= $label ?></span>
                </div>
                <span style="font-weight:700;color:#1C1C1E;"><?= $val ?></span>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent table -->
      <div class="card mb-24">
        <div class="card-header">
          <span class="card-title">Pengajuan Terbaru</span>
          <div style="display:flex;gap:8px;">
            <a href="export_pdf.php" class="btn btn-outline btn-xs">Export PDF</a>
            <a href="pengajuan.php" class="btn btn-primary btn-xs">Lihat Semua</a>
          </div>
        </div>
        <div class="card-body-flush">
          <div style="overflow-x:auto;">
            <table id="recentTable" class="display" style="width:100%">
              <thead>
                <tr>
                  <th>No. Pengajuan</th>
                  <th>Pemohon</th>
                  <th>Jenis Dokumen</th>
                  <th>Tanggal</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($pengajuan_terbaru as $p): ?>
                <tr>
                  <td>
                    <div class="cell-mono"><?= htmlspecialchars($p['nomor_pengajuan']) ?></div>
                    <div class="cell-secondary"><?= htmlspecialchars($p['nik']) ?></div>
                  </td>
                  <td>
                    <div class="cell-primary"><?= htmlspecialchars($p['nama_lengkap']) ?></div>
                    <div class="cell-secondary"><?= htmlspecialchars($p['email'] ?? '—') ?></div>
                  </td>
                  <td><?= fmtDoc($p['jenis_dokumen']) ?></td>
                  <td>
                    <?php
                    $ts = strtotime($p['tanggal_pengajuan']);
                    $bi = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                    echo date('d', $ts) . ' ' . $bi[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
                    ?>
                  </td>
                  <td><?= statusBadge($p['status']) ?></td>
                  <td>
                    <a href="detail_pengajuan.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-xs">Detail</a>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="grid-2">
        <a href="pengajuan.php" class="card" style="display:block;padding:20px;transition:box-shadow 0.2s,transform 0.2s;text-decoration:none;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='var(--shadow-hover)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
          <div class="qa-icon" style="background:#E8EFF7;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#153B68" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
          </div>
          <div style="font-size:15px;font-weight:700;color:#153B68;margin-bottom:4px;">Kelola Pengajuan</div>
          <div style="font-size:13px;color:#6B7280;"><?= $stats['pending'] ?> menunggu verifikasi</div>
        </a>
        <a href="users.php" class="card" style="display:block;padding:20px;transition:box-shadow 0.2s,transform 0.2s;text-decoration:none;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='var(--shadow-hover)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
          <div class="qa-icon" style="background:#E6F4EA;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#14532d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
          <div style="font-size:15px;font-weight:700;color:#153B68;margin-bottom:4px;">Kelola Pengguna</div>
          <div style="font-size:13px;color:#6B7280;"><?= $stats['total_user'] ?> pengguna terdaftar</div>
        </a>
      </div>

    </div><!-- /page-content -->
  </div><!-- /main-wrapper -->
</div><!-- /site-layout -->

<script>
// ─── Indonesian month names ──────────────────
const BULAN_ID = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
const BULAN_SHORT = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

// Format date object → "dd MMMM yyyy" (Indonesian)
function formatTanggalId(dateStr) {
  const d = new Date(dateStr + 'T00:00:00');
  return d.getDate() + ' ' + BULAN_ID[d.getMonth()] + ' ' + d.getFullYear();
}

// ─── Current filter mode ─────────────────────
let currentMode = 'year';

function switchMode(mode, btn) {
  currentMode = mode;
  document.querySelectorAll('.filter-mode-tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');
  document.querySelectorAll('.filter-pane').forEach(p => p.classList.remove('active'));
  document.getElementById('pane-' + mode).classList.add('active');
}

// ─── Apply filter → fetch API ────────────────
function applyFilter() {
  let start, end, groupBy, rangeLabel, chartTitle;

  if (currentMode === 'year') {
    const yr = document.getElementById('sel-year').value;
    start   = yr + '-01-01';
    end     = yr + '-12-31';
    groupBy = 'month';
    rangeLabel = yr;
    chartTitle = 'Tren Pengajuan ' + yr;

  } else if (currentMode === 'month') {
    const m  = document.getElementById('sel-month-m').value.padStart(2, '0');
    const yr = document.getElementById('sel-month-y').value;
    const lastDay = new Date(yr, parseInt(m), 0).getDate();
    start   = yr + '-' + m + '-01';
    end     = yr + '-' + m + '-' + lastDay;
    groupBy = 'day';
    rangeLabel = BULAN_ID[parseInt(m) - 1] + ' ' + yr;
    chartTitle = 'Tren Pengajuan — ' + rangeLabel;

  } else {
    start = document.getElementById('range-start').value;
    end   = document.getElementById('range-end').value;
    if (!start || !end) { alert('Pilih tanggal awal dan akhir.'); return; }
    if (start > end)    { alert('Tanggal awal tidak boleh melebihi tanggal akhir.'); return; }
    groupBy = dateDiffDays(start, end) <= 31 ? 'day' : 'month';
    rangeLabel = formatTanggalId(start) + ' — ' + formatTanggalId(end);
    chartTitle = 'Tren Pengajuan';
  }

  document.getElementById('chart-title').textContent    = chartTitle;
  document.getElementById('chart-range-label').textContent = rangeLabel;

  fetchChartData(start, end, groupBy);
}

function dateDiffDays(a, b) {
  return Math.round((new Date(b) - new Date(a)) / 86400000);
}

// ─── Fetch from stats API ────────────────────
function fetchChartData(start, end, group) {
  const loading = document.getElementById('chartLoading');
  loading.style.display = 'flex';

  const url = `stats_pengajuan.php?start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}&group=${group}`;

  fetch(url)
    .then(r => r.json())
    .then(data => {
      loading.style.display = 'none';
      if (!data.success) { alert('Gagal memuat data.'); return; }
      renderTrendChart(data.labels, data.values, group);
    })
    .catch(() => {
      loading.style.display = 'none';
      alert('Terjadi kesalahan saat memuat data.');
    });
}

// ─── Format label from API ───────────────────
function formatApiLabel(raw, group) {
  if (group === 'month') {
    // raw: "2025-03" or "3"
    const parts = raw.toString().split('-');
    if (parts.length === 2) return BULAN_SHORT[parseInt(parts[1]) - 1] + ' ' + parts[0];
    return BULAN_SHORT[parseInt(raw) - 1] || raw;
  }
  if (group === 'day') {
    // raw: "2025-03-12"
    const d = new Date(raw + 'T00:00:00');
    return d.getDate() + ' ' + BULAN_SHORT[d.getMonth()];
  }
  return raw; // year
}

// ─── Chart instance ──────────────────────────
let trendChart;

function renderTrendChart(rawLabels, values, group) {
  const labels = rawLabels.map(l => formatApiLabel(l, group));
  const ctx = document.getElementById('trendChart').getContext('2d');

  if (trendChart) trendChart.destroy();

  trendChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [{
        label: 'Jumlah Pengajuan',
        data: values,
        borderColor: '#153B68',
        backgroundColor: 'rgba(21,59,104,0.08)',
        borderWidth: 2.5,
        tension: 0.4,
        fill: true,
        pointRadius: 4,
        pointHoverRadius: 6,
        pointBackgroundColor: '#153B68',
        pointBorderColor: '#fff',
        pointBorderWidth: 2,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#153B68',
          titleColor: 'rgba(255,255,255,0.7)',
          bodyColor: '#fff',
          padding: 10,
          cornerRadius: 8,
          callbacks: {
            title: (items) => items[0].label,
            label: (item) => `${item.parsed.y} pengajuan`,
          },
        },
      },
      scales: {
        x: {
          grid: { display: false },
          ticks: { font: { size: 11, family: 'Inter' }, color: '#9CA3AF', maxRotation: 45 },
        },
        y: {
          grid: { color: '#F3F4F6', drawBorder: false },
          ticks: { font: { size: 11, family: 'Inter' }, color: '#9CA3AF', precision: 0 },
          beginAtZero: true,
        },
      },
    },
  });
}

// ─── Initial render from PHP data ────────────
(function initChart() {
  const initTotal = <?= json_encode(array_values($init_total)) ?>;
  const labels    = <?= json_encode(array_values($init_total)) ?>.map((_, i) => BULAN_SHORT[i]);
  renderTrendChart(
    <?= json_encode(array_map(fn($i) => (string)($i+1), range(0,11))) ?>,
    initTotal,
    'month'
  );

  // Set default range dates
  const today = new Date();
  const dd = s => String(s).padStart(2,'0');
  const y = today.getFullYear(), m = today.getMonth();
  document.getElementById('range-end').value   = `${y}-${dd(today.getMonth()+1)}-${dd(today.getDate())}`;
  document.getElementById('range-start').value = `${y}-${dd(today.getMonth()+1)}-01`;
})();

// ─── Donut chart ─────────────────────────────
(function initDonut() {
  new Chart(document.getElementById('donutChart').getContext('2d'), {
    type: 'doughnut',
    data: {
      labels: ['Selesai','Diproses','Menunggu','Ditolak'],
      datasets: [{
        data: [<?= $stats['selesai'] ?>,<?= $stats['diproses'] ?>,<?= $stats['pending'] ?>,<?= $stats['ditolak'] ?>],
        backgroundColor: ['#1F8942','#153B68','#FAAC1B','#E53935'],
        borderWidth: 0,
        hoverOffset: 6,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '72%',
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#1C1C1E',
          titleColor: 'rgba(255,255,255,0.7)',
          bodyColor: '#fff',
          padding: 10, cornerRadius: 8,
        },
      },
    },
  });
})();

// ─── DataTables ──────────────────────────────
$(document).ready(function() {
  $('#recentTable').DataTable({
    pageLength: 10,
    order: [[3, 'desc']],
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
