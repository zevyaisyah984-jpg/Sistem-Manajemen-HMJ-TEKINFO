<?php
/**
 * ============================================================================
 * VALIDATION HELPER
 * ============================================================================
 * 
 * File ini berisi fungsi-fungsi untuk validasi dan sanitasi data input.
 * Penting untuk keamanan aplikasi agar terhindar dari serangan XSS dan injection.
 * 
 * Fungsi yang tersedia:
 * - sanitize_input()     : Membersihkan input dari karakter berbahaya
 * - validate_file_upload(): Memvalidasi file yang diupload
 * - validate_email()     : Memvalidasi format email
 * - validate_phone()     : Memvalidasi format nomor HP Indonesia
 * - validate_date_range(): Memvalidasi rentang tanggal
 * - sanitize_filename()  : Membersihkan nama file untuk penyimpanan
 * 
 * Digunakan oleh: Form registrasi, upload file, dll.
 */

/**
 * Sanitize input string
 * @param string $input The input to sanitize
 * @return string Sanitized input
 */
function sanitize_input($input) {
    if (is_array($input)) {
        return array_map('sanitize_input', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate file upload
 * @param array $file The $_FILES array element
 * @param array $options Validation options (max_size, allowed_extensions, allowed_mimes)
 * @return array ['valid' => bool, 'error' => string|null]
 */
function validate_file_upload($file, $options = []) {
    $defaults = [
        'max_size' => 2 * 1024 * 1024, // 2MB default
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'xlsx', 'xls', 'doc', 'docx'],
        'allowed_mimes' => [
            'image/jpeg', 'image/png', 'image/gif',
            'application/pdf',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ]
    ];
    
    $options = array_merge($defaults, $options);
    
    // Check if file was uploaded
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['valid' => false, 'error' => 'Invalid file upload'];
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'File terlalu besar (melebihi batas server)',
            UPLOAD_ERR_FORM_SIZE => 'File terlalu besar',
            UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP'
        ];
        return ['valid' => false, 'error' => $errors[$file['error']] ?? 'Unknown upload error'];
    }
    
    // Check file size
    if ($file['size'] > $options['max_size']) {
        $max_mb = round($options['max_size'] / 1024 / 1024, 2);
        return ['valid' => false, 'error' => "File terlalu besar. Maksimal {$max_mb}MB"];
    }
    
    // Check file extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $options['allowed_extensions'])) {
        return ['valid' => false, 'error' => "Format file tidak diizinkan. Hanya: " . implode(', ', $options['allowed_extensions'])];
    }
    
    // Check MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime, $options['allowed_mimes'])) {
        return ['valid' => false, 'error' => 'Tipe file tidak valid'];
    }
    
    // Additional security: check for PHP code in uploaded files
    $content = file_get_contents($file['tmp_name']);
    if (preg_match('/<\?php|<\?=|<script/i', $content)) {
        return ['valid' => false, 'error' => 'File mengandung kode berbahaya'];
    }
    
    return ['valid' => true, 'error' => null];
}

/**
 * Validate date range
 * @param string $start_date Start date
 * @param string $end_date End date
 * @return array ['valid' => bool, 'error' => string|null]
 */
function validate_date_range($start_date, $end_date) {
    $start = strtotime($start_date);
    $end = strtotime($end_date);
    
    if ($start === false || $end === false) {
        return ['valid' => false, 'error' => 'Format tanggal tidak valid'];
    }
    
    if ($start > $end) {
        return ['valid' => false, 'error' => 'Tanggal mulai harus sebelum tanggal selesai'];
    }
    
    return ['valid' => true, 'error' => null];
}

/**
 * Validate time range
 * @param string $start_time Start time (HH:MM format)
 * @param string $end_time End time (HH:MM format)
 * @return array ['valid' => bool, 'error' => string|null]
 */
function validate_time_range($start_time, $end_time) {
    $start = strtotime($start_time);
    $end = strtotime($end_time);
    
    if ($start === false || $end === false) {
        return ['valid' => false, 'error' => 'Format waktu tidak valid'];
    }
    
    if ($start >= $end) {
        return ['valid' => false, 'error' => 'Waktu mulai harus sebelum waktu selesai'];
    }
    
    return ['valid' => true, 'error' => null];
}

/**
 * Validate email address
 * @param string $email Email address
 * @return bool True if valid
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (Indonesian format)
 * @param string $phone Phone number
 * @return bool True if valid
 */
function validate_phone($phone) {
    // Remove spaces, dashes, and parentheses
    $phone = preg_replace('/[\s\-\(\)]/', '', $phone);
    
    // Check if it's a valid Indonesian phone number
    // Starts with 0 or +62 or 62, followed by 8-12 digits
    return preg_match('/^(\+62|62|0)[0-9]{8,12}$/', $phone);
}

/**
 * Validate URL
 * @param string $url URL to validate
 * @return bool True if valid
 */
function validate_url($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Sanitize filename for safe storage
 * @param string $filename Original filename
 * @return string Safe filename
 */
function sanitize_filename($filename) {
    // Get extension
    $ext = pathinfo($filename, PATHINFO_EXTENSION);
    $name = pathinfo($filename, PATHINFO_FILENAME);
    
    // Remove special characters
    $name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
    
    // Limit length
    $name = substr($name, 0, 50);
    
    return $name . '.' . $ext;
}
?>
