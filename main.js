// Sistem Laporan Keuangan Swadaya Orangtua Siswa
// SMP Asy Syarifiyah Tarogong
// Main JavaScript File

// Application Configuration
const CONFIG = {
    APP_NAME: 'Sistem Keuangan Swadaya',
    SCHOOL_NAME: 'SMP Asy Syarifiyah Tarogong',
    VERSION: '1.0.0',
    API_BASE_URL: '/api',
    STORAGE_KEY: 'keuangan_app_data',
    SESSION_TIMEOUT: 1800000, // 30 minutes in milliseconds
    DATE_FORMAT: 'YYYY-MM-DD',
    CURRENCY_SYMBOL: 'Rp',
    DECIMAL_PLACES: 0
};

// Utility Functions
const Utils = {
    // Format currency
    formatCurrency: (amount) => {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(amount);
    },

    // Format date
    formatDate: (date) => {
        return new Date(date).toLocaleDateString('id-ID', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        });
    },

    // Generate unique ID
    generateId: () => {
        return Date.now().toString(36) + Math.random().toString(36).substr(2);
    },

    // Validate email
    validateEmail: (email) => {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    },

    // Validate phone number
    validatePhone: (phone) => {
        const re = /^[\+]?[1-9][\d]{0,15}$/;
        return re.test(phone.replace(/\s/g, ''));
    },

    // Show notification
    showNotification: (message, type = 'info', duration = 3000) => {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <span class="notification-message">${message}</span>
                <button class="notification-close" onclick="this.parentElement.parentElement.remove()">&times;</button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after duration
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, duration);
    },

    // Show loading state
    showLoading: (element) => {
        element.innerHTML = '<div class="spinner"></div>';
        element.disabled = true;
    },

    // Hide loading state
    hideLoading: (element, originalContent) => {
        element.innerHTML = originalContent;
        element.disabled = false;
    },

    // Debounce function
    debounce: (func, wait) => {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },

    // Local storage helpers
    saveToStorage: (key, data) => {
        try {
            localStorage.setItem(key, JSON.stringify(data));
        } catch (error) {
            console.error('Error saving to storage:', error);
        }
    },

    getFromStorage: (key, defaultValue = null) => {
        try {
            const data = localStorage.getItem(key);
            return data ? JSON.parse(data) : defaultValue;
        } catch (error) {
            console.error('Error reading from storage:', error);
            return defaultValue;
        }
    },

    removeFromStorage: (key) => {
        try {
            localStorage.removeItem(key);
        } catch (error) {
            console.error('Error removing from storage:', error);
        }
    }
};

// Authentication Module
const Auth = {
    currentUser: null,
    sessionTimeout: null,

    // Initialize authentication
    init: () => {
        Auth.currentUser = Utils.getFromStorage('current_user');
        if (Auth.currentUser) {
            Auth.startSessionTimer();
        }
    },

    // Login function
    login: (username, password) => {
        const users = AppData.users;
        const user = users.find(u => u.username === username && u.password === password);
        
        if (user && user.status === 'aktif') {
            Auth.currentUser = user;
            Utils.saveToStorage('current_user', user);
            Auth.startSessionTimer();
            Utils.showNotification('Login berhasil!', 'success');
            return { success: true, user };
        } else {
            Utils.showNotification('Username atau password salah!', 'error');
            return { success: false, message: 'Username atau password salah!' };
        }
    },

    // Logout function
    logout: () => {
        Auth.currentUser = null;
        Utils.removeFromStorage('current_user');
        Auth.clearSessionTimer();
        Utils.showNotification('Logout berhasil!', 'info');
        window.location.href = 'index.html';
    },

    // Check if user is logged in
    isLoggedIn: () => {
        return Auth.currentUser !== null;
    },

    // Check if user has specific role
    hasRole: (roles) => {
        if (!Auth.currentUser) return false;
        if (typeof roles === 'string') {
            return Auth.currentUser.role === roles;
        }
        return roles.includes(Auth.currentUser.role);
    },

    // Start session timer
    startSessionTimer: () => {
        Auth.clearSessionTimer();
        Auth.sessionTimeout = setTimeout(() => {
            Utils.showNotification('Sesi telah berakhir. Silakan login kembali.', 'warning');
            Auth.logout();
        }, CONFIG.SESSION_TIMEOUT);
    },

    // Clear session timer
    clearSessionTimer: () => {
        if (Auth.sessionTimeout) {
            clearTimeout(Auth.sessionTimeout);
            Auth.sessionTimeout = null;
        }
    },

    // Extend session
    extendSession: () => {
        Auth.startSessionTimer();
    }
};

