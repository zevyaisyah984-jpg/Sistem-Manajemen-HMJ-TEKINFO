<?php
/**
 * Delete dokumentasi handler
 */

// Include database connection
if (!isset($conn)) {
    include '../../config/db_config.php';
}

// Include helper functions
require_once 'dokumentasi_helpers.php';

// Get ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Redirect if no ID
if ($id <= 0) {
    header('Location: dokumentasiKegiatan.php?error=invalid_id');
    exit;
}

// Get dokumentasi data
$dokumentasi = getDokumentasiById($conn, $id);

// Redirect if not found
if (!$dokumentasi) {
    header('Location: dokumentasiKegiatan.php?error=notfound');
    exit;
}

// Soft Delete the record
$stmt = $conn->prepare("UPDATE dokumentasi SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?");
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    $stmt->close();
    
    // Redirect with success message
    header('Location: dokumentasiKegiatan.php?success=hapus');
    exit;
} else {
    $stmt->close();
    
    // Redirect with error message
    header('Location: dokumentasiKegiatan.php?error=delete_failed');
    exit;
}
?>
