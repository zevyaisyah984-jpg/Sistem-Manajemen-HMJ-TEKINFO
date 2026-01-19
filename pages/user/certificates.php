<?php
/**
 * ============================================================================
 * USER: SERTIFIKAT SAYA
 * ============================================================================
 * 
 * Halaman untuk melihat dan mengunduh sertifikat kegiatan.
 * Sertifikat hanya tersedia jika:
 * - Pendaftaran sudah confirmed
 * - Event mengaktifkan fitur sertifikat
 * - Absensi valid dan sudah diverifikasi admin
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

// ===========================================
// MENGAMBIL DAFTAR SERTIFIKAT USER
// ===========================================
$sql = "
    SELECT p.*, k.nama_kegiatan, k.tanggal, k.waktu, k.lokasi, k.banner_path,
           COALESCE(a.status, 'pending') as absensi_status,
           a.is_verified, a.verified_at
    FROM pendaftaran_kegiatan p
    JOIN kegiatan k ON p.kegiatan_id = k.id
    JOIN absensi_logs a ON p.user_id = a.user_id AND p.kegiatan_id = a.kegiatan_id
    WHERE p.user_id = $user_id
    AND p.status = 'confirmed'
    AND k.is_sertifikat = 1
    AND a.status = 'valid'
    AND a.is_verified = 1
    ORDER BY k.tanggal DESC
";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikat Saya - HMJ Tekinfo</title>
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
        
        /* Floating Certificate Cards */
        .cert-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.04), 0 1px 2px rgba(0, 0, 0, 0.02);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            overflow: hidden;
        }
        .cert-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08), 0 8px 16px rgba(0, 0, 0, 0.04);
        }
        
        /* Card Image Area */
        .cert-image {
            height: 180px;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #FFF7ED 0%, #FED7AA 100%);
        }
        .cert-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        .cert-card:hover .cert-image img {
            transform: scale(1.05);
        }
        .cert-image .placeholder-icon {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 3.5rem;
            color: #F97316;
            opacity: 0.3;
        }
        
        /* Verification Badge */
        .cert-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: rgba(22, 163, 74, 0.95);
            color: white;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 50px;
            box-shadow: 0 2px 8px rgba(22, 163, 74, 0.3);
            backdrop-filter: blur(4px);
        }
        
        /* Card Body */
        .cert-body {
            padding: 1.5rem;
        }
        .cert-title {
            font-weight: 700;
            color: #1E293B;
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }
        .cert-date {
            color: #64748B;
            font-size: 0.85rem;
            margin-bottom: 1.25rem;
        }
        .cert-date i {
            color: #F97316;
        }
        
        /* Download Button */
        .btn-download {
            background: linear-gradient(135deg, #F97316 0%, #EA580C 100%);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.3);
            transition: all 0.2s ease;
        }
        .btn-download:hover {
            background: linear-gradient(135deg, #EA580C 0%, #C2410C 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(249, 115, 22, 0.4);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            max-width: 450px;
            margin: 0 auto;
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
            <div class="mb-5">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn border-0 p-0 d-md-none text-dark" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                        <i class="bi bi-list fs-1"></i>
                    </button>
                    <div class="page-header">
                        <h1 class="h3 fw-bold mb-1 text-dark">Sertifikat Saya</h1>
                        <p class="text-muted mb-0 small">Koleksi pencapaian dan sertifikat kegiatan Anda</p>
                    </div>
                </div>
            </div>

            <!-- Certificate Grid -->
            <?php if ($result->num_rows > 0): ?>
                <div class="row g-4">
                    <?php while($row = $result->fetch_assoc()): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="cert-card h-100">
                                <div class="cert-image">
                                    <?php if (!empty($row['banner_path'])): ?>
                                        <img src="<?= BASE_URL ?><?= $row['banner_path'] ?>" alt="<?= htmlspecialchars($row['nama_kegiatan']) ?>">
                                    <?php else: ?>
                                        <i class="bi bi-award placeholder-icon"></i>
                                    <?php endif; ?>
                                    <span class="cert-badge"><i class="bi bi-patch-check-fill me-1"></i>Verified</span>
                                </div>
                                <div class="cert-body">
                                    <h6 class="cert-title"><?= htmlspecialchars($row['nama_kegiatan']) ?></h6>
                                    <p class="cert-date">
                                        <i class="bi bi-calendar4 me-2"></i><?= date('d M Y', strtotime($row['tanggal'])) ?>
                                    </p>
                                    <a href="<?= BASE_URL ?>pages/user/certificate.php?event_id=<?= $row['kegiatan_id'] ?>" target="_blank" class="btn btn-download w-100">
                                        <i class="bi bi-download me-2"></i>Unduh Sertifikat
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="bi bi-award"></i>
                    </div>
                    <h4 class="fw-bold text-dark mb-2">Belum Ada Sertifikat</h4>
                    <p class="text-muted mb-4">Anda belum memiliki sertifikat yang diterbitkan. Ikuti kegiatan yang menyediakan sertifikat dan pastikan kehadiran Anda valid.</p>
                    <a href="<?= BASE_URL ?>pages/user/events.php" class="btn btn-download">
                        <i class="bi bi-search me-2"></i>Cari Kegiatan
                    </a>
                </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
