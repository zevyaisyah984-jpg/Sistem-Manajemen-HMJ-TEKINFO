<?php
require_once '../config/db_config.php';
require_once '../config/auth.php';

if (!isLoggedIn()) die("Unauthorized");

$kegiatan_id = (int)($_GET['kegiatan_id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Get anggota_id
$stmtUser = $conn->prepare("SELECT anggota_id FROM users WHERE id = ?");
$stmtUser->bind_param('i', $user_id);
$stmtUser->execute();
$anggota = $stmtUser->get_result()->fetch_assoc();

if (!$anggota || !$kegiatan_id) die("Data tidak valid.");

$anggota_id = $anggota['anggota_id'];

// Find a session to attach the Izin to, or create a placeholder
$stmtSesi = $conn->prepare("SELECT id FROM absensi_sesi WHERE kegiatan_id = ? LIMIT 1");
$stmtSesi->bind_param('i', $kegiatan_id);
$stmtSesi->execute();
$sesi = $stmtSesi->get_result()->fetch_assoc();

if (!$sesi) {
    // Create a placeholder session if none exists
    $token = bin2hex(random_bytes(16));
    $now = date('Y-m-d H:i:s');
    $expire = date('Y-m-d H:i:s', strtotime('+1 day'));
    $stmtCreate = $conn->prepare("INSERT INTO absensi_sesi (kegiatan_id, token, opened_at, closed_at) VALUES (?, ?, ?, ?)");
    $stmtCreate->bind_param('isss', $kegiatan_id, $token, $now, $expire);
    $stmtCreate->execute();
    $sesi_id = $stmtCreate->insert_id;
} else {
    $sesi_id = $sesi['id'];
}

// Check if already has a record for this session
$stmtCheck = $conn->prepare("SELECT id FROM kehadiran WHERE anggota_id = ? AND sesi_id = ?");
$stmtCheck->bind_param('ii', $anggota_id, $sesi_id);
$stmtCheck->execute();

if ($stmtCheck->get_result()->num_rows > 0) {
    // Update to Izin
    $stmtUpdate = $conn->prepare("UPDATE kehadiran SET status = 'Izin' WHERE anggota_id = ? AND sesi_id = ?");
    $stmtUpdate->bind_param('ii', $anggota_id, $sesi_id);
    $stmtUpdate->execute();
} else {
    // Insert new Izin
    $stmtInsert = $conn->prepare("INSERT INTO kehadiran (anggota_id, sesi_id, status, keterangan) VALUES (?, ?, 'Izin', 'Diajukan oleh Anggota')");
    $stmtInsert->bind_param('ii', $anggota_id, $sesi_id);
    $stmtInsert->execute();
}

header("Location: user_dashboard.php?msg=izin_success");
exit;
?>
