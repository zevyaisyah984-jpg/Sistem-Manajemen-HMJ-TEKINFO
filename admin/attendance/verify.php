<?php
/**
 * ============================================================================
 * API: VERIFIKASI KEHADIRAN
 * ============================================================================
 * 
 * Endpoint untuk memverifikasi (approve/reject) kehadiran peserta.
 * Dipanggil via AJAX dari halaman view_session.php.
 * 
 * Method: POST
 * Input: log_id (ID absensi), action ('approve'/'reject')
 * Output: JSON { success: bool, message: string, action: string }
 * 
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Mengatur response type menjadi JSON
header('Content-Type: application/json');

// Wajib login dan harus role admin
requireAuth();
requireRole('admin');

// ===========================================
// VALIDASI METHOD DAN PARAMETER
// ===========================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$log_id = $_POST['log_id'] ?? 0;
$action = $_POST['action'] ?? ''; // 'approve' atau 'reject'

if (!$log_id || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit;
}

// ===========================================
// UPDATE STATUS VERIFIKASI
// ===========================================
// is_verified = 1 untuk approve, 0 untuk reject
$is_verified = ($action === 'approve') ? 1 : 0;
$admin_id = $_SESSION['user_id']; // ID admin yang memverifikasi

// Menyimpan hasil verifikasi ke database
$stmt = $conn->prepare("UPDATE absensi_logs SET is_verified = ?, verified_by = ?, verified_at = NOW() WHERE id = ?");
$stmt->bind_param('iii', $is_verified, $admin_id, $log_id);

if ($stmt->execute()) {
    $message = ($action === 'approve') ? 'Kehadiran berhasil diverifikasi' : 'Kehadiran ditolak';
    echo json_encode([
        'success' => true,
        'message' => $message,
        'action' => $action
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $conn->error]);
}
?>
