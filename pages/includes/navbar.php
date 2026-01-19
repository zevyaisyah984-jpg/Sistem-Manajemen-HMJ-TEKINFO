<?php
// Ensure session is started for auth check
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['nama_lengkap'] ?? 'User';
$userRole = $_SESSION['role'] ?? 'user';

// Fallback for $current_page if not defined by parent file
if (!isset($current_page)) {
    $current_page = basename($_SERVER['PHP_SELF']);
}
?>
<nav class="navbar navbar-expand-lg navbar-light fixed-top" style="background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(10px); box-shadow: 0 4px 20px rgba(0,0,0,0.03);">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>pages/landing.php">
            <img src="<?= BASE_URL ?>assets/images/hmjnobg.png" alt="Logo" width="40" height="40">
            <span class="fw-bold" style="color: var(--nav-dark);">HMJ Tekinfo</span>
        </a>
        
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item">
                    <a class="nav-link <?= $current_page == 'landing.php' ? 'active-link' : '' ?>" href="<?= BASE_URL ?>pages/landing.php">Home</a>
                </li>
                
                <!-- Dynamic Department Dropdown Removed -->

                <li class="nav-item">
                    <a class="nav-link <?= $current_page == 'upcoming.php' ? 'active-link' : '' ?>" href="<?= BASE_URL ?>pages/kegiatan/upcoming.php">Event Akan Datang</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $current_page == 'events.php' ? 'active-link' : '' ?>" href="<?= BASE_URL ?>pages/kegiatan/events.php">Event Selesai</a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'gallery.php') ? 'active-link' : '' ?>" href="<?= BASE_URL ?>pages/gallery.php">Galeri</a>
                </li>
                <!-- Tentang Kami Removed -->
            </ul>
            
            <!-- Auth Section -->
            <div class="d-flex align-items-center gap-2">
                <?php if ($isLoggedIn): ?>
                    <!-- User Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle rounded-pill px-3 d-flex align-items-center gap-2" 
                                type="button" data-bs-toggle="dropdown" aria-expanded="false" 
                                style="border: 1px solid rgba(0,0,0,0.1);">
                            <?php if (!empty($_SESSION['foto']) && file_exists(__DIR__ . '/../../assets/uploads/avatars/' . $_SESSION['foto'])): ?>
                                <img src="<?= BASE_URL ?>assets/uploads/avatars/<?= $_SESSION['foto'] ?>" class="rounded-circle object-fit-cover" style="width: 24px; height: 24px;">
                            <?php else: ?>
                                <i class="bi bi-person-circle" style="color: var(--orange-warm);"></i>
                            <?php endif; ?>
                            <span class="d-none d-md-inline"><?= htmlspecialchars($userName) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3">
                            <!-- User only sees Beranda Saya -->
                            <?php if ($userRole !== 'admin'): ?>
                            <li>
                                <a class="dropdown-item py-2" href="<?= BASE_URL ?>pages/user/dashboard.php">
                                    <i class="bi bi-speedometer2 me-2 text-primary"></i>Beranda Saya
                                </a>
                            </li>
                            <?php endif; ?>

                            <!-- Admin only sees Admin Panel -->
                            <?php if ($userRole === 'admin'): ?>
                            <li>
                                <a class="dropdown-item py-2" href="<?= BASE_URL ?>admin/dashboard.php">
                                    <i class="bi bi-gear me-2 text-secondary"></i>Admin Panel
                                </a>
                            </li>
                            <?php endif; ?>

                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item py-2" href="#" onclick="confirmLogout(event)" style="color: #F97316; font-weight: 500;">
                                    <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>auth/login.php" class="btn-auth btn-auth-primary">
                        <i class="bi bi-box-arrow-in-right"></i>Masuk
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- SweetAlert2 for Professional Confirmations -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function confirmLogout(event) {
        event.preventDefault();
        
        Swal.fire({
            title: 'Konfirmasi Keluar',
            text: "Apakah Anda yakin ingin mengakhiri sesi ini?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#F97316', // HIMA Orange
            cancelButtonColor: '#64748B', // Cool Grey
            confirmButtonText: 'Ya, Keluar',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            focusCancel: true,
            width: '400px',
            padding: '2rem',
            customClass: {
                popup: 'rounded-4 shadow-lg border-0',
                confirmButton: 'px-4 py-2 rounded-3 fw-bold',
                cancelButton: 'px-4 py-2 rounded-3 fw-bold'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Add exit animation or visual feedback here if needed
                window.location.href = '<?= BASE_URL ?>auth/logout.php';
            }
        });
    }
