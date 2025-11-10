# 🚀 Quick Start Guide

## Sistem Laporan Keuangan Swadaya - SMP Asy Syarifiyah Tarogong

Panduan cepat untuk setup dan menjalankan sistem.

---

## ⚡ Setup dalam 3 Langkah

### 1️⃣ Reset/Setup Database

Buka browser dan akses:

```
http://localhost/keuangan/reset-database.php
```

Klik tombol **"Reset Database Sekarang"** dan tunggu prosesnya selesai.

> ✅ Database akan dibuat dengan data sample untuk testing

### 2️⃣ Login ke Sistem

Akses halaman login:

```
http://localhost/keuangan/
```

Gunakan salah satu akun berikut:

| Role | Username | Password | Akses |
|------|----------|----------|-------|
| Operator | `operator` | `admin123` | Full Access |
| Bendahara | `bendahara` | `admin123` | Input Transaksi |
| Kepala Sekolah | `kepala` | `admin123` | View Only |
| Yayasan | `yayasan` | `admin123` | View Only |

### 3️⃣ Explore Dashboard

Setelah login, Anda akan melihat:
- 📊 Statistik keuangan real-time
- 💰 Total pemasukan & pengeluaran
- 🏆 Ringkasan per kegiatan
- 📈 Transaksi terbaru

---

## ❌ Mengalami Error?

### Error: "Foreign key constraint fails"

**Solusi:**
```
http://localhost/keuangan/reset-database.php
```

### Error: "Table already exists"

**Solusi:**
```
http://localhost/keuangan/reset-database.php
```

### Error: Tidak bisa login

**Solusi:**
1. Reset database via `reset-database.php`
2. Clear browser cache & cookies
3. Login kembali

### Error: Session timeout

**Solusi:**
- Edit `config.php`, ubah `SESSION_TIMEOUT` dari 1800 ke angka lebih besar (misal: 3600 untuk 1 jam)

---

## 📂 File-File Penting

| File | URL | Fungsi |
|------|-----|--------|
| Login | `/index.php` | Halaman login |
| Dashboard | `/dashboard.php` | Dashboard utama |
| Setup DB | `/setup.php` | Setup database pertama kali |
| Reset DB | `/reset-database.php` | Reset & recreate database |
| Config | `/config.php` | Konfigurasi sistem |

---

## 🎯 Akses Menu Berdasarkan Role

### 🔑 Operator (Full Access)
- ✅ Dashboard
- ✅ Master Data (Kegiatan, Kategori Biaya)
- ✅ Transaksi (Pemasukan, Pengeluaran)
- ✅ Laporan
- ✅ Pengaturan
- ✅ User Management

### 💼 Bendahara
- ✅ Dashboard
- 👁️ Master Data (View Only)
- ✅ Transaksi (Create, Edit)
- ✅ Laporan
- ❌ Pengaturan
- ❌ User Management

### 🏫 Kepala Sekolah
- ✅ Dashboard
- 👁️ Master Data (View Only)
- 👁️ Transaksi (View Only)
- ✅ Laporan
- ❌ Pengaturan
- ❌ User Management

### 🏢 Yayasan
- ✅ Dashboard
- 👁️ Master Data (View Only)
- 👁️ Transaksi (View Only)
- ✅ Laporan
- ❌ Pengaturan
- ❌ User Management

---

## 🔧 Konfigurasi Dasar

### Database (config.php)

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'keuangan_swadaya');
```

### Session Timeout

```php
define('SESSION_TIMEOUT', 1800); // 30 menit (dalam detik)
```

### Upload File

```php
define('MAX_FILE_SIZE', 2097152); // 2MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'pdf']);
```

---

## 📊 Data Sample

Setelah reset database, sistem akan memiliki:

- **5 Kegiatan:**
  1. Kepesantrenan
  2. MABIT
  3. Parenting
  4. PASKIBRA
  5. PRAMUKA

- **13 Kategori Biaya:**
  - 6 Biaya Langsung (Konsumsi, Honor, dll)
  - 7 Biaya Tidak Langsung (ATK, Listrik, dll)

- **15 Transaksi Sample:**
  - 5 Pemasukan
  - 10 Pengeluaran

---

## 🧪 Testing

### Test Login
```
1. Akses: http://localhost/keuangan/
2. Login dengan: operator / admin123
3. Verifikasi dashboard muncul
```

### Test Dashboard
```
1. Cek statistik cards (Pemasukan, Pengeluaran, Saldo)
2. Cek tabel ringkasan kegiatan
3. Cek transaksi terbaru
```

### Test Logout
```
1. Klik menu user (kanan atas)
2. Klik "Logout"
3. Verifikasi redirect ke login page
```

---

## 🆘 Bantuan Lebih Lanjut

- **Instalasi Lengkap:** Baca [INSTALASI.md](INSTALASI.md)
- **Troubleshooting:** Baca [PERBAIKAN-ERROR.md](PERBAIKAN-ERROR.md)
- **API Documentation:** Lihat file-file di folder `/api`

---

## ✅ Checklist Setup

- [ ] XAMPP terinstal dan running
- [ ] MySQL service aktif
- [ ] File sudah di `C:\xampp\htdocs\keuangan\`
- [ ] Database sudah direset/setup via `reset-database.php`
- [ ] Bisa login dengan akun operator
- [ ] Dashboard menampilkan data
- [ ] Bisa logout tanpa error

---

## 🎉 Selesai!

Sistem siap digunakan. Silakan explore fitur-fitur yang tersedia.

**Tips:**
- Gunakan akun `operator` untuk testing semua fitur
- Data sample bisa dihapus atau diganti sesuai kebutuhan
- Backup database secara berkala

---

**Need Help?**
- Error? → `reset-database.php`
- Question? → Cek dokumentasi lengkap
- Stuck? → Clear cache browser & retry

**Happy Coding! 🚀**
