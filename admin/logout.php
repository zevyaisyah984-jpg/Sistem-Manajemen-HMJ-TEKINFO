<?php
/**
 * ============================================================================
 * ADMIN LOGOUT
 * ============================================================================
 * 
 * File ini untuk logout dari sisi admin.
 * Memanggil fungsi logoutUser() yang akan:
 * - Menghapus data session
 * - Menghapus cookie session
 * - Mengarahkan ke halaman login
 * 
 * Dipanggil dari: Menu "Logout" di sidebar admin
 */

// Memuat konfigurasi database dan fungsi autentikasi
require_once __DIR__ . '/../config/db_config.php';
require_once __DIR__ . '/../config/auth.php';

// Jalankan proses logout (fungsi dari auth.php)
logoutUser();
