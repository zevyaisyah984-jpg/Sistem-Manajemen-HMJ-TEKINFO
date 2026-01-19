<?php
/**
 * ============================================================================
 * LAYOUT HEADER
 * ============================================================================
 * 
 * File ini adalah bagian atas (header) dari halaman website yang membutuhkan login.
 * Berisi: Logo, nama pengguna, navigasi menu, dan tombol logout.
 * 
 * Digunakan oleh: Halaman-halaman yang membutuhkan autentikasi (misal: dashboard)
 * Cara pakai: include 'layout/header.php'; di awal file PHP
 */

// Memuat sistem autentikasi untuk mengecek status login
require_once __DIR__ . '/../config/auth.php';

// ===========================================
// PENGAMANAN: Wajib Login
// ===========================================
// Fungsi ini akan mengarahkan ke halaman login jika pengguna belum login
requireAuth();

// Mengambil data pengguna yang sedang login untuk ditampilkan di header
$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Informasi HMJ-Tekinfo</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="/webpbl/assets/css/custom.css" rel="stylesheet">
</head>

<body class="bg-dark text-light">

<!-- HEADER -->
<header class="bg-black border-bottom border-secondary py-3">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <div class="logo-circle me-3">
                    <img src="/webpbl/assets/images/hmjnobg.png" alt="Logo" class="img-fluid" style="width: 60px; height: 60px;">
                </div>
                <div>
                    <h1 class="h4 mb-0 text-warning fw-bold">Sistem Informasi HMJ-Tekinfo</h1>
                    <small class="text-secondary">Loyalitas Tanpa Batas</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <!-- User Info -->
                <div class="text-end d-none d-md-block">
                    <small class="text-secondary">Selamat datang,</small>
                    <p class="mb-0 text-warning fw-bold"><?= htmlspecialchars($currentUser['nama_lengkap']) ?></p>
                    <small class="text-uppercase text-secondary"><?= htmlspecialchars($currentUser['role']) ?></small>
                </div>

                <!-- User Avatar -->
                <img src="/webpbl/assets/images/nobgadmin.png" alt="User" class="rounded-circle border border-warning" style="width: 45px; height: 45px; object-fit: cover;">

                <!-- Logout Button -->
                <a href="/webpbl/logout.php" onclick="return confirm('Yakin ingin logout?')" class="btn btn-warning text-dark fw-bold">
                    <span class="d-none d-md-inline">Logout</span>
                    <i class="bi bi-box-arrow-right d-md-none"></i>
                </a>
            </div>
        </div>
    </div>
</header>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark border-bottom border-secondary sticky-top">
    <div class="container">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse justify-content-center" id="mainNav">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link <?= (!isset($_GET['page']) || $_GET['page'] == 'dashboard') ? 'active text-warning' : '' ?>" href="/webpbl/index.php">
                        <i class="bi bi-speedometer2 me-1"></i> Dashboard
                    </a>
                </li>
                
                <?php if (hasRole('admin')): ?>
                <li class="nav-item">
                    <a class="nav-link" href="/webpbl/pages/admin/kegiatan/index.php">
                        <i class="bi bi-calendar-event me-1"></i> Kelola Kegiatan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/webpbl/pages/anggota/anggota.php">
                        <i class="bi bi-people me-1"></i> Data Anggota
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/webpbl/pages/kehadiran.php">
                        <i class="bi bi-qr-code-scan me-1"></i> Kehadiran
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/webpbl/pages/dokumentasi/dokumentasiKegiatan.php">
                        <i class="bi bi-images me-1"></i> Dokumentasi
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Main Content Wrapper -->
<main class="py-4">
