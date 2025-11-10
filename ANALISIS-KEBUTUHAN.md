# Analisis Kebutuhan Fungsionalitas
## Sistem Laporan Keuangan Swadaya Orangtua Siswa
### SMP Asy Syarifiyah Tarogong

---

## 1. KEBUTUHAN FUNGSIONALITAS

Kebutuhan fungsionalitas menjelaskan fitur-fitur dan kemampuan yang akan dimiliki oleh sistem untuk memenuhi kebutuhan pengguna. Berdasarkan analisis, berikut adalah fungsionalitas yang telah dibangun:

### 1.1 Modul Manajemen Pengguna (User Management)

a. Sistem dapat mengelola akun pengguna berdasarkan perannya (Operator Sistem, Bendahara, Kepala Sekolah, Yayasan).

b. Operator Sistem dapat menambah, mengubah, dan menghapus data pengguna.

c. Sistem memiliki halaman login yang aman untuk otentikasi pengguna dengan password terenkripsi (bcrypt).

d. Sistem memiliki fitur session management dengan auto-timeout (30 menit).

e. Sistem mencatat semua aktivitas login dan logout pengguna dalam audit log.

### 1.2 Modul Manajemen Data Master

a. Sistem dapat mengelola data master untuk kegiatan sekolah (contoh: Kepesantrenan, MABIT, Parenting, PASKIBRA, PRAMUKA).

b. Sistem dapat mengelola kategori atau komponen biaya, baik biaya langsung maupun biaya tidak langsung sesuai metode Full Costing.

c. Setiap data master memiliki status aktif/nonaktif untuk pengelolaan yang fleksibel.

d. Sistem melakukan validasi untuk mencegah duplikasi data.

### 1.3 Modul Pencatatan Transaksi Keuangan

a. Bendahara dapat mencatat data pemasukan dana swadaya dari orang tua siswa untuk setiap kegiatan.

b. Bendahara dapat mencatat data pengeluaran untuk setiap kegiatan dengan upload bukti nota.

c. Saat mencatat pengeluaran, sistem menyediakan opsi untuk mengklasifikasikan biaya sebagai:
   - Biaya Langsung: Konsumsi, Honor Narasumber, Transportasi, Perlengkapan Kegiatan, Bahan Praktek, Souvenir/Hadiah
   - Biaya Tidak Langsung: ATK, Listrik & Air, Administrasi, Honor Panitia, Logistik, Pemakaian Ruang, Dokumentasi

d. Sistem mencatat user yang menginput transaksi dan timestamp untuk audit trail.

e. Sistem mendukung upload file bukti transfer (untuk pemasukan) dan bukti nota (untuk pengeluaran) dengan format JPG, PNG, PDF (max 2MB).

### 1.4 Modul Laporan Keuangan (Full Costing)

a. Sistem dapat secara otomatis menghasilkan laporan keuangan per kegiatan.

b. Laporan yang dihasilkan menerapkan metode Full Costing dengan menampilkan:
   - Total Pemasukan
   - Total Biaya Langsung (per kategori)
   - Total Biaya Tidak Langsung (per kategori)
   - Total Biaya Keseluruhan
   - Saldo (Pemasukan - Pengeluaran)
   - Persentase Efisiensi

c. Sistem menyediakan filter laporan berdasarkan:
   - Periode waktu (tanggal awal - tanggal akhir)
   - Jenis kegiatan
   - Tahun ajaran

d. Pengguna dengan hak akses (Kepala Sekolah, Yayasan, Bendahara) dapat melihat laporan.

e. Sistem dapat menghasilkan laporan dalam format PDF atau Excel (future enhancement).

f. Sistem menyediakan stored procedure `sp_generate_laporan_kegiatan` untuk generate laporan otomatis.

### 1.5 Modul Dashboard

a. Setelah login, semua pengguna akan disajikan dashboard yang berisi ringkasan informasi keuangan:
   - Total Pemasukan (dengan icon dan warna hijau)
   - Total Pengeluaran (dengan icon dan warna merah)
   - Saldo Tersedia (dengan icon dan warna biru)
   - Jumlah Kegiatan Aktif (dengan icon dan warna kuning)

b. Dashboard menampilkan ringkasan per kegiatan dalam bentuk tabel dengan kolom:
   - Nama Kegiatan
   - Total Pemasukan
   - Total Pengeluaran
   - Saldo
   - Status (Surplus/Defisit)

c. Dashboard menampilkan transaksi terbaru (5 terakhir) untuk pemasukan dan pengeluaran.

d. Data dashboard diambil secara real-time dari database melalui API `/api/dashboard.php`.

e. Dashboard responsif dan dapat diakses dari berbagai perangkat (desktop, tablet, mobile).

### 1.6 Modul Keamanan dan Audit

a. Sistem menerapkan Role-Based Access Control (RBAC) dengan 4 role:
   - **Operator**: Full access ke seluruh sistem
   - **Bendahara**: Dapat input transaksi, view master data, view laporan
   - **Kepala Sekolah**: View only untuk semua data, dapat view laporan dan audit log
   - **Yayasan**: View only untuk semua data, dapat view laporan dan audit log

b. Sistem mencatat semua aktivitas CRUD dalam tabel audit_log dengan informasi:
   - User yang melakukan aksi
   - Jenis aksi (INSERT, UPDATE, DELETE, LOGIN, LOGOUT)
   - Tabel yang dimodifikasi
   - Record ID yang dimodifikasi
   - Old values dan new values (dalam format JSON)
   - IP Address dan User Agent
   - Timestamp

