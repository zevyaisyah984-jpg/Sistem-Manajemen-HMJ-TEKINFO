<?php
require_once __DIR__ . '/../../config/db_config.php';

$id = $_GET['id'] ?? 0;

// Fetch Event
$stmt = $conn->prepare("SELECT * FROM kegiatan WHERE id = ? AND deleted_at IS NULL");
$stmt->bind_param('i', $id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

if (!$event) die('Event not found');

// Fetch Photos
$photos = $conn->query("SELECT * FROM dokumentasi_foto WHERE kegiatan_id = $id ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dokumentasi: <?= htmlspecialchars($event['nama_kegiatan']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/lightbox2@2.11.4/dist/css/lightbox.min.css" rel="stylesheet" />
</head>
<body style="padding-top: 76px; background: var(--bg-cream);">

    <?php include '../includes/navbar.php'; ?>

    <section class="py-5">
        <div class="container">
            <div class="mb-4">
                <a href="events.php" class="btn-back">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali ke Arsip</span>
                </a>
            </div>

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                <div class="card-body p-4 p-md-5">
                    <span class="badge bg-secondary mb-3 rounded-pill px-3">Completed Event</span>
                    <h1 class="fw-bold mb-2"><?= htmlspecialchars($event['nama_kegiatan']) ?></h1>
                    <p class="text-secondary mb-4"><i class="bi bi-calendar-check me-2"></i><?= date('d M Y', strtotime($event['tanggal'])) ?></p>

                    <div class="p-4 rounded-4 mb-5" style="background: var(--bg-light);">
                        <h5 class="fw-bold mb-3">Ringkasan Kegiatan</h5>
                        <p class="mb-0 text-muted" style="line-height: 1.8;">
                            <?= nl2br(htmlspecialchars($event['deskripsi'])) ?>
                        </p>
                    </div>

                    <h5 class="fw-bold mb-4">Galeri Dokumentasi (<?= $photos->num_rows ?>)</h5>
                    <div class="row g-3">
                        <?php if ($photos->num_rows > 0): ?>
                            <?php while($img = $photos->fetch_assoc()): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="rounded-4 overflow-hidden shadow-sm hover-up position-relative group-hover">
                                    <div class="ratio ratio-4x3">
                                        <a href="<?= BASE_URL ?><?= $img['file_path'] ?>" data-lightbox="event-gallery" data-title="Dokumentasi">
                                            <img src="<?= BASE_URL ?><?= $img['file_path'] ?>" class="w-100 h-100 object-fit-cover" alt="Dokumentasi">
                                        </a>
                                    </div>
                                    <div class="position-absolute bottom-0 end-0 p-2 z-2">
                                        <a href="<?= BASE_URL ?><?= $img['file_path'] ?>" download class="btn btn-light btn-sm rounded-circle shadow-sm opacity-75 hover-opacity-100 text-dark" title="Download Foto" style="width: 35px; height: 35px; display: flex; align-items: center; justify-content: center;">
                                            <i class="bi bi-download"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="col-12 py-5 text-center text-muted">
                                <i class="bi bi-images fs-1 d-block mb-3 opacity-25"></i>
                                Dokumentasi belum diupload oleh panitia.
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mt-5 text-center">
                        <?php if (!empty($event['report_file_path'])): // Updated to correct column ?>
                            <a href="#" class="btn btn-primary rounded-pill px-4">
                                <i class="bi bi-file-earmark-pdf me-2"></i>Download Laporan Kegiatan
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/lightbox2@2.11.4/dist/js/lightbox.min.js"></script>
</body>
</html>
