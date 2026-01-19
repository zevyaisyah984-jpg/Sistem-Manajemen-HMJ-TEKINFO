<?php
/**
 * ============================================================================
 * API: PROSES PESAN RAHASIA
 * ============================================================================
 * 
 * Endpoint untuk menerima dan menyimpan pesan dari formulir "Pesan Rahasia"
 * di halaman landing. Pesan ini anonim dan tidak memerlukan login.
 * 
 * Method: POST (JSON)
 * Input: { "message": string }
 * Output: { "status": "success"|"error", "message": string }
 * 
 * Digunakan oleh: Form pesan rahasia di landing.php
 */

// Mengatur response type menjadi JSON
header('Content-Type: application/json');

// Memuat konfigurasi database
require_once __DIR__ . '/../config/db_config.php';

// ===========================================
// PROSES PENYIMPANAN PESAN (METHOD POST)
// ===========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Mengambil data JSON dari request body
    $data = json_decode(file_get_contents('php://input'), true);
    $message = isset($data['message']) ? trim($data['message']) : '';

    // Validasi: pesan tidak boleh kosong
    if (!empty($message)) {
        // Menyimpan pesan ke database
        $stmt = $conn->prepare("INSERT INTO messages (message) VALUES (?)");
        $stmt->bind_param("s", $message);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Pesan rahasia berhasil dikirim!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal mengirim pesan.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Pesan tidak boleh kosong.']);
    }
} else {
    // Jika bukan method POST
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
?>
