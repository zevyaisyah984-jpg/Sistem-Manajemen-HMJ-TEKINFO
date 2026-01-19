<?php
/**
 * ============================================================================
 * ADMIN: DATA PENGGUNA
 * ============================================================================
 * 
 * Halaman untuk mengelola akun pengguna (admin dan user biasa).
 * Fitur:
 * - Menampilkan daftar semua pengguna
 * - Menambah pengguna baru
 * - Melihat detail pengguna
 * - Menghapus pengguna (soft delete)
 * - Pencarian pengguna
 * 
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login dan harus role admin
requireAuth();
requireRole('admin');

$success_msg = '';
$error_msg = '';

// ===========================================
// PROSES TAMBAH USER BARU (POST)
// ===========================================
// Handle Create User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $nama = trim($_POST['nama_lengkap']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $instansi = trim($_POST['instansi']);
    $username = trim($_POST['username']);
    $no_hp = trim($_POST['no_hp']);

    // Validasi Sederhana
    if (empty($nama) || empty($email) || empty($password)) {
        $error_msg = "Nama, Email, dan Password wajib diisi.";
    } else {
        // Cek Email Duplicate
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error_msg = "Email sudah terdaftar.";
        } else {
            // Hash Password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Default Username if empty
            if(empty($username)) {
                $username = strtolower(explode(' ', $nama)[0]) . rand(100,999);
            }

            $stmt = $conn->prepare("INSERT INTO users (nama_lengkap, email, password, role, instansi, username, no_hp, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param('sssssss', $nama, $email, $hashed_password, $role, $instansi, $username, $no_hp);

            if ($stmt->execute()) {
                $success_msg = "Pengguna baru berhasil ditambahkan.";
            } else {
                $error_msg = "Gagal menambahkan pengguna: " . $conn->error;
            }
        }
    }
}

// Handle Delete (Soft Delete)
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    
    // Prevent deleting self
    if ($user_id == $_SESSION['user_id']) {
        $error_msg = "Anda tidak dapat menghapus akun sendiri.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET deleted_at = NOW() WHERE id = ?");
        $stmt->bind_param('i', $user_id);
        
        if ($stmt->execute()) {
            $success_msg = "User berhasil dihapus.";
        } else {
            $error_msg = "Gagal menghapus user.";
        }
    }
}

// Handle Search
$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM users WHERE deleted_at IS NULL";
$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (nama_lengkap LIKE ? OR email LIKE ? OR instansi LIKE ? OR username LIKE ?)";
    $searchParam = "%$search%";
    $params = [$searchParam, $searchParam, $searchParam, $searchParam];
    $types = "ssss";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengguna - HMJ Tekinfo Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-0">
            <!-- Header Section with Add Button -->
            <div class="admin-header-mesh mb-5">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
                    <div>
                        <h1 class="admin-title-sora fw-bold mb-1">Data Pengguna</h1>
                        <p class="text-secondary mb-0">Kelola akses admin dan pengguna sistem</p>
                    </div>
                    <!-- Add User Button -->
                    <button type="button" class="btn btn-primary-hima" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="bi bi-plus-lg"></i>
                        <span>Tambah Pengguna</span>
                    </button>
                </div>
            </div>

            <div class="px-4">
                <!-- Security Notice -->
                <div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex align-items-center mb-4 px-4 py-3" role="alert" style="background-color: #FFF8E1; color: #856404;">
                <div class="bg-warning bg-opacity-25 rounded-circle p-2 me-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <i class="bi bi-shield-lock-fill fs-4 text-warning"></i>
                </div>
                <div>
                    <div class="fw-bold mb-1">Keamanan Akun Terjamin</div>
                    <div class="small opacity-75">Admin dapat menambahkan user baru. Password akan di-hash secara otomatis untuk keamanan.</div>
                </div>
            </div>

            <!-- Alerts removed and replaced with SweetAlert2 below -->

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-0 py-3 px-4">
                     <div class="d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Daftar Akun Terdaftar</h5>
                        
                        <!-- Search -->
                        <form action="" method="GET" class="d-flex" style="max-width: 300px;">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0 rounded-start-pill ps-3"><i class="bi bi-search text-secondary"></i></span>
                                <input type="text" name="search" class="form-control bg-light border-0 rounded-end-pill" placeholder="Cari user..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="py-3 ps-4 border-0 text-secondary small fw-bold text-uppercase">User</th>
                                    <th class="py-3 border-0 text-secondary small fw-bold text-uppercase">Role</th>
                                    <th class="py-3 border-0 text-secondary small fw-bold text-uppercase">Instansi</th>
                                    <th class="py-3 px-4 border-0 text-secondary small fw-bold text-uppercase text-start">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result->num_rows > 0): ?>
                                    <?php while($user = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td class="ps-4 py-3">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0 position-relative">
                                                    <?php if(!empty($user['foto'])): ?>
                                                        <img src="<?= BASE_URL ?>assets/uploads/avatars/<?= $user['foto'] ?>" class="rounded-circle object-fit-cover shadow-sm" width="48" height="48">
                                                    <?php else: ?>
                                                        <div class="rounded-circle bg-soft-orange text-orange d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px; background: #FFF3E0; color: #FB8500;">
                                                            <span class="fw-bold"><?= strtoupper(substr($user['nama_lengkap'] ?? 'U', 0, 1)) ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="ms-3">
                                                    <h6 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($user['nama_lengkap'] ?? '') ?></h6>
                                                    <small class="text-secondary"><?= htmlspecialchars($user['email'] ?? '') ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if($user['role'] == 'admin'): ?>
                                                <span class="badge bg-danger-subtle text-danger rounded-pill px-3 border border-danger-subtle">Admin</span>
                                            <?php else: ?>
                                                <span class="badge bg-success-subtle text-success rounded-pill px-3 border border-success-subtle">User</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-secondary"><?= htmlspecialchars($user['instansi'] ?? '-') ?></td>
                                        <td class="text-start px-4">
                                            <!-- Action Buttons - Subtle Style -->
                                            <div class="d-inline-flex gap-2 align-items-center">
                                                <button type="button" 
                                                        class="btn btn-sm d-flex align-items-center justify-content-center btn-view-detail" 
                                                        style="width: 34px; height: 34px; min-width: 34px; background: #F3F4F6; border: 1px solid #E5E7EB; border-radius: 50%;"
                                                        data-id="<?= $user['id'] ?>"
                                                        data-nama="<?= htmlspecialchars($user['nama_lengkap'] ?? '') ?>"
                                                        data-email="<?= htmlspecialchars($user['email'] ?? '') ?>"
                                                        data-role="<?= $user['role'] ?>"
                                                        data-instansi="<?= htmlspecialchars($user['instansi'] ?? '-') ?>"
                                                        data-username="<?= htmlspecialchars($user['username'] ?? '-') ?>"
                                                        data-nohp="<?= htmlspecialchars($user['no_hp'] ?? '-') ?>"
                                                        data-foto="<?= htmlspecialchars($user['foto'] ?? '') ?>"
                                                        data-created="<?= date('M Y', strtotime($user['created_at'])) ?>"
                                                        title="Lihat Detail">
                                                    <i class="bi bi-eye-fill" style="font-size: 14px; color: #6B7280;"></i>
                                                </button>

                                                <?php if($user['id'] != $_SESSION['user_id']): ?>
                                                    <button type="button" 
                                                       class="btn btn-sm d-flex align-items-center justify-content-center" 
                                                       style="width: 34px; height: 34px; min-width: 34px; background: #FEF2F2; border: 1px solid #FECACA; border-radius: 50%;"
                                                       onclick="confirmDelete('<?= $user['id'] ?>', '<?= htmlspecialchars($user['nama_lengkap']) ?>', '<?= htmlspecialchars($user['email']) ?>', '<?= $user['role'] ?>', '<?= $user['foto'] ?>')"
                                                       title="Hapus User">
                                                        <i class="bi bi-trash-fill" style="font-size: 14px; color: #DC2626;"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>


                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5">
                                            <div class="py-5">
                                                <i class="bi bi-search display-1 text-light mb-3"></i>
                                                <p class="text-muted fw-medium">Tidak ada pengguna ditemukan.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
<!-- Delete Confirmation Modal (Shared) -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <!-- Modal Header (Visual only) -->
            <div class="modal-header border-0 pb-0 justify-content-center pt-4">
                <div class="bg-soft-orange bg-opacity-25 rounded-circle p-3 d-flex align-items-center justify-content-center text-orange shake-animation" style="width: 80px; height: 80px; background-color: #FFF3E0; color: #FB8500;">
                    <i class="bi bi-trash3-fill display-5"></i>
                </div>
            </div>
            
            <div class="modal-body p-4 text-center">
                <h4 class="fw-bold mb-3 text-dark">Hapus Akun Pengguna</h4>
                <p class="text-secondary px-3 mb-4">
                    Apakah Anda yakin ingin menghapus akun ini?<br>
                    <span class="small text-danger bg-danger-subtle px-2 py-1 rounded d-inline-block mt-2">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Data akan dihapus permanen
                    </span>
                </p>
                
                <!-- User Preview Card -->
                <div class="card border-0 bg-light rounded-4 mb-4 text-start shadow-sm mx-auto" style="max-width: 320px;">
                    <div class="card-body p-3 d-flex align-items-center gap-3">
                         <div id="deleteUserAvatar">
                             <!-- Avatar injected via JS -->
                         </div>
                         <div class="overflow-hidden">
                             <h6 class="fw-bold mb-0 text-truncate" id="deleteUserName">User Name</h6>
                             <div class="small text-secondary text-truncate" id="deleteUserEmail">email@example.com</div>
                             <span class="badge bg-secondary rounded-pill mt-1" id="deleteUserRole">Role</span>
                         </div>
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-center mt-2">
                    <button type="button" class="btn btn-light rounded-pill px-4 fw-bold text-secondary border" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-warning rounded-pill px-4 fw-bold text-white shadow-sm hover-scale" style="background-color: #FB8500; border: none;">
                        Hapus Akun
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Hide default password toggle in Edge/IE */
    input[type="password"]::-ms-reveal,
    input[type="password"]::-ms-clear {
        display: none;
    }

    /* Professional Action Button Styles */
    .hover-scale { 
        transition: all 0.2s ease; 
    }
    .hover-scale:hover { 
        transform: scale(1.1); 
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    /* Action Button Hover Effects */
    .btn.d-flex.align-items-center.justify-content-center {
        transition: all 0.25s ease;
        cursor: pointer;
    }
    
    /* View Button Hover - turns orange */
    .btn.d-flex.align-items-center.justify-content-center[title="Lihat Detail"]:hover {
        background: #FB8500 !important;
        border-color: #FB8500 !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(251, 133, 0, 0.3);
    }
    .btn.d-flex.align-items-center.justify-content-center[title="Lihat Detail"]:hover i {
        color: white !important;
    }
    
    /* Delete Button Hover - darker red */
    .btn.d-flex.align-items-center.justify-content-center[title="Hapus User"]:hover {
        background: #DC2626 !important;
        border-color: #DC2626 !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
    }
    .btn.d-flex.align-items-center.justify-content-center[title="Hapus User"]:hover i {
        color: white !important;
    }
    
    .shake-animation { animation: shake 2s infinite; }
    @keyframes shake {
        0%, 100% { transform: rotate(0deg); }
        10%, 30%, 50%, 70%, 90% { transform: rotate(-5deg); }
        20%, 40%, 60%, 80% { transform: rotate(5deg); }
    }
</style>

<!-- User Detail Modal (Single Dynamic) -->
<div class="modal fade" id="userDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Detail Akun Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                
                <div class="text-center mb-4">
                        <div class="mb-3 d-inline-block p-1 border rounded-circle border-2 border-warning">
                            <img id="detailFoto" src="" class="rounded-circle object-fit-cover" width="100" height="100" style="display:none;">
                            <div id="detailInitials" class="rounded-circle bg-soft-orange d-flex align-items-center justify-content-center" style="width: 100px; height: 100px; background: #FFF3E0; color: #FB8500; display:none;">
                                <i class="bi bi-person-fill display-4"></i>
                            </div>
                        </div>
                    <h4 class="fw-bold mb-0 text-dark" id="detailNama">-</h4>
                    <p class="text-muted small mb-2" id="detailCreated">Member since -</p>
                    
                    <span class="badge rounded-pill px-3 py-2" id="detailRole">
                        -
                    </span>
                </div>

                <div class="bg-light p-3 rounded-4">
                    <div class="row g-3">
                        <div class="col-6 border-end">
                            <label class="small text-muted fw-bold text-uppercase d-block mb-1">Username</label>
                            <span class="fw-medium text-dark" id="detailUsername">-</span>
                        </div>
                        <div class="col-6">
                            <label class="small text-muted fw-bold text-uppercase d-block mb-1">Instansi</label>
                            <span class="fw-medium text-dark" id="detailInstansi">-</span>
                        </div>
                        <div class="col-12 border-top pt-3">
                            <label class="small text-muted fw-bold text-uppercase d-block mb-1">Email Address</label>
                            <div class="d-flex align-items-center">
                                <i class="bi bi-envelope me-2 text-warning"></i>
                                <span class="fw-medium text-dark" id="detailEmail">-</span>
                            </div>
                        </div>
                        <div class="col-12 border-top pt-3">
                            <label class="small text-muted fw-bold text-uppercase d-block mb-1">Nomor Telepon</label>
                            <div class="d-flex align-items-center">
                                <i class="bi bi-whatsapp me-2 text-success"></i>
                                <span class="fw-medium text-dark" id="detailNoHp">-</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 p-4">
                <button type="button" class="btn btn-secondary rounded-pill px-4 w-100" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Handle User Detail Modal
    document.addEventListener('DOMContentLoaded', function() {
        const detailModal = new bootstrap.Modal(document.getElementById('userDetailModal'));
        
        document.querySelectorAll('.btn-view-detail').forEach(button => {
            button.addEventListener('click', function() {
                const data = this.dataset;
                
                document.getElementById('detailNama').textContent = data.nama;
                document.getElementById('detailEmail').textContent = data.email;
                document.getElementById('detailUsername').textContent = data.username;
                document.getElementById('detailInstansi').textContent = data.instansi;
                document.getElementById('detailNoHp').textContent = data.nohp;
                document.getElementById('detailCreated').textContent = 'Member since ' + data.created;
                
                // Role Badge
                const roleBadge = document.getElementById('detailRole');
                roleBadge.textContent = data.role.toUpperCase();
                roleBadge.className = `badge rounded-pill px-3 py-2 ${data.role === 'admin' ? 'bg-danger text-white' : 'bg-success text-white'}`;
                
                // Photo
                const imgEl = document.getElementById('detailFoto');
                const initEl = document.getElementById('detailInitials');
                
                if(data.foto) {
                    imgEl.src = '<?= BASE_URL ?>assets/uploads/avatars/' + data.foto;
                    imgEl.style.display = 'block';
                    initEl.style.display = 'none';
                } else {
                    imgEl.style.display = 'none';
                    initEl.style.display = 'flex';
                }
                
                detailModal.show();
            });
        });
    });

    function confirmDelete(id, name, email, role, photo) {
        // 1. Set Link
        document.getElementById('confirmDeleteBtn').href = '?action=delete&id=' + id;
        
        // 2. Set User Info
        document.getElementById('deleteUserName').textContent = name;
        document.getElementById('deleteUserEmail').textContent = email;
        
        // Role Badge Styling
        const roleBadge = document.getElementById('deleteUserRole');
        roleBadge.textContent = role.toUpperCase();
        roleBadge.className = 'badge rounded-pill mt-1 ' + (role === 'admin' ? 'bg-danger' : 'bg-success');

        // Avatar Handling
        const avatarContainer = document.getElementById('deleteUserAvatar');
        if (photo) {
            avatarContainer.innerHTML = `<img src="<?= BASE_URL ?>assets/uploads/avatars/${photo}" class="rounded-circle object-fit-cover" width="50" height="50">`;
        } else {
            const initial = name.charAt(0).toUpperCase();
            avatarContainer.innerHTML = `
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold" 
                     style="width: 50px; height: 50px; background-color: #FB8500; color: white;">
                    ${initial}
                </div>`;
        }

        // 3. Show Modal
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        deleteModal.show();
    }
</script>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <div class="modal-header border-0 pb-0 pt-4 px-4 bg-white">
                <div>
                    <h5 class="modal-title fw-bold" id="addUserModalLabel">Tambah Pengguna Baru</h5>
                    <p class="text-secondary small mb-0">Lengkapi data untuk membuat akun baru</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="" method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <!-- Account Info -->
                        <div class="col-12">
                            <h6 class="fw-bold text-primary mb-3"><i class="bi bi-person-badge me-2"></i>Informasi Akun</h6>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control bg-light border-0 py-2" name="nama_lengkap" required placeholder="Contoh: Budi Santoso">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control bg-light border-0 py-2" name="email" required placeholder="email@contoh.com">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Username (Opsional)</label>
                            <input type="text" class="form-control bg-light border-0 py-2" name="username" placeholder="Auto-generate jika kosong">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control bg-light border-0 py-2" name="password" id="newPassword" required minlength="6">
                                <button class="btn btn-light border-0" type="button" onclick="const p = document.getElementById('newPassword'); p.type = p.type === 'password' ? 'text' : 'password';">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text small">Minimal 6 karakter.</div>
                        </div>

                        <!-- Role & Details -->
                        <div class="col-12 mt-4">
                            <h6 class="fw-bold text-primary mb-3"><i class="bi bi-shield-check me-2"></i>Peran & Institusi</h6>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Role <span class="text-danger">*</span></label>
                            <select class="form-select bg-light border-0 py-2" name="role" required>
                                <option value="user" selected>User (Peserta)</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Instansi / Kampus</label>
                            <input type="text" class="form-control bg-light border-0 py-2" name="instansi" placeholder="Contoh: Universitas Andalas">
                        </div>

                         <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">No. HP / WhatsApp</label>
                            <input type="text" class="form-control bg-light border-0 py-2" name="no_hp" placeholder="0812...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                        <i class="bi bi-check-lg me-1"></i> Simpan Pengguna
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // SweetAlert2 for Success/Error Messages
    <?php if ($success_msg): ?>
    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: '<?= addslashes($success_msg) ?>',
        confirmButtonText: 'OK',
        confirmButtonColor: '#FB8500',
        customClass: {
            popup: 'rounded-4 shadow-lg border-0'
        }
    });
    <?php endif; ?>

    <?php if ($error_msg): ?>
    Swal.fire({
        icon: 'error',
        title: 'Gagal!',
        text: '<?= addslashes($error_msg) ?>',
        confirmButtonText: 'Tutup',
        confirmButtonColor: '#DC2626',
        customClass: {
            popup: 'rounded-4 shadow-lg border-0'
        }
    });
    <?php endif; ?>
</script>
</body>
</html>
