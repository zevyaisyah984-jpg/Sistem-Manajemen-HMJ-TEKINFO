<?php
/**
 * Application Constants
 * Global configuration constants for the application
 */

// File Upload Configuration
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // 2MB
define('MAX_BANNER_SIZE', 2 * 1024 * 1024); // 2MB for banners
define('MAX_DOCUMENT_SIZE', 5 * 1024 * 1024); // 5MB for documents

// Allowed File Extensions
define('ALLOWED_IMAGE_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);
define('ALLOWED_DOCUMENT_EXTENSIONS', ['pdf', 'doc', 'docx', 'xls', 'xlsx']);
define('ALLOWED_ALL_EXTENSIONS', array_merge(ALLOWED_IMAGE_EXTENSIONS, ALLOWED_DOCUMENT_EXTENSIONS));

// Upload Directories
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('BANNER_DIR', UPLOAD_DIR . 'banners/');
define('DOCUMENT_DIR', UPLOAD_DIR . 'documents/');
define('PROFILE_DIR', UPLOAD_DIR . 'profiles/');
define('DOCUMENTATION_DIR', UPLOAD_DIR . 'dokumentasi/');

// Upload Directories (Relative paths for web access)
define('BANNER_DIR_WEB', 'assets/uploads/banners/');
define('DOCUMENT_DIR_WEB', 'assets/uploads/documents/');
define('PROFILE_DIR_WEB', 'assets/uploads/profiles/');
define('DOCUMENTATION_DIR_WEB', 'assets/uploads/dokumentasi/');

// Pagination
define('ITEMS_PER_PAGE', 10);
define('MAX_PAGINATION_LINKS', 5);

// Session Configuration
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
define('SESSION_NAME', 'HIMA_TI_SESSION');

// Date & Time Formats
define('DATE_FORMAT', 'd-m-Y');
define('TIME_FORMAT', 'H:i');
define('DATETIME_FORMAT', 'd-m-Y H:i');
define('DB_DATE_FORMAT', 'Y-m-d');
define('DB_DATETIME_FORMAT', 'Y-m-d H:i:s');

// Default Values
define('DEFAULT_STATUS_PENDAFTARAN', 'tutup');
define('DEFAULT_HARGA_TIKET', 0);
define('DEFAULT_RADIUS_METER', 100);
define('DEFAULT_SESSION_DURATION', 60); // minutes

// Geolocation
define('DEFAULT_LATITUDE', -7.250445); // Example: Bandung
define('DEFAULT_LONGITUDE', 107.768721);
define('MIN_RADIUS_METER', 10);
define('MAX_RADIUS_METER', 1000);

// Application Info
define('APP_NAME', 'HIMA Teknologi Informasi');
define('APP_SHORT_NAME', 'HMJ Tekinfo');
define('APP_VERSION', '1.0.0');

// Error Messages
define('ERROR_CSRF', 'Token keamanan tidak valid. Silakan refresh halaman dan coba lagi.');
define('ERROR_UNAUTHORIZED', 'Anda tidak memiliki akses ke halaman ini.');
define('ERROR_FILE_TOO_LARGE', 'File terlalu besar. Maksimal 2MB.');
define('ERROR_INVALID_FILE_TYPE', 'Format file tidak diizinkan.');
define('ERROR_UPLOAD_FAILED', 'Gagal mengupload file. Silakan coba lagi.');
define('ERROR_DATABASE', 'Terjadi kesalahan database. Silakan coba lagi.');
define('ERROR_NOT_FOUND', 'Data tidak ditemukan.');

// Success Messages
define('SUCCESS_CREATED', 'Data berhasil ditambahkan.');
define('SUCCESS_UPDATED', 'Data berhasil diperbarui.');
define('SUCCESS_DELETED', 'Data berhasil dihapus.');
define('SUCCESS_UPLOADED', 'File berhasil diupload.');

// Create upload directories if they don't exist
$dirs = [UPLOAD_DIR, BANNER_DIR, DOCUMENT_DIR, PROFILE_DIR, DOCUMENTATION_DIR];
foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}
?>
