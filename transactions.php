<?php
/**
 * Transactions Management Page
 * Input & View Pemasukan and Pengeluaran
 */

require_once 'config.php';
require_once 'auth.php';

$auth->requireLogin();

if (!$auth->hasPermission('view_transactions')) {
    header('Location: dashboard.php?error=access_denied');
    exit;
}

$page_title = 'Transaksi';
$current_page = 'transactions';

// Get kegiatan list for dropdown
$db = Database::getInstance()->getConnection();
$kegiatan_list = [];
$result = $db->query("SELECT id, nama_kegiatan FROM kegiatan WHERE status = 'aktif' ORDER BY nama_kegiatan");
while ($row = $result->fetch_assoc()) {
    $kegiatan_list[] = $row;
}

// Get kategori biaya list
$kategori_list = [];
$result = $db->query("SELECT id, nama_kategori, klasifikasi FROM kategori_biaya WHERE status = 'aktif' ORDER BY klasifikasi, nama_kategori");
while ($row = $result->fetch_assoc()) {
    $kategori_list[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Sistem Laporan Keuangan</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #2C3E50; --secondary: #27AE60; --danger: #E74C3C;
            --info: #3498DB; --background: #ECF0F1; --text: #2C3E50;
            --light: #FFFFFF; --muted: #7F8C8D; --border: #BDC3C7;
            --success: #27AE60; --warning: #F39C12;
        }
        body { font-family: 'Inter', sans-serif; background: var(--background); color: var(--text); }

        /* Reuse styles from master-data.php */
        .header { background: var(--light); border-bottom: 1px solid var(--border); padding: 15px 30px;
            position: fixed; top: 0; left: 0; right: 0; z-index: 1000; display: flex;
            align-items: center; justify-content: space-between; height: 70px; }
        .header-brand { display: flex; align-items: center; gap: 15px; font-weight: 700;
            color: var(--primary); text-decoration: none; }
        .header-brand i { font-size: 1.5rem; color: var(--info); }
        .user-menu { position: relative; }
        .user-menu-toggle { display: flex; align-items: center; gap: 10px; background: none;
            border: none; cursor: pointer; padding: 8px 15px; border-radius: 8px; }
        .user-menu-toggle:hover { background: var(--background); }
        .user-avatar { width: 35px; height: 35px; border-radius: 50%; background: var(--info);
            color: var(--light); display: flex; align-items: center; justify-content: center; }
        .user-name { font-weight: 600; font-size: 0.9rem; }
        .user-role { font-size: 0.75rem; color: var(--muted); }
        .user-menu-dropdown { position: absolute; top: 100%; right: 0; margin-top: 10px;
            background: var(--light); border: 1px solid var(--border); border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); min-width: 200px; display: none; }
        .user-menu-dropdown.show { display: block; }
        .user-menu-item { display: flex; align-items: center; gap: 10px; padding: 12px 20px;
            color: var(--text); text-decoration: none; }
        .user-menu-item:hover { background: var(--background); }

        .sidebar { position: fixed; top: 70px; left: 0; width: 280px; height: calc(100vh - 70px);
            background: var(--light); border-right: 1px solid var(--border); padding: 30px 20px; overflow-y: auto; }
        .sidebar-nav { list-style: none; }
        .sidebar-nav-item { margin-bottom: 5px; }
        .sidebar-nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 15px;
            color: var(--text); text-decoration: none; border-radius: 8px; transition: all 0.3s; }
        .sidebar-nav-link:hover { background: var(--background); }
        .sidebar-nav-link.active { background: var(--info); color: var(--light); }

        .main-content { margin-left: 280px; margin-top: 70px; padding: 30px; }
        .page-header { margin-bottom: 30px; }
        .page-title { font-size: 2rem; font-weight: 700; margin-bottom: 10px; }

        .tabs { display: flex; gap: 10px; margin-bottom: 30px; border-bottom: 2px solid var(--border); }
        .tab { padding: 12px 24px; background: none; border: none; cursor: pointer;
            font-size: 1rem; font-weight: 600; color: var(--muted); transition: all 0.3s;
            border-bottom: 3px solid transparent; margin-bottom: -2px; }
        .tab.active { color: var(--info); border-bottom-color: var(--info); }

        .tab-content { display: none; }
        .tab-content.active { display: block; }

        .card { background: var(--light); padding: 25px; border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
        .card-title { font-size: 1.2rem; font-weight: 700; }

        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 0.9rem; }
        .form-control { width: 100%; padding: 10px 15px; border: 2px solid var(--border);
            border-radius: 8px; font-size: 0.95rem; transition: all 0.3s; }
        .form-control:focus { outline: none; border-color: var(--info); box-shadow: 0 0 0 3px rgba(52,152,219,0.1); }
        select.form-control { cursor: pointer; }
        textarea.form-control { min-height: 80px; resize: vertical; }
        .form-control-sm { padding: 6px 10px; font-size: 0.85rem; }

        .btn { padding: 10px 20px; border: none; border-radius: 8px; font-weight: 600;
            cursor: pointer; transition: all 0.3s; display: inline-flex; align-items: center;
            justify-content: center; gap: 8px; font-size: 0.9rem; }
        .btn-primary { background: var(--primary); color: var(--light); }
        .btn-primary:hover { background: var(--info); }
        .btn-success { background: var(--success); color: var(--light); }
        .btn-danger { background: var(--danger); color: var(--light); }
        .btn-sm { padding: 6px 12px; font-size: 0.8rem; }

        .table { width: 100%; border-collapse: collapse; }
        .table th { text-align: left; padding: 12px; border-bottom: 2px solid var(--border);
            font-weight: 600; font-size: 0.9rem; color: var(--muted); }
        .table td { padding: 12px; border-bottom: 1px solid var(--background); }
        .table tbody tr:hover { background: var(--background); }

        .badge { display: inline-block; padding: 4px 12px; border-radius: 20px;
            font-size: 0.75rem; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .badge-warning { background: #fff3cd; color: #856404; }

        .notification { position: fixed; top: 90px; right: 20px; padding: 15px 20px;
            border-radius: 10px; color: var(--light); font-weight: 500; z-index: 10000;
            animation: slideIn 0.3s ease-out; box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .notification-success { background: var(--success); }
        .notification-error { background: var(--danger); }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

        .loading { display: none; text-align: center; padding: 40px; }
        .loading.show { display: block; }
        .spinner { display: inline-block; width: 40px; height: 40px; border: 4px solid var(--background);
            border-radius: 50%; border-top-color: var(--info); animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        .filter-box { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
        .pagination { display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 20px; }
        .pagination button { padding: 8px 15px; border: 1px solid var(--border); background: white;
            border-radius: 5px; cursor: pointer; }
        .pagination button:disabled { opacity: 0.5; cursor: not-allowed; }
        .pagination span { color: var(--muted); }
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
                <div class="user-avatar"><i class="fas fa-user"></i></div>
                <div class="user-info">
                    <div class="user-name"><?= htmlspecialchars($auth->getCurrentUser()['nama_lengkap']) ?></div>
                    <div class="user-role"><?= $auth->getRoleDisplayName() ?></div>
                </div>
                <i class="fas fa-chevron-down"></i>
            </button>
            <div class="user-menu-dropdown" id="userMenuDropdown">
                <a href="settings.php" class="user-menu-item"><i class="fas fa-user-cog"></i> Pengaturan Profil</a>
                <a href="logout.php" class="user-menu-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul class="sidebar-nav">
            <li class="sidebar-nav-item"><a href="dashboard.php" class="sidebar-nav-link"><i class="fas fa-home"></i> Dashboard</a></li>
            <?php if ($auth->hasPermission('view_master_data')): ?>
            <li class="sidebar-nav-item"><a href="master-data.php" class="sidebar-nav-link"><i class="fas fa-database"></i> Master Data</a></li>
            <?php endif; ?>
            <?php if ($auth->hasPermission('view_transactions')): ?>
            <li class="sidebar-nav-item"><a href="transactions.php" class="sidebar-nav-link active"><i class="fas fa-exchange-alt"></i> Transaksi</a></li>
            <?php endif; ?>
            <?php if ($auth->hasPermission('view_reports')): ?>
            <li class="sidebar-nav-item"><a href="reports.php" class="sidebar-nav-link"><i class="fas fa-file-alt"></i> Laporan</a></li>
            <?php endif; ?>
            <?php if ($auth->hasPermission('view_settings')): ?>
            <li class="sidebar-nav-item"><a href="settings.php" class="sidebar-nav-link"><i class="fas fa-cog"></i> Pengaturan</a></li>
            <?php endif; ?>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Transaksi Keuangan</h1>
            <p style="color: var(--muted);">Kelola pemasukan dan pengeluaran kegiatan</p>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab active" data-tab="pemasukan"><i class="fas fa-arrow-down"></i> Pemasukan</button>
            <button class="tab" data-tab="pengeluaran"><i class="fas fa-arrow-up"></i> Pengeluaran</button>
        </div>

        <!-- Tab Pemasukan -->
        <div class="tab-content active" id="pemasukan-tab">
            <?php if ($auth->hasPermission('create_transactions')): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Input Pemasukan</h2>
                </div>
                <form id="pemasukanForm" onsubmit="savePemasukan(event)">
                    <input type="hidden" id="pemasukan_id" name="id">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Kegiatan *</label>
                            <select class="form-control" id="pemasukan_kegiatan" required>
                                <option value="">Pilih Kegiatan</option>
                                <?php foreach ($kegiatan_list as $k): ?>
                                <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kegiatan']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tanggal *</label>
                            <input type="date" class="form-control" id="pemasukan_tanggal" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Jumlah (Rp) *</label>
                            <input type="number" class="form-control" id="pemasukan_jumlah" min="0" step="1000" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sumber Dana</label>
                        <input type="text" class="form-control" id="pemasukan_sumber" value="Swadaya Orangtua">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Keterangan</label>
                        <textarea class="form-control" id="pemasukan_keterangan"></textarea>
                    </div>
                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="button" class="btn" onclick="resetPemasukanForm()" style="background: var(--muted); color: white;">Reset</button>
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Simpan Pemasukan</button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Daftar Pemasukan</h2>
                </div>
                <div class="filter-box">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Filter Kegiatan</label>
                            <select class="form-control form-control-sm" id="filter_pemasukan_kegiatan" onchange="loadPemasukan()">
                                <option value="">Semua Kegiatan</option>
                                <?php foreach ($kegiatan_list as $k): ?>
                                <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kegiatan']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Dari Tanggal</label>
                            <input type="date" class="form-control form-control-sm" id="filter_pemasukan_start" onchange="loadPemasukan()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Sampai Tanggal</label>
                            <input type="date" class="form-control form-control-sm" id="filter_pemasukan_end" onchange="loadPemasukan()">
                        </div>
                    </div>
                </div>
                <div class="loading" id="pemasukan-loading"><div class="spinner"></div></div>
                <table class="table" id="pemasukan-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kegiatan</th>
                            <th>Sumber Dana</th>
                            <th>Jumlah</th>
                            <th>Keterangan</th>
                            <?php if ($auth->hasPermission('edit_transactions')): ?>
                            <th>Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="pemasukan-tbody"></tbody>
                </table>
                <div class="pagination" id="pemasukan-pagination"></div>
            </div>
        </div>

        <!-- Tab Pengeluaran -->
        <div class="tab-content" id="pengeluaran-tab">
            <?php if ($auth->hasPermission('create_transactions')): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Input Pengeluaran</h2>
                </div>
                <form id="pengeluaranForm" onsubmit="savePengeluaran(event)">
                    <input type="hidden" id="pengeluaran_id" name="id">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Kegiatan *</label>
                            <select class="form-control" id="pengeluaran_kegiatan" required>
                                <option value="">Pilih Kegiatan</option>
                                <?php foreach ($kegiatan_list as $k): ?>
                                <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kegiatan']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tanggal *</label>
                            <input type="date" class="form-control" id="pengeluaran_tanggal" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Jumlah (Rp) *</label>
                            <input type="number" class="form-control" id="pengeluaran_jumlah" min="0" step="1000" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Kategori Biaya *</label>
                            <select class="form-control" id="pengeluaran_kategori" onchange="updateKlasifikasi()" required>
                                <option value="">Pilih Kategori</option>
                                <optgroup label="Biaya Langsung">
                                    <?php foreach ($kategori_list as $k): if ($k['klasifikasi'] === 'langsung'): ?>
                                    <option value="<?= $k['id'] ?>" data-klasifikasi="langsung"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                                    <?php endif; endforeach; ?>
                                </optgroup>
                                <optgroup label="Biaya Tidak Langsung">
                                    <?php foreach ($kategori_list as $k): if ($k['klasifikasi'] === 'tidak_langsung'): ?>
                                    <option value="<?= $k['id'] ?>" data-klasifikasi="tidak_langsung"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                                    <?php endif; endforeach; ?>
                                </optgroup>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Klasifikasi</label>
                            <input type="text" class="form-control" id="pengeluaran_klasifikasi" readonly style="background: #f8f9fa;">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Keterangan</label>
                        <textarea class="form-control" id="pengeluaran_keterangan"></textarea>
                    </div>
                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="button" class="btn" onclick="resetPengeluaranForm()" style="background: var(--muted); color: white;">Reset</button>
                        <button type="submit" class="btn btn-danger"><i class="fas fa-save"></i> Simpan Pengeluaran</button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Daftar Pengeluaran</h2>
                </div>
                <div class="filter-box">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Filter Kegiatan</label>
                            <select class="form-control form-control-sm" id="filter_pengeluaran_kegiatan" onchange="loadPengeluaran()">
                                <option value="">Semua Kegiatan</option>
                                <?php foreach ($kegiatan_list as $k): ?>
                                <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kegiatan']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Filter Klasifikasi</label>
                            <select class="form-control form-control-sm" id="filter_pengeluaran_klasifikasi" onchange="loadPengeluaran()">
                                <option value="">Semua</option>
                                <option value="langsung">Biaya Langsung</option>
                                <option value="tidak_langsung">Biaya Tidak Langsung</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Dari Tanggal</label>
                            <input type="date" class="form-control form-control-sm" id="filter_pengeluaran_start" onchange="loadPengeluaran()">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Sampai Tanggal</label>
                            <input type="date" class="form-control form-control-sm" id="filter_pengeluaran_end" onchange="loadPengeluaran()">
                        </div>
                    </div>
                </div>
                <div class="loading" id="pengeluaran-loading"><div class="spinner"></div></div>
                <table class="table" id="pengeluaran-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kegiatan</th>
                            <th>Kategori</th>
                            <th>Klasifikasi</th>
                            <th>Jumlah</th>
                            <th>Keterangan</th>
                            <?php if ($auth->hasPermission('edit_transactions')): ?>
                            <th>Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="pengeluaran-tbody"></tbody>
                </table>
                <div class="pagination" id="pengeluaran-pagination"></div>
            </div>
        </div>
    </div>

    <script>
        // User menu
        document.getElementById('userMenuToggle').addEventListener('click', (e) => {
            e.stopPropagation();
            document.getElementById('userMenuDropdown').classList.toggle('show');
        });
        document.addEventListener('click', () => document.getElementById('userMenuDropdown').classList.remove('show'));

        // Tab switching
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                tab.classList.add('active');
                document.getElementById(tab.dataset.tab + '-tab').classList.add('active');
            });
        });

        // Helper functions
        function formatRupiah(amount) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);
        }

        function formatDate(date) {
            return new Date(date).toLocaleDateString('id-ID');
        }

        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;
            document.body.appendChild(notification);
            setTimeout(() => notification.remove(), 3000);
        }

        async function apiRequest(url, method = 'GET', data = null) {
            const options = { method, headers: { 'Content-Type': 'application/json' } };
            if (data && method !== 'GET') options.body = JSON.stringify(data);
            try {
                const response = await fetch(url, options);
                return await response.json();
            } catch (error) {
                return { success: false, message: 'Terjadi kesalahan koneksi' };
            }
        }

        // Update klasifikasi otomatis
        function updateKlasifikasi() {
            const select = document.getElementById('pengeluaran_kategori');
            const option = select.options[select.selectedIndex];
            const klasifikasi = option.dataset.klasifikasi || '';
            document.getElementById('pengeluaran_klasifikasi').value = klasifikasi;
        }

        // Pemasukan functions
        let pemasukanOffset = 0;
        const pemasukanLimit = 20;

        async function loadPemasukan() {
            document.getElementById('pemasukan-loading').classList.add('show');

            const kegiatan = document.getElementById('filter_pemasukan_kegiatan').value;
            const start = document.getElementById('filter_pemasukan_start').value;
            const end = document.getElementById('filter_pemasukan_end').value;

            let url = `/keuangan/api/pemasukan.php?limit=${pemasukanLimit}&offset=${pemasukanOffset}`;
            if (kegiatan) url += `&kegiatan_id=${kegiatan}`;
            if (start && end) url += `&start_date=${start}&end_date=${end}`;

            const result = await apiRequest(url);
            document.getElementById('pemasukan-loading').classList.remove('show');

            if (result.success) {
                const tbody = document.getElementById('pemasukan-tbody');
                tbody.innerHTML = '';
                result.data.forEach(item => {
                    tbody.innerHTML += `
                        <tr>
                            <td>${formatDate(item.tanggal)}</td>
                            <td>${item.nama_kegiatan}</td>
                            <td>${item.sumber_dana}</td>
                            <td style="color: var(--success); font-weight: 600;">${formatRupiah(item.jumlah)}</td>
                            <td>${item.keterangan || '-'}</td>
                            <?php if ($auth->hasPermission('edit_transactions')): ?>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick='editPemasukan(${JSON.stringify(item)})'><i class="fas fa-edit"></i></button>
                                <?php if ($auth->hasPermission('delete_transactions')): ?>
                                <button class="btn btn-sm btn-danger" onclick="deletePemasukan(${item.id})"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                    `;
                });

                // Pagination
                const pagination = document.getElementById('pemasukan-pagination');
                pagination.innerHTML = `
                    <button ${pemasukanOffset === 0 ? 'disabled' : ''} onclick="changePemasukanPage(-1)"><i class="fas fa-chevron-left"></i> Prev</button>
                    <span>Showing ${pemasukanOffset + 1}-${Math.min(pemasukanOffset + pemasukanLimit, result.total)} of ${result.total}</span>
                    <button ${pemasukanOffset + pemasukanLimit >= result.total ? 'disabled' : ''} onclick="changePemasukanPage(1)">Next <i class="fas fa-chevron-right"></i></button>
                `;
            }
        }

        function changePemasukanPage(direction) {
            pemasukanOffset += direction * pemasukanLimit;
            if (pemasukanOffset < 0) pemasukanOffset = 0;
            loadPemasukan();
        }

        function resetPemasukanForm() {
            document.getElementById('pemasukanForm').reset();
            document.getElementById('pemasukan_id').value = '';
        }

        function editPemasukan(data) {
            document.getElementById('pemasukan_id').value = data.id;
            document.getElementById('pemasukan_kegiatan').value = data.kegiatan_id;
            document.getElementById('pemasukan_tanggal').value = data.tanggal;
            document.getElementById('pemasukan_jumlah').value = data.jumlah;
            document.getElementById('pemasukan_sumber').value = data.sumber_dana;
            document.getElementById('pemasukan_keterangan').value = data.keterangan || '';
            document.querySelector('#pemasukanForm').scrollIntoView({ behavior: 'smooth' });
        }

        async function savePemasukan(e) {
            e.preventDefault();
            const id = document.getElementById('pemasukan_id').value;
            const data = {
                kegiatan_id: parseInt(document.getElementById('pemasukan_kegiatan').value),
                tanggal: document.getElementById('pemasukan_tanggal').value,
                sumber_dana: document.getElementById('pemasukan_sumber').value,
                jumlah: parseFloat(document.getElementById('pemasukan_jumlah').value),
                keterangan: document.getElementById('pemasukan_keterangan').value
            };

            if (id) data.id = parseInt(id);
            const method = id ? 'PUT' : 'POST';
            const result = await apiRequest('/keuangan/api/pemasukan.php', method, data);

            if (result.success) {
                showNotification(result.message, 'success');
                resetPemasukanForm();
                loadPemasukan();
            } else {
                showNotification(result.message, 'error');
            }
        }

        async function deletePemasukan(id) {
            if (!confirm('Apakah Anda yakin ingin menghapus pemasukan ini?')) return;
            const result = await apiRequest('/keuangan/api/pemasukan.php', 'DELETE', { id });
            if (result.success) {
                showNotification(result.message, 'success');
                loadPemasukan();
            } else {
                showNotification(result.message, 'error');
            }
        }

        // Pengeluaran functions
        let pengeluaranOffset = 0;
        const pengeluaranLimit = 20;

        async function loadPengeluaran() {
            document.getElementById('pengeluaran-loading').classList.add('show');

            const kegiatan = document.getElementById('filter_pengeluaran_kegiatan').value;
            const klasifikasi = document.getElementById('filter_pengeluaran_klasifikasi').value;
            const start = document.getElementById('filter_pengeluaran_start').value;
            const end = document.getElementById('filter_pengeluaran_end').value;

            let url = `/keuangan/api/pengeluaran.php?limit=${pengeluaranLimit}&offset=${pengeluaranOffset}`;
            if (kegiatan) url += `&kegiatan_id=${kegiatan}`;
            if (klasifikasi) url += `&klasifikasi=${klasifikasi}`;
            if (start && end) url += `&start_date=${start}&end_date=${end}`;

            const result = await apiRequest(url);
            document.getElementById('pengeluaran-loading').classList.remove('show');

            if (result.success) {
                const tbody = document.getElementById('pengeluaran-tbody');
                tbody.innerHTML = '';
                result.data.forEach(item => {
                    tbody.innerHTML += `
                        <tr>
                            <td>${formatDate(item.tanggal)}</td>
                            <td>${item.nama_kegiatan}</td>
                            <td>${item.nama_kategori}</td>
                            <td><span class="badge badge-${item.klasifikasi === 'langsung' ? 'info' : 'warning'}">${item.klasifikasi === 'langsung' ? 'Langsung' : 'Tidak Langsung'}</span></td>
                            <td style="color: var(--danger); font-weight: 600;">${formatRupiah(item.jumlah)}</td>
                            <td>${item.keterangan || '-'}</td>
                            <?php if ($auth->hasPermission('edit_transactions')): ?>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick='editPengeluaran(${JSON.stringify(item)})'><i class="fas fa-edit"></i></button>
                                <?php if ($auth->hasPermission('delete_transactions')): ?>
                                <button class="btn btn-sm btn-danger" onclick="deletePengeluaran(${item.id})"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                    `;
                });

                const pagination = document.getElementById('pengeluaran-pagination');
                pagination.innerHTML = `
                    <button ${pengeluaranOffset === 0 ? 'disabled' : ''} onclick="changePengeluaranPage(-1)"><i class="fas fa-chevron-left"></i> Prev</button>
                    <span>Showing ${pengeluaranOffset + 1}-${Math.min(pengeluaranOffset + pengeluaranLimit, result.total)} of ${result.total}</span>
                    <button ${pengeluaranOffset + pengeluaranLimit >= result.total ? 'disabled' : ''} onclick="changePengeluaranPage(1)">Next <i class="fas fa-chevron-right"></i></button>
                `;
            }
        }

        function changePengeluaranPage(direction) {
            pengeluaranOffset += direction * pengeluaranLimit;
            if (pengeluaranOffset < 0) pengeluaranOffset = 0;
            loadPengeluaran();
        }

        function resetPengeluaranForm() {
            document.getElementById('pengeluaranForm').reset();
            document.getElementById('pengeluaran_id').value = '';
            document.getElementById('pengeluaran_klasifikasi').value = '';
        }

        function editPengeluaran(data) {
            document.getElementById('pengeluaran_id').value = data.id;
            document.getElementById('pengeluaran_kegiatan').value = data.kegiatan_id;
            document.getElementById('pengeluaran_tanggal').value = data.tanggal;
            document.getElementById('pengeluaran_kategori').value = data.kategori_biaya_id;
            updateKlasifikasi();
            document.getElementById('pengeluaran_jumlah').value = data.jumlah;
            document.getElementById('pengeluaran_keterangan').value = data.keterangan || '';
            document.querySelector('#pengeluaranForm').scrollIntoView({ behavior: 'smooth' });
        }

        async function savePengeluaran(e) {
            e.preventDefault();
            const id = document.getElementById('pengeluaran_id').value;
            const data = {
                kegiatan_id: parseInt(document.getElementById('pengeluaran_kegiatan').value),
                kategori_biaya_id: parseInt(document.getElementById('pengeluaran_kategori').value),
                tanggal: document.getElementById('pengeluaran_tanggal').value,
                klasifikasi: document.getElementById('pengeluaran_klasifikasi').value,
                jumlah: parseFloat(document.getElementById('pengeluaran_jumlah').value),
                keterangan: document.getElementById('pengeluaran_keterangan').value
            };

            if (id) data.id = parseInt(id);
            const method = id ? 'PUT' : 'POST';
            const result = await apiRequest('/keuangan/api/pengeluaran.php', method, data);

            if (result.success) {
                showNotification(result.message, 'success');
                resetPengeluaranForm();
                loadPengeluaran();
            } else {
                showNotification(result.message, 'error');
            }
        }

        async function deletePengeluaran(id) {
            if (!confirm('Apakah Anda yakin ingin menghapus pengeluaran ini?')) return;
            const result = await apiRequest('/keuangan/api/pengeluaran.php', 'DELETE', { id });
            if (result.success) {
                showNotification(result.message, 'success');
                loadPengeluaran();
            } else {
                showNotification(result.message, 'error');
            }
        }

        // Load data on page load
        loadPemasukan();
        loadPengeluaran();

        // Set default date to today
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('pemasukan_tanggal').value = today;
        document.getElementById('pengeluaran_tanggal').value = today;
    </script>
</body>
</html>