c. Sistem menggunakan database triggers untuk automatic audit logging pada transaksi pemasukan dan pengeluaran.

d. Password pengguna di-hash menggunakan bcrypt (algoritma password_hash PHP).

e. Sistem menggunakan prepared statements untuk mencegah SQL Injection.

f. Sistem melakukan sanitasi input untuk mencegah XSS attacks.

### 1.7 Modul Database Management

a. Sistem menyediakan wizard setup database (`setup.php`) untuk instalasi pertama kali.

b. Sistem menyediakan tool reset database (`reset-database.php`) untuk reset complete database.

c. Operator dapat melakukan backup database secara manual.

d. Sistem mencatat log backup dalam tabel `backup_log`.

### 1.8 Modul Pengaturan Sistem

a. Sistem memiliki tabel `settings` untuk menyimpan konfigurasi:
   - Nama Sekolah
   - Alamat Sekolah
   - Telepon Sekolah
   - Email Sekolah
   - Tahun Ajaran Aktif
   - Session Timeout
   - Max File Size Upload
   - Allowed File Types

b. Operator dapat mengubah pengaturan sistem melalui halaman settings.

c. Semua pengguna dapat mengubah profile mereka (nama lengkap, email, no HP).

d. Pengguna dapat mengubah password mereka sendiri dengan validasi password lama.

---

## 2. SKENARIO USE CASE

### 2.1 Login ke Sistem

**Aktor**: Semua Pengguna (Operator, Bendahara, Kepala Sekolah, Yayasan)

| Aksi Aktor | Reaksi Sistem |
|------------|---------------|
| **Skenario Normal** | |
| 1. Mengakses URL `http://localhost/keuangan/` | 2. Menampilkan halaman login dengan form username dan password |
| 3. Memasukkan username dan password yang valid | |
| 4. Menekan tombol "Login" | 5. Melakukan validasi kredensial dengan database |
| | 6. Memeriksa status user (harus aktif) |
| | 7. Memverifikasi password menggunakan `password_verify()` |
| | 8. Membuat session baru dengan data user |
| | 9. Mencatat aktivitas LOGIN ke audit_log |
| | 10. Mengarahkan user ke halaman dashboard.php |
| **Skenario Alternatif 1: Username/Password Salah** | |
| 1. Memasukkan username atau password yang salah | |
| 2. Menekan tombol "Login" | 3. Melakukan validasi dan menemukan kredensial tidak cocok |
| | 4. Menampilkan pesan error "Username atau password salah" |
| | 5. Tetap di halaman login |
| **Skenario Alternatif 2: User Nonaktif** | |
| 1. Memasukkan username user yang statusnya nonaktif | |
| 2. Menekan tombol "Login" | 3. Menemukan user di database tetapi status = 'nonaktif' |
| | 4. Menolak login |
| | 5. Menampilkan pesan error "Akun tidak aktif" |
| **Skenario Alternatif 3: Field Kosong** | |
| 1. Menekan tombol "Login" tanpa mengisi form | 2. Melakukan validasi client-side |
| | 3. Menampilkan pesan error "Username dan password harus diisi" |

---

### 2.2 Kelola Data Kegiatan

**Aktor**: Operator, Bendahara (view only)

| Aksi Aktor | Reaksi Sistem |
|------------|---------------|
| **Skenario Normal: Tambah Kegiatan** | |
| 1. Memilih menu "Master Data" | 2. Menampilkan halaman master data dengan tab Kegiatan dan Kategori Biaya |
| 3. Berada di tab "Kegiatan", menekan tombol "Tambah Kegiatan Baru" | 4. Menampilkan modal/form dengan field: |
| | - Nama Kegiatan (required) |
| | - Deskripsi |
| | - Periode (contoh: 2024/2025) |
| | - Tahun Ajaran |
| | - Target Anggaran |
| | - Status (aktif/nonaktif) |
| 5. Mengisi form dengan data yang valid dan unik | |
| 6. Menekan tombol "Simpan" | 7. Mengirim data ke API `/api/kegiatan.php` method POST |
| | 8. API melakukan validasi: |
| | - Nama kegiatan tidak boleh kosong |
| | - Cek permission user (harus create_master_data) |
| | 9. Menyimpan data ke tabel `kegiatan` |
| | 10. Mencatat aktivitas ke audit_log dengan action='CREATE' |
| | 11. Mengirim response JSON success |
| | 12. Menutup modal dan refresh tabel kegiatan |
| | 13. Menampilkan notifikasi sukses "Kegiatan berhasil ditambahkan" |
| **Skenario Alternatif 1: Data Tidak Valid** | |
| 1. Mengisi form dengan nama kegiatan kosong | |
| 2. Menekan tombol "Simpan" | 3. Melakukan validasi dan menemukan field required kosong |
| | 4. Mengirim response error 400 |
| | 5. Menampilkan pesan error "Nama kegiatan harus diisi" |
| **Skenario Alternatif 2: User Tidak Punya Akses** | |
| 1. User dengan role "Kepala Sekolah" mencoba tambah kegiatan | |
| 2. Menekan tombol "Simpan" (jika bisa akses form) | 3. API memeriksa permission `create_master_data` |
| | 4. Menemukan user tidak punya permission |
| | 5. Mengirim response error 403 Forbidden |
| | 6. Menampilkan pesan "Tidak memiliki akses" |

---

### 2.3 Kelola Kategori Biaya

**Aktor**: Operator

