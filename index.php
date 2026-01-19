<?php
/**
 * ============================================================================
 * INDEX.PHP - TITIK MASUK UTAMA WEBSITE
 * ============================================================================
 * 
 * File ini adalah file pertama yang dijalankan ketika pengguna mengakses
 * website (contoh: http://localhost/webpbl/ atau http://domain.com/).
 * 
 * Fungsinya hanya untuk mengarahkan (redirect) pengunjung ke halaman utama
 * yaitu landing.php di folder pages.
 */

// Memuat konfigurasi database untuk mendapatkan nilai BASE_URL
require_once __DIR__ . '/config/db_config.php';

// Mengarahkan browser ke halaman landing (halaman utama)
// header('Location: ...') adalah perintah PHP untuk redirect
header('Location: ' . BASE_URL . 'pages/landing.php');

// Menghentikan eksekusi script setelah redirect
exit;
