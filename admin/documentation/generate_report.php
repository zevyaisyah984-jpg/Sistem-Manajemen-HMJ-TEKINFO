<?php
/**
 * ============================================================================
 * GENERATE LAPORAN KEGIATAN (PDF)
 * ============================================================================
 * 
 * Script untuk generate laporan kegiatan secara otomatis dalam format PDF.
 * Menggunakan library FPDF untuk membuat PDF.
 * 
 * Fitur:
 * - Informasi lengkap kegiatan (nama, tanggal, lokasi, dll)
 * - Statistik peserta (total, diterima, pending, ditolak)
 * - Statistik kehadiran
 * - Ringkasan pelaksanaan otomatis
 * 
 * Parameter URL: id (ID event)
 * Output: File PDF disimpan ke server dan path di-update ke database
 * 
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Define FPDF_FONTPATH before including FPDF
define('FPDF_FONTPATH', __DIR__ . '/../../vendor/fpdf/font/');
require_once __DIR__ . '/../../vendor/fpdf/fpdf.php';

requireAuth();
requireRole('admin');

// Get current user for metadata
$currentUser = getCurrentUser();
$authorName = $currentUser['nama_lengkap'] ?? 'Admin HMJ Tekinfo';

$id = $_GET['id'] ?? 0;

// Fetch Event Data
$stmt = $conn->prepare("SELECT * FROM kegiatan WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

if (!$event) {
    die('Event tidak ditemukan');
}

// Fetch Participant Stats
$statsQuery = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM pendaftaran_kegiatan 
    WHERE kegiatan_id = ?
");
$statsQuery->bind_param('i', $id);
$statsQuery->execute();
$stats = $statsQuery->get_result()->fetch_assoc();

// Fetch Attendance Stats
$attendanceQuery = $conn->prepare("
    SELECT COUNT(*) as hadir 
    FROM absensi_logs 
    WHERE kegiatan_id = ? AND status = 'valid'
");
$attendanceQuery->bind_param('i', $id);
$attendanceQuery->execute();
$attendance = $attendanceQuery->get_result()->fetch_assoc();

// Create Simple PDF (without custom fonts to avoid font path issues)
$pdf = new FPDF();
$pdf->SetAuthor($authorName);
$pdf->SetCreator('Sistem Informasi HMJ Tekinfo');
$pdf->SetTitle('Laporan Kegiatan - ' . $event['nama_kegiatan']);
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 20);

// Header Background
$pdf->SetFillColor(249, 115, 22); // Orange
$pdf->Rect(0, 0, 210, 45, 'F');

// Header Title
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Helvetica', 'B', 20);
$pdf->Ln(10);
$pdf->Cell(0, 10, 'LAPORAN KEGIATAN', 0, 1, 'C');
$pdf->SetFont('Helvetica', '', 12);
$pdf->Cell(0, 8, 'HIMA TI - Himpunan Mahasiswa Teknik Informatika', 0, 1, 'C');

$pdf->Ln(20);

// Reset colors
$pdf->SetTextColor(0, 0, 0);

// === INFORMASI KEGIATAN ===
$pdf->SetFont('Helvetica', 'B', 14);
$pdf->SetTextColor(249, 115, 22);
$pdf->Cell(0, 10, 'INFORMASI KEGIATAN', 0, 1, 'L');
$pdf->SetDrawColor(249, 115, 22);
$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
$pdf->Ln(5);

// Info rows
$pdf->SetTextColor(80, 80, 80);
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(50, 7, 'Nama Kegiatan', 0, 0);
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 7, ': ' . $event['nama_kegiatan'], 0, 1);

$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(50, 7, 'Kategori', 0, 0);
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 7, ': ' . ($event['kategori'] ?? 'Umum'), 0, 1);

$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(50, 7, 'Tanggal', 0, 0);
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 7, ': ' . date('d F Y', strtotime($event['tanggal'])), 0, 1);

$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(50, 7, 'Waktu', 0, 0);
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 7, ': ' . date('H:i', strtotime($event['waktu'])) . ' WIB', 0, 1);

$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(50, 7, 'Lokasi', 0, 0);
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 7, ': ' . $event['lokasi'], 0, 1);

$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(50, 7, 'Penyelenggara', 0, 0);
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 7, ': HIMA TI', 0, 1);

$pdf->Ln(8);

// === DESKRIPSI ===
$pdf->SetFont('Helvetica', 'B', 14);
$pdf->SetTextColor(249, 115, 22);
$pdf->Cell(0, 10, 'DESKRIPSI KEGIATAN', 0, 1, 'L');
$pdf->SetDrawColor(249, 115, 22);
$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
$pdf->Ln(5);

$pdf->SetFont('Helvetica', '', 10);
$pdf->SetTextColor(80, 80, 80);
$description = $event['deskripsi'] ?? 'Tidak ada deskripsi untuk kegiatan ini.';
$pdf->MultiCell(0, 6, $description, 0, 'L');

$pdf->Ln(8);

// === STATISTIK PESERTA ===
$pdf->SetFont('Helvetica', 'B', 14);
$pdf->SetTextColor(249, 115, 22);
$pdf->Cell(0, 10, 'STATISTIK PESERTA', 0, 1, 'L');
$pdf->SetDrawColor(249, 115, 22);
$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
$pdf->Ln(5);

// Stats boxes
$startY = $pdf->GetY();
$boxWidth = 45;
$boxHeight = 25;

// Box 1 - Total (Blue)
$pdf->SetFillColor(59, 130, 246);
$pdf->Rect(10, $startY, $boxWidth, $boxHeight, 'F');
$pdf->SetXY(10, $startY + 3);
$pdf->SetFont('Helvetica', 'B', 16);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell($boxWidth, 10, $stats['total'] ?? 0, 0, 1, 'C');
$pdf->SetXY(10, $startY + 14);
$pdf->SetFont('Helvetica', '', 9);
$pdf->Cell($boxWidth, 8, 'Total Peserta', 0, 1, 'C');

// Box 2 - Confirmed (Green)
$pdf->SetFillColor(34, 197, 94);
$pdf->Rect(60, $startY, $boxWidth, $boxHeight, 'F');
$pdf->SetXY(60, $startY + 3);
$pdf->SetFont('Helvetica', 'B', 16);
$pdf->Cell($boxWidth, 10, $stats['confirmed'] ?? 0, 0, 1, 'C');
$pdf->SetXY(60, $startY + 14);
$pdf->SetFont('Helvetica', '', 9);
$pdf->Cell($boxWidth, 8, 'Diterima', 0, 1, 'C');

// Box 3 - Pending (Yellow)
$pdf->SetFillColor(234, 179, 8);
$pdf->Rect(110, $startY, $boxWidth, $boxHeight, 'F');
$pdf->SetXY(110, $startY + 3);
$pdf->SetFont('Helvetica', 'B', 16);
$pdf->Cell($boxWidth, 10, $stats['pending'] ?? 0, 0, 1, 'C');
$pdf->SetXY(110, $startY + 14);
$pdf->SetFont('Helvetica', '', 9);
$pdf->Cell($boxWidth, 8, 'Menunggu', 0, 1, 'C');

// Box 4 - Rejected (Red)
$pdf->SetFillColor(239, 68, 68);
$pdf->Rect(160, $startY, $boxWidth, $boxHeight, 'F');
$pdf->SetXY(160, $startY + 3);
$pdf->SetFont('Helvetica', 'B', 16);
$pdf->Cell($boxWidth, 10, $stats['rejected'] ?? 0, 0, 1, 'C');
$pdf->SetXY(160, $startY + 14);
$pdf->SetFont('Helvetica', '', 9);
$pdf->Cell($boxWidth, 8, 'Ditolak', 0, 1, 'C');

$pdf->SetY($startY + $boxHeight + 10);

// === STATISTIK ABSENSI ===
$pdf->SetFont('Helvetica', 'B', 14);
$pdf->SetTextColor(249, 115, 22);
$pdf->Cell(0, 10, 'STATISTIK ABSENSI', 0, 1, 'L');
$pdf->SetDrawColor(249, 115, 22);
$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
$pdf->Ln(5);

$pdf->SetTextColor(80, 80, 80);
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(50, 7, 'Total Kehadiran', 0, 0);
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 7, ': ' . ($attendance['hadir'] ?? 0) . ' orang', 0, 1);

$attendanceRate = ($stats['confirmed'] > 0) ? round(($attendance['hadir'] / $stats['confirmed']) * 100, 1) : 0;
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(50, 7, 'Tingkat Kehadiran', 0, 0);
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 7, ': ' . $attendanceRate . '%', 0, 1);

$pdf->Ln(8);

// === RINGKASAN ===
$pdf->SetFont('Helvetica', 'B', 14);
$pdf->SetTextColor(249, 115, 22);
$pdf->Cell(0, 10, 'RINGKASAN PELAKSANAAN', 0, 1, 'L');
$pdf->SetDrawColor(249, 115, 22);
$pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
$pdf->Ln(5);

$pdf->SetFont('Helvetica', '', 10);
$pdf->SetTextColor(80, 80, 80);

$summary = "Kegiatan \"" . $event['nama_kegiatan'] . "\" telah dilaksanakan pada tanggal " . 
           date('d F Y', strtotime($event['tanggal'])) . " pukul " . date('H:i', strtotime($event['waktu'])) . 
           " WIB bertempat di " . $event['lokasi'] . ". ";
$summary .= "Total peserta yang mendaftar sebanyak " . ($stats['total'] ?? 0) . " orang, ";
$summary .= "dengan " . ($stats['confirmed'] ?? 0) . " orang diterima, ";
$summary .= ($stats['pending'] ?? 0) . " orang menunggu konfirmasi, dan ";
$summary .= ($stats['rejected'] ?? 0) . " orang ditolak. ";
$summary .= "Dari peserta yang diterima, tercatat " . ($attendance['hadir'] ?? 0) . " orang hadir pada kegiatan ini.";

$pdf->MultiCell(0, 6, $summary, 0, 'L');

$pdf->Ln(15);

// Footer info
$pdf->SetFont('Helvetica', 'I', 9);
$pdf->SetTextColor(150, 150, 150);
$pdf->Cell(0, 6, 'Laporan ini digenerate secara otomatis oleh Sistem HIMA TI pada ' . date('d M Y, H:i:s'), 0, 1, 'C');

// Save PDF
$reportDir = __DIR__ . '/../../assets/uploads/reports/';
if (!is_dir($reportDir)) {
    mkdir($reportDir, 0777, true);
}

$fileName = 'report_' . $id . '_' . time() . '.pdf';
$filePath = $reportDir . $fileName;
$dbPath = 'assets/uploads/reports/' . $fileName;

// Remove old report if exists
if ($event['report_file_path']) {
    $oldPath = __DIR__ . '/../../' . $event['report_file_path'];
    if (file_exists($oldPath)) {
        unlink($oldPath);
    }
}

// Save new report
$pdf->Output('F', $filePath);

// Update database
$stmt = $conn->prepare("UPDATE kegiatan SET report_file_path = ? WHERE id = ?");
$stmt->bind_param('si', $dbPath, $id);
$stmt->execute();

// Redirect back
header("Location: upload.php?id=$id&msg=report_generated");
exit;
?>
