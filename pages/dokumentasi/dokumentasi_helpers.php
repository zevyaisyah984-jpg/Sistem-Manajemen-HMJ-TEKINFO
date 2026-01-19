<?php
/**
 * Helper functions untuk dokumentasi kegiatan
 */

/**
 * Upload foto dokumentasi
 * @param array $file - $_FILES['foto']
 * @return array - ['success' => bool, 'filename' => string|null, 'error' => string|null]
 */
function uploadFotoDokumentasi($file) {
    $result = [
        'success' => false,
        'filename' => null,
        'error' => null
    ];
    
    // Check if file was uploaded
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        $result['error'] = 'Tidak ada file yang diupload atau terjadi error';
        return $result;
    }
    
    // Validate file size (max 5MB)
    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        $result['error'] = 'Ukuran file terlalu besar (maksimal 5MB)';
        return $result;
    }
    
    // Validate file type
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($fileExtension, $allowedTypes)) {
        $result['error'] = 'Tipe file tidak diizinkan. Hanya: ' . implode(', ', $allowedTypes);
        return $result;
    }
    
    // Validate MIME type
    $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedMimes)) {
        $result['error'] = 'File bukan gambar yang valid';
        return $result;
    }
    
    // Create upload directory if not exists
    $uploadDir = __DIR__ . '/../../assets/uploads/dokumentasi/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generate unique filename
    $filename = time() . '_' . uniqid() . '.' . $fileExtension;
    $targetPath = $uploadDir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $result['success'] = true;
        $result['filename'] = $filename;
    } else {
        $result['error'] = 'Gagal memindahkan file';
    }
    
    return $result;
}

/**
 * Delete foto dokumentasi
 * @param string $filename
 * @return bool
 */
function deleteFotoDokumentasi($filename) {
    if (empty($filename)) {
        return false;
    }
    
    $filePath = __DIR__ . '/../../assets/uploads/dokumentasi/' . $filename;
    
    if (file_exists($filePath)) {
        return unlink($filePath);
    }
    
    return false;
}

/**
 * Validate dokumentasi data
 * @param array $data
 * @return array - ['valid' => bool, 'errors' => array]
 */
function validateDokumentasiData($data) {
    $errors = [];
    
    // Validate judul
    if (empty($data['judul'])) {
        $errors['judul'] = 'Judul kegiatan harus diisi';
    } elseif (strlen($data['judul']) < 5) {
        $errors['judul'] = 'Judul minimal 5 karakter';
    } elseif (strlen($data['judul']) > 255) {
        $errors['judul'] = 'Judul maksimal 255 karakter';
    }
    
    // Validate deskripsi
    if (empty($data['deskripsi'])) {
        $errors['deskripsi'] = 'Deskripsi kegiatan harus diisi';
    } elseif (strlen($data['deskripsi']) < 10) {
        $errors['deskripsi'] = 'Deskripsi minimal 10 karakter';
    }
    
    // Validate tanggal
    if (empty($data['tanggal'])) {
        $errors['tanggal'] = 'Tanggal kegiatan harus diisi';
    } else {
        $date = DateTime::createFromFormat('Y-m-d', $data['tanggal']);
        if (!$date || $date->format('Y-m-d') !== $data['tanggal']) {
            $errors['tanggal'] = 'Format tanggal tidak valid';
        }
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Get dokumentasi by ID
 * @param mysqli $conn
 * @param int $id
 * @return array|null
 */
function getDokumentasiById($conn, $id) {
    $stmt = $conn->prepare("SELECT id, kegiatan_id, rundown_id, judul, deskripsi, tanggal, foto, drive_link, created_at FROM dokumentasi WHERE id = ? AND deleted_at IS NULL");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
    
    return $data;
}