// Application Data Management
const AppData = {
    // Default data structure
    data: {
        users: [
            {
                id: 1,
                username: 'operator',
                password: 'admin123',
                nama_lengkap: 'Admin Sistem',
                role: 'operator',
                email: 'admin@asy-syarifiyah.sch.id',
                no_hp: '081234567890',
                status: 'aktif',
                created_at: new Date().toISOString()
            },
            {
                id: 2,
                username: 'bendahara',
                password: 'admin123',
                nama_lengkap: 'Ibu Siti Rahayu',
                role: 'bendahara',
                email: 'bendahara@asy-syarifiyah.sch.id',
                no_hp: '081234567891',
                status: 'aktif',
                created_at: new Date().toISOString()
            },
            {
                id: 3,
                username: 'kepala',
                password: 'admin123',
                nama_lengkap: 'Bapak Ahmad Siregar',
                role: 'kepala_sekolah',
                email: 'kepala@asy-syarifiyah.sch.id',
                no_hp: '081234567892',
                status: 'aktif',
                created_at: new Date().toISOString()
            },
            {
                id: 4,
                username: 'yayasan',
                password: 'admin123',
                nama_lengkap: 'Bapak Usman Hasibuan',
                role: 'yayasan',
                email: 'yayasan@asy-syarifiyah.sch.id',
                no_hp: '081234567893',
                status: 'aktif',
                created_at: new Date().toISOString()
            }
        ],
        kegiatan: [
            {
                id: 1,
                nama_kegiatan: 'Kepesantrenan',
                deskripsi: 'Program pembinaan nilai-nilai keislaman dan akhlak mulia',
                periode: '2024/2025',
                tahun_ajaran: '2024/2025',
                target_anggaran: 25000000,
                status: 'aktif',
                created_at: new Date().toISOString()
            },
            {
                id: 2,
                nama_kegiatan: 'MABIT',
                deskripsi: 'Malam Bina Iman dan Takwa - kegiatan spiritual intensif',
                periode: '2024/2025',
                tahun_ajaran: '2024/2025',
                target_anggaran: 15000000,
                status: 'aktif',
                created_at: new Date().toISOString()
            },
            {
                id: 3,
                nama_kegiatan: 'Parenting',
                deskripsi: 'Program pembinaan dan edukasi untuk orangtua siswa',
                periode: '2024/2025',
                tahun_ajaran: '2024/2025',
                target_anggaran: 8000000,
                status: 'aktif',
                created_at: new Date().toISOString()
            },
            {
                id: 4,
                nama_kegiatan: 'PASKIBRA',
                deskripsi: 'Pasukan Pengibar Bendera - kegiatan kepahlawanan',
                periode: '2024/2025',
                tahun_ajaran: '2024/2025',
                target_anggaran: 12000000,
                status: 'aktif',
                created_at: new Date().toISOString()
            },
            {
                id: 5,
                nama_kegiatan: 'PRAMUKA',
                deskripsi: 'Kegiatan kepramukaan dan pengembangan karakter',
                periode: '2024/2025',
                tahun_ajaran: '2024/2025',
                target_anggaran: 10000000,
                status: 'aktif',
                created_at: new Date().toISOString()
            }
        ],
        kategori_biaya: [
            // Biaya Langsung
            { id: 1, nama_kategori: 'Konsumsi', klasifikasi: 'langsung', deskripsi: 'Biaya makanan dan minuman untuk peserta kegiatan', status: 'aktif' },
            { id: 2, nama_kategori: 'Honor Narasumber', klasifikasi: 'langsung', deskripsi: 'Honorarium untuk pembicara, pelatih, dan fasilitator', status: 'aktif' },
            { id: 3, nama_kategori: 'Transportasi', klasifikasi: 'langsung', deskripsi: 'Biaya transportasi untuk peserta dan narasumber', status: 'aktif' },
            { id: 4, nama_kategori: 'Perlengkapan Kegiatan', klasifikasi: 'langsung', deskripsi: 'Alat dan bahan yang digunakan langsung dalam kegiatan', status: 'aktif' },
            { id: 5, nama_kategori: 'Bahan Praktek', klasifikasi: 'langsung', deskripsi: 'Bahan-bahan untuk kegiatan praktek dan workshop', status: 'aktif' },
            { id: 6, nama_kategori: 'Souvenir/Hadiah', klasifikasi: 'langsung', deskripsi: 'Kenang-kenangan dan hadiah untuk peserta', status: 'aktif' },
            // Biaya Tidak Langsung
            { id: 7, nama_kategori: 'ATK', klasifikasi: 'tidak_langsung', deskripsi: 'Alat tulis kantor dan keperluan administrasi', status: 'aktif' },
            { id: 8, nama_kategori: 'Listrik & Air', klasifikasi: 'tidak_langsung', deskripsi: 'Biaya utilitas listrik dan air', status: 'aktif' },
            { id: 9, nama_kategori: 'Administrasi', klasifikasi: 'tidak_langsung', deskripsi: 'Biaya administrasi umum dan bank', status: 'aktif' },
            { id: 10, nama_kategori: 'Honor Panitia', klasifikasi: 'tidak_langsung', deskripsi: 'Honorarium untuk panitia pelaksana', status: 'aktif' },
            { id: 11, nama_kategori: 'Logistik', klasifikasi: 'tidak_langsung', deskripsi: 'Biaya logistik dan distribusi', status: 'aktif' },
            { id: 12, nama_kategori: 'Pemakaian Ruang', klasifikasi: 'tidak_langsung', deskripsi: 'Alokasi biaya pemakaian ruang dan fasilitas', status: 'aktif' },
            { id: 13, nama_kategori: 'Dokumentasi', klasifikasi: 'tidak_langsung', deskripsi: 'Biaya foto, video, dan dokumentasi kegiatan', status: 'aktif' }
        ],
        pemasukan: [],
        pengeluaran: [],
        settings: {
            nama_sekolah: 'SMP Asy Syarifiyah Tarogong',
            alamat_sekolah: 'Jl. Tarogong No. 123',
            telepon_sekolah: '0260-123456',
            email_sekolah: 'info@asy-syarifiyah.sch.id',
            tahun_ajaran_aktif: '2024/2025',
            session_timeout: 1800,
            max_file_size: 2097152,
            allowed_file_types: 'jpg,jpeg,png,pdf'
        }
    },

    // Initialize data from storage or create default
    init: () => {
        const storedData = Utils.getFromStorage(CONFIG.STORAGE_KEY);
        if (storedData) {
            AppData.data = { ...AppData.data, ...storedData };
        } else {
            AppData.save();
        }
    },

    // Save data to storage
    save: () => {
        Utils.saveToStorage(CONFIG.STORAGE_KEY, AppData.data);
    },

    // Get data by key
    get: (key) => {
        return AppData.data[key] || null;
    },

    // Set data by key
    set: (key, value) => {
        AppData.data[key] = value;
        AppData.save();
    },

    // Add new item to array
    add: (key, item) => {
        if (!AppData.data[key]) {
            AppData.data[key] = [];
        }
        AppData.data[key].push(item);
        AppData.save();
    },

    // Update item in array
    update: (key, id, updates) => {
        if (!AppData.data[key]) return false;
        
        const index = AppData.data[key].findIndex(item => item.id === id);
        if (index !== -1) {
            AppData.data[key][index] = { ...AppData.data[key][index], ...updates };
            AppData.save();
            return true;
        }
        return false;
    },

    // Delete item from array
    delete: (key, id) => {
        if (!AppData.data[key]) return false;
        
        const index = AppData.data[key].findIndex(item => item.id === id);
        if (index !== -1) {
            AppData.data[key].splice(index, 1);
            AppData.save();
            return true;
        }
        return false;
    },

    // Find item by ID
    find: (key, id) => {
        if (!AppData.data[key]) return null;
        return AppData.data[key].find(item => item.id === id) || null;
    },

    // Filter items
    filter: (key, predicate) => {
        if (!AppData.data[key]) return [];
        return AppData.data[key].filter(predicate);
    }
};

