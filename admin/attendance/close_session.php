<?php
/**
 * ============================================================================
 * ADMIN: TUTUP SESI ABSENSI
 * ============================================================================
 * 
 * Action untuk menutup sesi absensi yang aktif.
 * Setelah ditutup, QR Code tidak bisa digunakan lagi untuk absen.
 * 
 * Parameter URL: id (ID sesi absensi)
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login dan harus role admin
requireAuth();
requireRole('admin');

// Mengambil ID sesi dari URL
$id = $_GET['id'] ?? 0;

// Menutup sesi: set is_active = 0 dan waktu penutupan
if ($id) {
    $stmt = $conn->prepare("UPDATE absensi_sesi SET is_active = 0, closed_at = NOW() WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}

// Redirect kembali ke daftar sesi dengan pesan sukses
header('Location: index.php?msg=closed');
exit;
