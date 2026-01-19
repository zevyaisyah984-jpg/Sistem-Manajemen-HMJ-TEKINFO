<?php
/**
 * ============================================================================
 * USER DASHBOARD
 * ============================================================================
 * 
 * Halaman utama untuk pengguna yang sudah login.
 * Menampilkan ringkasan statistik, daftar kegiatan yang diikuti, dan akses
 * cepat ke fitur-fitur penting seperti sertifikat dan event mendatang.
 * 
 * Fitur:
 * - Kartu statistik: Total kegiatan, sertifikat, dan event mendatang
 * - Tabel aktivitas terbaru dengan status pendaftaran
 * - Tombol aksi untuk download sertifikat dan lihat detail
 * 
 * Digunakan oleh: Pengguna yang sudah login (bukan admin)
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login untuk mengakses halaman ini
requireAuth();

// ===========================================
// MENGAMBIL DATA PENGGUNA DARI SESSION
// ===========================================
$user_id = $_SESSION['user_id'];           // ID unik pengguna
$nama_user = $_SESSION['nama_lengkap'];    // Nama lengkap untuk sapaan
$nickname = explode(' ', trim($nama_user))[0]; // Mengambil nama pertama saja

// ===========================================
// MENGHITUNG STATISTIK PENGGUNA
// ===========================================

// STAT 1: Total kegiatan yang diikuti (semua pendaftaran)
$stats_total = $conn->query("SELECT COUNT(*) as c FROM pendaftaran_kegiatan WHERE user_id = $user_id")->fetch_assoc()['c'];

// STAT 2: Jumlah sertifikat yang bisa diunduh
// Syarat: Status confirmed, event punya sertifikat, dan sudah absen valid
$stats_cert = $conn->query("
    SELECT COUNT(*) as c 
    FROM pendaftaran_kegiatan p
    JOIN kegiatan k ON p.kegiatan_id = k.id
    LEFT JOIN absensi_logs a ON p.user_id = a.user_id AND p.kegiatan_id = a.kegiatan_id
    WHERE p.user_id = $user_id 
    AND p.status = 'confirmed' 
    AND k.is_sertifikat = 1 
    AND a.status = 'valid'
")->fetch_assoc()['c'];

// STAT 3: Event yang akan datang (tanggal >= hari ini)
$stats_upcoming = $conn->query("
    SELECT COUNT(*) as c 
    FROM pendaftaran_kegiatan p
    JOIN kegiatan k ON p.kegiatan_id = k.id
    WHERE p.user_id = $user_id 
    AND k.tanggal >= CURDATE()
")->fetch_assoc()['c'];

// ===========================================
// MENGAMBIL DAFTAR AKTIVITAS PENGGUNA
// ===========================================
// Query untuk mendapatkan semua kegiatan yang diikuti beserta statusnya
$sql = "SELECT p.*, k.nama_kegiatan, k.tanggal, k.waktu, k.banner_path, k.is_sertifikat, 
               (SELECT status FROM absensi_logs WHERE user_id = p.user_id AND kegiatan_id = p.kegiatan_id AND status = 'valid' LIMIT 1) as absensi_status
        FROM pendaftaran_kegiatan p
        JOIN kegiatan k ON p.kegiatan_id = k.id
        WHERE p.user_id = ?
        ORDER BY k.tanggal DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Saya - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>assets/css/custom.css?v=<?= time() ?>" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Outfit:wght@500;600;700&display=swap');
        
        /* Using Global Variables for Consistency */
        
        body { 
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
        }
        
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Outfit', sans-serif;
        }
        
        /* ========== ENHANCED STAT CARDS ========== */
        /* ACADEMIC STYLE - CLICKABLE */
        .stat-card-academic {
            background: #ffffff;
            border-radius: 20px;
            border: none;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
            position: relative;
            display: block; /* For anchor tag */
            text-decoration: none;
            color: inherit;
            height: 100%;
        }
        
        .stat-card-academic:hover { 
            transform: translateY(-6px); 
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
            color: inherit;
            cursor: pointer;
        }
        
        /* Color Accents (Left Border) */
        .stat-card-academic::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 6px;
            height: 100%;
        }
        
        .stat-card-academic .card-body {
            padding: 1.75rem;
        }
        
        /* Card Color Variants */
        /* PRIMARY (Orange) */
        .stat-card-academic.primary::before { background: linear-gradient(180deg, #F97316 0%, #EA580C 100%); }
        .stat-card-academic.primary .icon-box { background: linear-gradient(135deg, rgba(249, 115, 22, 0.1) 0%, rgba(249, 115, 22, 0.05) 100%); color: #F97316; }
        
        /* SUCCESS (Green) */
        .stat-card-academic.success::before { background: linear-gradient(180deg, #22C55E 0%, #16A34A 100%); }
        .stat-card-academic.success .icon-box { background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(34, 197, 94, 0.05) 100%); color: #22C55E; }
        
        /* WARNING (Amber) */
        .stat-card-academic.warning::before { background: linear-gradient(180deg, #F59E0B 0%, #D97706 100%); }
        .stat-card-academic.warning .icon-box { background: linear-gradient(135deg, rgba(245, 158, 11, 0.1) 0%, rgba(245, 158, 11, 0.05) 100%); color: #F59E0B; }
        
        /* Typography */
        .stat-card-academic .stat-number { 
            font-size: 3.5rem; 
            font-weight: 800; 
            line-height: 1; 
            letter-spacing: -2px;
            color: #1E293B;
        }
        
        .stat-card-academic .stat-label { 
            font-size: 0.8rem; 
            letter-spacing: 0.5px; 
            text-transform: uppercase; 
            color: #94a3b8; 
            font-weight: 600;
            margin-top: 0.5rem;
        }
        
        .stat-hint {
            font-size: 0.75rem;
            color: #94a3b8;
            margin-top: 0.375rem;
            font-weight: 400;
            font-style: italic;
        }
        
        .icon-box {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .icon-box i {
            font-size: 1.75rem;
        }
        
        /* ========== ENHANCED SECTION HEADERS ========== */
        .section-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.25rem;
        }
        
        .section-subtitle {
            font-size: 0.875rem;
            color: #64748b;
            margin: 0;
        }
        
        /* ========== ACTIVITY CARD ========== */
        .activity-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            border: none;
            overflow: hidden;
        }
        
        .activity-card .card-header {
            background: #ffffff;
            padding: 1.5rem 1.75rem;
            border-bottom: 1px solid #f1f5f9;
        }
        
        /* ========== EMPTY STATE ========== */
        .empty-state-wrapper {
            margin: 2rem;
            border: 2px dashed #e2e8f0;
            border-radius: 16px;
            background: linear-gradient(135deg, #fafbfc 0%, #f8fafc 100%);
        }
        
        .empty-state {
            padding: 3rem 2rem;
        }
        
        .empty-state-icon {
            background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);
            width: 110px; 
            height: 110px;
            border-radius: 50%;
            display: flex; 
            align-items: center; 
            justify-content: center;
            margin: 0 auto 1.75rem;
            box-shadow: 0 10px 30px rgba(249, 115, 22, 0.12);
        }
        
        .empty-state-icon i {
            font-size: 2.75rem;
            color: var(--accent-orange);
        }
        
        .empty-state h5 {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.5rem;
        }
        
        .empty-state p {
            color: #64748b;
            font-size: 0.95rem;
            margin-bottom: 1.75rem;
        }
        
        /* ========== CTA BUTTON ========== */
        .btn-cta {
            background: linear-gradient(135deg, var(--accent-orange-light) 0%, var(--accent-orange) 100%);
            color: white; 
            border: none;
            padding: 0.875rem 2.5rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.95rem;
            box-shadow: 0 6px 20px rgba(251, 133, 0, 0.25);
            transition: all 0.3s ease;
            display: inline-block;
            text-decoration: none;
        }
        
        .btn-cta:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(251, 133, 0, 0.35);
            color: white;
            background: linear-gradient(135deg, var(--accent-orange) 0%, #ea580c 100%);
        }
        
        .btn-cta:active {
            transform: translateY(-1px);
        }
        
        /* ========== TABLE STYLES ========== */
        .activity-table {
            margin: 0;
        }
        
        .activity-table thead {
            background: #f8fafc;
        }
        
        .activity-table thead th {
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.75px;
            text-transform: uppercase;
            color: #64748b;
            padding: 1rem 1.25rem;
            border: none;
        }
        
        .activity-table tbody td {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        
        .activity-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .activity-table tbody tr {
            transition: background 0.2s ease;
        }
        
        .activity-table tbody tr:hover {
            background: #fafbfc;
        }
        
        /* ========== BADGES ========== */
        .status-badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            letter-spacing: 0.3px;
        }
        
        .status-badge.success {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
        
        .status-badge.warning {
            background: rgba(245, 158, 11, 0.1);
            color: #d97706;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }
        
        .status-badge.danger {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        /* ========== ACTION BUTTONS ========== */
        .btn-action {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            border: none;
            color: #64748b;
            transition: all 0.2s ease;
        }
        
        .btn-action:hover {
            background: var(--accent-orange);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(251, 133, 0, 0.25);
        }
        
        .btn-cert {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(59, 130, 246, 0.05) 100%);
            color: var(--stat-blue);
            border: 1px solid rgba(59, 130, 246, 0.2);
            padding: 0.5rem 1rem;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        
        .btn-cert:hover {
            background: var(--stat-blue);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.25);
        }
        
        /* ========== UTILITIES ========== */
        .event-thumbnail {
            width: 52px;
            height: 52px;
            min-width: 52px;
            border-radius: 12px;
            background: #f1f5f9;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .event-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .event-title {
            font-size: 0.95rem;
            font-weight: 600;
            color: #1e293b;
            margin: 0;
            max-width: 280px;
        }
        
        .event-date {
            font-size: 0.9rem;
            font-weight: 500;
            color: #1e293b;
        }
        
        .event-time {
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
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="d-flex align-items-center gap-3">
                    <!-- Mobile Sidebar Toggle -->
                    <button class="btn border-0 p-0 d-md-none text-dark" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                        <i class="bi bi-list fs-1"></i>
                    </button>
                    <div>
                        <h1 class="h2 fw-bold mb-1 text-dark" style="letter-spacing: -0.5px;">Halo, <?= explode(' ', trim($nama_user))[0] ?>!</h1>
                        <p class="text-muted mb-0">Siap untuk kegiatan produktif hari ini?</p>
                    </div>
                </div>
                
                <!-- Profile Button -->
                <div class="d-flex align-items-center gap-3">
                    <a href="<?= BASE_URL ?>pages/user/profile.php" class="d-flex align-items-center gap-3 text-decoration-none">
                        <div class="text-end d-none d-md-block line-height-sm">
                            <span class="d-block fw-bold text-dark small"><?= htmlspecialchars(explode(' ', trim($nama_user))[0]) ?></span>
                            <span class="d-block text-muted" style="font-size: 0.7rem;">Mahasiswa</span>
                        </div>
                        
                        <?php 
                            // Fetch latest photo
                            $uid_for_pic = $_SESSION['user_id'];
                            $q_pic = $conn->query("SELECT foto FROM users WHERE id = $uid_for_pic");
                            $d_pic = $q_pic->fetch_assoc();
                            $latest_foto = $d_pic['foto'] ?? '';
                        ?>
                        
                        <?php if (!empty($latest_foto) && file_exists(__DIR__ . '/../../assets/uploads/avatars/' . $latest_foto)): ?>
                            <img src="<?= BASE_URL ?>assets/uploads/avatars/<?= $latest_foto ?>?v=<?= time() ?>" class="rounded-circle object-fit-cover shadow-sm" style="width: 44px; height: 44px; border: 2px solid #fff;">
                        <?php else: ?>
                            <div class="rounded-circle bg-gradient text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; font-size: 0.9rem; background: linear-gradient(135deg, var(--accent-orange-light) 0%, var(--accent-orange) 100%);">
                                <?= strtoupper(substr($nama_user, 0, 2)) ?>
                            </div>
                        <?php endif; ?>
                    </a>
                </div>
            </div>

            <!-- Stats Cards Academic -->
            <div class="row g-4 mb-5">
                <!-- Card 1: Kegiatan Diikuti -->
                <div class="col-md-4">
                    <a href="history.php" class="stat-card-academic primary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-number"><?= $stats_total ?></div>
                                    <div class="stat-label">Kegiatan Diikuti</div>
                                </div>
                                <div class="stat-icon icon-box">
                                    <i class="bi bi-calendar-check-fill"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Card 2: Sertifikat -->
                <div class="col-md-4">
                    <a href="certificates.php" class="stat-card-academic success">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-number"><?= $stats_cert ?></div>
                                    <div class="stat-label">Sertifikat</div>
                                </div>
                                <div class="stat-icon icon-box">
                                    <i class="bi bi-award-fill"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Card 3: Akan Datang -->
                <div class="col-md-4">
                    <a href="../kegiatan/upcoming.php" class="stat-card-academic warning">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-number"><?= $stats_upcoming ?></div>
                                    <div class="stat-label">Akan Datang</div>
                                </div>
                                <div class="stat-icon icon-box">
                                    <i class="bi bi-hourglass-split"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Activity Table Academic -->
            <div class="card-academic">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5>Aktivitas Terbaru</h5>
                    <a href="<?= BASE_URL ?>pages/user/events.php" class="btn btn-sm btn-academic-primary rounded-pill px-3">
                        <i class="bi bi-grid me-1"></i> Lihat Semua
                    </a>
                </div>
                <div class="card-body p-0">
                        <?php if($result->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-academic align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Nama Kegiatan</th>
                                        <th>Waktu Pelaksanaan</th>
                                        <th>Status</th>
                                        <th class="pe-4 text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="rounded-3 overflow-hidden bg-light" style="width: 48px; height: 48px; min-width: 48px;">
                                                    <?php if (!empty($row['banner_path'])): ?>
                                                        <img src="<?= BASE_URL ?><?= $row['banner_path'] ?>" alt="Event" style="width: 100%; height: 100%; object-fit: cover;">
                                                    <?php else: ?>
                                                        <div class="w-100 h-100 d-flex align-items-center justify-content-center">
                                                            <i class="bi bi-calendar-event text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <h6 class="fw-semibold mb-0" style="font-size: 0.9rem; color: #1E293B;"><?= htmlspecialchars($row['nama_kegiatan']) ?></h6>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-medium" style="font-size: 0.875rem; color: #334155;"><?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                                            <div class="text-muted" style="font-size: 0.75rem;"><?= date('H:i', strtotime($row['waktu'])) ?> WIB</div>
                                        </td>
                                        <td>
                                            <?php if($row['status'] == 'confirmed'): ?>
                                                <span class="badge-academic badge-academic-success"><i class="bi bi-check-circle-fill me-1"></i>Terdaftar</span>
                                            <?php elseif($row['status'] == 'rejected'): ?>
                                                <span class="badge-academic badge-academic-danger"><i class="bi bi-x-circle-fill me-1"></i>Ditolak</span>
                                            <?php else: ?>
                                                <span class="badge-academic badge-academic-warning"><i class="bi bi-clock-fill me-1"></i>Menunggu</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="pe-4 text-end">
                                            <div class="d-inline-flex gap-2 align-items-center">
                                                <?php if ($row['is_sertifikat'] && $row['status'] == 'confirmed' && $row['absensi_status'] == 'valid'): ?>
                                                    <a href="<?= BASE_URL ?>pages/user/certificate.php?event_id=<?= $row['kegiatan_id'] ?>" target="_blank" class="btn-academic-action" title="Unduh Sertifikat">
                                                        <i class="bi bi-download"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <a href="<?= BASE_URL ?>pages/kegiatan/detail.php?id=<?= $row['kegiatan_id'] ?>" class="btn-academic-action" title="Lihat Detail">
                                                    <i class="bi bi-chevron-right"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <!-- Enhanced Empty State with Dashed Border -->
                        <div class="empty-state-wrapper p-5 text-center" style="border: 2px dashed #E2E8F0; border-radius: 16px; background: #F8FAFC;">
                            <div class="empty-state-icon mb-3">
                                <i class="bi bi-stars text-warning" style="font-size: 3rem;"></i>
                            </div>
                            <h5 class="fw-bold mb-2" style="color: #1E293B;">Belum ada kegiatan? Tidak masalah! 🌟</h5>
                            <p class="text-muted mb-4 mx-auto" style="max-width: 400px; line-height: 1.6;">
                                Mulai perjalananmu dengan mengikuti kegiatan seru, tambah pengalaman dan teman baru!
                            </p>
                            <a href="<?= BASE_URL ?>pages/user/events.php" class="btn btn-primary px-4 py-2 rounded-pill fw-bold shadow-sm hover-scale">
                                <i class="bi bi-search me-2"></i>Cari Kegiatan Pertamamu
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
