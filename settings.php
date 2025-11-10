<?php
/**
 * Settings & Profile Management Page
 * Manage profile, change password, user management, audit log, backup/restore
 */

require_once 'config.php';
require_once 'auth.php';

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$current_user = $auth->getCurrentUser();

// Determine which tabs to show based on permissions
$can_manage_users = $auth->hasPermission('manage_users');
$can_view_audit = $auth->hasPermission('view_audit_log');
$can_backup = $auth->hasPermission('manage_users'); // Only operator
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Sistem Keuangan Swadaya</title>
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

        /* Header */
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

        /* Sidebar */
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

        /* Main Content */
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

        /* Tabs */
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid var(--border);
            flex-wrap: wrap;
        }

        .tab {
            padding: 12px 24px;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--muted);
            transition: all 0.3s;
        }

        .tab:hover {
            color: var(--info);
        }

        .tab.active {
            color: var(--info);
            border-bottom-color: var(--info);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Cards */
        .card {
            background: var(--light);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .card-header {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--background);
        }

        .card-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary);
        }

        /* Info Box */
        .info-box {
            background: linear-gradient(135deg, rgba(52, 152, 219, 0.1) 0%, rgba(52, 152, 219, 0.05) 100%);
            border-left: 4px solid var(--info);
            padding: 20px;
            margin-bottom: 25px;
            border-radius: 8px;
        }

        .info-box h3 {
            margin: 0 0 10px 0;
            color: var(--info);
            font-size: 1rem;
            font-weight: 600;
        }

        .info-box p {
            margin: 8px 0;
            color: var(--text);
            font-size: 0.9rem;
            line-height: 1.6;
        }

        /* Forms */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--primary);
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px 15px;
            border: 2px solid var(--border);
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--info);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-group small {
            margin-top: 6px;
            color: var(--muted);
            font-size: 0.85rem;
        }

        /* Buttons */
        .btn-group {
            display: flex;
            gap: 12px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--info);
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }

        .btn-secondary {
            background: var(--muted);
            color: white;
        }

        .btn-secondary:hover {
            background: #6c7a89;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(127, 140, 141, 0.3);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-success:hover {
            background: #229954;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.3);
        }

        .btn-small {
            padding: 6px 12px;
            font-size: 0.85rem;
            border-radius: 6px;
        }

        /* Filter Box */
        .filter-box {
            background: var(--background);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        /* Table */
        .table-container {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .data-table th {
            text-align: left;
            padding: 12px;
            border-bottom: 2px solid var(--border);
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--muted);
            background: var(--background);
        }

        .data-table td {
            padding: 15px 12px;
            border-bottom: 1px solid var(--background);
            font-size: 0.9rem;
        }

        .data-table tr:hover {
            background: rgba(52, 152, 219, 0.05);
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge.operator {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger);
        }

        .badge.bendahara {
            background: rgba(52, 152, 219, 0.1);
            color: var(--info);
        }

        .badge.kepala_sekolah {
            background: rgba(243, 156, 18, 0.1);
            color: var(--warning);
        }

        .badge.yayasan {
            background: rgba(155, 89, 182, 0.1);
            color: #9B59B6;
        }

        .badge.aktif {
            background: rgba(39, 174, 96, 0.1);
            color: var(--success);
        }

        .badge.nonaktif {
            background: rgba(149, 165, 166, 0.1);
            color: var(--muted);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-edit {
            background: var(--info);
            color: white;
        }

        .btn-edit:hover {
            background: #2980b9;
        }

        .btn-delete {
            background: var(--danger);
            color: white;
        }

        .btn-delete:hover {
            background: #c0392b;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
        }

        .modal.show {
            display: block;
            animation: fadeIn 0.3s;
        }

        .modal-content {
            background-color: white;
            margin: 3% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            animation: slideDown 0.3s;
        }

        .modal-header {
            padding: 25px 30px;
            border-bottom: 2px solid var(--background);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-header h2 {
            margin: 0;
            color: var(--primary);
            font-size: 1.4rem;
        }

        .modal-body {
            padding: 30px;
        }

        .modal-footer {
            padding: 20px 30px;
            border-top: 2px solid var(--background);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .close {
            color: var(--muted);
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }

        .close:hover {
            color: var(--danger);
        }

        /* Notification */
        .notification {
            position: fixed;
            top: 90px;
            right: 30px;
            padding: 18px 25px;
            background: var(--success);
            color: white;
            border-radius: 10px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
            z-index: 3000;
            display: none;
            min-width: 300px;
            font-weight: 500;
        }

        .notification.show {
            display: block;
            animation: slideInRight 0.4s;
        }

        .notification.error {
            background: var(--danger);
        }

        .notification i {
            margin-right: 10px;
        }

        /* Loading */
        .loading {
            text-align: center;
            padding: 40px;
            color: var(--muted);
            font-size: 1rem;
        }

        .loading:before {
            content: "";
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid var(--border);
            border-top-color: var(--info);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin-right: 10px;
            vertical-align: middle;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 12px;
            margin-top: 25px;
        }

        .pagination button {
            padding: 10px 18px;
            border: 2px solid var(--border);
            background: white;
            cursor: pointer;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .pagination button:hover:not(:disabled) {
            background: var(--info);
            color: white;
            border-color: var(--info);
            transform: translateY(-2px);
        }

        .pagination button:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        #audit-page-info {
            font-weight: 600;
            color: var(--primary);
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive */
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

            .form-grid {
                grid-template-columns: 1fr;
            }

            .filter-row {
                grid-template-columns: 1fr;
            }

            .modal-content {
                width: 95%;
                margin: 10% auto;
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
                    <div class="user-name"><?php echo htmlspecialchars($current_user['nama_lengkap']); ?></div>
                    <div class="user-role"><?php echo strtoupper($current_user['role']); ?></div>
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
                <a href="dashboard.php" class="sidebar-nav-link">
                    <i class="fas fa-home"></i>
                    Dashboard
                </a>
            </li>
            <li class="sidebar-nav-item">
                <a href="master-data.php" class="sidebar-nav-link">
                    <i class="fas fa-database"></i>
                    Master Data
                </a>
            </li>
            <li class="sidebar-nav-item">
                <a href="transactions.php" class="sidebar-nav-link">
                    <i class="fas fa-exchange-alt"></i>
                    Transaksi
                </a>
            </li>
            <li class="sidebar-nav-item">
                <a href="reports.php" class="sidebar-nav-link">
                    <i class="fas fa-file-alt"></i>
                    Laporan
                </a>
            </li>
            <li class="sidebar-nav-item">
                <a href="settings.php" class="sidebar-nav-link active">
                    <i class="fas fa-cog"></i>
                    Pengaturan
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Pengaturan</h1>
            <p style="color: var(--muted);">Kelola profil, password, dan pengaturan sistem</p>
        </div>

        <!-- Notification -->
        <div class="notification" id="notification"></div>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab active" onclick="switchTab('profile')">
                <i class="fas fa-user"></i> Profil Saya
            </button>
            <button class="tab" onclick="switchTab('password')">
                <i class="fas fa-lock"></i> Ganti Password
            </button>
            <?php if ($can_manage_users): ?>
            <button class="tab" onclick="switchTab('users')">
                <i class="fas fa-users"></i> Manajemen User
            </button>
            <?php endif; ?>
            <?php if ($can_view_audit): ?>
            <button class="tab" onclick="switchTab('audit')">
                <i class="fas fa-history"></i> Audit Log
            </button>
            <?php endif; ?>
        </div>

        <!-- Profile Tab -->
        <div id="profile-tab" class="tab-content active">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-user-circle"></i> Informasi Profil</h2>
                </div>

                <div class="info-box">
                    <h3><i class="fas fa-info-circle"></i> Informasi Akun</h3>
                    <p><strong>Username:</strong> <?php echo htmlspecialchars($current_user['username']); ?></p>
                    <p><strong>Role:</strong> <span class="badge <?php echo $current_user['role']; ?>"><?php echo strtoupper($current_user['role']); ?></span></p>
                    <p><strong>Status:</strong> <span class="badge <?php echo $current_user['status']; ?>"><?php echo strtoupper($current_user['status']); ?></span></p>
                </div>

                <form id="profileForm" onsubmit="updateProfile(event)">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nama_lengkap"><i class="fas fa-user"></i> Nama Lengkap *</label>
                            <input type="text" id="nama_lengkap" required
                                   value="<?php echo htmlspecialchars($current_user['nama_lengkap']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="email"><i class="fas fa-envelope"></i> Email</label>
                            <input type="email" id="email"
                                   value="<?php echo htmlspecialchars($current_user['email'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="no_hp"><i class="fas fa-phone"></i> No. HP</label>
                            <input type="text" id="no_hp"
                                   value="<?php echo htmlspecialchars($current_user['no_hp'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Password Tab -->
        <div id="password-tab" class="tab-content">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-key"></i> Ganti Password</h2>
                </div>

                <div class="info-box">
                    <h3><i class="fas fa-shield-alt"></i> Keamanan Password</h3>
                    <p>Password minimal 8 karakter untuk keamanan akun Anda. Gunakan kombinasi huruf besar, huruf kecil, angka, dan simbol untuk password yang lebih kuat.</p>
                </div>

                <form id="passwordForm" onsubmit="changePassword(event)">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="old_password"><i class="fas fa-lock"></i> Password Lama *</label>
                            <input type="password" id="old_password" required>
                        </div>

                        <div class="form-group">
                            <label for="new_password"><i class="fas fa-key"></i> Password Baru *</label>
                            <input type="password" id="new_password" required minlength="8">
                            <small>Minimal 8 karakter</small>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password"><i class="fas fa-check-circle"></i> Konfirmasi Password Baru *</label>
                            <input type="password" id="confirm_password" required minlength="8">
                        </div>
                    </div>

                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Ubah Password
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="resetPasswordForm()">
                            <i class="fas fa-redo"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($can_manage_users): ?>
        <!-- Users Management Tab -->
        <div id="users-tab" class="tab-content">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-users-cog"></i> Manajemen User</h2>
                </div>

                <div class="btn-group">
                    <button type="button" class="btn btn-success" onclick="openUserModal()">
                        <i class="fas fa-user-plus"></i> Tambah User Baru
                    </button>
                </div>

                <div class="filter-box">
                    <div class="filter-row">
                        <div class="form-group">
                            <label for="filter_role"><i class="fas fa-filter"></i> Filter Role</label>
                            <select id="filter_role" onchange="loadUsers()">
                                <option value="">Semua Role</option>
                                <option value="operator">Operator</option>
                                <option value="bendahara">Bendahara</option>
                                <option value="kepala_sekolah">Kepala Sekolah</option>
                                <option value="yayasan">Yayasan</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="filter_status"><i class="fas fa-filter"></i> Filter Status</label>
                            <select id="filter_status" onchange="loadUsers()">
                                <option value="">Semua Status</option>
                                <option value="aktif" selected>Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div id="users-loading" class="loading" style="display: none;">Memuat data...</div>

                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Role</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="users-tbody">
                            <!-- Will be populated by JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($can_view_audit): ?>
        <!-- Audit Log Tab -->
        <div id="audit-tab" class="tab-content">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-clipboard-list"></i> Audit Log</h2>
                </div>

                <div class="filter-box">
                    <div class="filter-row">
                        <div class="form-group">
                            <label for="audit_action"><i class="fas fa-filter"></i> Filter Aksi</label>
                            <select id="audit_action" onchange="loadAuditLog()">
                                <option value="">Semua Aksi</option>
                                <option value="LOGIN">Login</option>
                                <option value="LOGOUT">Logout</option>
                                <option value="CREATE_USER">Create User</option>
                                <option value="UPDATE_USER">Update User</option>
                                <option value="DEACTIVATE_USER">Deactivate User</option>
                                <option value="CHANGE_PASSWORD">Change Password</option>
                                <option value="UPDATE_PROFILE">Update Profile</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="audit_start_date"><i class="fas fa-calendar"></i> Tanggal Mulai</label>
                            <input type="date" id="audit_start_date" onchange="loadAuditLog()">
                        </div>

                        <div class="form-group">
                            <label for="audit_end_date"><i class="fas fa-calendar"></i> Tanggal Akhir</label>
                            <input type="date" id="audit_end_date" onchange="loadAuditLog()">
                        </div>
                    </div>
                </div>

                <div id="audit-loading" class="loading" style="display: none;">Memuat data...</div>

                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>User</th>
                                <th>Aksi</th>
                                <th>Tabel</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody id="audit-tbody">
                            <!-- Will be populated by JavaScript -->
                        </tbody>
                    </table>
                </div>

                <div class="pagination" id="audit-pagination">
                    <button onclick="changeAuditPage(-1)" id="audit-prev">
                        <i class="fas fa-chevron-left"></i> Prev
                    </button>
                    <span id="audit-page-info">Page 1</span>
                    <button onclick="changeAuditPage(1)" id="audit-next">
                        Next <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- User Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="userModalTitle">Tambah User</h2>
                <span class="close" onclick="closeUserModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="userForm" onsubmit="saveUser(event)">
                    <input type="hidden" id="user_id">

                    <div class="form-group">
                        <label for="user_username"><i class="fas fa-user"></i> Username *</label>
                        <input type="text" id="user_username" required>
                    </div>

                    <div class="form-group">
                        <label for="user_password"><i class="fas fa-lock"></i> Password *</label>
                        <input type="password" id="user_password" minlength="8">
                        <small id="password_hint">Minimal 8 karakter. Kosongkan jika tidak ingin mengubah password.</small>
                    </div>

                    <div class="form-group">
                        <label for="user_nama"><i class="fas fa-id-card"></i> Nama Lengkap *</label>
                        <input type="text" id="user_nama" required>
                    </div>

                    <div class="form-group">
                        <label for="user_role"><i class="fas fa-user-tag"></i> Role *</label>
                        <select id="user_role" required>
                            <option value="">-- Pilih Role --</option>
                            <option value="operator">Operator</option>
                            <option value="bendahara">Bendahara</option>
                            <option value="kepala_sekolah">Kepala Sekolah</option>
                            <option value="yayasan">Yayasan</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="user_email"><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" id="user_email">
                    </div>

                    <div class="form-group">
                        <label for="user_hp"><i class="fas fa-phone"></i> No. HP</label>
                        <input type="text" id="user_hp">
                    </div>

                    <div class="form-group">
                        <label for="user_status"><i class="fas fa-toggle-on"></i> Status *</label>
                        <select id="user_status" required>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeUserModal()">
                    <i class="fas fa-times"></i> Batal
                </button>
                <button type="button" class="btn btn-primary" onclick="document.getElementById('userForm').requestSubmit()">
                    <i class="fas fa-save"></i> Simpan
                </button>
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

        // Utility function for API requests
        async function apiRequest(url, method = 'GET', data = null) {
            const options = {
                method: method,
                headers: {
                    'Content-Type': 'application/json'
                }
            };

            if (data && method !== 'GET') {
                options.body = JSON.stringify(data);
            }

            try {
                const response = await fetch(url, options);
                const result = await response.json();

                if (!result.success && result.message) {
                    showNotification(result.message, 'error');
                }

                return result;
            } catch (error) {
                console.error('API Error:', error);
                showNotification('Terjadi kesalahan saat menghubungi server', 'error');
                return { success: false, message: error.message };
            }
        }

        // Show notification
        function showNotification(message, type = 'success') {
            const notification = document.getElementById('notification');
            const icon = type === 'error' ? 'fas fa-exclamation-circle' : 'fas fa-check-circle';
            notification.innerHTML = `<i class="${icon}"></i> ${message}`;
            notification.className = 'notification show ' + (type === 'error' ? 'error' : '');

            setTimeout(() => {
                notification.classList.remove('show');
            }, 4000);
        }

        // Switch tabs
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });

            // Show selected tab
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.classList.add('active');

            // Load data for specific tabs
            if (tabName === 'users') {
                loadUsers();
            } else if (tabName === 'audit') {
                loadAuditLog();
            }
        }

        // Update profile
        async function updateProfile(e) {
            e.preventDefault();

            const data = {
                nama_lengkap: document.getElementById('nama_lengkap').value,
                email: document.getElementById('email').value,
                no_hp: document.getElementById('no_hp').value
            };

            const result = await apiRequest('/keuangan/api/users.php?action=update_profile', 'POST', data);

            if (result.success) {
                showNotification(result.message, 'success');
            }
        }

        // Change password
        async function changePassword(e) {
            e.preventDefault();

            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (newPassword !== confirmPassword) {
                showNotification('Password baru dan konfirmasi tidak cocok', 'error');
                return;
            }

            const data = {
                old_password: document.getElementById('old_password').value,
                new_password: newPassword,
                confirm_password: confirmPassword
            };

            const result = await apiRequest('/keuangan/api/users.php?action=change_password', 'POST', data);

            if (result.success) {
                showNotification(result.message, 'success');
                resetPasswordForm();
            }
        }

        // Reset password form
        function resetPasswordForm() {
            document.getElementById('passwordForm').reset();
        }

        // Load users
        async function loadUsers() {
            document.getElementById('users-loading').style.display = 'block';

            const role = document.getElementById('filter_role').value;
            const status = document.getElementById('filter_status').value;

            let url = '/keuangan/api/users.php?';
            if (role) url += `role=${role}&`;
            if (status) url += `status=${status}&`;

            const result = await apiRequest(url);

            document.getElementById('users-loading').style.display = 'none';

            if (result.success) {
                const tbody = document.getElementById('users-tbody');
                tbody.innerHTML = '';

                if (result.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; color: var(--muted); padding: 40px;"><i class="fas fa-inbox" style="font-size: 2rem; display: block; margin-bottom: 10px;"></i>Tidak ada data</td></tr>';
                    return;
                }

                result.data.forEach(user => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td><strong>${user.username}</strong></td>
                        <td>${user.nama_lengkap}</td>
                        <td><span class="badge ${user.role}">${user.role.replace('_', ' ').toUpperCase()}</span></td>
                        <td>${user.email || '-'}</td>
                        <td><span class="badge ${user.status}">${user.status.toUpperCase()}</span></td>
                        <td class="action-buttons">
                            <button class="btn-small btn-edit" onclick='editUser(${JSON.stringify(user)})'>
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn-small btn-delete" onclick="deleteUser(${user.id}, '${user.username}')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </td>
                    `;
                    tbody.appendChild(row);
                });
            }
        }

        // Open user modal
        function openUserModal() {
            document.getElementById('userModalTitle').innerHTML = '<i class="fas fa-user-plus"></i> Tambah User';
            document.getElementById('userForm').reset();
            document.getElementById('user_id').value = '';
            document.getElementById('user_password').required = true;
            document.getElementById('password_hint').textContent = 'Minimal 8 karakter';
            document.getElementById('userModal').classList.add('show');
        }

        // Close user modal
        function closeUserModal() {
            document.getElementById('userModal').classList.remove('show');
        }

        // Edit user
        function editUser(user) {
            document.getElementById('userModalTitle').innerHTML = '<i class="fas fa-user-edit"></i> Edit User';
            document.getElementById('user_id').value = user.id;
            document.getElementById('user_username').value = user.username;
            document.getElementById('user_password').value = '';
            document.getElementById('user_password').required = false;
            document.getElementById('password_hint').textContent = 'Minimal 8 karakter. Kosongkan jika tidak ingin mengubah password.';
            document.getElementById('user_nama').value = user.nama_lengkap;
            document.getElementById('user_role').value = user.role;
            document.getElementById('user_email').value = user.email || '';
            document.getElementById('user_hp').value = user.no_hp || '';
            document.getElementById('user_status').value = user.status;
            document.getElementById('userModal').classList.add('show');
        }

        // Save user
        async function saveUser(e) {
            e.preventDefault();

            const id = document.getElementById('user_id').value;
            const password = document.getElementById('user_password').value;

            const data = {
                username: document.getElementById('user_username').value,
                nama_lengkap: document.getElementById('user_nama').value,
                role: document.getElementById('user_role').value,
                email: document.getElementById('user_email').value,
                no_hp: document.getElementById('user_hp').value,
                status: document.getElementById('user_status').value
            };

            if (id) {
                data.id = parseInt(id);
                if (password) {
                    data.password = password;
                }
            } else {
                data.password = password;
            }

            const method = id ? 'PUT' : 'POST';
            const result = await apiRequest('/keuangan/api/users.php', method, data);

            if (result.success) {
                showNotification(result.message, 'success');
                closeUserModal();
                loadUsers();
            }
        }

        // Delete user
        async function deleteUser(id, username) {
            if (!confirm(`Yakin ingin menghapus user "${username}"?\n\nUser akan dinonaktifkan, tidak dihapus permanen.`)) {
                return;
            }

            const result = await apiRequest('/keuangan/api/users.php', 'DELETE', { id });

            if (result.success) {
                showNotification(result.message, 'success');
                loadUsers();
            }
        }

        // Audit log variables
        let auditOffset = 0;
        const auditLimit = 20;

        // Load audit log
        async function loadAuditLog() {
            document.getElementById('audit-loading').style.display = 'block';

            const action = document.getElementById('audit_action').value;
            const start_date = document.getElementById('audit_start_date').value;
            const end_date = document.getElementById('audit_end_date').value;

            let url = `/keuangan/api/audit_log.php?limit=${auditLimit}&offset=${auditOffset}`;
            if (action) url += `&action=${action}`;
            if (start_date) url += `&start_date=${start_date}`;
            if (end_date) url += `&end_date=${end_date}`;

            const result = await apiRequest(url);

            document.getElementById('audit-loading').style.display = 'none';

            if (result.success) {
                const tbody = document.getElementById('audit-tbody');
                tbody.innerHTML = '';

                if (result.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: var(--muted); padding: 40px;"><i class="fas fa-inbox" style="font-size: 2rem; display: block; margin-bottom: 10px;"></i>Tidak ada data</td></tr>';
                    return;
                }

                result.data.forEach(log => {
                    const row = document.createElement('tr');
                    const date = new Date(log.created_at);
                    row.innerHTML = `
                        <td><i class="fas fa-clock" style="color: var(--muted); margin-right: 5px;"></i>${date.toLocaleString('id-ID')}</td>
                        <td>
                            <strong>${log.nama_lengkap || log.username || '-'}</strong><br>
                            <small style="color: var(--muted);">${log.role || '-'}</small>
                        </td>
                        <td><span class="badge badge-info">${log.action}</span></td>
                        <td>${log.table_name || '-'}</td>
                        <td><i class="fas fa-network-wired" style="color: var(--muted); margin-right: 5px;"></i>${log.ip_address || '-'}</td>
                    `;
                    tbody.appendChild(row);
                });

                // Update pagination
                const currentPage = Math.floor(auditOffset / auditLimit) + 1;
                document.getElementById('audit-page-info').textContent = `Page ${currentPage}`;
                document.getElementById('audit-prev').disabled = auditOffset === 0;
                document.getElementById('audit-next').disabled = result.data.length < auditLimit;
            }
        }

        // Change audit page
        function changeAuditPage(direction) {
            auditOffset += direction * auditLimit;
            if (auditOffset < 0) auditOffset = 0;
            loadAuditLog();
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('userModal');
            if (event.target === modal) {
                closeUserModal();
            }
        }
    </script>
</body>
</html>