<?php
require_once __DIR__ . '/../config/db_config.php';

$code = $_GET['code'] ?? '';

// Fetch Department from DB
$stmt = $conn->prepare("SELECT * FROM departments WHERE code = ?");
$stmt->bind_param("s", $code);
$stmt->execute();
$dept = $stmt->get_result()->fetch_assoc();

if (!$dept) {
    header("Location: landing.php");
    exit;
}

// Fetch Members from DB
$dept_id = $dept['id'];
$members_res = $conn->query("SELECT * FROM department_members WHERE department_id = $dept_id");
$members = [];
while ($row = $members_res->fetch_assoc()) {
    $members[] = $row;
}
$dept['members'] = $members;

// Decode programs if stored as JSON (Backwards compatibility with static array structure if needed)
// Since migration didn't handle programs specifically to a separate table, we'll keep hardcoded programs for now or mock them 
// based on description, OR we just pull them from the static file for now until fully migrated.
// For this request, the user focused on "adding photos and data of members". So DB for members is key.
// Let's keep the programs static or merge logic. 
// Actually, the migration didn't include programs. Let's fallback to static for programs to avoid breaking UI.
// Defaults for missing DB columns (programs, vision)
// Fetch Programs from DB
$prog_res = $conn->query("SELECT * FROM department_programs WHERE department_id = $dept_id ORDER BY is_featured DESC, created_at DESC");
$programs = [];
while ($row = $prog_res->fetch_assoc()) {
    $programs[] = $row;
}
$dept['programs'] = $programs;
$dept['vision'] = $dept['description'] ?? 'Mewujudkan departemen yang unggul dan berkontribusi aktif.';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Departemen <?= htmlspecialchars($dept['name']) ?> - HMJ Tekinfo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/custom.css" rel="stylesheet">
    <style>
        .hero-dept {
            background: linear-gradient(135deg, var(--bg-cream) 0%, #fff5e6 100%);
            padding: 80px 0 60px;
            text-align: center;
        }
        .icon-box {
            width: 80px; height: 80px;
            background: linear-gradient(135deg, var(--orange-warm), var(--orange-soft));
            color: white;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(249, 115, 22, 0.3);
        }
        .program-card {
            background: white;
            border: 1px solid rgba(0,0,0,0.05);
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s;
        }
        .program-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border-color: var(--orange-warm);
        }
    </style>