| Aksi Aktor | Reaksi Sistem |
|------------|---------------|
| **Skenario Normal: Tambah Kategori Biaya** | |
| 1. Memilih menu "Master Data" | 2. Menampilkan halaman master data |
| 3. Klik tab "Kategori Biaya", menekan tombol "Tambah Kategori" | 4. Menampilkan modal form dengan field: |
| | - Nama Kategori (required) |
| | - Klasifikasi (required: langsung/tidak_langsung) |
| | - Deskripsi |
| | - Status (aktif/nonaktif) |
| 5. Mengisi form dengan data valid | |
| 6. Memilih klasifikasi "langsung" atau "tidak_langsung" | |
| 7. Menekan tombol "Simpan" | 8. Mengirim data ke `/api/kategori_biaya.php` method POST |
| | 9. API melakukan validasi: |
| | - Nama kategori dan klasifikasi harus diisi |
| | - Klasifikasi harus 'langsung' atau 'tidak_langsung' |
| | - User harus punya permission create_master_data |
| | 10. Menyimpan data ke tabel `kategori_biaya` |
| | 11. Mencatat ke audit_log |
| | 12. Mengirim response success |
| | 13. Refresh tabel dan tampilkan notifikasi sukses |
| **Skenario Alternatif: Klasifikasi Tidak Valid** | |
| 1. Mengisi form dengan klasifikasi selain langsung/tidak_langsung | |
| 2. Menekan tombol "Simpan" | 3. API melakukan validasi |
| | 4. Menemukan klasifikasi tidak valid |
| | 5. Mengirim response error 400 |
| | 6. Menampilkan pesan "Klasifikasi tidak valid" |

---

### 2.4 Kelola Pemasukan

**Aktor**: Bendahara, Operator

| Aksi Aktor | Reaksi Sistem |
|------------|---------------|
| **Skenario Normal: Tambah Pemasukan** | |
| 1. Memilih menu "Transaksi" | 2. Menampilkan halaman transaksi dengan tab Pemasukan dan Pengeluaran |
| 3. Berada di tab "Pemasukan", menekan tombol "Tambah Pemasukan" | 4. Menampilkan form dengan field: |
| | - Kegiatan (dropdown, required) |
| | - Tanggal (date picker, required) |
| | - Sumber Dana (default: "Swadaya Orangtua") |
| | - Jumlah (number, required) |
| | - Keterangan (textarea) |
| | - Upload Bukti Transfer (optional, max 2MB) |
| 5. Memilih kegiatan dari dropdown yang diisi dari API | |
| 6. Mengisi tanggal, jumlah, dan keterangan | |
| 7. Upload file bukti transfer (opsional) | 8. Memvalidasi file: |
| | - Ukuran max 2MB |
| | - Tipe file: jpg, jpeg, png, pdf |
| 9. Menekan tombol "Simpan" | 10. Mengirim data ke `/api/pemasukan.php` method POST |
| | 11. API melakukan validasi: |
| | - Kegiatan, tanggal, jumlah harus diisi |
| | - Jumlah harus angka positif |
| | - User harus punya permission create_transactions |
| | 12. Upload file ke folder `/uploads/` dengan nama unik |
| | 13. Menyimpan data ke tabel `pemasukan` dengan user_id dari session |
| | 14. Trigger `tr_pemasukan_after_insert` otomatis mencatat ke audit_log |
| | 15. Mengirim response success |
| | 16. Refresh tabel transaksi |
| | 17. Menampilkan notifikasi "Data pemasukan berhasil disimpan" |
| **Skenario Alternatif 1: Kegiatan Tidak Dipilih** | |
| 1. Mengisi form tetapi tidak memilih kegiatan | |
| 2. Menekan tombol "Simpan" | 3. Melakukan validasi client-side |
| | 4. Menemukan field kegiatan kosong |
| | 5. Menampilkan pesan error "Kegiatan wajib dipilih" |
| | 6. Form tidak disubmit |
| **Skenario Alternatif 2: File Upload Melebihi Ukuran** | |
| 1. Upload file dengan ukuran > 2MB | 2. Melakukan validasi ukuran file |
| | 3. Menolak upload |
| | 4. Menampilkan pesan error "Ukuran file maksimal 2MB" |
| **Skenario Alternatif 3: Format File Tidak Valid** | |
| 1. Upload file dengan format .exe atau .zip | 2. Memvalidasi ekstensi file |
| | 3. Menemukan format tidak termasuk allowed types |
| | 4. Menolak upload |
| | 5. Menampilkan pesan error "Format file tidak diizinkan. Gunakan jpg, png, atau pdf" |

---

### 2.5 Kelola Pengeluaran

**Aktor**: Bendahara, Operator

