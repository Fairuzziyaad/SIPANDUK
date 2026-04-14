<?php
/**
 * SIPANDUK - Kelola Pengguna (Admin)
 * UI redesigned to match dashboard system. Backend logic preserved exactly.
 */

require_once '../auth_check.php';
require_once '../config.php';

checkAuth('admin');

$user = getCurrentUser(true);
$conn = connectDatabase();

$error   = '';
$success = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);

    if ($action === 'toggle_status' && $user_id) {
        $new_status = $_POST['new_status'];
        $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ? AND id != ?");
        $stmt->bind_param('sii', $new_status, $user_id, $user['id']);
        $success = $stmt->execute() ? 'Status pengguna berhasil diubah.' : '';
        $error   = $stmt->execute() ? '' : 'Gagal mengubah status pengguna.';
        $stmt->close();
    } elseif ($action === 'delete_user' && $user_id) {
        if ($user_id === (int)$user['id']) {
            $error = 'Tidak dapat menghapus akun sendiri.';
        } else {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param('i', $user_id);
            $success = $stmt->execute() ? 'Pengguna berhasil dihapus.' : '';
            $error   = $stmt->execute() ? '' : 'Gagal menghapus pengguna.';
            $stmt->close();
        }
    } elseif ($action === 'add_user') {
        $username     = sanitizeInput($_POST['username']);
        $email        = sanitizeInput($_POST['email']);
        $password     = $_POST['password'];
        $nama_lengkap = sanitizeInput($_POST['nama_lengkap']);
        $role         = $_POST['role'];

        if (empty($username) || empty($email) || empty($password) || empty($nama_lengkap) || empty($role)) {
            $error = 'Semua kolom wajib diisi.';
        } elseif (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter.';
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param('s', $username);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = 'Username sudah digunakan.';
            } else {
                $stmt->close();
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->bind_param('s', $email);
                $stmt->execute();
                if ($stmt->get_result()->num_rows > 0) {
                    $error = 'Email sudah terdaftar.';
                } else {
                    $pw_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT INTO users (username, email, password, nama_lengkap, role, status) VALUES (?, ?, ?, ?, ?, 'active')");
                    $stmt->bind_param('sssss', $username, $email, $pw_hash, $nama_lengkap, $role);
                    $success = $stmt->execute() ? 'Pengguna baru berhasil ditambahkan.' : '';
                    $error   = (!$success) ? 'Gagal menambahkan pengguna.' : '';
                }
            }
            $stmt->close();
        }
    }
}

