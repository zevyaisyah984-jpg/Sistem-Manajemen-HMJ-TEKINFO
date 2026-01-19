<?php
/**
 * ============================================================================
 * HALAMAN DETAIL EVENT
 * ============================================================================
 * 
 * Menampilkan informasi lengkap tentang sebuah kegiatan/event.
 * Fitur:
 * - Banner dan deskripsi event
 * - Informasi tanggal, waktu, lokasi, dan biaya
 * - Tombol pendaftaran (jika pendaftaran dibuka)
 * - QR Code absensi (jika sudah terdaftar dan sesi absensi dibuka)
 * - Status pendaftaran pengguna
 * 
 * Parameter URL:
 * - id: ID kegiatan yang ingin dilihat
 * 
 * Digunakan oleh: Semua pengunjung (publik dan logged-in)
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// ===========================================
// MENGAMBIL DATA EVENT DARI DATABASE
// ===========================================
$id = $_GET['id'] ?? 0; // Mengambil ID dari URL, default 0 jika tidak ada

// Mengambil data event yang tidak dihapus (soft delete)
$stmt = $conn->prepare("SELECT * FROM kegiatan WHERE id = ? AND deleted_at IS NULL");
$stmt->bind_param('i', $id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

// Jika event tidak ditemukan, tampilkan pesan error
if (!$event) {
    echo "<div class='alert alert-danger m-5'>Event tidak ditemukan.</div>";
    exit;
}

// ===========================================
// MENGECEK STATUS LOGIN PENGGUNA
// ===========================================
$currentUser = getCurrentUser(); // Data user jika login, null jika tidak
$isLoggedIn = isLoggedIn();      // Boolean: true jika sudah login
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($event['nama_kegiatan']) ?> - HMJ Tekinfo</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>assets/css/custom.css?v=<?= time() ?>" rel="stylesheet">
    
    <style>
        :root {
            --bg-light: #fefdfb;
            --bg-cream: #fff9f0;
            --accent-orange: #f97316;
            --text-dark: #1f2937;
        }
        body { background-color: var(--bg-light); color: var(--text-dark); }
        
        .banner-img { 
            height: 400px; 
            object-fit: cover; 
            border-radius: 16px;
        }
        
        .info-card {
            background: #ffffff;
            border: 1px solid rgba(249, 115, 22, 0.15);
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }
        
        .info-item {
            padding: 16px;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        .info-item:last-child { border-bottom: none; }
        
        .info-icon {
            width: 40px; height: 40px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--accent-orange), #fb923c);
            color: #fff;
            margin-right: 15px;
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <?php include '../includes/navbar.php'; ?>

    <main class="py-5" style="margin-top: 70px;">
        <div class="container">
            
            <!-- Back Button -->
            <div class="mb-4">
                <?php $backUrl = isLoggedIn() ? BASE_URL . 'pages/user/events.php' : BASE_URL . 'pages/landing.php'; ?>
                <a href="<?= $backUrl ?>" class="btn-back">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </a>
            </div>

            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb" style="background: none;">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>pages/landing.php" class="text-decoration-none text-secondary">Beranda</a></li>
                    <li class="breadcrumb-item text-secondary">Event</li>
                    <li class="breadcrumb-item text-light" aria-current="page"><?= htmlspecialchars($event['nama_kegiatan']) ?></li>
                </ol>
            </nav>

            <?php if (isset($_GET['msg']) && $_GET['msg'] == 'success'): ?>
                <div class="alert alert-success d-flex align-items-center mb-4 border-0 rounded-3" role="alert">
                    <i class="bi bi-check-circle-fill fs-4 me-3"></i>
                    <div>
                        <strong class="d-block">Pendaftaran Berhasil!</strong>
                        <span class="small">Data Anda telah kami terima. Silakan cek email secara berkala.</span>
                    </div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="row g-5">
                <!-- Main Content -->
                <div class="col-lg-8">
                    <!-- Banner -->
                    <div class="mb-4 position-relative">
                        <?php if (!empty($event['banner_path'])): ?>
                            <img src="<?= BASE_URL ?><?= $event['banner_path'] ?>" class="w-100 banner-img" alt="<?= htmlspecialchars($event['nama_kegiatan']) ?>">
                        <?php else: ?>
                            <div class="banner-img d-flex align-items-center justify-content-center text-center" style="background: rgba(255,255,255,0.05);">
                                <i class="bi bi-calendar-event text-secondary opacity-25" style="font-size: 5rem;"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <span class="badge bg-primary rounded-pill mb-3 px-3 py-2">EVENT DETAIL</span>
                    
                    <h1 class="display-5 fw-bold mb-4"><?= htmlspecialchars($event['nama_kegiatan']) ?></h1>
                    
                    <div class="prose text-secondary fs-5 lh-lg mb-5">
                        <?= $event['deskripsi'] ?? '' ?>
                    </div>
                    
                    <hr class="my-5 border-secondary opacity-25">
                    
                    <h5 class="fw-bold mb-3">Syarat & Ketentuan</h5>
                    <ul class="list-unstyled text-secondary">
                        <li class="mb-2 d-flex"><i class="bi bi-check-circle me-3 text-success"></i> Peserta wajib mengikuti seluruh rangkaian acara</li>

                        <li class="mb-2 d-flex"><i class="bi bi-check-circle me-3 text-success"></i> Datang tepat waktu 15 menit sebelum acara dimulai</li>
                    </ul>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <div class="info-card sticky-top" style="top: 100px;">
                        <div class="p-4 border-bottom border-secondary border-opacity-25">
                            <h5 class="fw-bold mb-0">Informasi Kegiatan</h5>
                        </div>
                        
                        <div class="info-item d-flex align-items-center">
                            <div class="info-icon"><i class="bi bi-calendar-check"></i></div>
                            <div>
                                <small class="text-secondary d-block" style="font-size: 0.7rem;">TANGGAL & WAKTU</small>
                                <span class="fw-semibold"><?= date('d F Y', strtotime($event['tanggal'])) ?></span>
                                <span class="text-secondary small d-block"><?= $event['waktu'] ? date('H:i', strtotime($event['waktu'])) : '--:--' ?> WIB</span>
                            </div>
                        </div>
                        
                        <div class="info-item d-flex align-items-center">
                            <div class="info-icon"><i class="bi bi-geo-alt"></i></div>
                            <div>
                                <small class="text-secondary d-block" style="font-size: 0.7rem;">LOKASI</small>
                                <span class="fw-semibold"><?= htmlspecialchars($event['lokasi'] ?? 'Akan diinfokan') ?></span>
                            </div>
                        </div>
                        
                        <div class="info-item d-flex align-items-center">
                            <div class="info-icon"><i class="bi bi-ticket-perforated"></i></div>
                            <div>
                                <small class="text-secondary d-block" style="font-size: 0.7rem;">BIAYA</small>
                                <?php if ($event['harga_tiket'] == 0): ?>
                                    <span class="badge bg-success">GRATIS</span>
                                <?php else: ?>
                                    <span class="fw-bold text-primary fs-5">Rp <?= number_format($event['harga_tiket'], 0, ',', '.') ?></span>
                                    
                                    <?php if (!empty($event['payment_info']) || !empty($event['qris_path'])): ?>
                                        <hr class="my-3 border-secondary opacity-25">
                                        
                                        <?php if (!empty($event['payment_info'])): ?>
                                            <div class="mb-3">
                                                <small class="text-secondary d-block" style="font-size: 0.7rem;">TRANSFER BANK</small>
                                                <p class="mb-0 fw-medium text-dark small"><?= nl2br(htmlspecialchars($event['payment_info'] ?? '')) ?></p>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (!empty($event['qris_path'])): ?>
                                            <div>
                                                <small class="text-secondary d-block mb-2" style="font-size: 0.7rem;">QRIS PAYMENT</small>
                                                <img src="<?= BASE_URL ?><?= $event['qris_path'] ?>" alt="QRIS" class="img-fluid rounded border p-1 bg-white" style="max-width: 150px;">
                                                <a href="<?= BASE_URL ?><?= $event['qris_path'] ?>" download class="d-block small text-primary mt-1 text-decoration-none"><i class="bi bi-download me-1"></i>Unduh QRIS</a>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="p-4">
                            <?php 
                            $isReg = false;
                            $status = '';
                            if ($currentUser) {
                                $checkReg = $conn->prepare("SELECT status FROM pendaftaran_kegiatan WHERE (user_id = ? OR email = ?) AND kegiatan_id = ?");
                                $checkReg->bind_param('isi', $currentUser['id'], $currentUser['email'], $event['id']);
                                $checkReg->execute();
                                $res = $checkReg->get_result()->fetch_assoc();
                                if ($res) { $isReg = true; $status = $res['status']; }
                            }
                            ?>
                            
                            <?php if ($isReg): ?>
                                <?php if ($status == 'confirmed'): ?>
                                    <div class="bg-success bg-opacity-10 p-4 rounded-3 text-center mb-3">
                                        <i class="bi bi-check-circle-fill text-success fs-1 mb-2 d-block"></i>
                                        <h6 class="fw-bold text-success">Kamu Telah Terdaftar!</h6>
                                        <p class="small text-secondary mb-0">Tunjukkan QR Code saat hadir.</p>
                                    </div>
                                    
                                    <?php
                                    $checkSes = $conn->query("SELECT token FROM absensi_sesi WHERE kegiatan_id = {$event['id']} AND (closed_at IS NULL OR closed_at > NOW()) ORDER BY created_at DESC LIMIT 1")->fetch_assoc();
                                    ?>
                                    
                                    <?php if ($checkSes): ?>
                                        <div class="text-center mt-3">
                                            <p class="small fw-bold text-secondary mb-2">SCAN QR UNTUK ABSENSI</p>
                                            <div id="qrcode" class="d-inline-block p-2 bg-white rounded"></div>
                                            <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
                                            <script>
                                                new QRCode(document.getElementById("qrcode"), {
                                                    text: "<?= (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . BASE_URL . 'pages/absen/index.php?token=' . $checkSes['token'] ?>",
                                                    width: 120, height: 120
                                                });
                                            </script>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center text-secondary small p-3" style="background: rgba(255,255,255,0.05); border-radius: 10px;">
                                            <i class="bi bi-clock me-1"></i> Absensi belum dibuka
                                        </div>
                                    <?php endif; ?>
                                    
                                <?php elseif ($status == 'rejected'): ?>
                                    <div class="alert alert-danger border-0 text-center">
                                        <i class="bi bi-x-circle fs-3 mb-2 d-block"></i>
                                        <strong>Pendaftaran Ditolak</strong>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center p-4" style="background: rgba(245, 158, 11, 0.1); border-radius: 12px;">
                                        <i class="bi bi-hourglass-split text-warning fs-1 mb-3 d-block"></i>
                                        <h6 class="fw-bold text-warning">Menunggu Verifikasi</h6>
                                        <p class="small text-secondary mb-0">Mohon menunggu 1x24 jam.</p>
                                    </div>
                                <?php endif; ?>
                                
                            <?php elseif ($event['is_finished'] == 1 || strtotime($event['tanggal']) < strtotime(date('Y-m-d'))): ?>
                                <div class="bg-secondary bg-opacity-10 p-4 rounded-3 text-center mb-3">
                                    <i class="bi bi-flag-fill text-secondary fs-1 mb-2 d-block"></i>
                                    <h6 class="fw-bold text-secondary">Event Telah Selesai</h6>
                                    <p class="small text-secondary mb-3">Terima kasih atas partisipasinya.</p>
                                    <a href="documentation.php?id=<?= $event['id'] ?>" class="btn btn-outline-secondary rounded-pill w-100">
                                        <i class="bi bi-images me-2"></i>Lihat Dokumentasi
                                    </a>
                                </div>

                            <?php elseif ($event['status_pendaftaran'] == 'buka'): ?>
                                <?php if (!$isLoggedIn): ?>
                                    <!-- User not logged in - prompt to login first -->
                                    <div class="text-center p-3 mb-3" style="background: rgba(249, 115, 22, 0.1); border-radius: 12px;">
                                        <i class="bi bi-person-lock text-warning fs-3 mb-2 d-block"></i>
                                        <p class="small text-secondary mb-0">Login untuk mendaftar event ini</p>
                                    </div>
                                    <a href="<?= BASE_URL ?>auth/login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>" class="btn btn-primary w-100 py-3 fw-bold">
                                        <i class="bi bi-box-arrow-in-right me-2"></i>Login untuk Daftar
                                    </a>
                                    <div class="text-center mt-2">
                                        <small class="text-secondary">Belum punya akun? 
                                            <a href="<?= BASE_URL ?>auth/register.php" class="text-primary text-decoration-none fw-semibold">Daftar</a>
                                        </small>
                                    </div>
                                <?php else: ?>
                                    <a href="register.php?id=<?= $event['id'] ?>" class="btn btn-primary w-100 py-3 fw-bold">
                                        Daftar Sekarang
                                    </a>
                                    <div class="text-center mt-2">
                                        <small class="text-secondary"><i class="bi bi-people me-1"></i> Kuota terbatas!</small>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <button disabled class="btn btn-secondary w-100 py-3 fw-bold">
                                    <i class="bi bi-lock-fill me-2"></i> Pendaftaran Ditutup
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="mt-4 text-center">
                        <p class="text-secondary small">Butuh bantuan? <a href="#" class="text-primary fw-bold">Hubungi Panitia</a></p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <!-- Footer -->
    <?php include '../../pages/includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

