# Instalasi Sistem Laporan Keuangan Swadaya

## Panduan Instalasi

Sistem ini telah dikonversi dari HTML menjadi PHP dengan koneksi database MySQL.

### Persyaratan Sistem

- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi / MariaDB 10.2 atau lebih tinggi
- Web Server (Apache/Nginx)
- XAMPP/WAMP/LAMP (recommended untuk development)

### Langkah-Langkah Instalasi

#### 1. Persiapan

Pastikan XAMPP sudah terinstal dan Apache serta MySQL sudah berjalan.

#### 2. Copy Files

File-file sudah berada di folder:
```
C:\xampp\htdocs\keuangan\
```

#### 3. Konfigurasi Database

Edit file `config.php` jika diperlukan untuk menyesuaikan dengan konfigurasi MySQL Anda:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'keuangan_swadaya');
```

#### 4. Setup Database

Ada 2 cara untuk setup database:

**Cara 1: Menggunakan Setup Wizard (Recommended)**

1. Buka browser dan akses: `http://localhost/keuangan/setup.php`
2. Klik tombol "Mulai Setup Database"
3. Tunggu proses selesai
4. Klik "Lanjut ke Login"

**Cara 2: Manual via phpMyAdmin**

1. Buka phpMyAdmin: `http://localhost/phpmyadmin`
2. Buat database baru dengan nama `keuangan_swadaya`
3. Import file `database-schema.sql`
4. Pastikan semua tabel berhasil dibuat

#### 5. Login ke Sistem

Akses: `http://localhost/keuangan/`

**Akun Demo:**

- **Operator (Full Access)**
  - Username: `operator`
  - Password: `admin123`

- **Bendahara (Input Transaksi)**
  - Username: `bendahara`
  - Password: `admin123`

- **Kepala Sekolah (View Only)**
  - Username: `kepala`
  - Password: `admin123`

- **Yayasan (View Only)**
  - Username: `yayasan`
  - Password: `admin123`

### Struktur Folder

```
keuangan/
├── api/                    # API endpoints
│   ├── dashboard.php
│   ├── kegiatan.php
│   └── kategori_biaya.php
├── assets/                 # Assets (CSS, JS, Images)
│   ├── css/
│   └── js/
├── includes/              # Include files
│   ├── header.php
│   └── footer.php
├── uploads/               # Upload folder untuk bukti transfer/nota
├── config.php            # Database configuration
├── auth.php              # Authentication & session management
├── index.php             # Login page
├── dashboard.php         # Dashboard page
├── logout.php            # Logout handler
├── setup.php             # Database setup wizard
├── database-schema.sql   # Database schema
└── INSTALASI.md         # File ini
```

### File-file yang Sudah Dikonversi

✅ **index.html** → **index.php** (Login dengan autentikasi database)
✅ **dashboard.html** → **dashboard.php** (Dashboard dengan data real dari database)

**File yang belum dikonversi (masih .html):**
- master-data.html → Perlu dikonversi ke master-data.php
- transactions.html → Perlu dikonversi ke transactions.php
- reports.html → Perlu dikonversi ke reports.php
- settings.html → Perlu dikonversi ke settings.php

### Fitur yang Sudah Dibuat

1. ✅ Sistem Login & Autentikasi
2. ✅ Session Management dengan timeout
3. ✅ Role-Based Access Control (RBAC)
4. ✅ Dashboard dengan statistik real-time
5. ✅ API untuk CRUD Kegiatan
6. ✅ API untuk CRUD Kategori Biaya
7. ✅ API Dashboard untuk data summary
8. ✅ Audit Log untuk tracking aktivitas user
9. ✅ Helper functions untuk formatting (Rupiah, Date)
10. ✅ Database setup wizard

### API Endpoints

**Dashboard API**
```
GET /api/dashboard.php - Get dashboard statistics
```

**Kegiatan API**
```
GET    /api/kegiatan.php       - Get all kegiatan
GET    /api/kegiatan.php?id=1  - Get single kegiatan
POST   /api/kegiatan.php       - Create kegiatan
PUT    /api/kegiatan.php       - Update kegiatan
DELETE /api/kegiatan.php       - Delete kegiatan
```

**Kategori Biaya API**
```
GET    /api/kategori_biaya.php       - Get all kategori
GET    /api/kategori_biaya.php?id=1  - Get single kategori
POST   /api/kategori_biaya.php       - Create kategori
PUT    /api/kategori_biaya.php       - Update kategori
DELETE /api/kategori_biaya.php       - Delete kategori
```

### Keamanan

1. **Password Hashing**: Password di-hash menggunakan `password_hash()` dengan bcrypt
2. **SQL Injection Protection**: Menggunakan prepared statements
3. **XSS Protection**: Input disanitize dengan `htmlspecialchars()`
4. **Session Security**:
   - HTTP Only cookies
   - Session timeout (30 menit)
   - CSRF token protection (ready to implement)
5. **Role-Based Access**: Permission checking pada setiap halaman

### Troubleshooting

**1. Error: Foreign key constraint fails / Cannot add or update a child row**
- **Solusi:** Reset database menggunakan `reset-database.php`
- Akses: `http://localhost/keuangan/reset-database.php`
- Klik "Reset Database Sekarang"
- Ini akan membuat database baru yang bersih

**2. Error: Table already exists**
- **Solusi:** Gunakan `reset-database.php` untuk membuat ulang database
- Atau hapus database manual via phpMyAdmin lalu jalankan `setup.php`

**3. Error: Database connection failed**
- Pastikan MySQL sudah berjalan
- Cek kredensial di `config.php`
- Pastikan database `keuangan_swadaya` sudah dibuat

**4. Error: Page not found / 404**
- Pastikan file berada di `C:\xampp\htdocs\keuangan\`
- Akses dengan URL yang benar: `http://localhost/keuangan/`

**5. Login gagal dengan credentials yang benar**
- Pastikan database sudah di-setup
- Jalankan ulang `reset-database.php` untuk reset complete
- Cek tabel `users` di phpMyAdmin

**6. Session timeout terlalu cepat**
- Edit `SESSION_TIMEOUT` di `config.php` (default: 1800 detik = 30 menit)

**7. Upload file tidak berfungsi**
- Pastikan folder `uploads/` memiliki permission write (chmod 777)
- Cek `php.ini` untuk setting `upload_max_filesize` dan `post_max_size`

**8. Error saat logout**
- Sudah diperbaiki: logout sekarang menyimpan user_id sebelum destroy session
- Jika masih error, gunakan `reset-database.php`

### Development Selanjutnya

Untuk melanjutkan development, file-file berikut perlu dikonversi:

1. **master-data.php** - CRUD untuk Kegiatan dan Kategori Biaya
2. **transactions.php** - CRUD untuk Pemasukan dan Pengeluaran
3. **reports.php** - Generate laporan Full Costing
4. **settings.php** - Pengaturan sistem dan profile user

File-file API tambahan yang perlu dibuat:
- `api/pemasukan.php` - CRUD pemasukan
- `api/pengeluaran.php` - CRUD pengeluaran
- `api/users.php` - User management
- `api/reports.php` - Generate reports
- `api/export.php` - Export to PDF/Excel

### Kontak & Support

Untuk pertanyaan atau bantuan, silakan hubungi administrator sistem.

---

**Sistem Laporan Keuangan Swadaya Orangtua Siswa**
**SMP Asy Syarifiyah Tarogong**
Version 1.0.0 - November 2025
