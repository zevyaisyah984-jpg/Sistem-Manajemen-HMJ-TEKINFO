<?php
// Include auth system
require_once __DIR__ . '/../config/auth.php';

// Require authentication for all pages using this header
requireAuth();

// Get current user
$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Pengelolaan HMJ TEKINFO</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        :root {
            --sidebar-width: 260px;
            --header-height: 60px;
        }
        body { 
            background-color: #0d0d0d; 
            overflow-x: hidden;
        }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, #1a1a2e 0%, #0f0f1a 100%);
            border-right: 1px solid #333;
            z-index: 1000;
            transition: transform 0.3s ease;
        }
        .sidebar-header {
            height: var(--header-height);
            padding: 0 1rem;
            border-bottom: 1px solid #333;
        }
        .sidebar-nav .nav-link {
            color: #888;
            padding: 0.8rem 1.2rem;
            border-left: 3px solid transparent;
            transition: all 0.2s;
        }
        .sidebar-nav .nav-link:hover {
            color: #fff;
            background: rgba(255,165,0,0.1);
            border-left-color: #ffc107;
        }
        .sidebar-nav .nav-link.active {
            color: #ffc107;
            background: rgba(255,165,0,0.1);
            border-left-color: #ffc107;
        }
        .sidebar-nav .nav-link i {
            width: 24px;
        }
        
        /* Main Content */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }
        .main-header {
            height: var(--header-height);
            background: #111;
            border-bottom: 1px solid #333;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .main-content {
            padding: 1.5rem;
        }
        
        /* Mobile */
        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .main-wrapper {
                margin-left: 0;
            }
        }
        
        /* Cards */
        .stat-card {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            border: 1px solid #333;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(255,165,0,0.1);
        }
    </style>
</head>

<body class="bg-dark text-light">

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header d-flex align-items-center">
        <img src="/webpbl/assets/images/hmjnobg.png" alt="Logo" width="40" height="40" class="me-2">
        <div>
            <h6 class="mb-0 text-warning fw-bold">HMJ TEKINFO</h6>
            <small class="text-secondary" style="font-size: 10px;">Sistem Pengelolaan</small>
        </div>
    </div>
    
    <nav class="sidebar-nav mt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="/webpbl/index.php">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>
            
            <?php if (hasRole('admin')): ?>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'anggota') !== false ? 'active' : '' ?>" href="/webpbl/pages/anggota/anggota.php">
                    <i class="bi bi-people me-2"></i> Data Anggota
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="/webpbl/pages/admin/struktur/index.php">
                    <i class="bi bi-diagram-3 me-2"></i> Struktur Organisasi
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'kegiatan') !== false ? 'active' : '' ?>" href="/webpbl/pages/admin/kegiatan/index.php">
                    <i class="bi bi-calendar-event me-2"></i> Manajemen Kegiatan
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'kehadiran') !== false ? 'active' : '' ?>" href="/webpbl/pages/kehadiran.php">
                    <i class="bi bi-qr-code-scan me-2"></i> Absensi Online
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'dokumentasi') !== false ? 'active' : '' ?>" href="/webpbl/pages/dokumentasi/dokumentasiKegiatan.php">
                    <i class="bi bi-images me-2"></i> Dokumentasi
                </a>
            </li>
            
            <li class="nav-item mt-3">
                <hr class="text-secondary mx-3">
            </li>
            <li class="nav-item">
                <a class="nav-link" href="/webpbl/pages/laporan/index.php">
                    <i class="bi bi-file-earmark-text me-2"></i> Laporan
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>

<!-- MAIN WRAPPER -->
<div class="main-wrapper">
    <!-- Top Header -->
    <header class="main-header d-flex align-items-center justify-content-between px-4">
        <div class="d-flex align-items-center">
            <button class="btn btn-dark d-lg-none me-3" onclick="document.getElementById('sidebar').classList.toggle('show')">
                <i class="bi bi-list fs-4"></i>
            </button>
            <h5 class="mb-0 text-white d-none d-md-block"><?= $pageTitle ?? 'Dashboard' ?></h5>
        </div>
        
        <div class="d-flex align-items-center gap-3">
            <div class="text-end d-none d-md-block">
                <small class="text-secondary">Selamat datang,</small>
                <p class="mb-0 text-warning fw-bold small"><?= htmlspecialchars($currentUser['nama_lengkap']) ?></p>
            </div>
            <img src="/webpbl/assets/images/nobgadmin.png" alt="User" class="rounded-circle border border-warning" style="width: 40px; height: 40px;">
            <a href="/webpbl/logout.php" onclick="return confirm('Yakin ingin logout?')" class="btn btn-outline-warning btn-sm">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </header>
    
    <!-- Main Content -->
    <main class="main-content">
