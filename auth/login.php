<?php
/**
 * ============================================================================
 * HALAMAN LOGIN
 * ============================================================================
 * 
 * Halaman untuk autentikasi pengguna (user biasa dan admin).
 * Fitur:
 * - Login dengan email dan password
 * - Perlindungan CSRF (Cross-Site Request Forgery)
 * - Redirect otomatis berdasarkan role (admin/user)
 * - Pesan error untuk kredensial salah
 * - Toggle visibilitas password
 * 
 * Setelah login berhasil:
 * - Admin diarahkan ke admin/dashboard.php
 * - User diarahkan ke pages/user/dashboard.php
 * 
 * AKSES: Publik (belum login)
 */

// Menyertakan file konfigurasi database, autentikasi, dan helper CSRF
require_once __DIR__ . '/../config/db_config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/csrf_helper.php';

// Check DB Connection
if (!isset($conn) || $conn === null) {
    die("Error Koneksi Database: " . ($db_error ?? 'Konfigurasi database salah.'));
}

// Cek apakah pengguna sudah login, jika ya redirect ke dashboard yang sesuai
if (isLoggedIn()) {
    if (hasRole('admin')) {
        // Jika admin, arahkan ke dashboard admin
        header('Location: ' . BASE_URL . 'admin/dashboard.php');
    } else {
        // Jika pengguna biasa, arahkan ke dashboard user
        header('Location: ' . BASE_URL . 'pages/user/dashboard.php');
    }
    exit;
}

// Menyimpan URL pengalihan dari query string jika ada (misal: setelah login kembali ke halaman sebelumnya)
if (!empty($_GET['redirect'])) {
    $_SESSION['redirect_after_login'] = $_GET['redirect'];
}

$error = ''; // Variabel untuk menyimpan pesan error
$success = ''; // Variabel untuk menyimpan pesan sukses

// Mengecek pesan sukses dari parameter URL (misal: setelah registrasi atau logout)
if (isset($_GET['registered'])) {
    $success = 'Registrasi berhasil! Silakan login.';
}
if (isset($_GET['logout'])) {
    $success = 'Anda telah logout.';
}

// Menangani pengiriman formulir login (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi token CSRF untuk keamanan dari serangan CSRF
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan tidak valid. Silakan coba lagi.';
    } else {
        // Mengambil dan membersihkan data input email dan password
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Email dan password harus diisi';
        } else {
            // ============================================================
            // PREPARED STATEMENT - Cara aman query database
            // ============================================================
            // 
            // PENJELASAN:
            // - $stmt = "statement" = objek untuk menjalankan query
            // - prepare() = menyiapkan query dengan placeholder (tanda ?)
            // - bind_param() = memasukkan nilai ke placeholder
            // - execute() = menjalankan query ke database
            // 
            // KENAPA PAKAI PREPARE?
            // Untuk mencegah SQL Injection! Contoh:
            // TIDAK AMAN: "SELECT * FROM users WHERE email = '$email'"
            //    (hacker bisa input: ' OR 1=1 --)
            // AMAN: "SELECT * FROM users WHERE email = ?"
            //    (input apapun dianggap sebagai data, bukan kode SQL)
            //
            // ARTI bind_param('s', $email):
            // - 's' = tipe data string
            // - 'i' = tipe data integer (angka)
            // - 'd' = tipe data double (desimal)
            // - 'b' = tipe data blob (binary)
            // ============================================================
            
            // Langkah 1: Siapkan query dengan placeholder (?)
            $stmt = $conn->prepare("SELECT id, username, email, password, nama_lengkap, role FROM users WHERE email = ? AND deleted_at IS NULL");
            
            // Langkah 2: Ikat nilai ke placeholder ('s' = string)
            $stmt->bind_param('s', $email);
            
            // Langkah 3: Jalankan query ke database
            $stmt->execute();
            
            // Langkah 4: Ambil hasil query
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                // Email tidak ditemukan
                $error = 'Email atau password salah';
            } else {
                $user = $result->fetch_assoc();

                // Verifikasi kecocokan password dengan hash yang ada di database
                if (!password_verify($password, $user['password'])) {
                    $error = 'Email atau password salah';
                } else {
                    // Login berhasil - Menyimpan data pengguna ke dalam SESSION
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'] ?? $user['email'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['login_time'] = time();

                    // Regenerasi ID session untuk meningkatkan keamanan (mencegah session fixation)
                    session_regenerate_id(true);

                    // Mencatat aktivitas login ke dalam tabel audit log
                    require_once __DIR__ . '/../config/audit.php';
                    addAuditLog($conn, 'LOGIN', 'User ' . $user['email'] . ' logged in successfully.');

                    // Menentukan URL tujuan setelah login
                    $redirectUrl = $_SESSION['redirect_after_login'] ?? null;
                    unset($_SESSION['redirect_after_login']);

                    if ($redirectUrl) {
                        // Kembali ke halaman yang diakses sebelum login jika ada
                        header('Location: ' . $redirectUrl);
                    } elseif ($user['role'] === 'admin') {
                        // Default admin dashboard
                        header('Location: ' . BASE_URL . 'admin/dashboard.php');
                    } else {
                        // Default user dashboard
                        header('Location: ' . BASE_URL . 'pages/user/dashboard.php');
                    }
                    exit;
                }
            }
            $stmt->close();
        }
    }
}

