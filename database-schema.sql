-- Database Schema for Sistem Laporan Keuangan Swadaya Orangtua Siswa
-- SMP Asy Syarifiyah Tarogong
-- Created: November 2025

-- Create database
CREATE DATABASE IF NOT EXISTS keuangan_swadaya;
USE keuangan_swadaya;

-- Tabel: users (Pengguna Sistem)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    role ENUM('operator', 'bendahara', 'kepala_sekolah', 'yayasan') NOT NULL,
    email VARCHAR(100),
    no_hp VARCHAR(20),
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: kegiatan (Master Data Kegiatan)
CREATE TABLE kegiatan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_kegiatan VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    periode VARCHAR(20), -- contoh: 2024/2025
    tahun_ajaran VARCHAR(20),
    target_anggaran DECIMAL(15,2) DEFAULT 0,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_nama_kegiatan (nama_kegiatan),
    INDEX idx_periode (periode),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: kategori_biaya (Master Kategori Biaya)
CREATE TABLE kategori_biaya (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_kategori VARCHAR(100) NOT NULL,
    klasifikasi ENUM('langsung', 'tidak_langsung') NOT NULL,
    deskripsi TEXT,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_klasifikasi (klasifikasi),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: pemasukan (Transaksi Pemasukan)
CREATE TABLE pemasukan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kegiatan_id INT NOT NULL,
    tanggal DATE NOT NULL,
    sumber_dana VARCHAR(100) DEFAULT 'Swadaya Orangtua',
    jumlah DECIMAL(15,2) NOT NULL,
    keterangan TEXT,
    bukti_transfer VARCHAR(255), -- path file upload
    user_id INT NOT NULL, -- user yang input
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_kegiatan_id (kegiatan_id),
    INDEX idx_tanggal (tanggal),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: pengeluaran (Transaksi Pengeluaran)
CREATE TABLE pengeluaran (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kegiatan_id INT NOT NULL,
    kategori_biaya_id INT NOT NULL,
    tanggal DATE NOT NULL,
    klasifikasi ENUM('langsung', 'tidak_langsung') NOT NULL,
    jumlah DECIMAL(15,2) NOT NULL,
    keterangan TEXT,
    bukti_nota VARCHAR(255), -- path file upload
    user_id INT NOT NULL, -- user yang input
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (kategori_biaya_id) REFERENCES kategori_biaya(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_kegiatan_id (kegiatan_id),
    INDEX idx_kategori_biaya_id (kategori_biaya_id),
    INDEX idx_klasifikasi (klasifikasi),
    INDEX idx_tanggal (tanggal),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: audit_log (Log Aktivitas)
CREATE TABLE audit_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: backup_log (Log Backup Database)
CREATE TABLE backup_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_file VARCHAR(255) NOT NULL,
    ukuran_file VARCHAR(20),
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: settings (Pengaturan Sistem)
CREATE TABLE settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT INTO settings (setting_key, setting_value, description) VALUES
('nama_sekolah', 'SMP Asy Syarifiyah Tarogong', 'Nama sekolah untuk laporan'),
('alamat_sekolah', 'Jl. Tarogong No. 123', 'Alamat sekolah'),
('telepon_sekolah', '0260-123456', 'Nomor telepon sekolah'),
('email_sekolah', 'info@asy-syarifiyah.sch.id', 'Email sekolah'),
('tahun_ajaran_aktif', '2024/2025', 'Tahun ajaran yang aktif'),
('session_timeout', '1800', 'Session timeout dalam detik (30 menit)'),
('max_file_size', '2097152', 'Maksimal ukuran file upload (2MB)'),
('allowed_file_types', 'jpg,jpeg,png,pdf', 'Tipe file yang diizinkan untuk upload');

-- Create views untuk laporan
-- View: v_laporan_pemasukan
CREATE VIEW v_laporan_pemasukan AS
SELECT 
    p.id,
    p.tanggal,
    p.kegiatan_id,
    k.nama_kegiatan,
    p.sumber_dana,
    p.jumlah,
    p.keterangan,
    p.bukti_transfer,
    u.nama_lengkap AS input_by,
    p.created_at
FROM pemasukan p
JOIN kegiatan k ON p.kegiatan_id = k.id
JOIN users u ON p.user_id = u.id;

-- View: v_laporan_pengeluaran
CREATE VIEW v_laporan_pengeluaran AS
SELECT 
    p.id,
    p.tanggal,
    p.kegiatan_id,
    k.nama_kegiatan,
    p.kategori_biaya_id,
    kb.nama_kategori,
    kb.klasifikasi,
    p.klasifikasi AS klasifikasi_pengeluaran,
    p.jumlah,
    p.keterangan,
    p.bukti_nota,
    u.nama_lengkap AS input_by,
    p.created_at
FROM pengeluaran p
JOIN kegiatan k ON p.kegiatan_id = k.id
JOIN kategori_biaya kb ON p.kategori_biaya_id = kb.id
JOIN users u ON p.user_id = u.id;

-- View: v_summary_kegiatan
CREATE VIEW v_summary_kegiatan AS
SELECT 
    k.id,
    k.nama_kegiatan,
    k.periode,
    k.tahun_ajaran,
    COALESCE(SUM(p.jumlah), 0) AS total_pemasukan,
    COALESCE(SUM(CASE WHEN pg.klasifikasi = 'langsung' THEN pg.jumlah ELSE 0 END), 0) AS total_biaya_langsung,
    COALESCE(SUM(CASE WHEN pg.klasifikasi = 'tidak_langsung' THEN pg.jumlah ELSE 0 END), 0) AS total_biaya_tidak_langsung,
    COALESCE(SUM(pg.jumlah), 0) AS total_pengeluaran,
    COALESCE(SUM(p.jumlah), 0) - COALESCE(SUM(pg.jumlah), 0) AS saldo,
    CASE 
        WHEN COALESCE(SUM(p.jumlah), 0) > 0 
        THEN ROUND((COALESCE(SUM(pg.jumlah), 0) / SUM(p.jumlah) * 100), 2)
        ELSE 0 
    END AS efisiensi_persen
FROM kegiatan k
LEFT JOIN pemasukan p ON k.id = p.kegiatan_id
LEFT JOIN pengeluaran pg ON k.id = pg.kegiatan_id
WHERE k.status = 'aktif'
GROUP BY k.id, k.nama_kegiatan, k.periode, k.tahun_ajaran;

-- Stored procedures untuk laporan
-- Procedure: sp_generate_laporan_kegiatan
DELIMITER //
CREATE PROCEDURE sp_generate_laporan_kegiatan(
    IN p_kegiatan_id INT,
    IN p_start_date DATE,
    IN p_end_date DATE
)
BEGIN
    -- Header laporan
    SELECT 
        s.setting_value AS nama_sekolah,
        s2.setting_value AS alamat_sekolah,
        k.nama_kegiatan,
        k.periode,
        k.tahun_ajaran,
        p_start_date AS tanggal_awal,
        p_end_date AS tanggal_akhir,
        NOW() AS tanggal_generate
    FROM settings s, settings s2, kegiatan k
    WHERE s.setting_key = 'nama_sekolah'
    AND s2.setting_key = 'alamat_sekolah'
    AND k.id = p_kegiatan_id;
    
    -- Pemasukan
    SELECT 
        'PEMASUKAN' AS section,
        NULL AS kategori,
        NULL AS klasifikasi,
        SUM(jumlah) AS total
    FROM pemasukan
    WHERE kegiatan_id = p_kegiatan_id
    AND tanggal BETWEEN p_start_date AND p_end_date
    
    UNION ALL
    
    SELECT 
        'DETAIL_PEMASUKAN' AS section,
        sumber_dana AS kategori,
        NULL AS klasifikasi,
        jumlah AS total
    FROM pemasukan
    WHERE kegiatan_id = p_kegiatan_id
    AND tanggal BETWEEN p_start_date AND p_end_date
    ORDER BY section, kategori;
    
    -- Pengeluaran - Biaya Langsung
    SELECT 
        'BIAYA_LANGSUNG' AS section,
        kb.nama_kategori AS kategori,
        'langsung' AS klasifikasi,
        SUM(p.jumlah) AS total
    FROM pengeluaran p
    JOIN kategori_biaya kb ON p.kategori_biaya_id = kb.id
    WHERE p.kegiatan_id = p_kegiatan_id
    AND p.tanggal BETWEEN p_start_date AND p_end_date
    AND p.klasifikasi = 'langsung'
    GROUP BY kb.nama_kategori
    
    UNION ALL
    
    SELECT 
        'TOTAL_BIAYA_LANGSUNG' AS section,
        NULL AS kategori,
        'langsung' AS klasifikasi,
        SUM(jumlah) AS total
    FROM pengeluaran
    WHERE kegiatan_id = p_kegiatan_id
    AND tanggal BETWEEN p_start_date AND p_end_date
    AND klasifikasi = 'langsung';
    
    -- Pengeluaran - Biaya Tidak Langsung
    SELECT 
        'BIAYA_TIDAK_LANGSUNG' AS section,
        kb.nama_kategori AS kategori,
        'tidak_langsung' AS klasifikasi,
        SUM(p.jumlah) AS total
    FROM pengeluaran p
    JOIN kategori_biaya kb ON p.kategori_biaya_id = kb.id
    WHERE p.kegiatan_id = p_kegiatan_id
    AND p.tanggal BETWEEN p_start_date AND p_end_date
    AND p.klasifikasi = 'tidak_langsung'
    GROUP BY kb.nama_kategori
    
    UNION ALL
    
    SELECT 
        'TOTAL_BIAYA_TIDAK_LANGSUNG' AS section,
        NULL AS kategori,
        'tidak_langsung' AS klasifikasi,
        SUM(jumlah) AS total
    FROM pengeluaran
    WHERE kegiatan_id = p_kegiatan_id
    AND tanggal BETWEEN p_start_date AND p_end_date
    AND klasifikasi = 'tidak_langsung';
    
    -- Total dan Saldo
    SELECT 
        'TOTAL_PENGELUARAN' AS section,
        NULL AS kategori,
        NULL AS klasifikasi,
        COALESCE(total_pengeluaran, 0) AS total
    FROM v_summary_kegiatan
    WHERE id = p_kegiatan_id
    
    UNION ALL
    
    SELECT 
        'SALDO' AS section,
        NULL AS kategori,
        NULL AS klasifikasi,
        COALESCE(saldo, 0) AS total
    FROM v_summary_kegiatan
    WHERE id = p_kegiatan_id;
END//
DELIMITER ;

-- Insert sample data
-- Users (password: admin123 untuk semua user, sudah di-hash)
INSERT INTO users (username, password, nama_lengkap, role, email, no_hp, status) VALUES
('operator', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin Sistem', 'operator', 'admin@asy-syarifiyah.sch.id', '081234567890', 'aktif'),
('bendahara', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ibu Siti Rahayu', 'bendahara', 'bendahara@asy-syarifiyah.sch.id', '081234567891', 'aktif'),
('kepala', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bapak Ahmad Siregar', 'kepala_sekolah', 'kepala@asy-syarifiyah.sch.id', '081234567892', 'aktif'),
('yayasan', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bapak Usman Hasibuan', 'yayasan', 'yayasan@asy-syarifiyah.sch.id', '081234567893', 'aktif');

-- Kegiatan
INSERT INTO kegiatan (nama_kegiatan, deskripsi, periode, tahun_ajaran, target_anggaran, status) VALUES
('Kepesantrenan', 'Program pembinaan nilai-nilai keislaman dan akhlak mulia', '2024/2025', '2024/2025', 25000000, 'aktif'),
('MABIT', 'Malam Bina Iman dan Takwa - kegiatan spiritual intensif', '2024/2025', '2024/2025', 15000000, 'aktif'),
('Parenting', 'Program pembinaan dan edukasi untuk orangtua siswa', '2024/2025', '2024/2025', 8000000, 'aktif'),
('PASKIBRA', 'Pasukan Pengibar Bendera - kegiatan kepahlawanan', '2024/2025', '2024/2025', 12000000, 'aktif'),
('PRAMUKA', 'Kegiatan kepramukaan dan pengembangan karakter', '2024/2025', '2024/2025', 10000000, 'aktif');

-- Kategori Biaya - Biaya Langsung
INSERT INTO kategori_biaya (nama_kategori, klasifikasi, deskripsi, status) VALUES
('Konsumsi', 'langsung', 'Biaya makanan dan minuman untuk peserta kegiatan', 'aktif'),
('Honor Narasumber', 'langsung', 'Honorarium untuk pembicara, pelatih, dan fasilitator', 'aktif'),
('Transportasi', 'langsung', 'Biaya transportasi untuk peserta dan narasumber', 'aktif'),
('Perlengkapan Kegiatan', 'langsung', 'Alat dan bahan yang digunakan langsung dalam kegiatan', 'aktif'),
('Bahan Praktek', 'langsung', 'Bahan-bahan untuk kegiatan praktek dan workshop', 'aktif'),
('Souvenir/Hadiah', 'langsung', 'Kenang-kenangan dan hadiah untuk peserta', 'aktif');

-- Kategori Biaya - Biaya Tidak Langsung
INSERT INTO kategori_biaya (nama_kategori, klasifikasi, deskripsi, status) VALUES
('ATK', 'tidak_langsung', 'Alat tulis kantor dan keperluan administrasi', 'aktif'),
('Listrik & Air', 'tidak_langsung', 'Biaya utilitas listrik dan air', 'aktif'),
('Administrasi', 'tidak_langsung', 'Biaya administrasi umum dan bank', 'aktif'),
('Honor Panitia', 'tidak_langsung', 'Honorarium untuk panitia pelaksana', 'aktif'),
('Logistik', 'tidak_langsung', 'Biaya logistik dan distribusi', 'aktif'),
('Pemakaian Ruang', 'tidak_langsung', 'Alokasi biaya pemakaian ruang dan fasilitas', 'aktif'),
('Dokumentasi', 'tidak_langsung', 'Biaya foto, video, dan dokumentasi kegiatan', 'aktif');

-- Insert sample transactions for testing
-- Sample pemasukan
INSERT INTO pemasukan (kegiatan_id, tanggal, sumber_dana, jumlah, keterangan, user_id) VALUES
(1, '2025-01-15', 'Swadaya Orangtua', 5000000, 'Pembayaran swadaya bulan Januari', 2),
(1, '2025-02-15', 'Swadaya Orangtua', 3000000, 'Pembayaran swadaya bulan Februari', 2),
(2, '2025-01-20', 'Swadaya Orangtua', 2000000, 'Pembayaran MABIT periode 1', 2),
(3, '2025-01-25', 'Swadaya Orangtua', 1500000, 'Pembayaran parenting workshop', 2),
(4, '2025-02-01', 'Swadaya Orangtua', 2500000, 'Pembayaran PASKIBRA training', 2);

-- Sample pengeluaran - biaya langsung
INSERT INTO pengeluaran (kegiatan_id, kategori_biaya_id, tanggal, klasifikasi, jumlah, keterangan, user_id) VALUES
(1, 1, '2025-01-20', 'langsung', 1500000, 'Konsumsi kegiatan kepesantrenan 100 orang', 2),
(1, 2, '2025-01-22', 'langsung', 1000000, 'Honor ustadz untuk ceramah', 2),
(2, 1, '2025-01-25', 'langsung', 800000, 'Konsumsi MABIT 50 peserta', 2),
(2, 2, '2025-01-27', 'langsung', 1200000, 'Honor narasumber MABIT', 2),
(3, 1, '2025-02-01', 'langsung', 500000, 'Konsumsi parenting workshop', 2);

-- Sample pengeluaran - biaya tidak langsung
INSERT INTO pengeluaran (kegiatan_id, kategori_biaya_id, tanggal, klasifikasi, jumlah, keterangan, user_id) VALUES
(1, 7, '2025-01-18', 'tidak_langsung', 200000, 'ATK untuk administrasi', 2),
(1, 8, '2025-01-30', 'tidak_langsung', 300000, 'Biaya listrik dan air selama kegiatan', 2),
(2, 12, '2025-01-26', 'tidak_langsung', 150000, 'Dokumentasi MABIT', 2),
(3, 7, '2025-01-28', 'tidak_langsung', 100000, 'ATK untuk parenting', 2),
(4, 8, '2025-02-03', 'tidak_langsung', 250000, 'Biaya utilitas PASKIBRA', 2);

-- Create triggers for audit logging
DELIMITER //

-- Trigger untuk log pemasukan
CREATE TRIGGER tr_pemasukan_after_insert
AFTER INSERT ON pemasukan
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent)
    VALUES (NEW.user_id, 'INSERT', 'pemasukan', NEW.id, 
            JSON_OBJECT('kegiatan_id', NEW.kegiatan_id, 'jumlah', NEW.jumlah, 'tanggal', NEW.tanggal),
            '127.0.0.1', 'System Trigger');
END//

CREATE TRIGGER tr_pemasukan_after_update
AFTER UPDATE ON pemasukan
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent)
    VALUES (NEW.user_id, 'UPDATE', 'pemasukan', NEW.id,
            JSON_OBJECT('kegiatan_id', OLD.kegiatan_id, 'jumlah', OLD.jumlah, 'tanggal', OLD.tanggal),
            JSON_OBJECT('kegiatan_id', NEW.kegiatan_id, 'jumlah', NEW.jumlah, 'tanggal', NEW.tanggal),
            '127.0.0.1', 'System Trigger');
END//

CREATE TRIGGER tr_pemasukan_after_delete
AFTER DELETE ON pemasukan
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, ip_address, user_agent)
    VALUES (OLD.user_id, 'DELETE', 'pemasukan', OLD.id,
            JSON_OBJECT('kegiatan_id', OLD.kegiatan_id, 'jumlah', OLD.jumlah, 'tanggal', OLD.tanggal),
            '127.0.0.1', 'System Trigger');
END//

-- Trigger untuk log pengeluaran
CREATE TRIGGER tr_pengeluaran_after_insert
AFTER INSERT ON pengeluaran
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (user_id, action, table_name, record_id, new_values, ip_address, user_agent)
    VALUES (NEW.user_id, 'INSERT', 'pengeluaran', NEW.id,
            JSON_OBJECT('kegiatan_id', NEW.kegiatan_id, 'kategori_biaya_id', NEW.kategori_biaya_id, 
                       'jumlah', NEW.jumlah, 'klasifikasi', NEW.klasifikasi, 'tanggal', NEW.tanggal),
            '127.0.0.1', 'System Trigger');
END//

CREATE TRIGGER tr_pengeluaran_after_update
AFTER UPDATE ON pengeluaran
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent)
    VALUES (NEW.user_id, 'UPDATE', 'pengeluaran', NEW.id,
            JSON_OBJECT('kegiatan_id', OLD.kegiatan_id, 'kategori_biaya_id', OLD.kategori_biaya_id,
                       'jumlah', OLD.jumlah, 'klasifikasi', OLD.klasifikasi, 'tanggal', OLD.tanggal),
            JSON_OBJECT('kegiatan_id', NEW.kegiatan_id, 'kategori_biaya_id', NEW.kategori_biaya_id,
                       'jumlah', NEW.jumlah, 'klasifikasi', NEW.klasifikasi, 'tanggal', NEW.tanggal),
            '127.0.0.1', 'System Trigger');
END//

CREATE TRIGGER tr_pengeluaran_after_delete
AFTER DELETE ON pengeluaran
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, ip_address, user_agent)
    VALUES (OLD.user_id, 'DELETE', 'pengeluaran', OLD.id,
            JSON_OBJECT('kegiatan_id', OLD.kegiatan_id, 'kategori_biaya_id', OLD.kategori_biaya_id,
                       'jumlah', OLD.jumlah, 'klasifikasi', OLD.klasifikasi, 'tanggal', OLD.tanggal),
            '127.0.0.1', 'System Trigger');
END//

DELIMITER ;

-- Grant permissions (adjust according to your security requirements)
-- CREATE USER 'keuangan_user'@'localhost' IDENTIFIED BY 'your_secure_password';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON keuangan_swadaya.* TO 'keuangan_user'@'localhost';
-- FLUSH PRIVILEGES;

-- Display success message
SELECT 'Database schema created successfully!' AS message;
SELECT 'Tables created: users, kegiatan, kategori_biaya, pemasukan, pengeluaran, audit_log, backup_log, settings' AS tables_created;
SELECT 'Views created: v_laporan_pemasukan, v_laporan_pengeluaran, v_summary_kegiatan' AS views_created;
SELECT 'Triggers created for audit logging on pemasukan and pengeluaran tables' AS triggers_created;
SELECT 'Sample data inserted for testing' AS sample_data;