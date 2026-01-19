<?php
/**
 * ============================================================================
 * AUDIT LOGGING HELPER
 * ============================================================================
 * 
 * Helper untuk mencatat aktivitas pengguna ke dalam log audit.
 * Berguna untuk keamanan dan pelacakan aktivitas sistem.
 * 
 * CATATAN: Fungsi ini saat ini DINONAKTIFKAN karena tabel audit_log
 * telah dihapus dari database untuk menyederhanakan struktur.
 * 
 * Jika ingin mengaktifkan kembali:
 * 1. Buat tabel audit_log di database
 * 2. Hapus 'return true;' pada baris pertama fungsi
 */

if (!function_exists('addAuditLog')) {
    /**
     * Mencatat aktivitas pengguna ke tabel audit_log
     * 
     * @param mysqli $conn Koneksi database
     * @param string $action Jenis aksi (LOGIN, LOGOUT, CREATE, UPDATE, DELETE)
     * @param string $description Deskripsi detail aktivitas
     * @return bool True jika berhasil
     */
    function addAuditLog($conn, $action, $description = null) {
        // DINONAKTIFKAN: Tabel audit_log sudah dihapus
        return true;
        
        // Kode asli (jika tabel diaktifkan kembali):
        // if (!isset($_SESSION['user_id'])) return false;
        // $user_id = $_SESSION['user_id'];
        // $stmt = $conn->prepare("INSERT INTO audit_log (user_id, aksi, deskripsi) VALUES (?, ?, ?)");
        // $stmt->bind_param('iss', $user_id, $action, $description);
        // return $stmt->execute();
    }
}
?>
