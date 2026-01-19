<?php
/**
 * ============================================================================
 * ADMIN DASHBOARD
 * ============================================================================
 * 
 * Halaman utama untuk administrator.
 * Menampilkan ringkasan statistik sistem, pendaftar terbaru, pesan masuk,
 * dan akses cepat ke fitur-fitur pengelolaan.
 * 
 * Fitur:
 * - Kartu statistik: Total event, event mendatang, absensi, dan anggota
 * - Widget pendaftar terbaru dengan status pendaftaran
 * - Widget pesan masuk dari formulir rahasia
 * - Event-event terdekat dengan tombol buka absensi
 * 
 * AKSES: Hanya untuk pengguna dengan role 'admin'
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../config/db_config.php';
require_once __DIR__ . '/../config/auth.php';

// Wajib login dan harus memiliki role admin
requireAuth();
requireRole('admin');

// ===========================================
// MENGHITUNG STATISTIK DASHBOARD
// ===========================================

// Total event yang aktif (tidak dihapus)
$totalEvents = $conn->query("SELECT COUNT(*) as c FROM kegiatan WHERE deleted_at IS NULL")->fetch_assoc()['c'];

// Event yang akan datang (tanggal >= hari ini)
$upcomingEvents = $conn->query("SELECT COUNT(*) as c FROM kegiatan WHERE deleted_at IS NULL AND tanggal >= CURDATE()")->fetch_assoc()['c'];

// Total absensi yang valid (hadir)
$totalAbsensi = $conn->query("SELECT COUNT(*) as c FROM absensi_logs WHERE status = 'valid'")->fetch_assoc()['c'];

// Total anggota organisasi
$totalMembers = $conn->query("SELECT COUNT(*) as c FROM department_members")->fetch_assoc()['c'];

// Total pesan masuk dari formulir kontak/rahasia
$unreadMessages = $conn->query("SELECT COUNT(*) as c FROM messages")->fetch_assoc()['c'];

// ===========================================
// MENGAMBIL PESAN TERBARU (Untuk Widget)
// ===========================================
$recentMessages = $conn->query("SELECT * FROM messages ORDER BY created_at DESC LIMIT 3");

// ===========================================
// MENGAMBIL PENDAFTAR TERBARU (Untuk Widget)
// ===========================================
$recentRegistrants = $conn->query("
    SELECT p.id, p.kegiatan_id, p.nama_lengkap as nama, k.nama_kegiatan, p.created_at, p.status, u.foto 
    FROM pendaftaran_kegiatan p 
    JOIN kegiatan k ON p.kegiatan_id = k.id 
    LEFT JOIN users u ON p.user_id = u.id
    WHERE k.deleted_at IS NULL
    ORDER BY p.created_at DESC 
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">

</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-0">
            
            <div class="admin-header-mesh mb-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <button class="btn btn-link text-dark d-md-none p-0 text-decoration-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                            <i class="bi bi-list fs-1"></i>
                        </button>
                        <div>
                            <h2 class="admin-title-sora fw-bold mb-1 text-dark">Dashboard</h2>
                            <p class="mb-0 text-secondary fw-medium">Ringkasan & Aktivitas HIMA TEKINFO</p>
                        </div>
                    </div>
                    
                    <div class="d-flex align-items-center gap-3">
                        <!-- Date Badge -->
                        <div class="d-flex align-items-center gap-2 text-secondary bg-white px-4 py-2 rounded-pill border shadow-sm">
                            <i class="bi bi-calendar3 text-orange"></i>
                            <span class="fw-bold"><?= date('d F Y') ?></span>
                        </div>
                        
                        
                        <!-- Profile -->
                        <div class="dropdown">
                            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle-no-caret ps-2" data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="text-end me-2 d-none d-lg-block">
                                    <h6 class="mb-0 fw-bold text-dark small"><?= $_SESSION['nama_lengkap'] ?></h6>
                                    <p class="mb-0 text-muted" style="font-size: 0.7rem; font-weight: 500;">Administrator</p>
                                </div>
                                <?php 
                                    $adminPhoto = (!empty($_SESSION['foto']) && file_exists(__DIR__ . '/../assets/uploads/avatars/' . $_SESSION['foto'])) 
                                                  ? BASE_URL . 'assets/uploads/avatars/' . $_SESSION['foto'] 
                                                  : BASE_URL . 'assets/images/hmjnobg.png';
                                ?>
                                <img src="<?= $adminPhoto ?>" width="42" height="42" class="rounded-circle border-2 border-white object-fit-cover shadow-sm bg-white hover-lift">
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 mt-3 animate-fade-in py-2" style="min-width: 220px;">
                                <li class="px-4 py-3 border-bottom mb-2 bg-light bg-opacity-50">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="flex-shrink-0">
                                            <img src="<?= $adminPhoto ?>" width="40" height="40" class="rounded-circle border object-fit-cover">
                                        </div>
                                        <div class="flex-grow-1 overflow-hidden">
                                            <h6 class="mb-0 fw-bold text-dark text-truncate small"><?= $_SESSION['nama_lengkap'] ?></h6>
                                            <small class="text-secondary"><?= $_SESSION['username'] ?></small>
                                        </div>
                                    </div>
                                </li>
                                <li><a class="dropdown-item py-2 px-4 d-flex align-items-center gap-2" href="<?= BASE_URL ?>admin/profile.php">
                                    <i class="bi bi-person-circle text-primary"></i>
                                    <span>Pengaturan Profil</span>
                                </a></li>
                                <li><hr class="dropdown-divider opacity-50"></li>
                                <li><a class="dropdown-item py-2 px-4 d-flex align-items-center gap-2 text-danger fw-bold" href="<?= BASE_URL ?>admin/logout.php">
                                    <i class="bi bi-box-arrow-left"></i>
                                    <span>Logout</span>
                                </a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-4">
                <!-- Stats Cards -->
                <!-- Stats Cards -->
                <div class="row g-4 mb-5">
                    <!-- Events -->
                    <div class="col-6 col-xl-3">
                        <a href="events/index.php" class="text-decoration-none">
                            <div class="stat-card-enhanced">
                                <div class="card-body p-4">
                                    <div class="d-flex justify-content-between align-items-start mb-4">
                                        <div class="icon-box-gradient">
                                            <i class="bi bi-calendar-event"></i>
                                        </div>
                                        <div class="dropdown">
                                            <i class="bi bi-three-dots text-muted opacity-50"></i>
                                        </div>
                                    </div>
                                    <h3 class="stat-number"><?= $totalEvents ?></h3>
                                    <span class="stat-label">Total Event</span>
                                </div>
                            </div>
                        </a>
                    </div>
                    <!-- Upcoming -->
                    <div class="col-6 col-xl-3">
                        <a href="events/index.php?filter=upcoming" class="text-decoration-none">
                            <div class="stat-card-enhanced">
                                <div class="card-body p-4">
                                    <div class="d-flex justify-content-between align-items-start mb-4">
                                        <div class="icon-box-gradient">
                                            <i class="bi bi-hourglass-split"></i>
                                        </div>
                                        <span class="badge bg-warning bg-opacity-10 text-warning rounded-pill">Soon</span>
                                    </div>
                                    <h3 class="stat-number"><?= $upcomingEvents ?></h3>
                                    <span class="stat-label">Mendatang</span>
                                </div>
                            </div>
                        </a>
                    </div>
                    <!-- Attendance -->
                    <div class="col-6 col-xl-3">
                        <a href="attendance/index.php" class="text-decoration-none">
                            <div class="stat-card-enhanced">
                                <div class="card-body p-4">
                                    <div class="d-flex justify-content-between align-items-start mb-4">
                                        <div class="icon-box-gradient">
                                            <i class="bi bi-qr-code-scan"></i>
                                        </div>
                                    </div>
                                    <h3 class="stat-number"><?= $totalAbsensi ?></h3>
                                    <span class="stat-label">Absensi Valid</span>
                                </div>
                            </div>
                        </a>
                    </div>
                    <!-- Members -->
                    <div class="col-6 col-xl-3">
                        <a href="organization/index.php" class="text-decoration-none">
                            <div class="stat-card-enhanced">
                                <div class="card-body p-4">
                                    <div class="d-flex justify-content-between align-items-start mb-4">
                                        <div class="icon-box-gradient">
                                            <i class="bi bi-people"></i>
                                        </div>
                                    </div>
                                    <h3 class="stat-number"><?= $totalMembers ?></h3>
                                    <span class="stat-label">Anggota</span>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="mb-5">
                    <h6 class="fw-bold mb-3 small text-uppercase text-muted ls-1">Tindakan Cepat</h6>
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <!-- Primary Action: Absensi -->
                        <a href="attendance/create_session.php" class="btn btn-primary-hima d-flex align-items-center gap-2">
                            <i class="bi bi-qr-code"></i> <span>Buka Absensi</span>
                        </a>
                        
                        <!-- Secondary Actions -->
                        <a href="events/create.php" class="btn btn-white border rounded-pill px-4 py-2 fw-medium text-dark bg-white d-flex align-items-center hover-lift">
                            <i class="bi bi-plus-circle me-2 text-secondary"></i>Tambah Event
                        </a>
                        <a href="documentation/index.php" class="btn btn-white border rounded-pill px-4 py-2 fw-medium text-dark bg-white d-flex align-items-center hover-lift">
                            <i class="bi bi-images me-2 text-secondary"></i>Dokumentasi
                        </a>
 
                         <a href="messages/index.php" class="btn btn-light rounded-circle border d-flex align-items-center justify-content-center position-relative hover-lift" style="width: 42px; height: 42px;" data-bs-toggle="tooltip" title="Kotak Pesan">
                            <i class="bi bi-chat-quote text-secondary"></i>
                        </a>
                    </div>
                </div>



                <!-- Widget Row: Pendaftar Terbaru + Pesan Masuk -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-8">
                        <div class="widget-card bg-white h-100">
                            <div class="card-header bg-white border-0 py-3">
                                <h5 class="fw-bold mb-0">Pendaftar Terbaru</h5>
                            </div>
                            <div class="card-body p-0"> <!-- p-0 for list group -->
                                <?php if ($recentRegistrants && $recentRegistrants->num_rows > 0): ?>
                                    <ul class="list-group list-group-flush">
                                        <?php while($reg = $recentRegistrants->fetch_assoc()): ?>
                                            <?php 
                                                // Status Logic
                                                $statusColor = 'warning';
                                                $statusText = 'Pending';
                                                if ($reg['status'] === 'confirmed') { $statusColor = 'success'; $statusText = 'Diterima'; }
                                                elseif ($reg['status'] === 'rejected') { $statusColor = 'danger'; $statusText = 'Ditolak'; }

                                                // Avatar
                                                $photoPath = (!empty($reg['foto']) && file_exists(__DIR__ . '/../assets/uploads/avatars/' . $reg['foto'])) 
                                                            ? 'assets/uploads/avatars/' . $reg['foto'] 
                                                            : null;
                                            ?>
                                            <li class="list-group-item d-flex align-items-center justify-content-between p-3 border-0 border-bottom list-item-hover">
                                                <div class="d-flex align-items-center gap-3">
                                                    <!-- Avatar -->
                                                    <div class="flex-shrink-0">
                                                        <?php if ($photoPath): ?>
                                                            <img src="<?= BASE_URL . $photoPath ?>" class="rounded-circle object-fit-cover shadow-sm bg-light" style="width: 42px; height: 42px;">
                                                        <?php else: ?>
                                                            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold bg-light text-secondary border" 
                                                                 style="width: 42px; height: 42px; font-size: 1rem;">
                                                                <?= strtoupper(substr($reg['nama'], 0, 1)) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <!-- Info -->
                                                    <div>
                                                        <h6 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($reg['nama']) ?></h6>
                                                        <small class="text-secondary"><?= htmlspecialchars($reg['nama_kegiatan']) ?></small>
                                                    </div>
                                                </div>

                                                <!-- Status & Action -->
                                                <div class="d-flex align-items-center gap-3">
                                                    <span class="badge bg-<?= $statusColor ?> bg-opacity-10 text-<?= $statusColor ?> rounded-pill px-3 py-2 fw-bold" style="font-size: 0.7rem;">
                                                        <?= $statusText ?>
                                                    </span>
                                                    <a href="peserta/detail.php?event_id=<?= $reg['kegiatan_id'] ?>&p_id=<?= $reg['id'] ?>" class="btn btn-light btn-sm rounded-circle d-flex align-items-center justify-content-center text-secondary border" style="width: 32px; height: 32px;" title="Lihat Detail">
                                                        <i class="bi bi-chevron-right"></i>
                                                    </a>
                                                </div>
                                            </li>
                                        <?php endwhile; ?>
                                    </ul>
                                <?php else: ?>
                                    <div class="p-4 text-center text-muted">
                                        <i class="bi bi-inbox fs-4 d-block mb-2 opacity-50"></i>
                                        Belum ada pendaftar.
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer bg-white border-0 text-center py-3">
                                <a href="peserta/semua.php" class="text-decoration-none small fw-bold text-warning">Lihat Semua Data</a>
                            </div>
                        </div>
                    </div>

                    <!-- Widget Pesan Masuk -->
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                                <h5 class="fw-bold mb-0">Pesan Masuk</h5>
                                <?php if($unreadMessages > 0): ?>
                                    <span class="badge bg-primary rounded-pill"><?= $unreadMessages ?> Baru</span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body p-0">
                                <?php if ($recentMessages && $recentMessages->num_rows > 0): ?>
                                    <ul class="list-group list-group-flush">
                                        <?php while($msg = $recentMessages->fetch_assoc()): ?>
                                        <li class="list-group-item p-3 border-0 border-bottom list-item-hover">
                                            <a href="messages/index.php" class="text-decoration-none d-flex align-items-center gap-3">
                                                <div class="flex-shrink-0">
                                                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                        <i class="bi bi-envelope-fill text-primary"></i>
                                                    </div>
                                                </div>
                                                <div class="flex-grow-1" style="min-width: 0;">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <h6 class="fw-bold text-dark mb-0 bg-transparent">Pengirim Rahasia</h6>
                                                        <small class="text-muted" style="font-size: 0.75rem;"><?= date('H:i', strtotime($msg['created_at'])) ?></small>
                                                    </div>
                                                    <p class="text-secondary small text-truncate mb-0">
                                                        <?= htmlspecialchars($msg['message']) ?>
                                                    </p>
                                                </div>
                                                <i class="bi bi-chevron-right text-muted small"></i>
                                            </a>
                                        </li>
                                        <?php endwhile; ?>
                                    </ul>
                                <?php else: ?>
                                    <div class="d-flex flex-column align-items-center justify-content-center h-100 py-5">
                                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                            <i class="bi bi-chat-square-text text-muted opacity-50 fs-3"></i>
                                        </div>
                                        <p class="text-muted mb-0">Belum ada pesan masuk.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer bg-white border-0 text-center py-3">
                                <a href="messages/index.php" class="btn btn-link text-decoration-none btn-sm fw-bold">Lihat Semua Pesan</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- JAVASCRIPT FOR REAL-TIME UPDATES -->
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const listContainer = document.querySelector('.list-group'); // Target the list
                    
                    function updateRecentRegistrants() {
                        fetch('api/get_recent_registrants.php')
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    if (data.data.length > 0) {
                                        let html = '';
                                        data.data.forEach(reg => {
                                            // Handle status badge
                                            let statusBadge = '';
                                            if (reg.status === 'confirmed') {
                                                statusBadge = '<span class="badge bg-success bg-opacity-10 text-success rounded-pill ms-auto" style="font-size: 0.65rem;">Diterima</span>';
                                            } else if (reg.status === 'rejected') {
                                                statusBadge = '<span class="badge bg-danger bg-opacity-10 text-danger rounded-pill ms-auto" style="font-size: 0.65rem;">Ditolak</span>';
                                            } else {
                                                statusBadge = '<span class="badge bg-warning bg-opacity-10 text-warning rounded-pill ms-auto" style="font-size: 0.65rem;">Pending</span>';
                                            }

                                            // Handle Avatar
                                            let avatarHtml = '';
                                            if (reg.foto_path) {
                                                avatarHtml = `<img src="<?= BASE_URL ?>${reg.foto_path}" class="rounded-circle object-fit-cover shadow-sm" style="width: 40px; height: 40px;">`;
                                            } else {
                                                avatarHtml = `
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-sm" 
                                                         style="width: 40px; height: 40px; background: linear-gradient(135deg, #F97316 0%, #FB923C 100%); font-size: 0.9rem;">
                                                        ${reg.initial}
                                                    </div>`;
                                            }

                                            // Determine Detail Link (Direct Context)
                                            let detailLink = `peserta/detail.php?event_id=${reg.kegiatan_id}&p_id=${reg.id}`;

                                            html += `
                                            <li class="list-group-item d-flex align-items-center py-3 px-4 border-0 border-bottom animate-fade-in" id="reg-${reg.id}">
                                                <div class="me-3 position-relative">
                                                    ${avatarHtml}
                                                </div>
                                                <div class="flex-grow-1" style="min-width: 0;">
                                                    <div class="d-flex align-items-center">
                                                        <h6 class="fw-bold mb-0 text-truncate me-2">${reg.nama}</h6>
                                                    </div>
                                                    <small class="text-secondary text-truncate d-block mb-1">
                                                        ${reg.nama_kegiatan}
                                                    </small>
                                                    <div class="d-flex align-items-center">
                                                        <small class="text-muted" style="font-size: 0.7rem;">
                                                            <i class="bi bi-clock me-1"></i>${reg.formatted_date}
                                                        </small>
                                                        ${statusBadge}
                                                    </div>
                                                </div>
                                                
                                                <a href="${detailLink}" class="btn btn-sm btn-light rounded-circle shadow-sm ms-3 d-flex align-items-center justify-content-center" 
                                                   style="width: 32px; height: 32px; min-width: 32px; color: #9ca3af;" 
                                                   title="Lihat Detail">
                                                    <i class="bi bi-chevron-right" style="font-size: 0.8rem;"></i>
                                                </a>
                                            </li>
                                            `;
                                        });
                                        if(listContainer) listContainer.innerHTML = html;
                                        
                                        // Re-initialize tooltips
                                        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
                                        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                                          return new bootstrap.Tooltip(tooltipTriggerEl)
                                        })
                                    } else {
                                        if(listContainer) listContainer.innerHTML = '<div class="p-4 text-center text-muted"><i class="bi bi-inbox fs-4 d-block mb-2 opacity-50"></i>Belum ada pendaftar.</div>';
                                    }
                                }
                            })
                            .catch(error => console.error('Error fetching data:', error));
                    }

                    // Poll every 30 seconds
                    setInterval(updateRecentRegistrants, 30000);
                    // Initial call
                    updateRecentRegistrants();
                });


                function updateStatus(id, status) {
                    if(!confirm('Apakah Anda yakin ingin ' + (status === 'confirmed' ? 'menerima' : 'menolak') + ' pendaftar ini?')) return;

                    fetch('api/update_registration_status.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            id: id,
                            status: status
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload(); 
                        } else {
                            alert('Gagal: ' + data.message);
                        }
                    })
                    .catch((error) => {
                        console.error('Error:', error);
                        alert('Terjadi kesalahan sistem.');
                    });
                }
                </script>

                <!-- Recent Events & Docs -->
                <div class="row g-4 mb-5">
                    <div class="col-lg-12">
                         <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-white border-0 py-3">
                                <h5 class="fw-bold mb-0">Event Terdekat</h5>
                            </div>
                            <div class="card-body">
                                <?php 
                                $nextEvents = $conn->query("SELECT * FROM kegiatan WHERE deleted_at IS NULL AND tanggal >= CURDATE() ORDER BY tanggal ASC LIMIT 3");
                                if ($nextEvents->num_rows > 0): 
                                ?>
                                    <ul class="list-group list-group-flush">
                                    <?php while($ev = $nextEvents->fetch_assoc()): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 border-0 border-bottom">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="p-3 rounded-3 bg-orange-soft">
                                                    <i class="bi bi-calendar-event fs-4"></i>
                                                </div>
                                                <div>
                                                    <h6 class="fw-bold mb-1"><?= htmlspecialchars($ev['nama_kegiatan']) ?></h6>
                                                    <small class="text-secondary"><i class="bi bi-clock me-1"></i> <?= $ev['tanggal'] ?> | <?= $ev['waktu'] ?></small>
                                                </div>
                                            </div>
                                            <a href="attendance/index.php" class="btn btn-sm btn-primary rounded-pill px-4">
                                                Buka Absensi
                                            </a>
                                        </li>
                                    <?php endwhile; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="text-muted text-center py-3">Tidak ada event mendatang.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
