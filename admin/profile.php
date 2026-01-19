<?php
/**
 * ============================================================================
 * ADMIN: PENGATURAN PROFIL
 * ============================================================================
 * 
 * Halaman untuk mengelola profil akun administrator.
 * Fitur:
 * - Update nama lengkap, email, nomor WhatsApp
 * - Upload/ganti foto profil
 * - Ganti password
 * 
 * Validasi:
 * - Email tidak boleh duplikat dengan user lain
 * - Format foto: JPG/PNG, maksimal 2MB
 * - Password minimal 6 karakter
 * 
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../config/db_config.php';
require_once __DIR__ . '/../config/auth.php';

// Wajib login dan role admin
requireAuth();
requireRole('admin');

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// ===========================================
// PROSES UPDATE PROFIL (METHOD POST)
// ===========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $email = trim($_POST['email']);
    $no_hp = trim($_POST['no_hp']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    if (empty($nama_lengkap)) {
        $error_msg = "Nama lengkap tidak boleh kosong.";
    } elseif (empty($email)) {
        $error_msg = "Email tidak boleh kosong.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Format email tidak valid.";
    } elseif (strlen($no_hp) > 20) {
        $error_msg = "Nomor Handphone terlalu panjang (maksimal 20 karakter).";
    } else {
        // Check if email is taken by another user
        $stmtCheck = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmtCheck->bind_param("si", $email, $user_id);
        $stmtCheck->execute();
        if ($stmtCheck->get_result()->num_rows > 0) {
            $error_msg = "Email sudah digunakan oleh pengguna lain.";
        } else {
            // Base query components
            $sql = "UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ?";
            $types = "sss";
            $params = [$nama_lengkap, $email, $no_hp];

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
                    $uploadDir = __DIR__ . '/../assets/uploads/avatars/';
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
                    // $_SESSION['username'] = $username; // Username no longer updated here
                } else {
                    $error_msg = "Gagal memperbarui profil: " . $conn->error;
                }
            }
        }
    }
}

// Fetch Current User Data
$stmt = $conn->prepare("SELECT username, email, nama_lengkap, no_hp, foto FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Profil Admin - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .profile-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.04);
            max-width: 800px;
        }
        .avatar-preview {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #fff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-0">
            <!-- Enhanced Header -->
            <div class="admin-header-mesh mb-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h1 class="admin-title-sora fw-bold mb-1">Pengaturan Profil</h1>
                        <p class="mb-0 text-muted">Kelola informasi akun Administrator Anda</p>
                    </div>
                </div>
            </div>

            <div class="px-4 pb-5">
                <div class="card-modern-table mx-auto p-4 p-md-5" style="max-width: 900px;">
                    


                    <form method="POST" enctype="multipart/form-data">
                        <div class="row g-4">
                            <!-- Avatar Column -->
                            <div class="col-md-4 text-center border-end">
                                <div class="mb-3">
                                    <?php 
                                    $photoPath = (!empty($user['foto']) && file_exists(__DIR__ . '/../assets/uploads/avatars/' . $user['foto'])) 
                                                ? BASE_URL . 'assets/uploads/avatars/' . $user['foto'] 
                                                : BASE_URL . 'assets/images/hmjnobg.png';
                                    ?>
                                    <img src="<?= $photoPath ?>" class="avatar-preview mb-3" id="imgPreview">
                                    <div class="mt-2">
                                        <label for="foto" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                            <i class="bi bi-camera me-1"></i> Ganti Foto
                                        </label>
                                        <input type="file" name="foto" id="foto" class="d-none" accept="image/*" onchange="previewImage(this)">
                                    </div>
                                    <small class="text-muted d-block mt-2">Maksimal 2MB (JPG/PNG)</small>
                                </div>
                            </div>

                            <!-- Info Column -->
                            <div class="col-md-8">
                                <h5 class="fw-bold mb-4">Informasi Dasar</h5>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-secondary">NAMA LENGKAP</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-0"><i class="bi bi-person text-secondary"></i></span>
                                        <input type="text" name="nama_lengkap" class="form-control bg-light border-0" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <label class="form-label small fw-bold text-secondary">NOMOR WHATSAPP</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-0"><i class="bi bi-whatsapp text-secondary"></i></span>
                                            <input type="text" name="no_hp" class="form-control bg-light border-0" value="<?= htmlspecialchars($user['no_hp']) ?>" placeholder="08xxxxxxxxxx">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label small fw-bold text-secondary">EMAIL</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-0"><i class="bi bi-envelope text-secondary"></i></span>
                                        <input type="email" name="email" class="form-control bg-light border-0" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                                    </div>
                                </div>

                                <hr class="my-4">
                                <h5 class="fw-bold mb-4">Keamanan</h5>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-secondary">PASSWORD BARU</label>
                                        <input type="password" name="password" class="form-control bg-light border-0" placeholder="Kosongkan jika tidak ganti">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-secondary">KONFIRMASI PASSWORD</label>
                                        <input type="password" name="password_confirm" class="form-control bg-light border-0" placeholder="Ulangi password baru">
                                    </div>
                                </div>

                                <div class="mt-5 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary-custom px-4 hover-lift">
                                        <i class="bi bi-check2-circle me-2"></i> Simpan Perubahan
                                    </button>
                                    <a href="dashboard.php" class="btn btn-outline-dark px-4 hover-lift" style="border-radius: 12px;">
                                        Batal
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('imgPreview').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// SweetAlert2 Feedback
<?php if ($success_msg): ?>
    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: '<?= $success_msg ?>',
        confirmButtonColor: '#F97316',
        timer: 3000,
        timerProgressBar: true
    }).then((result) => {
        window.location.href = 'dashboard.php';
    });
<?php endif; ?>

<?php if ($error_msg): ?>
    Swal.fire({
        icon: 'error',
        title: 'Oops...',
        text: '<?= $error_msg ?>',
        confirmButtonColor: '#F97316'
    });
<?php endif; ?>
</script>
</body>
</html>
