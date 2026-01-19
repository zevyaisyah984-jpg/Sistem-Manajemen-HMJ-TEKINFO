<?php
/**
 * ============================================================================
 * AUTHENTICATION HELPER
 * ============================================================================
 * 
 * File ini berisi fungsi-fungsi helper untuk sistem autentikasi.
 * Menggunakan session-based authentication yang aman.
 * 
 * Fungsi yang tersedia:
 * - isLoggedIn()    : Cek apakah user sudah login
 * - requireAuth()   : Paksa login, redirect jika belum
 * - getCurrentUser(): Ambil data user saat ini dari database
 * - hasRole()       : Cek apakah user punya role tertentu
 * - requireRole()   : Paksa role tertentu, redirect jika tidak
 * - loginUser()     : Proses login (set session)
 * - logoutUser()    : Proses logout (hapus session)
 * 
 * Digunakan oleh: Semua file yang butuh autentikasi
 */

// Memuat konfigurasi database
require_once __DIR__ . '/db_config.php';

// ============================================================
// SESSION - Cara menyimpan data user yang sedang login
// ============================================================
// 
// PENJELASAN SESSION:
// Session adalah cara menyimpan data sementara di server untuk
// setiap pengunjung. Setiap pengunjung punya ID session unik.
// 
// CARA KERJA:
// 1. User login → data disimpan di $_SESSION
// 2. User buka halaman lain → data masih ada di $_SESSION
// 3. User logout atau tutup browser → session dihapus
//
// FUNGSI:
// - session_start()   = memulai session
// - $_SESSION['key']  = menyimpan data
// - isset($_SESSION)  = cek apakah data ada
// - session_destroy() = menghapus semua session (logout)
// ============================================================

// Memulai session jika belum dimulai
// PHP_SESSION_NONE artinya session belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * ============================================================
 * FUNGSI isLoggedIn()
 * ============================================================
 * Mengecek apakah user sudah login atau belum.
 * 
 * CARA KERJA:
 * - Cek apakah ada user_id dan username di session
 * - Jika ada → user sudah login (return true)
 * - Jika tidak ada → user belum login (return false)
 * 
 * @return bool true jika sudah login, false jika belum
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Require authentication - redirect to login if not logged in
 * @param string $redirectUrl - URL to redirect after login
 */
function requireAuth($redirectUrl = '') {
    if (!isLoggedIn()) {
        // Store intended URL for redirect after login
        if (!empty($redirectUrl)) {
            $_SESSION['redirect_after_login'] = $redirectUrl;
        } else {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        }
        
        // Redirect to user login page
        header('Location: ' . BASE_URL . 'auth/login.php');
        exit;
    }
}

/**
 * Get current logged in user data
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    // Refresh email if missing from session
    if (!isset($_SESSION['email'])) {
        global $conn;
        $uid = $_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        if ($res) {
            $_SESSION['email'] = $res['email'];
        }
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'nama_lengkap' => $_SESSION['nama_lengkap'],
        'email' => $_SESSION['email'] ?? null,
        'role' => $_SESSION['role']
    ];
}

/**
 * Check if user has specific role or higher (hierarchy)
 * @param string $role - The required role
 * @return bool
 */
function hasRole($role) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $userRole = $_SESSION['role'];
    
    // Define hierarchy: Admin > Ketua > Pengurus > Anggota
    $hierarchy = [
        'admin' => 4,
        'ketua' => 3,
        'pengurus' => 2,
        'anggota' => 1
    ];
    
    $userLevel = $hierarchy[$userRole] ?? 0;
    $requiredLevel = $hierarchy[$role] ?? 0;
    
    // Admin always has access to everything
    if ($userRole === 'admin') return true;
    
    return $userLevel >= $requiredLevel;
}

/**
 * Require specific role - redirect if user doesn't have role
 * @param string $role
 */
function requireRole($role) {
    requireAuth();
    
    // Special case for 'komdis' legacy checks (map to 'pengurus')
    if ($role === 'komdis') $role = 'pengurus';
    // Special case for 'member' legacy checks (map to 'anggota')
    if ($role === 'member') $role = 'anggota';

    if (!hasRole($role)) {
        header('Location: ' . BASE_URL . 'index.php?error=unauthorized');
        exit;
    }
}

/**
 * Login user
 * @param mysqli $conn
 * @param string $username
 * @param string $password
 * @return array - ['success' => bool, 'error' => string|null]
 */
function loginUser($conn, $username, $password) {
    // Validate input
    if (empty($username) || empty($password)) {
        return [
            'success' => false,
            'error' => 'Username dan password harus diisi'
        ];
    }
    
    // Get user from database - SKPL: Skip soft deleted users
    $stmt = $conn->prepare("SELECT id, username, email, password, nama_lengkap, role FROM users WHERE username = ? AND deleted_at IS NULL");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        return [
            'success' => false,
            'error' => 'Username atau password salah'
        ];
    }
    
    $user = $result->fetch_assoc();
    $stmt->close();
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        return [
            'success' => false,
            'error' => 'Username atau password salah'
        ];
    }
    
    // Set session data
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['login_time'] = time();
    
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    // Log Audit activity (SRS 4.2)
    require_once __DIR__ . '/audit.php';
    addAuditLog($conn, 'LOGIN', 'User ' . $user['username'] . ' logged in successfully.');

    return [
        'success' => true,
        'error' => null
    ];
}

/**
 * Logout user
 */
function logoutUser() {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
    
    // Redirect to login
    header('Location: ' . BASE_URL . 'pages/landing.php');
    exit;
}

/**
 * Get user's display name
 * @return string
 */
function getUserDisplayName() {
    if (!isLoggedIn()) {
        return 'Guest';
    }
    
    return $_SESSION['nama_lengkap'] ?? $_SESSION['username'];
}

/**
 * Check session timeout (optional - 30 minutes)
 * @param int $timeout - Timeout in seconds (default: 1800 = 30 minutes)
 * @return bool - true if timed out
 */
function checkSessionTimeout($timeout = 1800) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (isset($_SESSION['login_time'])) {
        $elapsed = time() - $_SESSION['login_time'];
        
        if ($elapsed > $timeout) {
            logoutUser();
            return true;
        }
        
        // Update last activity time
        $_SESSION['login_time'] = time();
    }
    
    return false;
}
