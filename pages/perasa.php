<?php
require_once __DIR__ . '/../config/db_config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PERASA - HMJ Tekinfo</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    
    <style>
        /* ===== PROFESSIONAL ACADEMIC COLOR SYSTEM ===== */
        :root {
            --bg-white: #FFFFFF;
            --bg-warm: #FFF9F3;
            --orange-soft: #FDBA74;
            --orange-muted: #F59E0B;
            --orange-warm: #F97316;
            --orange-dark: #EA580C;
            --nav-dark: #1F2937;
            --text-heading: #1F2937;
            --text-body: #6B7280;
            --text-subtext: #9CA3AF;
        }
        
        body { 
            background-color: var(--bg-white); 
            color: var(--text-body);
            font-family: 'Inter', sans-serif;
            padding-top: 76px; /* Space for fixed navbar */
        }

        /* Dept Card Styling */
        .dept-card {
            background: var(--bg-white);
            border: 1px solid rgba(253, 186, 116, 0.25);
            border-radius: 16px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .dept-card:hover {
            transform: translateY(-5px);
            border-color: var(--orange-soft);
            box-shadow: 0 8px 25px rgba(253, 186, 116, 0.2);
        }
        .dept-icon {
            width: 64px; height: 64px;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.8rem;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, var(--orange-warm), var(--orange-soft));
            color: #fff;
            box-shadow: 0 10px 20px rgba(249, 115, 22, 0.2);
        }
    </style>
</head>
<body>

    <!-- INCLUDE NAVBAR -->
    <?php include 'includes/navbar.php'; ?>

    <!-- HERO SECTION PERASA -->
    <!-- HERO SECTION PERASA -->
    <section class="py-5" style="background: linear-gradient(135deg, var(--bg-cream) 0%, #fff5e6 100%); text-align: center;">
        <div class="container py-5">
            <span class="badge rounded-pill px-3 py-2 mb-3" style="background: var(--orange-warm); color: white;">STRUKTUR ORGANISASI</span>
            <h1 class="display-4 fw-bold mb-3" style="color: var(--text-heading);">PERASA</h1>
            <h2 class="h5 mb-4" style="color: var(--orange-warm);">Pengurus Inti & Departemen HMJ Tekinfo</h2>
            <p class="lead mx-auto" style="max-width: 600px; color: var(--text-body);">
                Mengenal lebih dekat badan pengurus dan departemen yang menggerakkan roda organisasi HIMA TI.
            </p>
        </div>
    </section>

    <!-- CONTENT: Badan Pengurus Inti -->
    <section class="py-5 bg-light">
        <div class="container py-5">
            <div class="text-center mb-5">
                <p class="fw-bold text-uppercase small mb-2" style="color: var(--orange-warm);">Departemen</p>
                <h2 class="display-6 fw-bold" style="color: var(--text-heading);">Badan Pengurus Inti</h2>
                <p class="text-secondary">Bidang-bidang yang menggerakkan roda organisasi.</p>
            </div>
            
            <div class="row g-4 justify-content-center">
                <?php
                require_once __DIR__ . '/includes/data_departments.php';
                foreach ($departments as $code => $dept):
                ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="department_detail.php?code=<?= $code ?>" class="text-decoration-none">
                        <div class="dept-card h-100">
                            <div class="dept-icon"><i class="bi <?= $dept['icon'] ?>"></i></div>
                            <h5 class="fw-bold mb-2 text-dark"><?= $dept['name'] ?></h5>
                            <p class="small text-muted mb-0"><?= $dept['desc'] ?></p>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
