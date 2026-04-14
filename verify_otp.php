<?php
/**
 * SIPANDUK - Verifikasi OTP (Redesigned UI)
 * Backend logic preserved exactly as-is.
 */

session_start();

if (!isset($_SESSION['otp_user_id']) || !isset($_SESSION['otp_email'])) {
    header('Location: register.php');
    exit();
}

require_once 'config.php';
require_once 'send_otp.php';

$error   = '';
$success = '';
$userId  = $_SESSION['otp_user_id'];
$email   = $_SESSION['otp_email'];

// Verifikasi OTP
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['otp_code'])) {
    $otp_code = sanitizeInput($_POST['otp_code']);

    if (empty($otp_code)) {
        $error = 'Kode OTP harus diisi!';
    } elseif (strlen($otp_code) != 6 || !is_numeric($otp_code)) {
        $error = 'Kode OTP harus 6 digit angka!';
    } else {
        if (verifyOTP($userId, $otp_code, 'registration')) {
            $conn = connectDatabase();
            if ($conn) {
                $stmt = $conn->prepare("UPDATE users SET status = 'active', email_verified_at = NOW() WHERE id = ?");
                $stmt->bind_param("i", $userId);
                if ($stmt->execute()) {
                    $success = 'Email berhasil diverifikasi! Akun Anda sudah aktif. Mengalihkan ke halaman login…';
                    unset($_SESSION['otp_user_id']);
                    unset($_SESSION['otp_email']);
                    header('refresh:3;url=login.php');
                } else {
                    $error = 'Gagal mengaktifkan akun. Silakan coba lagi.';
                }
                $stmt->close();
                closeDatabase($conn);
            } else {
                $error = 'Koneksi database gagal!';
            }
        } else {
            $error = 'Kode OTP tidak valid atau sudah kadaluarsa!';
        }
    }
}

