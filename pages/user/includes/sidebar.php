<?php
/**
 * Sidebar untuk halaman Dashboard User.
 * Menampilkan menu navigasi utama untuk pengguna yang masuk.
 */

// Mendapatkan nama file script yang sedang berjalan untuk menentukan link yang aktif
$currentScript = $_SERVER['PHP_SELF'];
?>
<!-- Sidebar HIMA TI - Desain Putih dengan Aksen Oranye -->
<div class="offcanvas-md offcanvas-start sidebar-hima h-100" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel" style="width: 240px; position: fixed; top: 0; left: 0; z-index: 1045; overflow-y: auto;">
    <div class="pt-3 h-100 d-flex flex-column">
        
        <!-- Header Sidebar untuk tampilan Mobile -->
        <div class="d-md-none px-3 mb-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold" style="font-family: var(--font-heading); color: #1E293B;">Menu</span>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebarMenu" aria-label="Close"></button>
        </div>

        <!-- Bagian Branding / Logo -->
        <a href="<?= BASE_URL ?>pages/landing.php" class="px-4 mb-4 d-flex align-items-center gap-3 text-decoration-none">
            <img src="<?= BASE_URL ?>assets/images/hmjnobg.png" alt="Logo" width="40" height="40">
            <div class="line-height-sm">
                <span class="d-block fw-bold" style="font-family: var(--font-heading); letter-spacing: -0.5px; color: #1E293B;">HIMA <span style="color: #F97316;">TEKINFO</span></span>
                <span class="d-block text-muted small" style="font-size: 0.7rem;">Politeknik Negeri Padang</span>
            </div>
        </a>
        
        <!-- Daftar Menu Navigasi -->
        <ul class="nav flex-column px-2 gap-1 flex-grow-1">
            <!-- Menu Beranda -->
            <li class="nav-item">
                <a class="nav-link sidebar-link rounded-3 mx-1 <?= strpos($currentScript, '/user/dashboard.php') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/user/dashboard.php">
                    <i class="bi bi-grid-fill me-3"></i> Beranda
                </a>
            </li>
            
            <!-- Label Kategori Menu -->
            <li class="nav-item mt-4 px-3 text-uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 1px; color: #94A3B8;">Menu Utama</li>
            
            <!-- Menu Kegiatan -->
            <li class="nav-item">
                <a class="nav-link sidebar-link rounded-3 mx-1 <?= strpos($currentScript, '/user/events.php') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/user/events.php">
                    <i class="bi bi-calendar-event me-3"></i> Kegiatan
                </a>
            </li>
            <!-- Menu Absensi -->
            <li class="nav-item">
                <a class="nav-link sidebar-link rounded-3 mx-1 <?= strpos($currentScript, '/user/attendance.php') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/user/attendance.php">
                    <i class="bi bi-qr-code-scan me-3"></i> Absensi
                </a>
            </li>
            <!-- Menu Riwayat Kegiatan -->
            <li class="nav-item">
                <a class="nav-link sidebar-link rounded-3 mx-1 <?= strpos($currentScript, '/user/history.php') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/user/history.php">
                    <i class="bi bi-clock-history me-3"></i> Riwayat Kegiatan
                </a>
            </li>
            <!-- Menu Sertifikat -->
            <li class="nav-item">
                <a class="nav-link sidebar-link rounded-3 mx-1 <?= strpos($currentScript, '/user/certificates.php') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>pages/user/certificates.php">
                    <i class="bi bi-award me-3"></i> Sertifikat
                </a>
            </li>
        </ul>

        <!-- Bagian Bawah Sidebar (Tombol Logout) -->
        <div class="mt-auto px-3 pb-4">
            <hr class="my-4" style="border-color: #E2E8F0;">
            <a href="<?= BASE_URL ?>auth/logout.php" onclick="confirmLogout(event)" class="btn-logout-soft">
                <i class="bi bi-box-arrow-right"></i> Keluar
            </a>
        </div>
    </div>
</div>

<style>
    /* Styling agar sidebar selalu terlihat pada layar medium ke atas (>= 768px) */
    @media (min-width: 768px) {
        #sidebarMenu { transform: none !important; visibility: visible !important; }
    }
    
    /* Pengaturan warna latar belakang dan border sidebar */
    .sidebar-hima {
        background: #ffffff;
        border-right: 1px solid #F1F5F9;
    }
    
    /* Styling dasar link pada sidebar */
    .sidebar-link {
        color: #64748B;
        padding: 12px 16px;
        font-weight: 500;
        font-size: 0.9rem;
        transition: all 0.2s ease;
        position: relative;
    }
    
    /* Efek hover pada link sidebar */
    .sidebar-link:hover {
        background: #FFF7ED;
        color: #F97316;
    }
    
    /* Styling untuk link yang sedang aktif */
    .sidebar-link.active {
        background: linear-gradient(90deg, rgba(249, 115, 22, 0.1) 0%, rgba(249, 115, 22, 0.05) 100%);
        color: #F97316;
        font-weight: 600;
    }
    
    /* Garis indikator oranye di sebelah kiri link aktif */
    .sidebar-link.active::before {
        content: '';
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        width: 4px;
        height: 60%;
        background: #F97316;
        border-radius: 0 4px 4px 0;
    }
    
    /* Pengaturan lebar dan posisi ikon pada sidebar */
    .sidebar-link i {
        font-size: 1.1rem;
        width: 20px;
        text-align: center;
    }
    
    /* Styling khusus untuk tombol logout */
    .sidebar-logout {
        color: #94A3B8;
        font-weight: 500;
        font-size: 0.9rem;
        transition: color 0.2s ease;
    }
    
    /* Efek hover pada tombol logout (merah) */
    .sidebar-logout:hover {
        color: #DC2626;
    }
</style>
