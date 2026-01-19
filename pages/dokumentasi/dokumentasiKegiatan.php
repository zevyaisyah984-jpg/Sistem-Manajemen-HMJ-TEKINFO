<?php
if (!isset($conn)) {
    include '../../config/db_config.php';
}

// Fetch all documentation records
$result = false;
try {
    $result = $conn->query("SELECT d.*, k.nama_kegiatan FROM dokumentasi d 
                            LEFT JOIN kegiatan k ON d.kegiatan_id = k.id 
                            WHERE d.deleted_at IS NULL 
                            ORDER BY d.created_at DESC");
} catch(Exception $e) {
    // silent
}

// Handle messages
$successMsg = '';
$errorMsg = '';
if (isset($_GET['status'])) {
    switch ($_GET['status']) {
        case 'added':
            $successMsg = 'Dokumentasi berhasil ditambahkan!';
            break;
        case 'updated':
            $successMsg = 'Dokumentasi berhasil diperbarui!';
            break;
        case 'deleted':
            $successMsg = 'Dokumentasi berhasil dihapus!';
            break;
        case 'delete_failed':
            $errorMsg = 'Gagal menghapus dokumentasi!';
            break;
    }
}
?>
<?php include '../../layout/header.php'; ?>

<div class="container">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4">
        <div class="text-center text-md-start mb-3 mb-md-0">
            <h2 class="display-6 fw-bold text-warning mb-1">Kelola Dokumentasi</h2>
            <p class="text-secondary mb-0">Upload dan kelola foto dokumentasi kegiatan</p>
        </div>
        <a href="dokumentasiKegiatan_tambah.php" class="btn btn-warning">
            <i class="bi bi-plus-lg me-1"></i> Tambah Dokumentasi
        </a>
    </div>

    <!-- Success Message -->
    <?php if ($successMsg): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i> <?= htmlspecialchars($successMsg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Error Message -->
    <?php if ($errorMsg): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i> <?= htmlspecialchars($errorMsg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Table -->
    <div class="card border-warning">
        <div class="table-responsive">
            <table class="table table-dark table-hover mb-0">
                <thead>
                    <tr class="text-warning text-uppercase small">
                        <th style="width: 50px;">No</th>
                        <th style="width: 100px;">Foto</th>
                        <th>Judul</th>
                        <th>Kegiatan</th>
                        <th>Tanggal</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result && $result->num_rows > 0) {
                        $no = 1;
                        while ($row = $result->fetch_assoc()) {
                            $foto_path = !empty($row['foto']) ? "../../assets/uploads/dokumentasi/" . $row['foto'] : null;
                    ?>
                        <tr>
                            <td class="text-secondary"><?= $no++ ?></td>
                            <td>
                                <?php if ($foto_path): ?>
                                    <img src="<?= htmlspecialchars($foto_path) ?>" alt="Foto" class="rounded" style="width: 60px; height: 60px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-secondary rounded d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                        <i class="bi bi-image text-dark"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold text-white"><?= htmlspecialchars($row['judul']) ?></td>
                            <td class="text-secondary"><?= htmlspecialchars($row['nama_kegiatan'] ?? '-') ?></td>
                            <td class="text-secondary">
                                <i class="bi bi-calendar text-warning me-1"></i>
                                <?= date('d M Y', strtotime($row['tanggal'])) ?>
                            </td>
                            <td class="text-center">
                                <a href="dokumentasiKegiatan_edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button onclick="if(confirm('Yakin ingin menghapus?')) location.href='dokumentasiKegiatan_hapus.php?id=<?= $row['id'] ?>'" class="btn btn-sm btn-outline-danger" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php
                        }
                    } else {
                    ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-images text-secondary" style="font-size: 3rem;"></i>
                                <p class="text-secondary mb-0 mt-2">Belum ada dokumentasi</p>
                                <a href="dokumentasiKegiatan_tambah.php" class="btn btn-warning btn-sm mt-3">
                                    <i class="bi bi-plus-lg me-1"></i> Tambah Dokumentasi Pertama
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../layout/footer.php'; ?>
