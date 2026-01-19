<?php
/**
 * ============================================================================
 * USER: RIWAYAT KEGIATAN
 * ============================================================================
 * 
 * Halaman untuk melihat semua kegiatan yang pernah diikuti user.
 * Menampilkan status pendaftaran dan informasi kegiatan.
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
// MENGAMBIL RIWAYAT KEGIATAN USER
// ===========================================
$sql = "
    SELECT p.*, k.nama_kegiatan, k.tanggal, k.waktu, k.lokasi, k.banner_path, k.is_sertifikat,
           COALESCE(a.status, 'pending') as absensi_status
    FROM pendaftaran_kegiatan p
    JOIN kegiatan k ON p.kegiatan_id = k.id
    LEFT JOIN absensi_logs a ON p.user_id = a.user_id AND p.kegiatan_id = a.kegiatan_id
    WHERE p.user_id = $user_id
    ORDER BY k.tanggal DESC, k.waktu DESC
";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Kegiatan - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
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
        
        /* Floating Card */
        .history-card {
            background: #ffffff;
            border: none;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.04), 0 1px 2px rgba(0, 0, 0, 0.02);
            overflow: hidden;
        }
        
        /* Enhanced Table */
        .table-history thead th {
            background: linear-gradient(180deg, #F8FAFC 0%, #F1F5F9 100%);
            color: #475569;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 1.25rem 1.5rem;
            border: none;
        }
        .table-history tbody td {
            padding: 1.25rem 1.5rem;
            vertical-align: middle;
            border-bottom: 1px solid #F1F5F9;
            color: #334155;
        }
        .table-history tbody tr {
            transition: all 0.2s ease;
        }
        .table-history tbody tr:hover {
            background: linear-gradient(90deg, rgba(249, 115, 22, 0.03) 0%, rgba(249, 115, 22, 0.01) 100%);
        }
        .table-history tbody tr:last-child td {
            border-bottom: none;
        }
        
        /* Activity Thumbnail */
        .activity-thumb {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            overflow: hidden;
            background: linear-gradient(135deg, #FFF7ED 0%, #FED7AA 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .activity-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .activity-thumb i {
            color: #F97316;
            opacity: 0.5;
        }
        
        /* Status Badges */
        .badge-status {
            font-size: 0.7rem;
            font-weight: 600;
            padding: 8px 14px;
            border-radius: 50px;
            border: 1px solid transparent;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .badge-success { background: rgba(22, 163, 74, 0.1); color: #16A34A; border-color: rgba(22, 163, 74, 0.15); }
        .badge-danger { background: rgba(220, 38, 38, 0.1); color: #DC2626; border-color: rgba(220, 38, 38, 0.15); }
        .badge-warning { background: rgba(245, 158, 11, 0.1); color: #B45309; border-color: rgba(245, 158, 11, 0.15); }
        
        /* Orange Outline Detail Button */
        .btn-detail {
            background: transparent;
            color: #F97316;
            border: 1.5px solid #F97316;
            font-weight: 600;
            font-size: 0.8rem;
            padding: 8px 20px;
            transition: all 0.2s ease;
        }
        .btn-detail:hover {
            background: linear-gradient(135deg, #F97316 0%, #EA580C 100%);
            color: white;
            border-color: transparent;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.3);
        }
        
        /* Empty State */
        .empty-state {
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
                        <h1 class="h3 fw-bold mb-1 text-dark">Riwayat Kegiatan</h1>
                        <p class="text-muted mb-0 small">Daftar lengkap kegiatan yang pernah Anda ikuti</p>
                    </div>
                </div>
            </div>

            <!-- List -->
            <div class="history-card">
                <div class="card-body p-0">
                    <?php if ($result->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-history align-middle mb-0">
                                <thead class="bg-light small text-uppercase text-muted border-top">
                                    <tr>
                                        <th class="ps-4 py-3 fw-semibold border-bottom-0" style="width: 45%;">Kegiatan</th>
                                        <th class="py-3 fw-semibold border-bottom-0">Jadwal</th>
                                        <th class="py-3 fw-semibold border-bottom-0">Status Pendaftaran</th>
                                        <th class="pe-4 py-3 fw-semibold text-end border-bottom-0">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td class="ps-4 py-3">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-light rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px; min-width: 48px;">
                                                    <?php if (!empty($row['banner_path'])): ?>
                                                        <img src="<?= BASE_URL ?><?= $row['banner_path'] ?>" class="w-100 h-100 rounded-3 object-fit-cover text-secondary small text-center" alt="img">
                                                    <?php else: ?>
                                                        <i class="bi bi-image text-secondary opacity-50"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <h6 class="fw-semibold mb-1 text-dark text-truncate-2" style="max-width: 300px; font-size: 0.95rem;"><?= htmlspecialchars($row['nama_kegiatan']) ?></h6>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-muted small py-3">
                                            <div class="d-flex flex-column">
                                                <span><i class="bi bi-calendar4 me-2"></i><?= date('d M Y', strtotime($row['tanggal'])) ?></span>
                                                <span class="text-opacity-75"><i class="bi bi-clock me-2"></i><?= $row['waktu'] ? date('H:i', strtotime($row['waktu'])) : '--:--' ?></span>
                                            </div>
                                        </td>
                                        <td class="py-3">
                                            <?php 
                                                $event_date = strtotime($row['tanggal']);
                                                $today = strtotime(date('Y-m-d'));
                                                
                                                if($row['status'] == 'confirmed'): 
                                            ?>
                                                <span class="badge-status badge-success">Diterima</span>
                                            <?php elseif($row['status'] == 'rejected'): ?>
                                                <span class="badge-status badge-danger">Ditolak</span>
                                            <?php else: ?>
                                                <?php if($event_date >= $today): ?>
                                                    <span class="badge-status" style="background: rgba(59, 130, 246, 0.1); color: #2563EB; border: 1px solid rgba(59, 130, 246, 0.2);">Terdaftar</span>
                                                <?php else: ?>
                                                    <span class="badge-status badge-warning">Menunggu Absensi</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td class="pe-4 text-end py-3">
                                            <a href="<?= BASE_URL ?>pages/kegiatan/detail.php?id=<?= $row['kegiatan_id'] ?>" class="btn btn-detail btn-sm rounded-pill px-3 hover-lift" title="Lihat Detail">
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <div class="mb-3">
                                <i class="bi bi-journal-x text-muted opacity-50 fs-1"></i>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">Riwayat Kosong</h6>
                            <p class="text-muted small mb-3">Anda belum memiliki riwayat kegiatan.</p>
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
