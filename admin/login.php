<?php
require_once __DIR__ . '/../config/db_config.php';
require_once __DIR__ . '/../config/auth.php';

if (isLoggedIn() && hasRole('admin')) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    $loginResult = loginUser($conn, $username, $password);
    
    if ($loginResult['success']) {
        if (hasRole('admin')) {
            header('Location: dashboard.php');
            exit;
        } else {
            logoutUser(); // Force logout if not admin
            $error = "Akses ditolak. Anda bukan Admin.";
        }
    } else {
        $error = $loginResult['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap');
        
        :root {
            --accent-orange: #FB8500;
            --accent-orange-light: #FFB703;
            --accent-orange-hover: #EA580C;
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --error-red: #EF4444;
        }
        
        body { 
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            display: flex; 
            align-items: center; 
            justify-content: center; 
            min-height: 100vh;
            padding: 1rem;
        }
        
        /* Background Pattern - Softer */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(circle at 25% 25%, rgba(251, 146, 60, 0.12) 0%, transparent 50%),
                radial-gradient(circle at 75% 75%, rgba(249, 115, 22, 0.08) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }
        
        .login-card { 
            position: relative;
            z-index: 1;
            width: 100%; 
            max-width: 420px; 
            background: #ffffff; 
            border-radius: 24px; 
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            overflow: hidden;
        }
        
        .card-header-section {
            background: linear-gradient(145deg, #FB923C 0%, #F97316 50%, #EA580C 100%);
            padding: 2.5rem 2rem 2rem;
            text-align: center;
            position: relative;
        }
        
        .card-header-section::after {
            content: '';
            position: absolute;
            bottom: -20px;
            left: 0;
            right: 0;
            height: 40px;
            background: #ffffff;
            border-radius: 50% 50% 0 0;
        }
        
        .admin-icon {
            width: 72px;
            height: 72px;
            background: rgba(255,255,255,0.2);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            backdrop-filter: blur(10px);
        }
        
        .admin-icon i {
            font-size: 2rem;
            color: #fff;
        }
        
        .card-header-section h4 {
            color: #fff;
            font-weight: 700;
            margin-bottom: 0.25rem;
            font-size: 1.5rem;
        }
        
        .card-header-section p {
            color: rgba(255,255,255,0.85);
            font-size: 0.9rem;
            margin: 0;
        }
        
        .card-body-section {
            padding: 2rem 2rem 2.5rem;
        }
        
        /* Form Styles */
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        .form-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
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
        
        .input-icon {
            padding: 0 0.75rem 0 1rem;
            color: #94a3b8;
            font-size: 1.25rem;
            display: flex;
            align-items: center;
        }
        
        .input-wrapper:focus-within .input-icon {
            color: var(--accent-orange);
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
        
        /* Password Toggle */
        .password-toggle {
            background: none;
            border: none;
            padding: 0.75rem 1rem;
            color: #94a3b8;
            cursor: pointer;
            transition: color 0.2s;
        }
        
        .password-toggle:hover {
            color: var(--accent-orange);
        }
        
        /* Button - Softer Gradient */
        .btn-login {
            background: linear-gradient(145deg, #FB923C 0%, #F97316 50%, #EA580C 100%);
            border: none;
            color: #fff;
            font-weight: 600;
            padding: 1rem;
            border-radius: 12px;
            font-size: 1rem;
            box-shadow: 0 4px 20px rgba(249, 115, 22, 0.25);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(251, 133, 0, 0.4);
            color: #fff;
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        /* Alert */
        .alert-custom {
            background: #fef2f2;
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 12px;
            padding: 0.875rem 1rem;
            color: #991b1b;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
        }
        
        /* Back Link */
        .back-link {
            text-align: center;
            padding-top: 1.5rem;
            border-top: 1px solid #f1f5f9;
            margin-top: 1.5rem;
        }
        
        .back-link a {
            color: var(--text-gray);
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
        }
        
        .back-link a:hover {
            color: var(--accent-orange);
        }
        
        /* Security Badge */
        .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.375rem;
            font-size: 0.75rem;
            color: #94a3b8;
            margin-top: 1.5rem;
        }
        
        .security-badge i {
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <!-- Header Section -->
        <div class="card-header-section">
            <div class="admin-icon">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <h4>Admin Portal</h4>
            <p>Masuk untuk mengelola sistem</p>
        </div>
        
        <!-- Body Section -->
        <div class="card-body-section">
            <?php if ($error): ?>
                <div class="alert-custom">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="loginForm">
                <div class="form-group">
                    <label class="form-label">Username / Email</label>
                    <div class="input-wrapper">
                        <span class="input-icon"><i class="bi bi-person-fill"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-wrapper">
                        <span class="input-icon"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword()">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-login w-100">
                    <i class="bi bi-box-arrow-in-right"></i>
                    Masuk ke Dashboard
                </button>
            </form>
            
            <div class="security-badge">
                <i class="bi bi-shield-check"></i>
                <span>Koneksi aman & terenkripsi</span>
            </div>
            
            <div class="back-link">
                <a href="../index.php">
                    <i class="bi bi-arrow-left"></i>
                    Kembali ke Website
                </a>
            </div>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const password = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
            
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                password.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }
    </script>
</body>
</html>
