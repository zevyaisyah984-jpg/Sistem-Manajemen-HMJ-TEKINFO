<?php
/**
 * ============================================================================
 * ADMIN SIDEBAR NAVIGATION
 * ============================================================================
 * 
 * Komponen navigasi samping untuk panel admin.
 * Menampilkan menu-menu pengelolaan: Dashboard, Event, Absensi, Peserta, dll.
 * 
 * Fitur:
 * - Highlight menu aktif berdasarkan URL saat ini
 * - Responsive: Berubah menjadi offcanvas di mobile
 * - Tombol logout
 * 
 * Digunakan oleh: Semua halaman di folder admin/
 * Cara pakai: include 'includes/sidebar.php'; di setiap halaman admin
 */

// Mengambil path script saat ini untuk menentukan menu yang aktif
$currentScript = $_SERVER['PHP_SELF'];
?>

<div class="sidebar border-end col-md-3 col-lg-2 p-0 bg-white sidebar-fixed">
    <div class="offcanvas-md offcanvas-start bg-white" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold text-warning" id="sidebarMenuLabel">HMJ TEKINFO</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebarMenu" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-0">
            <div class="position-sticky pt-3 px-3 w-100">
                <div class="px-2 mb-4 d-flex align-items-center gap-2 d-none d-md-flex">
                    <i class="bi bi-shield-check fs-4 text-warning"></i>
                    <span class="fw-bold fs-5">HMJ TEKINFO</span>
                </div>
                
                <ul class="nav flex-column gap-1" style="font-family: 'Inter', sans-serif;">
                    <li class="nav-item">
                        <a class="nav-link <?= strpos($currentScript, '/admin/dashboard.php') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/dashboard.php" style="font-size: 0.95rem;">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                    </li>
                    
                    <li class="nav-item mt-4 px-3 text-uppercase small text-secondary fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">Manajemen</li>
                    
                    <li class="nav-item">
                        <a class="nav-link text-nowrap <?= strpos($currentScript, '/events/') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/events/index.php" style="font-size: 0.95rem;">
                            <i class="bi bi-calendar-event me-2"></i> Data Event
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-nowrap <?= strpos($currentScript, '/attendance/') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/attendance/index.php" style="font-size: 0.95rem;">
                            <i class="bi bi-qr-code-scan me-2"></i> Sistem Absensi
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-nowrap <?= strpos($currentScript, '/peserta/') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/peserta/index.php" style="font-size: 0.95rem;">
                            <i class="bi bi-people me-2"></i> Data Peserta
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link text-nowrap <?= strpos($currentScript, '/users/') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/users/index.php" style="font-size: 0.95rem;">
                            <i class="bi bi-person-lines-fill me-2"></i> Data Pengguna
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-nowrap <?= strpos($currentScript, '/organization/') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/organization/index.php" style="font-size: 0.95rem;">
                            <i class="bi bi-people me-2"></i> Manajemen Anggota
                        </a>
                    </li>
                    
                    <li class="nav-item mt-4 px-3 text-uppercase small text-secondary fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">Pesan</li>
                    
                    <li class="nav-item">
                        <a class="nav-link text-nowrap <?= strpos($currentScript, '/messages/') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/messages/index.php" style="font-size: 0.95rem;">
                            <i class="bi bi-chat-quote-fill me-2"></i> Kotak Pesan
                        </a>
                    </li>
        
                    <li class="nav-item mt-4 px-3 text-uppercase small text-secondary fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">Laporan</li>
                    
                    <li class="nav-item">
                        <a class="nav-link text-nowrap <?= strpos($currentScript, '/documentation/') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/documentation/index.php" style="font-size: 0.95rem;">
                            <i class="bi bi-images me-2"></i> Dokumentasi
                        </a>
                    </li>


                    

                </ul>
        
                <div class="mt-5 px-3 mb-4">
                    <a href="<?= BASE_URL ?>admin/logout.php" class="btn btn-outline-danger w-100 btn-sm">
                        <i class="bi bi-box-arrow-left me-2"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
