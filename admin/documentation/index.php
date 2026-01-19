<?php
/**
 * ============================================================================
 * ADMIN: DOKUMENTASI EVENT
 * ============================================================================
 * 
 * Halaman untuk mengelola dokumentasi foto kegiatan yang sudah selesai.
 * Hanya event yang sudah lewat tanggalnya yang muncul di sini.
 * 
 * Fitur:
 * - Daftar event yang sudah selesai dengan jumlah foto
 * - Status dokumentasi (Terdokumentasi / Menunggu)
 * - Link ke halaman upload foto per event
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
// MENGAMBIL EVENT YANG SUDAH SELESAI
// ===========================================
// Hanya event dengan tanggal <= hari ini
$query = "
    SELECT k.*, 
    (SELECT COUNT(*) FROM dokumentasi_foto WHERE kegiatan_id = k.id) as photo_count 
    FROM kegiatan k 
    WHERE k.deleted_at IS NULL AND k.tanggal <= CURDATE() 
    ORDER BY k.tanggal DESC
";
$events = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Dokumentasi - Admin HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-0 animate-fade-up">
            <!-- Enhanced Header -->
            <div class="admin-header-mesh mb-5">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="admin-title-sora fw-bold mb-1 text-dark">Dokumentasi Event</h1>
                        <p class="text-secondary mb-0 fw-medium">Kelola galeri dan dokumentasi kegiatan yang telah selesai</p>
                    </div>
                </div>
            </div>

            <div class="px-5">

            <div class="alert alert-info border-0 rounded-4 mb-4">
                <i class="bi bi-info-circle me-2"></i> Hanya event yang sudah selesai (lewat tanggal) yang muncul di sini.
            </div>

            <!-- Search & Filter (Optional Future) -->
            <!-- <div class="mb-4">...</div> -->

            <div class="row g-4">
                <?php if ($events->num_rows > 0): ?>
                    <?php while($row = $events->fetch_assoc()): 
                        $hasDocs = $row['photo_count'] > 0;
                        $statusClass = $hasDocs ? 'border-success' : 'border-secondary';
                        $bgClass = $hasDocs ? 'bg-success' : 'bg-secondary';
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card-modern-table h-100 shadow rounded-4 hover-up animate-scale-in">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <span class="badge <?= $bgClass ?> bg-opacity-10 text-<?= $hasDocs ? 'success' : 'secondary' ?> px-3 py-2 rounded-pill">
                                        <i class="bi <?= $hasDocs ? 'bi-check-circle-fill' : 'bi-hourglass-split' ?> me-2"></i>
                                        <?= $hasDocs ? 'Terdokumentasi' : 'Menunggu Dokumentasi' ?>
                                    </span>
                                    <span class="text-muted small">
                                        <i class="bi bi-calendar me-1"></i> <?= date('d M Y', strtotime($row['tanggal'])) ?>
                                    </span>
                                </div>

                                <h5 class="fw-bold mb-2 text-truncate" title="<?= htmlspecialchars($row['nama_kegiatan']) ?>">
                                    <?= htmlspecialchars($row['nama_kegiatan']) ?>
                                </h5>
                                
                                <p class="text-muted small mb-4 line-clamp-2">
                                    <?= !empty($row['deskripsi']) ? htmlspecialchars(substr($row['deskripsi'], 0, 100)) . '...' : 'Tidak ada deskripsi.' ?>
                                </p>

                                <div class="d-flex align-items-center justify-content-between mt-auto pt-3 border-top">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            <i class="bi bi-images text-primary"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold small"><?= $row['photo_count'] ?></div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Total Foto</div>
                                        </div>
                                    </div>
                                    
                                    <a href="upload.php?id=<?= $row['id'] ?>" class="btn btn-outline-primary rounded-pill btn-sm px-3">
                                        Kelola <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <img src="https://cdn-icons-png.flaticon.com/512/7486/7486777.png" alt="Empty" style="width: 100px; opacity: 0.5;">
                            <h5 class="mt-3 text-muted fw-bold">Belum Ada Event Selesai</h5>
                            <p class="text-secondary small">Dokumentasi hanya tersedia untuk event yang telah melewati tanggal pelaksanaan.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