| Aksi Aktor | Reaksi Sistem |
|------------|---------------|
| **Skenario Normal: Tambah Pengeluaran** | |
| 1. Memilih menu "Transaksi", tab "Pengeluaran" | 2. Menampilkan halaman transaksi pengeluaran |
| 3. Menekan tombol "Tambah Pengeluaran" | 4. Menampilkan form dengan field: |
| | - Kegiatan (dropdown, required) |
| | - Tanggal (date picker, required) |
| | - Kategori Biaya (dropdown, required) |
| | - Klasifikasi (auto-filled dari kategori) |
| | - Jumlah (number, required) |
| | - Keterangan (textarea) |
| | - Upload Bukti Nota (optional, max 2MB) |
| 5. Memilih kegiatan dan kategori biaya | 6. Sistem otomatis mengisi field klasifikasi berdasarkan kategori yang dipilih |
| 7. Mengisi jumlah dan keterangan | |
| 8. Upload file bukti nota (opsional) | 9. Memvalidasi file (ukuran dan format) |
| 10. Menekan tombol "Simpan" | 11. Mengirim data ke `/api/pengeluaran.php` method POST |
| | 12. API melakukan validasi: |
| | - Kegiatan, kategori, tanggal, jumlah harus diisi |
| | - Klasifikasi harus sesuai dengan kategori |
| | - User harus punya permission create_transactions |
| | 13. Upload file ke `/uploads/` |
| | 14. Menyimpan data ke tabel `pengeluaran` |
| | 15. Trigger `tr_pengeluaran_after_insert` mencatat ke audit_log |
| | 16. Mengirim response success |
| | 17. Refresh tabel dan tampilkan notifikasi sukses |
| **Skenario Alternatif: Jumlah Diisi Dengan Huruf** | |
| 1. Mengisi field jumlah dengan huruf "seribu" | 2. Validasi client-side (input type="number") mencegah input huruf |
| | 3. Jika lolos, validasi server-side akan menolak |
| | 4. Menampilkan pesan error "Jumlah harus berupa angka" |

---

### 2.6 Lihat Dashboard

**Aktor**: Semua Pengguna (setelah login)

| Aksi Aktor | Reaksi Sistem |
|------------|---------------|
| **Skenario Normal** | |
| 1. Berhasil login dengan credentials yang valid | 2. Sistem membuat session |
| | 3. Redirect ke `/dashboard.php` |
| | 4. Dashboard melakukan request ke database untuk mengambil: |
| | - Total kegiatan aktif dari tabel `kegiatan` |
| | - Total pemasukan dari tabel `pemasukan` |
| | - Total pengeluaran dari tabel `pengeluaran` |
| | - Total biaya langsung dan tidak langsung |
| | - Saldo (pemasukan - pengeluaran) |
| | - Persentase efisiensi |
| | 5. Mengambil data dari view `v_summary_kegiatan` (max 5 kegiatan terakhir) |
| | 6. Mengambil data dari view `v_laporan_pemasukan` (5 transaksi terakhir) |
| | 7. Mengambil data dari view `v_laporan_pengeluaran` (5 transaksi terakhir) |
| | 8. Menampilkan dashboard dengan 4 stat cards: |
| | - Total Pemasukan (hijau) |
| | - Total Pengeluaran (merah) |
| | - Saldo (biru) |
| | - Kegiatan Aktif (kuning) |
| | 9. Menampilkan tabel ringkasan kegiatan |
| | 10. Menampilkan 2 tabel transaksi terbaru (pemasukan & pengeluaran) |
| 2. Update session `last_activity` dengan timestamp saat ini | 3. Menyimpan timestamp ke session |
| **Skenario Alternatif: Belum Ada Data** | |
| 1. Login pada sistem yang baru diinstall tanpa data transaksi | 2. Redirect ke dashboard |
| | 3. Query database menghasilkan nilai 0 atau empty |
| | 4. Menampilkan stat cards dengan nilai 0 |
| | 5. Menampilkan pesan "Belum ada data transaksi" pada tabel |
| **Skenario Alternatif: Session Timeout** | |
| 1. User sudah login tetapi idle selama > 30 menit | 2. User membuka/refresh halaman dashboard |
| | 3. Middleware auth memeriksa `last_activity` |
| | 4. Menghitung elapsed time = current_time - last_activity |
| | 5. Menemukan elapsed > SESSION_TIMEOUT (1800 detik) |
| | 6. Memanggil method `logout()` |
| | 7. Menghapus session |
| | 8. Redirect ke `/index.php?timeout=1` |
| | 9. Menampilkan pesan "Sesi Anda telah berakhir. Silakan login kembali" |

---

### 2.7 Generate Laporan Keuangan

**Aktor**: Bendahara, Kepala Sekolah, Yayasan

