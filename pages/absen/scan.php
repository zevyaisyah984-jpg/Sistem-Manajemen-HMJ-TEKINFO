<?php require_once __DIR__ . '/../../config/db_config.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR Absensi - HMJ-Tekinfo</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- HTML5 QR Code Scanner -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    
    <style>
        :root {
            --orange-500: #fd7e14;
        }
        body {
            background: linear-gradient(135deg, #1a1a1a 0%, #0d0d0d 100%);
            min-height: 100vh;
        }
        .scan-card {
            background: rgba(45, 45, 45, 0.95);
            border: 1px solid #404040;
            border-radius: 20px;
        }
        #reader {
            width: 100%;
            border-radius: 10px;
            overflow: hidden;
        }
        #reader video {
            border-radius: 10px;
        }
        .scan-guide {
            border: 2px dashed var(--orange-500);
            opacity: 0.5;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 0.3; }
            50% { opacity: 0.6; }
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center p-4">

    <div class="scan-card shadow-lg w-100" style="max-width: 400px;">
        <!-- Header -->
        <div class="p-4 text-center border-bottom border-secondary">
            <h4 class="text-white mb-1"><i class="bi bi-qr-code-scan text-warning me-2"></i>Scan QR Code</h4>
            <p class="text-secondary small mb-0">Arahkan kamera ke QR Code Event</p>
        </div>

        <!-- Scanner Area -->
        <div class="p-3 bg-black position-relative">
            <div id="reader"></div>
            <!-- Overlay Guide -->
            <div class="position-absolute top-50 start-50 translate-middle scan-guide rounded" style="width: 200px; height: 200px; pointer-events: none;"></div>
        </div>

        <!-- Result & Actions -->
        <div class="p-4">
            <div id="result" class="alert alert-success d-none">
                <i class="bi bi-check-circle-fill me-2"></i>
                <strong>QR Code Terdeteksi!</strong>
                <p class="mb-0 small">Mengalihkan...</p>
            </div>
            
            <a href="<?= BASE_URL ?>pages/user/dashboard.php" class="btn btn-secondary w-100">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const html5QrCode = new Html5Qrcode("reader");
        const qrConfig = { fps: 10, qrbox: { width: 250, height: 250 } };

        const onScanSuccess = (decodedText, decodedResult) => {
            // Stop scanning
            html5QrCode.stop().then((ignore) => {
                // Determine if it's a URL or Token
                let redirectUrl = decodedText;
                
                // If text is just a token, construct URL
                if (!decodedText.startsWith("http")) {
                    redirectUrl = "<?= BASE_URL ?>pages/absen/index.php?token=" + decodedText;
                }
                
                // Show success
                document.getElementById('result').classList.remove('d-none');
                
                // Redirect
                setTimeout(() => {
                    window.location.href = redirectUrl;
                }, 1000);
            }).catch((err) => {
                console.log("Stop failed: ", err);
            });
        };

        const onScanFailure = (error) => {
            // Handle scan failure silently
        };

        // Request Camera
        html5QrCode.start({ facingMode: "environment" }, qrConfig, onScanSuccess, onScanFailure)
            .catch(err => {
                console.error("Error starting scanner", err);
                alert("Gagal membuka kamera. Pastikan izin kamera diberikan.");
            });
    </script>
</body>
</html>
