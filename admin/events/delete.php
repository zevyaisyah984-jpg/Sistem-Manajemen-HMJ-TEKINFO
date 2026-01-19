<?php
/**
 * ============================================================================
 * ADMIN: HAPUS EVENT (SOFT DELETE)
 * ============================================================================
 * 
 * Action untuk menghapus event secara soft delete.
 * Event tidak benar-benar dihapus dari database, hanya ditandai dengan
 * kolom deleted_at yang diisi waktu penghapusan.
 * 
 * Parameter URL: id (ID event)
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login dan harus role admin
requireAuth();
requireRole('admin');

// Mengambil ID event dari URL
$id = $_GET['id'] ?? 0;

// Melakukan soft delete jika ID valid
if ($id) {
    // Set deleted_at = waktu sekarang (soft delete)
    $stmt = $conn->prepare("UPDATE kegiatan SET deleted_at = NOW() WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}

// Redirect ke daftar event dengan pesan sukses
header('Location: index.php?msg=deleted');
exit;
