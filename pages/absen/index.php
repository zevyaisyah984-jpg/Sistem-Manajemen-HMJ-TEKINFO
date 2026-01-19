<?php
/**
 * ============================================================================
 * HALAMAN ABSENSI (USER)
 * ============================================================================
 * 
 * Halaman untuk user melakukan absensi dengan selfie.
 * User mengakses halaman ini dengan scan QR code dari sesi absensi.
 * 
 * Fitur:
 * - Validasi token sesi absensi
 * - Validasi lokasi GPS (harus dalam radius tertentu)
 * - Ambil foto selfie
 * - Cegah absen ganda
 * 
 * Parameter URL: token (token sesi absensi)
 * AKSES: Wajib login, token harus valid dan aktif
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib login
requireAuth();

$token = $_GET['token'] ?? '';

// ===========================================
// VALIDASI TOKEN SESI
// ===========================================
$stmt = $conn->prepare("
    SELECT s.*, k.nama_kegiatan 
    FROM absensi_sesi s 
    JOIN kegiatan k ON s.kegiatan_id = k.id 
    WHERE s.token = ? AND s.is_active = 1 AND s.valid_until > NOW()
");
$stmt->bind_param('s', $token);
$stmt->execute();
$sesi = $stmt->get_result()->fetch_assoc();

if (!$sesi) {
    die("
    <div style='text-align:center; padding:50px; font-family:sans-serif;'>
        <h1 style='color:red'>QR Code Tidak Valid / Kadaluarsa</h1>
        <p>Silakan minta panitia untuk refresh QR Code.</p>
        <a href='../landing.php'>Kembali ke Beranda</a>
    </div>
    ");
}

// Check if already present
$uid = $_SESSION['user_id']; // isLoggedIn() checked by requireAuth
$check = $conn->query("SELECT id FROM absensi_logs WHERE sesi_id = {$sesi['id']} AND user_id = $uid");
if ($check->num_rows > 0) {
    die("
    <div style='text-align:center; padding:50px; font-family:sans-serif;'>
        <h1 style='color:green'>Anda Sudah Absen!</h1>
        <p>Terima kasih telah hadir di <b>{$sesi['nama_kegiatan']}</b>.</p>
        <a href='../landing.php'>Kembali ke Beranda</a>
    </div>
    ");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Kehadiran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #000; color: white; }
        #camera-container { position: relative; width: 100%; max-width: 480px; margin: 0 auto; overflow: hidden; border-radius: 20px; }
        video { width: 100%; height: auto; transform: scaleX(-1); }
        .overlay { position: absolute; bottom: 20px; left: 0; width: 100%; text-align: center; }
        .shutter-btn { width: 70px; height: 70px; border-radius: 50%; background: white; border: 5px solid rgba(0,0,0,0.2); cursor: pointer; }
        .shutter-btn:active { transform: scale(0.95); }
    </style>
</head>
<body>

<div class="container py-4">
    <div class="text-center mb-4">
        <h5 class="fw-bold mb-1"><?= htmlspecialchars($sesi['nama_kegiatan']) ?></h5>
        <p class="text-white-50 small mb-0">Silakan ambil foto selfie untuk validasi kehadiran.</p>
    </div>

    <!-- Camera View -->
    <div id="camera-interface">
        <div id="camera-container" class="shadow-lg">
            <video id="video" autoplay playsinline></video>
            <canvas id="canvas" style="display:none;"></canvas>
            <div class="overlay">
                <button id="snap" class="shutter-btn"></button>
            </div>
        </div>
        <div class="text-center mt-3">
            <span id="loc-status" class="badge bg-secondary"><span class="spinner-border spinner-border-sm me-1"></span> Mendapatkan Lokasi...</span>
        </div>
    </div>

    <!-- Preview & Submit -->
    <div id="preview-interface" style="display:none;" class="text-center">
        <img id="photo-preview" class="img-fluid rounded-4 mb-3" style="max-width: 480px; transform: scaleX(-1);">
        <div class="d-grid gap-2 px-3">
            <button id="submit-btn" class="btn btn-primary fw-bold py-3 rounded-pill" disabled>
                <span class="spinner-border spinner-border-sm me-2 d-none" id="loading"></span>
                Kirim Absensi
            </button>
            <button id="retake-btn" class="btn btn-outline-light rounded-pill">Ambil Ulang</button>
        </div>
        <div id="error-msg" class="text-danger mt-3 small fw-bold"></div>
    </div>

</div>

<script>
    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const snap = document.getElementById('snap');
    const preview = document.getElementById('photo-preview');
    const locStatus = document.getElementById('loc-status');
    const submitBtn = document.getElementById('submit-btn');
    
    let currentLat = null;
    let currentLng = null;
    let photoData = null;

    // Session Logic (From Database)
    const targetLat = <?= $sesi['center_lat'] ?>;
    const targetLng = <?= $sesi['center_lng'] ?>;
    const maxRadius = <?= $sesi['radius_meter'] ?>;

    function getDistance(lat1, lon1, lat2, lon2) {
        const R = 6371000; // Earth radius in meters
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                  Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                  Math.sin(dLon/2) * Math.sin(dLon/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        return Math.round(R * c);
    }

    // 1. Start Camera
    navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" } })
    .then(stream => { video.srcObject = stream; })
    .catch(err => { alert("Gagal akses kamera: " + err); });

    // 2. Get GPS
    if (navigator.geolocation) {
        navigator.geolocation.watchPosition(
            (pos) => {
                currentLat = pos.coords.latitude;
                currentLng = pos.coords.longitude;
                
                const dist = getDistance(currentLat, currentLng, targetLat, targetLng);
                
                if (dist <= maxRadius) {
                    locStatus.className = 'badge bg-success';
                    locStatus.innerHTML = `<i class="bi bi-geo-alt-fill"></i> Lokasi Valid (${dist}m)`;
                    submitBtn.disabled = false;
                    document.getElementById('error-msg').innerText = ''; // Clear strict errors
                } else {
                    locStatus.className = 'badge bg-warning text-dark';
                    locStatus.innerHTML = `<i class="bi bi-exclamation-triangle"></i> Terlalu Jauh (${dist}m > ${maxRadius}m)`;
                    submitBtn.disabled = true;
                    document.getElementById('error-msg').innerText = `Anda berada ${dist}m dari lokasi. Maksimal ${maxRadius}m.`;
                }
            },
            (err) => {
                locStatus.className = 'badge bg-danger';
                locStatus.innerHTML = 'Gagal deteksi lokasi. Pastikan GPS aktif.';
            },
            { enableHighAccuracy: true }
        );
    }

    // 3. Take Photo
    snap.addEventListener('click', () => {
        if (!currentLat) { alert("Tunggu lokasi terkunci dulu!"); return; }
        
        // Strict check before allowing photo
        const dist = getDistance(currentLat, currentLng, targetLat, targetLng);
        if (dist > maxRadius) {
            alert(`Lokasi Anda terlalu jauh (${dist}m). Silakan mendekat ke lokasi acara.`);
            return;
        }
        
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        photoData = canvas.toDataURL('image/jpeg', 0.8);
        
        preview.src = photoData;
        document.getElementById('camera-interface').style.display = 'none';
        document.getElementById('preview-interface').style.display = 'block';
    });

    // 4. Retake
    document.getElementById('retake-btn').addEventListener('click', () => {
        document.getElementById('camera-interface').style.display = 'block';
        document.getElementById('preview-interface').style.display = 'none';
    });

    // 5. Submit
    submitBtn.addEventListener('click', () => {
        document.getElementById('loading').classList.remove('d-none');
        submitBtn.disabled = true;

        const formData = new FormData();
        formData.append('token', '<?= $token ?>');
        formData.append('photo', photoData);
        formData.append('lat', currentLat);
        formData.append('lng', currentLng);

        fetch('process.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.status === 'valid') {
                alert("Absensi Berhasil! ✅");
                window.close();
                // Optionally redirect
                window.location.href = '../landing.php'; 
            } else {
                // Show error if failed OR rejected
                let msg = data.error || 'Absensi Ditolak.';
                if (data.status === 'rejected') {
                    msg = `Absensi Ditolak: Lokasi Anda terlalu jauh (${data.distance}m).`;
                }
                document.getElementById('error-msg').innerText = msg;
                submitBtn.disabled = false;
                document.getElementById('loading').classList.add('d-none');
            }
        })
        .catch(err => {
            alert("Error: " + err);
            submitBtn.disabled = false;
        });
    });
</script>
</body>
</html>
