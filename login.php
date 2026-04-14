<?php
/**
 * SIPANDUK - Login Page
 * Responsive Web Layout — iOS-Inspired Design
 */

session_start();

if (isset($_SESSION['user_id']) && isset($_SESSION['user_role'])) {
    $role = $_SESSION['user_role'];
    header($role == 'admin' ? 'Location: admin/dashboard.php' : 'Location: user/dashboard.php');
    exit();
}

require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi!';
    } else {
        $conn = connectDatabase();
        if ($conn) {
            $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
            $stmt->bind_param("ss", $username, $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                if ($user['status'] != 'active') {
                    $error = 'Akun Anda tidak aktif. Hubungi administrator.';
                } else {
                    if (password_verify($password, $user['password'])) {
                        $_SESSION['user_id']      = $user['id'];
                        $_SESSION['username']     = $user['username'];
                        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                        $_SESSION['user_role']    = $user['role'];
                        $_SESSION['user_email']   = $user['email'];

                        $u = $conn->prepare("UPDATE users SET last_login = NOW(), login_attempts = 0 WHERE id = ?");
                        $u->bind_param("i", $user['id']);
                        $u->execute();

                        header($user['role'] == 'admin' ? 'Location: admin/dashboard.php' : 'Location: user/dashboard.php');
                        exit();
                    } else {
                        $u = $conn->prepare("UPDATE users SET login_attempts = login_attempts + 1 WHERE id = ?");
                        $u->bind_param("i", $user['id']);
                        $u->execute();
                        $error = 'Username atau password salah!';
                    }
                }
            } else {
                $error = 'Username atau password salah!';
            }
            $stmt->close();
            closeDatabase($conn);
        } else {
            $error = 'Koneksi database gagal!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk — SIPANDUK</title>
  <meta name="description" content="Masuk ke SIPANDUK — Sistem Pelayanan Administrasi Kependudukan Terpadu DKI Jakarta.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/web.css">
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
  <style>
    body { background: linear-gradient(135deg, var(--blue) 0%, #1a5c3a 100%); }
    .login-layout {
      min-height: 100vh;
      display: grid;
      grid-template-columns: 1fr 520px;
    }
    /* Left decorative panel */
    .login-left {
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 64px;
      color: white;
    }
    .login-left-logo {
      display: flex;
      align-items: center;
      gap: 16px;
      margin-bottom: 64px;
    }
    .login-left-logo-icon {
      width: 52px; height: 52px;
      background: rgba(255,255,255,0.15);
      border: 1px solid rgba(255,255,255,0.25);
      border-radius: 16px;
      overflow: hidden;
      display: flex; align-items: center; justify-content: center;
      flex-shrink: 0;
    }
    .login-left-logo-icon img { width: 40px; height: 40px; object-fit: contain; display: block; }
    .login-left-logo-text { font-size: 22px; font-weight: 800; letter-spacing: -0.01em; }
    .login-left-title { font-size: 44px; font-weight: 800; line-height: 1.15; letter-spacing: -0.03em; margin-bottom: 20px; }
    .login-left-desc { font-size: 16px; color: rgba(255,255,255,0.7); line-height: 1.7; max-width: 380px; margin-bottom: 48px; }
    .login-features { display: flex; flex-direction: column; gap: 16px; }
    .login-feature {
      display: flex; align-items: center; gap: 14px;
      background: rgba(255,255,255,0.08);
      border: 1px solid rgba(255,255,255,0.12);
      border-radius: 14px;
      padding: 14px 20px;
    }
    .login-feature-icon {
      width: 40px; height: 40px;
      background: rgba(255,255,255,0.12);
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      flex-shrink: 0;
    }
    .login-feature-icon svg { width: 20px; height: 20px; color: #fff; }
    .login-feature-text { font-size: 14px; font-weight: 600; color: rgba(255,255,255,0.9); }
    .login-feature-sub  { font-size: 12px; color: rgba(255,255,255,0.5); margin-top: 1px; }

    /* Right form panel */
    .login-right {
      background: #F5F7FA;
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 48px;
      min-height: 100vh;
    }
    .login-form-wrap { max-width: 400px; width: 100%; margin: 0 auto; }
    .login-form-header { margin-bottom: 36px; }
    .login-form-title { font-size: 28px; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 6px; }
    .login-form-sub   { font-size: 14px; color: var(--text-muted); }

    @media (max-width: 900px) {
      .login-layout { grid-template-columns: 1fr; }
      .login-left { display: none; }
      .login-right { padding: 32px 24px; }
      body { background: #F5F7FA; }
    }
  </style>
</head>
<body>
<div class="login-layout">

  <!-- Left Decorative Panel -->
  <div class="login-left">
    <div class="login-left-logo">
      <div class="login-left-logo-icon">
        <img src="assets/disdukcapil_dki.png" alt="Logo Disdukcapil DKI">
      </div>
      <div class="login-left-logo-text">SIPANDUK</div>
    </div>

    <h1 class="login-left-title">Layanan<br>Dokumen<br>Kependudukan</h1>
    <p class="login-left-desc">Urus KTP, Kartu Keluarga, Akta Kelahiran, dan dokumen resmi lainnya secara online, kapan saja dan di mana saja.</p>

    <div class="login-features">
      <div class="login-feature">
        <div class="login-feature-icon">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
        </div>
        <div>
          <div class="login-feature-text">Pengajuan Online</div>
          <div class="login-feature-sub">Tanpa harus antre di kantor</div>
        </div>
      </div>
      <div class="login-feature">
        <div class="login-feature-icon">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
        </div>
        <div>
          <div class="login-feature-text">Pantau Status Real-time</div>
          <div class="login-feature-sub">Notifikasi di setiap tahap proses</div>
        </div>
      </div>
      <div class="login-feature">
        <div class="login-feature-icon">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        </div>
        <div>
          <div class="login-feature-text">Aman & Terenkripsi</div>
          <div class="login-feature-sub">Data pribadi Anda terlindungi</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Right Form Panel -->
  <div class="login-right">
    <div class="login-form-wrap">

      <!-- Mobile Logo -->
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:40px;" class="mobile-logo">
        <img src="assets/disdukcapil_dki.png" alt="Logo Disdukcapil DKI"
          style="width:44px;height:44px;object-fit:contain;border-radius:12px;border:1.5px solid #E5E7EB;background:#F0F4F8;padding:3px;flex-shrink:0;">
        <div>
          <div style="font-size:18px;font-weight:800;color:var(--blue);">SIPANDUK</div>
          <div style="font-size:11px;color:var(--text-muted);">Dukcapil DKI Jakarta</div>
        </div>
      </div>

      <div class="login-form-header">
        <h2 class="login-form-title">Selamat Datang</h2>
        <p class="login-form-sub">Masuk ke akun Anda untuk melanjutkan</p>
      </div>

      <!-- Alerts -->
      <?php if ($error): ?>
      <div class="alert alert-error mb-4" id="login-error">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
      <?php endif; ?>

      <?php if (isset($_GET['registered'])): ?>
      <div class="alert alert-success mb-4" id="register-success">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <span>Registrasi berhasil! Silakan masuk dengan akun Anda.</span>
      </div>
      <?php endif; ?>

      <!-- Login Form -->
      <form method="POST" action="" id="login-form">
        <div style="display:flex;flex-direction:column;gap:16px;margin-bottom:24px;">
          <div class="form-group">
            <label class="form-label" for="username">Username / Email</label>
            <input type="text" id="username" name="username" required
                   class="form-control"
                   placeholder="Masukkan username atau email"
                   autocomplete="username">
          </div>
          <div class="form-group">
            <label class="form-label" for="password">Password</label>
            <div style="position:relative;">
              <input type="password" id="password" name="password" required
                     class="form-control"
                     placeholder="••••••••"
                     autocomplete="current-password"
                     style="padding-right:48px;">
              <button type="button" id="toggle-password"
                      onclick="togglePassword()"
                      style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-faint);padding:0;"
                      aria-label="Tampilkan password">
                <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
          </div>
        </div>

        <button type="submit" id="btn-login" class="btn btn-primary btn-lg w-full" style="font-size:15px;justify-content:center;">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
          Masuk ke Akun
        </button>
      </form>

      <div style="text-align:center;margin-top:24px;font-size:14px;color:var(--text-muted);">
        Belum punya akun?
        <a href="register.php" id="link-register" style="color:var(--blue);font-weight:700;margin-left:4px;">Daftar Sekarang</a>
      </div>

      <div style="text-align:center;margin-top:16px;font-size:14px;color:var(--text-muted);">
        <a href="index.php" id="link-beranda" style="color:var(--blue);font-weight:700;margin-left:4px;">← Kembali Ke Beranda</a>
      </div>

      <div style="margin-top:48px;padding-top:24px;border-top:1px solid var(--border);text-align:center;">
        <p style="font-size:11px;color:var(--text-faint);line-height:1.8;">
          Layanan resmi Dinas Kependudukan dan Pencatatan Sipil<br>
          DKI Jakarta • © <?= date('Y') ?> Dukcapil DKI
        </p>
      </div>

    </div>
  </div>

</div>

<style>
@media (min-width: 901px) {
  .mobile-logo { display: none !important; }
}
</style>

<script>
function togglePassword() {
  const input = document.getElementById('password');
  const btn = document.getElementById('eye-icon');
  if (input.type === 'password') {
    input.type = 'text';
    btn.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>';
  } else {
    input.type = 'password';
    btn.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
  }
}
</script>
</body>
</html>
