<?php
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

requireAuth();

$user_id = $_SESSION['user_id'];
$nama_user = $_SESSION['nama_lengkap'];
$nickname = explode(' ', trim($nama_user))[0];
$current_page = 'attendance.php';

// 1. Get Active Sessions for this user (Registered & Confirmed Events)
$sql = "SELECT 
            k.nama_kegiatan, 
            k.banner_path, 
            k.lokasi,
            s.id as sesi_id,
            s.token, 
            s.valid_until,
            l.id as log_id,
            l.created_at as waktu_absen
        FROM absensi_sesi s
        JOIN kegiatan k ON s.kegiatan_id = k.id
        JOIN pendaftaran_kegiatan p ON p.kegiatan_id = k.id
        LEFT JOIN absensi_logs l ON l.sesi_id = s.id AND l.user_id = ?
        WHERE p.user_id = ? 
        AND p.status = 'confirmed'
        AND s.is_active = 1
        AND s.valid_until > NOW()
        ORDER BY s.valid_until ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $user_id, $user_id);
$stmt->execute();
$active_sessions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Kegiatan - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css?v=<?= time() ?>" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Outfit:wght@500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-body); }
        h1, h2, h3, h4, h5 { font-family: 'Outfit', sans-serif; }
        
        .attendance-card {
            background: white;
            border-radius: 16px;
            border: none;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
        }
        .attendance-card:hover { 
            transform: translateY(-4px); 
            box-shadow: 0 12px 30px rgba(0,0,0,0.08);
        }
        .session-badge {
            background: rgba(249, 115, 22, 0.1);
            color: #F97316;
            font-size: 0.7rem;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            letter-spacing: 0.3px;
        }
        .timer-badge {
            background: rgba(239, 68, 68, 0.1);
            color: #EF4444;
            font-size: 0.8rem;
            font-weight: 600;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        .btn-absen {
            background: linear-gradient(135deg, #F97316 0%, #EA580C 100%);
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.3);
        }
        .btn-absen:hover {
            background: linear-gradient(135deg, #EA580C 0%, #C2410C 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(249, 115, 22, 0.4);
        }
        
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
        
        /* Enhanced Empty State */
        .empty-state-box {
            background: linear-gradient(180deg, #ffffff 0%, #FFF7ED 100%);
            border: 2px dashed rgba(249, 115, 22, 0.25);
            border-radius: 24px;
            padding: 4rem 2rem;
            max-width: 500px;
            margin: 0 auto;
            box-shadow: 0 4px 24px rgba(249, 115, 22, 0.06);
        }
        .empty-state-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(249, 115, 22, 0.15) 0%, rgba(249, 115, 22, 0.1) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            box-shadow: 0 8px 24px rgba(249, 115, 22, 0.1);
        }
        .empty-state-icon i {
            font-size: 2.5rem;
            color: #F97316;
        }
        .btn-cta {
            background: linear-gradient(135deg, #F97316 0%, #EA580C 100%);
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 50px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.3);
            transition: all 0.2s ease;
        }
        .btn-cta:hover {
            background: linear-gradient(135deg, #EA580C 0%, #C2410C 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(249, 115, 22, 0.4);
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
            
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-5">
                <div class="d-flex align-items-center gap-3">
                    <!-- Mobile Sidebar Toggle -->
                    <button class="btn border-0 p-0 d-md-none text-dark" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                        <i class="bi bi-list fs-1"></i>
                    </button>
                    <div class="page-header">
                        <h1 class="h3 fw-bold mb-1 text-dark">Absensi Kegiatan</h1>
                        <p class="text-muted mb-0 small">Kelola kehadiranmu di sini</p>
                    </div>
                </div>
            </div>

            <!-- Active Sessions List -->
            <div class="row g-4">
                <?php if (count($active_sessions) > 0): ?>
                    <?php foreach ($active_sessions as $sesi): 
                        $is_attended = !empty($sesi['log_id']);
                        $remaining_time = strtotime($sesi['valid_until']) - time();
                        $hours = floor($remaining_time / 3600);
                        $minutes = floor(($remaining_time % 3600) / 60);
                    ?>
                    <div class="col-md-6 col-lg-5">
                        <div class="attendance-card p-4 h-100 position-relative overflow-hidden">
                            <!-- Status Indicator -->
                            <div class="position-absolute top-0 end-0 mt-3 me-3">
                                <?php if ($is_attended): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-20 px-3 py-2 rounded-pill">
                                        <i class="bi bi-check-circle-fill me-1"></i> Sudah Absen
                                    </span>
                                <?php else: ?>
                                    <div class="timer-badge px-3 py-2 rounded-pill border border-danger border-opacity-20">
                                        <i class="bi bi-hourglass-split me-1"></i> Sisa: <?= $hours > 0 ? $hours.'j ' : '' ?><?= $minutes ?>m
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex gap-3 mb-3">
                                <div class="rounded-4 bg-light d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                    <i class="bi bi-qr-code-scan fs-3 text-primary"></i>
                                </div>
                                <div style="padding-right: 100px;">
                                    <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($sesi['nama_kegiatan']) ?></h5>
                                    <span class="session-badge">Sesi Aktif</span>
                                </div>
                            </div>
                            
                            <hr class="border-light">

                            <?php if ($is_attended): ?>
                                <div class="text-center py-2">
                                    <p class="text-muted small mb-0">
                                        Dicatat pada: <span class="fw-bold text-dark"><?= date('H:i, d M Y', strtotime($sesi['waktu_absen'])) ?></span>
                                    </p>
                                </div>
                            <?php else: ?>
                                <a href="<?= BASE_URL ?>pages/absen/index.php?token=<?= $sesi['token'] ?>" target="_blank" class="btn btn-absen w-100 rounded-pill py-2 fw-bold">
                                    <i class="bi bi-camera me-2"></i> Mulai Absensi
                                </a>
                                <div class="text-center mt-2">
                                    <small class="text-secondary" style="font-size: 0.75rem;">
                                        <i class="bi bi-info-circle me-1"></i> Pastikan izin kamera aktif
                                    </small>
                                </div>
                            <?php endif; ?>

                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                <?php else: ?>
                    <div class="col-12">
                        <div class="empty-state-box text-center">
                            <div class="empty-state-icon">
                                <i class="bi bi-calendar2-check"></i>
                            </div>
                            <h4 class="fw-bold text-dark mb-2">Tidak Ada Sesi Absensi Aktif</h4>
                            <p class="text-muted mb-4" style="max-width: 320px; margin: 0 auto;">Saat ini belum ada kegiatan yang membuka sesi absensi untuk Anda. Yuk, cek kegiatan terbaru!</p>
                            <a href="<?= BASE_URL ?>pages/user/events.php" class="btn btn-cta">
                                <i class="bi bi-search me-2"></i>Lihat Kegiatan
                            </a>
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
