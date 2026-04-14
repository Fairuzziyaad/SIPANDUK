<?php
/**
 * SIPANDUK - Halaman Registrasi
 * 
 * Halaman registrasi untuk user/pemohon baru
 * Admin dan petugas dibuat oleh admin
 */

session_start();

// Jika sudah login, redirect
if (isset($_SESSION['user_id'])) {
    header('Location: user/dashboard.php');
    exit();
}

require_once 'config.php';
require_once 'send_otp.php';

$error = '';
$success = '';

// Proses registrasi
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput($_POST['username']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $nama_lengkap = sanitizeInput($_POST['nama_lengkap']);
    $nik = sanitizeInput($_POST['nik']);
    $no_telepon = sanitizeInput($_POST['no_telepon']);
    
    // Validasi
    if (empty($username) || empty($email) || empty($password) || empty($nama_lengkap) || empty($nik)) {
        $error = 'Semua field wajib diisi!';
    } elseif (strlen($username) < 4) {
        $error = 'Username minimal 4 karakter!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } elseif (strlen($nik) != 16 || !is_numeric($nik)) {
        $error = 'NIK harus 16 digit angka!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } elseif ($password !== $password_confirm) {
        $error = 'Password dan konfirmasi password tidak sama!';
    } else {
        $conn = connectDatabase();
        
        if ($conn) {
            // Cek username sudah ada
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = 'Username sudah digunakan!';
            } else {
                $stmt->close();
                
                // Cek email sudah ada
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                if ($stmt->get_result()->num_rows > 0) {
                    $error = 'Email sudah terdaftar!';
                } else {
                    $stmt->close();
                    
                    // Cek NIK sudah ada
                    $stmt = $conn->prepare("SELECT id FROM users WHERE nik = ?");
                    $stmt->bind_param("s", $nik);
                    $stmt->execute();
                    if ($stmt->get_result()->num_rows > 0) {
                        $error = 'NIK sudah terdaftar!';
                    } else {
                        // Hash password
                        $password_hash = password_hash($password, PASSWORD_DEFAULT);
                        
                        // Insert user baru dengan status pending
                        $stmt = $conn->prepare("INSERT INTO users (username, email, password, nama_lengkap, nik, no_telepon, role, status) VALUES (?, ?, ?, ?, ?, ?, 'pemohon', 'pending')");
                        $stmt->bind_param("ssssss", $username, $email, $password_hash, $nama_lengkap, $nik, $no_telepon);
                        
                        if ($stmt->execute()) {
                            $userId = $conn->insert_id;
                            
                            // Generate dan kirim OTP
                            $otpCode = saveOTP($userId, $email, 'registration');
                            if ($otpCode && sendOTPEmail($email, $nama_lengkap, $otpCode, 'registration')) {
                                // Simpan data ke session untuk verifikasi
                                $_SESSION['otp_user_id'] = $userId;
                                $_SESSION['otp_email'] = $email;
                                
                                // Redirect ke halaman verifikasi OTP
                                header('Location: verify_otp.php');
                                exit();
                            } else {
                                // Jika gagal kirim OTP, hapus user dan tampilkan error
                                $deleteStmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                                $deleteStmt->bind_param("i", $userId);
                                $deleteStmt->execute();
                                $deleteStmt->close();
                                
                                $error = 'Registrasi berhasil tetapi gagal mengirim email OTP. Silakan coba lagi.';
                            }
                            
                            // Auto login (opsional)
                            // Atau redirect ke login
                            // header('Location: login.php?registered=1');
                            // exit();
                        } else {
                            $error = 'Registrasi gagal! Silakan coba lagi.';
                        }
                    }
                }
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
  <title>Daftar Akun — SIPANDUK</title>
  <meta name="description" content="Buat akun SIPANDUK untuk mengurus dokumen kependudukan secara online.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/web.css">
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
  <style>
    body { background: linear-gradient(135deg, var(--blue) 0%, #1a5c3a 100%); }
    .register-layout {
      min-height: 100vh;
      display: grid;
      grid-template-columns: 1fr 560px;
    }
    .register-left {
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 64px;
      color: white;
    }
    .register-left-logo { display:flex; align-items:center; gap:16px; margin-bottom:48px; }
    .register-left-logo-icon { width:52px; height:52px; background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.25); border-radius:16px; overflow:hidden; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
    .register-left-logo-icon img { width:40px; height:40px; object-fit:contain; display:block; }
    .register-left-logo-text { font-size:22px; font-weight:800; letter-spacing:-0.01em; }
    .register-left-title { font-size:38px; font-weight:800; line-height:1.2; letter-spacing:-0.03em; margin-bottom:16px; }
    .register-left-desc { font-size:15px; color:rgba(255,255,255,0.7); line-height:1.7; max-width:340px; }
    .register-right {
      background: #F5F7FA;
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 48px;
      min-height: 100vh;
      overflow-y: auto;
    }
    .register-form-wrap { max-width: 440px; width: 100%; margin: 0 auto; }
    @media (max-width: 900px) {
      .register-layout { grid-template-columns: 1fr; }
      .register-left { display: none; }
      .register-right { padding: 32px 24px; }
      body { background: #F5F7FA; }
    }
  </style>
</head>
<body>
<div class="register-layout">

  <!-- Left Decorative Panel -->
  <div class="register-left">
    <div class="register-left-logo">
      <div class="register-left-logo-icon">
        <img src="assets/disdukcapil_dki.png" alt="Logo Disdukcapil DKI">
      </div>
      <div class="register-left-logo-text">SIPANDUK</div>
    </div>
    <h1 class="register-left-title">Buat Akun<br>Baru Sekarang</h1>
    <p class="register-left-desc">Daftarkan diri Anda dan nikmati kemudahan mengurus dokumen kependudukan secara online kapan saja.</p>
    <div style="margin-top:40px; padding:20px; background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.12); border-radius:16px;">
      <div style="font-size:13px; color:rgba(255,255,255,0.6); margin-bottom:12px; font-weight:600; text-transform:uppercase; letter-spacing:0.08em;">Sudah punya akun?</div>
      <a href="login.php" style="display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.2); color:white; font-weight:700; font-size:14px; padding:10px 20px; border-radius:10px; text-decoration:none; transition:background 0.15s;">Masuk ke Akun →</a>
    </div>
  </div>

  <!-- Right Form Panel -->
  <div class="register-right">
    <div class="register-form-wrap">

      <!-- Mobile Logo -->
      <div style="display:flex; align-items:center; gap:12px; margin-bottom:32px;" class="mobile-register-logo">
        <img src="assets/disdukcapil_dki.png" alt="Logo Disdukcapil DKI"
          style="width:44px;height:44px;object-fit:contain;border-radius:12px;border:1.5px solid #E5E7EB;background:#F0F4F8;padding:3px;flex-shrink:0;">
        <div>
          <div style="font-size:18px; font-weight:800; color:var(--blue);">SIPANDUK</div>
          <div style="font-size:11px; color:var(--text-muted);">Dukcapil DKI Jakarta</div>
        </div>
      </div>

      <div style="margin-bottom:28px;">
        <h2 style="font-size:26px; font-weight:800; letter-spacing:-0.02em; margin-bottom:6px;">Daftar Akun Baru</h2>
        <p style="font-size:14px; color:var(--text-muted);">Lengkapi data di bawah ini untuk membuat akun</p>
      </div>

      <!-- Alerts -->
      <?php if ($error): ?>
      <div class="alert alert-error mb-4" id="register-error">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
      <?php endif; ?>

      <?php if ($success): ?>
      <div class="alert alert-success mb-4" id="register-success">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <span><?= $success ?></span>
      </div>
      <?php endif; ?>

      <form method="POST" action="" id="register-form">
        <!-- Account Info -->
        <div style="margin-bottom:20px;">
          <div style="font-size:11px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.08em; margin-bottom:12px;">Informasi Akun</div>
          <div style="display:flex; flex-direction:column; gap:12px;">
            <div class="form-group">
              <label class="form-label" for="username">Username <span class="required">*</span></label>
              <input type="text" id="username" name="username" required minlength="4"
                     class="form-control" placeholder="Minimal 4 karakter"
                     value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label" for="email">Email <span class="required">*</span></label>
              <input type="email" id="email" name="email" required
                     class="form-control" placeholder="email@contoh.com"
                     value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
          </div>
        </div>

        <!-- Personal Data -->
        <div style="margin-bottom:20px;">
          <div style="font-size:11px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.08em; margin-bottom:12px;">Data Pribadi</div>
          <div style="display:flex; flex-direction:column; gap:12px;">
            <div class="form-group">
              <label class="form-label" for="nama_lengkap">Nama Lengkap <span class="required">*</span></label>
              <input type="text" id="nama_lengkap" name="nama_lengkap" required
                     class="form-control" placeholder="Sesuai KTP"
                     value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label" for="nik">NIK (16 Digit) <span class="required">*</span></label>
              <input type="text" id="nik" name="nik" required maxlength="16" pattern="[0-9]{16}"
                     class="form-control" placeholder="3201xxxxxxxxxxxx"
                     value="<?= htmlspecialchars($_POST['nik'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label" for="no_telepon">Nomor Telepon</label>
              <input type="tel" id="no_telepon" name="no_telepon"
                     class="form-control" placeholder="08xxxxxxxxxx"
                     value="<?= htmlspecialchars($_POST['no_telepon'] ?? '') ?>">
            </div>
          </div>
        </div>

        <!-- Password -->
        <div style="margin-bottom:24px;">
          <div style="font-size:11px; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.08em; margin-bottom:12px;">Keamanan</div>
          <div style="display:flex; flex-direction:column; gap:12px;">
            <div class="form-group">
              <label class="form-label" for="password">Password <span class="required">*</span></label>
              <input type="password" id="password" name="password" required minlength="6"
                     class="form-control" placeholder="Minimal 6 karakter"
                     autocomplete="new-password">
            </div>
            <div class="form-group">
              <label class="form-label" for="password_confirm">Konfirmasi Password <span class="required">*</span></label>
              <input type="password" id="password_confirm" name="password_confirm" required minlength="6"
                     class="form-control" placeholder="Ketik ulang password"
                     autocomplete="new-password">
            </div>
          </div>
        </div>

        <button type="submit" id="btn-register" class="btn btn-primary btn-lg w-full" style="font-size:15px; justify-content:center;">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
          Buat Akun Sekarang
        </button>
      </form>

      <div style="text-align:center; margin-top:20px; font-size:14px; color:var(--text-muted);">
        Sudah punya akun?
        <a href="login.php" id="link-login" style="color:var(--blue); font-weight:700; margin-left:4px;">Masuk Sekarang</a>
      </div>

      <div style="margin-top:32px; padding-top:20px; border-top:1px solid var(--border); text-align:center;">
        <p style="font-size:11px; color:var(--text-faint); line-height:1.8;">
          Dengan mendaftar, Anda menyetujui Syarat & Ketentuan<br>dan Kebijakan Privasi Layanan SIPANDUK.
        </p>
      </div>

    </div>
  </div>

</div>

<style>
@media (min-width: 901px) {
  .mobile-register-logo { display: none !important; }
}
</style>

<script>
// Password match validation
document.getElementById('register-form').addEventListener('submit', function(e) {
  const pw = document.getElementById('password').value;
  const pwc = document.getElementById('password_confirm').value;
  if (pw !== pwc) {
    e.preventDefault();
    alert('Password dan konfirmasi password tidak sama!');
    document.getElementById('password_confirm').focus();
  }
});
</script>
</body>
</html>
