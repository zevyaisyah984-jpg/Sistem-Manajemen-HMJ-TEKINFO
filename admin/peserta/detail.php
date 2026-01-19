<?php
/**
 * ============================================================================
 * ADMIN: KELOLA PESERTA (DETAIL PER EVENT)
 * ============================================================================
 * 
 * Halaman untuk mengelola peserta yang mendaftar pada suatu event.
 * Fitur:
 * - Daftar peserta dengan filter status (semua/menunggu/diterima/ditolak)
 * - Lihat detail peserta (data pribadi, dokumen, status)
 * - Approve/reject pendaftaran peserta
 * - Auto-highlight peserta dari URL parameter
 * 
 * Parameter URL:
 * - event_id: ID event yang akan dikelola
 * - status: Filter status (all/pending/confirmed/rejected)
 * - p_id: ID peserta untuk highlight otomatis
 * 
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login dan harus role admin
requireAuth();
requireRole('admin');

// Mengambil parameter dari URL
$event_id = $_GET['event_id'] ?? 0;
$status_filter = $_GET['status'] ?? 'all';
$highlight_id = $_GET['p_id'] ?? 0;

// ===========================================
// MENGAMBIL DATA EVENT
// ===========================================
$stmt = $conn->prepare("SELECT * FROM kegiatan WHERE id = ?");
$stmt->bind_param('i', $event_id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

// Jika event tidak ditemukan
if (!$event) die("Event tidak ditemukan.");

// ===========================================
// MENGAMBIL DAFTAR PESERTA
// ===========================================

// Build Query
$sql = "SELECT p.*, u.nama_lengkap as user_nama,
        (SELECT status FROM absensi_logs WHERE user_id = p.user_id AND kegiatan_id = p.kegiatan_id AND status = 'valid' LIMIT 1) as absensi_status
        FROM pendaftaran_kegiatan p 
        LEFT JOIN users u ON p.user_id = u.id 
        WHERE p.kegiatan_id = $event_id";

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
    <title>Kelola Peserta - <?= htmlspecialchars($event['nama_kegiatan']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Page specific overrides */
        .detail-avatar {
            width: 80px; height: 80px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 2rem;
            background: var(--bg-surface-alt); color: var(--primary);
            margin: 0 auto 1rem; border: 2px solid var(--primary-light);
        }
        .highlight-row {
            animation: highlightFade 3s ease-out forwards;
        }
        @keyframes highlightFade {
            0% { background-color: rgba(255, 193, 7, 0.3); }
            100% { background-color: transparent; }
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-0 animate-fade-in">
            <!-- Premium Header -->
            <div class="admin-header-mesh mb-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="admin-title-sora fw-extrabold mb-1">Kelola Peserta</h1>
                        <p class="mb-0 text-muted">Event: <span class="fw-bold text-primary"><?= htmlspecialchars($event['nama_kegiatan']) ?></span></p>
                    </div>
                    <!-- Modern Back Button -->
                    <a href="index.php" class="btn btn-back-modern">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </a>
                </div>
            </div>

            <!-- Modern Filter Tabs -->
            <div class="px-4 mb-4">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-body p-2 bg-white">
                        <ul class="nav nav-pills nav-fill flex-nowrap overflow-auto hide-scrollbar">
                            <li class="nav-item">
                                <a class="nav-link rounded-3 py-2 px-4 <?= $status_filter == 'all' ? 'active shadow-sm' : 'text-muted' ?>" 
                                   href="?event_id=<?= $event_id ?>&status=all">
                                    <i class="bi bi-grid-fill me-2"></i>Semua
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link rounded-3 py-2 px-4 <?= $status_filter == 'pending' ? 'active shadow-sm' : 'text-muted' ?>" 
                                   href="?event_id=<?= $event_id ?>&status=pending">
                                    <i class="bi bi-hourglass-split me-2"></i>Menunggu
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link rounded-3 py-2 px-4 <?= $status_filter == 'confirmed' ? 'active shadow-sm' : 'text-muted' ?>" 
                                   href="?event_id=<?= $event_id ?>&status=confirmed">
                                    <i class="bi bi-check-circle-fill me-2"></i>Diterima
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link rounded-3 py-2 px-4 <?= $status_filter == 'rejected' ? 'active shadow-sm' : 'text-muted' ?>" 
                                   href="?event_id=<?= $event_id ?>&status=rejected">
                                    <i class="bi bi-x-circle-fill me-2"></i>Ditolak
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- 1. Desktop Table View (Anti-Gravity Style) -->
            <div class="px-3 pb-5 d-none d-md-block">
                <div class="table-responsive" style="overflow: visible;">
                    <table class="table table-anti-gravity mb-0">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Peserta</th>
                                <th>Instansi</th>
                                <th>Tanggal Daftar</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($participants->num_rows > 0): ?>
                                <?php while($p = $participants->fetch_assoc()): $rowNum++; ?>
                                <?php 
                                    $initial = strtoupper(substr($p['nama_lengkap'], 0, 1));
                                ?>
                                <tr class="align-middle <?= ($p['id'] == $highlight_id) ? 'highlight-row' : '' ?>" <?= ($p['id'] == $highlight_id) ? 'id="highlighted"' : '' ?>>
                                    <td class="text-muted fw-bold"><?= $rowNum ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="avatar shadow-sm"><?= $initial ?></div>
                                            <div>
                                                <div class="fw-extrabold text-dark mb-0"><?= htmlspecialchars($p['nama_lengkap']) ?></div>
                                                <div class="small text-muted" style="font-size: 0.75rem;">
                                                    <?= htmlspecialchars($p['email']) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="text-secondary small fw-medium"><?= htmlspecialchars($p['asal_instansi']) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark small mb-0">
                                            <?= date('d/m/y', strtotime($p['created_at'])) ?>
                                        </div>
                                        <div class="text-muted" style="font-size: 0.7rem;"><?= date('H:i', strtotime($p['created_at'])) ?></div>
                                    </td>
                                    <td class="text-center">
                                        <?php if($p['status'] == 'confirmed'): ?>
                                            <span class="status-pill status-pill-confirmed">
                                                <i class="bi bi-check-circle-fill"></i> Diterima
                                            </span>
                                        <?php elseif($p['status'] == 'rejected'): ?>
                                            <span class="status-pill status-pill-rejected">
                                                <i class="bi bi-x-circle-fill"></i> Ditolak
                                            </span>
                                        <?php else: ?>
                                            <span class="status-pill status-pill-pending">
                                                <i class="bi bi-clock-fill"></i> Menunggu
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <div class="d-flex justify-content-center">
                                            <!-- View Detail -->
                                            <button type="button" class="btn-action-round" data-bs-toggle="modal" data-bs-target="#detailModal<?= $p['id'] ?>" title="Lihat Detail">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            
                                            <!-- Approve -->
                                            <?php if($p['status'] != 'confirmed'): ?>
                                            <button type="button" class="btn-action-round btn-action-round-success" onclick="confirmAction('approve', <?= $p['id'] ?>, '<?= htmlspecialchars($p['nama_lengkap']) ?>')" title="Terima">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                            <?php endif; ?>
 
                                            <!-- Reject -->
                                            <?php if($p['status'] != 'rejected'): ?>
                                            <button type="button" class="btn-action-round btn-action-round-danger" onclick="confirmAction('reject', <?= $p['id'] ?>, '<?= htmlspecialchars($p['nama_lengkap']) ?>')" title="Tolak">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                                        <p class="text-muted mt-2 mb-0">Belum ada peserta dengan status ini.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 2. Mobile Card View -->
            <div class="d-md-none px-4">
                <?php 
                $participants->data_seek(0); // Reset pointer for second loop
                if ($participants->num_rows > 0): 
                ?>
                    <?php while($p = $participants->fetch_assoc()): ?>
                    <?php $initial = strtoupper(substr($p['nama_lengkap'], 0, 1)); ?>
                    <div class="card border-0 shadow-sm rounded-4 mb-3 overflow-hidden">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="avatar flex-shrink-0 shadow-sm"><?= $initial ?></div>
                                <div class="overflow-hidden">
                                    <h6 class="fw-extrabold mb-0 text-truncate text-dark"><?= htmlspecialchars($p['nama_lengkap']) ?></h6>
                                    <small class="text-muted d-block text-truncate" style="font-size: 0.75rem;"><?= htmlspecialchars($p['asal_instansi']) ?></small>
                                </div>
                                <div class="ms-auto">
                                    <?php if($p['status'] == 'confirmed'): ?>
                                        <i class="bi bi-check-circle-fill text-success fs-4"></i>
                                    <?php elseif($p['status'] == 'rejected'): ?>
                                        <i class="bi bi-x-circle-fill text-danger fs-4"></i>
                                    <?php else: ?>
                                        <i class="bi bi-clock-fill text-warning fs-4"></i>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center bg-light rounded-3 p-2 mb-3">
                                <div class="small fw-bold text-dark">
                                    <i class="bi bi-calendar3 me-1 text-muted"></i>
                                    <?= date('d M Y', strtotime($p['created_at'])) ?>
                                </div>
                                <div class="small">
                                    <?php if($p['absensi_status'] == 'valid'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2">Hadir</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-2">Belum Hadir</span>
                                    <?php endif; ?>
                                </div>
                            </div>
 
                            <div class="d-grid gap-2 d-flex justify-content-end">
                                <button type="button" class="btn btn-outline-dark btn-sm rounded-pill px-3 flex-grow-1 fw-bold" data-bs-toggle="modal" data-bs-target="#detailModal<?= $p['id'] ?>">
                                    <i class="bi bi-eye me-1"></i> Detail
                                </button>
                                <?php if($p['status'] == 'pending'): ?>
                                    <button type="button" class="btn btn-outline-danger btn-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" onclick="confirmAction('reject', <?= $p['id'] ?>, '<?= htmlspecialchars($p['nama_lengkap']) ?>')">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-success btn-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" onclick="confirmAction('approve', <?= $p['id'] ?>, '<?= htmlspecialchars($p['nama_lengkap']) ?>')">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox text-muted opacity-25" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2 mb-0 fw-medium">Belum ada peserta.</p>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>

<!-- 3. Modals (Generated once, used by both views) -->
<?php 
$participants->data_seek(0); // Reset pointer for third loop
while($p = $participants->fetch_assoc()): 
    $initial = strtoupper(substr($p['nama_lengkap'], 0, 1));
?>
<div class="modal fade" id="detailModal<?= $p['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title admin-title-sora fw-extrabold text-dark">Detail Peserta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Avatar & Name -->
                <div class="text-center mb-4">
                    <div class="detail-avatar shadow-sm mb-3"><?= $initial ?></div>
                    <h5 class="fw-extrabold text-dark mb-2"><?= htmlspecialchars($p['nama_lengkap']) ?></h5>
                    <?php if($p['status'] == 'confirmed'): ?>
                        <span class="status-pill status-pill-confirmed"><i class="bi bi-check-circle-fill"></i>Diterima</span>
                    <?php elseif($p['status'] == 'rejected'): ?>
                        <span class="status-pill status-pill-rejected"><i class="bi bi-x-circle-fill"></i>Ditolak</span>
                    <?php else: ?>
                        <span class="status-pill status-pill-pending"><i class="bi bi-clock-fill"></i>Menunggu</span>
                    <?php endif; ?>
                </div>
                
                <hr class="my-3">
                
                <!-- Data Pribadi -->
                <h6 class="fw-semibold mb-3" style="color: var(--primary-orange);"><i class="bi bi-person me-2"></i>Data Pribadi</h6>
                <div class="detail-grid mb-4">
                    <div class="detail-item">
                        <label><i class="bi bi-envelope me-1"></i>Email</label>
                        <span><?= htmlspecialchars($p['email']) ?></span>
                    </div>
                    <div class="detail-item">
                        <label><i class="bi bi-telephone me-1"></i>Telepon</label>
                        <span><?= htmlspecialchars($p['no_telepon']) ?></span>
                    </div>
                    <div class="detail-item">
                        <label><i class="bi bi-building me-1"></i>Instansi</label>
                        <span><?= htmlspecialchars($p['asal_instansi']) ?></span>
                    </div>
                    <div class="detail-item">
                        <label><i class="bi bi-calendar-event me-1"></i>Tanggal Daftar</label>
                        <span><?= date('d M Y, H:i', strtotime($p['created_at'])) ?></span>
                    </div>
                </div>
                
                <!-- Status & Pembayaran -->
                <h6 class="fw-semibold mb-3" style="color: var(--primary-orange);"><i class="bi bi-credit-card me-2"></i>Status & Pembayaran</h6>
                <div class="detail-grid mb-4">
                    <div class="detail-item">
                        <label><i class="bi bi-clipboard-check me-1"></i>Status Pendaftaran</label>
                        <span>
                            <?php if($p['status'] == 'confirmed'): ?>
                                <span class="status-badge status-confirmed">Diterima</span>
                            <?php elseif($p['status'] == 'rejected'): ?>
                                <span class="status-badge status-rejected">Ditolak</span>
                            <?php else: ?>
                                <span class="status-badge status-pending">Menunggu</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="detail-item">
                        <label><i class="bi bi-geo-alt me-1"></i>Status Absensi</label>
                        <span>
                            <?php if($p['absensi_status'] == 'valid'): ?>
                                <span class="status-badge status-confirmed">Hadir</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Belum Hadir</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="detail-item">
                        <label><i class="bi bi-cash me-1"></i>Status Pembayaran</label>
                        <span>
                            <?php if($p['status_pembayaran'] == 'verified'): ?>
                                <span class="status-badge status-confirmed">Lunas</span>
                            <?php elseif($p['status_pembayaran'] == 'pending'): ?>
                                <span class="status-badge status-pending">Menunggu</span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><?= $p['status_pembayaran'] ?: 'Gratis' ?></span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
                
                <!-- Dokumen -->
                <h6 class="fw-semibold mb-3" style="color: var(--primary-orange);"><i class="bi bi-file-earmark me-2"></i>Dokumen</h6>
                <div class="row g-3">
                    <!-- KTM -->
                    <div class="col-6">
                        <div class="border rounded-3 p-3 text-center h-100">
                            <label class="d-block small text-muted mb-2"><i class="bi bi-credit-card-2-front me-1"></i>KTM</label>
                            <?php if (!empty($p['kartu_mahasiswa_path'])): ?>
                                <?php $ktmPath = BASE_URL . $p['kartu_mahasiswa_path']; ?>
                                <a href="<?= $ktmPath ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i>Lihat
                                </a>
                            <?php else: ?>
                                <span class="text-muted small">Tidak ada</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <!-- Bukti Bayar -->
                    <div class="col-6">
                        <div class="border rounded-3 p-3 text-center h-100">
                            <label class="d-block small text-muted mb-2"><i class="bi bi-receipt me-1"></i>Bukti Bayar</label>
                            <?php if (!empty($p['bukti_bayar_path'])): ?>
                                <?php $payPath = BASE_URL . $p['bukti_bayar_path']; ?>
                                <a href="<?= $payPath ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i>Lihat
                                </a>
                            <?php else: ?>
                                <span class="text-muted small">Tidak ada</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                <?php if($p['status'] == 'pending'): ?>
                <button type="button" class="btn btn-danger rounded-pill px-4" onclick="confirmAction('reject', <?= $p['id'] ?>, '<?= htmlspecialchars($p['nama_lengkap']) ?>')">
                    <i class="bi bi-x-lg me-1"></i>Tolak
                </button>
                <button type="button" class="btn btn-success rounded-pill px-4" onclick="confirmAction('approve', <?= $p['id'] ?>, '<?= htmlspecialchars($p['nama_lengkap']) ?>')">
                    <i class="bi bi-check-lg me-1"></i>Terima
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endwhile; ?>

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Confirm Modal -->
<div class="modal fade" id="confirmModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body text-center p-4">
                <div id="confirmIcon" class="mb-3" style="font-size: 3rem;"></div>
                <h5 class="fw-bold mb-2" id="confirmTitle"></h5>
                <p class="text-muted small mb-4" id="confirmMessage"></p>
                <form id="confirmForm" method="POST" action="update_status.php">
                    <input type="hidden" name="id" id="confirmId">
                    <input type="hidden" name="event_id" value="<?= $event_id ?>">
                    <input type="hidden" name="status" id="confirmStatus">
                    <div class="d-flex gap-2 justify-content-center">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn rounded-pill px-4" id="confirmBtn"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Initialize tooltips
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
    new bootstrap.Tooltip(el);
});