// Fetch users
$users_list = $conn->query("SELECT * FROM users ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

// Stats
$stats = [
    'total'   => $conn->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'],
    'admin'   => $conn->query("SELECT COUNT(*) c FROM users WHERE role='admin'")->fetch_assoc()['c'],
    'pemohon' => $conn->query("SELECT COUNT(*) c FROM users WHERE role='pemohon'")->fetch_assoc()['c'],
    'active'  => $conn->query("SELECT COUNT(*) c FROM users WHERE status='active'")->fetch_assoc()['c'],
];

closeDatabase($conn);

$active_page = 'users';

function roleBadge(string $role): string {
    $map = [
        'admin'   => ['Admin',   'badge-diverifikasi'],
        'petugas' => ['Petugas', 'badge-diproses'],
        'pemohon' => ['Pemohon', 'badge-selesai'],
    ];
    [$label, $cls] = $map[$role] ?? [ucfirst($role), 'badge-pending'];
    return "<span class=\"badge $cls\">$label</span>";
}

function statusBadge(string $status): string {
    return $status === 'active'
        ? '<span class="badge badge-selesai">Aktif</span>'
        : '<span class="badge badge-ditolak">Nonaktif</span>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Pengguna — SIPANDUK Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/admin.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <link rel="stylesheet" href="https://cdn.datatables.net/2.3.7/css/dataTables.dataTables.min.css">
  <script src="https://cdn.datatables.net/2.3.7/js/dataTables.min.js"></script>
  <style>
    /* Avatar circle */
    .user-avatar {
      width: 36px; height: 36px;
      border-radius: 50%;
      background: var(--blue-light);
      color: var(--blue);
      display: inline-flex; align-items: center; justify-content: center;
      font-size: 13px; font-weight: 700;
      flex-shrink: 0;
      border: 1.5px solid rgba(21,59,104,0.12);
    }

    .user-cell { display: flex; align-items: center; gap: 10px; }
    .user-cell-info { min-width: 0; }

    /* Inline action buttons in table */
    .btn-toggle-active {
      background: var(--yellow-light); color: #92400e;
      border: 1px solid #FDE68A;
    }
    .btn-toggle-active:hover { background: #FDE68A; }

    .btn-toggle-inactive {
      background: var(--green-light); color: var(--green);
      border: 1px solid #A7F3D0;
    }
    .btn-toggle-inactive:hover { background: #A7F3D0; }

    /* Modal form grid */
    .modal-form-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px;
    }

    @media (max-width: 560px) {
      .modal-form-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
<div class="site-layout">

  <?php include '../assets/admin_sidebar.php'; ?>

  <div class="main-wrapper">
    <!-- Header -->
    <header class="top-header">
      <button class="header-menu-btn" onclick="openSidebar()" aria-label="Buka menu">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div>
        <div class="header-title">Kelola Pengguna</div>
        <div class="header-sub"><?= count($users_list) ?> pengguna terdaftar</div>
      </div>
      <div class="header-actions">
        <button id="btnAddUser" class="btn btn-primary btn-sm">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Tambah Pengguna
        </button>
      </div>
    </header>

    <div class="page-content">

      <!-- Alerts -->
      <?php if ($error): ?>
      <div class="alert alert-error mb-16">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
      <?php endif; ?>
      <?php if ($success): ?>
      <div class="alert alert-success mb-16">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0"><polyline points="20 6 9 17 4 12"/></svg>
        <span><?= htmlspecialchars($success) ?></span>
      </div>
      <?php endif; ?>

      <!-- Stats -->
      <div class="stats-grid mb-24">
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#E8EFF7;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#153B68" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
          <div class="stat-card-value" style="color:#153B68;"><?= $stats['total'] ?></div>
          <div class="stat-card-label">Total Pengguna</div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#FDECEA;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#991b1b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          </div>
          <div class="stat-card-value" style="color:#991b1b;"><?= $stats['admin'] ?></div>
          <div class="stat-card-label">Administrator</div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#E6F4EA;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#14532d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </div>
          <div class="stat-card-value" style="color:#14532d;"><?= $stats['pemohon'] ?></div>
          <div class="stat-card-label">Pemohon</div>
        </div>
        <div class="stat-card">
          <div class="stat-card-icon" style="background:#EDE9FE;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#5b21b6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
          </div>
          <div class="stat-card-value" style="color:#5b21b6;"><?= $stats['active'] ?></div>
          <div class="stat-card-label">Pengguna Aktif</div>
        </div>
      </div>

      <!-- Users Table -->
      <div class="table-wrapper">
        <table id="usersTable" class="display" style="width:100%">
          <thead>
            <tr>
              <th>Pengguna</th>
              <th>Username</th>
              <th>Role</th>
              <th>Status</th>
              <th>Bergabung</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users_list as $u): ?>
            <tr>
              <td>
                <div class="user-cell">
                  <div class="user-avatar"><?= strtoupper(substr($u['nama_lengkap'], 0, 1)) ?></div>
                  <div class="user-cell-info">
                    <div class="cell-primary"><?= htmlspecialchars($u['nama_lengkap']) ?></div>
                    <div class="cell-secondary"><?= htmlspecialchars($u['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><span class="cell-mono">@<?= htmlspecialchars($u['username']) ?></span></td>
              <td><?= roleBadge($u['role']) ?></td>
              <td><?= statusBadge($u['status']) ?></td>
              <td>
                <div class="cell-primary"><?= date('d M Y', strtotime($u['created_at'])) ?></div>
                <div class="cell-secondary"><?= date('H:i', strtotime($u['created_at'])) ?></div>
              </td>
              <td>
                <?php if ((int)$u['id'] !== (int)$user['id']): ?>
                <div class="action-group">
                  <!-- Toggle status -->
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <input type="hidden" name="new_status" value="<?= $u['status'] === 'active' ? 'inactive' : 'active' ?>">
                    <button type="submit"
                      class="btn btn-xs <?= $u['status'] === 'active' ? 'btn-toggle-active' : 'btn-toggle-inactive' ?>"
                      onclick="return confirm('Ubah status pengguna ini?')">
                      <?= $u['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?>
                    </button>
                  </form>
                  <!-- Delete -->
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <button type="submit" class="btn btn-xs btn-danger"
                      onclick="return confirm('Pengguna dan semua data terkait akan dihapus permanen. Yakin?')">
                      Hapus
                    </button>
                  </form>
                </div>
                <?php else: ?>
                <span style="font-size:12px;color:#9CA3AF;font-weight:500;">Akun Anda</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    </div><!-- /page-content -->
  </div><!-- /main-wrapper -->
</div><!-- /site-layout -->

<!-- Add User Modal -->
<div class="modal-backdrop" id="addUserModal">
  <div class="modal" id="addUserModalBox">
    <div class="modal-header">
      <h2 class="modal-title">Tambah Pengguna Baru</h2>
      <button class="modal-close" id="btnCloseModal" aria-label="Tutup">&times;</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="action" value="add_user">

        <div class="modal-form-grid">
          <div class="form-group">
            <label class="form-label">Nama Lengkap <span class="req">*</span></label>
            <input type="text" name="nama_lengkap" required class="form-control" placeholder="Sesuai identitas resmi">
          </div>
          <div class="form-group">
            <label class="form-label">Username <span class="req">*</span></label>
            <input type="text" name="username" required class="form-control" placeholder="Username unik">
          </div>
          <div class="form-group">
            <label class="form-label">Email <span class="req">*</span></label>
            <input type="email" name="email" required class="form-control" placeholder="email@contoh.com">
          </div>
          <div class="form-group">
            <label class="form-label">Password <span class="req">*</span></label>
            <input type="password" name="password" required class="form-control" placeholder="Min. 6 karakter">
          </div>
          <div class="form-group" style="grid-column: 1 / -1;">
            <label class="form-label">Role <span class="req">*</span></label>
            <select name="role" required class="form-control">
              <option value="">-- Pilih Role --</option>
              <option value="admin">Administrator</option>
              <option value="petugas">Petugas</option>
              <option value="pemohon">Pemohon</option>
            </select>
          </div>
        </div>

        <div class="alert alert-info" style="margin-top: 4px;">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          <span style="font-size:12px;">Pengguna yang ditambahkan langsung berstatus aktif tanpa verifikasi OTP.</span>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" id="btnCancelModal" class="btn btn-outline">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
      </div>
    </form>
  </div>
</div>

<script>
// ─── Modal control ──────────────────────────
const modal    = document.getElementById('addUserModal');
const openBtn  = document.getElementById('btnAddUser');
const closeBtn = document.getElementById('btnCloseModal');
const cancelBtn= document.getElementById('btnCancelModal');

function openModal()  { modal.classList.add('open'); }
function closeModal() { modal.classList.remove('open'); }

openBtn.addEventListener('click', openModal);
closeBtn.addEventListener('click', closeModal);
cancelBtn.addEventListener('click', closeModal);
modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });

// ─── DataTables ──────────────────────────────
$(document).ready(function() {
  $('#usersTable').DataTable({
    responsive: true,
    pageLength: 10,
    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
    order: [[4, 'desc']],
    language: {
      search: '', searchPlaceholder: 'Cari pengguna...',
      lengthMenu: 'Tampilkan _MENU_ data',
      info: 'Data _START_–_END_ dari _TOTAL_',
      paginate: { previous: '‹', next: '›' },
      zeroRecords: 'Tidak ada pengguna ditemukan',
      emptyTable: 'Belum ada data pengguna',
    },
    dom: '<"dt-toolbar"fl>rtip',
    columnDefs: [
      { orderable: false, targets: [5] },  // Aksi column not sortable
    ],
  });
});

// ─── Sidebar (mobile) ────────────────────────
function openSidebar()  { document.getElementById('adminSidebar').classList.add('open'); document.getElementById('sidebarOverlay').classList.add('show'); }
function closeSidebar() { document.getElementById('adminSidebar').classList.remove('open'); document.getElementById('sidebarOverlay').classList.remove('show'); }
</script>
</body>
</html>
