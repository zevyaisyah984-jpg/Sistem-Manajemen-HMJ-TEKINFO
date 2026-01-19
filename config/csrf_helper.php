<?php
/**
 * ============================================================================
 * CSRF PROTECTION HELPER
 * ============================================================================
 * 
 * File ini menyediakan fungsi-fungsi untuk perlindungan CSRF (Cross-Site Request Forgery).
 * CSRF adalah serangan di mana penyerang membuat pengguna melakukan aksi yang tidak diinginkan.
 * 
 * Cara kerja:
 * 1. Server membuat token acak dan menyimpannya di session
 * 2. Token dikirim bersama form sebagai hidden field
 * 3. Saat form disubmit, server memverifikasi token cocok dengan session
 * 
 * Penggunaan:
 * - Di form: <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
 * - Di PHP: if (!verify_csrf_token($_POST['csrf_token'])) { die('Invalid token'); }
 */

// Memulai session jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Generate a new CSRF token
 * @return string The generated token
 */
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a CSRF token
 * @param string $token The token to verify
 * @return bool True if valid, false otherwise
 */
function verify_csrf_token($token) {
    $session_token = $_SESSION['csrf_token'] ?? '';
    
    if (empty($token) || empty($session_token)) {
        return false;
    }
    
    return hash_equals($session_token, $token);
}

/**
 * Get the current CSRF token
 * @return string|null The current token or null if not set
 */
function get_csrf_token() {
    return $_SESSION['csrf_token'] ?? null;
}

/**
 * Validate CSRF token from POST request
 * @param bool $regenerate Whether to regenerate token after validation
 * @return bool True if valid, false otherwise
 */
function validate_csrf_token($regenerate = false) {
    $token = $_POST['csrf_token'] ?? '';
    $session_token = $_SESSION['csrf_token'] ?? '';
    
    if (empty($token) || empty($session_token)) {
        return false;
    }
    
    $is_valid = hash_equals($session_token, $token);
    
    if ($is_valid && $regenerate) {
        unset($_SESSION['csrf_token']);
        generate_csrf_token();
    }
    
    return $is_valid;
}

/**
 * Output CSRF token as hidden input field
 */
function csrf_field() {
    $token = generate_csrf_token();
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Require valid CSRF token or die with error
 * @param string $error_message Custom error message
 */
function require_csrf_token($error_message = 'Invalid CSRF token. Please try again.') {
    if (!validate_csrf_token()) {
        http_response_code(403);
        die($error_message);
    }
}
?>