// Full Costing Calculation Engine
const FullCostingEngine = {
    // Calculate biaya langsung for a kegiatan
    calculateBiayaLangsung: (kegiatanId, startDate = null, endDate = null) => {
        const pengeluaran = AppData.get('pengeluaran') || [];
        return pengeluaran
            .filter(p => {
                if (p.kegiatan_id !== kegiatanId) return false;
                if (p.klasifikasi !== 'langsung') return false;
                if (startDate && p.tanggal < startDate) return false;
                if (endDate && p.tanggal > endDate) return false;
                return true;
            })
            .reduce((total, p) => total + parseFloat(p.jumlah), 0);
    },

    // Calculate biaya tidak langsung for a kegiatan
    calculateBiayaTidakLangsung: (kegiatanId, startDate = null, endDate = null) => {
        const pengeluaran = AppData.get('pengeluaran') || [];
        return pengeluaran
            .filter(p => {
                if (p.kegiatan_id !== kegiatanId) return false;
                if (p.klasifikasi !== 'tidak_langsung') return false;
                if (startDate && p.tanggal < startDate) return false;
                if (endDate && p.tanggal > endDate) return false;
                return true;
            })
            .reduce((total, p) => total + parseFloat(p.jumlah), 0);
    },

    // Calculate total pemasukan for a kegiatan
    calculatePemasukan: (kegiatanId, startDate = null, endDate = null) => {
        const pemasukan = AppData.get('pemasukan') || [];
        return pemasukan
            .filter(p => {
                if (p.kegiatan_id !== kegiatanId) return false;
                if (startDate && p.tanggal < startDate) return false;
                if (endDate && p.tanggal > endDate) return false;
                return true;
            })
            .reduce((total, p) => total + parseFloat(p.jumlah), 0);
    },

    // Generate complete report for a kegiatan
    generateReport: (kegiatanId, startDate = null, endDate = null) => {
        const kegiatan = AppData.find('kegiatan', kegiatanId);
        if (!kegiatan) return null;

        const pemasukan = FullCostingEngine.calculatePemasukan(kegiatanId, startDate, endDate);
        const biayaLangsung = FullCostingEngine.calculateBiayaLangsung(kegiatanId, startDate, endDate);
        const biayaTidakLangsung = FullCostingEngine.calculateBiayaTidakLangsung(kegiatanId, startDate, endDate);
        const totalPengeluaran = biayaLangsung + biayaTidakLangsung;
        const saldo = pemasukan - totalPengeluaran;
        const efisiensi = pemasukan > 0 ? (totalPengeluaran / pemasukan * 100) : 0;

        // Get detailed breakdown
        const pengeluaran = AppData.get('pengeluaran') || [];
        const detailBiayaLangsung = pengeluaran
            .filter(p => p.kegiatan_id === kegiatanId && p.klasifikasi === 'langsung')
            .reduce((acc, p) => {
                const kategori = AppData.find('kategori_biaya', p.kategori_biaya_id);
                const namaKategori = kategori ? kategori.nama_kategori : 'Unknown';
                acc[namaKategori] = (acc[namaKategori] || 0) + parseFloat(p.jumlah);
                return acc;
            }, {});

        const detailBiayaTidakLangsung = pengeluaran
            .filter(p => p.kegiatan_id === kegiatanId && p.klasifikasi === 'tidak_langsung')
            .reduce((acc, p) => {
                const kategori = AppData.find('kategori_biaya', p.kategori_biaya_id);
                const namaKategori = kategori ? kategori.nama_kategori : 'Unknown';
                acc[namaKategori] = (acc[namaKategori] || 0) + parseFloat(p.jumlah);
                return acc;
            }, {});

        return {
            kegiatan,
            periode: {
                start: startDate,
                end: endDate
            },
            pemasukan,
            biayaLangsung,
            biayaTidakLangsung,
            totalPengeluaran,
            saldo,
            efisiensi,
            detailBiayaLangsung,
            detailBiayaTidakLangsung,
            generatedAt: new Date().toISOString()
        };
    },

    // Generate consolidated report for all kegiatan
    generateConsolidatedReport: (startDate = null, endDate = null) => {
        const kegiatan = AppData.get('kegiatan') || [];
        const reports = kegiatan
            .filter(k => k.status === 'aktif')
            .map(k => ({
                kegiatan: k,
                report: FullCostingEngine.generateReport(k.id, startDate, endDate)
            }));

        const totalPemasukan = reports.reduce((sum, r) => sum + r.report.pemasukan, 0);
        const totalBiayaLangsung = reports.reduce((sum, r) => sum + r.report.biayaLangsung, 0);
        const totalBiayaTidakLangsung = reports.reduce((sum, r) => sum + r.report.biayaTidakLangsung, 0);
        const totalPengeluaran = totalBiayaLangsung + totalBiayaTidakLangsung;
        const totalSaldo = totalPemasukan - totalPengeluaran;

        return {
            reports,
            summary: {
                totalPemasukan,
                totalBiayaLangsung,
                totalBiayaTidakLangsung,
                totalPengeluaran,
                totalSaldo,
                generatedAt: new Date().toISOString()
            }
        };
    }
};

