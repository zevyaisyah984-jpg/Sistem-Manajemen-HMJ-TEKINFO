<?php
/**
 * ============================================================================
 * ADMIN: DATA PESERTA - DAFTAR EVENT
 * ============================================================================
 * 
 * Halaman untuk melihat semua event beserta statistik pendaftaran.
 * Menampilkan kartu-kartu event dengan jumlah pendaftar per status.
 * 
 * Fitur:
 * - Menampilkan semua event dengan statistik pendaftar
 * - Total pendaftar, diterima, menunggu, ditolak
 * - Link ke halaman detail peserta per event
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
// MENGAMBIL STATISTIK PENDAFTAR PER EVENT
// ===========================================
// Status pendaftaran: 'pending', 'confirmed', 'rejected'
$query = "
    SELECT 
        k.id, k.nama_kegiatan, k.tanggal, k.banner_path,
        COUNT(p.id) as total_pendaftar,
        SUM(CASE WHEN p.status = 'confirmed' THEN 1 ELSE 0 END) as total_diterima,
        SUM(CASE WHEN p.status = 'pending' THEN 1 ELSE 0 END) as total_menunggu,
        SUM(CASE WHEN p.status = 'rejected' THEN 1 ELSE 0 END) as total_ditolak
    FROM kegiatan k
    LEFT JOIN pendaftaran_kegiatan p ON k.id = p.kegiatan_id
    WHERE k.deleted_at IS NULL
    GROUP BY k.id
    ORDER BY k.tanggal DESC
";
$events = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Peserta - Admin HMJ Tekinfo</title>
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
                        <h1 class="admin-title-sora fw-bold mb-1">Data Peserta</h1>
                        <p class="mb-0 text-muted">Kelola data pendaftar dan peserta event</p>
                    </div>
                    <div>
                        <a href="semua.php" class="btn btn-primary-custom hover-lift d-flex align-items-center gap-2">
                            <i class="bi bi-people-fill"></i>
                            <span>Lihat Semua Pendaftar</span>
                        </a>
                    </div>
                    <!-- Hamburger for Mobile -->
                    <div class="d-md-none position-absolute top-0 end-0 m-4">
                        <button class="btn btn-link text-dark p-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
                            <i class="bi bi-list fs-1"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="px-4">
                <div class="row g-4">
                <?php if ($events->num_rows > 0): ?>
                    <?php while($event = $events->fetch_assoc()): ?>
                    <div class="col-xl-4 col-md-6">
                        <div class="card-modern-table shadow transition-all">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5 class="fw-bold mb-0 text-truncate" title="<?= htmlspecialchars($event['nama_kegiatan']) ?>">
                                        <?= htmlspecialchars($event['nama_kegiatan']) ?>
                                    </h5>
                                    <?php if(strtotime($event['tanggal']) < time()): ?>
                                        <span class="badge bg-secondary rounded-pill">Selesai</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary rounded-pill">Akan Datang</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-muted small mb-4">
                                    <i class="bi bi-calendar-event me-2"></i> <?= date('d M Y', strtotime($event['tanggal'])) ?>
                                </p>

                                <!-- Stats -->
                                <div class="d-flex justify-content-between text-center mb-4 p-3 bg-light rounded-4">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0 fw-extrabold text-primary"><?= $event['total_pendaftar'] ?></h6>
                                        <small class="text-muted" style="font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.5px;">Total</small>
                                    </div>
                                    <div class="border-end opacity-10"></div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0 fw-extrabold text-success"><?= $event['total_diterima'] ?></h6>
                                        <small class="text-muted" style="font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.5px;">Diterima</small>
                                    </div>
                                    <div class="border-end opacity-10"></div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0 fw-extrabold text-warning"><?= $event['total_menunggu'] ?></h6>
                                        <small class="text-muted" style="font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.5px;">Menunggu</small>
                                    </div>
                                    <div class="border-end opacity-10"></div>
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0 fw-extrabold text-danger"><?= $event['total_ditolak'] ?></h6>
                                        <small class="text-muted" style="font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.5px;">Ditolak</small>
                                    </div>
                                </div>

                                <div class="d-grid">
                                    <a href="detail.php?event_id=<?= $event['id'] ?>" class="btn btn-outline-dark rounded-pill fw-bold">
                                        Kelola Peserta <i class="bi bi-arrow-right ms-2"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 py-5 text-center text-muted">Belum ada event yang dibuat.</div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
