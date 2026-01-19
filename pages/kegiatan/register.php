<?php
/**
 * ============================================================================
 * HALAMAN PENDAFTARAN EVENT
 * ============================================================================
 * 
 * Proses pendaftaran pengguna ke sebuah kegiatan/event.
 * Fitur:
 * - Form pendaftaran dengan data dari profil pengguna (auto-fill)
 * - Upload KTM (Kartu Tanda Mahasiswa) dan bukti pembayaran
 * - Validasi duplikasi pendaftaran
 * - Menyimpan data ke tabel pendaftaran_kegiatan
 * 
 * Parameter URL:
 * - id: ID kegiatan yang ingin didaftarkan
 * 
 * AKSES: Wajib login untuk mendaftar event
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// ===========================================
// PENGAMANAN: Wajib Login
// ===========================================
requireAuth();

// Mengambil ID user dari session
$user_id = $_SESSION['user_id'];

// ===========================================
// MENGAMBIL DATA EVENT
// ===========================================
$id = $_GET['id'] ?? 0; // ID event dari URL
$stmt = $conn->prepare("SELECT * FROM kegiatan WHERE id = ? AND deleted_at IS NULL");
$stmt->bind_param('i', $id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

// Cek apakah event ada dan pendaftaran masih dibuka
if (!$event || $event['status_pendaftaran'] != 'buka') {
    echo '<!DOCTYPE html><html><head><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"></head>
    <body class="d-flex justify-content-center align-items-center min-vh-100" style="background: #0a0a0a; color: #e2e8f0;">
    <div class="text-center"><h1 class="text-warning">Pendaftaran Ditutup</h1><p class="text-secondary">Maaf, pendaftaran untuk event ini tidak tersedia.</p>
    <a href="' . BASE_URL . 'pages/landing.php" class="btn btn-primary mt-3">Kembali</a></div></body></html>';
    exit;
}

// ===========================================
// MENGAMBIL DATA LENGKAP PENGGUNA
// ===========================================
// Data ini digunakan untuk auto-fill form pendaftaran
$user_stmt = $conn->prepare("SELECT id, nama_lengkap, email, no_hp, instansi FROM users WHERE id = ?");
$user_stmt->bind_param('i', $user_id);
$user_stmt->execute();
$currentUser = $user_stmt->get_result()->fetch_assoc();

// ===========================================
// CEK DUPLIKASI PENDAFTARAN
// ===========================================
// Mencegah user mendaftar ke event yang sama lebih dari sekali
$chk = $conn->prepare("SELECT id FROM pendaftaran_kegiatan WHERE kegiatan_id = ? AND user_id = ?");
$chk->bind_param('ii', $id, $user_id);
$chk->execute();
if ($chk->get_result()->num_rows > 0) {
    header("Location: detail.php?id=$id&msg=already_registered");
    exit;
}

$kegiatan_id = $id;

// ===========================================
// PROSES FORM PENDAFTARAN (POST)
// ===========================================
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Mengambil dan membersihkan data form
    $nama = trim($_POST['nama']);
    $nim = trim($_POST['nim']);
    $email = $currentUser['email']; // Selalu gunakan email terdaftar
    $no_telp = trim($_POST['no_telp']) ?: ($currentUser['no_hp'] ?? '');
    $prodi = $_POST['prodi'] ?? '';
    $angkatan = $_POST['angkatan'] ?? '';
    $instansi_combined = "$prodi - $angkatan (NIM: $nim)";

    // Validasi duplikasi sekali lagi (keamanan tambahan)
    $checkStmt = $conn->prepare("SELECT id FROM pendaftaran_kegiatan WHERE kegiatan_id = ? AND user_id = ?");
    $checkStmt->bind_param('ii', $kegiatan_id, $user_id);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) {
        $error = "Anda sudah terdaftar untuk kegiatan ini.";
    } else {
        // Upload Logic (KTM dan bukti pembayaran)
        $uploadDirKTM = __DIR__ . '/../../assets/uploads/ktm/';
        $uploadDirPay = __DIR__ . '/../../assets/uploads/payments/';
        if (!is_dir($uploadDirKTM)) mkdir($uploadDirKTM, 0777, true);
        if (!is_dir($uploadDirPay)) mkdir($uploadDirPay, 0777, true);

        $ktm_path = '';
        $bukti_path = null;
        $uploadOk = true;

        // KTM
        if (!empty($_FILES['kartu_mahasiswa']['name'])) {
            $ext = pathinfo($_FILES['kartu_mahasiswa']['name'], PATHINFO_EXTENSION);
            $fname = 'ktm_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['kartu_mahasiswa']['tmp_name'], $uploadDirKTM . $fname)) {
                $ktm_path = 'assets/uploads/ktm/' . $fname;
            } else {
                $error = "Gagal upload KTM.";
                $uploadOk = false;
            }
        }

        // Bukti Bayar
        if ($uploadOk && $event['harga_tiket'] > 0) {
            if (!empty($_FILES['bukti_pembayaran']['name'])) {
                $ext = pathinfo($_FILES['bukti_pembayaran']['name'], PATHINFO_EXTENSION);
                $fname = 'pay_' . time() . '_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], $uploadDirPay . $fname)) {
                    $bukti_path = 'assets/uploads/payments/' . $fname;
                } else {
                    $error = "Gagal upload Bukti Pembayaran.";
                    $uploadOk = false;
                }
            } else {
                $error = "Bukti pembayaran wajib diupload.";
                $uploadOk = false;
            }
        }

        if ($uploadOk) {
            $status = 'pending';
            $stmt = $conn->prepare("INSERT INTO pendaftaran_kegiatan (kegiatan_id, user_id, nama_lengkap, email, no_telepon, asal_instansi, kartu_mahasiswa_path, status_pembayaran, bukti_bayar_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('iisssssss', $kegiatan_id, $user_id, $nama, $email, $no_telp, $instansi_combined, $ktm_path, $status, $bukti_path);
            
            if ($stmt->execute()) {
                header("Location: detail.php?id=$kegiatan_id&msg=success");
                exit;
            } else {
                $error = "Terjadi kesalahan database: " . $stmt->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar <?= htmlspecialchars($event['nama_kegiatan']) ?> - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    
    <style>
        :root { --bg-light: #fefdfb; --accent-orange: #f97316; --text-dark: #1f2937; }
        body { background-color: var(--bg-light); color: var(--text-dark); }
        
        .form-card {
            background: #ffffff;
            border: 1px solid rgba(249, 115, 22, 0.15);
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }
        
        .form-control, .form-select {
            background: #ffffff;
            border: 1px solid rgba(0,0,0,0.1);
            color: var(--text-dark);
            padding: 0.75rem 1rem;
            border-radius: 10px;
        }
        .form-control:focus, .form-select:focus {
            background: #ffffff;
            border-color: var(--accent-orange);
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.15);
        }
        
        .upload-area {
            border: 2px dashed rgba(249, 115, 22, 0.3);
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #fff9f0;
        }
        .upload-area:hover { border-color: var(--accent-orange); background: #fff5e6; }
    </style>
</head>
<body>

    <!-- Navbar -->
    <?php include '../includes/navbar.php'; ?>

    <main class="py-5" style="margin-top: 70px;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-7">
                    
                    <!-- Header -->
                    <div class="text-center mb-5">
                        <div class="text-start mb-3">
                            <a href="detail.php?id=<?= $event['id'] ?>" class="btn-back">
                                <i class="bi bi-arrow-left"></i>
                                <span>Kembali</span>
                            </a>
                        </div>
                        <span class="badge bg-primary rounded-pill mb-3 px-3 py-2">PENDAFTARAN</span>
                        <h2 class="fw-bold mb-2"><?= htmlspecialchars($event['nama_kegiatan']) ?></h2>
                        <p class="text-secondary">Lengkapi data berikut untuk mendaftar.</p>
                    </div>
                    
                    <?php if ($error): ?>
                    <div class="alert alert-danger border-0 rounded-3 mb-4">
                        <i class="bi bi-exclamation-triangle me-2"></i> <?= $error ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-card p-4 p-md-5">
                        <form method="POST" enctype="multipart/form-data">
                            
                            <!-- Personal Info -->
                            <h6 class="text-primary fw-bold mb-3 pb-2 border-bottom border-secondary border-opacity-25">
                                <i class="bi bi-person me-2"></i> Data Diri
                            </h6>
                            
                            <div class="mb-3">
                                <label class="form-label text-secondary small">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="nama" class="form-control" placeholder="Masukkan nama lengkap" required 
                                    value="<?= htmlspecialchars($_POST['nama'] ?? $currentUser['nama'] ?? '') ?>">
                            </div>
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label text-secondary small">NIM <span class="text-danger">*</span></label>
                                    <input type="text" name="nim" class="form-control" placeholder="Contoh: 123456789" required 
                                        value="<?= htmlspecialchars($_POST['nim'] ?? $currentUser['nim'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-secondary small">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control" placeholder="email@example.com" required 
                                        value="<?= htmlspecialchars($_POST['email'] ?? $currentUser['email'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label text-secondary small">No. Telepon / WhatsApp <span class="text-danger">*</span></label>
                                <input type="tel" name="no_telp" class="form-control" placeholder="08xxxxxxxxxx" required 
                                    value="<?= htmlspecialchars($_POST['no_telp'] ?? '') ?>">
                            </div>
                            
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label text-secondary small">Program Studi</label>
                                    <select name="prodi" class="form-select">
                                        <option value="">-- Pilih Prodi --</option>
                                        <option value="D3 Teknik Komputer">D3 Teknik Komputer</option>
                                        <option value="D3 Manajemen Informatika">D3 Manajemen Informatika</option>
                                        <option value="D4 Teknologi Rekayasa Perangkat Lunak">D4 Teknologi Rekayasa Perangkat Lunak</option>
                                        <option value="D4 Animasi">D4 Animasi</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-secondary small">Angkatan</label>
                                    <select name="angkatan" class="form-select">
                                        <option value="">-- Pilih Angkatan --</option>
                                        <?php for ($y = date('Y'); $y >= 2018; $y--): ?>
                                            <option value="<?= $y ?>"><?= $y ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Documents -->
                            <h6 class="text-primary fw-bold mb-3 pb-2 border-bottom border-secondary border-opacity-25">
                                <i class="bi bi-file-earmark-arrow-up me-2"></i> Dokumen
                            </h6>
                            
                            <div class="mb-4">
                                <label class="form-label text-secondary small">Kartu Tanda Mahasiswa (KTM) <span class="text-danger">*</span></label>
                                <input type="file" name="kartu_mahasiswa" accept="image/*,application/pdf" required class="form-control">
                                <small class="text-secondary">Format: JPG, PNG, PDF. Maks 2MB.</small>
                            </div>
                            
                            <?php if ($event['harga_tiket'] > 0): ?>
                            <!-- Payment -->
                            <h6 class="text-warning fw-bold mb-3 pb-2 border-bottom border-secondary border-opacity-25">
                                <i class="bi bi-credit-card me-2"></i> Pembayaran (Rp <?= number_format($event['harga_tiket'], 0, ',', '.') ?>)
                            </h6>
                            
                            <div class="p-3 rounded-3 mb-3" style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.2);">
                                <?php 
                                $qrisPath = trim($event['qris_path'] ?? '');
                                if (!empty($qrisPath)): 
                                    // Ensure path doesn't start with slash (we'll add it in src)
                                    $qrisPath = ltrim($qrisPath, '/');
                                ?>
                                    <!-- Display QRIS Image -->
                                    <p class="mb-2 small"><strong>Scan QRIS untuk pembayaran:</strong></p>
                                    <div class="text-center">
                                        <img src="<?= BASE_URL ?><?= htmlspecialchars($qrisPath) ?>" 
                                             alt="QRIS Payment" 
                                             class="img-fluid rounded shadow-sm" 
                                             style="max-width: 300px; height: auto;"
                                             onerror="this.parentElement.innerHTML='<p class=\'text-danger small\'>Gambar QRIS tidak ditemukan. Hubungi admin.</p>'">
                                    </div>
                                    <p class="text-center mt-2 mb-0"><small class="text-muted">Screenshot dan bayar sesuai nominal event</small></p>
                                <?php elseif (!empty($event['payment_info'])): ?>
                                    <!-- Display Payment Instructions from Database -->
                                    <p class="mb-1 small"><strong>Transfer ke:</strong></p>
                                    <p class="mb-0 small" style="white-space: pre-line;"><?= htmlspecialchars($event['payment_info']) ?></p>
                                <?php else: ?>
                                    <!-- Fallback message -->
                                    <p class="mb-0 small text-muted"><i>Informasi pembayaran akan segera ditambahkan oleh admin.</i></p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label text-secondary small">Bukti Transfer <span class="text-danger">*</span></label>
                                <input type="file" name="bukti_pembayaran" accept="image/*" required class="form-control">
                            </div>
                            <?php endif; ?>
                            
                            <button type="submit" class="btn btn-primary w-100 py-3 fw-bold">
                                <i class="bi bi-send me-2"></i> Kirim Pendaftaran
                            </button>
                            
                        </form>
                    </div>
                    
                    <p class="text-center text-secondary small mt-4">
                        <i class="bi bi-shield-check me-1"></i> Data Anda aman dan hanya digunakan untuk keperluan event.
                    </p>
                    
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <!-- Footer -->
    <?php include '../../pages/includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