// Dashboard Module
const Dashboard = {
    // Initialize dashboard
    init: () => {
        Dashboard.updateSummaryCards();
        Dashboard.renderChart();
        Dashboard.renderRecentTransactions();
    },

    // Update summary cards
    updateSummaryCards: () => {
        const pemasukan = AppData.get('pemasukan') || [];
        const pengeluaran = AppData.get('pengeluaran') || [];
        
        const totalPemasukan = pemasukan.reduce((sum, p) => sum + parseFloat(p.jumlah), 0);
        const totalPengeluaran = pengeluaran.reduce((sum, p) => sum + parseFloat(p.jumlah), 0);
        const totalSaldo = totalPemasukan - totalPengeluaran;

        // Update DOM elements
        const totalPemasukanEl = document.getElementById('total-pemasukan');
        const totalPengeluaranEl = document.getElementById('total-pengeluaran');
        const totalSaldoEl = document.getElementById('total-saldo');

        if (totalPemasukanEl) totalPemasukanEl.textContent = Utils.formatCurrency(totalPemasukan);
        if (totalPengeluaranEl) totalPengeluaranEl.textContent = Utils.formatCurrency(totalPengeluaran);
        if (totalSaldoEl) totalSaldoEl.textContent = Utils.formatCurrency(totalSaldo);
    },

    // Render chart
    renderChart: () => {
        const ctx = document.getElementById('financial-chart');
        if (!ctx) return;

        // Get monthly data for the last 6 months
        const months = [];
        const pemasukanData = [];
        const pengeluaranData = [];

        for (let i = 5; i >= 0; i--) {
            const date = new Date();
            date.setMonth(date.getMonth() - i);
            const monthYear = date.toLocaleDateString('id-ID', { month: 'short', year: 'numeric' });
            months.push(monthYear);

            const monthStart = new Date(date.getFullYear(), date.getMonth(), 1);
            const monthEnd = new Date(date.getFullYear(), date.getMonth() + 1, 0);

            const pemasukan = (AppData.get('pemasukan') || [])
                .filter(p => {
                    const pDate = new Date(p.tanggal);
                    return pDate >= monthStart && pDate <= monthEnd;
                })
                .reduce((sum, p) => sum + parseFloat(p.jumlah), 0);

            const pengeluaran = (AppData.get('pengeluaran') || [])
                .filter(p => {
                    const pDate = new Date(p.tanggal);
                    return pDate >= monthStart && pDate <= monthEnd;
                })
                .reduce((sum, p) => sum + parseFloat(p.jumlah), 0);

            pemasukanData.push(pemasukan);
            pengeluaranData.push(pengeluaran);
        }

        // Create chart using Canvas API (Chart.js simulation)
        const canvas = ctx;
        const ctx2d = canvas.getContext('2d');
        
        // Clear canvas
        ctx2d.clearRect(0, 0, canvas.width, canvas.height);
        
        // Simple bar chart implementation
        const barWidth = 30;
        const barGap = 20;
        const maxValue = Math.max(...pemasukanData, ...pengeluaranData);
        const scale = (canvas.height - 60) / maxValue;
        
        // Draw bars
        for (let i = 0; i < months.length; i++) {
            const x = 60 + i * (barWidth * 2 + barGap);
            
            // Pemasukan bar (green)
            const pemasukanHeight = pemasukanData[i] * scale;
            ctx2d.fillStyle = '#27AE60';
            ctx2d.fillRect(x, canvas.height - 40 - pemasukanHeight, barWidth, pemasukanHeight);
            
            // Pengeluaran bar (red)
            const pengeluaranHeight = pengeluaranData[i] * scale;
            ctx2d.fillStyle = '#E74C3C';
            ctx2d.fillRect(x + barWidth, canvas.height - 40 - pengeluaranHeight, barWidth, pengeluaranHeight);
        }
        
        // Draw labels
        ctx2d.fillStyle = '#2C3E50';
        ctx2d.font = '12px Inter';
        for (let i = 0; i < months.length; i++) {
            const x = 60 + i * (barWidth * 2 + barGap);
            ctx2d.fillText(months[i], x, canvas.height - 20);
        }
    },

    // Render recent transactions
    renderRecentTransactions: () => {
        const container = document.getElementById('recent-transactions');
        if (!container) return;

        const recentPemasukan = (AppData.get('pemasukan') || [])
            .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
            .slice(0, 5);

        const recentPengeluaran = (AppData.get('pengeluaran') || [])
            .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
            .slice(0, 5);

        const allTransactions = [
            ...recentPemasukan.map(p => ({ ...p, type: 'pemasukan' })),
            ...recentPengeluaran.map(p => ({ ...p, type: 'pengeluaran' }))
        ]
        .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
        .slice(0, 10);

        container.innerHTML = allTransactions.map(transaction => {
            const kegiatan = AppData.find('kegiatan', transaction.kegiatan_id);
            const kegiatanName = kegiatan ? kegiatan.nama_kegiatan : 'Unknown';
            
            return `
                <tr>
                    <td>${Utils.formatDate(transaction.tanggal)}</td>
                    <td>${kegiatanName}</td>
                    <td>
                        <span class="badge badge-${transaction.type === 'pemasukan' ? 'success' : 'danger'}">
                            ${transaction.type === 'pemasukan' ? 'Pemasukan' : 'Pengeluaran'}
                        </span>
                    </td>
                    <td class="text-right">${Utils.formatCurrency(transaction.jumlah)}</td>
                </tr>
            `;
        }).join('');
    }
};