| Aksi Aktor | Reaksi Sistem |
|------------|---------------|
| **Skenario Normal** | |
| 1. Memilih menu "Laporan" | 2. Menampilkan halaman laporan dengan form filter: |
| | - Pilih Kegiatan (dropdown) |
| | - Tanggal Mulai (date picker) |
| | - Tanggal Akhir (date picker) |
| | - Tombol "Generate Laporan" |
| 3. Memilih kegiatan dan periode tanggal | |
| 4. Menekan tombol "Generate Laporan" | 5. Melakukan validasi: |
| | - Kegiatan harus dipilih |
| | - Tanggal mulai dan akhir harus diisi |
| | - Tanggal akhir >= tanggal mulai |
| | 6. Memanggil stored procedure: |
| | `CALL sp_generate_laporan_kegiatan(kegiatan_id, start_date, end_date)` |
| | 7. Stored procedure mengambil data: |
| | - Header laporan (nama sekolah, kegiatan, periode) |
| | - Total dan detail pemasukan |
| | - Detail biaya langsung per kategori |
| | - Total biaya langsung |
| | - Detail biaya tidak langsung per kategori |
| | - Total biaya tidak langsung |
| | - Total pengeluaran keseluruhan |
| | - Saldo akhir |
| | 8. Memformat data menjadi laporan terstruktur |
| | 9. Menampilkan laporan di layar dengan struktur: |
| | |
| | **LAPORAN KEUANGAN KEGIATAN** |
| | SMP Asy Syarifiyah Tarogong |
| | Kegiatan: [Nama Kegiatan] |
| | Periode: [DD/MM/YYYY - DD/MM/YYYY] |
| | |
| | **A. PEMASUKAN** |
| | - Swadaya Orangtua: Rp XXX |
| | Total Pemasukan: Rp XXX |
| | |
| | **B. BIAYA LANGSUNG** |
| | - Konsumsi: Rp XXX |
| | - Honor Narasumber: Rp XXX |
| | - ... |
| | Total Biaya Langsung: Rp XXX |
| | |
| | **C. BIAYA TIDAK LANGSUNG** |
| | - ATK: Rp XXX |
| | - Listrik & Air: Rp XXX |
| | - ... |
| | Total Biaya Tidak Langsung: Rp XXX |
| | |
| | **D. TOTAL BIAYA (B + C)**: Rp XXX |
| | **E. SALDO (A - D)**: Rp XXX |
| | |
| | Efisiensi: XX.XX% |
| | 10. Menampilkan tombol "Export PDF" dan "Export Excel" |
| **Skenario Alternatif 1: Filter Tidak Lengkap** | |
| 1. Menekan tombol "Generate Laporan" tanpa memilih kegiatan | 2. Melakukan validasi client-side |
| | 3. Menemukan field required kosong |
| | 4. Menampilkan pesan error "Silakan pilih kegiatan dan periode terlebih dahulu" |
| | 5. Tidak mengirim request ke server |
| **Skenario Alternatif 2: Tidak Ada Data** | |
| 1. Memilih kegiatan dan periode yang tidak memiliki transaksi | 2. Melakukan validasi |
| | 3. Mengirim request ke stored procedure |
| | 4. Stored procedure menghasilkan nilai 0 atau NULL |
| | 5. Menampilkan laporan dengan semua nilai 0 |
| | 6. Menampilkan pesan info "Tidak ada transaksi untuk periode yang dipilih" |
| **Skenario Alternatif 3: Tanggal Tidak Valid** | |
| 1. Mengisi tanggal akhir lebih kecil dari tanggal mulai | 2. Melakukan validasi tanggal |
| | 3. Menemukan tanggal akhir < tanggal mulai |
| | 4. Menampilkan pesan error "Tanggal akhir harus lebih besar atau sama dengan tanggal mulai" |

---

### 2.8 Export Laporan

**Aktor**: Bendahara, Kepala Sekolah, Yayasan

| Aksi Aktor | Reaksi Sistem |
|------------|---------------|
| **Skenario Normal: Export PDF** | |
| 1. Berada di halaman laporan yang sudah di-generate | 2. Menampilkan tombol "Export PDF" dan "Export Excel" |
| 3. Menekan tombol "Export PDF" | 4. Mengirim request ke `/api/export.php?format=pdf` dengan parameter kegiatan dan periode |
| | 5. Server mengambil data laporan dari database |
| | 6. Menggunakan library PDF (contoh: TCPDF, FPDF, atau DomPDF) |
| | 7. Generate PDF dengan format yang sama seperti tampilan web |
| | 8. Menambahkan header dan footer |
| | 9. Set HTTP headers untuk download: |
| | - Content-Type: application/pdf |
| | - Content-Disposition: attachment |
| | 10. Mengirim file PDF ke browser |
| | 11. Browser memulai proses download |
| **Skenario Normal: Export Excel** | |
| 1. Menekan tombol "Export Excel" | 2. Mengirim request ke `/api/export.php?format=excel` |
| | 3. Server mengambil data laporan |
| | 4. Menggunakan library Excel (contoh: PHPSpreadsheet) |
| | 5. Membuat worksheet dengan struktur laporan |
| | 6. Memformat cells (bold untuk header, number format untuk currency) |
| | 7. Generate file Excel (.xlsx) |
| | 8. Set HTTP headers untuk download |
| | 9. Mengirim file ke browser |
| | 10. Browser memulai download |
| **Skenario Alternatif: Error saat Generate File** | |
| 1. Menekan tombol "Export PDF" | 2. Mencoba generate file |
| | 3. Terjadi error (contoh: library tidak terinstall, memory limit) |
| | 4. Catch exception |
| | 5. Mencatat error ke log |
| | 6. Mengirim response error 500 |
| | 7. Menampilkan notifikasi "Gagal membuat file. Silakan coba lagi atau hubungi administrator" |

---

### 2.9 Kelola Akun Pengguna

**Aktor**: Operator Sistem

