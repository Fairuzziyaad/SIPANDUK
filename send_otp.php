<?php
/**
 * SIPANDUK - OTP Helper
 * 
 * Fungsi untuk generate dan kirim OTP via email
 */

require_once 'config.php';

// Import PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Generate kode OTP 6 digit
function generateOTP() {
    return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

// Simpan OTP ke database
function saveOTP($userId, $email, $type = 'registration') {
    $conn = connectDatabase();
    if (!$conn) {
        return false;
    }

    // Hapus OTP lama untuk user yang sama (opsional)
    $deleteStmt = $conn->prepare("DELETE FROM otp_codes WHERE user_id = ? AND type = ? AND used_at IS NULL");
    $deleteStmt->bind_param("is", $userId, $type);
    $deleteStmt->execute();
    $deleteStmt->close();

    // Generate OTP baru
    $code = generateOTP();
    $expiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes')); // OTP berlaku 15 menit

    // Simpan ke database
    $stmt = $conn->prepare("INSERT INTO otp_codes (user_id, email, code, type, expires_at) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $userId, $email, $code, $type, $expiresAt);
    
    if ($stmt->execute()) {
        $stmt->close();
        closeDatabase($conn);
        return $code;
    }
    
    $stmt->close();
    closeDatabase($conn);
    return false;
}

// Kirim OTP via email
function sendOTPEmail($email, $name, $otpCode, $type = 'registration') {
    $autoload = __DIR__ . '/vendor/autoload.php';
    if (!file_exists($autoload)) {
        return false;
    }
    require_once $autoload;

    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        // Konfigurasi SMTP (sesuaikan dengan setting email kamu)
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; // Ganti dengan SMTP server kamu
        $mail->SMTPAuth   = true;
        $mail->Username   = 'fairuzziyaadp@gmail.com'; // Email user
        $mail->Password   = 'bpey vbus gsho zhzl'; // App password Gmail
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Pengirim dan penerima
        $mail->setFrom('noreply@sipanduk.com', 'SIPANDUK');
        $mail->addAddress($email, $name);

        // Konten email
        $mail->isHTML(true);
        
        if ($type === 'registration') {
            $mail->Subject = 'Verifikasi Email - SIPANDUK';
            $mail->Body    = generateOTPEmailTemplate($name, $otpCode, 'registration');
        } else {
            $mail->Subject = 'Reset Password - SIPANDUK';
            $mail->Body    = generateOTPEmailTemplate($name, $otpCode, 'password_reset');
        }

        $mail->AltBody = strip_tags($mail->Body);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("OTP Email failed: " . $mail->ErrorInfo);
        return false;
    }
}

// Template email OTP
function generateOTPEmailTemplate($name, $otpCode, $type) {
    $title = $type === 'registration' ? 'Verifikasi Email Anda' : 'Reset Password Anda';
    $instruction = $type === 'registration' 
        ? 'Gunakan kode di bawah ini untuk verifikasi email dan mengaktifkan akun SIPANDUK Anda.'
        : 'Gunakan kode di bawah ini untuk mereset password akun SIPANDUK Anda.';

    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>{$title}</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #153B68 0%, #1F8942 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
            .otp-code { background: white; border: 2px dashed #1F8942; padding: 20px; text-align: center; margin: 20px 0; border-radius: 10px; }
            .otp-code h2 { font-size: 36px; color: #1F8942; margin: 0; letter-spacing: 5px; }
            .footer { text-align: center; margin-top: 30px; color: #666; font-size: 12px; }
            .logo { font-size: 24px; font-weight: bold; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <div class='logo'>SIPANDUK</div>
                <h1>{$title}</h1>
            </div>
            <div class='content'>
                <p>Hai <strong>{$name}</strong>,</p>
                <p>{$instruction}</p>
                
                <div class='otp-code'>
                    <h2>{$otpCode}</h2>
                </div>
                
                <p><strong>Catatan:</strong></p>
                <ul>
                    <li>Kode OTP berlaku selama 15 menit</li>
                    <li>Jangan bagikan kode ini kepada siapapun</li>
                    <li>Jika Anda tidak merasa melakukan permintaan ini, abaikan email ini</li>
                </ul>
                
                <p>Terima kasih,<br>Tim SIPANDUK</p>
            </div>
            <div class='footer'>
                <p>© 2026 SIPANDUK - Sistem Informasi Pelayanan Administrasi Kependudukan</p>
                <p>Email ini dikirim secara otomatis, jangan balas email ini.</p>
            </div>
        </div>
    </body>
    </html>";
}

// Verifikasi OTP
function verifyOTP($userId, $code, $type = 'registration') {
    $conn = connectDatabase();
    if (!$conn) {
        return false;
    }

    $stmt = $conn->prepare("SELECT * FROM otp_codes WHERE user_id = ? AND code = ? AND type = ? AND used_at IS NULL AND expires_at > NOW()");
    $stmt->bind_param("iss", $userId, $code, $type);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Tandai OTP sebagai digunakan
        $updateStmt = $conn->prepare("UPDATE otp_codes SET used_at = NOW() WHERE user_id = ? AND code = ? AND type = ?");
        $updateStmt->bind_param("iss", $userId, $code, $type);
        $updateStmt->execute();
        $updateStmt->close();
        
        $stmt->close();
        closeDatabase($conn);
        return true;
    }
    
    $stmt->close();
    closeDatabase($conn);
    return false;
}
?>
