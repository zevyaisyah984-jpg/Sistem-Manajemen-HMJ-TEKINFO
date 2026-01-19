<?php
/**
 * ============================================================================
 * ADMIN: SISTEM ABSENSI - DAFTAR SESI
 * ============================================================================
 * 
 * Halaman untuk melihat semua sesi absensi yang pernah dibuat.
 * Menampilkan sesi yang aktif dan riwayat sesi sebelumnya.
 * 
 * Fitur:
 * - Daftar semua sesi absensi dengan status (Active/Closed)
 * - Tombol untuk membuat sesi baru
 * - Tombol untuk memantau absensi (lihat peserta yang sudah absen)
 * - Tombol untuk menutup sesi
 * 
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login dan harus role admin
requireAuth();
requireRole('admin');

// ===========================================
// MENGAMBIL SEMUA SESI ABSENSI
// ===========================================
// Diurutkan: sesi aktif di atas, lalu berdasarkan tanggal terbaru
$sessions = $conn->query("
    SELECT s.*, k.nama_kegiatan, k.tanggal 
    FROM absensi_sesi s 
    JOIN kegiatan k ON s.kegiatan_id = k.id 
    ORDER BY s.is_active DESC, s.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Absensi - Admin HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-0">
            <!-- Enhanced Header -->
            <div class="admin-header-mesh mb-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h1 class="admin-title-sora fw-bold mb-1">Absensi & Kehadiran</h1>
                        <p class="mb-0 text-muted">Pantau kehadiran peserta secara real-time</p>
                    </div>
                    <!-- Hamburger for Mobile -->
                    <div class="d-md-none position-absolute top-0 end-0 m-4">
                        <button class="btn btn-link text-dark p-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
                            <i class="bi bi-list fs-1"></i>
                        </button>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <a href="create_session.php" class="btn btn-primary-hima">
                            <i class="bi bi-qr-code-scan"></i> Buat Sesi Absensi
                        </a>
                    </div>
                </div>
            </div>

            <div class="px-4">
                <!-- Active Sessions First -->
                <h6 class="text-secondary fw-bold text-uppercase small mb-3">Sesi Aktif & Riwayat</h6>
            
            <div class="row g-4">
                <?php if ($sessions->num_rows > 0): ?>
                    <?php while($sesi = $sessions->fetch_assoc()): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card-modern-table shadow transition-all <?= $sesi['is_active'] ? 'border-start border-5 border-success' : 'opacity-75' ?>">
                                <div class="card-body">
                                    <?php if($sesi['is_active']): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success mb-2">Active Live</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary mb-2">Closed</span>
                                    <?php endif; ?>
                                    
                                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($sesi['nama_kegiatan']) ?></h5>
                                    <small class="text-secondary d-block mb-3">
                                        <i class="bi bi-calendar me-1"></i> <?= date('d M Y', strtotime($sesi['tanggal'])) ?>
                                    </small>
                                    
                                    <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded mb-3">
                                        <div class="small">
                                            <div class="text-muted" style="font-size: 0.75rem;">TOKEN AKSES</div>
                                            <div class="fw-mono fw-bold"><?= substr($sesi['token'], 0, 8) ?>...</div>
                                        </div>
                                        <div class="small text-end">
                                            <div class="text-muted" style="font-size: 0.75rem;">RADIUS</div>
                                            <div class="fw-bold"><?= $sesi['radius_meter'] ?>m</div>
                                        </div>
                                    </div>

                                    <div class="d-grid gap-2">
                                        <a href="view_session.php?id=<?= $sesi['id'] ?>" class="btn btn-primary-custom btn-sm rounded-pill hover-lift">
                                            <i class="bi bi-eye me-2"></i>Pantau Absensi
                                        </a>
                                        <?php if($sesi['is_active']): ?>
                                            <a href="close_session.php?id=<?= $sesi['id'] ?>" class="btn btn-outline-danger btn-sm rounded-pill hover-lift" onclick="return confirm('Tutup sesi absensi ini?')">
                                                <i class="bi bi-stop-circle me-2"></i>Tutup Sesi
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 py-5 text-center text-muted">Belum ada sesi absensi yang dibuat.</div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
