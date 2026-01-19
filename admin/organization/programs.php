<?php
/**
 * ============================================================================
 * ADMIN: KELOLA PROGRAM KERJA
 * ============================================================================
 * 
 * Halaman untuk mengelola program kerja (proker) per departemen.
 * Fitur:
 * - Daftar program kerja departemen
 * - Tambah, edit, hapus program kerja
 * - Tandai sebagai program unggulan
 * 
 * Parameter URL: department_id (ID departemen)
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login dan harus role admin
requireAuth();
requireRole('admin');

// Mengambil ID departemen dari URL
$dept_id = $_GET['department_id'] ?? 0;

// ===========================================
// MENGAMBIL DATA DEPARTEMEN
// ===========================================
$stmt = $conn->prepare("SELECT * FROM departments WHERE id = ?");
$stmt->bind_param('i', $dept_id);
$stmt->execute();
$dept = $stmt->get_result()->fetch_assoc();

// Jika departemen tidak ditemukan
if (!$dept) die('Departemen tidak ditemukan');

// ===========================================
// PROSES CRUD PROGRAM KERJA (POST)
// ===========================================
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $stmt = $conn->prepare("INSERT INTO department_programs (department_id, title, description, is_featured) VALUES (?, ?, ?, ?)");
            $featured = isset($_POST['is_featured']) ? 1 : 0;
            $stmt->bind_param('issi', $dept_id, $_POST['title'], $_POST['description'], $featured);
            if ($stmt->execute()) $msg = 'Proker berhasil ditambahkan!';
        } elseif ($_POST['action'] === 'edit') {
            $stmt = $conn->prepare("UPDATE department_programs SET title=?, description=?, is_featured=? WHERE id=?");
            $featured = isset($_POST['is_featured']) ? 1 : 0;
            $stmt->bind_param('ssii', $_POST['title'], $_POST['description'], $featured, $_POST['id']);
            if ($stmt->execute()) $msg = 'Proker berhasil diperbarui!';
        } elseif ($_POST['action'] === 'delete') {
            $stmt = $conn->prepare("DELETE FROM department_programs WHERE id=?");
            $stmt->bind_param('i', $_POST['id']);
            if ($stmt->execute()) $msg = 'Proker berhasil dihapus!';
        }
    }
}

// Fetch Programs
$programs = $conn->query("SELECT * FROM department_programs WHERE department_id = $dept_id ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Proker - <?= htmlspecialchars($dept['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="admin-header d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="display-6 fw-bold mb-1">Kelola Program Kerja</h1>
                    <p class="mb-0 text-muted">Departemen: <span class="fw-bold text-primary"><?= htmlspecialchars($dept['name']) ?></span></p>
                </div>
                <div class="d-flex gap-2">
                    <a href="index.php" class="btn btn-back">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </a>
                    <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addModal">
                        <i class="bi bi-plus-lg me-2"></i>Tambah Proker
                    </button>
                </div>
            </div>

            <?php if ($msg): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 rounded-4 shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> <?= $msg ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="row g-4">
                <?php if ($programs->num_rows > 0): ?>
                    <?php while($prog = $programs->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 border-0 shadow-sm rounded-4 program-card">
                            <div class="card-body p-4">
                                <!-- Header with Icon -->
                                <div class="d-flex align-items-start mb-3">
                                    <div class="rounded-3 d-flex align-items-center justify-content-center me-3" 
                                         style="width: 48px; height: 48px; background: linear-gradient(135deg, #FFF3E0, #FFEDD5); flex-shrink: 0;">
                                        <i class="bi bi-clipboard-check" style="font-size: 1.25rem; color: #FB8500;"></i>
                                    </div>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <h6 class="fw-bold mb-1 text-dark" style="line-height: 1.3;">
                                            <?= htmlspecialchars($prog['title']) ?>
                                        </h6>
                                        <?php if ($prog['is_featured']): ?>
                                            <span class="badge bg-warning text-dark rounded-pill" style="font-size: 0.7rem;">
                                                <i class="bi bi-star-fill me-1"></i>Unggulan
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Description -->
                                <p class="text-secondary small mb-4" style="line-height: 1.6; min-height: 48px;">
                                    <?= htmlspecialchars(substr($prog['description'] ?? 'Tidak ada deskripsi', 0, 120)) ?><?= strlen($prog['description'] ?? '') > 120 ? '...' : '' ?>
                                </p>
                                
                                <!-- Action Buttons -->
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm flex-fill d-flex align-items-center justify-content-center gap-1" 
                                            style="background: #FB8500; color: white; border: none; border-radius: 8px; padding: 8px 12px; font-weight: 500;"
                                            onclick="editProgram(<?= htmlspecialchars(json_encode($prog)) ?>)">
                                        <i class="bi bi-pencil-fill" style="font-size: 12px;"></i>
                                        <span>Edit</span>
                                    </button>
                                    <form method="POST" class="flex-fill" onsubmit="return confirm('Hapus proker ini?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $prog['id'] ?>">
                                        <button class="btn btn-sm w-100 d-flex align-items-center justify-content-center gap-1" 
                                                style="background: #FEF2F2; color: #DC2626; border: 1px solid #FECACA; border-radius: 8px; padding: 8px 12px; font-weight: 500;">
                                            <i class="bi bi-trash-fill" style="font-size: 12px;"></i>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="bi bi-clipboard-x display-1 text-secondary opacity-50"></i>
                        <h5 class="mt-3 text-muted">Belum ada program kerja.</h5>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content rounded-4 border-0">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Tambah Program Kerja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                <div class="mb-3">
                    <label class="form-label">Nama Program</label>
                    <input type="text" name="title" class="form-control rounded-3" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="description" class="form-control rounded-3" rows="4" required></textarea>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_featured" id="featuredSwitch">
                    <label class="form-check-label" for="featuredSwitch">Program Unggulan (Featured)</label>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content rounded-4 border-0">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Edit Program Kerja</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div class="mb-3">
                    <label class="form-label">Nama Program</label>
                    <input type="text" name="title" id="editTitle" class="form-control rounded-3" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="description" id="editDesc" class="form-control rounded-3" rows="4" required></textarea>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_featured" id="editFeatured">
                    <label class="form-check-label" for="editFeatured">Program Unggulan (Featured)</label>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning rounded-pill px-4">Update</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function editProgram(prog) {
    document.getElementById('editId').value = prog.id;
    document.getElementById('editTitle').value = prog.title;
    document.getElementById('editDesc').value = prog.description;
    document.getElementById('editFeatured').checked = prog.is_featured == 1;
    
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
</body>
</html>