// Confirm Action
function confirmAction(action, id, name) {
    const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
    const icon = document.getElementById('confirmIcon');
    const title = document.getElementById('confirmTitle');
    const message = document.getElementById('confirmMessage');
    const btn = document.getElementById('confirmBtn');
    
    document.getElementById('confirmId').value = id;
    
    if (action === 'approve') {
        icon.innerHTML = '<i class="bi bi-check-circle text-success"></i>';
        title.textContent = 'Terima Peserta?';
        message.textContent = `Anda akan menerima ${name} sebagai peserta.`;
        btn.className = 'btn btn-success rounded-pill px-4';
        btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Terima';
        document.getElementById('confirmStatus').value = 'confirmed';
    } else {
        icon.innerHTML = '<i class="bi bi-x-circle text-danger"></i>';
        title.textContent = 'Tolak Peserta?';
        message.textContent = `Yakin ingin menolak ${name}?`;
        btn.className = 'btn btn-danger rounded-pill px-4';
        btn.innerHTML = '<i class="bi bi-x-lg me-1"></i>Tolak';
        document.getElementById('confirmStatus').value = 'rejected';
    }
    
    modal.show();
}

// Show toast on success
<?php if(isset($_GET['success'])): ?>
showToast('<?= $_GET['success'] == 'confirmed' ? 'Peserta berhasil diterima!' : 'Peserta telah ditolak.' ?>', '<?= $_GET['success'] == 'confirmed' ? 'success' : 'error' ?>');
<?php endif; ?>

function showToast(message, type) {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `custom-toast toast-${type}`;
    toast.innerHTML = `
        <i class="bi ${type === 'success' ? 'bi-check-circle-fill' : 'bi-x-circle-fill'} toast-icon" style="font-size: 1.25rem;"></i>
        <span>${message}</span>
    `;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

// Auto-open modal if p_id is in URL (contextual navigation from notifications)
<?php if(isset($_GET['p_id']) && is_numeric($_GET['p_id'])): ?>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-scroll to highlighted row
    const highlightedRow = document.getElementById('highlighted');
    if (highlightedRow) {
        highlightedRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    // Auto-open modal
    const targetModal = document.getElementById('detailModal<?= (int)$_GET['p_id'] ?>');
    if (targetModal) {
        // Move to body to prevent z-index/backdrop issues
        document.body.appendChild(targetModal);
        const modal = new bootstrap.Modal(targetModal);
        modal.show();
    }
});
<?php endif; ?>
</script>
</body>
</html>
