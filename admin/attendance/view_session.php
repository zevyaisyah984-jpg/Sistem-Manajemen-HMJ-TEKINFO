<?php
/**
 * ============================================================================
 * ADMIN: MONITOR SESI ABSENSI
 * ============================================================================
 * 
 * Halaman untuk memantau sesi absensi secara real-time.
 * Fitur:
 * - Menampilkan QR Code yang bisa di-scan peserta
 * - Daftar peserta yang sudah absen
 * - Informasi jarak dan status lokasi setiap peserta
 * - Verifikasi kehadiran (Approve/Reject)
 * - Info waktu validasi dan radius
 * 
 * Parameter URL: id (ID sesi absensi)
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login dan harus role admin
requireAuth();
requireRole('admin');

// Mengambil ID sesi dari URL
$id = $_GET['id'] ?? 0;

// ===========================================
// MENGAMBIL DETAIL SESI ABSENSI
// ===========================================
$stmt = $conn->prepare("
    SELECT s.*, k.nama_kegiatan 
    FROM absensi_sesi s 
    JOIN kegiatan k ON s.kegiatan_id = k.id 
    WHERE s.id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$sesi = $stmt->get_result()->fetch_assoc();

// Jika sesi tidak ditemukan
if (!$sesi) die("Sesi tidak ditemukan");

// ===========================================
// MENGAMBIL DAFTAR PESERTA YANG SUDAH ABSEN
// ===========================================
$logs = $conn->query("
    SELECT l.*, u.nama_lengkap 
    FROM absensi_logs l 
    JOIN users u ON l.user_id = u.id 
    WHERE l.sesi_id = $id 
    ORDER BY l.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Absensi - <?= htmlspecialchars($sesi['nama_kegiatan']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        .attendee-img { width: 50px; height: 50px; object-fit: cover; border-radius: 50%; }
        .live-badge { animation: pulse 2s infinite; }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }
    </style>
</head>
<body class="bg-light">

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
                            <span class="text-muted small fw-medium">Kembali ke Daftar Sesi</span>
                        </div>
                        <h1 class="admin-title-sora fw-bold mb-1 text-dark">Monitor Absensi</h1>
                        <p class="text-secondary mb-0 fw-medium">Sesi: <span class="fw-bold text-primary"><?= htmlspecialchars($sesi['nama_kegiatan']) ?></span></p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn btn-outline-dark hover-lift shadow-sm d-flex align-items-center gap-2" onclick="window.print()" style="border-radius: 12px; padding: 10px 20px;">
                            <i class="bi bi-printer"></i>
                            <span class="fw-bold small">Cetak Laporan</span>
                        </button>
                        <button class="btn btn-primary-custom hover-lift shadow-sm d-flex align-items-center gap-2" onclick="location.reload()" style="padding: 10px 24px;">
                            <i class="bi bi-arrow-clockwise"></i>
                            <span class="fw-bold small">Refresh Data</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="px-4 pb-5">

            <div class="row g-4">
                <!-- Left: QR Code Display -->
                <div class="col-lg-4">
                    <div class="card-modern-table shadow-sm text-center h-100">
                        <div class="card-body p-4 d-flex flex-column justify-content-center align-items-center">
                            <h5 class="fw-bold text-secondary mb-4">SCAN FOR ATTENDANCE</h5>
                            
                            <div class="p-3 bg-white border rounded mb-4" style="box-shadow: 0 0 20px rgba(0,0,0,0.05);">
                                <div id="qrcode"></div>
                            </div>
                            
                            <div class="alert alert-warning border-0 small w-100">
                                <i class="bi bi-clock-history me-2"></i> Berlaku hingga: <br>
                                <strong><?= date('d M Y H:i', strtotime($sesi['valid_until'])) ?></strong>
                            </div>

                            <div class="mt-auto pt-3 border-top w-100">
                                <small class="text-muted d-block">Validation Radius</small>
                                <span class="fw-bold fs-5"><?= $sesi['radius_meter'] ?> Meter</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Attendee List -->
                <div class="col-lg-8">
                    <div class="card-modern-table shadow-sm h-100">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold mb-0">Peserta Hadir <span class="badge bg-success live-badge ms-2"><?= $logs->num_rows ?></span></h5>
                            <input type="text" class="form-control form-control-sm w-auto" placeholder="Cari nama...">
                        </div>
                        <div class="card-body p-0 overflow-auto" style="max-height: 600px;">
                            <div class="table-responsive-mobile">
                                <table class="table table-admin mb-0 align-middle">
                                <thead class="bg-light sticky-top">
                                    <tr>
                                        <th class="px-4 py-3">Peserta</th>
                                        <th>Waktu</th>
                                        <th>Jarak</th>
                                        <th>Status Lokasi</th>
                                        <th>Verifikasi</th>
                                        <th>Foto</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($logs->num_rows > 0): ?>
                                        <?php while($log = $logs->fetch_assoc()): ?>
                                            <tr id="row-<?= $log['id'] ?>">
                                                <td class="px-4">
                                                    <div class="fw-bold"><?= htmlspecialchars($log['nama_lengkap']) ?></div>
                                                </td>
                                                <td><?= date('H:i:s', strtotime($log['created_at'])) ?></td>
                                                <td>
                                                    <?php if ($log['distance_meter'] <= $sesi['radius_meter']): ?>
                                                        <span class="text-success small fw-bold"><i class="bi bi-geo-alt-fill"></i> <?= number_format($log['distance_meter'], 0) ?>m</span>
                                                    <?php else: ?>
                                                        <span class="text-danger small fw-bold"><i class="bi bi-exclamation-circle-fill"></i> <?= number_format($log['distance_meter'], 0) ?>m</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($log['status'] == 'valid'): ?>
                                                        <span class="badge bg-success rounded-pill">Valid</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger rounded-pill">Rejected</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="verify-status-<?= $log['id'] ?>">
                                                    <?php if ($log['is_verified'] == 1): ?>
                                                        <span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> Approved</span>
                                                    <?php elseif (isset($log['is_verified']) && $log['is_verified'] == 0 && $log['verified_by']): ?>
                                                        <span class="badge bg-danger"><i class="bi bi-x-circle-fill"></i> Rejected</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning"><i class="bi bi-clock-fill"></i> Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="<?= BASE_URL ?><?= $log['photo_path'] ?>" target="_blank">
                                                        <img src="<?= BASE_URL ?><?= $log['photo_path'] ?>" class="attendee-img border" alt="Proof">
                                                    </a>
                                                </td>
                                                <td class="action-buttons-<?= $log['id'] ?>">
                                                    <?php if (!isset($log['is_verified']) || ($log['is_verified'] == 0 && !$log['verified_by'])): ?>
                                                        <button class="btn btn-sm btn-success" onclick="verifyAttendance(<?= $log['id'] ?>, 'approve')" title="Approve">
                                                            <i class="bi bi-check-lg"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" onclick="verifyAttendance(<?= $log['id'] ?>, 'reject')" title="Reject">
                                                            <i class="bi bi-x-lg"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <small class="text-muted">-</small>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-5 text-muted">Belum ada peserta yang absen.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    // Generate QR Code
    // The URL points to the USER side attendance page with token
    var token = "<?= $sesi['token'] ?>";
    var url = "http://" + window.location.host + "<?= BASE_URL ?>pages/absen/index.php?token=" + token;
    
    new QRCode(document.getElementById("qrcode"), {
        text: url,
        width: 200,
        height: 200,
        colorDark : "#000000",
        colorLight : "#ffffff",
        correctLevel : QRCode.CorrectLevel.H
    });

    // Verify Attendance Function
    function verifyAttendance(logId, action) {
        if (!confirm(`Yakin ${action === 'approve' ? 'APPROVE' : 'REJECT'} kehadiran ini?`)) {
            return;
        }

        fetch('verify.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `log_id=${logId}&action=${action}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Update status badge
                const statusCell = document.querySelector(`.verify-status-${logId}`);
                if (action === 'approve') {
                    statusCell.innerHTML = '<span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> Approved</span>';
                } else {
                    statusCell.innerHTML = '<span class="badge bg-danger"><i class="bi bi-x-circle-fill"></i> Rejected</span>';
                }
                
                // Remove action buttons
                const actionCell = document.querySelector(`.action-buttons-${logId}`);
                actionCell.innerHTML = '<small class="text-muted">-</small>';
                
                alert(data.message);
            } else {
                alert('Error: ' + data.error);
            }
        })
        .catch(err => alert('Network error: ' + err));
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