// Navigation Module
const Navigation = {
    // Initialize navigation
    init: () => {
        Navigation.renderUserInfo();
        Navigation.setupEventListeners();
    },

    // Render user information in header
    renderUserInfo: () => {
        const userInfoEl = document.getElementById('user-info');
        if (!userInfoEl || !Auth.currentUser) return;

        userInfoEl.innerHTML = `
            <div class="dropdown">
                <button class="btn btn-outline dropdown-toggle" type="button" id="userDropdown" data-toggle="dropdown">
                    <i class="fas fa-user"></i>
                    ${Auth.currentUser.nama_lengkap}
                    <span class="badge badge-primary">${Auth.currentUser.role}</span>
                </button>
                <div class="dropdown-menu dropdown-menu-right">
                    <a class="dropdown-item" href="settings.html">
                        <i class="fas fa-cog"></i> Pengaturan
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="#" onclick="Auth.logout()">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        `;
    },

    // Setup event listeners
    setupEventListeners: () => {
        // Mobile menu toggle
        const mobileToggle = document.getElementById('mobile-menu-toggle');
        const sidebar = document.getElementById('sidebar');
        
        if (mobileToggle && sidebar) {
            mobileToggle.addEventListener('click', () => {
                sidebar.classList.toggle('open');
            });
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth < 768 && sidebar && !sidebar.contains(e.target) && !mobileToggle.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });

        // Active navigation highlighting
        const currentPage = window.location.pathname.split('/').pop() || 'dashboard.html';
        const navLinks = document.querySelectorAll('.sidebar-nav-link');
        
        navLinks.forEach(link => {
            const href = link.getAttribute('href');
            if (href === currentPage || (currentPage === '' && href === 'dashboard.html')) {
                link.classList.add('active');
            }
        });
    }
};

