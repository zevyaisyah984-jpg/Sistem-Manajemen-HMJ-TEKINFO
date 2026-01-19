<?php
/**
 * ============================================================================
 * API: UPDATE STATUS PENDAFTARAN
 * ============================================================================
 * 
 * Endpoint untuk mengubah status pendaftaran peserta event.
 * Digunakan oleh halaman admin/peserta untuk mengkonfirmasi atau menolak pendaftaran.
 * 
 * Method: POST (JSON)
 * Input: { "id": int, "status": "pending"|"confirmed"|"rejected" }
 * Output: { "success": bool, "message": string }
 * 
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Mengatur response type menjadi JSON
header('Content-Type: application/json');

// ===========================================
// VALIDASI: Wajib Login sebagai Admin
// ===========================================
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// ===========================================
// PROSES UPDATE STATUS (METHOD POST)
// ===========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Mengambil data JSON dari request body
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = $data['id'] ?? 0;         // ID pendaftaran
    $status = $data['status'] ?? ''; // Status baru

    // Validasi status yang diperbolehkan
    $allowed_status = ['pending', 'confirmed', 'rejected'];
    if (!in_array($status, $allowed_status)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
    }

    // ===========================================
    // UPDATE DATABASE
    // ===========================================
    $stmt = $conn->prepare("UPDATE pendaftaran_kegiatan SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param('si', $status, $id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }
} else {
    // Jika bukan method POST
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
