<?php
/**
 * SIPANDUK - Logout
 * 
 * Menghapus session dan redirect ke halaman login
 */

session_start();

// Hapus semua session
session_unset();
session_destroy();

// Redirect ke login dengan pesan
header('Location: login.php?logout=success');
exit();
?>
