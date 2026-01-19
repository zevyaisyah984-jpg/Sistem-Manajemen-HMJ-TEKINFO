<?php
require_once __DIR__ . '/../../config/db_config.php';
session_start();
$current_page = basename($_SERVER['PHP_SELF']);

// Fetch Upcoming Events (synced with admin - excludes deleted events)
$sql = "SELECT k.*, 
       (SELECT COUNT(*) FROM pendaftaran_kegiatan WHERE kegiatan_id = k.id AND status != 'rejected') as peserta_count
       FROM kegiatan k 
       WHERE k.tanggal >= CURDATE() 
       AND k.deleted_at IS NULL
       ORDER BY k.tanggal ASC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Mendatang - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css?v=<?= time() ?>" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/animations.css?v=<?= time() ?>" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/events-ui.css?v=<?= time() ?>" rel="stylesheet">
</head>
<body class="events-page">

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
                <a href="<?= isset($_SESSION['user_id']) ? '../user/dashboard.php' : '../landing.php' ?>" class="btn-back-modern shadow-sm" data-aos="fade-right">
                    <i class="bi bi-chevron-left"></i>
                    <span class="d-none d-md-inline ms-1">Kembali</span>
                </a>
            </div>
            
            <h1 class="display-3 fw-bold mb-3 text-gradient-orange tracking-tight" style="font-family: 'Sora', sans-serif;" data-aos="fade-up">Event Mendatang</h1>
            <p class="lead mx-auto text-secondary mb-0" style="max-width: 650px; line-height: 1.8; font-weight: 500;" data-aos="fade-up" data-aos-delay="100">
                Daftarkan dirimu sekarang dan jangan lewatkan kesempatan untuk berkembang bersama kami.
            </p>
        </div>
    </header>

    <!-- Upcoming Events Grid -->
    <section class="py-5">
        <div class="container">
            <div class="row g-4">
                
                <?php if ($result->num_rows > 0): ?>
                    <?php 
                    $delay = 0;
                    while($row = $result->fetch_assoc()): 
                        $delay += 100;                        $tanggal = new DateTime($row['tanggal']);
                        $today = new DateTime();
                        $diff = $today->diff($tanggal);
                        $daysLeft = $diff->days;
                        $isToday = $diff->d == 0 && $diff->m == 0 && $diff->y == 0;
                        
                        $quota_text = $row['max_peserta'] ? $row['peserta_count'] . "/" . $row['max_peserta'] : "Tidak Terbatas";
                        $is_full = $row['max_peserta'] && $row['peserta_count'] >= $row['max_peserta'];
                        $is_open = $row['status_pendaftaran'] == 'buka' && !$is_full;
                    ?>
                    <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= $delay ?>">
                        <div class="news-card h-100 border-0 shadow-soft rounded-4 overflow-hidden" 
                             style="transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); border: 1px solid rgba(15, 23, 42, 0.03) !important; background: white;">
                            <!-- Card Image -->
                            <div class="position-relative overflow-hidden" style="border-radius: 16px 16px 0 0;">
                                <?php if (!empty($row['banner_path'])): ?>
                                    <img src="<?= BASE_URL ?><?= htmlspecialchars($row['banner_path']) ?>" class="w-100" alt="<?= htmlspecialchars($row['nama_kegiatan']) ?>" style="height: 200px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="w-100 d-flex align-items-center justify-content-center" style="height: 200px; background: linear-gradient(135deg, #FFF3E0, #FFE0B2);">
                                        <i class="bi bi-calendar-event fs-1" style="color: #F97316;"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Status Badge -->
                                <?php if ($is_open): ?>
                                    <span class="badge position-absolute top-0 start-0 m-3 px-3 py-2 rounded-pill shadow-sm" style="background: rgba(255,255,255,0.95); color: #10B981; font-weight: 600;">
                                        Pendaftaran Dibuka
                                    </span>
                                <?php elseif ($is_full): ?>
                                    <span class="badge position-absolute top-0 start-0 m-3 px-3 py-2 rounded-pill shadow-sm" style="background: rgba(255,255,255,0.95); color: #EF4444; font-weight: 600;">
                                        Kuota Penuh
                                    </span>
                                <?php else: ?>
                                    <span class="badge position-absolute top-0 start-0 m-3 px-3 py-2 rounded-pill shadow-sm" style="background: rgba(255,255,255,0.95); color: #6B7280; font-weight: 600;">
                                        Ditutup
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Card Body -->
                            <div class="p-4" style="background: white; border: 1px solid rgba(0,0,0,0.03); border-top: none; border-radius: 0 0 16px 16px;">
                                <!-- Meta Info -->
                                <div class="d-flex align-items-center gap-3 mb-2 text-secondary small">
                                    <span><i class="bi bi-calendar3 me-1"></i> <?= date('d M Y', strtotime($row['tanggal'])) ?></span>
                                    <span><i class="bi bi-geo-alt me-1"></i> <?= htmlspecialchars($row['lokasi'] ?? 'Online') ?></span>
                                </div>
                                
                                <!-- Title -->
                                <h5 class="fw-bold mb-2 text-dark text-truncate" style="color: #1E293B !important;"><?= htmlspecialchars($row['nama_kegiatan']) ?></h5>
                                
                                <!-- Description -->
                                <p class="text-secondary small mb-3 line-clamp-2" style="min-height: 44px; color: #475569 !important; line-height: 1.6;">
                                    <?= htmlspecialchars(mb_strimwidth(strip_tags($row['deskripsi']), 0, 110, "...")) ?>
                                </p>
                                
                                <!-- Footer info -->
                                <div class="d-flex justify-content-between align-items-center mb-3 small">
                                    <span class="<?= $isToday ? 'text-danger fw-bold' : 'text-primary fw-medium' ?>">
                                        <i class="bi bi-clock me-1"></i><?= $isToday ? 'Hari Ini!' : 'Sisa ' . $daysLeft . ' Hari' ?>
                                    </span>

                                </div>

                                <!-- Action Button -->
                                <?php if ($is_open): ?>
                                    <a href="register.php?id=<?= $row['id'] ?>" class="btn btn-sm w-100 fw-bold shadow-sm d-flex align-items-center justify-content-center hover-lift" style="background: linear-gradient(135deg, #F97316, #EA580C); color: white; border: none; padding: 12px 0; border-radius: 10px; transition: all 0.3s;">
                                        Daftar Sekarang <i class="bi bi-arrow-right ms-2 transition-transform"></i>
                                    </a>
                                    <style> .btn:hover .bi-arrow-right { transform: translateX(4px); } </style>
                                <?php else: ?>
                                    <button class="btn btn-sm w-100 fw-bold" disabled style="background: #F3F4F6; color: #9CA3AF; border: none; padding: 10px 0; border-radius: 8px;">
                                        Pendaftaran Ditutup
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>

                <?php else: ?>
                    <!-- Empty State -->
                    <div class="col-12" data-aos="zoom-in">
                        <div class="events-empty p-5 text-center bg-white rounded-4 shadow-soft">
                            <div class="events-empty-icon mb-4" style="font-size: 4rem; color: #E5E7EB;">
                                <i class="bi bi-calendar-x"></i>
                            </div>
                            <h4 class="fw-bold mb-2">Belum Ada Event Mendatang</h4>
                            <p class="text-muted">Pantau terus halaman ini untuk update kegiatan terbaru dari HMJ Tekinfo.</p>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </section>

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
