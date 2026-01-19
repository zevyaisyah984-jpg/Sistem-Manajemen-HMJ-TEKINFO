<?php
/**
 * ============================================================================
 * ADMIN: SEMUA PENDAFTAR
 * ============================================================================
 * 
 * Halaman untuk melihat semua pendaftar dari semua event.
 * Menampilkan daftar gabungan tanpa perlu memilih event tertentu.
 * 
 * Fitur:
 * - Daftar semua pendaftar dari semua event aktif
 * - Filter berdasarkan status (semua/menunggu/diterima/ditolak)
 * - Link ke halaman detail per event
 * 
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login dan harus role admin
requireAuth();
requireRole('admin');

$status_filter = $_GET['status'] ?? 'all';

// ===========================================
// MENGAMBIL SEMUA PENDAFTAR
// ===========================================
$sql = "SELECT p.*, u.nama_lengkap as user_nama, k.nama_kegiatan, u.foto as user_foto,
        (SELECT status FROM absensi_logs WHERE user_id = p.user_id AND kegiatan_id = p.kegiatan_id AND status = 'valid' LIMIT 1) as absensi_status
        FROM pendaftaran_kegiatan p 
        LEFT JOIN users u ON p.user_id = u.id 
        JOIN kegiatan k ON p.kegiatan_id = k.id
        WHERE k.deleted_at IS NULL";

if ($status_filter != 'all') {
    $sql .= " AND p.status = '$status_filter'";
}
$sql .= " ORDER BY p.created_at DESC";

$participants = $conn->query($sql);
$rowNum = 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Peserta - Admin HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-orange: #f97316;
            --soft-orange: #fff7ed;
            --soft-blue: #eff6ff;
            --soft-green: #f0fdf4;
            --soft-red: #fef2f2;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
            --border-color: #e5e7eb;
        }
        
        main { font-family: 'Inter', sans-serif; }
        body { background: #f8f9fa; }
        
        /* Filter Pills */
        .filter-pills .nav-link {
            color: var(--text-muted);
            border-radius: 50px;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .filter-pills .nav-link:hover { background: var(--soft-orange); color: var(--primary-orange); }
        .filter-pills .nav-link.active { background: var(--primary-orange) !important; color: white !important; }
        
        /* Table Card */
        .table-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        /* Table Styling */
        .participant-table { margin: 0; }
        .participant-table thead th {
            background: #fafafa;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            padding: 1rem 1.25rem;
            border: none;
        }
        .participant-table tbody tr {
            transition: background 0.15s ease;
            border-bottom: 1px solid var(--border-color);
        }
        .participant-table tbody tr:hover { background: #fafafa; }
        .participant-table tbody td { 
            padding: 1rem 1.25rem; 
            vertical-align: middle;
            border: none;
        }
        
        /* Avatar */
        .avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1rem;
            background: linear-gradient(135deg, var(--primary-orange), #fb923c);
            color: white;
            flex-shrink: 0;
            overflow: hidden;
        }
        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        /* Status Badges */
        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-confirmed { background: #d1fae5; color: #065f46; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
        
        /* Action Icons */
        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            border: 1px solid var(--border-color);
            background: white;
            color: var(--text-muted);
            text-decoration: none;
        }
        .action-btn:hover { background: var(--soft-orange); color: var(--primary-orange); border-color: var(--primary-orange); }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-0">
            <!-- Enhanced Header -->
            <div class="admin-header-mesh mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <a href="index.php" class="btn btn-sm btn-outline-dark rounded-circle" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                                <i class="bi bi-arrow-left"></i>
                            </a>
                            <span class="text-muted small fw-medium">Kembali ke Manajemen Peserta</span>
                        </div>
                        <h1 class="admin-title-sora fw-bold mb-1">Semua Pendaftar</h1>
                        <p class="mb-0 text-muted">Total <?= $participants->num_rows ?> pendaftar dari semua event aktif</p>
                    </div>
                    <!-- Hamburger for Mobile -->
                    <div class="d-md-none position-absolute top-0 end-0 m-4">
                        <button class="btn btn-link text-dark p-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
                            <i class="bi bi-list fs-1"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="px-4 pb-5">
                <!-- Filter Pills -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-2">
                        <ul class="nav filter-pills nav-fill flex-nowrap overflow-auto" style="scrollbar-width: none;">
                            <li class="nav-item">
                                <a class="nav-link text-nowrap <?= $status_filter == 'all' ? 'active' : '' ?>" href="?status=all">
                                    <i class="bi bi-grid-3x3-gap me-1"></i> Semua
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-nowrap <?= $status_filter == 'pending' ? 'active' : '' ?>" href="?status=pending">
                                    <i class="bi bi-hourglass-split me-1"></i> Menunggu
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-nowrap <?= $status_filter == 'confirmed' ? 'active' : '' ?>" href="?status=confirmed">
                                    <i class="bi bi-check-circle me-1"></i> Diterima
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-nowrap <?= $status_filter == 'rejected' ? 'active' : '' ?>" href="?status=rejected">
                                    <i class="bi bi-x-circle me-1"></i> Ditolak
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

            <!-- Table View -->
            <div class="table-card">
                <div class="table-responsive">
                    <table class="table participant-table">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Peserta</th>
                                <th>Kegiatan</th>
                                <th>Tanggal Daftar</th>
                                <th>Status</th>
                                <th class="text-end" style="width: 100px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($participants->num_rows > 0): ?>
                                <?php while($p = $participants->fetch_assoc()): $rowNum++; ?>
                                <?php 
                                    $initial = strtoupper(substr($p['nama_lengkap'], 0, 1));
                                    $fotoPath = (!empty($p['user_foto']) && file_exists(__DIR__ . '/../../assets/uploads/avatars/' . $p['user_foto'])) 
                                                ? BASE_URL . 'assets/uploads/avatars/' . $p['user_foto'] 
                                                : null;
                                ?>
                                <tr>
                                    <td class="text-muted"><?= $rowNum ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="avatar">
                                                <?php if($fotoPath): ?>
                                                    <img src="<?= $fotoPath ?>" alt="<?= $initial ?>">
                                                <?php else: ?>
                                                    <?= $initial ?>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="fw-semibold" style="color: var(--text-dark);"><?= htmlspecialchars($p['nama_lengkap']) ?></div>
                                                <div class="small text-muted">
                                                    <?= htmlspecialchars($p['email']) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border fw-normal">
                                            <?= htmlspecialchars($p['nama_kegiatan']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="small">
                                            <?= date('d/m/y', strtotime($p['created_at'])) ?>
                                            <span class="text-muted ms-1"><?= date('H:i', strtotime($p['created_at'])) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if($p['status'] == 'confirmed'): ?>
                                            <span class="status-badge status-confirmed"><i class="bi bi-check-circle me-1"></i>Diterima</span>
                                        <?php elseif($p['status'] == 'rejected'): ?>
                                            <span class="status-badge status-rejected"><i class="bi bi-x-circle me-1"></i>Ditolak</span>
                                        <?php else: ?>
                                            <span class="status-badge status-pending"><i class="bi bi-clock me-1"></i>Menunggu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="detail.php?event_id=<?= $p['kegiatan_id'] ?>" class="action-btn" data-bs-toggle="tooltip" title="Lihat di Event">
                                            <i class="bi bi-arrow-right-short fs-5"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                                        <p class="text-muted mt-2 mb-0">Belum ada data pendaftar.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
</script>
</body>
</html>
