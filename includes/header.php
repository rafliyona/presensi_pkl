<?php
// Current page for active nav highlighting
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistem Presensi Siswa Modern - PKL">
    <title>Presensi Siswa - <?= $pageTitle ?? 'Dashboard' ?></title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <i class="fas fa-qrcode"></i>
        </div>
        <div>
            <h5>PresensiKu</h5>
            <small>Sistem Presensi Digital</small>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-label">Menu Utama</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">
                    <i class="fas fa-th-large"></i> Dashboard
                </a>
            </li>
            <?php if (($_SESSION['role'] ?? 'admin') === 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link <?= $currentPage === 'scan' ? 'active' : '' ?>" href="scan.php">
                    <i class="fas fa-barcode"></i> Scan Presensi
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $currentPage === 'siswa' ? 'active' : '' ?>" href="siswa.php">
                    <i class="fas fa-user-graduate"></i> Data Siswa
                </a>
            </li>
            <?php endif; ?>
        </ul>

        <div class="nav-label mt-3">Laporan</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= $currentPage === 'riwayat' ? 'active' : '' ?>" href="riwayat.php">
                    <i class="fas fa-clock-rotate-left"></i> <?= ($_SESSION['role'] ?? 'admin') === 'siswa' ? 'Riwayat Saya' : 'Riwayat Harian' ?>
                </a>
            </li>
            <?php if (($_SESSION['role'] ?? 'admin') === 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link <?= $currentPage === 'rekap' ? 'active' : '' ?>" href="rekap.php">
                    <i class="fas fa-chart-bar"></i> Rekap Bulanan
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <a class="nav-link" href="logout.php">
            <i class="fas fa-right-from-bracket"></i> Logout
        </a>
    </div>
</aside>

<!-- Main Content -->
<div class="main-content">
    <!-- Top Navbar -->
    <div class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn-sidebar-toggle" id="btnSidebarToggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <h4><?= $pageTitle ?? 'Dashboard' ?></h4>
        </div>
        <div class="navbar-actions">
            <span class="text-muted d-none d-md-inline" style="font-size:.82rem;">
                <i class="fas fa-user-shield me-1"></i><?= $_SESSION['nama'] ?? 'Admin' ?>
            </span>
            <button class="btn-theme" onclick="toggleTheme()" title="Ganti Tema">
                <i class="fas fa-moon" id="themeIcon"></i>
            </button>
        </div>
    </div>

    <!-- Page Content -->
    <div class="content-wrapper fade-in">
