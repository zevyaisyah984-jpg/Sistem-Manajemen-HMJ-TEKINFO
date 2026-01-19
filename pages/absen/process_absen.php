<?php
require_once '../../config/db_config.php';
require_once '../../config/auth.php';

if (!isLoggedIn()) die("Unauthorized");

// Verify User is an 'Anggota'
$user_id = $_SESSION['user_id'];
$stmtUser = $conn->prepare("SELECT anggota_id FROM users WHERE id = ?");
$stmtUser->bind_param('i', $user_id);
$stmtUser->execute();
$userProfile = $stmtUser->get_result()->fetch_assoc();

if (empty($userProfile['anggota_id'])) {
    die("Akses Ditolak: Anda bukan anggota resmi.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'];
    
    // Get Session & Event ID
    $stmtSesi = $conn->prepare("SELECT s.*, k.harga_tiket FROM absensi_sesi s JOIN kegiatan k ON s.kegiatan_id = k.id WHERE s.token = ?");
    $stmtSesi->bind_param('s', $token);
    $stmtSesi->execute();
    $session = $stmtSesi->get_result()->fetch_assoc();

    if (!$session) die("Sesi tidak valid.");

    // EXCLUSIVE CHECK: Must be registered and verified (if paid)
    $stmtReg = $conn->prepare("SELECT status_pembayaran FROM pendaftaran_kegiatan WHERE kegiatan_id = ? AND user_id = ?");
    $stmtReg->bind_param('ii', $session['kegiatan_id'], $user_id);
    $stmtReg->execute();
    $registration = $stmtReg->get_result()->fetch_assoc();

    if (!$registration) {
        die("Data anggota tidak ditemukan.");
    }
    if ($registration['status_pembayaran'] != 'verified') {
        die("Status pendaftaran Anda belum diverifikasi (Pending/Rejected).");
    }

    $lat = $_POST['latitude'];
    $lat = $_POST['latitude'];
    $lng = $_POST['longitude'];
    
    // Validate Inputs
    if (empty($token) || empty($lat) || empty($lng) || empty($_FILES['foto'])) {
        die("Data tidak lengkap.");
    }

    // Get Session Info
    $stmt = $conn->prepare("SELECT * FROM absensi_sesi WHERE token = ?");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $session = $stmt->get_result()->fetch_assoc();

    if (!$session) die("Sesi tidak valid.");

    // Validate Time
    $now = date('Y-m-d H:i:s');
    if ($now > $session['closed_at']) die("Waktu absensi habis.");

    // Validate Distance (Server Side)
    function distance($lat1, $lon1, $lat2, $lon2) {
        $theta = $lon1 - $lon2;
        $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) +  cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
        $dist = acos($dist);
        $dist = rad2deg($dist);
        $miles = $dist * 60 * 1.1515;
        return ($miles * 1.609344) * 1000; // Meters
    }

    $dist = distance($session['latitude'], $session['longitude'], $lat, $lng);
    
    // Allow slight buffer on server side (e.g., +20m) to account for GPS drift
    if ($dist > ($session['radius_meter'] + 20)) {
        die("Lokasi Anda terlalu jauh dari titik absensi. Terdeteksi: ".round($dist)."m (Maks: ".$session['radius_meter']."m)");
    }

    // Handle File Upload
    $uploadDir = '../../assets/uploads/absensi/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    
    $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
    $filename = 'absen_' . $_SESSION['user_id'] . '_' . uniqid() . '.' . $ext;
    $targetPath = $uploadDir . $filename;
    
    if (move_uploaded_file($_FILES['foto']['tmp_name'], $targetPath)) {
        $foto_path = 'assets/uploads/absensi/' . $filename;
        
        // Insert Log into 'kehadiran' (SRS Standard)
        $stmt = $conn->prepare("INSERT INTO kehadiran (sesi_id, anggota_id, waktu_hadir, status, keterangan) VALUES (?, ?, ?, 'Hadir', ?)");
        $keterangan = "Latitude: $lat, Longitude: $lng";
        $stmt->bind_param('iiss', $session['id'], $userProfile['anggota_id'], $now, $keterangan);
        
        if ($stmt->execute()) {
            echo '<!DOCTYPE html>
             <html lang="id">
             <head>
                 <meta charset="UTF-8">
                 <meta name="viewport" content="width=device-width, initial-scale=1.0">
                 <title>Absensi Berhasil</title>
                 <script src="https://cdn.tailwindcss.com"></script>
             </head>
             <body class="bg-gray-900 text-white min-h-screen flex items-center justify-center p-8">
                 <div class="max-w-md w-full text-center bg-gray-800 p-8 rounded-3xl shadow-2xl border border-gray-700">
                     <div class="w-20 h-20 bg-green-500 rounded-full flex items-center justify-center mx-auto mb-6">
                         <svg class="w-10 h-10 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                     </div>
                     <h1 class="text-3xl font-bold mb-2">Absensi Berhasil!</h1>
                     <p class="text-gray-400 mb-8">Terima kasih, kehadiran Anda telah tercatat.</p>
                     <a href="' . BASE_URL . 'pages/landing.php" class="bg-blue-600 hover:bg-blue-500 px-8 py-3 rounded-full font-bold transition-colors shadow-lg shadow-blue-600/20">Kembali ke Beranda</a>
                 </div>
             </body>
             </html>';
        } else {
            echo "Database error: " . $stmt->error;
        }
    } else {
        echo "Gagal upload foto.";
    }
}
?>