| Aksi Aktor | Reaksi Sistem |
|------------|---------------|
| **Skenario Normal: Tambah Akun** | |
| 1. Memilih menu "Pengaturan" > "Manajemen Pengguna" | 2. Menampilkan halaman dengan tabel daftar user dan tombol "Tambah Pengguna Baru" |
| 3. Menekan tombol "Tambah Pengguna Baru" | 4. Menampilkan modal form dengan field: |
| | - Username (required, unique) |
| | - Password (required, min 8 karakter) |
| | - Konfirmasi Password (required, harus sama) |
| | - Nama Lengkap (required) |
| | - Role (required, dropdown: operator/bendahara/kepala_sekolah/yayasan) |
| | - Email |
| | - No HP |
| | - Status (aktif/nonaktif) |
| 5. Mengisi semua field dengan data valid | |
| 6. Menekan tombol "Simpan" | 7. Mengirim data ke `/api/users.php` method POST |
| | 8. API melakukan validasi: |
| | - Semua field required harus diisi |
| | - Username belum terdaftar di database |
| | - Password min 8 karakter |
| | - Password == Konfirmasi Password |
| | - Email format valid (jika diisi) |
| | - User yang request harus punya permission manage_users |
| | 9. Hash password menggunakan `password_hash($password, PASSWORD_DEFAULT)` |
| | 10. Insert data ke tabel `users` |
| | 11. Mencatat ke audit_log dengan action='CREATE_USER' |
| | 12. Mengirim response success |
| | 13. Refresh tabel user |
| | 14. Menampilkan notifikasi "Akun pengguna berhasil dibuat" |
| **Skenario Alternatif 1: Username Sudah Ada** | |
| 1. Mengisi form dengan username yang sudah terdaftar | |
| 2. Menekan tombol "Simpan" | 3. API melakukan validasi |
| | 4. Query ke database: `SELECT COUNT(*) FROM users WHERE username = ?` |
| | 5. Menemukan username sudah ada (count > 0) |
| | 6. Mengirim response error 400 |
| | 7. Menampilkan pesan error "Username tidak tersedia atau sudah digunakan" |
| **Skenario Alternatif 2: Password Tidak Cocok** | |
| 1. Mengisi password dan konfirmasi password dengan nilai berbeda | |
| 2. Menekan tombol "Simpan" | 3. Melakukan validasi client-side |
| | 4. Menemukan password !== konfirmasi password |
| | 5. Menampilkan pesan error "Password dan konfirmasi password tidak cocok" |
| | 6. Form tidak disubmit |
| **Skenario Normal: Edit Akun** | |
| 1. Memilih user dari tabel, klik tombol "Edit" | 2. Menampilkan modal form terisi dengan data user saat ini |
| | 3. Field password dikosongkan (tidak menampilkan password asli) |
| 3. Mengubah data yang ingin diubah (misal: nama, email, role) | |
| 4. Menekan tombol "Update" | 5. Mengirim data ke `/api/users.php` method PUT |
| | 6. API melakukan validasi |
| | 7. Jika password diisi, hash password baru |
| | 8. Update data ke tabel `users` |
| | 9. Mencatat ke audit_log dengan old_values dan new_values |
| | 10. Mengirim response success |
| | 11. Refresh tabel dan tampilkan notifikasi "Data pengguna berhasil diupdate" |
| **Skenario Normal: Hapus Akun** | |
| 1. Memilih user dari tabel, klik tombol "Hapus" | 2. Menampilkan dialog konfirmasi "Apakah Anda yakin ingin menghapus user ini?" |
| 3. Menekan tombol "Ya, Hapus" | 4. Mengirim request ke `/api/users.php` method DELETE |
| | 5. API memeriksa: |
| | - User tidak boleh menghapus dirinya sendiri |
| | - Cek apakah user memiliki transaksi (foreign key) |
| | 6. Jika tidak ada constraint, soft delete (set status='nonaktif') atau hard delete |
| | 7. Mencatat ke audit_log |
| | 8. Mengirim response success |
| | 9. Remove row dari tabel dan tampilkan notifikasi sukses |
| **Skenario Alternatif: Hapus User dengan Transaksi** | |
| 1. Mencoba menghapus user yang sudah pernah input transaksi | |
| 2. Menekan "Ya, Hapus" | 3. API memeriksa foreign key constraint |
| | 4. Menemukan user memiliki relasi ke tabel pemasukan/pengeluaran |
| | 5. Menolak penghapusan |
| | 6. Mengirim response error 400 |
| | 7. Menampilkan pesan "User tidak dapat dihapus karena memiliki data transaksi. Gunakan fitur nonaktifkan user." |

---

### 2.10 Backup Database

**Aktor**: Operator Sistem

| Aksi Aktor | Reaksi Sistem |
|------------|---------------|
| **Skenario Normal** | |
| 1. Memilih menu "Pengaturan" > "Backup Database" | 2. Menampilkan halaman backup dengan informasi: |
| | - Tanggal backup terakhir |
| | - Ukuran file backup terakhir |
| | - List history backup (10 terakhir) |
| | - Tombol "Backup Sekarang" |
| 3. Menekan tombol "Backup Sekarang" | 4. Menampilkan loading indicator |
| | 5. Mengirim request ke `/api/backup.php` |
| | 6. Server menjalankan perintah mysqldump: |
| | `mysqldump -u root -p keuangan_swadaya > backup_YYYYMMDD_HHMMSS.sql` |
| | 7. Mengkompress file SQL menjadi .zip |
| | 8. Menyimpan file ke folder `/backups/` |
| | 9. Mencatat informasi backup ke tabel `backup_log`: |
| | - nama_file |
| | - ukuran_file |
| | - user_id (operator yang melakukan) |
| | - created_at (timestamp) |
| | 10. Mengirim response success dengan informasi file |
| | 11. Hide loading indicator |
| | 12. Refresh list history backup |
| | 13. Menampilkan notifikasi "Proses backup data telah berhasil diselesaikan" |
| | 14. Menampilkan tombol "Download Backup" untuk file yang baru dibuat |
| **Skenario Alternatif 1: Error Disk Space** | |
| 1. Menekan tombol "Backup Sekarang" | 2. Server mencoba melakukan backup |
| | 3. Disk space tidak cukup (storage penuh) |
| | 4. Proses mysqldump gagal |
| | 5. Catch exception |
| | 6. Mencatat error ke log file |
| | 7. Mengirim response error 500 |
| | 8. Menampilkan notifikasi "Backup data gagal. Ruang penyimpanan tidak cukup. Silakan hubungi administrator" |
| **Skenario Alternatif 2: MySQL Service Tidak Running** | |
| 1. Menekan tombol "Backup Sekarang" | 2. Mencoba koneksi ke MySQL |
| | 3. Connection failed (MySQL service stopped) |
| | 4. Catch exception |
| | 5. Mencatat ke log |
| | 6. Mengirim response error |
| | 7. Menampilkan notifikasi "Backup gagal. MySQL service tidak aktif" |
| **Skenario Normal: Download Backup** | |
| 1. Memilih file backup dari history, klik tombol "Download" | 2. Mengirim request ke `/api/backup.php?action=download&file=xxx.zip` |
| | 3. Memeriksa file ada di folder `/backups/` |
| | 4. Memeriksa user punya permission backup_database |
| | 5. Set HTTP headers: |
| | - Content-Type: application/zip |
| | - Content-Disposition: attachment |
| | 6. Stream file ke browser |
| | 7. Browser memulai download |
| **Skenario Normal: Restore Backup** | |
| 1. Memilih file backup, klik tombol "Restore" | 2. Menampilkan dialog konfirmasi "PERINGATAN: Restore akan menghapus semua data saat ini. Apakah Anda yakin?" |
| 3. Mengetik "RESTORE" untuk konfirmasi, klik "Ya" | 4. Mengirim request ke `/api/backup.php?action=restore` |
| | 5. Extract file .zip |
| | 6. Drop database yang ada |
| | 7. Create database baru |
| | 8. Import file SQL: `mysql -u root -p keuangan_swadaya < backup_file.sql` |
| | 9. Mencatat aktivitas restore ke audit_log |
| | 10. Force logout semua user (destroy semua session) |
| | 11. Mengirim response success |
| | 12. Redirect user ke login page |
| | 13. Menampilkan notifikasi "Restore berhasil. Silakan login kembali" |

