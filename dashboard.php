<?php
/**
 * Dashboard Page
 * Sistem Laporan Keuangan Swadaya Orangtua Siswa
 * SMP Asy Syarifiyah Tarogong
 */

require_once 'config.php';
require_once 'auth.php';

// Check if user is logged in
$auth->requireLogin();

$page_title = 'Dashboard';
$current_page = 'dashboard';

// Get dashboard data from database
$db = Database::getInstance()->getConnection();

// Get summary statistics
$stats = [];

// Total kegiatan aktif
$result = $db->query("SELECT COUNT(*) as total FROM kegiatan WHERE status = 'aktif'");
$stats['total_kegiatan'] = $result->fetch_assoc()['total'];

// Total pemasukan
$result = $db->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM pemasukan");
$stats['total_pemasukan'] = floatval($result->fetch_assoc()['total']);

// Total pengeluaran
$result = $db->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM pengeluaran");
$stats['total_pengeluaran'] = floatval($result->fetch_assoc()['total']);

// Total biaya langsung
$result = $db->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM pengeluaran WHERE klasifikasi = 'langsung'");
$stats['total_biaya_langsung'] = floatval($result->fetch_assoc()['total']);

// Total biaya tidak langsung
$result = $db->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM pengeluaran WHERE klasifikasi = 'tidak_langsung'");
$stats['total_biaya_tidak_langsung'] = floatval($result->fetch_assoc()['total']);

// Saldo
$stats['saldo'] = $stats['total_pemasukan'] - $stats['total_pengeluaran'];

// Efisiensi
$stats['efisiensi'] = $stats['total_pemasukan'] > 0 ?
    round(($stats['total_pengeluaran'] / $stats['total_pemasukan']) * 100, 2) : 0;

// Get kegiatan summary
$kegiatan_summary = [];
$result = $db->query("SELECT * FROM v_summary_kegiatan ORDER BY id DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $kegiatan_summary[] = $row;
}

// Get recent transactions
$recent_pemasukan = [];
$result = $db->query("SELECT * FROM v_laporan_pemasukan ORDER BY tanggal DESC, created_at DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $recent_pemasukan[] = $row;
}

