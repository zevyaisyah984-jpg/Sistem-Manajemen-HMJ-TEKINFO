<?php
/**
 * ============================================================================
 * HALAMAN REGISTRASI
 * ============================================================================
 * 
 * Halaman untuk pendaftaran akun baru bagi pengguna publik.
 * Fitur:
 * - Registrasi dengan email, password, nama, dll
 * - Validasi server-side (email unik, password min 8 karakter)
 * - Password strength meter (client-side)
 * - Perlindungan CSRF
 * - Hash password dengan password_hash()
 * 
 * Setelah registrasi berhasil, user diarahkan ke halaman login.
 * 
 * AKSES: Publik (belum login)
 */

// Memuat konfigurasi database dan helper
require_once __DIR__ . '/../config/db_config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/validation_helper.php';
require_once __DIR__ . '/../config/csrf_helper.php';

// Jika sudah login, redirect ke dashboard
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'pages/user/dashboard.php');
    exit;
}

$error = '';
$success = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Check
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan tidak valid. Silakan coba lagi.';
    } else {
        // Sanitize inputs
        $nama = sanitize_input($_POST['nama'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $no_hp = sanitize_input($_POST['no_hp'] ?? '');
        $instansi = sanitize_input($_POST['instansi'] ?? '');

        // Server-side Validation
        $errors = [];

        if (empty($nama) || strlen($nama) < 3) {
            $errors[] = 'Nama lengkap minimal 3 karakter';
        }

        if (!validate_email($email)) {
            $errors[] = 'Format email tidak valid';
        }

        if (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter';
        }

        if ($password !== $confirm_password) {
            $errors[] = 'Konfirmasi password tidak cocok';
        }

        if (!empty($no_hp) && !validate_phone($no_hp)) {
            $errors[] = 'Format nomor HP tidak valid';
        }

        // Check if email already exists
        if (empty($errors)) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND deleted_at IS NULL");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = 'Email sudah terdaftar. Silakan login atau gunakan email lain.';
            }
            $stmt->close();
        }

        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (nama_lengkap, email, password, no_hp, instansi, role, created_at) VALUES (?, ?, ?, ?, ?, 'user', NOW())");
            $stmt->bind_param('sssss', $nama, $email, $hashed_password, $no_hp, $instansi);

            if ($stmt->execute()) {
                $success = 'Registrasi berhasil! Silakan login dengan akun Anda.';
                // Clear form
                $nama = $email = $no_hp = $instansi = '';
            } else {
                $error = 'Terjadi kesalahan. Silakan coba lagi.';
            }
            $stmt->close();
        }
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    <style>
        :root {
            --bg-warm: #F8F9FA;
            --accent-orange: #FB8500;
            --accent-orange-light: #FFB703;
            --accent-orange-hover: #EA580C;
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --success-green: #10B981;
            --error-red: #EF4444;
        }
        
        body {
            background-color: var(--bg-warm);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            font-family: 'Outfit', 'Inter', system-ui, sans-serif;
            color: var(--text-dark);
        }

        .auth-card {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.06);
            max-width: 480px;
            width: 100%;
            position: relative;
            padding: 2.5rem 2rem;
            border: 1px solid rgba(0, 0, 0, 0.04);
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .auth-header h3 {
            font-weight: 700;
            color: var(--text-dark);
            letter-spacing: -0.5px;
            margin-bottom: 0.5rem;
        }
        
        .auth-header p {
            color: var(--text-gray);
            font-size: 0.95rem;
        }
        
        /* ========== FORM STYLES ========== */
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-size: 0.85rem;
        }
        
        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            background: #ffffff;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            transition: all 0.2s ease;
        }
        
        .input-wrapper:hover {
            border-color: #cbd5e1;
        }
        
        .input-wrapper:focus-within {
            border-color: var(--accent-orange);
            box-shadow: 0 0 0 4px rgba(251, 133, 0, 0.1);
        }
        
        /* Validation States */
        .input-wrapper.is-valid {
            border-color: var(--success-green);
        }
        
        .input-wrapper.is-valid:focus-within {
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1);
        }
        
        .input-wrapper.is-invalid {
            border-color: var(--error-red);
        }
        
        .input-wrapper.is-invalid:focus-within {
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.1);
        }
        
        .input-icon {
            padding: 0 0.75rem 0 1rem;
            color: #94a3b8;
            font-size: 1.25rem; /* Thicker icons */
            display: flex;
            align-items: center;
        }
        
        .input-wrapper:focus-within .input-icon {
            color: var(--accent-orange);
        }
        
        .input-wrapper.is-valid .input-icon {
            color: var(--success-green);
        }
        
        .form-control {
            border: none;
            background: transparent;
            padding: 0.875rem 0.5rem;
            font-size: 0.95rem;
            color: var(--text-dark);
            flex: 1;
        }
        
        .form-control:focus {
            box-shadow: none;
            background: transparent;
        }
        
        .form-control::placeholder {
            color: #94a3b8;
        }
        
        /* Validation Icon */
        .validation-icon {
            padding-right: 1rem;
            font-size: 1.1rem;
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        
        .validation-icon.show {
            opacity: 1;
        }
        
        .validation-icon.valid {
            color: var(--success-green);
        }
        
        .validation-icon.invalid {
            color: var(--error-red);
        }
        
        /* Password Toggle */
        .password-toggle {
            cursor: pointer;
            padding: 0.75rem 1rem;
            color: #94a3b8;
            transition: color 0.2s;
            background: none;
            border: none;
        }
        
        .password-toggle:hover {
            color: var(--accent-orange);
        }
        
        /* ========== PASSWORD STRENGTH METER ========== */
        .password-strength {
            margin-top: 0.5rem;
        }
        
        .strength-bar {
            height: 4px;
            border-radius: 2px;
            background: #e2e8f0;
            overflow: hidden;
            display: flex;
            gap: 3px;
        }
        
        .strength-bar .bar {
            flex: 1;
            height: 100%;
            border-radius: 2px;
            background: #e2e8f0;
            transition: background 0.3s ease;
        }
        
        .strength-bar.weak .bar:nth-child(1) { background: var(--error-red); }
        
        .strength-bar.medium .bar:nth-child(1),
        .strength-bar.medium .bar:nth-child(2) { background: #f59e0b; }
        
        .strength-bar.strong .bar:nth-child(1),
        .strength-bar.strong .bar:nth-child(2),
        .strength-bar.strong .bar:nth-child(3) { background: var(--success-green); }
        
        .strength-text {
            font-size: 0.75rem;
            margin-top: 0.25rem;
            font-weight: 500;
        }
        
        .strength-text.weak { color: var(--error-red); }
        .strength-text.medium { color: #f59e0b; }
        .strength-text.strong { color: var(--success-green); }
        
        /* Input Hint */
        .input-hint {
            font-size: 0.75rem;
            color: #94a3b8;
            margin-top: 0.375rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .input-hint i {
            font-size: 0.8rem;
        }
        
        /* ========== BUTTON STYLES ========== */
        .btn-register {
            background: linear-gradient(135deg, var(--accent-orange-light) 0%, var(--accent-orange) 100%);
            border: none;
            color: white;
            padding: 1rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            margin-top: 0.5rem;
            box-shadow: 0 4px 15px rgba(251, 133, 0, 0.25);
        }
        
        .btn-register:hover {
            background: linear-gradient(135deg, var(--accent-orange) 0%, var(--accent-orange-hover) 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(251, 133, 0, 0.35);
            color: white;
        }
        
        .btn-register:active {
            transform: translateY(0);
        }
        
        /* ========== LOGIN LINK ========== */
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #f1f5f9;
        }
        
        .login-link span {
            color: var(--text-gray);
            font-size: 0.9rem;
        }
        
        .login-link a {
            color: var(--accent-orange);
            font-weight: 600;
            text-decoration: none;
            margin-left: 0.25rem;
            transition: color 0.2s;
        }
        
        .login-link a:hover {
            color: var(--accent-orange-hover);
            text-decoration: underline;
        }
        
        /* ========== ALERTS ========== */
        .alert-custom {
            border-radius: 12px;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            border: none;
        }
        
        .alert-custom.error {
            background: #fef2f2;
            color: #991b1b;
        }
        
        .alert-custom.success {
            background: #ecfdf5;
            color: #065f46;
        }
        
        .alert-custom i {
            font-size: 1.25rem;
            margin-top: 0.1rem;
        }
        
        /* Hide browser default password toggle */
        input[type="password"]::-ms-reveal,
        input[type="password"]::-ms-clear { display: none; }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-header">
            <img src="<?= BASE_URL ?>assets/images/hmjnobg.png" alt="Logo" width="72" class="mb-3">
            <h3>Buat Akun Baru</h3>
            <p class="mb-0">Daftar untuk mengikuti event HMJ Tekinfo</p>
        </div>
        
        <div class="auth-body">
            <?php if ($error): ?>
                <div class="alert-custom error">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div><?= $error ?></div>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert-custom success">
                    <i class="bi bi-check-circle-fill"></i>
                    <div class="flex-grow-1"><?= htmlspecialchars($success) ?></div>
                    <a href="login.php" class="btn btn-sm btn-success fw-bold rounded-pill px-3">Login</a>
                </div>
            <?php endif; ?>

            <form method="POST" id="registerForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                
                <!-- Nama Lengkap -->
                <div class="form-group">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <div class="input-wrapper" id="namaWrapper">
                        <span class="input-icon"><i class="bi bi-person-fill"></i></span>
                        <input type="text" name="nama" id="nama" class="form-control" placeholder="Masukkan nama lengkap" 
                               required minlength="3" value="<?= htmlspecialchars($nama ?? '') ?>">
                        <i class="bi bi-check-circle-fill validation-icon" id="namaValidation"></i>
                    </div>
                </div>

                <!-- Email -->
                <div class="form-group">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <div class="input-wrapper" id="emailWrapper">
                        <span class="input-icon"><i class="bi bi-envelope-fill"></i></span>
                        <input type="email" name="email" id="email" class="form-control" placeholder="email@example.com" 
                               required value="<?= htmlspecialchars($email ?? '') ?>">
                        <i class="bi bi-check-circle-fill validation-icon" id="emailValidation"></i>
                    </div>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <div class="input-wrapper" id="passwordWrapper">
                        <span class="input-icon"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" name="password" id="password" class="form-control" 
                               placeholder="Minimal 8 karakter" required minlength="8">
                        <i class="bi bi-check-circle-fill validation-icon" id="passwordValidation"></i>
                        <button type="button" class="password-toggle" onclick="togglePassword('password', this)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <!-- Password Strength Meter -->
                    <div class="password-strength" id="passwordStrength" style="display: none;">
                        <div class="strength-bar" id="strengthBar">
                            <div class="bar"></div>
                            <div class="bar"></div>
                            <div class="bar"></div>
                        </div>
                        <div class="strength-text" id="strengthText"></div>
                    </div>
                </div>

                <!-- Confirm Password -->
                <div class="form-group">
                    <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                    <div class="input-wrapper" id="confirmWrapper">
                        <span class="input-icon"><i class="bi bi-shield-lock-fill"></i></span>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" 
                               placeholder="Ulangi password" required>
                        <i class="bi bi-check-circle-fill validation-icon" id="confirmValidation"></i>
                        <button type="button" class="password-toggle" onclick="togglePassword('confirm_password', this)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- No HP -->
                <div class="form-group">
                    <label class="form-label">Nomor HP / WhatsApp</label>
                    <div class="input-wrapper" id="phoneWrapper">
                        <span class="input-icon"><i class="bi bi-whatsapp"></i></span>
                        <input type="tel" name="no_hp" id="no_hp" class="form-control" placeholder="08xxxxxxxxxx" 
                               value="<?= htmlspecialchars($no_hp ?? '') ?>" pattern="^08[0-9]{8,11}$">
                        <i class="bi bi-check-circle-fill validation-icon" id="phoneValidation"></i>
                    </div>
                    <div class="input-hint">
                        <i class="bi bi-info-circle"></i>
                        <span>Format: 08xxxxxxxxxx (10-13 digit, dimulai dengan 08)</span>
                    </div>
                </div>

                <!-- Instansi -->
                <div class="form-group">
                    <label class="form-label">Asal Instansi / Jurusan</label>
                    <div class="input-wrapper">
                        <span class="input-icon"><i class="bi bi-building-fill"></i></span>
                        <input type="text" name="instansi" class="form-control" placeholder="Contoh: Teknik Informatika - UNJ"
                               value="<?= htmlspecialchars($instansi ?? '') ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-register w-100">
                    <i class="bi bi-person-plus-fill me-2"></i>Daftar Sekarang
                </button>

                <div class="login-link">
                    <span>Sudah punya akun?</span>
                    <a href="login.php">Login di sini</a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword(fieldId, toggleBtn) {
            const field = document.getElementById(fieldId);
            const icon = toggleBtn.querySelector('i');
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }

        // Real-time validation
        function validateField(input, wrapper, validationIcon, validatorFn) {
            const isValid = validatorFn(input.value);
            
            if (input.value.length > 0) {
                validationIcon.classList.add('show');
                if (isValid) {
                    wrapper.classList.add('is-valid');
                    wrapper.classList.remove('is-invalid');
                    validationIcon.classList.add('valid');
                    validationIcon.classList.remove('invalid');
                } else {
                    wrapper.classList.add('is-invalid');
                    wrapper.classList.remove('is-valid');
                    validationIcon.classList.add('invalid');
                    validationIcon.classList.remove('valid');
                }
            } else {
                wrapper.classList.remove('is-valid', 'is-invalid');
                validationIcon.classList.remove('show', 'valid', 'invalid');
            }
        }

        // Nama validation
        document.getElementById('nama').addEventListener('input', function() {
            validateField(
                this,
                document.getElementById('namaWrapper'),
                document.getElementById('namaValidation'),
                (val) => val.trim().length >= 3
            );
        });

        // Email validation
        document.getElementById('email').addEventListener('input', function() {
            validateField(
                this,
                document.getElementById('emailWrapper'),
                document.getElementById('emailValidation'),
                (val) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)
            );
        });

        // Password validation with strength meter
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthContainer = document.getElementById('passwordStrength');
            const strengthBar = document.getElementById('strengthBar');
            const strengthText = document.getElementById('strengthText');
            
            // Show/hide strength meter
            if (password.length > 0) {
                strengthContainer.style.display = 'block';
                
                // Calculate strength
                let strength = 0;
                if (password.length >= 8) strength++;
                if (password.length >= 12) strength++;
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[^A-Za-z0-9]/.test(password)) strength++;
                
                // Update UI
                strengthBar.classList.remove('weak', 'medium', 'strong');
                strengthText.classList.remove('weak', 'medium', 'strong');
                
                if (strength <= 2) {
                    strengthBar.classList.add('weak');
                    strengthText.classList.add('weak');
                    strengthText.textContent = '⚠️ Lemah - Tambahkan huruf besar, angka, atau simbol';
                } else if (strength <= 3) {
                    strengthBar.classList.add('medium');
                    strengthText.classList.add('medium');
                    strengthText.textContent = '⚡ Sedang - Tambahkan variasi untuk lebih kuat';
                } else {
                    strengthBar.classList.add('strong');
                    strengthText.classList.add('strong');
                    strengthText.textContent = '✓ Kuat - Password aman';
                }
            } else {
                strengthContainer.style.display = 'none';
            }
            
            // Validation
            validateField(
                this,
                document.getElementById('passwordWrapper'),
                document.getElementById('passwordValidation'),
                (val) => val.length >= 8
            );
            
            // Also check confirm if filled
            const confirm = document.getElementById('confirm_password');
            if (confirm.value.length > 0) {
                confirm.dispatchEvent(new Event('input'));
            }
        });

        // Confirm password validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            validateField(
                this,
                document.getElementById('confirmWrapper'),
                document.getElementById('confirmValidation'),
                (val) => val.length > 0 && val === password
            );
        });

        // Phone validation
        document.getElementById('no_hp').addEventListener('input', function() {
            validateField(
                this,
                document.getElementById('phoneWrapper'),
                document.getElementById('phoneValidation'),
                (val) => val === '' || /^08[0-9]{8,11}$/.test(val)
            );
        });

        // Form submission validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            
            if (password !== confirm) {
                e.preventDefault();
                alert('Konfirmasi password tidak cocok!');
            }
        });
    </script>
</body>
</html>
