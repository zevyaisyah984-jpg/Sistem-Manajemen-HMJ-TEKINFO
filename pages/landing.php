<?php
/**
 * ============================================================================
 * HALAMAN LANDING (BERANDA)
 * ============================================================================
 * 
 * Halaman utama website HMJ Tekinfo yang dapat diakses publik.
 * Menampilkan informasi lengkap tentang organisasi dan kegiatan.
 * 
 * Fitur:
 * - Hero section dengan sambutan
 * - Daftar kegiatan mendatang
 * - Informasi pengurus (Ketua & Wakil)
 * - Formulir pesan rahasia
 * - Footer dengan link sosial media
 * 
 * AKSES: Publik (tanpa login)
 */

// Memulai session jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memuat konfigurasi database
require_once __DIR__ . '/../config/db_config.php';

// ===========================================
// MENGAMBIL SEMUA EVENT
// ===========================================
// Menampilkan semua kegiatan (untuk section "Seputar TI")
$upcomingEvents = $conn->query("SELECT * FROM kegiatan WHERE deleted_at IS NULL ORDER BY tanggal DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HMJ Tekinfo - Himpunan Mahasiswa Jurusan Teknologi Informasi</title>
    <meta name="description" content="Website Resmi HMJ Teknologi Informasi Politeknik Negeri Padang. Dengan website ini, kalian bisa memantau acara mendatang dan mencari informasi mengenai jurusan Teknologi Informasi.">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>assets/css/custom.css?v=<?= time() ?>" rel="stylesheet">
    <!-- Animations CSS -->
    <link href="<?= BASE_URL ?>assets/css/animations.css?v=<?= time() ?>" rel="stylesheet">
    <!-- AOS Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        /* ===== PROFESSIONAL ACADEMIC COLOR SYSTEM ===== */
        :root {
            /* Base Colors (Dominant - 70%) */
            --bg-white: #FFFFFF;
            --bg-warm: #F8FAFC; /* Softer Slate Background */
            
            /* Orange Accents (20%) - Muted & Soft */
            --orange-soft: #FDBA74;
            --orange-muted: #F59E0B;
            --orange-warm: #F97316;
            --orange-dark: #EA580C;
            
            /* Text Colors */
            --text-heading: #0F172A; /* Slate 900 */
            --text-body: #475569; /* Slate 600 */
        }
        
        body { 
            background-color: var(--bg-white); 
            color: var(--text-body);
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Sora', sans-serif;
        }
        
        /* Hero Section - Professional Overlay */
        .hero-section {
            min-height: 100vh;
            display: flex;
            align-items: center;
            background: url('<?= BASE_URL ?>assets/images/hero-bg.jpg') center center / cover no-repeat;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: linear-gradient(
                to bottom,
                rgba(15, 23, 42, 0.5) 0%,
                rgba(15, 23, 42, 0.7) 50%,
                rgba(15, 23, 42, 0.85) 100%
            );
            z-index: 1;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
        }
        
        /* Department Cards */
        .dept-card {
            background: var(--bg-white);
            border: 2px solid rgba(148, 163, 184, 0.1);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
        }
        .dept-card:hover {
            transform: translateY(-8px);
            border-color: rgba(249, 115, 22, 0.5); /* Increased opacity for orange */
            box-shadow: 0 20px 25px -5px rgba(249, 115, 22, 0.1), 0 10px 10px -5px rgba(249, 115, 22, 0.04);
        }
        .dept-icon {
            width: 64px; height: 64px;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.6rem;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, var(--orange-warm), var(--orange-dark));
            color: #fff;
            box-shadow: 0 10px 15px -3px rgba(234, 88, 12, 0.3);
        }
        
        /* News/Event Cards */
        .news-card {
            background: var(--bg-white);
            border: 1px solid rgba(148, 163, 184, 0.1);
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--shadow-md);
        }
        .news-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
        }
        
        /* Primary Button */
        /* Moved to custom.css as .btn-primary-custom */
        
        /* Secondary Button */
        /* Moved to custom.css as .btn-secondary-custom */

        /* Glass Floating Icons */
        .floating-icon {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 15px;
            color: white;
            font-size: 1.5rem;
            animation: float 6s ease-in-out infinite;
            z-index: 2;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
    </style>
</head>
<body>

    <!-- ===================== -->
    <!-- NAVBAR -->
    <!-- ===================== -->
    <?php include 'includes/navbar.php'; ?>

    <!-- ===================== -->
    <!-- HERO SECTION -->
    <!-- ===================== -->
    <header class="hero-section">

        <!-- Floating Elements -->
        <div class="floating-icon d-none d-lg-block" style="top: 20%; left: 10%; animation-delay: 0s;">
            <i class="bi bi-code-slash text-orange"></i>
        </div>
        <div class="floating-icon d-none d-lg-block" style="top: 15%; right: 15%; animation-delay: 1s;">
            <i class="bi bi-laptop"></i>
        </div>
        <div class="floating-icon d-none d-lg-block" style="bottom: 25%; right: 10%; animation-delay: 2s;">
            <i class="bi bi-cpu"></i>
        </div>
        <div class="floating-icon d-none d-lg-block" style="bottom: 20%; left: 15%; animation-delay: 3s;">
            <i class="bi bi-shield-check"></i>
        </div>

        <div class="container hero-content text-center">
            <!-- Top Badge -->
            <div class="d-inline-flex align-items-center justify-content-center px-4 py-2 rounded-pill mb-4" 
                 style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); backdrop-filter: blur(4px);"
                 data-aos="fade-down" data-aos-duration="1000">
                <span class="fw-bold small text-uppercase text-white" style="letter-spacing: 2px;">HMJ Teknologi Informasi</span>
            </div>

            <!-- Headline -->
            <h1 class="display-2 fw-extrabold mb-4 text-white hero-title-enhanced" 
                style="letter-spacing: -1.5px; line-height: 1.1;"
                data-aos="fade-up" data-aos-delay="200" data-aos-duration="1000">
                Selamat Datang di<br><span class="text-gradient-orange">HMJ Tekinfo PNP</span>
            </h1>
            
            <!-- Description -->
            <p class="fs-5 mb-5 mx-auto text-white opacity-75" 
                style="max-width: 750px; line-height: 1.8; font-weight: 400;"
                data-aos="fade-up" data-aos-delay="400" data-aos-duration="1000">
                Wadah aspirasi dan pengembangan kreativitas mahasiswa Teknologi Informasi Politeknik Negeri Padang. 
                Temukan informasi kegiatan, daftar event, dan kenali lebih dekat keluarga besar kami.
            </p>
            
            <!-- CTA Buttons -->
            <div class="d-flex gap-4 justify-content-center flex-column flex-sm-row"
                 data-aos="zoom-in" data-aos-delay="600" data-aos-duration="1000">
                <a href="#perasa" class="btn-primary-custom text-decoration-none d-flex align-items-center justify-content-center gap-3">
                    <i class="bi bi-people-fill fs-5"></i> Struktur Organisasi
                </a>
                <a href="#seputar-ti" class="btn-secondary-custom text-decoration-none d-flex align-items-center justify-content-center gap-3">
                    <i class="bi bi-calendar-event fs-5"></i> Jelajahi Event
                </a>
            </div>
        </div>
    </header>

    <!-- ===================== -->
    <!-- VISION MISSION & LEADERS -->
    <!-- ===================== -->
    <!-- ===================== -->
    <!-- VISION MISSION & LEADERS -->
    <!-- ===================== -->
    <?php
    // Fetch Ketua & Wakil dynamically
    // Prioritize specific roles
    $ketuaQuery = "SELECT * FROM department_members WHERE role IN ('Ketua HMJ Tekinfo', 'Ketua HMJ', 'Ketua HIMA TI', 'Ketua HIMA', 'Ketua Umum', 'Ketua') ORDER BY FIELD(role, 'Ketua HMJ Tekinfo', 'Ketua HMJ', 'Ketua HIMA TI', 'Ketua HIMA', 'Ketua Umum', 'Ketua') LIMIT 1";
    $wakilQuery = "SELECT * FROM department_members WHERE role IN ('Wakil Ketua HMJ Tekinfo', 'Wakil Ketua HMJ', 'Wakil Ketua HIMA TI', 'Wakil Ketua HIMA', 'Wakil Ketua Umum', 'Wakil Ketua') ORDER BY FIELD(role, 'Wakil Ketua HMJ Tekinfo', 'Wakil Ketua HMJ', 'Wakil Ketua HIMA TI', 'Wakil Ketua HIMA', 'Wakil Ketua Umum', 'Wakil Ketua') LIMIT 1";
    
    $ketuaDB = $conn->query($ketuaQuery)->fetch_assoc();
    $wakilDB = $conn->query($wakilQuery)->fetch_assoc();
    ?>
    <section class="py-5" style="background: #FFFFFF;">

        <div class="container py-5">
            <!-- Section Header -->
            <div class="text-center mb-5" data-aos="fade-up">
                <p class="text-uppercase small mb-2" style="color: #F97316; letter-spacing: 2px; font-weight: 700;">FONDASI KAMI</p>
                <h2 class="display-5 fw-bold mb-3" style="color: #0F172A;">Visi & Misi <span class="text-gradient-orange">HIMA TI</span></h2>
                <div style="width: 60px; height: 5px; background: var(--orange-warm); margin: 0 auto; border-radius: 10px;"></div>
            </div>

            <div class="row g-4 justify-content-center">
                <!-- Visi Card -->
                <div class="col-lg-6" data-aos="fade-right" data-aos-delay="200">
                    <div class="card h-100 border-0 shadow-soft" style="border-radius: 24px; background: #FFF7ED;">
                        <div class="card-body p-4 p-lg-5 text-center">
                            <div class="d-inline-flex align-items-center justify-content-center mb-4" 
                                 style="width: 80px; height: 80px; background: #fff; border-radius: 20px; color: #F97316; box-shadow: 0 10px 15px -3px rgba(249, 115, 22, 0.1);">
                                <i class="bi bi-bullseye fs-1"></i>
                            </div>
                            <h4 class="fw-bold mb-4" style="color: #0F172A;">Visi</h4>
                            <p class="fs-5" style="color: #475569; line-height: 1.8; font-weight: 500;">
                                "Menjadi organisasi yang mewadahi pengembangan minat dan bakat serta penyaluran aspirasi mahasiswa sehingga terciptanya mahasiswa TI yang kritis, kontributif serta kreatif dengan semangat juang tinggi."
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Misi Card -->
                <div class="col-lg-6" data-aos="fade-left" data-aos-delay="400">
                    <div class="card h-100 border-0 shadow-soft" style="border-radius: 24px; background: #F8FAFC;">
                        <div class="card-body p-4 p-lg-5">
                            <div class="text-center mb-4">
                                <div class="d-inline-flex align-items-center justify-content-center mb-4" 
                                     style="width: 80px; height: 80px; background: #fff; border-radius: 20px; color: #0F172A; box-shadow: 0 10px 15px -3px rgba(15, 23, 42, 0.05);">
                                    <i class="bi bi-list-check fs-1"></i>
                                </div>
                                <h4 class="fw-bold" style="color: #0F172A;">Misi</h4>
                            </div>
                            <ul class="list-unstyled" style="color: #475569;">
                                <li class="mb-3 d-flex align-items-start">
                                    <i class="bi bi-patch-check-fill me-3 mt-1" style="color: #F97316;"></i> 
                                    <span class="fw-medium">Mendukung kontribusi aktif mahasiswa dalam kegiatan akademik dan non akademik.</span>
                                </li>
                                <li class="mb-3 d-flex align-items-start">
                                    <i class="bi bi-patch-check-fill me-3 mt-1" style="color: #F97316;"></i> 
                                    <span class="fw-medium">Menyediakan sarana prasarana penunjang kreativitas mahasiswa.</span>
                                </li>
                                <li class="mb-3 d-flex align-items-start">
                                    <i class="bi bi-patch-check-fill me-3 mt-1" style="color: #F97316;"></i> 
                                    <span class="fw-medium">Menjembatani aspirasi mahasiswa dengan elemen Politeknik Negeri Padang.</span>
                                </li>
                                <li class="mb-3 d-flex align-items-start">
                                    <i class="bi bi-patch-check-fill me-3 mt-1" style="color: #F97316;"></i> 
                                    <span class="fw-medium">Menyelenggarakan kegiatan inovatif di bidang Teknologi Informasi.</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Leaders Section -->
    <!-- Leaders Section -->
    <section class="py-5 position-relative overflow-hidden" style="background: #FFFFFF;">
        <!-- Mesh Gradient Background copied from department_detail.php -->
        <div class="position-absolute top-0 start-0 w-100 h-100" style="z-index: 0; pointer-events: none;">
            <!-- Top Left Glow (Yellow) -->
            <div class="position-absolute" style="top: -150px; left: -150px; width: 500px; height: 500px; background: radial-gradient(circle, rgba(255, 183, 3, 0.4) 0%, rgba(255, 183, 3, 0) 70%); filter: blur(60px);"></div>
            <!-- Bottom Right Glow (Orange) -->
            <div class="position-absolute" style="bottom: -100px; right: -50px; width: 600px; height: 600px; background: radial-gradient(circle, rgba(251, 133, 0, 0.25) 0%, rgba(251, 133, 0, 0) 70%); filter: blur(80px);"></div>
            <!-- Center Soft Glow -->
            <div class="position-absolute top-50 start-50 translate-middle" style="width: 100%; height: 100%; background: radial-gradient(circle, rgba(255, 255, 255, 0.8) 0%, rgba(255, 248, 225, 0.2) 100%);"></div>
        </div>
        
        <div class="container py-5 position-relative" style="z-index: 1;">
            <!-- Section Header -->
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="display-5 fw-bold mb-3" style="color: #0F172A;">Struktur Kepengurusan</h2>
                <div style="width: 80px; height: 5px; background: linear-gradient(90deg, #F97316, #EA580C); margin: 0 auto 1.5rem; border-radius: 10px;"></div>
                <p class="text-uppercase small fw-extrabold mb-0" style="color: #64748B; letter-spacing: 2px;">Ketua & Wakil Ketua HIMA TI</p>
            </div>
            
            <div class="row g-5 justify-content-center">
                <!-- Ketua -->
                <div class="col-md-6 col-lg-5" data-aos="zoom-in" data-aos-delay="200">
                    <div class="card h-100 border-0 shadow-hover" style="border-radius: 30px; background: #FFFFFF; overflow: hidden;">
                        <div class="p-3 pb-0">
                            <div class="position-relative" style="border-radius: 24px; overflow: visible; aspect-ratio: 4/5;">
                                <!-- Background Removed -->
                                <div class="position-relative w-100 h-100 rounded-4 overflow-hidden" style="z-index: 1;">
                                <?php if($ketuaDB && $ketuaDB['photo']): ?>
                                    <img src="<?= BASE_URL ?>assets/uploads/org/<?= $ketuaDB['photo'] ?>?v=<?= time() ?>" alt="Ketua" class="w-100 h-100 object-fit-cover">
                                <?php else: ?>
                                    <img src="<?= BASE_URL ?>assets/images/leader-1.jpg" alt="Ketua" class="w-100 h-100 object-fit-cover" onerror="this.src='<?= BASE_URL ?>assets/images/hmjnobg.png'; this.style.objectFit='contain'; this.style.padding='40px'; this.style.background='#f8f9fa';">
                                <?php endif; ?>

                                </div>
                            </div>
                        </div>
                        <div class="card-body text-center p-4">
                            <div class="mb-3">
                                <span class="badge px-4 py-2 rounded-pill" style="background: linear-gradient(135deg, #F97316 0%, #EA580C 100%); color: white; font-weight: 700; font-size: 0.75rem; letter-spacing: 1px; box-shadow: 0 8px 15px -3px rgba(234, 88, 12, 0.3);">
                                    <?= $ketuaDB ? strtoupper(htmlspecialchars($ketuaDB['role'])) : 'KETUA UMUM' ?>
                                </span>
                            </div>
                            <h4 class="fw-bold mb-2" style="color: #0F172A;">
                                <?= $ketuaDB ? htmlspecialchars($ketuaDB['name']) : 'Muhammad Rifqi' ?>
                            </h4>
                            <p class="text-muted small fw-bold text-uppercase" style="letter-spacing: 0.5px;">
                                <?= $ketuaDB && isset($ketuaDB['prodi']) ? htmlspecialchars($ketuaDB['prodi']) : 'Teknologi Informasi' ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Wakil -->
                <div class="col-md-6 col-lg-5" data-aos="zoom-in" data-aos-delay="400">
                    <div class="card h-100 border-0 shadow-hover" style="border-radius: 30px; background: #FFFFFF; overflow: hidden;">
                        <div class="p-3 pb-0">
                            <div class="position-relative" style="border-radius: 24px; overflow: visible; aspect-ratio: 4/5;">
                                <!-- Background Removed -->
                                <div class="position-relative w-100 h-100 rounded-4 overflow-hidden" style="z-index: 1;">
                                <?php if($wakilDB && $wakilDB['photo']): ?>
                                    <img src="<?= BASE_URL ?>assets/uploads/org/<?= $wakilDB['photo'] ?>?v=<?= time() ?>" alt="Wakil" class="w-100 h-100 object-fit-cover">
                                <?php else: ?>
                                    <img src="<?= BASE_URL ?>assets/images/leader-2.jpg" alt="Wakil" class="w-100 h-100 object-fit-cover" onerror="this.src='<?= BASE_URL ?>assets/images/hmjnobg.png'; this.style.objectFit='contain'; this.style.padding='40px'; this.style.background='#f8f9fa';">
                                <?php endif; ?>

                                </div>
                            </div>
                        </div>
                        <div class="card-body text-center p-4">
                            <div class="mb-3">
                                <span class="badge px-4 py-2 rounded-pill" style="background: linear-gradient(135deg, #F97316 0%, #EA580C 100%); color: white; font-weight: 700; font-size: 0.75rem; letter-spacing: 1px; box-shadow: 0 8px 15px -3px rgba(234, 88, 12, 0.3);">
                                    <?= $wakilDB ? strtoupper(htmlspecialchars($wakilDB['role'])) : 'WAKIL KETUA UMUM' ?>
                                </span>
                            </div>
                            <h4 class="fw-bold mb-2" style="color: #0F172A;">
                                <?= $wakilDB ? htmlspecialchars($wakilDB['name']) : 'Ahmad Fauzan' ?>
                            </h4>
                            <p class="text-muted small fw-bold text-uppercase" style="letter-spacing: 0.5px;">
                                <?= $wakilDB && isset($wakilDB['prodi']) ? htmlspecialchars($wakilDB['prodi']) : 'Teknologi Informasi' ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
            
            <style>
                .shadow-hover:hover {
                    transform: translateY(-10px);
                    box-shadow: 0 20px 40px rgba(0,0,0,0.08) !important;
                }
            </style>
        </div>
    </section>

    <!-- ===================== -->
    <!-- PERASA SECTION -->
    <!-- ===================== -->
    <!-- ===================== -->
    <!-- PERASA SECTION -->
    <!-- ===================== -->
    <section id="perasa" class="py-5 bg-white">
        <div class="container py-5">
            <div class="text-center mb-5" data-aos="fade-up">
                <p class="text-uppercase small mb-2" style="color: #F97316; letter-spacing: 2px; font-weight: 700;">STRUKTUR KAMI</p>
                <h2 class="display-6 fw-bold mb-3" style="color: #0F172A;">Departemen & Divisi</h2>
                <div style="width: 60px; height: 5px; background: var(--orange-warm); margin: 0 auto; border-radius: 10px;"></div>
            </div>
            
            <div class="row g-4 justify-content-center">
                <?php
                // Fetch All Departments from DB (Dynamic), excluding BPI as requested
                $allDepts = $conn->query("SELECT * FROM departments WHERE code != 'bpi' ORDER BY id ASC");
                while ($dept = $allDepts->fetch_assoc()):
                ?>
                <div class="col-6 col-md-4 col-lg-3" data-aos="zoom-in" data-aos-duration="800">
                    <a href="<?= BASE_URL ?>pages/department_detail.php?code=<?= $dept['code'] ?>" class="text-decoration-none">
                        <div class="dept-card h-100">
                            <div class="dept-icon"><i class="bi <?= $dept['icon'] ?>"></i></div>
                            <h6 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($dept['name']) ?></h6>
                        </div>
                    </a>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

    <!-- ===================== -->
    <!-- SEPUTAR TI / NEWS + EVENTS -->
    <!-- ===================== -->
    <section id="seputar-ti" class="py-5" style="background: #F8FAFC;">
        <div class="container py-5">
            <!-- Section Header -->
            <div class="text-center mb-5" data-aos="fade-up">
                <p class="text-uppercase small mb-2" style="color: #F97316; letter-spacing: 2px; font-weight: 700;">INFORMASI TERKINI</p>
                <h2 class="display-6 fw-bold mb-3" style="color: #0F172A;">Seputar <span class="text-gradient-orange">Event TI</span></h2>
                <div style="width: 60px; height: 5px; background: var(--orange-warm); margin: 0 auto; border-radius: 10px;"></div>
                <p class="mt-4 text-secondary mx-auto" style="max-width: 650px; font-weight: 500;">Ikuti perkembangan terbaru dan agenda kegiatan seru dari keluarga besar HMJ Teknologi Informasi.</p>
            </div>
            
            <div class="row g-4 justify-content-center" id="events">
                <?php if ($upcomingEvents && $upcomingEvents->num_rows > 0): ?>
                    <?php 
                    $delay = 0;
                    while ($event = $upcomingEvents->fetch_assoc()): 
                    ?>
                    <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="<?= $delay ?>">
                        <div class="news-card h-100 border-0">
                            <div class="position-relative overflow-hidden" style="height: 200px;">
                                <?php if ($event['banner_path']): ?>
                                    <img src="<?= BASE_URL ?><?= $event['banner_path'] ?>" class="w-100 h-100 object-fit-cover transition-img" alt="<?= htmlspecialchars($event['nama_kegiatan']) ?>">
                                <?php else: ?>
                                    <div class="w-100 h-100 d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #FFF7ED, #FFEDD5);">
                                        <i class="bi bi-calendar-event fs-1 text-orange"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="badge position-absolute top-0 start-0 m-3 px-3 py-2 rounded-pill shadow-sm" style="background: rgba(255,255,255,0.9); backdrop-filter: blur(4px); color: var(--orange-dark); font-weight: 800; font-size: 0.7rem;">AGENDA</span>
                            </div>
                            <div class="p-4 bg-white">
                                <h6 class="fw-bold mb-2 text-dark text-truncate" style="font-size: 1.05rem;"><?= htmlspecialchars($event['nama_kegiatan']) ?></h6>
                                <p class="text-secondary small mb-3 line-clamp-2" style="min-height: 40px; line-height: 1.6;"><?= htmlspecialchars(mb_strimwidth(strip_tags($event['deskripsi']), 0, 110, "...")) ?></p>
                                <a href="<?= BASE_URL ?>pages/kegiatan/detail.php?id=<?= $event['id'] ?>" class="btn btn-sm w-100 fw-bold rounded-pill hover-lift" style="background: #F1F5F9; color: #0F172A; border: 1px solid rgba(15, 23, 42, 0.05); padding: 10px 0; transition: all 0.3s ease;">
                                    Lihat Detail <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php 
                    $delay += 200;
                    endwhile; 
                    ?>
                <?php else: ?>
                    <div class="col-12" data-aos="zoom-in">
                        <div class="text-center py-5 px-4 bg-white shadow-soft" style="border-radius: 30px; border: 2px dashed #E2E8F0;">
                            <div class="d-inline-flex align-items-center justify-content-center mb-4" 
                                 style="width: 80px; height: 80px; background: #FFEDD5; border-radius: 20px; color: #F97316;">
                                <i class="bi bi-calendar-x fs-1"></i>
                            </div>
                            <h5 class="fw-bold mb-2">Belum Ada Event Terbaru</h5>
                            <p class="text-secondary mb-4">Pantau terus website kami untuk update kegiatan selanjutnya.</p>
                            <a href="<?= BASE_URL ?>pages/kegiatan/events.php" class="btn btn-primary-custom px-5 py-2">
                                Lihat Arsip Event
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ===================== -->
    <!-- GALERI KEGIATAN -->
    <!-- ===================== -->
    <?php
    $galleryQuery = "SELECT k.id, k.nama_kegiatan, k.tanggal, 
                            (SELECT file_path FROM dokumentasi_foto WHERE kegiatan_id = k.id ORDER BY created_at DESC LIMIT 1) as cover_photo,
                            (SELECT COUNT(*) FROM dokumentasi_foto WHERE kegiatan_id = k.id) as photo_count
                     FROM kegiatan k 
                     WHERE k.deleted_at IS NULL 
                     AND EXISTS (SELECT 1 FROM dokumentasi_foto df WHERE df.kegiatan_id = k.id)
                     ORDER BY k.tanggal DESC 
                     LIMIT 6";
    $galleryItems = $conn->query($galleryQuery);
    ?>
    <section class="py-5" style="background: #FFFFFF;">
        <div class="container py-5">
            <!-- Section Header -->
            <div class="text-center mb-5" data-aos="fade-up">
                <p class="text-uppercase small mb-2" style="color: #F97316; letter-spacing: 2px; font-weight: 700;">DOKUMENTASI MOMEN</p>
                <h2 class="display-6 fw-bold mb-3" style="color: #0F172A;">Galeri <span class="text-gradient-orange">Kegiatan Kami</span></h2>
                <div style="width: 60px; height: 5px; background: var(--orange-warm); margin: 0 auto; border-radius: 10px;"></div>
                <p class="mt-4 text-secondary mx-auto" style="max-width: 650px; font-weight: 500;">Momen seru dan berharga yang telah kami lalui bersama dalam berbagai kegiatan akademik dan non-akademik.</p>
            </div>
            
            <div class="row g-4 justify-content-center">
                <?php if ($galleryItems && $galleryItems->num_rows > 0): ?>
                    <?php 
                    $delay = 0;
                    while ($item = $galleryItems->fetch_assoc()): 
                    ?>
                    <div class="col-md-4" data-aos="fade-up" data-aos-delay="<?= $delay ?>">
                        <a href="<?= BASE_URL ?>pages/gallery.php?event_id=<?= $item['id'] ?>" class="text-decoration-none">
                            <div class="card border-0 shadow-soft hover-lift h-100" style="border-radius: 25px; overflow: hidden; background: #fff;">
                                <?php if (!empty($item['cover_photo'])): ?>
                                    <div class="position-relative overflow-hidden" style="height: 250px;">
                                        <img src="<?= BASE_URL ?><?= $item['cover_photo'] ?>" 
                                             class="w-100 h-100 object-fit-cover transition-img" 
                                             alt="<?= htmlspecialchars($item['nama_kegiatan']) ?>">
                                        <div class="position-absolute top-0 end-0 m-3">
                                            <span class="badge rounded-pill px-3 py-2" style="background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(4px); color: white; font-weight: 700; font-size: 0.7rem;">
                                                <i class="bi bi-images me-2"></i><?= $item['photo_count'] ?> FOTO
                                            </span>
                                        </div>
                                        <div class="position-absolute bottom-0 start-0 w-100 p-4" style="background: linear-gradient(to top, rgba(15, 23, 42, 0.9), transparent);">
                                            <p class="text-white mb-0 small fw-bold"><i class="bi bi-calendar3 me-2 text-orange"></i> <?= date('d M Y', strtotime($item['tanggal'])) ?></p>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="bg-light d-flex align-items-center justify-content-center" style="height: 250px;">
                                        <i class="bi bi-image text-secondary fs-1"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="card-body p-4 bg-white">
                                    <h6 class="fw-bold mb-2 text-dark text-truncate" style="font-size: 1.05rem;"><?= htmlspecialchars($item['nama_kegiatan']) ?></h6>

                                </div>
                            </div>
                        </a>
                    </div>
                    <?php 
                    $delay += 200;
                    endwhile; 
                    ?>
                <?php else: ?>
                    <div class="col-12" data-aos="zoom-in">
                        <div class="text-center py-5 px-4 bg-white shadow-soft" style="border-radius: 30px; border: 2px dashed #E2E8F0;">
                            <div class="d-inline-flex align-items-center justify-content-center mb-4" 
                                 style="width: 80px; height: 80px; background: #F1F5F9; border-radius: 20px; color: #0F172A;">
                                <i class="bi bi-images fs-1"></i>
                            </div>
                            <h5 class="fw-bold mb-2">Belum Ada Dokumentasi</h5>
                            <p class="text-secondary mb-4">Galeri foto kegiatan akan segera kami update di sini.</p>
                            <a href="<?= BASE_URL ?>pages/gallery.php" class="btn btn-secondary-custom px-5 py-2">
                                Lihat Semua Galeri
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($galleryItems && $galleryItems->num_rows > 0): ?>
            <div class="text-center mt-5" data-aos="fade-up">
                <a href="<?= BASE_URL ?>pages/gallery.php" class="btn btn-primary-custom rounded-pill px-5">
                    Lihat Semua Galeri <i class="bi bi-arrow-right ms-2"></i>
                </a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ===================== -->
    <!-- PESAN RAHASIA -->
    <!-- ===================== -->
    <section class="py-5" style="background: #F8FAFC;">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-lg-8" data-aos="zoom-in">
                    <div class="secret-form shadow-lg" style="background: #FFFFFF; border-radius: 30px; border: 1px solid rgba(15, 23, 42, 0.05); overflow: hidden;">
                        <div class="text-center p-4 p-lg-5" style="background: linear-gradient(135deg, #FFF7ED, #FFFFFF);">
                            <span class="badge mb-3 px-3 py-2 rounded-pill" style="background: #F97316; color: white; font-weight: 700; font-size: 0.7rem;">PESAN RAHASIA</span>
                            <h4 class="fw-bold mb-3" style="color: #0F172A;">Sampaikan Saran & Kritik Kamu</h4>
                            <p class="text-secondary small fw-medium mx-auto" style="max-width: 500px;">Bantu kami menjadi lebih baik. Sampaikan kritik, saran, atau pertanyaanmu secara anonim di sini. Jangan lupa gunakan bahasa yang sopan ya! 😊</p>
                        </div>
                        <div class="p-4 p-lg-5 pt-0">
                            <form id="secretForm" onsubmit="submitSecretMessage(event)">
                                <div class="mb-4">
                                    <textarea id="secretMessage" class="form-control border-0 shadow-sm" rows="5" placeholder="Tulis pesan rahasiamu di sini..." required style="border-radius: 20px; background: #F8FAFC; padding: 20px; font-size: 0.95rem; resize: none;"></textarea>
                                </div>
                                <button type="submit" class="btn-primary-custom w-100 py-3">
                                    <i class="bi bi-send-fill me-2"></i> Kirim Pesan Sekarang
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===================== -->
    <!-- FOOTER -->
    <!-- ===================== -->
    <footer class="py-5" style="background: #111827; color: #9CA3AF;">
        <div class="container pt-4">
            <div class="row g-4 mb-5">
                <!-- Brand & Social -->
                <div class="col-lg-4 mb-3" data-aos="fade-right">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="bg-white p-2 rounded-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                            <img src="<?= BASE_URL ?>assets/images/hmjnobg.png" alt="Logo" class="img-fluid">
                        </div>
                        <div>
                            <h5 class="fw-bold text-white mb-0">HMJ Tekinfo</h5>
                            <small style="color: #6B7280;">Politeknik Negeri Padang</small>
                        </div>
                    </div>
                    <p class="mb-4" style="line-height: 1.6; max-width: 90%;">
                        Wadah aspirasi dan pengembangan potensi mahasiswa Teknologi Informasi yang inovatif, kontributif, dan berkarakter.
                    </p>
                </div>

                <!-- Navigation -->
                <div class="col-6 col-md-4 col-lg-2 offset-lg-1" data-aos="fade-up" data-aos-delay="100">
                    <h6 class="fw-bold mb-4 text-white text-uppercase" style="letter-spacing: 1px;">MENU</h6>
                    <ul class="list-unstyled d-flex flex-column gap-2">
                        <li><a href="<?= BASE_URL ?>pages/landing.php" class="footer-link">Home</a></li>
                        <li><a href="<?= BASE_URL ?>pages/kegiatan/upcoming.php" class="footer-link">Event Akan Datang</a></li>
                        <li><a href="<?= BASE_URL ?>pages/kegiatan/events.php" class="footer-link">Event Selesai</a></li>
                        <li><a href="<?= BASE_URL ?>pages/gallery.php" class="footer-link">Galeri</a></li>
                    </ul>
                </div>

                <!-- Contact -->
                <div class="col-6 col-md-4 col-lg-3" data-aos="fade-up" data-aos-delay="200">
                    <h6 class="fw-bold mb-4 text-white text-uppercase" style="letter-spacing: 1px;">KONTAK</h6>
                    <ul class="list-unstyled d-flex flex-column gap-3">
                        <li class="d-flex gap-3">
                            <i class="bi bi-envelope-fill fs-5" style="color: #F97316;"></i>
                            <span style="font-size: 0.95rem;">hmjtekinfopnp23@gmail.com</span>
                        </li>
                        <li class="d-flex gap-3">
                            <i class="bi bi-instagram fs-5" style="color: #F97316;"></i>
                            <a href="https://www.instagram.com/hmjtekinfopnp" target="_blank" class="text-decoration-none" style="color: inherit;">
                                <span style="font-size: 0.95rem;">@hmjtekinfopnp</span>
                            </a>
                        </li>
                        <li class="d-flex gap-3">
                            <i class="bi bi-geo-alt-fill fs-5" style="color: #F97316;"></i>
                            <a href="https://www.google.com/maps/search/?api=1&query=Politeknik+Negeri+Padang+Limau+Manis" target="_blank" class="text-decoration-none" style="color: inherit;">
                                <span style="font-size: 0.95rem;">Kampus Politeknik Negeri Padang, Limau Manis, Padang</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- CTA -->
                <div class="col-md-4 col-lg-2" data-aos="fade-up" data-aos-delay="300">
                    <h6 class="fw-bold mb-4 text-white text-uppercase" style="letter-spacing: 1px;">AKADEMIK</h6>
                    <div class="p-3 rounded-3" style="border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                        <p class="small mb-3 text-white-50">Akses cepat ke portal akademik</p>
                        <a href="<?= BASE_URL ?>admin/" class="btn btn-sm w-100 fw-bold d-flex align-items-center justify-content-center gap-2" 
                           style="background: #F97316; color: white; border: none; padding-top: 10px; padding-bottom: 10px; border-radius: 12px;">
                            <i class="bi bi-shield-lock"></i> Admin Panel
                        </a>
                    </div>
                </div>
            </div>

            <hr class="my-4" style="border-color: rgba(255,255,255,0.1);">
            
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <p class="small mb-0 text-center text-md-start">
                    &copy; <?= date('Y') ?> HMJ Teknologi Informasi. All rights reserved.
                </p>
            </div>
        </div>

        <style>
            .footer-link {
                color: #9CA3AF;
                text-decoration: none;
                transition: color 0.2s ease;
            }
            .footer-link:hover {
                color: #F97316;
            }
        </style>
    </footer>

    <!-- Scripts -->
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- AOS Library -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100,
            easing: 'ease-out-cubic'
        });

        function submitSecretMessage(e) {
            e.preventDefault();
            const message = document.getElementById('secretMessage').value;
            
            Swal.fire({
                title: 'Mengirim...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            fetch('<?= BASE_URL ?>pages/process_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: message })
            })
            .then(response => response.json())
            .then(data => {
                if(data.status === 'success') {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: 'Pesan rahasia kamu sudah terkirim. Terima kasih atas masukannya!',
                        icon: 'success',
                        confirmButtonColor: '#F97316',
                        customClass: { popup: 'rounded-4' }
                    });
                    document.getElementById('secretForm').reset();
                } else {
                    Swal.fire({
                        title: 'Oops...',
                        text: 'Gagal mengirim pesan. Coba lagi nanti ya.',
                        icon: 'error',
                        confirmButtonColor: '#F97316',
                        customClass: { popup: 'rounded-4' }
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error!',
                    text: 'Terjadi kesalahan sistem.',
                    icon: 'error',
                    confirmButtonColor: '#F97316',
                    customClass: { popup: 'rounded-4' }
                });
            });
        }

        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (navbar) {
                if (window.scrollY > 50) {
                    navbar.classList.add('navbar-scrolled', 'shadow-sm');
                } else {
                    navbar.classList.remove('navbar-scrolled', 'shadow-sm');
                }
            }
        });
    </script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
