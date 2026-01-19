<?php
/**
 * ============================================================================
 * ADMIN: BUAT SESI ABSENSI
 * ============================================================================
 * 
 * Form untuk membuat sesi absensi baru untuk suatu kegiatan.
 * Fitur:
 * - Pilih event dari daftar kegiatan yang akan datang
 * - Set waktu kadaluarsa QR Code
 * - Pilih lokasi pada peta (menggunakan Leaflet)
 * - Set radius validasi lokasi (dalam meter)
 * 
 * Setelah sesi dibuat:
 * - Token unik digenerate secara otomatis
 * - QR Code dapat ditampilkan kepada peserta
 * - Peserta harus berada dalam radius untuk bisa absen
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
// MENGAMBIL DAFTAR EVENT YANG BISA DIABSEN
// ===========================================
// Pre-fill event jika ID diberikan via URL
$eventId = $_GET['id'] ?? 0;
// Ambil event yang belum dihapus dan tanggalnya >= hari ini
$events = $conn->query("SELECT id, nama_kegiatan, tanggal FROM kegiatan WHERE deleted_at IS NULL AND tanggal >= CURDATE() ORDER BY tanggal ASC");

// ===========================================
// PROSES SUBMIT FORM (METHOD POST)
// ===========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kegiatan_id = $_POST['kegiatan_id'];
    $valid_until = $_POST['valid_until']; // Format datetime-local
    $lat = $_POST['latitude'];           // Koordinat latitude
    $lng = $_POST['longitude'];          // Koordinat longitude
    $radius = $_POST['radius'];          // Radius validasi dalam meter
    
    // Generate token unik yang aman (32 karakter hex)
    $token = bin2hex(random_bytes(16));
    
    // Menyimpan sesi absensi ke database
    $stmt = $conn->prepare("INSERT INTO absensi_sesi (kegiatan_id, token, valid_until, center_lat, center_lng, radius_meter, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
    $stmt->bind_param('issddi', $kegiatan_id, $token, $valid_until, $lat, $lng, $radius);
    
    if ($stmt->execute()) {
        // Redirect ke halaman view sesi setelah berhasil
        $sessionId = $conn->insert_id;
        header("Location: view_session.php?id=$sessionId");
        exit;
    } else {
        $error = "Gagal membuat sesi: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Sesi Absensi - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    <!-- Leaflet for Map Picking -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <style>
        #map { height: 300px; border-radius: 12px; }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-0">
            <!-- Enhanced Header -->
            <div class="admin-header-mesh mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <a href="index.php" class="btn btn-sm btn-outline-dark rounded-circle" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                                <i class="bi bi-arrow-left"></i>
                            </a>
                            <span class="text-muted small fw-medium">Kembali ke Daftar Sesi</span>
                        </div>
                        <h1 class="admin-title-sora fw-bold mb-1">Buat Sesi Absensi</h1>
                        <p class="mb-0 text-muted">Generate QR Code absensi untuk kegiatan hari ini</p>
                    </div>
                </div>
            </div>

            <div class="px-4 pb-5">
                <div class="row">
                    <div class="col-lg-8">
                        <form method="POST">
                            <!-- Card Content remains same, but adjusting button below -->
                        <div class="card-modern-table shadow-sm mb-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-3">1. Pilih Event & Waktu</h5>
                                <div class="mb-3">
                                    <label class="form-label">Kegiatan</label>
                                    <select name="kegiatan_id" class="form-select" required>
                                        <option value="">-- Pilih Event --</option>
                                        <?php while($ev = $events->fetch_assoc()): ?>
                                            <option value="<?= $ev['id'] ?>" <?= $eventId == $ev['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($ev['nama_kegiatan']) ?> (<?= $ev['tanggal'] ?>)
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Valid Hingga</label>
                                    <input type="datetime-local" name="valid_until" class="form-control" required value="<?= date('Y-m-d\TH:i', strtotime('+4 hours')) ?>">
                                    <div class="form-text">QR Code akan kadaluarsa setelah waktu ini.</div>
                                </div>
                            </div>
                        </div>

                        <div class="card-modern-table shadow-sm mb-4">
                            <div class="card-body p-4">
                                <h5 class="fw-bold mb-3">2. Tentukan Lokasi Validasi</h5>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <p class="text-secondary small mb-0">Klik peta atau gunakan tombol untuk lokasi saat ini.</p>
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" onclick="useMyLocation()">
                                        <i class="bi bi-geo-alt-fill me-1"></i> Gunakan Lokasi Saya
                                    </button>
                                </div>
                                
                                <div id="map" class="mb-3"></div>
                                
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold">Latitude</label>
                                        <input type="text" name="latitude" id="lat" class="form-control bg-light" readonly required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold">Longitude</label>
                                        <input type="text" name="longitude" id="lng" class="form-control bg-light" readonly required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold">Radius (Meter)</label>
                                        <input type="number" name="radius" class="form-control" value="100" min="10" max="5000">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-custom w-100 py-3 hover-lift fw-bold fs-5 shadow-lg">
                            <i class="bi bi-qr-code-scan me-2"></i> Aktifkan Sesi Absensi
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    // Initialize Map (Default: STT NF Depok)
    var map = L.map('map').setView([-6.362140, 106.824925], 16);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    var marker;
    
    // Helper to update marker and inputs
    function updateLocation(lat, lng) {
        if (marker) map.removeLayer(marker);
        marker = L.marker([lat, lng]).addTo(map);
        map.setView([lat, lng], 18);
        
        document.getElementById('lat').value = lat.toFixed(6);
        document.getElementById('lng').value = lng.toFixed(6);
    }

    // Map Click Event
    map.on('click', function(e) {
        updateLocation(e.latlng.lat, e.latlng.lng);
    });

    // Button Click Event
    function useMyLocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(pos) {
                updateLocation(pos.coords.latitude, pos.coords.longitude);
            }, function(error) {
                alert('Gagal mendapatkan lokasi. Pastikan GPS aktif dan izin diberikan.');
            });
        } else {
            alert('Browser Anda tidak mendukung Geolocation.');
        }
    }

    // Auto-detect on load (optional, keeping for convenience)
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(pos) {
            // Just center map, don't set marker yet unless user clicks or confirms
            map.setView([pos.coords.latitude, pos.coords.longitude], 16);
        });
    }
</script>
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
