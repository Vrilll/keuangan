<?php
/**
 * Reports Generation Page
 * Generate Full Costing reports for activities
 */

require_once 'config.php';
require_once 'auth.php';

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Check permission
if (!$auth->hasPermission('view_reports')) {
    header('Location: dashboard.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$current_user = $auth->getCurrentUser();

// Get all active kegiatan for filter
$kegiatan_query = "SELECT id, nama_kegiatan FROM kegiatan WHERE status = 'aktif' ORDER BY nama_kegiatan";
$kegiatan_result = $db->query($kegiatan_query);
$kegiatan_list = [];
while ($row = $kegiatan_result->fetch_assoc()) {
    $kegiatan_list[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Sistem Keuangan Swadaya</title>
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

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text);
            font-size: 0.9rem;
        }

        .form-group select,
        .form-group input {
            padding: 12px 15px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: var(--info);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .btn-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .btn-primary {
            background-color: var(--info);
            color: white;
        }

        .btn-primary:hover {
            background-color: #2980B9;
        }

        .btn-success {
            background-color: var(--success);
            color: white;
        }

        .btn-success:hover {
            background-color: #229954;
        }

        .btn-danger {
            background-color: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background-color: #C0392B;
        }

        .report-container {
            background: var(--light);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: none;
        }

        .report-container.show {
            display: block;
        }

        .report-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 3px solid var(--primary);
        }

        .report-header h1 {
            margin: 0 0 15px 0;
            color: var(--primary);
            font-size: 2rem;
            font-weight: 700;
        }

        .report-header .subtitle {
            color: var(--muted);
            font-size: 1rem;
            margin: 8px 0;
        }

        .report-header .kegiatan-title {
            color: var(--info);
            font-size: 1.3rem;
            font-weight: 600;
            margin: 15px 0 8px 0;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .summary-card {
            background: linear-gradient(135deg, var(--info) 0%, #2980B9 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .summary-card.green {
            background: linear-gradient(135deg, var(--success) 0%, #229954 100%);
        }

        .summary-card.orange {
            background: linear-gradient(135deg, var(--warning) 0%, #D68910 100%);
        }

        .summary-card.red {
            background: linear-gradient(135deg, var(--danger) 0%, #C0392B 100%);
        }

        .summary-card-label {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 10px;
        }

        .summary-card-value {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .report-section {
            margin: 30px 0;
        }

        .section-header {
            background: linear-gradient(135deg, var(--info) 0%, #2980B9 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 10px 10px 0 0;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .report-table th,
        .report-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid var(--background);
        }

        .report-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: var(--text);
            font-size: 0.9rem;
        }

        .report-table td.number {
            text-align: right;
            font-family: 'Courier New', monospace;
            font-weight: 500;
        }

        .report-table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .report-table tr.subtotal {
            background-color: #f8f9fa;
            font-weight: 600;
        }

        .report-table tr.total {
            background-color: #e8f4f8;
            font-weight: 700;
        }

        .report-table tr.grand-total {
            background-color: #d4edda;
            font-weight: 700;
            border-top: 3px solid var(--success);
            border-bottom: 3px solid var(--success);
        }

        .efficiency-card {
            margin: 30px 0;
            padding: 25px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            color: white;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .efficiency-card h3 {
            margin: 0 0 15px 0;
            font-size: 1.5rem;
        }

        .efficiency-card p {
            margin: 10px 0;
            font-size: 1rem;
            line-height: 1.6;
        }

        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .loading-overlay.show {
            display: flex;
        }

        .loading-spinner {
            background: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
        }

        .spinner {
            border: 4px solid var(--background);
            border-top: 4px solid var(--info);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .empty-state {
            display: none;
            text-align: center;
            padding: 60px 20px;
            color: var(--muted);
        }

        .empty-state.show {
            display: block;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        @media print {
            .header,
            .sidebar,
            .card:not(.report-container),
            .btn-group,
            .no-print {
                display: none !important;
            }

            .main-content {
                margin-left: 0;
                margin-top: 0;
                padding: 0;
            }

            .report-container {
                display: block !important;
                box-shadow: none;
                padding: 20px;
            }

            body {
                background: white;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .filter-grid {
                grid-template-columns: 1fr;
            }

            .summary-grid {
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
                <a href="reports.php" class="sidebar-nav-link active">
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
            <h1 class="page-title">Laporan Keuangan</h1>
            <p style="color: var(--muted);">Generate laporan Full Costing per kegiatan</p>
        </div>

        <!-- Filter Card -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Filter Laporan</h2>
            </div>
            
            <div class="filter-grid">
                <div class="form-group">
                    <label for="filter_kegiatan">
                        <i class="fas fa-calendar-check"></i> Kegiatan *
                    </label>
                    <select id="filter_kegiatan" required>
                        <option value="">-- Pilih Kegiatan --</option>
                        <?php foreach ($kegiatan_list as $kegiatan): ?>
                            <option value="<?php echo $kegiatan['id']; ?>">
                                <?php echo htmlspecialchars($kegiatan['nama_kegiatan']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="filter_start_date">
                        <i class="fas fa-calendar-alt"></i> Tanggal Mulai
                    </label>
                    <input type="date" id="filter_start_date">
                </div>

                <div class="form-group">
                    <label for="filter_end_date">
                        <i class="fas fa-calendar-alt"></i> Tanggal Akhir
                    </label>
                    <input type="date" id="filter_end_date">
                </div>
            </div>

            <div class="btn-group">
                <button type="button" class="btn btn-primary" onclick="generateReport()">
                    <i class="fas fa-chart-line"></i> Generate Laporan
                </button>
                <button type="button" class="btn btn-success no-print" onclick="window.print()" id="btn-print" style="display: none;">
                    <i class="fas fa-print"></i> Cetak / PDF
                </button>
                <button type="button" class="btn btn-success no-print" onclick="exportExcel()" id="btn-excel" style="display: none;">
                    <i class="fas fa-file-excel"></i> Export Excel
                </button>
                <button type="button" class="btn btn-danger no-print" onclick="clearReport()" id="btn-clear" style="display: none;">
                    <i class="fas fa-times"></i> Clear
                </button>
            </div>
        </div>

        <!-- Loading Overlay -->
        <div class="loading-overlay" id="loading">
            <div class="loading-spinner">
                <div class="spinner"></div>
                <p style="color: var(--text); font-weight: 600;">Generating report...</p>
            </div>
        </div>

        <!-- Empty State -->
        <div class="empty-state card" id="empty-state">
            <i class="fas fa-file-invoice"></i>
            <h3 style="margin-bottom: 10px;">Belum Ada Laporan</h3>
            <p>Pilih kegiatan dan klik "Generate Laporan" untuk melihat data keuangan</p>
        </div>

        <!-- Report Container -->
        <div class="report-container card" id="report-container">
            <div class="report-header">
                <h1>LAPORAN KEUANGAN KEGIATAN</h1>
                <div class="subtitle">SMP Asy Syarifiyah Tarogong</div>
                <div class="subtitle">Swadaya Orangtua Siswa</div>
                <div class="kegiatan-title" id="report-kegiatan"></div>
                <div class="subtitle" id="report-period"></div>
            </div>

            <!-- Summary Grid -->
            <div class="summary-grid" id="summary-grid">
                <!-- Will be populated by JavaScript -->
            </div>

            <!-- Section A: Pemasukan -->
            <div class="report-section">
                <div class="section-header">
                    <i class="fas fa-arrow-down"></i> A. PEMASUKAN
                </div>
                <table class="report-table" id="table-pemasukan">
                    <!-- Will be populated by JavaScript -->
                </table>
            </div>

            <!-- Section B: Biaya Langsung -->
            <div class="report-section">
                <div class="section-header">
                    <i class="fas fa-money-bill-wave"></i> B. BIAYA LANGSUNG
                </div>
                <table class="report-table" id="table-biaya-langsung">
                    <!-- Will be populated by JavaScript -->
                </table>
            </div>

            <!-- Section C: Biaya Tidak Langsung -->
            <div class="report-section">
                <div class="section-header">
                    <i class="fas fa-coins"></i> C. BIAYA TIDAK LANGSUNG
                </div>
                <table class="report-table" id="table-biaya-tidak-langsung">
                    <!-- Will be populated by JavaScript -->
                </table>
            </div>

            <!-- Section D & E: Summary -->
            <div class="report-section">
                <div class="section-header">
                    <i class="fas fa-calculator"></i> RINGKASAN
                </div>
                <table class="report-table" id="table-summary">
                    <!-- Will be populated by JavaScript -->
                </table>
            </div>

            <!-- Efficiency Indicator -->
            <div class="efficiency-card" id="efficiency-card">
                <!-- Will be populated by JavaScript -->
            </div>
        </div>
    </div>

    <script>
        // Initialize empty state
        document.getElementById('empty-state').classList.add('show');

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
                    alert(result.message);
                }

                return result;
            } catch (error) {
                console.error('API Error:', error);
                alert('Terjadi kesalahan saat menghubungi server');
                return { success: false, message: error.message };
            }
        }

        // Format currency
        function formatRupiah(amount) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0
            }).format(amount);
        }

        // Format date
        function formatDate(dateStr) {
            const date = new Date(dateStr);
            return date.toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
        }

        // Generate report
        async function generateReport() {
            const kegiatan_id = document.getElementById('filter_kegiatan').value;
            const start_date = document.getElementById('filter_start_date').value;
            const end_date = document.getElementById('filter_end_date').value;

            if (!kegiatan_id) {
                alert('Silakan pilih kegiatan terlebih dahulu');
                return;
            }

            // Show loading
            document.getElementById('loading').classList.add('show');
            document.getElementById('empty-state').classList.remove('show');
            document.getElementById('report-container').classList.remove('show');

            // Build query params
            let params = new URLSearchParams({ kegiatan_id });
            if (start_date) params.append('start_date', start_date);
            if (end_date) params.append('end_date', end_date);

            try {
                // Fetch data for report
                const [pemasukanResult, pengeluaranResult, kegiatanResult] = await Promise.all([
                    apiRequest(`/keuangan/api/pemasukan.php?${params.toString()}&limit=1000`),
                    apiRequest(`/keuangan/api/pengeluaran.php?${params.toString()}&limit=1000`),
                    apiRequest(`/keuangan/api/kegiatan.php?id=${kegiatan_id}`)
                ]);

                if (!pemasukanResult.success || !pengeluaranResult.success || !kegiatanResult.success) {
                    throw new Error('Gagal mengambil data');
                }

                const pemasukan = pemasukanResult.data || [];
                const pengeluaran = pengeluaranResult.data || [];
                const kegiatan = kegiatanResult.data;

                // Build report
                buildReport(kegiatan, pemasukan, pengeluaran, start_date, end_date);

                // Show report
                document.getElementById('loading').classList.remove('show');
                document.getElementById('report-container').classList.add('show');

                // Show action buttons
                document.getElementById('btn-print').style.display = 'inline-flex';
                document.getElementById('btn-excel').style.display = 'inline-flex';
                document.getElementById('btn-clear').style.display = 'inline-flex';

            } catch (error) {
                console.error('Error generating report:', error);
                document.getElementById('loading').classList.remove('show');
                document.getElementById('empty-state').classList.add('show');
                alert('Gagal generate laporan: ' + error.message);
            }
        }

        // Build report HTML
        function buildReport(kegiatan, pemasukan, pengeluaran, start_date, end_date) {
            // Set header
            document.getElementById('report-kegiatan').textContent = kegiatan.nama_kegiatan;

            let period = 'Semua Periode';
            if (start_date && end_date) {
                period = `Periode: ${formatDate(start_date)} - ${formatDate(end_date)}`;
            } else if (start_date) {
                period = `Mulai: ${formatDate(start_date)}`;
            } else if (end_date) {
                period = `Sampai: ${formatDate(end_date)}`;
            }
            document.getElementById('report-period').textContent = period;

            // Calculate totals
            const totalPemasukan = pemasukan.reduce((sum, item) => sum + parseFloat(item.jumlah || 0), 0);

            // Group pengeluaran by klasifikasi
            const biayaLangsung = [];
            const biayaTidakLangsung = [];

            pengeluaran.forEach(item => {
                if (item.klasifikasi === 'langsung') {
                    biayaLangsung.push(item);
                } else {
                    biayaTidakLangsung.push(item);
                }
            });

            // Aggregate by kategori
            const agregasiLangsung = agregatByKategori(biayaLangsung);
            const agregasiTidakLangsung = agregatByKategori(biayaTidakLangsung);

            const totalBiayaLangsung = biayaLangsung.reduce((sum, item) => sum + parseFloat(item.jumlah || 0), 0);
            const totalBiayaTidakLangsung = biayaTidakLangsung.reduce((sum, item) => sum + parseFloat(item.jumlah || 0), 0);
            const totalBiaya = totalBiayaLangsung + totalBiayaTidakLangsung;
            const saldo = totalPemasukan - totalBiaya;
            const efisiensi = totalPemasukan > 0 ? ((totalBiaya / totalPemasukan) * 100) : 0;

            // Build summary grid
            buildSummaryGrid(totalPemasukan, totalBiaya, saldo, efisiensi);

            // Build tables
            buildPemasukanTable(pemasukan, totalPemasukan);
            buildBiayaTable('table-biaya-langsung', agregasiLangsung, totalBiayaLangsung);
            buildBiayaTable('table-biaya-tidak-langsung', agregasiTidakLangsung, totalBiayaTidakLangsung);
            buildSummaryTable(totalPemasukan, totalBiayaLangsung, totalBiayaTidakLangsung, totalBiaya, saldo);
            buildEfficiencyCard(efisiensi, saldo);
        }

        // Aggregate by kategori
        function agregatByKategori(data) {
            const agregat = {};
            data.forEach(item => {
                const kategori = item.nama_kategori || 'Tidak Berkategori';
                if (!agregat[kategori]) {
                    agregat[kategori] = { kategori, jumlah: 0, items: [] };
                }
                agregat[kategori].jumlah += parseFloat(item.jumlah || 0);
                agregat[kategori].items.push(item);
            });
            return Object.values(agregat);
        }

        // Build summary grid
        function buildSummaryGrid(pemasukan, biaya, saldo, efisiensi) {
            const html = `
                <div class="summary-card green">
                    <div class="summary-card-label"><i class="fas fa-arrow-down"></i> Total Pemasukan</div>
                    <div class="summary-card-value">${formatRupiah(pemasukan)}</div>
                </div>
                <div class="summary-card orange">
                    <div class="summary-card-label"><i class="fas fa-arrow-up"></i> Total Biaya</div>
                    <div class="summary-card-value">${formatRupiah(biaya)}</div>
                </div>
                <div class="summary-card ${saldo >= 0 ? '' : 'red'}">
                    <div class="summary-card-label"><i class="fas fa-wallet"></i> Saldo</div>
                    <div class="summary-card-value">${formatRupiah(saldo)}</div>
                </div>
                <div class="summary-card ${efisiensi <= 100 ? '' : 'red'}">
                    <div class="summary-card-label"><i class="fas fa-percentage"></i> Efisiensi</div>
                    <div class="summary-card-value">${efisiensi.toFixed(2)}%</div>
                </div>
            `;
            document.getElementById('summary-grid').innerHTML = html;
        }

        // Build pemasukan table
        function buildPemasukanTable(data, total) {
            let html = `
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Sumber Dana</th>
                        <th>Keterangan</th>
                        <th class="number">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
            `;

            if (data.length === 0) {
                html += '<tr><td colspan="5" style="text-align: center; color: var(--muted); padding: 30px;">Tidak ada data pemasukan</td></tr>';
            } else {
                data.forEach((item, index) => {
                    html += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${formatDate(item.tanggal)}</td>
                            <td>${item.sumber_dana || '-'}</td>
                            <td>${item.keterangan || '-'}</td>
                            <td class="number">${formatRupiah(item.jumlah)}</td>
                        </tr>
                    `;
                });
            }

            html += `
                    <tr class="grand-total">
                        <td colspan="4"><strong>TOTAL PEMASUKAN (A)</strong></td>
                        <td class="number"><strong>${formatRupiah(total)}</strong></td>
                    </tr>
                </tbody>
            `;
            document.getElementById('table-pemasukan').innerHTML = html;
        }

        // Build biaya table
        function buildBiayaTable(tableId, data, total) {
            let html = `
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kategori Biaya</th>
                        <th class="number">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
            `;

            if (data.length === 0) {
                html += '<tr><td colspan="3" style="text-align: center; color: var(--muted); padding: 30px;">Tidak ada data</td></tr>';
            } else {
                data.forEach((item, index) => {
                    html += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${item.kategori}</td>
                            <td class="number">${formatRupiah(item.jumlah)}</td>
                        </tr>
                    `;
                });
            }

            html += `
                    <tr class="subtotal">
                        <td colspan="2"><strong>SUBTOTAL</strong></td>
                        <td class="number"><strong>${formatRupiah(total)}</strong></td>
                    </tr>
                </tbody>
            `;
            document.getElementById(tableId).innerHTML = html;
        }

        // Build summary table
        function buildSummaryTable(pemasukan, langsung, tidakLangsung, totalBiaya, saldo) {
            const html = `
                <tbody>
                    <tr>
                        <td><strong>A. Total Pemasukan</strong></td>
                        <td class="number"><strong>${formatRupiah(pemasukan)}</strong></td>
                    </tr>
                    <tr>
                        <td><strong>B. Total Biaya Langsung</strong></td>
                        <td class="number"><strong>${formatRupiah(langsung)}</strong></td>
                    </tr>
                    <tr>
                        <td><strong>C. Total Biaya Tidak Langsung</strong></td>
                        <td class="number"><strong>${formatRupiah(tidakLangsung)}</strong></td>
                    </tr>
                    <tr class="total">
                        <td><strong>D. TOTAL BIAYA (B + C)</strong></td>
                        <td class="number"><strong>${formatRupiah(totalBiaya)}</strong></td>
                    </tr>
                    <tr class="grand-total">
                        <td><strong>E. SALDO (A - D)</strong></td>
                        <td class="number"><strong>${formatRupiah(saldo)}</strong></td>
                    </tr>
                </tbody>
            `;
            document.getElementById('table-summary').innerHTML = html;
        }

        // Build efficiency card
        function buildEfficiencyCard(efisiensi, saldo) {
            let status = '';
            if (efisiensi <= 80) {
                status = 'Sangat Efisien';
            } else if (efisiensi <= 100) {
                status = 'Efisien';
            } else if (efisiensi <= 120) {
                status = 'Perlu Perhatian';
            } else {
                status = 'Tidak Efisien';
            }

            const saldoStatus = saldo >= 0 ? 'Surplus' : 'Defisit';

            document.getElementById('efficiency-card').innerHTML = `
                <h3><i class="fas fa-chart-line"></i> Indikator Efisiensi: ${status}</h3>
                <p>
                    <strong>Rasio Efisiensi:</strong> ${efisiensi.toFixed(2)}%
                    (Total Biaya dibagi Total Pemasukan)
                </p>
                <p>
                    <strong>Status Keuangan:</strong> ${saldoStatus} ${formatRupiah(Math.abs(saldo))}
                </p>
                <p style="margin-top: 15px; font-size: 0.9rem; opacity: 0.9;">
                    <em><i class="fas fa-info-circle"></i> Catatan: Efisiensi ≤ 100% menunjukkan pengeluaran tidak melebihi pemasukan</em>
                </p>
            `;
        }

        // Clear report
        function clearReport() {
            document.getElementById('report-container').classList.remove('show');
            document.getElementById('empty-state').classList.add('show');
            document.getElementById('btn-print').style.display = 'none';
            document.getElementById('btn-excel').style.display = 'none';
            document.getElementById('btn-clear').style.display = 'none';
            document.getElementById('filter_kegiatan').value = '';
            document.getElementById('filter_start_date').value = '';
            document.getElementById('filter_end_date').value = '';
        }

        // Export to Excel (placeholder)
        function exportExcel() {
            alert('Fitur export Excel akan segera tersedia.\n\nUntuk sementara, Anda dapat menggunakan fungsi Print/PDF untuk menyimpan laporan.');
        }
    </script>
</body>
</html>