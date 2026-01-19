<?php
/**
 * ============================================================================
 * LOGOUT HANDLER
 * ============================================================================
 * 
 * File ini menangani proses logout pengguna.
 * Saat diakses, session pengguna akan dihancurkan dan mereka akan diarahkan
 * kembali ke halaman login.
 * 
 * Digunakan oleh: Tombol "Logout" di navbar dan dashboard
 */

// Memuat file konfigurasi dan fungsi autentikasi
require_once __DIR__ . '/../config/db_config.php';
require_once __DIR__ . '/../config/auth.php';

// ===========================================
// MENCATAT AKTIVITAS LOGOUT KE AUDIT LOG
// ===========================================
// Sebelum menghapus session, simpan dulu siapa yang logout untuk dicatat
if (isLoggedIn()) {
    require_once __DIR__ . '/../config/audit.php';
    addAuditLog($conn, 'LOGOUT', 'User ' . ($_SESSION['email'] ?? $_SESSION['username'] ?? 'Unknown') . ' logged out.');
}

// ===========================================
// MENGHAPUS SEMUA DATA SESSION
// ===========================================
// Mengosongkan array $_SESSION sehingga semua data login dihapus
$_SESSION = array();

// ===========================================
// MENGHAPUS COOKIE SESSION
// ===========================================
// Menghapus cookie session dari browser pengguna
// Ini penting untuk keamanan agar session tidak bisa digunakan lagi
if (isset($_COOKIE[session_name()])) {
    // Set cookie dengan waktu kadaluarsa di masa lalu (-3600 = 1 jam yang lalu)
    setcookie(session_name(), '', time() - 3600, '/');
}

// ===========================================
// MENGHANCURKAN SESSION
// ===========================================
// Fungsi ini benar-benar menghapus session dari server
session_destroy();

// ===========================================
// REDIRECT KE HALAMAN LOGIN
// ===========================================
// Mengarahkan pengguna ke halaman login dengan parameter logout=1
// Parameter ini digunakan untuk menampilkan pesan "Anda telah logout"
header('Location: ' . BASE_URL . 'auth/login.php?logout=1');
exit;
