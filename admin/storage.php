<?php
require_once __DIR__ . '/../config/db_config.php';
require_once __DIR__ . '/../config/auth.php';

requireAuth();
requireRole('admin');

$uploadDir = __DIR__ . '/../assets/uploads/';
$success_msg = '';
$error_msg = '';

// Handle Cleanup Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'cleanup_orphan') {
        $folder = $_POST['folder'] ?? '';
        $allowedFolders = ['ktm', 'absensi', 'documentation', 'dokumentasi', 'payments'];
        
        if (in_array($folder, $allowedFolders)) {
            $deleted = 0;
            $folderPath = $uploadDir . $folder . '/';
            
            if (is_dir($folderPath)) {
                $files = glob($folderPath . '*');
                foreach ($files as $file) {
                    if (is_file($file)) {
                        $filename = basename($file);
                        
                        // Check if file is orphan (not referenced in any active record)
                        $isOrphan = true;
                        
                        if ($folder === 'ktm' || $folder === 'payments') {
                            $stmt = $conn->prepare("SELECT COUNT(*) as c FROM pendaftaran_kegiatan p JOIN kegiatan k ON p.kegiatan_id = k.id WHERE p.kartu_mahasiswa_path LIKE ? AND k.deleted_at IS NULL");
                            $search = '%' . $filename . '%';
                            $stmt->bind_param('s', $search);
                            $stmt->execute();
                            $isOrphan = $stmt->get_result()->fetch_assoc()['c'] == 0;
                        } elseif ($folder === 'absensi') {
                            $stmt = $conn->prepare("SELECT COUNT(*) as c FROM absensi_logs WHERE foto_path LIKE ?");
                            $search = '%' . $filename . '%';
                            $stmt->bind_param('s', $search);
                            $stmt->execute();
                            $isOrphan = $stmt->get_result()->fetch_assoc()['c'] == 0;
                        } elseif ($folder === 'documentation' || $folder === 'dokumentasi') {
                            $stmt = $conn->prepare("SELECT COUNT(*) as c FROM dokumentasi_foto df JOIN kegiatan k ON df.kegiatan_id = k.id WHERE df.file_path LIKE ? AND k.deleted_at IS NULL");
                            $search = '%' . $filename . '%';
                            $stmt->bind_param('s', $search);
                            $stmt->execute();
                            $isOrphan = $stmt->get_result()->fetch_assoc()['c'] == 0;
                        }
                        
                        if ($isOrphan) {
                            unlink($file);
                            $deleted++;
                        }
                    }
                }
            }
            $success_msg = "Berhasil menghapus $deleted file orphan dari folder $folder.";
        }
    }
}

// Calculate folder sizes
function getFolderSize($path) {
    $size = 0;
    $count = 0;
    if (is_dir($path)) {
        $files = glob($path . '*');
        foreach ($files as $file) {
            if (is_file($file)) {
                $size += filesize($file);
                $count++;
            }
        }
    }
    return ['size' => $size, 'count' => $count];
}

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}

$folders = [
    'ktm' => ['name' => 'Kartu Tanda Mahasiswa', 'icon' => 'person-vcard', 'cleanable' => true],
    'absensi' => ['name' => 'Bukti Absensi', 'icon' => 'camera', 'cleanable' => true],
    'documentation' => ['name' => 'Dokumentasi Event', 'icon' => 'images', 'cleanable' => true],
    'payments' => ['name' => 'Bukti Pembayaran', 'icon' => 'credit-card', 'cleanable' => true],
];

$totalSize = 0;
$totalFiles = 0;
foreach ($folders as $key => &$folder) {
    $stats = getFolderSize($uploadDir . $key . '/');
    $folder['size'] = $stats['size'];
    $folder['count'] = $stats['count'];
    $totalSize += $stats['size'];
    $totalFiles += $stats['count'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Storage Manager - Admin HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-link link-dark d-md-none p-0 text-decoration-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
                        <i class="bi bi-list fs-2"></i>
                    </button>
                    <h1 class="h2 fw-bold text-dark mb-0">Storage Manager</h1>
                </div>
            </div>

            <?php if ($success_msg): ?>
                <div class="alert alert-success alert-dismissible fade show border-0 rounded-4 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> <?= $success_msg ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error_msg): ?>
                <div class="alert alert-danger alert-dismissible fade show border-0 rounded-4 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-circle-fill me-2"></i> <?= $error_msg ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Storage Overview -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h5 class="fw-bold mb-1">Total Penggunaan Storage</h5>
                            <p class="text-muted mb-0">Folder uploads berisi <?= $totalFiles ?> file</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <h2 class="fw-bold text-primary mb-0"><?= formatBytes($totalSize) ?></h2>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Warning -->
            <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4">
                <div class="d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
                    <div>
                        <strong>Perhatian!</strong> Cleanup hanya menghapus file "orphan" yang tidak terhubung dengan data aktif. File yang masih digunakan tidak akan terhapus.
                    </div>
                </div>
            </div>

            <!-- Folder List -->
            <div class="row g-4">
                <?php foreach ($folders as $key => $folder): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px;">
                                    <i class="bi bi-<?= $folder['icon'] ?> fs-5 text-primary"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-0"><?= $folder['name'] ?></h6>
                                    <small class="text-muted"><?= $key ?>/</small>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between mb-3">
                                <div>
                                    <div class="fw-bold"><?= formatBytes($folder['size']) ?></div>
                                    <small class="text-muted"><?= $folder['count'] ?> file</small>
                                </div>
                            </div>
                            
                            <?php if ($folder['cleanable']): ?>
                                <form method="POST" onsubmit="return confirm('Yakin ingin membersihkan file orphan di folder <?= $folder['name'] ?>?');">
                                    <input type="hidden" name="action" value="cleanup_orphan">
                                    <input type="hidden" name="folder" value="<?= $key ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill w-100">
                                        <i class="bi bi-trash me-1"></i> Bersihkan Orphan
                                    </button>
                                </form>
                            <?php else: ?>
                                <button class="btn btn-light btn-sm rounded-pill w-100" disabled>
                                    <i class="bi bi-lock me-1"></i> Tidak Dapat Dihapus
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
