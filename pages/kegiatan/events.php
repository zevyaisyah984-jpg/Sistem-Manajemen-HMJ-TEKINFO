<?php
require_once __DIR__ . '/../../config/db_config.php';
session_start();
$current_page = basename($_SERVER['PHP_SELF']);

// Fetch all completed events
$events = $conn->query("SELECT * FROM kegiatan WHERE deleted_at IS NULL AND tanggal < CURDATE() ORDER BY tanggal DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kegiatan Selesai - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/animations.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/events-ui.css" rel="stylesheet">
</head>
<body class="events-page">

    <!-- Navbar -->
    <?php include '../includes/navbar.php'; ?>

    <!-- Header -->
    <header class="position-relative pt-5 pb-5" style="background: #FFFFFF; padding-top: 100px !important; overflow: hidden;">
        <!-- Mesh Gradient Background -->
        <div class="position-absolute top-0 start-0 w-100 h-100" style="z-index: 0; pointer-events: none;">
            <div class="position-absolute" style="top: -150px; left: -150px; width: 500px; height: 500px; background: radial-gradient(circle, rgba(255, 183, 3, 0.4) 0%, rgba(255, 183, 3, 0) 70%); filter: blur(60px);"></div>
            <div class="position-absolute" style="bottom: -100px; right: -50px; width: 600px; height: 600px; background: radial-gradient(circle, rgba(251, 133, 0, 0.25) 0%, rgba(251, 133, 0, 0) 70%); filter: blur(80px);"></div>
        </div>

        <div class="container position-relative z-1 text-center py-5">
            <!-- Back Button -->
            <div class="text-start mb-5">
                <a href="../landing.php" class="btn-back-modern shadow-sm" data-aos="fade-right">
                    <i class="bi bi-chevron-left"></i>
                    <span class="d-none d-md-inline ms-1">Kembali</span>
                </a>
            </div>
            
            <h1 class="display-3 fw-bold mb-3 text-gradient-orange tracking-tight" style="font-family: 'Sora', sans-serif;" data-aos="fade-up">Event Selesai</h1>
            <p class="lead mx-auto text-secondary mb-0" style="max-width: 650px; line-height: 1.8; font-weight: 500;" data-aos="fade-up" data-aos-delay="100">
                Jelajahi arsip kegiatan HMJ Tekinfo yang telah terlaksana, dan lihat dokumentasinya.
            </p>
        </div>
    </header>

    <!-- Events List -->
    <section class="py-5">
        <div class="container">
            <div class="row g-4">
                <?php if (count($events) > 0): ?>
                    <?php 
                    $delay = 0;
                    foreach ($events as $event): 
                    ?>
                    <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= $delay ?>">
                        <div class="news-card h-100 border-0 shadow-soft rounded-4 overflow-hidden" 
                             style="transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); border: 1px solid rgba(15, 23, 42, 0.03) !important; background: white;">
                            <!-- Card Image -->
                            <div class="position-relative overflow-hidden" style="border-radius: 16px 16px 0 0;">
                                <?php if (!empty($event['banner_path'])): ?>
                                    <img src="<?= BASE_URL ?><?= htmlspecialchars($event['banner_path']) ?>" class="w-100" 
                                         alt="<?= htmlspecialchars($event['nama_kegiatan']) ?>"
                                         style="height: 200px; object-fit: cover;"
                                         onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'w-100 d-flex align-items-center justify-content-center\' style=\'height: 200px; background: linear-gradient(135deg, #F3F4F6, #E5E7EB);\'><i class=\'bi bi-calendar-check fs-1 text-secondary\'></i></div>';">
                                <?php else: ?>
                                    <div class="w-100 d-flex align-items-center justify-content-center" style="height: 200px; background: linear-gradient(135deg, #F3F4F6, #E5E7EB);">
                                        <i class="bi bi-calendar-check fs-1 text-secondary"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Status Badge -->
                                <span class="badge position-absolute top-0 start-0 m-3 px-3 py-2 rounded-pill shadow-sm" style="background: rgba(255,255,255,0.95); color: #6B7280; font-weight: 600;">
                                    Selesai
                                </span>
                            </div>
                            
                            <!-- Card Body -->
                            <div class="p-4" style="background: white; border: 1px solid rgba(0,0,0,0.03); border-top: none; border-radius: 0 0 16px 16px;">
                                <!-- Meta Info -->
                                <div class="d-flex align-items-center gap-3 mb-2 text-secondary small">
                                    <span><i class="bi bi-calendar3 me-1"></i> <?= date('d M Y', strtotime($event['tanggal'])) ?></span>
                                    <?php if (!empty($event['lokasi'])): ?>
                                    <span><i class="bi bi-geo-alt me-1"></i> <?= htmlspecialchars($event['lokasi']) ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Title -->
                                <h5 class="fw-bold mb-2 text-dark text-truncate" style="color: #1E293B !important;"><?= htmlspecialchars($event['nama_kegiatan']) ?></h5>
                                
                                <!-- Description -->
                                <p class="text-secondary small mb-3 line-clamp-2" style="min-height: 40px; color: #475569 !important;">
                                    <?= htmlspecialchars(substr($event['deskripsi'], 0, 100)) ?>...
                                </p>
                                
                                <!-- Footer -->
                                <div class="mt-auto">
                                    <!-- Action Button -->
                                    <a href="detail.php?id=<?= $event['id'] ?>" class="btn btn-sm w-100 fw-bold shadow-sm hover-lift btn-primary-custom" style="padding: 10px 0; border-radius: 8px;">
                                        <i class="bi bi-eye me-1"></i>Lihat Detail
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php 
                    $delay += 100;
                    endforeach; 
                    ?>
                <?php else: ?>
                    <!-- Empty State -->
                    <div class="col-12" data-aos="zoom-in">
                        <div class="events-empty p-5 text-center bg-white rounded-4 shadow-soft">
                            <div class="events-empty-icon mb-4" style="font-size: 4rem; color: #E5E7EB;">
                                <i class="bi bi-archive"></i>
                            </div>
                            <h4 class="fw-bold mb-2">Belum Ada Kegiatan Selesai</h4>
                            <p class="text-muted">Arsip kegiatan akan muncul di sini setelah event selesai dilaksanakan.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100,
            easing: 'ease-out-cubic'
        });
    </script>
</body>
</html>
