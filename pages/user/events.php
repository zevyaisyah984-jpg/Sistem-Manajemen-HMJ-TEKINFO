<?php
/**
 * ============================================================================
 * USER: DAFTAR KEGIATAN
 * ============================================================================
 * 
 * Halaman untuk melihat daftar kegiatan yang akan datang.
 * User dapat mendaftar ke kegiatan dari halaman ini.
 * 
 * Fitur:
 * - Daftar kegiatan mendatang dengan banner
 * - Status registrasi user per kegiatan
 * - Tombol daftar/sudah terdaftar
 * 
 * AKSES: Wajib login
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login
requireAuth();

$user_id = $_SESSION['user_id'];
$nama_user = $_SESSION['nama_lengkap'];
$nickname = explode(' ', trim($nama_user))[0];

// ===========================================
// MENGAMBIL DAFTAR KEGIATAN MENDATANG
// ===========================================
$sql = "SELECT k.*, 
       (SELECT COUNT(*) FROM pendaftaran_kegiatan WHERE kegiatan_id = k.id AND user_id = ?) as is_registered
       FROM kegiatan k 
       WHERE k.deleted_at IS NULL 
       AND k.tanggal >= CURDATE() 
       ORDER BY k.tanggal ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$events = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Kegiatan - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css?v=<?= time() ?>" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Outfit:wght@500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #F8FAFC; }
        h1, h2, h3, h4, h5 { font-family: 'Outfit', sans-serif; }
        
        /* Page Header with Orange Accent */
        .page-header {
            position: relative;
            padding-left: 1rem;
        }
        .page-header::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 4px;
            background: linear-gradient(180deg, #F97316 0%, #EA580C 100%);
            border-radius: 4px;
        }
        
        /* Floating Event Cards */
        .event-card {
            background: #ffffff;
            border: none;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.04), 0 1px 2px rgba(0, 0, 0, 0.02);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
        }
        .event-card:hover { 
            transform: translateY(-8px); 
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08), 0 8px 16px rgba(0, 0, 0, 0.04);
        }
        
        /* Card Image Header */
        .event-image {
            height: 180px;
            background: linear-gradient(135deg, #FFF7ED 0%, #FED7AA 100%);
            position: relative;
            overflow: hidden;
        }
        .event-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        .event-card:hover .event-image img {
            transform: scale(1.05);
        }
        .event-image .placeholder-icon {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 3rem;
            color: #F97316;
            opacity: 0.3;
        }
        
        /* Date Badge */
        .badge-date {
            position: absolute;
            top: 12px;
            right: 12px;
            background: linear-gradient(135deg, #F97316 0%, #EA580C 100%);
            color: white;
            font-weight: 600;
            font-size: 0.75rem;
            padding: 8px 14px;
            border-radius: 50px;
            box-shadow: 0 4px 12px rgba(249, 115, 22, 0.3);
        }
        
        /* Card Body */
        .event-body {
            padding: 1.5rem;
        }
        .event-title {
            font-weight: 700;
            color: #1E293B;
            font-size: 1.1rem;
            margin-bottom: 0.75rem;
        }
        .event-meta {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.85rem;
            color: #64748B;
        }
        .event-meta i {
            color: #F97316;
            margin-right: 4px;
        }
        .event-desc {
            color: #64748B;
            font-size: 0.875rem;
            line-height: 1.5;
            margin-bottom: 1.25rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        /* Buttons */
        .btn-register {
            background: linear-gradient(135deg, #F97316 0%, #EA580C 100%);
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.3);
            transition: all 0.2s ease;
            font-weight: 600;
        }
        .btn-register:hover {
            background: linear-gradient(135deg, #EA580C 0%, #C2410C 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(249, 115, 22, 0.4);
        }
        .btn-registered {
            background: rgba(22, 163, 74, 0.08);
            color: #16A34A;
            border: 1.5px solid rgba(22, 163, 74, 0.2);
            transition: all 0.2s ease;
            text-decoration: none;
            font-weight: 600;
        }
        .btn-registered:hover {
            background: rgba(22, 163, 74, 0.12);
            color: #16A34A;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.15);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }
        .empty-icon {
            width: 80px;
            height: 80px;
            background: rgba(249, 115, 22, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
        }
        .empty-icon i {
            font-size: 2rem;
            color: #F97316;
        }
    </style>
</head>
<body class="bg-light app-body">

<div class="container-fluid p-0 app-container">
    <div class="row g-0 flex-nowrap app-row">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="col px-4 py-4 main-content">
            
            <!-- Header with Orange Accent -->
            <div class="d-flex justify-content-between align-items-center mb-5">
                <div class="d-flex align-items-center gap-3">
                    <!-- Mobile Sidebar Toggle -->
                    <button class="btn border-0 p-0 d-md-none text-dark" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                        <i class="bi bi-list fs-1"></i>
                    </button>
                    <div class="page-header">
                        <h1 class="h3 fw-bold mb-1 text-dark">Daftar Kegiatan</h1>
                        <p class="text-muted mb-0 small">Temukan dan daftarkan diri ke kegiatan HIMA</p>
                    </div>
                </div>
            </div>
            
            <!-- Event Grid -->
            <div class="row g-4">
                <?php if (count($events) > 0): ?>
                    <?php foreach ($events as $event): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="event-card h-100">
                                <!-- Card Image -->
                                <div class="event-image">
                                    <?php if (!empty($event['banner_path'])): ?>
                                        <img src="<?= BASE_URL ?><?= htmlspecialchars($event['banner_path']) ?>" 
                                             alt="<?= htmlspecialchars($event['nama_kegiatan']) ?>"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <i class="bi bi-calendar-event placeholder-icon" style="display: none;"></i>
                                    <?php else: ?>
                                        <i class="bi bi-calendar-event placeholder-icon"></i>
                                    <?php endif; ?>
                                    
                                    <!-- Date Badge -->
                                    <span class="badge-date">
                                        <?= date('d M Y', strtotime($event['tanggal'])) ?>
                                    </span>
                                </div>
                                <!-- Card Body -->
                                <div class="event-body">
                                    <h5 class="event-title text-truncate"><?= htmlspecialchars($event['nama_kegiatan']) ?></h5>
                                    
                                    <div class="event-meta">
                                        <span><i class="bi bi-clock"></i> <?= $event['waktu'] ? date('H:i', strtotime($event['waktu'])) : '--:--' ?> WIB</span>
                                        <span><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($event['lokasi'] ?? 'TBA') ?></span>
                                    </div>
                                    
                                    <p class="event-desc">
                                        <?= htmlspecialchars(substr(strip_tags($event['deskripsi'] ?? ''), 0, 100)) ?>...
                                    </p>
                                    
                                    <?php if ($event['is_registered'] > 0): ?>
                                        <a href="<?= BASE_URL ?>pages/kegiatan/detail.php?id=<?= $event['id'] ?>" class="btn btn-registered w-100" style="padding: 12px 0; border-radius: 12px;">
                                            <i class="bi bi-check-circle-fill me-2"></i>Sudah Terdaftar
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= BASE_URL ?>pages/kegiatan/register.php?id=<?= $event['id'] ?>" class="btn btn-register w-100" style="padding: 12px 0; border-radius: 12px;">
                                            Daftar Sekarang
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="bi bi-calendar-x"></i>
                            </div>
                            <h5 class="fw-bold text-dark mb-2">Belum Ada Kegiatan</h5>
                            <p class="text-muted">Saat ini belum ada kegiatan yang dapat didaftarkan.</p>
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
