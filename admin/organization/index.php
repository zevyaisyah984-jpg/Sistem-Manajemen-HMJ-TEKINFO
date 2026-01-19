<?php
/**
 * ============================================================================
 * ADMIN: STRUKTUR ORGANISASI
 * ============================================================================
 * 
 * Halaman untuk mengelola struktur organisasi HMJ Tekinfo.
 * Menampilkan departemen-departemen dan anggotanya.
 * 
 * Fitur:
 * - Daftar semua departemen (termasuk BPI untuk Ketua/Wakil)
 * - Tambah, edit, hapus anggota per departemen
 * - Upload foto anggota
 * - Kelola program kerja (untuk departemen selain BPI)
 * 
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib role admin
requireRole('admin');

// ===========================================
// AUTO-SEED: BUAT DEPARTEMEN BPI JIKA BELUM ADA
// ===========================================
// AUTO-SEED: Ensure 'Badan Pengurus Inti' exists for Ketua/Wakil
$checkBPI = $conn->query("SELECT id FROM departments WHERE code = 'bpi' OR name = 'Badan Pengurus Inti'");
if ($checkBPI->num_rows === 0) {
    $conn->query("INSERT INTO departments (name, description, code, icon) VALUES ('Badan Pengurus Inti', 'Pimpinan tertinggi (Ketua & Wakil) HIMA TI.', 'bpi', 'bi-star-fill')");
}

$success_msg = '';
$error_msg = '';

// Handle Member Add/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_member') {
        $dept_id = intval($_POST['department_id']);
        $name = trim($_POST['name']);
        $role = trim($_POST['role']);
        $prodi = trim($_POST['prodi'] ?? '');
        
        // Handle Photo Upload
        $photo = '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $filename = $_FILES['photo']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_name = uniqid() . '.' . $ext;
                $dest = __DIR__ . '/../../assets/uploads/org/' . $new_name;
                if (!is_dir(__DIR__ . '/../../assets/uploads/org')) mkdir(__DIR__ . '/../../assets/uploads/org', 0777, true);
                
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                    $photo = $new_name;
                }
            }
        }
        
        $stmt = $conn->prepare("INSERT INTO department_members (department_id, name, role, prodi, photo) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $dept_id, $name, $role, $prodi, $photo);
        if ($stmt->execute()) $success_msg = "Anggota berhasil ditambahkan.";
        else $error_msg = "Gagal menambah anggota.";
    }
    
    // Handle Edit
    if ($_POST['action'] === 'edit_member') {
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $role = trim($_POST['role']);
        $prodi = trim($_POST['prodi'] ?? '');
        
        $sql = "UPDATE department_members SET name=?, role=?, prodi=? WHERE id=?";
        $params = [$name, $role, $prodi, $id];
        $types = "sssi";

        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $filename = $_FILES['photo']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_name = uniqid() . '.' . $ext;
                $dest = __DIR__ . '/../../assets/uploads/org/' . $new_name;
                
                // Ensure directory exists
                if (!is_dir(__DIR__ . '/../../assets/uploads/org')) mkdir(__DIR__ . '/../../assets/uploads/org', 0777, true);
                
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                    $sql = "UPDATE department_members SET name=?, role=?, prodi=?, photo=? WHERE id=?";
                    $params = [$name, $role, $prodi, $new_name, $id];
                    $types = "ssssi";
                } else {
                    $error_msg = "Gagal mengupload foto. Cek permission folder.";
                }
            }
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        if ($stmt->execute()) $success_msg = "Data anggota diperbarui.";
        else $error_msg = "Gagal update anggota.";
    }

    // Handle Delete
    if ($_POST['action'] === 'delete_member') {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM department_members WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) $success_msg = "Anggota dihapus.";
    }
}

// Fetch Departments and their members
// Order BPI to the top
$depts = $conn->query("SELECT * FROM departments ORDER BY CASE WHEN code = 'bpi' THEN 0 ELSE 1 END, id ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Organisasi - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">
<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-0">
            <!-- Enhanced Header -->
            <div class="admin-header-mesh mb-5">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-link link-dark d-md-none p-0 text-decoration-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                        <i class="bi bi-list fs-2"></i>
                    </button>
                    <h1 class="admin-title-sora fw-bold text-dark mb-0">Struktur Organisasi</h1>
                </div>
            </div>

            <div class="px-4">
            
            <?php if($error_msg): ?>
            <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                <i class="bi bi-x-circle-fill me-2"></i>
                <div><?= $error_msg ?></div>
            </div>
            <?php endif; ?>
            
            <?php while($dept = $depts->fetch_assoc()): ?>
            <div class="card mb-4 border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-0 py-3 px-4 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <div class="icon-box bg-orange-light text-orange rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px; background: #FFF3E0; color: #FB8500;">
                            <i class="bi <?= $dept['icon'] ?? 'bi-people' ?> fs-5"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold text-dark"><?= htmlspecialchars($dept['name']) ?></h5>
                            <small class="text-muted">Kelola anggota departemen</small>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <?php if($dept['code'] !== 'bpi'): ?>
                        <a href="programs.php?department_id=<?= $dept['id'] ?>" class="btn btn-sm btn-outline-success rounded-pill px-3">
                            <i class="bi bi-list-task me-1"></i> Kelola Proker
                        </a>
                        <?php endif; ?>
                        <button class="btn btn-sm btn-primary rounded-pill px-3" onclick="openAddModal(<?= $dept['id'] ?>)">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Anggota
                        </button>
                    </div>
                </div>
                <div class="card-body px-4 pb-4">
                    <div class="row g-3">
                        <?php
                        $d_id = $dept['id'];
                        // Fetch members to memory to check for Ketua/Wakil
                        $membersQuery = $conn->query("SELECT * FROM department_members WHERE department_id = $d_id");
                        $membersArr = [];
                        $hasKetua = false;
                        $hasWakil = false;
                        while($m = $membersQuery->fetch_assoc()) {
                            $membersArr[] = $m;
                            if(strpos($m['role'], 'Ketua HIMA') !== false && strpos($m['role'], 'Wakil') === false) $hasKetua = true;
                            if(strpos($m['role'], 'Wakil Ketua HIMA') !== false) $hasWakil = true;
                        }



                        // RENDER EXISTING MEMBERS
                        if(count($membersArr) > 0):
                            foreach($membersArr as $m):
                        ?>
                        <div class="col-md-6 col-lg-4 col-xl-3">
                            <div class="card h-100 border rounded-4 hover-lift position-relative overflow-hidden group-action-card">
                                <div class="card-body text-center p-3">
                                    <div class="position-absolute top-0 end-0 p-2 opacity-0 action-buttons transition-opacity">
                                        <!-- Edit Button -->
                                        <button class="btn btn-sm btn-light rounded-circle shadow-sm me-1" 
                                                style="width: 32px; height: 32px; padding: 0;"
                                                onclick='openEditModal(<?= htmlspecialchars(json_encode($m), ENT_QUOTES, 'UTF-8') ?>, <?= $dept['id'] ?>)'
                                                title="Edit">
                                            <i class="bi bi-pencil-fill text-primary" style="font-size: 0.8rem;"></i>
                                        </button>
                                        <!-- Delete Button -->
                                        <button type="button" class="btn btn-sm btn-danger rounded-circle" 
                                                style="width: 32px; height: 32px; padding: 0;" 
                                                title="Hapus"
                                                onclick="deleteMember(<?= $m['id'] ?>, '<?= addslashes(htmlspecialchars($m['name'])) ?>')">
                                            <i class="bi bi-trash-fill" style="font-size: 0.8rem;"></i>
                                        </button>
                                    </div>

                                    <div class="mb-3 position-relative d-inline-block">
                                        <?php if($m['photo']): ?>
                                            <img src="<?= BASE_URL ?>assets/uploads/org/<?= $m['photo'] ?>?v=<?= time() ?>" class="rounded-circle shadow-sm object-fit-cover border border-2 border-white" width="80" height="80">
                                        <?php else: ?>
                                            <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center shadow-sm border border-2 border-white" style="width:80px; height:80px;">
                                                <span class="fs-4 fw-bold text-secondary"><?= strtoupper(substr($m['name'], 0, 2)) ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <span class="position-absolute bottom-0 end-0 p-1 bg-success border border-white rounded-circle">
                                            <span class="visually-hidden">Active</span>
                                        </span>
                                    </div>
                                    
                                    <h6 class="fw-bold text-dark mb-1 text-truncate"><?= htmlspecialchars($m['name']) ?></h6>
                                    <p class="small text-muted mb-0"><?= htmlspecialchars($m['role']) ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; 
                        else: ?>
                        <div class="col-12 text-center py-4">
                            <div class="text-muted small">Belum ada anggota di departemen ini.</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Unified Modal (Add/Edit) -->
            <div class="modal fade" id="memberModal<?= $dept['id'] ?>" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <form id="memberForm<?= $dept['id'] ?>" enctype="multipart/form-data" class="modal-content border-0 shadow-lg rounded-4">
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold" id="modalTitle<?= $dept['id'] ?>">Tambah Anggota</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <input type="hidden" name="action" id="formAction<?= $dept['id'] ?>" value="add_member">
                            <input type="hidden" name="department_id" value="<?= $dept['id'] ?>">
                            <input type="hidden" name="id" id="memberId<?= $dept['id'] ?>" value="">
                            
                            <div class="text-center mb-4">
                                <div class="position-relative d-inline-block">
                                    <div class="rounded-circle bg-light d-flex align-items-center justify-content-center overflow-hidden mb-2 border border-2" style="width: 100px; height: 100px; cursor: pointer; border-color: #FB923C !important;" onclick="document.getElementById('photoInput<?= $dept['id'] ?>').click()">
                                        <img id="preview<?= $dept['id'] ?>" src="#" class="w-100 h-100 object-fit-cover d-none">
                                        <div id="placeholder<?= $dept['id'] ?>" class="text-center" style="color: #9CA3AF;">
                                            <i class="bi bi-person fs-1"></i>
                                        </div>
                                    </div>
                                    <!-- Orange Camera Icon Badge -->
                                    <div class="position-absolute d-flex align-items-center justify-content-center rounded-circle shadow-sm" 
                                         style="bottom: 5px; right: -5px; width: 32px; height: 32px; background: linear-gradient(145deg, #FB923C, #F97316); cursor: pointer; border: 2px solid white;"
                                         onclick="document.getElementById('photoInput<?= $dept['id'] ?>').click()">
                                        <i class="bi bi-camera-fill text-white" style="font-size: 0.85rem;"></i>
                                    </div>
                                </div>
                                <input type="file" name="photo" id="photoInput<?= $dept['id'] ?>" class="d-none" accept="image/png, image/jpeg" onchange="previewImage(this, '<?= $dept['id'] ?>')">
                                <div class="small text-muted">Format: JPG/PNG, Max 2MB</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold text-uppercase">Nama Lengkap</label>
                                <input type="text" name="name" id="nameInput<?= $dept['id'] ?>" class="form-control bg-light border-0" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold text-uppercase">Jabatan / Role</label>
                                <input type="text" name="role" id="roleInput<?= $dept['id'] ?>" class="form-control bg-light border-0" list="roleList" placeholder="Pilih atau ketik jabatan..." required>
                                <datalist id="roleList">
                                    <option value="Anggota">
                                    <option value="Koordinator">
                                    <option value="Sekretaris">
                                    <option value="Bendahara">
                                    <option value="Ketua HIMA">
                                    <option value="Wakil Ketua HIMA">
                                    <option value="Ketua Divisi">
                                </datalist>
                            </div>
                            <?php if($dept['code'] === 'bpi'): ?>
                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold text-uppercase">Program Studi</label>
                                <input type="text" name="prodi" id="prodiInput<?= $dept['id'] ?>" class="form-control bg-light border-0" placeholder="Contoh: D3 Teknik Komputer">
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="modal-footer border-0 pt-0 px-4 pb-4">
                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-primary rounded-pill px-4" onclick="submitMemberForm(<?= $dept['id'] ?>)">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endwhile; ?>

            <!-- Modal Add Department -->
            <div class="modal fade" id="addDeptModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <form method="POST" class="modal-content border-0 shadow-lg rounded-4">
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold">Buat Departemen Baru</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <input type="hidden" name="action" value="add_department">
                            
                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold text-uppercase">Nama Departemen / Bidang</label>
                                <input type="text" name="name" class="form-control bg-light border-0" placeholder="Contoh: Badan Pengurus Inti" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold text-uppercase">Deskripsi Singkat</label>
                                <textarea name="description" class="form-control bg-light border-0" rows="3" placeholder="Jelaskan peran departemen ini..." required></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold text-uppercase">Pilih Ikon</label>
                                <div class="d-flex gap-2 flex-wrap">
                                    <?php 
                                    $icons = ['bi-people', 'bi-diagram-3', 'bi-gear', 'bi-megaphone', 'bi-cash-coin', 'bi-journal-text', 'bi-cpu', 'bi-display'];
                                    foreach($icons as $ic): 
                                    ?>
                                        <input type="radio" class="btn-check icon-select-option" name="icon" id="icon_<?= $ic ?>" value="<?= $ic ?>" <?= $ic=='bi-people'?'checked':'' ?>>
                                        <label class="btn btn-outline-light text-secondary border d-flex align-items-center justify-content-center" for="icon_<?= $ic ?>" style="width: 40px; height: 40px;">
                                            <i class="bi <?= $ic ?> fs-5"></i>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0 pt-0 px-4 pb-4">
                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary rounded-pill px-4">Buat Departemen</button>
                        </div>
                    </form>
                </div>
            </div>

        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<style>
    .group-action-card:hover .action-buttons, .group-action-card:hover .opacity-0 {
        opacity: 1 !important;
    .transition-opacity { transition: opacity 0.2s; }
</style>
<script>
function previewImage(input, id) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview' + id).src = e.target.result;
            document.getElementById('preview' + id).classList.remove('d-none');
            document.getElementById('placeholder' + id).classList.add('d-none');
        }
        reader.readAsDataURL(input.files[0]);
    }
}
// ... (existing js) ...

function openAddModal(deptId, defaultRole = 'Anggota') {
    // Reset Form
    document.getElementById('formAction' + deptId).value = 'add_member';
    document.getElementById('memberId' + deptId).value = '';
    document.getElementById('nameInput' + deptId).value = '';
    document.getElementById('roleInput' + deptId).value = defaultRole;
    const prodiInput = document.getElementById('prodiInput' + deptId);
    if (prodiInput) prodiInput.value = '';
    
    document.getElementById('modalTitle' + deptId).innerText = 'Tambah Anggota';
    document.getElementById('preview' + deptId).classList.add('d-none');
    document.getElementById('placeholder' + deptId).classList.remove('d-none');
    
    // Open Modal
    var myModal = new bootstrap.Modal(document.getElementById('memberModal' + deptId));
    myModal.show();
}

function openEditModal(member, deptId) {
    // Populate Form
    document.getElementById('formAction' + deptId).value = 'edit_member';
    document.getElementById('memberId' + deptId).value = member.id;
    document.getElementById('nameInput' + deptId).value = member.name;
    document.getElementById('roleInput' + deptId).value = member.role;
    
    const prodiInput = document.getElementById('prodiInput' + deptId);
    if (prodiInput) prodiInput.value = member.prodi || '';
    
    document.getElementById('modalTitle' + deptId).innerText = 'Edit Anggota';
    
    // Handle Photo Preview if exists
    if(member.photo) {
        document.getElementById('preview' + deptId).src = '<?= BASE_URL ?>assets/uploads/org/' + member.photo;
        document.getElementById('preview' + deptId).classList.remove('d-none');
        document.getElementById('placeholder' + deptId).classList.add('d-none');
    } else {
        document.getElementById('preview' + deptId).classList.add('d-none');
        document.getElementById('placeholder' + deptId).classList.remove('d-none');
    }

    // Open Modal
    var myModal = new bootstrap.Modal(document.getElementById('memberModal' + deptId));
    myModal.show();
}

// AJAX Submit Member Form
function submitMemberForm(deptId) {
    const form = document.getElementById('memberForm' + deptId);
    const formData = new FormData(form);
    const action = document.getElementById('formAction' + deptId).value;
    const isEdit = action === 'edit_member';
    
    // Show loading
    Swal.fire({
        title: 'Menyimpan...',
        text: 'Mohon tunggu sebentar',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    fetch('<?= BASE_URL ?>admin/organization/api_member.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        // Close modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('memberModal' + deptId));
        if (modal) modal.hide();
        
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: data.message,
                confirmButtonColor: '#F97316',
                timer: 2000,
                timerProgressBar: true
            }).then(() => {
                // Reload page but scroll to the department card
                const targetDeptId = data.department_id || deptId;
                sessionStorage.setItem('scrollToDept', targetDeptId);
                location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: data.message,
                confirmButtonColor: '#F97316'
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: 'Terjadi kesalahan sistem.',
            confirmButtonColor: '#F97316'
        });
    });
}

// AJAX Delete Member
function deleteMember(memberId, memberName) {
    Swal.fire({
        title: 'Hapus Anggota?',
        html: `Apakah Anda yakin ingin menghapus <strong>${memberName}</strong>?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'delete_member');
            formData.append('id', memberId);
            
            fetch('<?= BASE_URL ?>admin/organization/api_member.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Dihapus!',
                        text: data.message,
                        confirmButtonColor: '#F97316',
                        timer: 2000,
                        timerProgressBar: true
                    }).then(() => {
                        sessionStorage.setItem('scrollToDept', data.department_id);
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: data.message,
                        confirmButtonColor: '#F97316'
                    });
                }
            })
            .catch(error => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Terjadi kesalahan sistem.',
                    confirmButtonColor: '#F97316'
                });
            });
        }
    });
}

// Scroll to department after reload
document.addEventListener('DOMContentLoaded', function() {
    const scrollToDept = sessionStorage.getItem('scrollToDept');
    if (scrollToDept) {
        sessionStorage.removeItem('scrollToDept');
        // Find department card and scroll to it
        const deptCards = document.querySelectorAll('.card.mb-4');
        let targetCard = null;
        deptCards.forEach((card, index) => {
            // We look for the nth card matching the department order
            const modal = document.getElementById('memberModal' + scrollToDept);
            if (modal && card.contains(modal)) {
                targetCard = card;
            }
        });
        
        // Alternative: scroll to the modal's parent card
        const modal = document.getElementById('memberModal' + scrollToDept);
        if (modal) {
            targetCard = modal.closest('.card.mb-4');
        }
        
        if (targetCard) {
            setTimeout(() => {
                targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 100);
        }
    }
});
</script>
</body>
</html>
