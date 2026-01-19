<?php
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';
// require_once __DIR__ . '/../../vendor/autoload.php'; // Composer autoloader
require_once __DIR__ . '/../../vendor/fpdf/fpdf.php'; // Manual FPDF include

// use Fpdf\Fpdf; // Not using namespace for manual install
requireAuth();

$user_id = $_SESSION['user_id'];
$event_id = $_GET['event_id'] ?? 0;

// 1. Validate Request & Data
$sql = "SELECT p.*, k.nama_kegiatan, k.tanggal, k.is_sertifikat, k.sertifikat_bg, u.nama_lengkap, 
               (SELECT status FROM absensi_logs WHERE user_id = p.user_id AND kegiatan_id = p.kegiatan_id AND status = 'valid' LIMIT 1) as absensi_status
        FROM pendaftaran_kegiatan p
        JOIN kegiatan k ON p.kegiatan_id = k.id
        JOIN users u ON p.user_id = u.id
        WHERE p.user_id = ? AND p.kegiatan_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $user_id, $event_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

// 2. Security Validation
if (!$data) {
    die("Data tidak ditemukan.");
}
if ($data['is_sertifikat'] == 0) {
    die("Event ini tidak menyediakan sertifikat.");
}
if ($data['status'] !== 'confirmed') {
    die("Status pendaftaran Anda belum disetujui.");
}
// Optional: Disable attendance check for testing if needed, or keep it strict
if ($data['absensi_status'] !== 'valid') {
    die("Anda belum melakukan absensi kehadiran / Absensi tidak valid.");
}

// 3. Generate PDF
class CertificatePDF extends FPDF {
    function RoundedRect($x, $y, $w, $h, $r, $style = '') {
        $k = $this->k;
        $hp = $this->h;
        if($style=='F')
            $op='f';
        elseif($style=='FD' || $style=='DF')
            $op='B';
        else
            $op='S';
        $MyArc = 4/3 * (sqrt(2) - 1);
        $this->_out(sprintf('%.2F %.2F m',($x+$r)*$k,($hp-$y)*$k ));
        $xc = $x+$w-$r ;
        $yc = $y+$r;
        $this->_out(sprintf('%.2F %.2F l', $xc*$k,($hp-$y)*$k ));

        $this->_Arc($xc + $r*$MyArc, $yc - $r, $xc + $r, $yc - $r*$MyArc, $xc + $r, $yc);
        $xc = $x+$w-$r ;
        $yc = $y+$h-$r;
        $this->_out(sprintf('%.2F %.2F l',($x+$w)*$k,($hp-$yc)*$k));
        $this->_Arc($xc + $r, $yc + $r*$MyArc, $xc + $r*$MyArc, $yc + $r, $xc, $yc + $r);
        $xc = $x+$r ;
        $yc = $y+$h-$r;
        $this->_out(sprintf('%.2F %.2F l',($xc)*$k,($hp-($y+$h))*$k));
        $this->_Arc($xc - $r*$MyArc, $yc + $r, $xc - $r, $yc + $r*$MyArc, $xc - $r, $yc);
        $xc = $x+$r ;
        $yc = $y+$r;
        $this->_out(sprintf('%.2F %.2F l',($x)*$k,($hp-$yc)*$k ));
        $this->_Arc($xc - $r, $yc - $r*$MyArc, $xc - $r*$MyArc, $yc - $r, $xc, $yc - $r);
        $this->_out($op);
    }

    function _Arc($x1, $y1, $x2, $y2, $x3, $y3) {
        $h = $this->h;
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', $x1*$this->k, ($h-$y1)*$this->k,
            $x2*$this->k, ($h-$y2)*$this->k, $x3*$this->k, ($h-$y3)*$this->k));
    }
}

$pdf = new CertificatePDF('L', 'mm', 'A4');
$pdf->AddPage();

// === Logic: Custom BG vs Default ===
$bgPath = __DIR__ . '/../../' . ($data['sertifikat_bg'] ?? '');

if (!empty($data['sertifikat_bg']) && file_exists($bgPath)) {
    // A. Use Custom Background Image
    // Fit to A4 Landscape (297 x 210 mm)
    $pdf->Image($bgPath, 0, 0, 297, 210);
    
    // -- Text Overlay Strategy for Custom BG --
    // We assume the custom BG has a blank space in the center.
    // Adjust Y coordinates carefully.
    
    // Nama Peserta
    $pdf->SetY(95); 
    // Use Helvetica instead of Times
    $pdf->SetFont('Helvetica', 'BI', 36);
    $pdf->SetTextColor(25, 25, 112); // Midnight Blue
    $pdf->Cell(0, 20, $data['nama_lengkap'], 0, 1, 'C');
    
    // ...

} else {
    // B. Default Certificate Design
    
    // Background (Polos + Border)
    $pdf->SetFillColor(255, 255, 255);
    $pdf->Rect(0, 0, 297, 210, 'F');

    // Frame
    $pdf->SetLineWidth(3);
    $pdf->SetDrawColor(251, 133, 0); // Orange Brand
    $pdf->RoundedRect(10, 10, 277, 190, 5, 'D');

    $pdf->SetLineWidth(1);
    $pdf->SetDrawColor(0, 0, 0); // Black

    // Header
    $pdf->SetFont('Helvetica', 'B', 30);
    $pdf->SetTextColor(40, 40, 40);
    $pdf->SetY(40);
    $pdf->Cell(0, 15, 'SERTIFIKAT PENGHARGAAN', 0, 1, 'C');

    $pdf->SetFont('Helvetica', '', 14);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(0, 10, 'OR.01/HMJ-TI/PNP/001/'.date('Y'), 0, 1, 'C'); // Placeholder No
    
    $pdf->Ln(5);
    $pdf->Cell(0, 10, 'Diberikan dengan bangga kepada:', 0, 1, 'C');

    // Nama Peserta
    $pdf->Ln(5);
    $pdf->SetFont('Helvetica', 'BI', 40);
    $pdf->SetTextColor(25, 25, 112); // Midnight Blue
    $pdf->Cell(0, 20, $data['nama_lengkap'], 0, 1, 'C');
    $pdf->Line(70, $pdf->GetY(), 227, $pdf->GetY()); // Underline

    // Event Details
    $pdf->Ln(10);
    $pdf->SetFont('Helvetica', '', 14);
    $pdf->SetTextColor(50, 50, 50);
    $pdf->Cell(0, 10, 'Atas partisipasinya sebagai Peserta dalam kegiatan:', 0, 1, 'C');

    $pdf->SetFont('Helvetica', 'B', 24);
    $pdf->SetTextColor(251, 133, 0); // Orange
    $pdf->Cell(0, 15, $data['nama_kegiatan'], 0, 1, 'C');

    $pdf->SetFont('Helvetica', '', 12);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(0, 10, 'Dilaksanankan pada ' . date('d F Y', strtotime($data['tanggal'])), 0, 1, 'C');

    // Signatures - ALL in one compact block within page bounds
    $pdf->SetY(160);
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->SetTextColor(50, 50, 50);

    // Right-aligned signature block - compact version
    $pdf->Cell(267, 6, 'Padang, ' . date('d F Y'), 0, 1, 'R');
    $pdf->Cell(267, 6, 'Ketua HMJ Tekinfo', 0, 1, 'R');
    $pdf->Ln(8);
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->Cell(267, 6, '( ............................ )', 0, 1, 'R');
}

// Output
$filename = 'Sertifikat_' . str_replace(' ', '_', $data['nama_kegiatan']) . '_' . $data['user_id'] . '.pdf';
$pdf->Output('I', $filename);
?>
