<?php
/**
 * ============================================================================
 * PROSES ABSENSI (API ENDPOINT)
 * ============================================================================
 * 
 * Endpoint untuk memproses kehadiran peserta event.
 * Dipanggil via AJAX dari halaman scan QR Code.
 * 
 * Fitur:
 * - Validasi sesi absensi berdasarkan token
 * - Validasi status pendaftaran (harus 'confirmed')
 * - Validasi lokasi dengan koordinat GPS (Haversine Formula)
 * - Menyimpan foto selfie sebagai bukti kehadiran
 * - Mencatat waktu dan lokasi absensi ke database
 * 
 * Method: POST (JSON Response)
 * Parameter: token, photo (base64), lat, lng
 * 
 * AKSES: Wajib login / authorized user
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Mengatur response type menjadi JSON
header('Content-Type: application/json');

// ===========================================
// VALIDASI: Wajib Login
// ===========================================
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// ===========================================
// VALIDASI: Hanya menerima method POST
// ===========================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

// ===========================================
// MENGAMBIL DATA DARI REQUEST
// ===========================================
$token = $_POST['token'];           // Token sesi absensi (dari QR Code)
$photo = $_POST['photo'];           // Foto selfie dalam format Base64
$userLat = floatval($_POST['lat']); // Latitude lokasi user
$userLng = floatval($_POST['lng']); // Longitude lokasi user
$userId = $_SESSION['user_id'];     // ID user dari session

// ===========================================
// LANGKAH 1: Validasi Sesi Absensi
// ===========================================
// Mengambil data sesi absensi yang masih aktif berdasarkan token
$stmt = $conn->prepare("SELECT * FROM absensi_sesi WHERE token = ? AND is_active = 1");
$stmt->bind_param('s', $token);
$stmt->execute();
$sesi = $stmt->get_result()->fetch_assoc();

// Jika sesi tidak ditemukan atau sudah berakhir
if (!$sesi) {
    echo json_encode(['success' => false, 'error' => 'Sesi tidak valid/berakhir']);
    exit;
}

// ===========================================
// LANGKAH 1.5: Validasi Status Pendaftaran
// ===========================================
// Cek apakah user sudah terdaftar dan status pendaftarannya 'confirmed'
$stmt = $conn->prepare("SELECT status FROM pendaftaran_kegiatan WHERE user_id = ? AND kegiatan_id = ?");
$stmt->bind_param('ii', $userId, $sesi['kegiatan_id']);
$stmt->execute();
$registration = $stmt->get_result()->fetch_assoc();

// Belum terdaftar di event ini
if (!$registration) {
    echo json_encode(['success' => false, 'error' => 'Anda belum terdaftar pada kegiatan ini.']);
    exit;
}

// Pendaftaran belum disetujui
if ($registration['status'] !== 'confirmed') {
    $statusMsg = ($registration['status'] == 'pending') ? 'Menunggu Konfirmasi' : 'Ditolak';
    echo json_encode(['success' => false, 'error' => "Absensi Gagal: Status pendaftaran Anda '$statusMsg'."]);
    exit;
}

// ===========================================
// LANGKAH 2: Rumus Haversine (Kalkulasi Jarak)
// ===========================================
/**
 * Menghitung jarak antara dua titik koordinat menggunakan Haversine Formula
 * Digunakan untuk validasi apakah user berada dalam radius lokasi event
 * 
 * @param float $lat1 Latitude titik 1
 * @param float $lon1 Longitude titik 1
 * @param float $lat2 Latitude titik 2
 * @param float $lon2 Longitude titik 2
 * @return float Jarak dalam meter
 */
function getDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000; // Jari-jari bumi dalam meter
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
         
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    return $earthRadius * $c;
}

$distance = getDistance($userLat, $userLng, $sesi['center_lat'], $sesi['center_lng']);
$status = ($distance <= $sesi['radius_meter']) ? 'valid' : 'rejected';
$reason = ($status == 'rejected') ? "Diluar radius ($distance m)" : null;

// 3. Save Photo
if ($photo) {
    $photo = str_replace('data:image/jpeg;base64,', '', $photo);
    $photo = str_replace(' ', '+', $photo);
    $data = base64_decode($photo);
    
    $uploadDir = __DIR__ . '/../../assets/uploads/attendance/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    
    $fileName = 'atten_' . $sesi['id'] . '_' . $userId . '.jpg';
    file_put_contents($uploadDir . $fileName, $data);
    $photoPath = 'assets/uploads/attendance/' . $fileName;
} else {
    echo json_encode(['success' => false, 'error' => 'Foto gagal diupload']);
    exit;
}

// 4. Insert Log
$stmt = $conn->prepare("INSERT INTO absensi_logs (sesi_id, user_id, kegiatan_id, scan_lat, scan_lng, distance_meter, photo_path, status, rejection_reason) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param('iiidddsss', $sesi['id'], $userId, $sesi['kegiatan_id'], $userLat, $userLng, $distance, $photoPath, $status, $reason);

if ($stmt->execute()) {
    if ($status === 'valid') {
        // Attendance logic continued
    }
    
    echo json_encode(['success' => true, 'status' => $status, 'distance' => $distance]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