$recent_pengeluaran = [];
$result = $db->query("SELECT * FROM v_laporan_pengeluaran ORDER BY tanggal DESC, created_at DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $recent_pengeluaran[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Sistem Laporan Keuangan Swadaya</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #2C3E50;
            --secondary: #27AE60;
            --danger: #E74C3C;
            --info: #3498DB;
            --background: #ECF0F1;
            --text: #2C3E50;
            --light: #FFFFFF;
            --muted: #7F8C8D;
            --border: #BDC3C7;
            --success: #27AE60;
            --warning: #F39C12;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--background);
            color: var(--text);
            min-height: 100vh;
        }

        .header {
            background: var(--light);
            border-bottom: 1px solid var(--border);
            padding: 15px 30px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 70px;
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: 15px;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
        }

        .header-brand i {
            font-size: 1.5rem;
            color: var(--info);
        }

        .user-menu {
            position: relative;
        }

        .user-menu-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px 15px;
            border-radius: 8px;
            transition: background 0.3s;
        }

        .user-menu-toggle:hover {
            background: var(--background);
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: var(--info);
            color: var(--light);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .user-name {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .user-role {
            font-size: 0.75rem;
            color: var(--muted);
        }

        .user-menu-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 10px;
            background: var(--light);
            border: 1px solid var(--border);
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            min-width: 200px;
            display: none;
        }

        .user-menu-dropdown.show {
            display: block;
        }

        .user-menu-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            color: var(--text);
            text-decoration: none;
            transition: background 0.3s;
        }

        .user-menu-item:hover {
            background: var(--background);
        }

        .sidebar {
            position: fixed;
            top: 70px;
            left: 0;
            width: 280px;
            height: calc(100vh - 70px);
            background: var(--light);
            border-right: 1px solid var(--border);
            padding: 30px 20px;
            overflow-y: auto;
            z-index: 999;
        }

        .sidebar-nav {
            list-style: none;
        }

        .sidebar-nav-item {
            margin-bottom: 5px;
        }

        .sidebar-nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: var(--text);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .sidebar-nav-link:hover {
            background: var(--background);
        }

        .sidebar-nav-link.active {
            background: var(--info);
            color: var(--light);
        }

        .main-content {
            margin-left: 280px;
            margin-top: 70px;
            padding: 30px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--light);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .stat-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
        }

        .stat-card-title {
            font-size: 0.9rem;
            color: var(--muted);
            font-weight: 600;
        }

        .stat-card-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .stat-card-value {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-card-description {
            font-size: 0.8rem;
            color: var(--muted);
        }

        .card {
            background: var(--light);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 1.2rem;
            font-weight: 700;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            text-align: left;
            padding: 12px;
            border-bottom: 2px solid var(--border);
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--muted);
        }

        .table td {
            padding: 12px;
            border-bottom: 1px solid var(--background);
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <a href="dashboard.php" class="header-brand">
            <i class="fas fa-school"></i>
            <div>
                <div style="font-size: 1.2rem;">SMP Asy Syarifiyah</div>
                <div style="font-size: 0.75rem; font-weight: 400; color: var(--muted);">Sistem Keuangan Swadaya</div>
            </div>
        </a>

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

    <!-- Sidebar -->
    <div class="sidebar">
        <ul class="sidebar-nav">
            <li class="sidebar-nav-item">
                <a href="dashboard.php" class="sidebar-nav-link active">
                    <i class="fas fa-home"></i>
                    Dashboard
                </a>
            </li>
            <?php if ($auth->hasPermission('view_master_data')): ?>
            <li class="sidebar-nav-item">
                <a href="master-data.php" class="sidebar-nav-link">
                    <i class="fas fa-database"></i>
                    Master Data
                </a>
            </li>
            <?php endif; ?>
            <?php if ($auth->hasPermission('view_transactions')): ?>
            <li class="sidebar-nav-item">
                <a href="transactions.php" class="sidebar-nav-link">
                    <i class="fas fa-exchange-alt"></i>
                    Transaksi
                </a>
            </li>
            <?php endif; ?>
            <?php if ($auth->hasPermission('view_reports')): ?>
            <li class="sidebar-nav-item">
                <a href="reports.php" class="sidebar-nav-link">
                    <i class="fas fa-file-alt"></i>
                    Laporan
                </a>
            </li>
            <?php endif; ?>
            <?php if ($auth->hasPermission('view_settings')): ?>
            <li class="sidebar-nav-item">
                <a href="settings.php" class="sidebar-nav-link">
                    <i class="fas fa-cog"></i>
                    Pengaturan
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Dashboard</h1>
            <p style="color: var(--muted);">Selamat datang di Sistem Laporan Keuangan Swadaya</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-card-header">
                    <span class="stat-card-title">Total Pemasukan</span>
                    <div class="stat-card-icon" style="background: rgba(39, 174, 96, 0.1); color: var(--success);">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                </div>
                <div class="stat-card-value" style="color: var(--success);">
                    <?= format_rupiah($stats['total_pemasukan']) ?>
                </div>
                <div class="stat-card-description">Dana masuk dari swadaya</div>
            </div>

            <div class="stat-card">
                <div class="stat-card-header">
                    <span class="stat-card-title">Total Pengeluaran</span>
                    <div class="stat-card-icon" style="background: rgba(231, 76, 60, 0.1); color: var(--danger);">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                </div>
                <div class="stat-card-value" style="color: var(--danger);">
                    <?= format_rupiah($stats['total_pengeluaran']) ?>
                </div>
                <div class="stat-card-description">Total biaya kegiatan</div>
            </div>

            <div class="stat-card">
                <div class="stat-card-header">
                    <span class="stat-card-title">Saldo</span>
                    <div class="stat-card-icon" style="background: rgba(52, 152, 219, 0.1); color: var(--info);">
                        <i class="fas fa-wallet"></i>
                    </div>
                </div>
                <div class="stat-card-value" style="color: var(--info);">
                    <?= format_rupiah($stats['saldo']) ?>
                </div>
                <div class="stat-card-description">Sisa dana tersedia</div>
            </div>

            <div class="stat-card">
                <div class="stat-card-header">
                    <span class="stat-card-title">Kegiatan Aktif</span>
                    <div class="stat-card-icon" style="background: rgba(243, 156, 18, 0.1); color: var(--warning);">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                </div>
                <div class="stat-card-value" style="color: var(--warning);">
                    <?= $stats['total_kegiatan'] ?>
                </div>
                <div class="stat-card-description">Kegiatan berjalan</div>
            </div>
        </div>

        <!-- Summary Kegiatan -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Ringkasan Kegiatan</h2>
                <a href="reports.php" style="color: var(--info); text-decoration: none;">
                    Lihat Semua <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Kegiatan</th>
                        <th>Pemasukan</th>
                        <th>Pengeluaran</th>
                        <th>Saldo</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kegiatan_summary as $kegiatan): ?>
                    <tr>
                        <td><?= htmlspecialchars($kegiatan['nama_kegiatan']) ?></td>
                        <td><?= format_rupiah($kegiatan['total_pemasukan']) ?></td>
                        <td><?= format_rupiah($kegiatan['total_pengeluaran']) ?></td>
                        <td><?= format_rupiah($kegiatan['saldo']) ?></td>
                        <td>
                            <?php if ($kegiatan['saldo'] >= 0): ?>
                                <span class="badge badge-success">Surplus</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Defisit</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($kegiatan_summary)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--muted);">Belum ada data kegiatan</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Recent Transactions -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Pemasukan Terbaru</h2>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kegiatan</th>
                            <th>Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_pemasukan as $item): ?>
                        <tr>
                            <td><?= format_date($item['tanggal']) ?></td>
                            <td><?= htmlspecialchars($item['nama_kegiatan']) ?></td>
                            <td style="color: var(--success); font-weight: 600;"><?= format_rupiah($item['jumlah']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recent_pemasukan)): ?>
                        <tr>
                            <td colspan="3" style="text-align: center; color: var(--muted);">Belum ada transaksi pemasukan</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Pengeluaran Terbaru</h2>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kategori</th>
                            <th>Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_pengeluaran as $item): ?>
                        <tr>
                            <td><?= format_date($item['tanggal']) ?></td>
                            <td><?= htmlspecialchars($item['nama_kategori']) ?></td>
                            <td style="color: var(--danger); font-weight: 600;"><?= format_rupiah($item['jumlah']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recent_pengeluaran)): ?>
                        <tr>
                            <td colspan="3" style="text-align: center; color: var(--muted);">Belum ada transaksi pengeluaran</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // User menu toggle
        const userMenuToggle = document.getElementById('userMenuToggle');
        const userMenuDropdown = document.getElementById('userMenuDropdown');

        userMenuToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            userMenuDropdown.classList.toggle('show');
        });

        document.addEventListener('click', (e) => {
            if (!userMenuToggle.contains(e.target)) {
                userMenuDropdown.classList.remove('show');
            }
        });
    </script>
</body>
</html>