// Form Validation Module
const FormValidation = {
    // Validate transaction form
    validateTransaction: (formData) => {
        const errors = [];

        if (!formData.tanggal) {
            errors.push('Tanggal harus diisi');
        }

        if (!formData.kegiatan_id) {
            errors.push('Kegiatan harus dipilih');
        }

        if (!formData.jumlah || formData.jumlah <= 0) {
            errors.push('Jumlah harus lebih dari 0');
        }

        if (!formData.keterangan || formData.keterangan.trim().length < 3) {
            errors.push('Keterangan minimal 3 karakter');
        }

        return {
            isValid: errors.length === 0,
            errors: errors
        };
    },

    // Validate user form
    validateUser: (formData) => {
        const errors = [];

        if (!formData.nama_lengkap || formData.nama_lengkap.trim().length < 3) {
            errors.push('Nama lengkap minimal 3 karakter');
        }

        if (!formData.username || formData.username.length < 4) {
            errors.push('Username minimal 4 karakter');
        }

        if (!formData.email || !Utils.validateEmail(formData.email)) {
            errors.push('Email tidak valid');
        }

        if (!formData.no_hp || !Utils.validatePhone(formData.no_hp)) {
            errors.push('Nomor telepon tidak valid');
        }

        return {
            isValid: errors.length === 0,
            errors: errors
        };
    }
};