---

### 2.11 Logout dari Sistem

**Aktor**: Semua Pengguna

| Aksi Aktor | Reaksi Sistem |
|------------|---------------|
| **Skenario Normal** | |
| 1. Klik menu user (kanan atas dashboard) | 2. Menampilkan dropdown menu dengan opsi: |
| | - Pengaturan Profil |
| | - Logout |
| 3. Klik menu "Logout" | 4. Menampilkan konfirmasi "Apakah Anda yakin ingin keluar?" |
| 5. Klik "Ya" | 6. Menyimpan user_id dari session ke variable lokal |
| | 7. Memanggil `session_unset()` |
| | 8. Memanggil `session_destroy()` |
| | 9. Mencatat aktivitas LOGOUT ke audit_log menggunakan user_id yang disimpan |
| | 10. Redirect ke `/index.php?logout=1` |
| | 11. Menampilkan halaman login dengan notifikasi "Anda telah berhasil logout" |
| **Skenario Alternatif: Auto Logout (Session Timeout)** | |
| 1. User idle selama > 30 menit | |
| 2. User membuka atau refresh halaman apapun | 3. Middleware auth mengecek last_activity |
| | 4. Menghitung: elapsed = current_time - last_activity |
| | 5. Menemukan elapsed > SESSION_TIMEOUT (1800 detik) |
| | 6. Menyimpan user_id |
| | 7. Destroy session |
| | 8. Mencatat LOGOUT dengan keterangan 'auto-timeout' |
| | 9. Redirect ke `/index.php?timeout=1` |
| | 10. Menampilkan pesan "Sesi Anda telah berakhir. Silakan login kembali" |

---

### 2.12 Ubah Password

**Aktor**: Semua Pengguna

| Aksi Aktor | Reaksi Sistem |
|------------|---------------|
| **Skenario Normal** | |
| 1. Klik menu user > "Pengaturan Profil" | 2. Menampilkan halaman profile dengan tab: |
| | - Informasi Profil |
| | - Ubah Password |
| 3. Klik tab "Ubah Password" | 4. Menampilkan form dengan field: |
| | - Password Lama (required) |
| | - Password Baru (required, min 8 karakter) |
| | - Konfirmasi Password Baru (required) |
| 5. Mengisi semua field dengan benar | |
| 6. Menekan tombol "Ubah Password" | 7. Mengirim data ke `/api/users.php?action=change_password` method POST |
| | 8. API melakukan validasi: |
| | - Semua field harus diisi |
| | - Password baru min 8 karakter |
| | - Password baru == Konfirmasi |
| | 9. Mengambil password hash dari database untuk user saat ini |
| | 10. Verify password lama: `password_verify($old_password, $hash_from_db)` |
| | 11. Jika cocok, hash password baru: `password_hash($new_password, PASSWORD_DEFAULT)` |
| | 12. Update field password di tabel `users` |
| | 13. Mencatat ke audit_log dengan action='CHANGE_PASSWORD' |
| | 14. Mengirim response success |
| | 15. Menampilkan notifikasi "Password berhasil diubah" |
| | 16. Clear form |
| **Skenario Alternatif 1: Password Lama Salah** | |
| 1. Mengisi password lama dengan nilai yang salah | |
| 2. Menekan tombol "Ubah Password" | 3. API melakukan validasi |
| | 4. Password_verify() menghasilkan false |
| | 5. Mengirim response error 400 |
| | 6. Menampilkan pesan error "Password lama salah" |
| **Skenario Alternatif 2: Password Baru Terlalu Pendek** | |
| 1. Mengisi password baru dengan 5 karakter | |
| 2. Menekan tombol "Ubah Password" | 3. Melakukan validasi |
| | 4. Menemukan panjang password < 8 |
| | 5. Mengirim response error |
| | 6. Menampilkan pesan "Password minimal 8 karakter" |