</head>
</head>
<body class="bg-surface">

    <?php include 'includes/navbar.php'; ?>

    <!-- HERO -->
    <header class="position-relative pt-5 pb-5" style="background: #FFFFFF; padding-top: 100px !important; overflow: hidden;">
        <!-- Mesh Gradient Background -->
        <div class="position-absolute top-0 start-0 w-100 h-100" style="z-index: 0; pointer-events: none;">
            <!-- Top Left Glow (Yellow) -->
            <div class="position-absolute" style="top: -150px; left: -150px; width: 500px; height: 500px; background: radial-gradient(circle, rgba(255, 183, 3, 0.4) 0%, rgba(255, 183, 3, 0) 70%); filter: blur(60px);"></div>
            <!-- Bottom Right Glow (Orange) -->
            <div class="position-absolute" style="bottom: -100px; right: -50px; width: 600px; height: 600px; background: radial-gradient(circle, rgba(251, 133, 0, 0.25) 0%, rgba(251, 133, 0, 0) 70%); filter: blur(80px);"></div>
            <!-- Center Soft Glow -->
            <div class="position-absolute top-50 start-50 translate-middle" style="width: 100%; height: 100%; background: radial-gradient(circle, rgba(255, 255, 255, 0.8) 0%, rgba(255, 248, 225, 0.2) 100%);"></div>
        </div>

        <div class="container position-relative z-1 text-center py-5">
            <!-- Fixed/Floating Back Button -->
            <div class="position-absolute top-0 start-0 m-3 m-md-0" style="z-index: 10;">
                <a href="<?= BASE_URL ?>pages/landing.php#perasa" class="btn-back-modern shadow-sm" data-aos="fade-right">
                    <i class="bi bi-chevron-left"></i>
                    <span class="d-none d-md-inline ms-1">Kembali</span>
                </a>
            </div>
            
            <div class="mb-4 d-inline-flex align-items-center justify-content-center p-4 rounded-4 shadow-sm bg-white" 
                 style="color: #F97316; width: 100px; height: 100px;" data-aos="zoom-in">
                 <i class="bi <?= $dept['icon'] ?> display-4"></i>
            </div>
            <h1 class="display-3 fw-bold mb-3 text-dark tracking-tight" style="font-family: 'Sora', sans-serif;" data-aos="fade-up" data-aos-delay="100"><?= htmlspecialchars($dept['name']) ?></h1>
            <p class="lead mx-auto text-secondary mb-0" style="max-width: 750px; line-height: 1.8; font-weight: 500; color: #4B5563 !important;" data-aos="fade-up" data-aos-delay="200">
                <?= htmlspecialchars($dept['description']) ?>
            </p>
        </div>
    </header>

    <!-- CONTENT -->
    <section class="py-5 bg-white">
        <div class="container">
            
            <!-- SECTION 1: DEPARTMENT OVERVIEW -->
            <div class="row g-5 align-items-center mb-5 pb-5 border-bottom">
                
                <!-- Left Column: Vision & Focus -->
                <div class="col-lg-7" data-aos="fade-right">
                    <div class="pe-lg-4">
                        <span class="badge bg-warning bg-opacity-10 text-warning px-3 py-2 rounded-pill mb-3 fw-bold tracking-wide">VISI & MISI</span>
                        <h2 class="fw-bold mb-4 text-dark">Membangun Profesionalisme & Integritas</h2>
                        
                        <!-- Vision Quote Box -->
                        <div class="p-4 rounded-4 mb-4 bg-surface-alt border-start border-4 border-warning shadow-sm">
                             <p class="mb-0 fs-5 fst-italic text-secondary" style="line-height: 1.8;">"<?= htmlspecialchars($dept['vision']) ?>"</p>
                        </div>
                        
                        <p class="text-secondary fs-5" style="line-height: 1.8;">
                           Departemen <?= htmlspecialchars($dept['name']) ?> berkomitmen untuk menjadi wadah aspirasi dan pengembangan diri mahasiswa. 
                           Fokus kami adalah menciptakan program-program yang berdampak nyata, berkelanjutan, dan relevan dengan kebutuhan mahasiswa Teknik Informatika masa kini.
                        </p>
                    </div>
                </div>

                <!-- Right Column: Head of Department -->
                <div class="col-lg-5" data-aos="fade-left">
                    <div class="card border-0 shadow rounded-4 overflow-hidden card-lift">
                        <div class="card-body p-5 text-center bg-white">
                            <h6 class="text-uppercase fw-bold text-muted small mb-4 tracking-wider">Kepala Departemen</h6>
                            
                            <?php 
                            // Find coordinator
                            $coord = null;
                            foreach($dept['members'] as $m) { if(stripos($m['role'], 'Koordinator') !== false || stripos($m['role'], 'Ketua') !== false) { $coord = $m; break; } }
                            if(!$coord && !empty($dept['members'])) $coord = $dept['members'][0];
                            ?>

                            <div class="position-relative d-inline-block mb-4">
                                <div class="rounded-circle p-1 bg-gradient-primary" style="background: linear-gradient(135deg, #FFB703, #FB8500);">
                                    <div class="bg-white rounded-circle p-1">
                                         <?php if(!empty($coord['photo'])): 
                                                $imgSrc = (strpos($coord['photo'], 'http') === 0) ? $coord['photo'] : BASE_URL . "assets/uploads/org/" . $coord['photo'];
                                            ?>
                                            <img src="<?= $imgSrc ?>" class="rounded-circle object-fit-cover" width="200" height="200" alt="Koordinator">
                                        <?php else: ?>
                                            <div class="rounded-circle bg-surface-alt d-flex align-items-center justify-content-center text-warning" style="width: 200px; height: 200px;">
                                                <span class="display-1 fw-bold"><?= strtoupper(substr($coord['name'] ?? 'K', 0, 1)) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <h4 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($coord['name'] ?? 'Belum Ditentukan') ?></h4>
                            <p class="text-primary fw-medium mb-0"><?= htmlspecialchars($coord['role'] ?? 'Koordinator') ?></p>
                        </div>
                    </div>
                </div>
            </div>


            <!-- SECTION 2: FEATURED PROGRAMS -->
            <?php if (!empty($dept['programs'])): ?>
            <div class="mb-5 pb-5 border-bottom">
                <div class="text-center mb-5" data-aos="fade-up">
                    <h3 class="fw-bold mb-2 text-dark" style="font-family: 'Sora', sans-serif;">Program Kerja Unggulan</h3>
                    <p class="text-muted fw-medium">Inisiatif utama yang kami jalankan periode ini.</p>
                </div>

                <div class="row g-4 justify-content-center">
                    <?php 
                    $delay = 0;
                    foreach ($dept['programs'] as $proker): 
                    ?>
                    <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= $delay ?>">
                        <div class="card h-100 border-0 shadow-soft rounded-4 p-4 proker-card bg-white" 
                             style="transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); border: 1px solid rgba(15, 23, 42, 0.03) !important;">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle shadow-sm d-flex align-items-center justify-content-center me-3 flex-shrink-0" 
                                     style="width: 54px; height: 54px; background: #FFF7ED; color: #F97316;">
                                    <i class="bi bi-patch-check-fill fs-4"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="fw-bold mb-1 text-dark" style="line-height: 1.4;"><?= htmlspecialchars($proker['title'] ?? '') ?></h6>
                                    <?php if(!empty($proker['description'])): ?>
                                        <p class="small text-secondary mb-0 line-clamp-2" style="font-weight: 500;"><?= htmlspecialchars($proker['description'] ?? '') ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php 
                    $delay += 100;
                    endforeach; 
                    ?>
                </div>
            </div>
            <?php endif; ?>

            <style>
                .proker-card:hover { 
                    transform: translateY(-8px); 
                    box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.1);
                    border-color: rgba(249, 115, 22, 0.2) !important;
                }
                .shadow-soft {
                    box-shadow: 0 10px 30px -5px rgba(15, 23, 42, 0.05);
                }
            </style>


            <!-- SECTION 3: TEAM MEMBERS -->
            <div class="mb-5">
                <div class="text-center mb-5" data-aos="fade-up">
                    <span class="badge bg-opacity-10 px-3 py-2 rounded-pill mb-3 fw-bold tracking-wide" style="background: rgba(249, 115, 22, 0.1); color: #F97316;">ORGANISASI</span>
                    <h3 class="fw-bold mb-2 text-dark" style="font-family: 'Sora', sans-serif;">Anggota Departemen</h3>
                    <p class="text-muted fw-medium">Mahasiswa terbaik yang siap berkontribusi.</p>
                </div>
                
                <div class="row g-4 justify-content-center">
                    <?php 
                    $delay = 0;
                    foreach ($dept['members'] as $member): 
                        if(stripos($member['role'], 'Koordinator') !== false || stripos($member['role'], 'Ketua') !== false) continue; 
                    ?>
                    <div class="col-6 col-md-4 col-lg-3" data-aos="zoom-in" data-aos-delay="<?= $delay ?>">
                        <div class="card h-100 border-0 shadow-sm text-center py-4 rounded-4 card-lift bg-white position-relative">
                            
                            <div class="mx-auto mb-3 position-relative" style="width: 140px; height: 140px;">
                                <?php if(!empty($member['photo'])): 
                                        $memImgSrc = (strpos($member['photo'], 'http') === 0) ? $member['photo'] : BASE_URL . "assets/uploads/org/" . $member['photo'];
                                    ?>
                                    <img src="<?= $memImgSrc ?>" class="w-100 h-100 rounded-circle object-fit-cover shadow-sm border border-3 border-white">
                                <?php else: ?>
                                     <div class="w-100 h-100 rounded-circle bg-surface-alt d-flex align-items-center justify-content-center text-warning border border-3 border-white shadow-sm">
                                        <span class="display-5 fw-bold"><?= strtoupper(substr($member['name'], 0, 1)) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <h6 class="fw-bold mb-1 text-dark px-2 text-truncate"><?= htmlspecialchars($member['name']) ?></h6>
                            <p class="small text-muted mb-0"><?= htmlspecialchars($member['role']) ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100,
            easing: 'ease-out-cubic'
        });
    </script>
</body>
</html>