// Kirim ulang OTP
if (isset($_POST['resend_otp'])) {
    $conn = connectDatabase();
    if ($conn) {
        $stmt = $conn->prepare("SELECT nama_lengkap FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $u    = $result->fetch_assoc();
            $name = $u['nama_lengkap'];
            $otpCode = saveOTP($userId, $email, 'registration');
            if ($otpCode && sendOTPEmail($email, $name, $otpCode, 'registration')) {
                header('Location: verify_otp.php?resend=1');
                exit();
            } else {
                $error = 'Gagal mengirim email. Silakan coba lagi.';
            }
        }
        $stmt->close();
        closeDatabase($conn);
    } else {
        $error = 'Koneksi database gagal!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verifikasi OTP — SIPANDUK</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', system-ui, sans-serif;
      background: #F4F6FA;
      min-height: 100vh;
      display: flex; align-items: center; justify-content: center;
      padding: 24px;
      -webkit-font-smoothing: antialiased;
    }

    .otp-page {
      width: 100%; max-width: 420px;
    }

    /* Auth card */
    .auth-card {
      background: #fff;
      border-radius: 20px;
      box-shadow: 0 4px 24px rgba(0,0,0,0.08);
      overflow: hidden;
    }

    .auth-card-header {
      background: linear-gradient(135deg, #153B68 0%, #1B4B8A 100%);
      padding: 28px 28px 24px;
      text-align: center;
    }

    .auth-card-icon {
      width: 72px; height: 72px;
      background: rgba(255,255,255,0.15);
      border: 1.5px solid rgba(255,255,255,0.25);
      border-radius: 20px;
      overflow: hidden;
      margin: 0 auto 14px;
      display: flex; align-items: center; justify-content: center;
    }
    .auth-card-icon img { width: 56px; height: 56px; object-fit: contain; display: block; }

    .auth-card-title {
      color: #fff;
      font-size: 20px; font-weight: 800;
      letter-spacing: -0.02em;
      margin-bottom: 4px;
    }

    .auth-card-sub {
      color: rgba(255,255,255,0.6);
      font-size: 13px;
    }

    .auth-card-body { padding: 24px 28px 28px; }

    /* Email info */
    .email-info {
      background: #E8EFF7;
      border-radius: 12px;
      padding: 12px 14px;
      margin-bottom: 20px;
      display: flex; align-items: center; gap: 10px;
      font-size: 13px; color: #153B68;
    }

    .email-info-icon { font-size: 18px; flex-shrink: 0; }
    .email-info-label { font-weight: 500; color: #6B7280; font-size: 11px; }
    .email-info-value { font-weight: 700; }

    /* Alert */
    .alert {
      display: flex; align-items: flex-start; gap: 10px;
      padding: 12px 14px; border-radius: 12px;
      font-size: 13px; line-height: 1.5;
      margin-bottom: 16px;
    }
    .alert-error   { background: #FDECEA; color: #991b1b; border: 1px solid #FCA5A5; }
    .alert-success { background: #E6F4EA; color: #14532d; border: 1px solid #A7F3D0; }
    .alert-icon    { flex-shrink: 0; font-size: 16px; margin-top: 1px; }

    /* OTP inputs */
    .otp-label {
      text-align: center; font-size: 14px; font-weight: 600;
      color: #374151; margin-bottom: 14px;
    }

    .otp-inputs {
      display: flex; justify-content: center; gap: 9px;
      margin-bottom: 8px;
    }

    .otp-input {
      width: 50px; height: 58px;
      text-align: center;
      font-size: 22px; font-weight: 700;
      border: 2px solid #E5E7EB;
      border-radius: 14px;
      outline: none;
      transition: border-color 0.15s, box-shadow 0.15s;
      background: #F9FAFB;
      color: #1C1C1E;
      font-family: inherit;
    }

    .otp-input:focus {
      border-color: #153B68;
      box-shadow: 0 0 0 4px rgba(21,59,104,0.10);
      background: #fff;
    }

    .otp-input.filled { border-color: #1F8942; background: #fff; }
    .otp-input.filled:focus { border-color: #1F8942; box-shadow: 0 0 0 4px rgba(31,137,66,0.10); }

    .otp-hint {
      text-align: center; font-size: 11px;
      color: #9CA3AF; margin-bottom: 20px;
    }

    /* Submit button */
    .btn-submit {
      width: 100%;
      padding: 13px;
      background: #153B68;
      color: #fff;
      border: none; cursor: pointer;
      border-radius: 12px;
      font-size: 15px; font-weight: 700;
      font-family: inherit;
      transition: background 0.15s, transform 0.1s;
      display: flex; align-items: center; justify-content: center; gap: 8px;
    }

    .btn-submit:hover { background: #1B4B8A; }
    .btn-submit:active { transform: scale(0.97); }

    /* Countdown & resend */
    .countdown-area {
      margin-top: 16px; text-align: center;
    }

    .countdown-text { font-size: 13px; color: #6B7280; }
    .countdown-time { font-weight: 700; color: #1F8942; }
    .countdown-time.warn  { color: #FAAC1B; }
    .countdown-time.urgent { color: #E53935; }

    .resend-area { margin-top: 12px; text-align: center; display: none; }

    .btn-resend {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 8px 18px;
      background: none; border: 1.5px solid #1F8942;
      border-radius: 10px;
      color: #1F8942; font-size: 13px; font-weight: 600;
      cursor: pointer; font-family: inherit;
      transition: background 0.15s;
    }

    .btn-resend:hover { background: #E6F4EA; }

    .divider {
      border: none;
      border-top: 1px solid #F3F4F6;
      margin: 20px 0;
    }

    .back-link {
      display: block; text-align: center;
      font-size: 13px; color: #9CA3AF;
      text-decoration: none;
      transition: color 0.15s;
    }

    .back-link:hover { color: #153B68; }

    /* Success state */
    .success-state { text-align: center; padding: 12px 0; }
    .success-icon {
      width: 64px; height: 64px;
      background: #E6F4EA; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto 16px;
      font-size: 32px;
    }
    .success-title { font-size: 20px; font-weight: 800; color: #14532d; margin-bottom: 8px; }
    .success-sub   { font-size: 13px; color: #6B7280; line-height: 1.6; }

    .loader-bar {
      height: 3px; background: #E6F4EA; border-radius: 999px;
      margin: 20px 0 0;
      overflow: hidden;
    }
    .loader-bar-fill {
      height: 100%; background: #1F8942; border-radius: 999px;
      width: 0%;
      animation: loadBar 3s linear forwards;
    }
    @keyframes loadBar { to { width: 100%; } }
  </style>
</head>
<body>
<div class="otp-page">
  <div class="auth-card">

    <!-- Header -->
    <div class="auth-card-header">
      <div class="auth-card-icon">
        <img src="assets/disdukcapil_dki.png" alt="Logo Disdukcapil DKI Jakarta">
      </div>
      <div class="auth-card-title">Verifikasi Email</div>
      <div class="auth-card-sub">SIPANDUK · Dukcapil DKI Jakarta</div>
    </div>

    <!-- Body -->
    <div class="auth-card-body">

      <?php if ($success): ?>
      <!-- SUCCESS STATE -->
      <div class="success-state">
        <div class="success-icon">✅</div>
        <div class="success-title">Verifikasi Berhasil!</div>
        <div class="success-sub"><?= htmlspecialchars($success) ?></div>
        <div class="loader-bar"><div class="loader-bar-fill"></div></div>
      </div>

      <?php else: ?>

      <!-- Email info -->
      <div class="email-info">
        <div class="email-info-icon">✉️</div>
        <div>
          <div class="email-info-label">Kode OTP dikirim ke</div>
          <div class="email-info-value"><?= htmlspecialchars($email) ?></div>
        </div>
      </div>

      <!-- Error -->
      <?php if ($error): ?>
      <div class="alert alert-error">
        <span class="alert-icon">⚠️</span>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
      <?php endif; ?>

      <!-- OTP Form -->
      <form method="POST" id="otpForm">
        <div class="otp-label">Masukkan 6 digit kode OTP:</div>

        <div class="otp-inputs" id="otpInputs">
          <?php for ($i = 1; $i <= 6; $i++): ?>
          <input type="text" inputmode="numeric" maxlength="1" required
            id="otp<?= $i ?>" class="otp-input"
            autocomplete="one-time-code"
            aria-label="Digit OTP ke-<?= $i ?>">
          <?php endfor; ?>
        </div>

        <input type="hidden" name="otp_code" id="otp_code">
        <p class="otp-hint">Kode berlaku 15 menit · Tempel (Ctrl+V) untuk isi otomatis</p>

        <button type="submit" class="btn-submit" id="submitBtn">
          <span>✓</span> Verifikasi OTP
        </button>
      </form>

      <!-- Countdown -->
      <div class="countdown-area">
        <div id="countdownWrap" class="countdown-text">
          Kode kadaluarsa dalam <span id="countdown" class="countdown-time">15:00</span>
        </div>
        <div class="resend-area" id="resendArea">
          <p style="font-size:13px;color:#6B7280;margin-bottom:10px;">Tidak menerima kode?</p>
          <form method="POST">
            <button type="submit" name="resend_otp" class="btn-resend" id="resendBtn">
              🔄 Kirim Ulang OTP
            </button>
          </form>
        </div>
      </div>

      <hr class="divider">
      <a href="register.php" class="back-link">← Kembali ke Pendaftaran</a>

      <?php endif; ?>

    </div>
  </div>
</div>

<script>
// ─── OTP Input logic ─────────────────────────
const inputs = document.querySelectorAll('.otp-input');

inputs.forEach((input, idx) => {
  input.addEventListener('input', () => {
    input.value = input.value.replace(/\D/g,'');
    if (input.value && idx < inputs.length - 1) inputs[idx + 1].focus();
    input.classList.toggle('filled', !!input.value);
    syncHidden();
  });

  input.addEventListener('keydown', (e) => {
    if (e.key === 'Backspace' && !input.value && idx > 0) {
      inputs[idx - 1].focus();
    }
  });
});

// Paste support
document.getElementById('otpInputs').addEventListener('paste', (e) => {
  e.preventDefault();
  const text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g,'').slice(0,6);
  text.split('').forEach((d,i) => {
    if (inputs[i]) { inputs[i].value = d; inputs[i].classList.add('filled'); }
  });
  const last = Math.min(text.length, 5);
  inputs[last].focus();
  syncHidden();
});

function syncHidden() {
  document.getElementById('otp_code').value = [...inputs].map(i => i.value).join('');
}

// Auto focus first
if (inputs[0]) inputs[0].focus();

// If resend parameter: reset inputs
if (location.search.includes('resend')) {
  inputs.forEach(i => { i.value = ''; i.classList.remove('filled'); });
  syncHidden();
  if (inputs[0]) inputs[0].focus();
}

// ─── Countdown ───────────────────────────────
let timeLeft = 15 * 60;
const cdEl    = document.getElementById('countdown');
const cdWrap  = document.getElementById('countdownWrap');
const rsArea  = document.getElementById('resendArea');

const timer = setInterval(() => {
  if (timeLeft <= 0) {
    clearInterval(timer);
    cdWrap.style.display = 'none';
    rsArea.style.display = 'block';
    return;
  }
  const m = Math.floor(timeLeft / 60);
  const s = timeLeft % 60;
  cdEl.textContent = m + ':' + String(s).padStart(2,'0');
  cdEl.className = 'countdown-time' + (timeLeft <= 60 ? ' urgent' : timeLeft <= 300 ? ' warn' : '');
  timeLeft--;
}, 1000);
</script>
</body>
</html>