</script>

<style>
/* ===================================== */
/* NAVBAR NAVIGATION - ENHANCED STYLING  */
/* ===================================== */

/* Base Navigation Link Styling */
.navbar-nav .nav-link {
    color: #6B7280 !important; /* Neutral gray for inactive */
    font-weight: 500;
    padding: 0.5rem 1rem !important;
    position: relative;
    transition: color 0.3s ease;
}

/* Underline Pseudo Element */
.navbar-nav .nav-link::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    width: 0;
    height: 2.5px;
    background: linear-gradient(90deg, #F97316 0%, #FB923C 100%);
    border-radius: 2px;
    transition: all 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    transform: translateX(-50%);
}

/* Hover State - Underline slides in from center */
.navbar-nav .nav-link:hover {
    color: #F97316 !important;
}

.navbar-nav .nav-link:hover::after {
    width: 70%;
}

/* Active State - Persistent Underline */
.navbar-nav .nav-link.active-link {
    color: #F97316 !important;
    font-weight: 600;
}

.navbar-nav .nav-link.active-link::after {
    width: 80%;
    background: linear-gradient(90deg, #F97316 0%, #FB923C 100%);
}

/* Alternative: Underline slides from left (Premium feel) */
.navbar-nav.slide-left .nav-link::after {
    left: 1rem;
    transform: translateX(0);
}

.navbar-nav.slide-left .nav-link:hover::after,
.navbar-nav.slide-left .nav-link.active-link::after {
    width: calc(100% - 2rem);
}

/* ===================================== */
/* AUTH BUTTONS - MODERN UI              */
/* ===================================== */

.btn-auth {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.5rem 1.5rem;
    border-radius: 50px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 0.95rem;
    height: 40px;
    white-space: nowrap;
}

.btn-auth-outline {
    border: 1.5px solid #d1d5db;
    color: #4b5563;
    background: transparent;
}

.btn-auth-outline:hover {
    border-color: #9ca3af;
    color: #1f2937;
    background: #f3f4f6;
    transform: translateY(-2px);
}

.btn-auth-primary {
    background: linear-gradient(135deg, #F97316 0%, #FB923C 100%);
    color: white !important;
    border: none;
    box-shadow: 0 2px 8px rgba(249, 115, 22, 0.2);
}

.btn-auth-primary:hover {
    background: linear-gradient(135deg, #EA580C 0%, #F97316 100%);
    box-shadow: 0 4px 15px rgba(249, 115, 22, 0.35);
    transform: translateY(-2px);
}

/* ===================================== */
/* MOBILE RESPONSIVE                     */
/* ===================================== */

@media (max-width: 991.98px) {
    .navbar-nav .nav-link {
        padding: 0.75rem 1rem !important;
        border-left: 3px solid transparent;
        border-radius: 0;
    }
    
    .navbar-nav .nav-link::after {
        display: none; /* Hide underline on mobile */
    }
    
    /* Left indicator for mobile */
    .navbar-nav .nav-link.active-link {
        background: rgba(249, 115, 22, 0.08);
        border-left: 3px solid #F97316;
        border-radius: 0 8px 8px 0;
    }
    
    .navbar-nav .nav-link:hover {
        background: rgba(249, 115, 22, 0.05);
    }
}

/* ===================================== */
/* NAVBAR SCROLLED STATE                 */
/* ===================================== */

.navbar-scrolled {
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08) !important;
    background: rgba(255, 255, 255, 0.95) !important;
}
</style>
