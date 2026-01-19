<?php
/**
 * ============================================================================
 * ADMIN INDEX - REDIRECT HALAMAN ADMIN
 * ============================================================================
 * 
 * File ini adalah titik masuk folder admin.
 * Fungsinya untuk mengarahkan user ke halaman yang tepat:
 * - Jika sudah login sebagai admin → ke dashboard.php
 * - Jika belum login → ke login.php
 * 
 * File ini dipanggil saat user mengakses: /admin/ atau /admin/index.php
 */

// Memuat fungsi autentikasi (isLoggedIn, hasRole)
require_once __DIR__ . '/../config/auth.php';

// Cek apakah user sudah login DAN role-nya admin
if (isLoggedIn() && hasRole('admin')) {
    // Sudah login sebagai admin → arahkan ke dashboard
    header('Location: dashboard.php');
} else {
    // Belum login atau bukan admin → arahkan ke login
    header('Location: login.php');
}

// Hentikan eksekusi setelah redirect
exit;
