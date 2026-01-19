<?php
/**
 * ============================================================================
 * ADMIN: KELOLA FOTO DOKUMENTASI
 * ============================================================================
 * 
 * Halaman untuk upload dan mengelola foto dokumentasi event.
 * Juga menangani laporan event (web-generated dan uploaded).
 * 
 * Fitur:
 * - Upload multiple foto dokumentasi
 * - Hapus foto dokumentasi
 * - Generate laporan otomatis (web version)
 * - Upload laporan manual (PDF)
 * - Preview galeri dengan lightbox
 * 
 * Parameter URL: id (ID event)
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login dan harus role admin
requireAuth();
requireRole('admin');

// ===========================================
// PERSIAPAN DIREKTORI
// ===========================================
$docDir = __DIR__ . '/../../assets/uploads/documentation/';
$reportDir = __DIR__ . '/../../assets/uploads/reports/';
if (!is_dir($docDir)) mkdir($docDir, 0777, true);
if (!is_dir($reportDir)) mkdir($reportDir, 0777, true);

// Mengambil ID event dari URL
$id = $_GET['id'] ?? 0;

// ===========================================
// MENGAMBIL DATA EVENT
// ===========================================
$stmt = $conn->prepare("SELECT * FROM kegiatan WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

// Jika event tidak ditemukan
if (!$event) die('Event not found');

// ===========================================
// HANDLE HAPUS FOTO
// ===========================================
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['photo_id'])) {
    $pid = $_GET['photo_id'];
    $stmt = $conn->prepare("SELECT file_path FROM dokumentasi_foto WHERE id = ?");
    $stmt->bind_param('i', $pid);
    $stmt->execute();
    $photo = $stmt->get_result()->fetch_assoc();
    
    if ($photo) {
        // Delete file
        $fullPath = __DIR__ . '/../../' . $photo['file_path'];
        if (file_exists($fullPath)) unlink($fullPath);
        
        // Delete DB
        $conn->query("DELETE FROM dokumentasi_foto WHERE id = $pid");
    }
    header("Location: upload.php?id=$id&msg=deleted");
    exit;
}

// Handle Delete Web Report (auto-generated)
if (isset($_GET['action']) && $_GET['action'] == 'delete_web_report') {
    if ($event['report_file_path']) {
        $fullPath = __DIR__ . '/../../' . $event['report_file_path'];
        if (file_exists($fullPath)) unlink($fullPath);
        
        $stmt = $conn->prepare("UPDATE kegiatan SET report_file_path = NULL WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
    }
    header("Location: upload.php?id=$id&msg=web_report_deleted");
    exit;
}

// Handle Delete Uploaded Report
if (isset($_GET['action']) && $_GET['action'] == 'delete_uploaded_report') {
    if (isset($event['report_uploaded_path']) && $event['report_uploaded_path']) {
        $fullPath = __DIR__ . '/../../' . $event['report_uploaded_path'];
        if (file_exists($fullPath)) unlink($fullPath);
        
        $stmt = $conn->prepare("UPDATE kegiatan SET report_uploaded_path = NULL WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
    }
    header("Location: upload.php?id=$id&msg=uploaded_report_deleted");
    exit;
}

// Handle Upload
// Handle Upload
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Handle Uploaded Report (manual upload - saved to report_uploaded_path)
    if (isset($_FILES['report_uploaded']) && $_FILES['report_uploaded']['error'] === 0) {
        $rName = $_FILES['report_uploaded']['name'];
        $rTmp = $_FILES['report_uploaded']['tmp_name'];
        $rExt = strtolower(pathinfo($rName, PATHINFO_EXTENSION));
        
        if ($rExt === 'pdf') {
            $newReportName = 'uploaded_' . $id . '_' . time() . '.pdf';
            if (move_uploaded_file($rTmp, $reportDir . $newReportName)) {
                $dbReportPath = 'assets/uploads/reports/' . $newReportName;
                
                // Remove old uploaded report if exists
                if (isset($event['report_uploaded_path']) && $event['report_uploaded_path']) {
                    $oldPath = __DIR__ . '/../../' . $event['report_uploaded_path'];
                    if (file_exists($oldPath)) unlink($oldPath);
                }

                $stmt = $conn->prepare("UPDATE kegiatan SET report_uploaded_path = ? WHERE id = ?");
                $stmt->bind_param('si', $dbReportPath, $id);
                $stmt->execute();
                $success .= "Laporan Upload berhasil disimpan. <br>";
                
                // Refresh event data
                $stmt = $conn->prepare("SELECT * FROM kegiatan WHERE id = ?");
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $event = $stmt->get_result()->fetch_assoc();
            }
        } else {
            $error .= "File laporan harus format PDF. <br>";
        }
    }

    // 2. Handle Photos Upload
    if (isset($_FILES['photos']) && count($_FILES['photos']['name']) > 0) {
        $count = count($_FILES['photos']['name']);
    $successCount = 0;
    
    for ($i = 0; $i < $count; $i++) {
        if ($_FILES['photos']['error'][$i] === 0) {
            $fileName = $_FILES['photos']['name'][$i];
            $fileSize = $_FILES['photos']['size'][$i];
            $fileTmp = $_FILES['photos']['tmp_name'][$i];
            $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            
            // 1. Validate Extension
            $allowed = ['jpg', 'jpeg', 'png'];
            if (!in_array($fileType, $allowed)) {
                $error .= "File '$fileName' bukan gambar (jpg/jpeg/png). <br>";
                continue;
            }
            
            // 2. Validate Size (2MB)
            if ($fileSize > 2 * 1024 * 1024) {
                $error .= "File '$fileName' terlalu besar (> 2MB). <br>";
                continue;
            }
            
            // Process Upload
            $newFileName = 'doc_' . $id . '_' . time() . '_' . $i . '.' . $fileType;
            if (move_uploaded_file($fileTmp, $docDir . $newFileName)) {
                $dbPath = 'assets/uploads/documentation/' . $newFileName;
                $stmt = $conn->prepare("INSERT INTO dokumentasi_foto (kegiatan_id, file_path) VALUES (?, ?)");
                $stmt->bind_param('is', $id, $dbPath);
                $stmt->execute();
                $successCount++;
            }
        }
    }
    
    if ($successCount > 0) {
        $success = "Berhasil mengupload $successCount foto.";
    }
    }
    
    // Redirect to prevent resubmission
    // header("Location: upload.php?id=$id&msg=uploaded");
    // exit;
}

// Fetch Photos
$photos = $conn->query("SELECT * FROM dokumentasi_foto WHERE kegiatan_id = $id ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Foto - <?= htmlspecialchars($event['nama_kegiatan']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/lightbox2@2.11.4/dist/css/lightbox.min.css" rel="stylesheet" />
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="admin-header d-flex justify-content-between align-items-center mb-4">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-link link-dark d-md-none p-0 text-decoration-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                        <i class="bi bi-list fs-2"></i>
                    </button>
                    <div>
                        <h1 class="display-6 fw-bold mb-1 text-dark">Kelola Foto</h1>
                        <p class="text-secondary mb-0 fw-medium">Event: <span class="fw-bold text-primary"><?= htmlspecialchars($event['nama_kegiatan']) ?></span></p>
                    </div>
                </div>
                <a href="index.php" class="btn btn-back">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </a>
            </div>

            <!-- Alerts -->
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show border-0 rounded-4 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <strong>Gagal!</strong><br>
                    <?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show border-0 rounded-4 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> <strong>Sukses!</strong> <?= $success ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Upload Area -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4 text-center">
                    <h5 class="fw-bold mb-3">Upload Dokumentasi</h5>
                    <form method="POST" enctype="multipart/form-data" class="p-4 border border-2 border-dashed rounded-4 bg-light">
                        <i class="bi bi-cloud-arrow-up display-4 text-primary opacity-50 mb-3 d-block"></i>
                        <p class="text-muted mb-3">Pilih foto atau drag & drop disini</p>
                        
                        <input type="file" name="photos[]" id="fileInput" class="form-control d-none" multiple accept="image/png, image/jpeg, image/jpg" required onchange="this.form.submit()">
                        <label for="fileInput" class="btn btn-primary rounded-pill px-4 fw-bold">
                            Pilih Foto
                        </label>
                        <div class="form-text mt-3 text-muted small">
                            Format Support: JPG, PNG, JPEG. Maksimal 2MB/file.
                        </div>
                    </form>
                </div>
            </div>

            <!-- Dual Report Section -->
            <div class="row g-4 mb-4">
                <!-- Section 1: Laporan Versi Web (Auto-Generate) -->
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-header bg-gradient text-white py-3 px-4 border-0" style="background: linear-gradient(135deg, #f97316, #fb923c); border-radius: 16px 16px 0 0;">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle bg-white bg-opacity-25 d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                    <i class="bi bi-cpu text-white"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-bold">Laporan Versi Web</h6>
                                    <small class="opacity-75">Auto-generate dari sistem</small>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <?php if ($event['report_file_path']): ?>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; background: #dcfce7;">
                                        <i class="bi bi-file-earmark-pdf-fill fs-4 text-success"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-1 text-success"><i class="bi bi-check-circle-fill me-1"></i>Tersedia</h6>
                                        <small class="text-muted"><?= basename($event['report_file_path']) ?></small>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="<?= BASE_URL ?><?= $event['report_file_path'] ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                        <i class="bi bi-eye me-1"></i> Lihat
                                    </a>
                                    <a href="<?= BASE_URL ?><?= $event['report_file_path'] ?>" download class="btn btn-outline-success btn-sm rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i> Download
                                    </a>
                                    <a href="?id=<?= $id ?>&action=delete_web_report" class="btn btn-outline-danger btn-sm rounded-pill px-3" onclick="return confirm('Hapus laporan web?')">
                                        <i class="bi bi-trash me-1"></i> Hapus
                                    </a>
                                    <a href="generate_report.php?id=<?= $id ?>" class="btn btn-warning btn-sm rounded-pill px-3" onclick="return confirm('Generate ulang?')">
                                        <i class="bi bi-arrow-repeat me-1"></i> Generate Ulang
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-3">
                                    <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                        <i class="bi bi-file-earmark-pdf fs-3 text-secondary"></i>
                                    </div>
                                    <p class="text-muted mb-3">Belum ada laporan web</p>
                                    <a href="generate_report.php?id=<?= $id ?>" class="btn btn-success rounded-pill px-4">
                                        <i class="bi bi-magic me-1"></i> Generate Otomatis
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer bg-light border-0 px-4 py-2">
                            <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Dibuat otomatis dari data sistem</small>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Laporan Versi Upload (Manual) -->
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-header bg-gradient text-white py-3 px-4 border-0" style="background: linear-gradient(135deg, #3b82f6, #60a5fa); border-radius: 16px 16px 0 0;">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle bg-white bg-opacity-25 d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                    <i class="bi bi-cloud-arrow-up text-white"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-bold">Laporan Versi Upload</h6>
                                    <small class="opacity-75">Upload manual dari luar</small>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <?php if (isset($event['report_uploaded_path']) && $event['report_uploaded_path']): ?>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; background: #dbeafe;">
                                        <i class="bi bi-file-earmark-pdf-fill fs-4 text-primary"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-1 text-primary"><i class="bi bi-check-circle-fill me-1"></i>Tersedia</h6>
                                        <small class="text-muted"><?= basename($event['report_uploaded_path']) ?></small>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="<?= BASE_URL ?><?= $event['report_uploaded_path'] ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                        <i class="bi bi-eye me-1"></i> Lihat
                                    </a>
                                    <a href="<?= BASE_URL ?><?= $event['report_uploaded_path'] ?>" download class="btn btn-outline-success btn-sm rounded-pill px-3">
                                        <i class="bi bi-download me-1"></i> Download
                                    </a>
                                    <a href="?id=<?= $id ?>&action=delete_uploaded_report" class="btn btn-outline-danger btn-sm rounded-pill px-3" onclick="return confirm('Hapus laporan upload?')">
                                        <i class="bi bi-trash me-1"></i> Hapus
                                    </a>
                                    <form method="POST" enctype="multipart/form-data" class="d-inline">
                                        <input type="file" name="report_uploaded" id="reportUploadedReplace" class="d-none" accept="application/pdf" onchange="this.form.submit()">
                                        <label for="reportUploadedReplace" class="btn btn-primary btn-sm rounded-pill px-3 mb-0">
                                            <i class="bi bi-arrow-repeat me-1"></i> Ganti File
                                        </label>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-3">
                                    <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                                        <i class="bi bi-cloud-arrow-up fs-3 text-secondary"></i>
                                    </div>
                                    <p class="text-muted mb-3">Belum ada laporan upload</p>
                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="file" name="report_uploaded" id="reportUploadedNew" class="d-none" accept="application/pdf" onchange="this.form.submit()">
                                        <label for="reportUploadedNew" class="btn btn-primary rounded-pill px-4 mb-0">
                                            <i class="bi bi-upload me-1"></i> Upload PDF
                                        </label>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer bg-light border-0 px-4 py-2">
                            <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Unggah file PDF dari komputer</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gallery Grid -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Galeri Foto <span class="badge bg-secondary rounded-pill ms-2"><?= $photos->num_rows ?></span></h5>
            </div>

            <div class="row g-3">
                <?php if ($photos->num_rows > 0): ?>
                    <?php while($p = $photos->fetch_assoc()): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden position-relative group-hover">
                            <div class="ratio ratio-1x1">
                                <a href="<?= BASE_URL ?><?= $p['file_path'] ?>" data-lightbox="event-gallery" data-title="Dokumentasi">
                                    <img src="<?= BASE_URL ?><?= $p['file_path'] ?>" class="w-100 h-100 object-fit-cover" alt="Doc">
                                </a>
                            </div>
                            
                            <!-- Overlay Action -->
                            <div class="position-absolute top-0 end-0 p-2">
                                <a href="?id=<?= $id ?>&action=delete&photo_id=<?= $p['id'] ?>" 
                                   class="btn btn-light btn-sm rounded-circle shadow-sm text-danger opacity-75 hover-opacity-100"
                                   onclick="return confirm('Hapus foto ini permanently?')" title="Hapus Foto">
                                    <i class="bi bi-trash-fill"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <div class="opacity-50 mb-3">
                            <i class="bi bi-images display-1 text-secondary"></i>
                        </div>
                        <h5 class="text-muted fw-bold">Belum Ada Dokumentasi</h5>
                        <p class="text-secondary small">Yuk, upload foto pertama untuk event ini!</p>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lightbox2@2.11.4/dist/js/lightbox.min.js"></script>
</body>
</html>
