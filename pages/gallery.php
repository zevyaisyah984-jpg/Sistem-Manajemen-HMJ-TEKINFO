<?php
/**
 * ============================================================================
 * HALAMAN GALERI KEGIATAN
 * ============================================================================
 * 
 * Menampilkan dokumentasi foto dari berbagai kegiatan HMJ Tekinfo.
 * Foto dikelompokkan berdasarkan event dan dapat dilihat dalam lightbox.
 * 
 * Fitur:
 * - Menampilkan foto dari tabel dokumentasi_foto
 * - Pengelompokan foto berdasarkan event
 * - Lightbox untuk melihat foto lebih besar
 * - Statistik total foto dan jumlah kegiatan
 * 
 * Parameter URL (opsional):
 * - event_id: Filter foto berdasarkan ID event tertentu
 * 
 * Digunakan oleh: Pengunjung publik
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../config/db_config.php';
require_once __DIR__ . '/../config/auth.php';

// Memulai session jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Untuk keperluan penanda halaman aktif di navbar
$current_page = basename($_SERVER['PHP_SELF']);

// ===========================================
// MENGAMBIL FOTO DOKUMENTASI
// ===========================================
// Fetch documentation photos grouped by event
// Fetch documentation photos grouped by event
$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : null;

$sql = "SELECT df.*, k.nama_kegiatan, k.tanggal 
        FROM dokumentasi_foto df 
        JOIN kegiatan k ON df.kegiatan_id = k.id 
        WHERE k.deleted_at IS NULL";

if ($event_id) {
    $sql .= " AND k.id = $event_id";
}

$sql .= " ORDER BY df.created_at DESC";
$result = $conn->query($sql);

// Group photos by event
$gallery_by_event = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $event_name = $row['nama_kegiatan'];
        if (!isset($gallery_by_event[$event_name])) {
            $gallery_by_event[$event_name] = [
                'tanggal' => $row['tanggal'],
                'photos' => []
            ];
        }
        $gallery_by_event[$event_name]['photos'][] = $row;
    }
}
$total_photos = array_sum(array_map(function($e) { return count($e['photos']); }, $gallery_by_event));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galeri Kegiatan - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/animations.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css">
    
    <style>
        /* ===== GALLERY PAGE STYLES ===== */
        .gallery-page {
            background: linear-gradient(180deg, #FFFFFF 0%, #FEFDFB 100%);
            min-height: 100vh;
        }
        
        /* Header Section */
        .gallery-header {
            padding: 100px 0 50px;
            background: #FFFFFF;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            text-align: center;
        }
        
        .gallery-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #1F2937;
            margin-bottom: 12px;
            letter-spacing: -0.5px;
        }
        
        .gallery-header p {
            color: #6B7280;
            font-size: 1.1rem;
            max-width: 500px;
            margin: 0 auto 24px;
        }
        
        /* Stats Pills */
        .gallery-stats {
            display: flex;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        
        .stat-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: #FFF7ED;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: 500;
            color: #EA580C;
        }
        
        .stat-pill i {
            font-size: 1rem;
        }
        
        .stat-pill i {
            font-size: 1rem;
        }
        
        /* Event Section */
        .event-gallery-section {
            margin-bottom: 48px;
        }
        
        .event-gallery-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #FFF7ED;
        }
        
        .event-gallery-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .event-gallery-title h3 {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1F2937;
            margin: 0;
        }
        
        .event-gallery-title .badge {
            background: linear-gradient(135deg, #F97316 0%, #FB923C 100%);
            color: white;
            font-size: 0.75rem;
            padding: 4px 10px;
            border-radius: 12px;
            font-weight: 600;
        }
        
        .event-date {
            font-size: 0.875rem;
            color: #6B7280;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .event-date i {
            color: #F97316;
        }
        
        /* Gallery Grid */
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 16px;
        }
        
        /* Gallery Item */
        .gallery-item {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            background: #F3F4F6;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: all 300ms cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        
        .gallery-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(249, 115, 22, 0.15);
        }
        
        .gallery-item .ratio {
            background: linear-gradient(135deg, #FFF7ED 0%, #FFEDD5 100%);
        }
        
        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 400ms ease;
        }
        
        .gallery-item:hover img {
            transform: scale(1.08);
        }
        
        /* Overlay on hover */
        .gallery-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.6) 0%, transparent 50%);
            opacity: 0;
            transition: opacity 300ms ease;
            display: flex;
            align-items: flex-end;
            padding: 16px;
        }
        
        .gallery-item:hover .gallery-overlay {
            opacity: 1;
        }
        
        .gallery-actions {
            display: flex;
            gap: 8px;
            width: 100%;
            justify-content: flex-end;
        }
        
        .gallery-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.95);
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #374151;
            font-size: 0.9rem;
            transition: all 200ms ease;
            text-decoration: none;
        }
        
        .gallery-btn:hover {
            background: #F97316;
            color: white;
            transform: scale(1.1);
        }
        
        /* Empty State */
        .gallery-empty {
            text-align: center;
            padding: 80px 20px;
        }
        
        .gallery-empty-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #FFF7ED 0%, #FFEDD5 100%);
            border-radius: 50%;
        }
        
        .gallery-empty-icon i {
            font-size: 3rem;
            color: #FDBA74;
        }
        
        .gallery-empty h4 {
            font-weight: 700;
            color: #1F2937;
            margin-bottom: 12px;
            font-size: 1.5rem;
        }
        
        .gallery-empty p {
            color: #6B7280;
            max-width: 400px;
            margin: 0 auto 24px;
            line-height: 1.7;
        }
        
        .gallery-empty .btn-explore {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: linear-gradient(135deg, #F97316 0%, #FB923C 100%);
            color: white;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: all 300ms ease;
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.25);
        }
        
        .gallery-empty .btn-explore:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(249, 115, 22, 0.35);
            color: white;
        }
        
        /* Animation classes (legacy support, AOS preferred) */
        .anim-fade-up {
            opacity: 0;
            transform: translateY(20px);
            transition: all 500ms cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        
        .anim-fade-up.visible {
            opacity: 1;
            transform: translateY(0);
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .gallery-header {
                padding: 90px 0 40px;
            }
            
            .gallery-header h1 {
                font-size: 1.75rem;
            }
            
            .gallery-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            
            .event-gallery-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            
            .gallery-item {
                border-radius: 12px;
            }
        }
        
        @media (max-width: 576px) {
            .gallery-stats {
                gap: 10px;
            }
            
            .stat-pill {
                padding: 8px 14px;
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body class="gallery-page">

    <?php include 'includes/navbar.php'; ?>

    <!-- Header Section -->
    <header class="position-relative pt-5 pb-5" style="background: #FFFFFF; padding-top: 100px !important; overflow: hidden;">
        <!-- Mesh Gradient Background -->
        <div class="position-absolute top-0 start-0 w-100 h-100" style="z-index: 0; pointer-events: none;">
            <div class="position-absolute" style="top: -150px; left: -150px; width: 500px; height: 500px; background: radial-gradient(circle, rgba(255, 183, 3, 0.4) 0%, rgba(255, 183, 3, 0) 70%); filter: blur(60px);"></div>
            <div class="position-absolute" style="bottom: -100px; right: -50px; width: 600px; height: 600px; background: radial-gradient(circle, rgba(251, 133, 0, 0.25) 0%, rgba(251, 133, 0, 0) 70%); filter: blur(80px);"></div>
        </div>

        <div class="container position-relative z-1 text-center py-5">
            <!-- Back Button -->
            <div class="text-start mb-5">
                <a href="landing.php" class="btn-back-modern shadow-sm" data-aos="fade-right">
                    <i class="bi bi-chevron-left"></i>
                    <span class="d-none d-md-inline ms-1">Kembali</span>
                </a>
            </div>
            
            <h1 class="display-3 fw-bold mb-3 text-gradient-orange tracking-tight" style="font-family: 'Sora', sans-serif;" data-aos="fade-up">Galeri Kegiatan</h1>
            <p class="lead mx-auto text-secondary mb-4" style="max-width: 650px; line-height: 1.8; font-weight: 500;" data-aos="fade-up" data-aos-delay="100">
                Kumpulan momen berharga dari berbagai kegiatan HMJ Tekinfo yang telah terlaksana.
            </p>
            
            <?php if (!empty($gallery_by_event)): ?>
            <div class="gallery-stats d-flex justify-content-center gap-3 anim-fade-up" data-aos="zoom-in" data-aos-delay="200">
                <span class="stat-pill px-4 py-2 rounded-pill bg-orange-soft" style="font-weight: 600;">
                    <i class="bi bi-images me-2"></i>
                    <?= $total_photos ?> Foto
                </span>
                <span class="stat-pill px-4 py-2 rounded-pill bg-orange-soft" style="font-weight: 600;">
                    <i class="bi bi-calendar-event me-2"></i>
                    <?= count($gallery_by_event) ?> Kegiatan
                </span>
            </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- Gallery Content -->
    <section class="py-5">
        <div class="container">
            
            <?php if (!empty($gallery_by_event)): ?>
                <?php 
                $section_delay = 0;
                foreach ($gallery_by_event as $event_name => $event_data): 
                ?>
                <div class="event-gallery-section" data-aos="fade-up" data-aos-delay="<?= $section_delay ?>">
                    <!-- Event Header -->
                    <div class="event-gallery-header">
                        <div class="event-gallery-title">
                            <h3><?= htmlspecialchars($event_name) ?></h3>
                            <span class="badge"><?= count($event_data['photos']) ?> Foto</span>
                        </div>
                        <span class="event-date">
                            <i class="bi bi-calendar3"></i>
                            <?= date('d M Y', strtotime($event_data['tanggal'])) ?>
                        </span>
                    </div>
                    
                    <!-- Photos Grid -->
                    <div class="gallery-grid">
                        <?php foreach ($event_data['photos'] as $photo): ?>
                        <div class="gallery-item">
                            <a href="<?= BASE_URL ?><?= $photo['file_path'] ?>" data-lightbox="gallery-<?= md5($event_name) ?>" data-title="<?= htmlspecialchars($event_name) ?>">
                                <div class="ratio ratio-1x1">
                                    <img src="<?= BASE_URL ?><?= $photo['file_path'] ?>" alt="<?= htmlspecialchars($event_name) ?>" loading="lazy">
                                </div>
                            </a>
                            <div class="gallery-overlay">
                                <div class="gallery-actions">
                                    <a href="<?= BASE_URL ?><?= $photo['file_path'] ?>" class="gallery-btn" data-lightbox="gallery-<?= md5($event_name) ?>" title="Lihat">
                                        <i class="bi bi-arrows-fullscreen"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?><?= $photo['file_path'] ?>" download class="gallery-btn" title="Unduh">
                                        <i class="bi bi-download"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                
            <?php else: ?>
                <!-- Empty State -->
                <div class="gallery-empty py-5 text-center" data-aos="zoom-in">
                    <div class="gallery-empty-icon mb-4" style="font-size: 4rem; color: #E5E7EB;">
                        <i class="bi bi-images"></i>
                    </div>
                    <h4 class="fw-bold mb-2">Belum Ada Dokumentasi</h4>
                    <p class="text-muted">Galeri foto kegiatan HMJ Tekinfo akan segera tersedia.</p>
                    <a href="kegiatan/upcoming.php" class="btn-explore mt-3">
                        <i class="bi bi-calendar-event me-2"></i>
                        Lihat Event Mendatang
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
    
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
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/js/lightbox.min.js"></script>
    <script>
        lightbox.option({
            'resizeDuration': 200,
            'wrapAround': true,
            'albumLabel': "Foto %1 dari %2"
        });
    </script>
</body>
</html>
