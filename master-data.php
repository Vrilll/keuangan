<?php
/**
 * Master Data Management Page
 * Manage Kegiatan and Kategori Biaya
 */

require_once 'config.php';
require_once 'auth.php';

$auth->requireLogin();

if (!$auth->hasPermission('view_master_data')) {
    header('Location: dashboard.php?error=access_denied');
    exit;
}

$page_title = 'Master Data';
$current_page = 'master-data';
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

        /* Header & Sidebar - sama seperti dashboard */
        .header { background: var(--light); border-bottom: 1px solid var(--border); padding: 15px 30px;
            position: fixed; top: 0; left: 0; right: 0; z-index: 1000; display: flex;
            align-items: center; justify-content: space-between; height: 70px; }
        .header-brand { display: flex; align-items: center; gap: 15px; font-weight: 700;
            color: var(--primary); text-decoration: none; }
        .header-brand i { font-size: 1.5rem; color: var(--info); }
        .user-menu { position: relative; }
        .user-menu-toggle { display: flex; align-items: center; gap: 10px; background: none;
            border: none; cursor: pointer; padding: 8px 15px; border-radius: 8px; transition: background 0.3s; }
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
            color: var(--text); text-decoration: none; transition: background 0.3s; }
        .user-menu-item:hover { background: var(--background); }

        .sidebar { position: fixed; top: 70px; left: 0; width: 280px; height: calc(100vh - 70px);
            background: var(--light); border-right: 1px solid var(--border); padding: 30px 20px;
            overflow-y: auto; z-index: 999; }
        .sidebar-nav { list-style: none; }
        .sidebar-nav-item { margin-bottom: 5px; }
        .sidebar-nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 15px;
            color: var(--text); text-decoration: none; border-radius: 8px; transition: all 0.3s; }
        .sidebar-nav-link:hover { background: var(--background); }
        .sidebar-nav-link.active { background: var(--info); color: var(--light); }

        .main-content { margin-left: 280px; margin-top: 70px; padding: 30px; }
        .page-header { margin-bottom: 30px; }
        .page-title { font-size: 2rem; font-weight: 700; margin-bottom: 10px; }

        /* Tabs */
        .tabs { display: flex; gap: 10px; margin-bottom: 30px; border-bottom: 2px solid var(--border); }
        .tab { padding: 12px 24px; background: none; border: none; cursor: pointer;
            font-size: 1rem; font-weight: 600; color: var(--muted); transition: all 0.3s;
            border-bottom: 3px solid transparent; margin-bottom: -2px; }
        .tab.active { color: var(--info); border-bottom-color: var(--info); }
        .tab:hover { color: var(--primary); }

        .tab-content { display: none; }
        .tab-content.active { display: block; }

        /* Card & Table */
        .card { background: var(--light); padding: 25px; border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
        .card-title { font-size: 1.2rem; font-weight: 700; }

        .btn { padding: 10px 20px; border: none; border-radius: 8px; font-weight: 600;
            cursor: pointer; transition: all 0.3s; display: inline-flex; align-items: center;
            justify-content: center; gap: 8px; font-size: 0.9rem; }
        .btn-primary { background: var(--primary); color: var(--light); }
        .btn-primary:hover { background: var(--info); transform: translateY(-2px); }
        .btn-success { background: var(--success); color: var(--light); }
        .btn-success:hover { background: #1e8449; }
        .btn-danger { background: var(--danger); color: var(--light); }
        .btn-danger:hover { background: #c0392b; }
        .btn-sm { padding: 6px 12px; font-size: 0.8rem; }

        .table { width: 100%; border-collapse: collapse; }
        .table th { text-align: left; padding: 12px; border-bottom: 2px solid var(--border);
            font-weight: 600; font-size: 0.9rem; color: var(--muted); }
        .table td { padding: 12px; border-bottom: 1px solid var(--background); }
        .table tbody tr:hover { background: var(--background); }

        .badge { display: inline-block; padding: 4px 12px; border-radius: 20px;
            font-size: 0.75rem; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-secondary { background: #e2e3e5; color: #383d41; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .badge-warning { background: #fff3cd; color: #856404; }

        /* Modal */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center; }
        .modal.show { display: flex; }
        .modal-content { background: var(--light); padding: 30px; border-radius: 15px;
            width: 90%; max-width: 500px; max-height: 90vh; overflow-y: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-title { font-size: 1.5rem; font-weight: 700; }
        .modal-close { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--muted); }
        .modal-close:hover { color: var(--danger); }

        .form-group { margin-bottom: 20px; }
        .form-label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 0.9rem; }
        .form-control { width: 100%; padding: 10px 15px; border: 2px solid var(--border);
            border-radius: 8px; font-size: 1rem; transition: all 0.3s; }
        .form-control:focus { outline: none; border-color: var(--info); box-shadow: 0 0 0 3px rgba(52,152,219,0.1); }
        select.form-control { cursor: pointer; }
        textarea.form-control { min-height: 80px; resize: vertical; }

        .notification { position: fixed; top: 90px; right: 20px; padding: 15px 20px;
            border-radius: 10px; color: var(--light); font-weight: 500; z-index: 10000;
            animation: slideIn 0.3s ease-out; box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .notification-success { background: var(--success); }
        .notification-error { background: var(--danger); }
        .notification-info { background: var(--info); }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

        .loading { display: none; text-align: center; padding: 40px; }
        .loading.show { display: block; }
        .spinner { display: inline-block; width: 40px; height: 40px; border: 4px solid var(--background);
            border-radius: 50%; border-top-color: var(--info); animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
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
            <li class="sidebar-nav-item"><a href="master-data.php" class="sidebar-nav-link active"><i class="fas fa-database"></i> Master Data</a></li>
            <?php endif; ?>
            <?php if ($auth->hasPermission('view_transactions')): ?>
            <li class="sidebar-nav-item"><a href="transactions.php" class="sidebar-nav-link"><i class="fas fa-exchange-alt"></i> Transaksi</a></li>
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
            <h1 class="page-title">Master Data</h1>
            <p style="color: var(--muted);">Kelola data kegiatan dan kategori biaya</p>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab active" data-tab="kegiatan">Kegiatan</button>
            <button class="tab" data-tab="kategori">Kategori Biaya</button>
        </div>

        <!-- Tab Kegiatan -->
        <div class="tab-content active" id="kegiatan-tab">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Data Kegiatan</h2>
                    <?php if ($auth->hasPermission('create_master_data')): ?>
                    <button class="btn btn-primary" onclick="showAddKegiatanModal()">
                        <i class="fas fa-plus"></i> Tambah Kegiatan
                    </button>
                    <?php endif; ?>
                </div>
                <div class="loading" id="kegiatan-loading"><div class="spinner"></div></div>
                <table class="table" id="kegiatan-table">
                    <thead>
                        <tr>
                            <th>Nama Kegiatan</th>
                            <th>Periode</th>
                            <th>Tahun Ajaran</th>
                            <th>Target Anggaran</th>
                            <th>Status</th>
                            <?php if ($auth->hasPermission('edit_master_data')): ?>
                            <th>Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="kegiatan-tbody"></tbody>
                </table>
            </div>
        </div>

        <!-- Tab Kategori Biaya -->
        <div class="tab-content" id="kategori-tab">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Kategori Biaya</h2>
                    <?php if ($auth->hasPermission('create_master_data')): ?>
                    <button class="btn btn-primary" onclick="showAddKategoriModal()">
                        <i class="fas fa-plus"></i> Tambah Kategori
                    </button>
                    <?php endif; ?>
                </div>
                <div class="loading" id="kategori-loading"><div class="spinner"></div></div>
                <table class="table" id="kategori-table">
                    <thead>
                        <tr>
                            <th>Nama Kategori</th>
                            <th>Klasifikasi</th>
                            <th>Deskripsi</th>
                            <th>Status</th>
                            <?php if ($auth->hasPermission('edit_master_data')): ?>
                            <th>Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody id="kategori-tbody"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Kegiatan -->
    <div class="modal" id="kegiatanModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="kegiatanModalTitle">Tambah Kegiatan</h3>
                <button class="modal-close" onclick="closeKegiatanModal()">&times;</button>
            </div>
            <form id="kegiatanForm" onsubmit="saveKegiatan(event)">
                <input type="hidden" id="kegiatan_id" name="id">
                <div class="form-group">
                    <label class="form-label">Nama Kegiatan *</label>
                    <input type="text" class="form-control" id="nama_kegiatan" name="nama_kegiatan" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea class="form-control" id="deskripsi" name="deskripsi"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Periode</label>
                    <input type="text" class="form-control" id="periode" name="periode" placeholder="2024/2025">
                </div>
                <div class="form-group">
                    <label class="form-label">Tahun Ajaran</label>
                    <input type="text" class="form-control" id="tahun_ajaran" name="tahun_ajaran" placeholder="2024/2025">
                </div>
                <div class="form-group">
                    <label class="form-label">Target Anggaran</label>
                    <input type="number" class="form-control" id="target_anggaran" name="target_anggaran" min="0" step="1000">
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select class="form-control" id="status_kegiatan" name="status">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn" onclick="closeKegiatanModal()" style="background: var(--muted); color: white;">Batal</button>
                    <button type="submit" class="btn btn-success">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Kategori -->
    <div class="modal" id="kategoriModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="kategoriModalTitle">Tambah Kategori Biaya</h3>
                <button class="modal-close" onclick="closeKategoriModal()">&times;</button>
            </div>
            <form id="kategoriForm" onsubmit="saveKategori(event)">
                <input type="hidden" id="kategori_id" name="id">
                <div class="form-group">
                    <label class="form-label">Nama Kategori *</label>
                    <input type="text" class="form-control" id="nama_kategori" name="nama_kategori" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Klasifikasi *</label>
                    <select class="form-control" id="klasifikasi" name="klasifikasi" required>
                        <option value="">Pilih Klasifikasi</option>
                        <option value="langsung">Biaya Langsung</option>
                        <option value="tidak_langsung">Biaya Tidak Langsung</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea class="form-control" id="deskripsi_kategori" name="deskripsi"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select class="form-control" id="status_kategori" name="status">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn" onclick="closeKategoriModal()" style="background: var(--muted); color: white;">Batal</button>
                    <button type="submit" class="btn btn-success">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // User menu toggle
        document.getElementById('userMenuToggle').addEventListener('click', (e) => {
            e.stopPropagation();
            document.getElementById('userMenuDropdown').classList.toggle('show');
        });
        document.addEventListener('click', () => {
            document.getElementById('userMenuDropdown').classList.remove('show');
        });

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

        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;
            document.body.appendChild(notification);
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease-in';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        async function apiRequest(url, method = 'GET', data = null) {
            const options = { method, headers: { 'Content-Type': 'application/json' } };
            if (data && method !== 'GET') options.body = JSON.stringify(data);
            try {
                const response = await fetch(url, options);
                return await response.json();
            } catch (error) {
                console.error('API Error:', error);
                return { success: false, message: 'Terjadi kesalahan koneksi' };
            }
        }

        // Load Kegiatan
        async function loadKegiatan() {
            document.getElementById('kegiatan-loading').classList.add('show');
            const result = await apiRequest('/keuangan/api/kegiatan.php');
            document.getElementById('kegiatan-loading').classList.remove('show');

            if (result.success) {
                const tbody = document.getElementById('kegiatan-tbody');
                tbody.innerHTML = '';
                result.data.forEach(item => {
                    tbody.innerHTML += `
                        <tr>
                            <td>${item.nama_kegiatan}</td>
                            <td>${item.periode || '-'}</td>
                            <td>${item.tahun_ajaran || '-'}</td>
                            <td>${formatRupiah(item.target_anggaran)}</td>
                            <td><span class="badge badge-${item.status === 'aktif' ? 'success' : 'secondary'}">${item.status.toUpperCase()}</span></td>
                            <?php if ($auth->hasPermission('edit_master_data')): ?>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick='editKegiatan(${JSON.stringify(item)})'><i class="fas fa-edit"></i></button>
                                <?php if ($auth->hasPermission('delete_master_data')): ?>
                                <button class="btn btn-sm btn-danger" onclick="deleteKegiatan(${item.id})"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                    `;
                });
            } else {
                showNotification(result.message, 'error');
            }
        }

        // Load Kategori
        async function loadKategori() {
            document.getElementById('kategori-loading').classList.add('show');
            const result = await apiRequest('/keuangan/api/kategori_biaya.php');
            document.getElementById('kategori-loading').classList.remove('show');

            if (result.success) {
                const tbody = document.getElementById('kategori-tbody');
                tbody.innerHTML = '';
                result.data.forEach(item => {
                    tbody.innerHTML += `
                        <tr>
                            <td>${item.nama_kategori}</td>
                            <td><span class="badge badge-${item.klasifikasi === 'langsung' ? 'info' : 'warning'}">${item.klasifikasi === 'langsung' ? 'Langsung' : 'Tidak Langsung'}</span></td>
                            <td>${item.deskripsi || '-'}</td>
                            <td><span class="badge badge-${item.status === 'aktif' ? 'success' : 'secondary'}">${item.status.toUpperCase()}</span></td>
                            <?php if ($auth->hasPermission('edit_master_data')): ?>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick='editKategori(${JSON.stringify(item)})'><i class="fas fa-edit"></i></button>
                                <?php if ($auth->hasPermission('delete_master_data')): ?>
                                <button class="btn btn-sm btn-danger" onclick="deleteKategori(${item.id})"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                    `;
                });
            } else {
                showNotification(result.message, 'error');
            }
        }

        // Kegiatan CRUD
        function showAddKegiatanModal() {
            document.getElementById('kegiatanModalTitle').textContent = 'Tambah Kegiatan';
            document.getElementById('kegiatanForm').reset();
            document.getElementById('kegiatan_id').value = '';
            document.getElementById('kegiatanModal').classList.add('show');
        }

        function editKegiatan(data) {
            document.getElementById('kegiatanModalTitle').textContent = 'Edit Kegiatan';
            document.getElementById('kegiatan_id').value = data.id;
            document.getElementById('nama_kegiatan').value = data.nama_kegiatan;
            document.getElementById('deskripsi').value = data.deskripsi || '';
            document.getElementById('periode').value = data.periode || '';
            document.getElementById('tahun_ajaran').value = data.tahun_ajaran || '';
            document.getElementById('target_anggaran').value = data.target_anggaran || 0;
            document.getElementById('status_kegiatan').value = data.status;
            document.getElementById('kegiatanModal').classList.add('show');
        }

        function closeKegiatanModal() {
            document.getElementById('kegiatanModal').classList.remove('show');
        }

        async function saveKegiatan(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            const id = data.id;
            delete data.id;

            const method = id ? 'PUT' : 'POST';
            if (id) data.id = parseInt(id);

            const result = await apiRequest('/keuangan/api/kegiatan.php', method, data);

            if (result.success) {
                showNotification(result.message, 'success');
                closeKegiatanModal();
                loadKegiatan();
            } else {
                showNotification(result.message, 'error');
            }
        }

        async function deleteKegiatan(id) {
            if (!confirm('Apakah Anda yakin ingin menghapus kegiatan ini?')) return;

            const result = await apiRequest('/keuangan/api/kegiatan.php', 'DELETE', { id });

            if (result.success) {
                showNotification(result.message, 'success');
                loadKegiatan();
            } else {
                showNotification(result.message, 'error');
            }
        }

        // Kategori CRUD
        function showAddKategoriModal() {
            document.getElementById('kategoriModalTitle').textContent = 'Tambah Kategori Biaya';
            document.getElementById('kategoriForm').reset();
            document.getElementById('kategori_id').value = '';
            document.getElementById('kategoriModal').classList.add('show');
        }

        function editKategori(data) {
            document.getElementById('kategoriModalTitle').textContent = 'Edit Kategori Biaya';
            document.getElementById('kategori_id').value = data.id;
            document.getElementById('nama_kategori').value = data.nama_kategori;
            document.getElementById('klasifikasi').value = data.klasifikasi;
            document.getElementById('deskripsi_kategori').value = data.deskripsi || '';
            document.getElementById('status_kategori').value = data.status;
            document.getElementById('kategoriModal').classList.add('show');
        }

        function closeKategoriModal() {
            document.getElementById('kategoriModal').classList.remove('show');
        }

        async function saveKategori(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            const id = data.id;
            delete data.id;

            const method = id ? 'PUT' : 'POST';
            if (id) data.id = parseInt(id);

            const result = await apiRequest('/keuangan/api/kategori_biaya.php', method, data);

            if (result.success) {
                showNotification(result.message, 'success');
                closeKategoriModal();
                loadKategori();
            } else {
                showNotification(result.message, 'error');
            }
        }

        async function deleteKategori(id) {
            if (!confirm('Apakah Anda yakin ingin menghapus kategori ini?')) return;

            const result = await apiRequest('/keuangan/api/kategori_biaya.php', 'DELETE', { id });

            if (result.success) {
                showNotification(result.message, 'success');
                loadKategori();
            } else {
                showNotification(result.message, 'error');
            }
        }

        // Load data on page load
        loadKegiatan();
        loadKategori();
    </script>
</body>
</html>
