# SIPANDUK 🏛️

**Sistem Informasi Pengajuan Dokumen Kependudukan**

Aplikasi web berbasis PHP Native untuk membantu masyarakat dalam mengajukan permohonan dokumen kependudukan secara online kepada Dinas Kependudukan dan Pencatatan Sipil (Dukcapil) DKI Jakarta.

---

## 📋 Deskripsi

SIPANDUK adalah platform digital yang mempermudah proses pengajuan dokumen kependudukan seperti Kartu Keluarga (KK), KTP-el, Akta Kelahiran, dan dokumen kependudukan lainnya. Masyarakat dapat mengajukan permohonan, melacak status, dan mendapatkan notifikasi melalui email—tanpa harus datang langsung ke kantor.

---

## ✨ Fitur Utama

### 👤 Modul Masyarakat (User)
- Registrasi & Login dengan verifikasi OTP via email
- Dashboard status pengajuan secara real-time
- Form pengajuan dokumen kependudukan dinamis (sesuai jenis dokumen & jenis pengajuan)
- Upload dokumen persyaratan (JPG, PNG, PDF)
- Riwayat pengajuan lengkap
- Halaman profil pribadi

### 🛡️ Modul Admin (Petugas Dukcapil)
- Dashboard statistik pengajuan
- Manajemen & verifikasi pengajuan masuk
- Detail pengajuan dengan pengecekan kelengkapan dokumen
- Update status pengajuan (Verifikasi → Proses → Selesai / Tolak)
- Notifikasi email otomatis saat status berubah
- Manajemen data pengguna
- Export laporan ke Excel & PDF

---

## 🛠️ Tech Stack

| Layer       | Teknologi                            |
|-------------|--------------------------------------|
| Backend     | PHP Native (no framework)            |
| Database    | MySQL / MariaDB                      |
| Frontend    | HTML5, Tailwind CSS v3               |
| Email       | PHPMailer (Gmail SMTP / Mailtrap)    |
| PDF Export  | Dompdf                               |
| Icons       | Heroicons / SVG inline               |
| Web Server  | Apache (Laragon / XAMPP)             |

---

## ⚙️ Instalasi Lokal

### Prasyarat
- PHP >= 7.4
- MySQL / MariaDB
- Composer
- Laragon / XAMPP / WAMP

### Langkah Instalasi

**1. Clone repository**
```bash
git clone https://github.com/USERNAME/SIPANDUK.git
cd SIPANDUK
```

**2. Install dependensi PHP**
```bash
composer install
```

**3. Setup database**

Buat database baru di phpMyAdmin atau MySQL CLI:
```sql
CREATE DATABASE sipanduk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Kemudian import file SQL:
```bash
mysql -u root -p sipanduk < sipanduk_simple.sql
```

Jalankan juga migration tambahan jika ada:
```bash
mysql -u root -p sipanduk < create_otp_table.sql
mysql -u root -p sipanduk < add_email_verified_column.sql
mysql -u root -p sipanduk < alter_users_status.sql
```

**4. Konfigurasi database**
```bash
cp config.example.php config.php
```

Edit `config.php` dan sesuaikan:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // username MySQL Anda
define('DB_PASS', '');          // password MySQL Anda
define('DB_NAME', 'sipanduk');
define('BASE_URL', 'http://localhost/SIPANDUK/');
```

**5. Konfigurasi email (opsional)**
```bash
cp mailtrap_config.example.php mailtrap_config.local.php
```

Edit `mailtrap_config.local.php` dengan kredensial SMTP Anda (Gmail App Password atau Mailtrap).

**6. Buat folder uploads**
```bash
mkdir uploads
mkdir user/uploads
```
Pastikan folder `uploads/` memiliki permission write.

**7. Akses aplikasi**

Buka browser dan akses: `http://localhost/SIPANDUK/`

---

## 📁 Struktur Proyek

```
SIPANDUK/
├── admin/                  # Panel admin (petugas Dukcapil)
│   ├── dashboard.php
│   ├── pengajuan.php
│   ├── detail_pengajuan.php
│   ├── users.php
│   ├── export_excel.php
│   └── export_pdf.php
├── user/                   # Panel pengguna (masyarakat)
│   ├── dashboard.php
│   ├── pengajuan_baru.php
│   ├── riwayat_pengajuan.php
│   ├── detail_pengajuan.php
│   └── profil.php
├── assets/                 # Aset statis
│   ├── css/
│   └── disdukcapil_dki.png
├── vendor/                 # Composer dependencies (tidak di-commit)
├── uploads/                # File upload pengguna (tidak di-commit)
├── index.php               # Entry point / redirect ke login
├── login.php               # Halaman login
├── register.php            # Halaman registrasi
├── verify_otp.php          # Verifikasi OTP
├── send_otp.php            # Kirim OTP via email
├── auth_check.php          # Helper autentikasi & otorisasi
├── download.php            # Download file dokumen
├── upload_handler.php      # Handler upload file
├── config.php              # Konfigurasi DB (TIDAK di-commit, lihat config.example.php)
├── config.example.php      # Template konfigurasi database
├── mailtrap_config.example.php  # Template konfigurasi email
├── composer.json           # Dependensi Composer
├── sipanduk_simple.sql     # Skema database utama
├── create_otp_table.sql    # Migration tabel OTP
├── add_email_verified_column.sql
└── alter_users_status.sql
```

---

## 🔒 Keamanan

- File `config.php` dan `mailtrap_config.local.php` **tidak di-upload ke GitHub** (lihat `.gitignore`)
- Password database dan SMTP tersimpan hanya di lokal
- Input pengguna di-sanitasi untuk mencegah XSS & SQL Injection
- Session-based authentication dengan pemisahan role (admin / user)
- File upload divalidasi tipe & ukurannya

---

## 👨‍💻 Pengembang

Dikembangkan sebagai proyek SMK — Sistem Informasi Layanan Dukcapil DKI Jakarta.

---

## 📄 Lisensi

Proyek ini bersifat edukatif / open-source untuk keperluan pembelajaran.
