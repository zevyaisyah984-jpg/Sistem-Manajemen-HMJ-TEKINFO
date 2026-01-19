<?php
/**
 * ============================================================================
 * ADMIN: UPDATE STATUS PESERTA
 * ============================================================================
 * 
 * Action untuk mengubah status pendaftaran peserta.
 * Menerima request POST dengan:
 * - id: ID pendaftaran
 * - event_id: ID event
 * - status: Status baru (pending/confirmed/rejected)
 * 
 * Setelah update, redirect kembali ke halaman detail peserta.
 * 
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login dan harus role admin
requireAuth();
requireRole('admin');

// ===========================================
// PROSES UPDATE STATUS (METHOD POST)
// ===========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? 0;
    $event_id = $_POST['event_id'] ?? 0;
    $status = $_POST['status'] ?? '';

    // Validate Status
    $allowed_status = ['pending', 'confirmed', 'rejected'];
    if (!in_array($status, $allowed_status)) {
        die("Status tidak valid.");
    }

    // Update DB
    $stmt = $conn->prepare("UPDATE pendaftaran_kegiatan SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param('si', $status, $id);

    if ($stmt->execute()) {
        // Fetch registration details to create notification
        $reg_stmt = $conn->prepare("SELECT p.user_id, k.nama_kegiatan, k.id as kegiatan_id 
                                     FROM pendaftaran_kegiatan p 
                                     JOIN kegiatan k ON p.kegiatan_id = k.id 
                                     WHERE p.id = ?");
        $reg_stmt->bind_param('i', $id);
        $reg_stmt->execute();
        $reg = $reg_stmt->get_result()->fetch_assoc();
        
        if ($reg) {
            $user_id = $reg['user_id'];
            $event_name = $reg['nama_kegiatan'];
            $event_link = BASE_URL . "pages/kegiatan/detail.php?id=" . $reg['kegiatan_id'];
            
            // Notification logic removed

            // In-app notification already inserted above
        }
        
        header("Location: detail.php?event_id=$event_id&success=$status");
    } else {
        echo "Error updating record: " . $conn->error;
    }
}
?>
