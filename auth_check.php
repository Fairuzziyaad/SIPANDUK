<?php
/**
 * SIPANDUK - Auth Check
 * 
 * File ini digunakan untuk mengecek apakah user sudah login
 * Include file ini di setiap halaman yang memerlukan autentikasi
 * 
 * Contoh penggunaan:
 * require_once '../auth_check.php';
 * checkAuth(); // Cek login saja
 * checkAuth('admin'); // Cek login dan role admin
 * checkAuth(['admin', 'petugas']); // Cek login dan role admin atau petugas
 */

// Mulai session jika belum
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Fungsi untuk mengecek autentikasi user
 * 
 * @param mixed $required_role Role yang diizinkan (string atau array)
 * @return void Redirect ke login jika tidak terautentikasi
 */
function checkAuth($required_role = null) {
    // Cek apakah user sudah login
    if (!isset($_SESSION['user_id'])) {
        // Simpan URL yang diminta untuk redirect setelah login
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        
        // Redirect ke login
        header('Location: ' . getLoginUrl());
        exit();
    }
    
    // Jika ada role yang required, cek role user
    if ($required_role !== null) {
        // Cek apakah user_role ada di session
        if (!isset($_SESSION['user_role'])) {
            // Jika tidak ada, redirect ke login
            header('Location: ' . getLoginUrl());
            exit();
        }
        
        $user_role = $_SESSION['user_role'];
        
        // Jika required_role adalah array
        if (is_array($required_role)) {
            if (!in_array($user_role, $required_role)) {
                // Role tidak sesuai
                accessDenied();
            }
        } else {
            // Jika required_role adalah string
            if ($user_role !== $required_role) {
                // Role tidak sesuai
                accessDenied();
            }
        }
    }
}

/**
 * Fungsi untuk mendapatkan URL login
 * Menyesuaikan dengan lokasi file saat ini
 */
function getLoginUrl() {
    // Dapatkan base URL
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    
    // Dapatkan path ke root SIPANDUK
    $script_name = $_SERVER['SCRIPT_NAME'];
    $path_parts = explode('/', $script_name);
    
    // Cari index SIPANDUK
    $sipanduk_index = array_search('SIPANDUK', $path_parts);
    
    if ($sipanduk_index !== false) {
        // Ambil path sampai SIPANDUK
        $base_path = implode('/', array_slice($path_parts, 0, $sipanduk_index + 1));
        return $protocol . '://' . $host . $base_path . '/login.php';
    }
    
    // Fallback: gunakan relative path
    $current_path = $_SERVER['PHP_SELF'];
    $depth = substr_count(dirname($current_path), '/') - substr_count('/SIPANDUK', '/');
    $prefix = str_repeat('../', max(0, $depth));
    return $prefix . 'login.php';
}

/**
 * Fungsi untuk menampilkan halaman access denied
 */
function accessDenied() {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Akses Ditolak - SIPANDUK</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Poppins', sans-serif; }
        </style>
    </head>
    <body class="bg-gradient-to-br from-red-50 to-orange-50 min-h-screen flex items-center justify-center">
        <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl p-8 text-center">
            <div class="bg-red-100 rounded-full w-20 h-20 flex items-center justify-center mx-auto mb-6">
                <svg class="w-10 h-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <h1 class="text-3xl font-bold text-red-600 mb-4">Akses Ditolak</h1>
            <p class="text-gray-600 mb-6">Anda tidak memiliki izin untuk mengakses halaman ini.</p>
            <div class="flex flex-col gap-3">
                <a href="javascript:history.back()" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 px-6 rounded-lg transition duration-300">
                    ← Kembali
                </a>
                <a href="<?php echo getLoginUrl(); ?>" class="bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-6 rounded-lg transition duration-300">
                    Login Ulang
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

/**
 * Fungsi untuk mengecek apakah user sudah login (tanpa redirect)
 * 
 * @return bool True jika sudah login, false jika belum
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Fungsi untuk mendapatkan data user yang sedang login
 * 
 * @param bool $from_database Ambil data dari database atau session
 * @return array|null Data user atau null jika belum login
 */
function getCurrentUser($from_database = false) {
    if (!isLoggedIn()) {
        return null;
    }
    
    // Jika diminta dari database, ambil data lengkap
    if ($from_database) {
        require_once __DIR__ . '/config.php';
        
        $conn = connectDatabase();
        if (!$conn) {
            return null;
        }
        
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        $stmt->close();
        closeDatabase($conn);
        
        return $user;
    }
    
    // Default: return data dari session
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? '',
        'nama_lengkap' => $_SESSION['nama_lengkap'] ?? '',
        'role' => $_SESSION['user_role'] ?? 'pemohon',
        'email' => $_SESSION['user_email'] ?? ''
    ];
}

/**
 * Fungsi untuk mengecek role user
 * 
 * @param mixed $role Role yang dicek (string atau array)
 * @return bool True jika role sesuai, false jika tidak
 */
function hasRole($role) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (!isset($_SESSION['user_role'])) {
        return false;
    }
    
    $user_role = $_SESSION['user_role'];
    
    if (is_array($role)) {
        return in_array($user_role, $role);
    }
    
    return $user_role === $role;
}

/**
 * Fungsi untuk mengecek apakah user adalah admin
 * 
 * @return bool
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * Fungsi untuk mengecek apakah user adalah pemohon
 * 
 * @return bool
 */
function isPemohon() {
    return hasRole('pemohon');
}
?>
