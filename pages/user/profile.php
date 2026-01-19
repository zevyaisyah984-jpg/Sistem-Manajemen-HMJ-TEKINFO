<?php
/**
 * ============================================================================
 * PENGATURAN AKUN (PROFIL USER)
 * ============================================================================
 * 
 * Halaman untuk mengelola data akun pengguna yang sedang login.
 * Fitur:
 * - Update nama lengkap dan email
 * - Upload/ganti foto profil
 * - Ubah nomor WhatsApp
 * - Ganti password
 * 
 * Validasi:
 * - Email tidak boleh duplikat dengan user lain
 * - Format foto: JPG/PNG, maksimal 2MB
 * - Password minimal 6 karakter
 * 
 * AKSES: Wajib login
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login untuk akses halaman ini
requireAuth();

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// ===========================================
// PROSES UPDATE PROFIL (METHOD POST)
// ===========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $no_hp = trim($_POST['no_hp']);
    $email = trim($_POST['email']);
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if (empty($nama_lengkap)) {
        $error_msg = "Nama lengkap tidak boleh kosong.";
    } elseif (empty($email)) {
        $error_msg = "Email tidak boleh kosong.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Format email tidak valid.";
    } else {
        // Check if email is taken by another user
        $stmtCheck = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmtCheck->bind_param("si", $email, $user_id);
        $stmtCheck->execute();
        if ($stmtCheck->get_result()->num_rows > 0) {
            $error_msg = "Email sudah digunakan oleh pengguna lain.";
        } else {
            // Base query components
            $sql = "UPDATE users SET nama_lengkap = ?, no_hp = ?, email = ?";
            $types = "sss";
            $params = [$nama_lengkap, $no_hp, $email];

            // Handle Avatar Upload
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
                $allowed = ['jpg', 'jpeg', 'png'];
                $filename = $_FILES['foto']['name'];
                $filetype = pathinfo($filename, PATHINFO_EXTENSION);
                $filesize = $_FILES['foto']['size'];

                if (!in_array(strtolower($filetype), $allowed)) {
                    $error_msg = "Format foto tidak valid (jpg/png).";
                } elseif ($filesize > 2 * 1024 * 1024) {
                    $error_msg = "Ukuran foto maksimal 2MB.";
                } else {
                    $newFilename = 'avatar_' . $user_id . '_' . time() . '.' . $filetype;
                    $uploadDir = __DIR__ . '/../../assets/uploads/avatars/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

                    if (move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $newFilename)) {
                        $sql .= ", foto = ?";
                        $types .= "s";
                        $params[] = $newFilename;
                        $_SESSION['foto'] = $newFilename; // Update session
                    } else {
                        $error_msg = "Gagal mengupload foto.";
                    }
                }
            }

            // Handle Password Update (Only if no error yet)
            if (empty($error_msg) && !empty($password)) {
                if ($password !== $password_confirm) {
                    $error_msg = "Konfirmasi password tidak cocok.";
                } elseif (strlen($password) < 6) {
                    $error_msg = "Password minimal 6 karakter.";
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $sql .= ", password = ?";
                    $types .= "s";
                    $params[] = $hashed_password;
                }
            }

            if (empty($error_msg)) {
                $sql .= " WHERE id = ?";
                $types .= "i";
                $params[] = $user_id;

                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$params);

                if ($stmt->execute()) {
                    $success_msg = "Profil berhasil diperbarui.";
                    $_SESSION['nama_lengkap'] = $nama_lengkap;
                } else {
                    $error_msg = "Gagal memperbarui profil: " . $conn->error;
                }
            }
        }
    }
}



// Fetch Current User Data
$stmt = $conn->prepare("SELECT username, email, nama_lengkap, no_hp, instansi, foto FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Akun - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Outfit:wght@500;600;700&display=swap');
        
        /* Using Global Variables */
        
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: var(--bg-body);
        }
        h1, h2, h3, h4, h5, h6 { font-family: 'Outfit', sans-serif; }
        
        /* ========== AVATAR UPLOAD STYLES ========== */
        .avatar-upload-container {
            position: relative;
            width: 140px;
            height: 140px;
            margin: 0 auto 1.5rem;
        }
        
        .avatar-upload-preview {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            border: 4px solid #fff;
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
            object-fit: cover;
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        
        .avatar-upload-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .avatar-upload-preview .placeholder-icon {
            font-size: 3.5rem;
            color: #94a3b8;
        }
        
        .avatar-upload-btn {
            position: absolute;
            bottom: 5px;
            right: 5px;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent-light) 0%, var(--accent) 100%);
            border: 3px solid #fff;
            box-shadow: 0 4px 12px rgba(249, 115, 22, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .avatar-upload-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(251, 133, 0, 0.45);
        }
        
        .avatar-upload-btn i {
            color: #fff;
            font-size: 1.1rem;
        }
        
        .avatar-upload-input {
            display: none;
        }
        
        /* ========== FORM CARD STYLES ========== */
        .profile-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.04);
            overflow: hidden;
            max-width: 700px;
            margin: 0 auto;
        }
        
        .section-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .section-header .icon-wrapper {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .section-header .icon-wrapper.profile {
            background: linear-gradient(135deg, rgba(249, 115, 22, 0.1) 0%, rgba(249, 115, 22, 0.05) 100%);
            color: #F97316;
        }
        
        .section-header .icon-wrapper.contact {
            background: linear-gradient(135deg, rgba(249, 115, 22, 0.1) 0%, rgba(249, 115, 22, 0.05) 100%);
            color: #F97316;
        }
        
        .section-header .icon-wrapper.security {
            background: linear-gradient(135deg, rgba(249, 115, 22, 0.1) 0%, rgba(249, 115, 22, 0.05) 100%);
            color: #F97316;
        }
        
        .section-header h6 {
            font-weight: 700;
            color: var(--text-dark);
            margin: 0;
            font-size: 1.1rem;
        }
        
        .section-header p {
            color: var(--text-gray);
            font-size: 0.8rem;
            margin: 0;
        }
        
        .section-divider {
            height: 1px;
            background: linear-gradient(90deg, transparent 0%, #e2e8f0 50%, transparent 100%);
            margin: 2rem 0;
        }
        
        /* ========== INPUT STYLES WITH ICONS ========== */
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
        
        .input-wrapper.readonly {
            background-color: #f8fafc;
        }
        
        .input-wrapper.is-valid {
            border-color: var(--success-green);
        }
        
        .input-wrapper.is-valid:focus-within {
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1);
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
        
        .input-wrapper.is-valid .input-icon {
            color: var(--success-green);
        }
        
        .form-control {
            border: none;
            background: transparent;
            padding: 0.875rem 0.5rem;
            font-size: 0.95rem;
            color: var(--text-dark); /* Dark text for filled values */
            flex: 1;
        }
        
        .form-control:focus {
            box-shadow: none;
            background: transparent;
        }
        
        .form-control::placeholder {
            color: #94a3b8;
        }
        
        .form-control[readonly] {
            color: var(--text-gray);
            cursor: not-allowed;
        }
        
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
        
        /* ========== PASSWORD TOGGLE ========== */
        .password-toggle {
            background: none;
            border: none;
            padding: 0.75rem 1rem;
            color: #94a3b8;
            cursor: pointer;
            transition: color 0.2s ease;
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
        
        /* ========== ACTION BUTTONS ========== */
        .action-bar {
            background: #fff;
            border-top: 1px solid #f1f5f9;
            padding: 1.5rem 2rem;
            margin: 2rem -2rem -2rem;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
        }
        
        .btn-save {
            background: linear-gradient(135deg, #F97316 0%, #EA580C 100%);
            border: none;
            color: #fff;
            font-weight: 600;
            padding: 0.875rem 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.3);
            transition: all 0.3s ease;
        }
        
        .btn-save:hover {
            background: linear-gradient(135deg, #EA580C 0%, #C2410C 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(249, 115, 22, 0.4);
            color: #fff;
        }
        
        .btn-cancel {
            background: transparent;
            border: 2px solid #e2e8f0;
            color: var(--text-gray);
            font-weight: 600;
            padding: 0.875rem 1.5rem;
            border-radius: 12px;
            transition: all 0.2s ease;
        }
        
        .btn-cancel:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #475569;
        }
        
        /* ========== TOAST NOTIFICATION ========== */
        .toast-container {
            position: fixed;
            top: 1.5rem;
            right: 1.5rem;
            z-index: 9999;
        }
        
        .custom-toast {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            background: #fff;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.12);
            border-left: 4px solid;
            animation: slideIn 0.3s ease;
            min-width: 320px;
        }
        
        .custom-toast.success {
            border-left-color: var(--success-green);
        }
        
        .custom-toast.error {
            border-left-color: var(--error-red);
        }
        
        .custom-toast .toast-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }
        
        .custom-toast.success .toast-icon {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-green);
        }
        
        .custom-toast.error .toast-icon {
            background: rgba(239, 68, 68, 0.1);
            color: var(--error-red);
        }
        
        .custom-toast .toast-content h6 {
            font-weight: 600;
            color: var(--text-dark);
            margin: 0 0 0.125rem;
            font-size: 0.9rem;
        }
        
        .custom-toast .toast-content p {
            color: var(--text-gray);
            margin: 0;
            font-size: 0.8rem;
        }
        
        .custom-toast .toast-close {
            margin-left: auto;
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(100%); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        @keyframes slideOut {
            from { opacity: 1; transform: translateX(0); }
            to { opacity: 0; transform: translateX(100%); }
        }
        
        @media (max-width: 768px) {
            .action-bar {
                margin: 2rem -1.5rem -1.5rem;
                padding: 1rem 1.5rem;
                flex-direction: column;
            }
            .action-bar .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body class="bg-light app-body">

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<div class="container-fluid p-0 app-container">
    <div class="row g-0 flex-nowrap app-row">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="col px-4 py-4 main-content">
            
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="d-flex align-items-center gap-3">
                    <!-- Mobile Sidebar Toggle -->
                    <button class="btn border-0 p-0 d-md-none text-dark" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                        <i class="bi bi-list fs-1"></i>
                    </button>
                    <div>
                        <h1 class="h3 fw-bold mb-1 text-dark">Pengaturan Akun</h1>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0" style="font-size: 0.85rem;">
                                <li class="breadcrumb-item text-muted">Dashboard</li>
                                <li class="breadcrumb-item active text-secondary" aria-current="page">Pengaturan</li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>

            <!-- Profile Card -->
            <div class="profile-card">
                <div class="p-4 p-md-5">
                    
                    <form method="POST" action="" enctype="multipart/form-data" id="profileForm">
                        
                        <!-- Avatar Upload Section -->
                        <div class="text-center mb-4">
                            <div class="avatar-upload-container">
                                <div class="avatar-upload-preview" id="avatarPreview">
                                    <?php if (!empty($user['foto'])): ?>
                                        <img src="<?= BASE_URL ?>assets/uploads/avatars/<?= $user['foto'] ?>?v=<?= time() ?>" alt="Avatar" id="avatarImage">
                                    <?php else: ?>
                                        <i class="bi bi-person-fill placeholder-icon" id="avatarPlaceholder"></i>
                                    <?php endif; ?>
                                </div>
                                <label class="avatar-upload-btn" for="foto" title="Ganti Foto">
                                    <i class="bi bi-camera-fill"></i>
                                </label>
                                <input type="file" class="avatar-upload-input" id="foto" name="foto" accept="image/png, image/jpeg, image/jpg">
                            </div>
                            <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($user['nama_lengkap'] ?? 'User') ?></h5>
                            <p class="text-muted small mb-0">Maksimal 2MB • Format: JPG, PNG</p>
                        </div>

                        <!-- Section 1: Informasi Profil -->
                        <div class="section-header">
                            <div class="icon-wrapper profile">
                                <i class="bi bi-person-badge-fill fs-5"></i>
                            </div>
                            <div>
                                <h6>Informasi Profil</h6>
                                <p>Data identitas dan institusi</p>
                            </div>
                        </div>

                            <div class="col-12">
                                <div class="form-group">
                                    <label class="form-label">NAMA LENGKAP</label>
                                    <div class="input-wrapper" id="namaWrapper">
                                        <span class="input-icon"><i class="bi bi-person-fill"></i></span>
                                        <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" 
                                               value="<?= htmlspecialchars($user['nama_lengkap'] ?? '') ?>" 
                                               placeholder="Masukkan nama lengkap" required>
                                        <i class="bi bi-check-circle-fill validation-icon" id="namaValidation"></i>
                                    </div>
                                </div>
                            </div>


                        <div class="section-divider"></div>

                        <!-- Section 2: Kontak & Akun -->
                        <div class="section-header">
                            <div class="icon-wrapper contact">
                                <i class="bi bi-envelope-at-fill fs-5"></i>
                            </div>
                            <div>
                                <h6>Kontak & Akun</h6>
                                <p>Email dan nomor yang dapat dihubungi</p>
                            </div>
                        </div>

                        <div class="row g-3 mb-0">

                            <div class="col-12">
                                <div class="form-group">
                                    <label class="form-label">EMAIL</label>
                                    <div class="input-wrapper" id="emailWrapper">
                                        <span class="input-icon"><i class="bi bi-envelope-fill"></i></span>
                                        <input type="email" class="form-control" id="email" name="email"
                                               value="<?= htmlspecialchars($user['email'] ?? '') ?>" placeholder="Masukkan alamat email">
                                        <i class="bi bi-check-circle-fill validation-icon" id="emailValidation"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-group">
                                    <label class="form-label">NOMOR WHATSAPP</label>
                                    <div class="input-wrapper" id="phoneWrapper">
                                        <span class="input-icon"><i class="bi bi-whatsapp"></i></span>
                                        <input type="tel" class="form-control" id="no_hp" name="no_hp" 
                                               value="<?= htmlspecialchars($user['no_hp'] ?? '') ?>" 
                                               placeholder="Contoh: 08123456789" pattern="^08[0-9]{8,11}$">
                                        <i class="bi bi-check-circle-fill validation-icon" id="phoneValidation"></i>
                                    </div>
                                    <div class="input-hint">
                                        <i class="bi bi-info-circle"></i>
                                        <span>Format: 08xxxxxxxxxx (10-13 digit, dimulai dengan 08)</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="section-divider"></div>

                        <!-- Section 3: Keamanan -->
                        <div class="section-header">
                            <div class="icon-wrapper security">
                                <i class="bi bi-shield-lock-fill fs-5"></i>
                            </div>
                            <div>
                                <h6>Keamanan Akun</h6>
                                <p>Kosongkan jika tidak ingin mengubah password</p>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">PASSWORD BARU</label>
                                    <div class="input-wrapper">
                                        <span class="input-icon"><i class="bi bi-lock-fill"></i></span>
                                        <input type="password" class="form-control" id="password" name="password" 
                                               minlength="6" placeholder="Minimal 6 karakter">
                                        <button type="button" class="password-toggle" data-target="password">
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
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">KONFIRMASI PASSWORD</label>
                                    <div class="input-wrapper">
                                        <span class="input-icon"><i class="bi bi-shield-check"></i></span>
                                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" 
                                               minlength="6" placeholder="Ulangi password baru">
                                        <button type="button" class="password-toggle" data-target="password_confirm">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Bar -->
                        <div class="action-bar">
                            <a href="dashboard.php" class="btn btn-cancel">
                                <i class="bi bi-x-lg me-2"></i>Batal
                            </a>
                            <button type="submit" class="btn btn-save">
                                <i class="bi bi-check2 me-2"></i>Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // ========== TOAST NOTIFICATION ==========
    function showToast(type, title, message) {
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        toast.className = `custom-toast ${type}`;
        toast.innerHTML = `
            <div class="toast-icon">
                <i class="bi ${type === 'success' ? 'bi-check-lg' : 'bi-exclamation-lg'}"></i>
            </div>
            <div class="toast-content">
                <h6>${title}</h6>
                <p>${message}</p>
            </div>
            <button class="toast-close" onclick="this.parentElement.remove()">
                <i class="bi bi-x-lg"></i>
            </button>
        `;
        container.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease forwards';
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    }
    
    <?php if ($success_msg): ?>
        showToast('success', 'Berhasil', '<?= addslashes($success_msg) ?>');
    <?php endif; ?>
    
    <?php if ($error_msg): ?>
        showToast('error', 'Gagal', '<?= addslashes($error_msg) ?>');
    <?php endif; ?>
    
    // ========== PASSWORD VISION TOGGLE ==========
    document.querySelectorAll('.password-toggle').forEach(btn => {
        btn.addEventListener('click', function() {
            const targetId = this.dataset.target;
            const input = document.getElementById(targetId);
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    });
    
    // ========== IMAGE PREVIEW ==========
    const fotoInput = document.getElementById('foto');
    const avatarPreview = document.getElementById('avatarPreview');
    
    fotoInput.addEventListener('change', function(e) {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                // Remove placeholder icon if exists
                const placeholder = document.getElementById('avatarPlaceholder');
                if (placeholder) placeholder.remove();
                
                // Update or create image
                let img = document.getElementById('avatarImage');
                if (!img) {
                    img = document.createElement('img');
                    img.id = 'avatarImage';
                    avatarPreview.appendChild(img);
                }
                img.src = e.target.result;
            }
            
            reader.readAsDataURL(this.files[0]);
        }
    });

    // ========== VALIDATION REAL-TIME ==========
    function validateField(input, wrapper, icon, validator) {
        if (validator(input.value)) {
            wrapper.classList.remove('is-invalid');
            wrapper.classList.add('is-valid');
            icon.classList.remove('bi-x-circle-fill', 'text-danger');
            icon.classList.add('bi-check-circle-fill', 'valid', 'show');
        } else {
            wrapper.classList.remove('is-valid');
            // wrapper.classList.add('is-invalid'); // Optional visual
            icon.classList.remove('bi-check-circle-fill', 'valid');
            icon.classList.add('bi-x-circle-fill', 'text-danger', 'show'); // If you want error icon
            // For now just hiding valid icon is enough or showing valid
            if (input.value === '') {
                 icon.classList.remove('show');
            }
        }
    }
    
    const namaInput = document.getElementById('nama_lengkap');
    namaInput.addEventListener('input', function() {
        validateField(
            this,
            document.getElementById('namaWrapper'),
            document.getElementById('namaValidation'),
            (val) => val.length > 2
        );
    });
    if (namaInput.value.length > 0) namaInput.dispatchEvent(new Event('input'));

    // ========== PASSWORD STRENGTH ==========
    const passInput = document.getElementById('password');
    const strengthContainer = document.getElementById('passwordStrength');
    const strengthBar = document.getElementById('strengthBar');
    const strengthText = document.getElementById('strengthText');
    
    passInput.addEventListener('input', function() {
        if (this.value.length > 0) {
            strengthContainer.style.display = 'block';
            const val = this.value;
            let strength = 0;
            
            if (val.length >= 6) strength++;
            if (val.length >= 10) strength++;
            if (/[A-Z]/.test(val)) strength++;
            if (/[0-9]/.test(val)) strength++;
            if (/[^A-Za-z0-9]/.test(val)) strength++;
            
            strengthBar.className = 'strength-bar'; // Reset
            strengthText.className = 'strength-text';
            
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
    });
    
    const phoneInput = document.getElementById('no_hp');
    phoneInput.addEventListener('input', function() {
        validateField(
            this,
            document.getElementById('phoneWrapper'),
            document.getElementById('phoneValidation'),
            (val) => val === '' || /^08[0-9]{8,11}$/.test(val)
        );
    });
    if (phoneInput.value.length > 0) phoneInput.dispatchEvent(new Event('input'));
    
    const emailInput = document.getElementById('email');
    emailInput.addEventListener('input', function() {
        validateField(
            this,
            document.getElementById('emailWrapper'),
            document.getElementById('emailValidation'),
            (val) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)
        );
    });
    if (emailInput.value.length > 0) emailInput.dispatchEvent(new Event('input'));
    
    // ========== FORM SUBMISSION ==========
    document.getElementById('profileForm').addEventListener('submit', function(e) {
        const password = document.getElementById('password').value;
        const confirm = document.getElementById('password_confirm').value;
        
        if (password && password !== confirm) {
            e.preventDefault();
            showToast('error', 'Password Tidak Cocok', 'Konfirmasi password harus sama dengan password baru.');
            return;
        }
        
        if (password && password.length < 6) {
            e.preventDefault();
            showToast('error', 'Password Terlalu Pendek', 'Password minimal harus 6 karakter.');
            return;
        }
    });
});
</script>
</body>
</html>
