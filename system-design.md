# Sistem Laporan Keuangan Swadaya Orangtua Siswa
## SMP Asy Syarifiyah Tarogong - Full Costing Method

### 1. ARSITEKTUR SISTEM

#### 1.1 Technology Stack
- **Frontend**: HTML5, CSS3 (Tailwind CSS), JavaScript (ES6+)
- **Backend**: PHP 8.x (Native)
- **Database**: MySQL 8.x
- **Server**: Apache/Nginx
- **Libraries**: 
  - Chart.js untuk visualisasi data
  - TCPDF untuk export PDF
  - PHPSpreadsheet untuk export Excel
  - jQuery untuk DOM manipulation

#### 1.2 Arsitektur Aplikasi
```
┌─────────────────────────────────────────┐
│           PRESENTATION LAYER            │
│  ┌─────────────┐  ┌───────────────────┐ │
│  │   Login     │  │    Dashboard      │ │
│  │   Forms     │  │    Reports        │ │
│  │   Tables    │  │    Charts         │ │
│  └─────────────┘  └───────────────────┘ │
├─────────────────────────────────────────┤
│           BUSINESS LOGIC LAYER          │
│  ┌─────────────────────────────────────┐ │
│  │  Authentication & Authorization     │ │
│  │  Full Costing Calculation Engine    │ │
│  │  Transaction Processing             │ │
│  │  Report Generation                  │ │
│  └─────────────────────────────────────┘ │
├─────────────────────────────────────────┤
│              DATA LAYER                 │
│  ┌─────────────────────────────────────┐ │
│  │  MySQL Database                     │ │
│  │  - Users                            │ │
│  │  - Transactions                     │ │
│  │  - Master Data                      │ │
│  │  - Audit Logs                       │ │
│  └─────────────────────────────────────┘ │
└─────────────────────────────────────────┘
```

### 2. DESAIN DATABASE

#### 2.1 Entity Relationship Diagram (ERD)
```
┌─────────────┐     ┌──────────────┐     ┌─────────────┐
│   users     │────<│ transactions │>────│  kegiatan   │
└─────────────┘     └──────────────┘     └─────────────┘
                            │                      │
                            │                      │
                            v                      v
                    ┌──────────────┐     ┌─────────────┐
                    │   kategori   │     │   reports   │
                    └──────────────┘     └─────────────┘
```

#### 2.2 Struktur Tabel

**Tabel: users**
```sql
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
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

**Tabel: kegiatan**
```sql
CREATE TABLE kegiatan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_kegiatan VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    periode VARCHAR(20),
    tahun_ajaran VARCHAR(20),
    target_anggaran DECIMAL(15,2),
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

**Tabel: kategori_biaya**
```sql
CREATE TABLE kategori_biaya (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_kategori VARCHAR(100) NOT NULL,
    klasifikasi ENUM('langsung', 'tidak_langsung') NOT NULL,
    deskripsi TEXT,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

**Tabel: pemasukan**
```sql
CREATE TABLE pemasukan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kegiatan_id INT NOT NULL,
    tanggal DATE NOT NULL,
    sumber_dana VARCHAR(100) DEFAULT 'Swadaya Orangtua',
    jumlah DECIMAL(15,2) NOT NULL,
    keterangan TEXT,
    bukti_transfer VARCHAR(255),
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

**Tabel: pengeluaran**
```sql
CREATE TABLE pengeluaran (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kegiatan_id INT NOT NULL,
    kategori_biaya_id INT NOT NULL,
    tanggal DATE NOT NULL,
    klasifikasi ENUM('langsung', 'tidak_langsung') NOT NULL,
    jumlah DECIMAL(15,2) NOT NULL,
    keterangan TEXT,
    bukti_nota VARCHAR(255),
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id),
    FOREIGN KEY (kategori_biaya_id) REFERENCES kategori_biaya(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

### 3. IMPLEMENTASI FULL COSTING

#### 3.1 Konsep Full Costing
Metode full costing menghitung seluruh biaya yang terkait dengan kegiatan:
- **Biaya Langsung**: Dapat ditelusuri langsung ke kegiatan
- **Biaya Tidak Langsung**: Biaya pendukung yang dialokasikan

#### 3.2 Formula Perhitungan
```
TOTAL BIAYA KEGIATAN = Total Biaya Langsung + Total Biaya Tidak Langsung
SALDO KEGIATAN = Total Pemasukan - Total Biaya Kegiatan
EFISIENSI = (Total Biaya / Total Pemasukan) × 100%
```

#### 3.3 Implementasi Kode
```javascript
// Full Costing Calculation Engine
class FullCostingCalculator {
    constructor() {
        this.biayaLangsung = 0;
        this.biayaTidakLangsung = 0;
        this.totalPemasukan = 0;
    }
    