---

### 2.13 Lihat Audit Log

**Aktor**: Operator, Kepala Sekolah, Yayasan

| Aksi Aktor | Reaksi Sistem |
|------------|---------------|
| **Skenario Normal** | |
| 1. Memilih menu "Pengaturan" > "Audit Log" | 2. Memeriksa permission user (harus punya view_audit_log) |
| | 3. Menampilkan halaman audit log dengan: |
| | - Filter: Tanggal, User, Action, Table |
| | - Tabel dengan kolom: |
| | - Tanggal & Waktu |
| | - User |
| | - Aksi (LOGIN, LOGOUT, INSERT, UPDATE, DELETE) |
| | - Tabel |
| | - Record ID |
| | - Detail (tombol untuk lihat old/new values) |
| | - IP Address |
| | - Pagination (10 per halaman) |
| 3. Memilih filter tanggal minggu ini | |
| 4. Menekan tombol "Filter" | 5. Mengirim request ke `/api/audit_log.php?start_date=xxx&end_date=xxx` |
| | 6. Query database: |
| | ```sql |
| | SELECT al.*, u.nama_lengkap, u.role |
| | FROM audit_log al |
| | JOIN users u ON al.user_id = u.id |
| | WHERE al.created_at BETWEEN ? AND ? |
| | ORDER BY al.created_at DESC |
| | LIMIT 10 OFFSET 0 |
| | ``` |
| | 7. Mengirim response dengan data audit log |
| | 8. Menampilkan data dalam tabel |
| **Skenario: Lihat Detail Audit** | |
| 1. Klik tombol "Detail" pada row audit log tertentu | 2. Menampilkan modal dengan informasi lengkap: |
| | - User: [Nama User] ([Role]) |
| | - Aksi: [INSERT/UPDATE/DELETE] |
| | - Tabel: [nama_tabel] |
| | - Record ID: [id] |
| | - Waktu: [DD/MM/YYYY HH:MM:SS] |
| | - IP Address: [xxx.xxx.xxx.xxx] |
| | - User Agent: [browser info] |
| | - Old Values: [JSON formatted] |
| | - New Values: [JSON formatted] |

---

## 3. MATRIKS PERMISSION BERDASARKAN ROLE

| Fungsionalitas | Operator | Bendahara | Kepala Sekolah | Yayasan |
|----------------|----------|-----------|----------------|---------|
| View Dashboard | ✅ | ✅ | ✅ | ✅ |
| View Master Data | ✅ | ✅ | ✅ | ✅ |
| Create Master Data | ✅ | ❌ | ❌ | ❌ |
| Edit Master Data | ✅ | ❌ | ❌ | ❌ |
| Delete Master Data | ✅ | ❌ | ❌ | ❌ |
| View Transactions | ✅ | ✅ | ✅ | ✅ |
| Create Transactions | ✅ | ✅ | ❌ | ❌ |
| Edit Transactions | ✅ | ✅ | ❌ | ❌ |
| Delete Transactions | ✅ | ❌ | ❌ | ❌ |
| View Reports | ✅ | ✅ | ✅ | ✅ |
| Export Reports | ✅ | ✅ | ✅ | ✅ |
| View Settings | ✅ | ❌ | ❌ | ❌ |
| Edit Settings | ✅ | ❌ | ❌ | ❌ |
| Manage Users | ✅ | ❌ | ❌ | ❌ |
| Backup Database | ✅ | ❌ | ❌ | ❌ |
| View Audit Log | ✅ | ❌ | ✅ | ✅ |
| Change Own Password | ✅ | ✅ | ✅ | ✅ |
| Edit Own Profile | ✅ | ✅ | ✅ | ✅ |

---

## 4. STATUS IMPLEMENTASI

### ✅ Sudah Diimplementasikan:

1. Login & Authentication (index.php)
2. Dashboard dengan statistik real-time (dashboard.php)
3. Session Management dengan auto-timeout
4. Audit Logging dengan triggers
5. API Kegiatan (CRUD) - /api/kegiatan.php
6. API Kategori Biaya (CRUD) - /api/kategori_biaya.php
7. API Dashboard - /api/dashboard.php
8. Role-Based Access Control (RBAC)
9. Database Setup Wizard (setup.php)
10. Database Reset Tool (reset-database.php)
11. Logout functionality
12. Password hashing dengan bcrypt
13. SQL Injection protection (prepared statements)
14. XSS protection (input sanitization)

### ⏳ Perlu Diimplementasikan:

1. Master Data Management UI (master-data.php)
2. Transactions Management UI (transactions.php)
3. Reports Generation UI (reports.php)
4. Settings & Profile Management UI (settings.php)
5. API Pemasukan (CRUD) - /api/pemasukan.php
6. API Pengeluaran (CRUD) - /api/pengeluaran.php
7. API Users Management - /api/users.php
8. API Export Reports - /api/export.php (PDF & Excel)
9. API Backup/Restore - /api/backup.php
10. API Audit Log - /api/audit_log.php
11. File Upload handling untuk bukti transfer/nota
12. Stored Procedure implementation untuk generate laporan
13. User Management UI
14. Backup/Restore UI

---

**Dokumen ini menjelaskan kebutuhan fungsionalitas dan skenario use case lengkap untuk Sistem Laporan Keuangan Swadaya Orangtua Siswa SMP Asy Syarifiyah Tarogong.**

**Version**: 1.0.1
**Last Updated**: November 10, 2025
**Status**: Implementation in Progress
