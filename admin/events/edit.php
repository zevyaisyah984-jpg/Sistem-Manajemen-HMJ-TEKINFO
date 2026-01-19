<?php
/**
 * ============================================================================
 * ADMIN: EDIT EVENT
 * ============================================================================
 * 
 * Form untuk mengubah data kegiatan/event yang sudah ada.
 * Fitur:
 * - Edit info dasar: nama, deskripsi, tanggal, waktu, lokasi
 * - Update banner, QRIS, dan template sertifikat
 * - Ubah status pendaftaran (buka/tutup)
 * - Tandai event selesai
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
// MENGAMBIL DATA EVENT
// ===========================================
$id = $_GET['id'] ?? 0;
$stmt = $conn->prepare("SELECT * FROM kegiatan WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

// Jika event tidak ditemukan
if (!$event) die('Event not found');

$error = '';

// ===========================================
// PROSES UPDATE EVENT (METHOD POST)
// ===========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama']);
    $deskripsi = trim($_POST['deskripsi']);
    $tanggal = $_POST['tanggal'];
    $waktu = $_POST['waktu'];
    $lokasi = trim($_POST['lokasi']);
    
    // File Upload (Banner Update)
    $bannerPath = $event['banner_path'];
    if (!empty($_FILES['banner']['name'])) {
        $targetDir = __DIR__ . '/../../assets/uploads/events/';
        $fileName = 'event_' . time() . '_' . basename($_FILES['banner']['name']);
        if (move_uploaded_file($_FILES['banner']['tmp_name'], $targetDir . $fileName)) {
            $bannerPath = 'assets/uploads/events/' . $fileName;
        }
    }

    // QRIS Upload (Optional Update)
    $qrisPath = $event['qris_path'];
    if (!empty($_FILES['qris']['name'])) {
        $targetDir = __DIR__ . '/../../assets/uploads/qris/';
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        
        // Remove spaces from filename to prevent URL encoding issues
        $originalName = str_replace(' ', '_', basename($_FILES['qris']['name']));
        $fileName = 'qris_' . time() . '_' . $originalName;
        
        if (move_uploaded_file($_FILES['qris']['tmp_name'], $targetDir . $fileName)) {
            $qrisPath = 'assets/uploads/qris/' . $fileName;
        }
    }

    // 4. Handle Certificate BG Update
    $certBgPath = $event['sertifikat_bg'] ?? null; // Keep old bg by default
    if (!empty($_FILES['sertifikat_bg']['name'])) {
        $targetDir = __DIR__ . '/../../assets/uploads/certificates/templates/';
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        
        $fileName = 'cert_bg_' . time() . '_' . basename($_FILES['sertifikat_bg']['name']);
        if (move_uploaded_file($_FILES['sertifikat_bg']['tmp_name'], $targetDir . $fileName)) {
            // Delete old file if exists
            if (!empty($event['sertifikat_bg']) && file_exists(__DIR__ . '/../../' . $event['sertifikat_bg'])) {
                unlink(__DIR__ . '/../../' . $event['sertifikat_bg']);
            }
            $certBgPath = 'assets/uploads/certificates/templates/' . $fileName;
        }
    }

    if (!$error) {
        $is_sertifikat = isset($_POST['is_sertifikat']) ? 1 : 0;
        $harga_tiket = isset($_POST['harga_tiket']) ? (int)$_POST['harga_tiket'] : 0;
        $payment_info = trim($_POST['payment_info']);
        $status_pendaftaran = $_POST['status_pendaftaran'];
        $is_finished = isset($_POST['is_finished']) ? (int)$_POST['is_finished'] : 0;
        
        $sql = "UPDATE kegiatan SET 
                nama_kegiatan = ?, 
                deskripsi = ?, 
                tanggal = ?, 
                waktu = ?, 
                lokasi = ?, 
                banner_path = ?,
                qris_path = ?,
                status_pendaftaran = ?,
                is_sertifikat = ?,
                sertifikat_bg = ?,
                harga_tiket = ?,
                payment_info = ?,
                is_finished = ?
                WHERE id = ?";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssssssssisisii', $nama, $deskripsi, $tanggal, $waktu, $lokasi, $bannerPath, $qrisPath, $status_pendaftaran, $is_sertifikat, $certBgPath, $harga_tiket, $payment_info, $is_finished, $id);
        
        if ($stmt->execute()) {
            echo "
            <!DOCTYPE html>
            <html>
            <head>
                <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
                <style>body { font-family: sans-serif; }</style>
            </head>
            <body>
            <script>
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Event berhasil diperbarui!',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#F97316'
                }).then((result) => {
                    window.location = 'index.php';
                });
            </script>
            </body>
            </html>";
            exit;
        } else {
            $error = "Database Error: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event - Admin HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Quill CSS -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <link href="../../assets/css/custom.css?v=<?= time() ?>" rel="stylesheet">
    <style>
        /* Quill Editors Customization */
        .ql-container {
            border-bottom-left-radius: 12px;
            border-bottom-right-radius: 12px;
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
        }
        .ql-toolbar {
            border-top-left-radius: 12px;
            border-top-right-radius: 12px;
            background-color: #f8f9fa;
        }
        /* Mobile Sticky Fixes */
        @media (max-width: 768px) {
            .mobile-bottom-spacer { height: 80px; }
        }
        /* Required Label Indicator */
        .form-label.required::after {
            content: " *";
            color: var(--danger);
            font-weight: bold;
        }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5 py-5">
            <div class="admin-header d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="display-6 fw-bold mb-1 text-dark">Edit Event</h1>
                    <p class="text-secondary mb-0 fw-medium">Perbarui informasi kegiatan HMJ TEKINFO</p>
                </div>
                <!-- Back Button -->
                <a href="index.php" class="btn btn-back">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-4"><?= $error ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" id="editEventForm">
                <div class="row g-4 mb-5">
                    <!-- Left Column: Primary Content -->
                    <div class="col-lg-8">
                        <div class="card card-saas p-4 mb-4">
                            <h5 class="fw-bold mb-4 border-bottom pb-3">Informasi Dasar</h5>
                            
                            <div class="mb-4">
                                <label class="form-label required">Nama Kegiatan</label>
                                <input type="text" name="nama" class="form-control input-modern" required value="<?= htmlspecialchars($event['nama_kegiatan']) ?>">
                                <div class="form-text small text-muted mt-2">Gunakan nama yang menarik dan deskriptif.</div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label required">Deskripsi Lengkap</label>
                                <div id="editor-container" style="height: 250px;"></div>
                                <textarea name="deskripsi" id="deskripsi-hidden" class="d-none" required><?= htmlspecialchars($event['deskripsi']) ?></textarea>
                            </div>

                            <div class="row g-4">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label required">Tanggal Pelaksanaan</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0 rounded-start-3"><i class="bi bi-calendar3 text-primary"></i></span>
                                        <input type="date" name="tanggal" class="form-control input-modern border-start-0 rounded-start-0" required value="<?= $event['tanggal'] ?>">
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label required">Waktu Mulai</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0 rounded-start-3"><i class="bi bi-clock text-primary"></i></span>
                                        <input type="time" name="waktu" class="form-control input-modern border-start-0 rounded-start-0" required value="<?= $event['waktu'] ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="form-label required">Lokasi Kegiatan</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0 rounded-start-3"><i class="bi bi-geo-alt text-primary"></i></span>
                                    <input type="text" name="lokasi" class="form-control input-modern border-start-0 rounded-start-0" value="<?= htmlspecialchars($event['lokasi']) ?>" required>
                                </div>
                                <div class="form-text small text-muted mt-2">Tempat pelaksanaan (Fisik atau Link Meeting).</div>
                            </div>
                        </div>

                        <div class="card card-saas p-4">
                            <h5 class="fw-bold mb-4 border-bottom pb-3">Konfigurasi Pembayaran</h5>
                            <div class="alert alert-primary bg-opacity-10 border-0 rounded-4 p-3 mb-4">
                                <div class="d-flex gap-3">
                                    <i class="bi bi-info-circle-fill fs-4 text-primary"></i>
                                    <div class="small">
                                        <p class="mb-0 fw-bold text-dark">Sistem Pembayaran</p>
                                        <span class="text-secondary">Isi harga tiket 0 jika kegiatan bersifat gratis.</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row g-4">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">Harga Tiket (Rp)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0 rounded-start-3 fw-bold">Rp</span>
                                        <input type="number" name="harga_tiket" class="form-control input-modern border-start-0 rounded-start-0" value="<?= $event['harga_tiket'] ?>" min="0">
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">Ganti QRIS (Opsional)</label>
                                    <input type="file" name="qris" class="form-control input-modern" accept="image/*">
                                    <div class="form-text small text-muted mt-2">Upload kode QRIS jika ada biaya pendaftaran.</div>
                                </div>
                                <div class="col-12 mb-2">
                                    <label class="form-label">Instruksi Pembayaran</label>
                                    <textarea name="payment_info" class="form-control input-modern" rows="3" placeholder="Contoh: BCA 1234567890 a.n HIMA TI"><?= htmlspecialchars($event['payment_info'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Right Column: Media & Meta -->
                    <div class="col-lg-4">
                        <div class="card card-saas p-4 mb-4">
                            <h5 class="fw-bold mb-4 border-bottom pb-3">Media & Banner</h5>
                            <div class="mb-4 text-center">
                                <label class="form-label d-block text-start">Banner Saat Ini</label>
                                <div class="upload-zone py-4" onclick="document.getElementById('bannerInput').click()">
                                    <?php if (!empty($event['banner_path'])): ?>
                                        <img src="<?= BASE_URL . $event['banner_path'] ?>" id="bannerCurrent" class="img-fluid rounded-3 mb-2 shadow-sm border" style="max-height: 150px; width: 100%; object-fit: cover;">
                                        <div class="fw-bold text-dark x-small">Klik untuk ganti banner</div>
                                    <?php else: ?>
                                        <i class="bi bi-cloud-arrow-up"></i>
                                        <div class="fw-bold text-dark small mb-1">Upload Banner Event</div>
                                    <?php endif; ?>
                                    <input type="file" name="banner" id="bannerInput" class="d-none" accept="image/*" onchange="previewImage(this, 'bannerPreview')">
                                </div>
                                <div id="bannerPreview" class="mt-3 d-none">
                                    <div class="small fw-bold text-primary mb-2 text-start">Preview Baru:</div>
                                    <img src="" class="img-fluid rounded-3 shadow-sm border" style="max-height: 200px; width: 100%; object-fit: cover;">
                                </div>
                            </div>

                            <div class="mb-2">
                                <div class="form-check form-switch modern-switch p-0 d-flex align-items-center justify-content-between bg-light rounded-4 px-3 py-3 border">
                                    <label class="form-check-label fw-bold mb-0 text-dark ms-0" for="certToggle">
                                        <i class="bi bi-award text-primary me-2"></i>E-Sertifikat
                                    </label>
                                    <input class="form-check-input ms-0 mt-0" style="width: 3em; height: 1.5em; cursor: pointer;" type="checkbox" name="is_sertifikat" id="certToggle" value="1" <?= $event['is_sertifikat'] ? 'checked' : '' ?> onchange="toggleCertUpload()">
                                </div>
                                
                                <div id="certUploadSection" class="mt-3 <?= $event['is_sertifikat'] ? '' : 'd-none' ?> animate-fade-in">
                                    <?php if (!empty($event['sertifikat_bg'])): ?>
                                        <div class="mb-3">
                                            <label class="form-label x-small text-muted">Desain Terpasang:</label>
                                            <img src="<?= BASE_URL . $event['sertifikat_bg'] ?>" class="img-fluid rounded border mb-2" style="max-height: 100px;">
                                        </div>
                                    <?php endif; ?>
                                    <label class="form-label small">Update Template</label>
                                    <div class="upload-zone py-3" onclick="document.getElementById('certBgInput').click()">
                                        <i class="bi bi-image fs-4 mb-2"></i>
                                        <div class="fw-bold text-dark x-small mb-0">Pilih Background Baru</div>
                                        <input type="file" name="sertifikat_bg" id="certBgInput" class="d-none" accept="image/*">
                                    </div>
                                    <div class="form-text x-small mt-2 text-center text-muted italic">Kosongkan jika tidak ganti.</div>
                                </div>
                            </div>
                        </div>

                        <div class="card card-saas p-4 shadow-sm">
                            <h5 class="fw-bold mb-4 border-bottom pb-3">Status Event</h5>
                            
                            <div class="mb-4 mt-2">
                                <label class="form-label">Status Pendaftaran</label>
                                <div class="d-grid gap-2">
                                    <input type="radio" class="btn-check" name="status_pendaftaran" id="statusBuka" value="buka" <?= $event['status_pendaftaran'] == 'buka' ? 'checked' : '' ?> autocomplete="off">
                                    <label class="btn btn-outline-success rounded-pill fw-bold" for="statusBuka">
                                        <i class="bi bi-unlock-fill me-2"></i>Dibuka
                                    </label>

                                    <input type="radio" class="btn-check" name="status_pendaftaran" id="statusTutup" value="tutup" <?= $event['status_pendaftaran'] == 'tutup' ? 'checked' : '' ?> autocomplete="off">
                                    <label class="btn btn-outline-danger rounded-pill fw-bold" for="statusTutup">
                                        <i class="bi bi-lock-fill me-2"></i>Ditutup
                                    </label>
                                </div>
                            </div>

                            <div class="bg-light rounded-4 p-3 mb-2 border">
                                <label class="form-label fw-bold text-dark mb-3">Penyelesaian</label>
                                <div class="d-grid gap-2">
                                    <input type="radio" class="btn-check" name="is_finished" id="statusRunning" value="0" <?= $event['is_finished'] == 0 ? 'checked' : '' ?> autocomplete="off">
                                    <label class="btn btn-outline-primary rounded-pill fw-bold" for="statusRunning">
                                        <i class="bi bi-play-circle me-2"></i>Berjalan / Akan Datang
                                    </label>

                                    <input type="radio" class="btn-check" name="is_finished" id="statusFinished" value="1" <?= $event['is_finished'] == 1 ? 'checked' : '' ?> autocomplete="off">
                                    <label class="btn btn-outline-secondary rounded-pill fw-bold" for="statusFinished">
                                        <i class="bi bi-check-all me-2"></i>Tandai Selesai
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-4 d-none d-md-block">
                            <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill">
                                <i class="bi bi-save2-fill me-2 text-white"></i>Update Event
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Mobile Sticky Actions -->
                <div class="fixed-bottom bg-white border-top p-3 d-md-none shadow-lg text-center" style="z-index: 1050;">
                    <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill">
                        <i class="bi bi-save2-fill me-2"></i>Update Event
                    </button>
                </div>

                <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
                <script>
                    // Initialize Quill editor
                    var quill = new Quill('#editor-container', {
                        theme: 'snow',
                        placeholder: 'Jelaskan detail kegiatan, tujuan, dan manfaat...',
                        modules: {
                            toolbar: [
                                ['bold', 'italic', 'underline', 'strike'],
                                ['blockquote', 'code-block'],
                                [{ 'header': 1 }, { 'header': 2 }],
                                [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                                [{ 'header': [1, 2, 3, 4, false] }],
                                ['clean']
                            ]
                        }
                    });

                    // Load existing content into Quill
                    const existingContent = document.getElementById('deskripsi-hidden').value;
                    quill.root.innerHTML = existingContent;

                    // Sync Quill to Textarea on Submit
                    var form = document.getElementById('editEventForm');
                    form.onsubmit = function() {
                        var desc = document.getElementById('deskripsi-hidden');
                        desc.value = quill.root.innerHTML;
                    };

                    function previewImage(input, previewId) {
                        const preview = document.getElementById(previewId);
                        const img = preview.querySelector('img');
                        const current = document.getElementById('bannerCurrent');
                        if (input.files && input.files[0]) {
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                img.src = e.target.result;
                                preview.classList.remove('d-none');
                                if(current) current.classList.add('opacity-25');
                            }
                            reader.readAsDataURL(input.files[0]);
                        }
                    }

                    function toggleCertUpload() {
                        const toggle = document.getElementById('certToggle');
                        const section = document.getElementById('certUploadSection');
                        if (toggle.checked) {
                            section.classList.remove('d-none');
                        } else {
                            section.classList.add('d-none');
                        }
                    }
                </script>
            </form>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
