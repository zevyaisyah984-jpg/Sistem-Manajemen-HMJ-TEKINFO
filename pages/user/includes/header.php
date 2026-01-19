<?php
// Ensure we have access to DB for fetching the latest photo
if (!isset($conn)) {
    // Fallback if conn is not global (though it should be)
}

// Fetch Fresh User Data (Photo) - Standard across pages
$header_uid = $_SESSION['user_id'] ?? 0;
// Default
$header_photo = 'default-profile.png'; 

if ($header_uid > 0 && isset($conn)) {
    $stmt_h = $conn->prepare("SELECT profile_photo FROM users WHERE id = ?");
    $stmt_h->bind_param("i", $header_uid);
    $stmt_h->execute();
    $res_h = $stmt_h->get_result();
    if ($row_h = $res_h->fetch_assoc()) {
        if (!empty($row_h['profile_photo'])) {
            $header_photo = $row_h['profile_photo'];
        }
    }
    $stmt_h->close();
}

$header_name = $_SESSION['nama_lengkap'] ?? 'User';
$header_role = ucfirst($_SESSION['role'] ?? 'Anggota');

// Handle Page Titles
$h_title = isset($page_title) ? $page_title : 'Dashboard';
$h_subtitle = isset($page_subtitle) ? $page_subtitle : '';
?>

<!-- STANDARD USER HEADER -->
<div class="d-flex justify-content-between align-items-center mb-4">
    
    <!-- Left: Mobile Toggle & Page Title -->
    <div class="d-flex align-items-center gap-3">
        <!-- Mobile Sidebar Toggle -->
        <button class="btn border-0 p-0 d-md-none text-dark" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
            <i class="bi bi-list fs-1"></i>
        </button>
        
        <!-- Page Title & Greeting -->
        <div>
            <h1 class="h3 fw-bold mb-0 text-dark" style="letter-spacing: -0.5px;"><?= $h_title ?></h1>
            <?php if(!empty($h_subtitle)): ?>
                <p class="text-secondary mb-0 small"><?= $h_subtitle ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right: Global Actions (Notification & Profile) -->
    <div class="d-flex align-items-center gap-3">
        
        <!-- 1. Notification Bell -->
        <div class="dropdown">
            <button class="btn btn-white position-relative rounded-circle p-2 border-0" type="button" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="width: 40px; height: 40px; transition: all 0.2s;">
                <i class="bi bi-bell text-secondary fs-5"></i>
                <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle d-none">
                    <span class="visually-hidden">New alerts</span>
                </span>
            </button>
            <!-- Dropdown Content -->
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 mt-2 p-0 overflow-hidden" aria-labelledby="notifDropdown" style="width: 300px;">
                <li class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
                    <span class="fw-bold small text-uppercase text-muted">Notifikasi</span>
                    <a href="#" class="text-decoration-none small text-primary">Baca semua</a>
                </li>
                <li>
                    <div class="text-center p-4 text-muted small">
                        <i class="bi bi-bell-slash d-block fs-4 mb-2 opacity-50"></i>
                        Belum ada notifikasi baru
                    </div>
                </li>
            </ul>
        </div>

        <!-- 2. Vertical Divider -->
        <div class="bg-secondary bg-opacity-25" style="width: 1px; height: 32px;"></div>

        <!-- 3. User Profile (Pic & Name) -->
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center gap-2 text-decoration-none dropdown-toggle-no-arrow" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <!-- Text Info (Desktop Only) -->
                <div class="d-none d-md-block text-end line-height-sm me-1">
                    <span class="d-block fw-bold text-dark small" style="font-size: 0.9rem;"><?= htmlspecialchars(explode(' ', trim($header_name))[0]) ?></span>
                    <span class="d-block text-muted" style="font-size: 0.75rem;"><?= $header_role ?></span>
                </div>
                <!-- Avatar -->
                <img src="<?= BASE_URL ?>assets/uploads/avatars/<?= $header_photo ?>" 
                     onerror="this.src='<?= BASE_URL ?>assets/images/default-profile.png'"
                     alt="Profile" 
                     class="rounded-circle shadow-sm object-fit-cover bg-white" 
                     width="42" height="42" 
                     style="border: 2px solid white;">
            </a>
            
            <!-- Profile Dropdown Menu -->
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 mt-2 p-2" aria-labelledby="profileDropdown" style="min-width: 200px;">
                <li><a class="dropdown-item rounded-3 py-2" href="<?= BASE_URL ?>pages/user/profile.php"><i class="bi bi-person me-2 text-primary"></i> Profil Saya</a></li>
                <li><a class="dropdown-item rounded-3 py-2" href="<?= BASE_URL ?>pages/user/history.php"><i class="bi bi-clock-history me-2 text-info"></i> Riwayat</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item rounded-3 py-2 text-danger" href="<?= BASE_URL ?>auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Keluar</a></li>
            </ul>
        </div>

    </div>
</div>