    calculateBiayaLangsung(kegiatanId, period) {
        // Query untuk menghitung total biaya langsung
        return this.sum('pengeluaran', {
            kegiatan_id: kegiatanId,
            klasifikasi: 'langsung',
            tanggal: { $gte: period.start, $lte: period.end }
        });
    }
    
    calculateBiayaTidakLangsung(kegiatanId, period) {
        // Query untuk menghitung total biaya tidak langsung
        return this.sum('pengeluaran', {
            kegiatan_id: kegiatanId,
            klasifikasi: 'tidak_langsung',
            tanggal: { $gte: period.start, $lte: period.end }
        });
    }
    
    generateReport(kegiatanId, period) {
        const biayaLangsung = this.calculateBiayaLangsung(kegiatanId, period);
        const biayaTidakLangsung = this.calculateBiayaTidakLangsung(kegiatanId, period);
        const totalPemasukan = this.calculateTotalPemasukan(kegiatanId, period);
        
        return {
            pemasukan: totalPemasukan,
            biayaLangsung: biayaLangsung,
            biayaTidakLangsung: biayaTidakLangsung,
            totalBiaya: biayaLangsung + biayaTidakLangsung,
            saldo: totalPemasukan - (biayaLangsung + biayaTidakLangsung),
            efisiensi: ((biayaLangsung + biayaTidakLangsung) / totalPemasukan * 100)
        };
    }
}
```

### 4. USER INTERFACE DESIGN

#### 4.1 Design Principles
- **Simplicity**: Interface yang sederhana dan intuitif
- **Consistency**: Konsisten dalam layout dan navigation
- **Responsiveness**: Mendukung berbagai ukuran layar
- **Accessibility**: Ramah untuk pengguna non-teknis

#### 4.2 Color Scheme
```css
:root {
    --primary: #2C3E50;      /* Dark Blue */
    --secondary: #27AE60;    /* Green */
    --danger: #E74C3C;       /* Red */
    --info: #3498DB;         /* Blue */
    --background: #ECF0F1;   /* Light Gray */
    --text: #2C3E50;         /* Dark */
    --light: #FFFFFF;
    --muted: #7F8C8D;
}
```

#### 4.3 Layout Structure
```
┌─────────────────────────────────────────┐
│ Header: Logo | System Name | User Info  │
├───────────┬─────────────────────────────┤
│           │                             │
│ Sidebar   │     Main Content Area       │
│   Menu    │                             │
│           │  • Dashboard                │
│ • Home    │  • Forms                    │
│ • Master  │  • Tables                   │
│ • Trans   │  • Reports                  │
│ • Report  │                             │
│ • Setting │                             │
└───────────┴─────────────────────────────┘
```

### 5. SECURITY IMPLEMENTATION

#### 5.1 Authentication & Authorization
- Password hashing dengan bcrypt
- Role-based access control (RBAC)
- Session management dengan timeout
- CSRF protection

#### 5.2 Data Protection
- SQL injection prevention dengan prepared statements
- XSS prevention dengan input sanitization
- File upload validation
- Database backup & encryption

### 6. PERFORMANCE OPTIMIZATION

#### 6.1 Database Optimization
- Indexing pada kolom yang sering di-query
- Query optimization dengan JOIN yang efisien
- Pagination untuk data yang besar
- Caching untuk data yang sering diakses

#### 6.2 Frontend Optimization
- Minification CSS dan JavaScript
- Image optimization
- Lazy loading untuk konten yang besar
- CDN untuk library eksternal

### 7. TESTING STRATEGY

#### 7.1 Unit Testing
- Testing untuk setiap fungsi individual
- Testing untuk perhitungan full costing
- Testing untuk validasi form

#### 7.2 Integration Testing
- Testing alur transaksi lengkap
- Testing generate laporan
- Testing export PDF/Excel

#### 7.3 User Acceptance Testing (UAT)
- Testing oleh bendahara sekolah
- Testing oleh kepala sekolah
- Testing oleh yayasan

### 8. DEPLOYMENT STRATEGY

#### 8.1 Environment Setup
- Development environment
- Staging environment
- Production environment

#### 8.2 Deployment Process
1. Database migration
2. File deployment
3. Configuration setup
4. Testing di production
5. User training
6. Go live

### 9. MAINTENANCE PLAN

#### 9.1 Regular Maintenance
- Daily backup database
- Weekly performance monitoring
- Monthly security audit
- Quarterly system update

#### 9.2 Support System
- Helpdesk untuk user support
- Documentation untuk troubleshooting
- Training untuk user baru

### 10. FUTURE ENHANCEMENTS

#### 10.1 Phase 2 Features
- Mobile responsive design
- Real-time notifications
- Advanced analytics dashboard
- API integration

#### 10.2 Phase 3 Features
- Machine learning untuk forecasting
- Multi-language support
- Cloud deployment
- Advanced security features

---

**Document Version**: 1.0  
**Last Updated**: November 2025  
**Author**: Muhammad Rizky Ramdhan  
**Institution**: Universitas Faletehan