// Export Module
const ExportModule = {
    // Export to PDF (simulation)
    exportToPDF: (data, filename) => {
        Utils.showNotification('Export PDF sedang diproses...', 'info');
        
        // Simulate PDF generation
        setTimeout(() => {
            const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename + '.json';
            a.click();
            URL.revokeObjectURL(url);
            Utils.showNotification('Export PDF berhasil!', 'success');
        }, 1000);
    },

    // Export to Excel (simulation)
    exportToExcel: (data, filename) => {
        Utils.showNotification('Export Excel sedang diproses...', 'info');
        
        // Simulate Excel generation
        setTimeout(() => {
            const csv = ExportModule.convertToCSV(data);
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename + '.csv';
            a.click();
            URL.revokeObjectURL(url);
            Utils.showNotification('Export Excel berhasil!', 'success');
        }, 1000);
    },

    // Convert data to CSV
    convertToCSV: (data) => {
        if (!data || data.length === 0) return '';
        
        const headers = Object.keys(data[0]);
        const csvHeaders = headers.join(',');
        const csvRows = data.map(row => 
            headers.map(header => {
                const value = row[header];
                return typeof value === 'string' ? `"${value}"` : value;
            }).join(',')
        );
        
        return [csvHeaders, ...csvRows].join('\n');
    }
};

// Initialize Application
document.addEventListener('DOMContentLoaded', () => {
    // Initialize modules
    Auth.init();
    AppData.init();
    Navigation.init();

    // Check authentication
    if (!Auth.isLoggedIn() && !window.location.pathname.includes('index.html')) {
        window.location.href = 'index.html';
        return;
    }

    // Initialize page-specific modules
    if (window.location.pathname.includes('dashboard.html') || window.location.pathname === '/') {
        Dashboard.init();
    }

    // Add global event listeners
    document.addEventListener('click', Auth.extendSession);
    document.addEventListener('keypress', Auth.extendSession);
});

// Global functions for HTML onclick handlers
window.Auth = Auth;
window.Utils = Utils;
window.AppData = AppData;
window.FullCostingEngine = FullCostingEngine;
window.Dashboard = Dashboard;
window.ExportModule = ExportModule;