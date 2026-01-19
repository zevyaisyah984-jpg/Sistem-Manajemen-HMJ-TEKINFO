<?php
/**
 * ============================================================================
 * ADMIN: KOTAK PESAN
 * ============================================================================
 * 
 * Halaman untuk melihat dan mengelola pesan masuk dari pengunjung.
 * Pesan ini berasal dari formulir "Pesan Rahasia" di halaman landing.
 * 
 * Fitur:
 * - Menampilkan semua pesan dari tabel messages
 * - Menghapus pesan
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
// PROSES HAPUS PESAN (POST)
// ===========================================
if (isset($_POST['delete_id'])) {
    $deleteId = (int)$_POST['delete_id'];
    $conn->query("DELETE FROM messages WHERE id = $deleteId");
    header("Location: index.php");
    exit();
}

// ===========================================
// MENGAMBIL SEMUA PESAN
// ===========================================
// Diurutkan dari yang terbaru
$messages = $conn->query("SELECT * FROM messages ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Masuk - Admin HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include '../includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-0 main-content">
            <!-- Enhanced Header -->
            <div class="admin-header-mesh mb-5">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="admin-title-sora fw-bold mb-1">Kotak Pesan</h1>
                        <p class="mb-0 text-muted">Pesan masuk dari pengunjung website</p>
                    </div>
                    
                    <div class="d-md-none position-absolute top-0 end-0 m-4">
                        <button class="btn btn-link text-dark p-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
                            <i class="bi bi-list fs-1"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="px-4">

            <div class="card-modern-table">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-admin mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th class="px-4 py-3" width="5%">#</th>

                                    <th class="px-4 py-3">Isi Pesan</th>
                                    <th class="px-4 py-3 text-end" width="10%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($messages->num_rows > 0): ?>
                                    <?php $i = 1; while ($msg = $messages->fetch_assoc()): ?>
                                    <tr>
                                        <td class="px-4"><?= $i++ ?></td>

                                        <td class="px-4">
                                            <div class="p-3 bg-light rounded-3 fst-italic text-dark">
                                                "<?= nl2br(htmlspecialchars($msg['message'])) ?>"
                                            </div>
                                        </td>
                                        <td class="px-4 text-end">
                                            <form method="POST" onsubmit="return confirm('Hapus pesan ini?');">
                                                <input type="hidden" name="delete_id" value="<?= $msg['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            <i class="bi bi-inbox fs-1 d-block mb-3 opacity-25"></i>
                                            Belum ada pesan rahasia yang masuk.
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
