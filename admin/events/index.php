<?php
/**
 * ============================================================================
 * ADMIN: DAFTAR EVENT
 * ============================================================================
 * 
 * Halaman untuk melihat dan mengelola semua kegiatan/event.
 * Fitur:
 * - Menampilkan semua event yang tidak dihapus (soft delete)
 * - Status event: Mendatang, Sedang Berlangsung, Selesai
 * - Aksi: Edit, Hapus, Buat Sesi Absensi
 * 
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login dan harus role admin
requireAuth();
requireRole('admin');

// ===========================================
// MENGAMBIL SEMUA EVENT
// ===========================================
// Diurutkan berdasarkan tanggal terbaru
$events = $conn->query("SELECT * FROM kegiatan WHERE deleted_at IS NULL ORDER BY tanggal DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Event - Admin HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-0">
            <!-- Enhanced Header -->
            <div class="admin-header-mesh mb-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h1 class="admin-title-sora fw-bold mb-1">Manajemen Event</h1>
                        <p class="mb-0 text-muted">Kelola dan pantau seluruh agenda kegiatan HIMA TI</p>
                    </div>
                    <!-- Action Button Desktop -->
                    <div class="d-none d-md-block">
                        <a href="create.php" class="btn btn-primary-hima">
                            <i class="bi bi-plus-lg"></i> Tambah Event Baru
                        </a>
                    </div>
                    <!-- Hamburger for Mobile -->
                    <div class="d-md-none position-absolute top-0 end-0 m-4">
                        <button class="btn btn-link text-dark p-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
                            <i class="bi bi-list fs-1"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile Add Button (Full width) -->
             <div class="d-md-none mb-4">
                <a href="create.php" class="btn btn-primary-hima w-100">
                     <i class="bi bi-plus-lg me-2"></i> Tambah Event Baru
                </a>
            </div>


            <div class="card-modern-table">
                <div class="card-body p-0">
                    <div class="table-responsive-mobile">
                        <table class="table table-admin mb-0 align-middle event-table">
                        <thead class="table-light">
                            <tr>
                                <th class="py-3 px-4">Nama Event</th>
                                <th class="py-3 px-4">Jadwal</th>
                                <th class="py-3 px-4">Lokasi</th>
                                <th class="py-3 px-4 text-start">Status</th>
                                <th class="py-3 px-4 text-start">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($events->num_rows > 0): ?>
                                <?php while($row = $events->fetch_assoc()): ?>
                                <tr class="border-bottom hover-shadow-sm transition-all align-middle">
                                    <td class="px-4 py-3">
                                        <div class="fw-bold text-dark fs-6 mb-1" style="font-family: 'Plus Jakarta Sans', sans-serif;"><?= htmlspecialchars($row['nama_kegiatan']) ?></div>
                                        <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.7rem;"><?= htmlspecialchars($row['kategori'] ?? 'Umum') ?></span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="fw-bold text-dark fs-6"><?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                                        <div class="text-muted small"><?= date('H:i', strtotime($row['waktu'])) ?> WIB</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="d-flex align-items-center gap-2 text-secondary">
                                            <i class="bi bi-geo-alt-fill text-black-50 small"></i>
                                            <span class="small fw-medium text-truncate" style="max-width: 140px;"><?= htmlspecialchars($row['lokasi']) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-start">
                                        <?php if ($row['is_finished'] == 1): ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-3 py-2 fw-semibold" style="font-size: 0.75rem;">Selesai</span>
                                        <?php elseif ($row['tanggal'] > date('Y-m-d')): ?>
                                            <span class="badge bg-orange-soft text-orange rounded-pill px-3 py-2 fw-semibold" style="font-size: 0.75rem;">Mendatang</span>
                                        <?php elseif ($row['tanggal'] == date('Y-m-d')): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2 fw-semibold" style="font-size: 0.75rem;">Sedang Berlangsung</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-3 py-2 fw-semibold" style="font-size: 0.75rem;">Selesai</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-start">
                                        <div class="dropdown">
                                            <button class="btn btn-action-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end dropdown-modern animate-fade-in">
                                                <li>
                                                    <a class="dropdown-item py-2 px-3 small fw-medium text-secondary rounded-2" href="edit.php?id=<?= $row['id'] ?>">
                                                        <i class="bi bi-pencil me-2 text-primary"></i> Edit Event
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item py-2 px-3 small fw-medium text-secondary rounded-2" href="../attendance/create_session.php?id=<?= $row['id'] ?>">
                                                        <i class="bi bi-qr-code me-2 text-dark"></i> Sesi Absensi
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider my-1"></li>
                                                <li>
                                                    <button type="button" class="dropdown-item py-2 px-3 small fw-medium text-danger rounded-2 dropdown-item-danger" onclick="confirmDelete(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nama_kegiatan'], ENT_QUOTES) ?>')">
                                                        <i class="bi bi-trash me-2"></i> Hapus
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center justify-content-center">
                                            <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                                <i class="bi bi-calendar-x fs-3 text-secondary opacity-50"></i>
                                            </div>
                                            <h6 class="fw-bold text-dark mb-1">Belum ada event</h6>
                                            <p class="text-secondary small mb-3">Mulai buat event pertamamu sekarang.</p>
                                            <a href="create.php" class="btn btn-sm btn-primary rounded-pill px-3">Buat Event Baru</a>
                                        </div>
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

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <div class="modal-header border-0 pb-0 justify-content-center pt-4">
                <div class="bg-soft-orange bg-opacity-25 rounded-circle p-3 d-flex align-items-center justify-content-center text-orange shake-animation" style="width: 80px; height: 80px; background-color: #FFF3E0; color: #FB8500;">
                    <i class="bi bi-trash3-fill display-5"></i>
                </div>
            </div>
            
            <div class="modal-body p-4 text-center">
                <h4 class="fw-bold mb-3 text-dark">Hapus Event</h4>
                <p class="text-secondary px-3 mb-4">
                    Apakah Anda yakin ingin menghapus event <br>
                    <strong id="deleteEventName" class="text-dark">Nama Event</strong>?
                    <br><br>
                    <span class="small text-danger bg-danger-subtle px-2 py-1 rounded d-inline-block">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Data pendaftar & absensi juga akan terhapus.
                    </span>
                </p>
                
                <div class="d-flex gap-2 justify-content-center mt-2">
                    <button type="button" class="btn btn-light rounded-pill px-4 fw-bold text-secondary border" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger rounded-pill px-4 fw-bold text-white shadow-sm hover-scale">
                        Hapus Permanen
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function confirmDelete(id, name) {
        document.getElementById('deleteEventName').textContent = name;
        document.getElementById('confirmDeleteBtn').href = 'delete.php?id=' + id;
        
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        deleteModal.show();
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
