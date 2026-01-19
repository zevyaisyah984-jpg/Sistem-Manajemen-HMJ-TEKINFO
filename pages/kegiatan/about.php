<?php
require_once __DIR__ . '/../../config/db_config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    
    <style>
        :root { 
            --bg-light: #fefdfb; 
            --bg-cream: #fff9f0;
            --accent-orange: #f97316;
            --accent-orange-light: #fb923c;
            --text-dark: #1f2937;
        }
        body { background-color: var(--bg-light); color: var(--text-dark); padding-top: 76px; }
        
        .hero-about {
            min-height: 60vh;
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, var(--bg-cream) 0%, #fff5e6 100%);
            position: relative;
            overflow: hidden;
        }
        .hero-about::before {
            content: '';
            position: absolute;
            top: -50%; left: -50%;
            width: 200%; height: 200%;
            background: radial-gradient(circle at 30% 30%, rgba(249, 115, 22, 0.08) 0%, transparent 50%);
            animation: float 15s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            50% { transform: translate(-20px, -20px) rotate(5deg); }
        }
        
        .info-card {
            background: #ffffff;
            border: 1px solid rgba(249, 115, 22, 0.15);
            border-radius: 16px;
            padding: 2rem;
            height: 100%;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }
        .info-card h5 { color: var(--accent-orange); margin-bottom: 1rem; }
        
        .campus-badge {
            display: inline-block;
            background: linear-gradient(135deg, var(--accent-orange), var(--accent-orange-light));
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .social-link {
            width: 40px; height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-cream);
            border: 1px solid rgba(249, 115, 22, 0.2);
            border-radius: 10px;
            color: var(--accent-orange);
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .social-link:hover {
            background: var(--accent-orange);
            color: white;
            transform: translateY(-3px);
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <?php include '../includes/navbar.php'; ?>

    <!-- Hero Section -->
    <section class="hero-about">
        <div class="container text-center position-relative z-1">
            <span class="badge rounded-pill mb-4 px-4 py-2" style="background: var(--accent-orange); color: white;">TENTANG KAMI</span>
            <h1 class="display-4 fw-bold mb-4" style="color: var(--text-dark);">HIMA TI</h1>
            <p class="lead mx-auto" style="max-width: 700px; color: #6b7280;">
                Himpunan Mahasiswa Teknik Informatika (HIMA TI) adalah organisasi kemahasiswaan yang mewadahi seluruh mahasiswa jurusan Teknik Informatika untuk berkolaborasi, berkembang, dan berkontribusi.
            </p>
        </div>
    </section>

    <!-- VISION MISSION & LEADERS (Migrated from Landing) -->
    <section class="py-5" style="background: #FFF9F3;">
        <div class="container py-5">
            <div class="row align-items-center g-5">
                
                <!-- Left: Vision & Mission -->
                <div class="col-lg-4">
                    <p class="text-uppercase small mb-2" style="color: #F97316; letter-spacing: 2px; font-weight: 600;">Our Foundation</p>
                    <h2 class="display-6 fw-bold mb-4" style="color: #1F2937;">Vision & Mission</h2>
                    
                    <div class="mb-4">
                        <div class="d-inline-block px-3 py-2 rounded mb-3" style="background: linear-gradient(135deg, var(--orange-warm), var(--orange-soft));">
                            <span class="text-white fw-bold">Visi</span>
                        </div>
                        <p style="color: #6B7280; line-height: 1.7;">
                            Menjadi himpunan mahasiswa yang unggul, inovatif, dan berdaya saing global dalam bidang Teknik Informatika.
                        </p>
                    </div>
                    
                    <div>
                        <div class="d-inline-block px-3 py-2 rounded mb-3" style="background: linear-gradient(135deg, var(--orange-warm), var(--orange-soft));">
                            <span class="text-white fw-bold">Misi</span>
                        </div>
                        <ul class="list-unstyled" style="color: #6B7280;">
                            <li class="mb-2"><i class="bi bi-check2 me-2" style="color: #F97316;"></i> Menyelenggarakan kegiatan yang meningkatkan kompetensi</li>
                            <li class="mb-2"><i class="bi bi-check2 me-2" style="color: #F97316;"></i> Membangun solidaritas antar mahasiswa TI</li>
                            <li><i class="bi bi-check2 me-2" style="color: #F97316;"></i> Menjadi wadah aspirasi dan pengembangan diri</li>
                        </ul>
                    </div>
                </div>
                
                <!-- Right: Leader Cards -->
                <div class="col-lg-8">
                    <div class="row g-4 justify-content-center">
                        <!-- Ketua -->
                        <div class="col-sm-6 col-md-5">
                            <div class="card h-100 leader-card" style="background: #FFFFFF; border-radius: 20px; border: 1px solid #E5E7EB; box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
                                <div class="p-4 pb-0 position-relative">
                                    <div class="text-center mb-3">
                                        <span class="badge rounded-pill px-4 py-2" style="background: #F97316; color: white; font-size: 0.8rem; font-weight: 600;">Ketua</span>
                                    </div>
                                    <div style="aspect-ratio: 3/4; overflow: hidden; border-radius: 12px; background: #f5f5f5;">
                                        <img src="<?= BASE_URL ?>assets/images/leader-1.jpg" alt="Ketua" class="w-100 h-100" style="object-fit: cover;" onerror="this.src='<?= BASE_URL ?>assets/images/hmjnobg.png'; this.style.objectFit='contain'; this.style.padding='30px';">
                                    </div>
                                </div>
                                <div class="card-body text-center p-4">
                                    <h5 class="fw-bold mb-1" style="color: #1F2937;">Muhammad Rifqi</h5>
                                    <p class="mb-3" style="color: #F97316; font-size: 0.9rem;">Ketua HIMA TI 2024</p>
                                </div>
                            </div>
                        </div>
                        <!-- Wakil -->
                        <div class="col-sm-6 col-md-5">
                            <div class="card h-100 leader-card" style="background: #FFFFFF; border-radius: 20px; border: 1px solid #E5E7EB; box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
                                <div class="p-4 pb-0 position-relative">
                                    <div class="text-center mb-3">
                                        <span class="badge rounded-pill px-4 py-2" style="background: #FDBA74; color: #1F2937; font-size: 0.8rem; font-weight: 600;">Wakil Ketua</span>
                                    </div>
                                    <div style="aspect-ratio: 3/4; overflow: hidden; border-radius: 12px; background: #f5f5f5;">
                                        <img src="<?= BASE_URL ?>assets/images/leader-2.jpg" alt="Wakil" class="w-100 h-100" style="object-fit: cover;" onerror="this.src='<?= BASE_URL ?>assets/images/hmjnobg.png'; this.style.objectFit='contain'; this.style.padding='30px';">
                                    </div>
                                </div>
                                <div class="card-body text-center p-4">
                                    <h5 class="fw-bold mb-1" style="color: #1F2937;">Ahmad Fauzan</h5>
                                    <p class="mb-3" style="color: #F97316; font-size: 0.9rem;">Wakil Ketua HIMA TI 2024</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Info Section -->
    <section class="py-5">
        <div class="container">
            <div class="row g-4">
                
                <!-- Campus Addresses -->
                <div class="col-lg-6">
                    <div class="info-card">
                        <h5><i class="bi bi-geo-alt me-2"></i> Alamat Kami</h5>
                        
                        <div class="mb-4">
                            <span class="campus-badge">Kampus A</span>
                            <p class="mb-0 small" style="color: #6b7280;">
                                Jl. Setu Indah No.116, Tugu, Kec. Cimanggis, Kota Depok, Jawa Barat 16451
                            </p>
                        </div>
                        
                        <div>
                            <span class="campus-badge">Kampus B</span>
                            <p class="mb-0 small" style="color: #6b7280;">
                                Jalan Lenteng Agung Raya No.20, Srengseng Sawah, Kec. Jagakarsa, 
                                Kota Jakarta Selatan, DKI Jakarta 12640
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Contact -->
                <div class="col-lg-6">
                    <div class="info-card">
                        <h5><i class="bi bi-envelope me-2"></i> Hubungi Kami</h5>
                        
                        <div class="mb-4">
                            <p class="small mb-1" style="color: #6b7280;">Email</p>
                            <a href="mailto:himati@example.ac.id" class="fw-semibold text-decoration-none" style="color: var(--text-dark);">
                                himati@example.ac.id
                            </a>
                        </div>
                        
                        <div class="mb-4">
                            <p class="small mb-1" style="color: #6b7280;">WhatsApp</p>
                            <a href="tel:+6281234567890" class="fw-semibold text-decoration-none" style="color: var(--text-dark);">
                                +62 812-3456-7890
                            </a>
                        </div>
                        
                        <div>
                            <p class="small mb-2" style="color: #6b7280;">Ikuti Kami</p>
                            <div class="d-flex gap-2">
                                <a href="#" class="social-link"><i class="bi bi-instagram"></i></a>
                                <a href="#" class="social-link"><i class="bi bi-twitter-x"></i></a>
                                <a href="#" class="social-link"><i class="bi bi-youtube"></i></a>
                                <a href="#" class="social-link"><i class="bi bi-tiktok"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include '../../pages/includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
