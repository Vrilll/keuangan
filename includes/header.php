<?php
if (!isset($page_title)) $page_title = 'Dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Sistem Laporan Keuangan Swadaya</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Header -->
    <div class="header">
        <button class="mobile-menu-toggle" id="mobileMenuToggle">
            <i class="fas fa-bars"></i>
        </button>

        <a href="dashboard.php" class="header-brand">
            <i class="fas fa-school"></i>
            <div>
                <div style="font-size: 1.2rem;">SMP Asy Syarifiyah</div>
                <div style="font-size: 0.75rem; font-weight: 400; color: var(--muted);">Sistem Keuangan Swadaya</div>
            </div>
        </a>

        <div class="header-actions">
            <div class="user-menu">
                <button class="user-menu-toggle" id="userMenuToggle">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="user-info">
                        <div class="user-name"><?= htmlspecialchars($auth->getCurrentUser()['nama_lengkap']) ?></div>
                        <div class="user-role"><?= $auth->getRoleDisplayName() ?></div>
                    </div>
                    <i class="fas fa-chevron-down"></i>
                </button>

                <div class="user-menu-dropdown" id="userMenuDropdown">
                    <a href="settings.php" class="user-menu-item">
                        <i class="fas fa-user-cog"></i>
                        Pengaturan Profil
                    </a>
                    <a href="logout.php" class="user-menu-item">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <ul class="sidebar-nav">
            <li class="sidebar-nav-item">
                <a href="dashboard.php" class="sidebar-nav-link <?= $current_page == 'dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-home"></i>
                    Dashboard
                </a>
            </li>

            <?php if ($auth->hasPermission('view_master_data')): ?>
            <li class="sidebar-nav-item">
                <a href="master-data.php" class="sidebar-nav-link <?= $current_page == 'master-data' ? 'active' : '' ?>">
                    <i class="fas fa-database"></i>
                    Master Data
                </a>
            </li>
            <?php endif; ?>

            <?php if ($auth->hasPermission('view_transactions')): ?>
            <li class="sidebar-nav-item">
                <a href="transactions.php" class="sidebar-nav-link <?= $current_page == 'transactions' ? 'active' : '' ?>">
                    <i class="fas fa-exchange-alt"></i>
                    Transaksi
                </a>
            </li>
            <?php endif; ?>

            <?php if ($auth->hasPermission('view_reports')): ?>
            <li class="sidebar-nav-item">
                <a href="reports.php" class="sidebar-nav-link <?= $current_page == 'reports' ? 'active' : '' ?>">
                    <i class="fas fa-file-alt"></i>
                    Laporan
                </a>
            </li>
            <?php endif; ?>

            <?php if ($auth->hasPermission('view_settings')): ?>
            <li class="sidebar-nav-item">
                <a href="settings.php" class="sidebar-nav-link <?= $current_page == 'settings' ? 'active' : '' ?>">
                    <i class="fas fa-cog"></i>
                    Pengaturan
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