// Menghasilkan token CSRF baru untuk formulir login
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css?v=<?= time() ?>" rel="stylesheet">
    <style>
        :root {
            --bg-warm: #FFF9F3;
            --accent-orange: #F97316;
            --accent-orange-hover: #EA580C;
            --text-dark: #1F2937;
            --text-gray: #6B7280;
        }
        body {
            background-color: var(--bg-warm);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: var(--text-dark);
        }
        
        /* Autofill Override */
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px white inset !important;
            -webkit-text-fill-color: #1f2937 !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        .auth-card {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(249, 115, 22, 0.06);
            max-width: 420px;
            width: 100%;
            position: relative;
            padding: 3rem 2.5rem;
            border: 1px solid rgba(249, 115, 22, 0.05);
        }
        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .form-label {
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        .input-group-custom {
            background: #ffffff;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            padding: 0.25rem 0.5rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
        }
        .input-group-custom:focus-within {
            border-color: var(--accent-orange);
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
        }
        .input-group-text {
            background: transparent;
            border: none;
            color: #9CA3AF;
            font-size: 1.1rem;
        }
        .form-control {
            border: none;
            background: transparent;
            padding: 0.75rem 0.5rem;
            font-size: 0.95rem;
            color: var(--text-dark);
        }
        .form-control:focus {
            box-shadow: none;
            background: transparent;
        }
        .btn-login {
            background: var(--accent-orange);
            border: none;
            color: white;
            padding: 0.875rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            letter-spacing: 0.3px;
            transition: all 0.3s ease;
            margin-top: 1rem;
            box-shadow: 0 4px 12px rgba(249, 115, 22, 0.2);
        }
        .btn-login:hover {
            background: var(--accent-orange-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 15px rgba(249, 115, 22, 0.3);
            color: white;
        }
        .password-toggle {
            cursor: pointer;
            padding: 0.5rem;
            color: #9CA3AF;
            transition: color 0.2s;
        }
        .password-toggle:hover {
            color: var(--accent-orange);
        }
        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 2rem 0;
            color: #9CA3AF;
            font-size: 0.85rem;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #E5E7EB;
        }
        .divider span {
            padding: 0 1rem;
        }
        .back-link {
            color: var(--text-gray);
            font-size: 0.9rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-radius: 8px;
        }
        .back-link:hover {
            color: var(--accent-orange);
            background: #FFF7ED;
        }
        /* Hide browser default password toggle */
        input[type="password"]::-ms-reveal,
        input[type="password"]::-ms-clear { display: none; }
    </style>
</head>
<body>

    <!-- Main Content -->
    <div class="auth-wrapper" style="position: relative; z-index: 1;">
        <div class="auth-card">
            <div class="auth-header">
                <img src="<?= BASE_URL ?>assets/images/hmjnobg.png" alt="Logo" width="80" class="mb-4">
                <h3 class="fw-bold mb-2" style="color: var(--text-dark); letter-spacing: -0.5px;">Selamat Datang</h3>
                <p class="text-secondary mb-0">Masuk ke akun Anda</p>
            </div>
            
            <div class="auth-body p-0">
            <?php if ($error): ?>
                <div class="alert alert-danger border-0 rounded-3 mb-4 d-flex align-items-center" style="background: #FEF2F2; color: #991B1B;">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <div><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success border-0 rounded-3 mb-4 d-flex align-items-center" style="background: #ECFDF5; color: #065F46;">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <div><?= htmlspecialchars($success) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                
                <!-- Email -->
                <div class="mb-4">
                    <label class="form-label">Email</label>
                    <div class="input-group-custom">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" class="form-control" placeholder="email@domain.com" required autofocus>
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <div class="input-group-custom">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" id="password" class="form-control" placeholder="........" required>
                        <span class="password-toggle" onclick="togglePassword()">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </span>
                    </div>
                </div>

                <button type="submit" class="btn btn-login w-100">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
                </button>
            </form>

            <div class="divider">
                <span>atau</span>
            </div>

            <div class="text-center mb-4">
                <span class="text-secondary small">Belum punya akun?</span>
                <a href="register.php" class="text-decoration-none fw-bold ms-1" style="color: var(--accent-orange);">Daftar Sekarang</a>
            </div>

            <div class="text-center">
                <a href="<?= BASE_URL ?>pages/landing.php" class="back-link text-decoration-none">
                    <i class="bi bi-arrow-left me-2"></i>Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        /**
         * Fungsi untuk menampilkan atau menyembunyikan karakter pada field password
         */
        function togglePassword() {
            const field = document.getElementById('password'); // Elemen input password
            const icon = document.getElementById('toggleIcon'); // Ikon mata
            if (field.type === 'password') {
                field.type = 'text'; // Ubah jadi teks agar terlihat
                icon.classList.replace('bi-eye', 'bi-eye-slash'); // Ubah ikon
            } else {
                field.type = 'password'; // Kembalikan jadi password agar tersembunyi
                icon.classList.replace('bi-eye-slash', 'bi-eye'); // Ubah ikon kembali
            }
        }
    </script>
</body>
</html>
