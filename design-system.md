# Design System - Sistem Laporan Keuangan Swadaya
## SMP Asy Syarifiyah Tarogong

### 1. DESIGN PHILOSOPHY

#### 1.1 Core Principles
- **Simplicity**: Interface yang sederhana dan mudah dipahami oleh pengguna non-teknis
- **Consistency**: Konsistensi dalam layout, typography, dan interaction patterns
- **Accessibility**: Ramah untuk semua level pengguna dengan berbagai kemampuan
- **Efficiency**: Mempercepat proses input data dan generate laporan
- **Trustworthiness**: Design yang mencerminkan transparansi dan akuntabilitas

#### 1.2 Design Goals
- Meminimalkan learning curve untuk pengguna baru
- Meningkatkan produktivitas dengan workflow yang efisien
- Memberikan visual feedback yang jelas untuk setiap aksi
- Menjaga konsistensi experience di seluruh aplikasi

### 2. VISUAL LANGUAGE

#### 2.1 Color Palette
```css
:root {
    /* Primary Colors */
    --primary-900: #1a252f;
    --primary-800: #2c3e50;    /* Primary */
    --primary-700: #34495e;
    --primary-600: #4a627a;
    
    /* Secondary Colors */
    --secondary-600: #229954;  /* Success/Positive */
    --secondary-500: #27ae60;  /* Secondary */
    --secondary-400: #52be80;
    
    /* Semantic Colors */
    --danger-600: #c0392b;     /* Error/Negative */
    --danger-500: #e74c3c;     /* Danger */
    --danger-400: #ec7063;
    
    --info-600: #2980b9;       /* Information */
    --info-500: #3498db;       /* Info */
    --info-400: #5dade2;
    
    --warning-600: #d68910;    /* Warning */
    --warning-500: #f39c12;    /* Warning */
    --warning-400: #f7c52d;
    
    /* Neutral Colors */
    --neutral-900: #1c1c1e;    /* Text Primary */
    --neutral-800: #2c2c2e;    /* Text Secondary */
    --neutral-700: #48484a;    /* Text Tertiary */
    --neutral-600: #636366;
    --neutral-500: #8e8e93;
    --neutral-400: #c7c7cc;
    --neutral-300: #d1d1d6;
    --neutral-200: #e5e5ea;
    --neutral-100: #f2f2f7;    /* Background Light */
    --neutral-50: #fafafa;     /* Background White */
    
    /* Background Colors */
    --bg-primary: #ecf0f1;     /* Main Background */
    --bg-secondary: #ffffff;   /* Card/Modal Background */
    --bg-tertiary: #f8f9fa;    /* Subtle Background */
    
    /* Text Colors */
    --text-primary: #2c3e50;   /* Primary Text */
    --text-secondary: #5d6d7e; /* Secondary Text */
    --text-muted: #85929e;     /* Muted Text */
    --text-inverse: #ffffff;   /* Text on Dark */
}
```

#### 2.2 Typography
```css
/* Font Family */
--font-primary: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
--font-secondary: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
--font-mono: 'JetBrains Mono', 'Fira Code', monospace;

/* Font Sizes */
--text-xs: 0.75rem;      /* 12px */
--text-sm: 0.875rem;     /* 14px */
--text-base: 1rem;       /* 16px */
--text-lg: 1.125rem;     /* 18px */
--text-xl: 1.25rem;      /* 20px */
--text-2xl: 1.5rem;      /* 24px */
--text-3xl: 1.875rem;    /* 30px */
--text-4xl: 2.25rem;     /* 36px */

/* Font Weights */
--font-light: 300;
--font-normal: 400;
--font-medium: 500;
--font-semibold: 600;
--font-bold: 700;
--font-extrabold: 800;

/* Line Heights */
--leading-none: 1;
--leading-tight: 1.25;
--leading-snug: 1.375;
--leading-normal: 1.5;
--leading-relaxed: 1.625;
--leading-loose: 2;
```

#### 2.3 Spacing System
```css
/* Base spacing unit: 4px */
--space-1: 0.25rem;   /* 4px */
--space-2: 0.5rem;    /* 8px */
--space-3: 0.75rem;   /* 12px */
--space-4: 1rem;      /* 16px */
--space-5: 1.25rem;   /* 20px */
--space-6: 1.5rem;    /* 24px */
--space-8: 2rem;      /* 32px */
--space-10: 2.5rem;   /* 40px */
--space-12: 3rem;     /* 48px */
--space-16: 4rem;     /* 64px */
--space-20: 5rem;     /* 80px */
--space-24: 6rem;     /* 96px */
```

### 3. COMPONENT LIBRARY

#### 3.1 Buttons
```css
/* Button Base */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: var(--space-3) var(--space-6);
    border-radius: 0.5rem;
    font-weight: var(--font-medium);
    font-size: var(--text-sm);
    line-height: var(--leading-snug);
    transition: all 0.2s ease-in-out;
    cursor: pointer;
    border: 1px solid transparent;
    gap: var(--space-2);
}

/* Button Variants */
.btn-primary {
    background-color: var(--primary-800);
    color: var(--text-inverse);
}

.btn-primary:hover {
    background-color: var(--primary-700);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(44, 62, 80, 0.3);
}

.btn-secondary {
    background-color: var(--secondary-500);
    color: var(--text-inverse);
}

.btn-danger {
    background-color: var(--danger-500);
    color: var(--text-inverse);
}

.btn-outline {
    background-color: transparent;
    border-color: var(--neutral-400);
    color: var(--text-primary);
}

.btn-outline:hover {
    background-color: var(--neutral-100);
    border-color: var(--neutral-500);
}

/* Button Sizes */
.btn-sm {
    padding: var(--space-2) var(--space-4);
    font-size: var(--text-xs);
}

.btn-lg {
    padding: var(--space-4) var(--space-8);
    font-size: var(--text-base);
}
```

#### 3.2 Cards
```css
/* Card Component */
.card {
    background-color: var(--bg-secondary);
    border-radius: 0.75rem;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    border: 1px solid var(--neutral-200);
    overflow: hidden;
    transition: all 0.2s ease-in-out;
}

.card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    transform: translateY(-2px);
}

.card-header {
    padding: var(--space-6);
    border-bottom: 1px solid var(--neutral-200);
    background-color: var(--bg-tertiary);
}

.card-body {
    padding: var(--space-6);
}

.card-footer {
    padding: var(--space-6);
    border-top: 1px solid var(--neutral-200);
    background-color: var(--bg-tertiary);
}
```

#### 3.3 Forms
```css
/* Form Elements */
.form-group {
    margin-bottom: var(--space-6);
}

.form-label {
    display: block;
    font-weight: var(--font-medium);
    color: var(--text-primary);
    margin-bottom: var(--space-2);
    font-size: var(--text-sm);
}

.form-control {
    width: 100%;
    padding: var(--space-3) var(--space-4);
    border: 1px solid var(--neutral-400);
    border-radius: 0.5rem;
    background-color: var(--bg-secondary);
    color: var(--text-primary);
    font-size: var(--text-sm);
    transition: all 0.2s ease-in-out;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-500);
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.form-control:invalid {
    border-color: var(--danger-500);
}

.form-control:invalid:focus {
    box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1);
}

/* Input Group */
.input-group {
    display: flex;
    align-items: stretch;
}

.input-group .form-control {
    flex: 1;
    border-radius: 0.5rem 0 0 0.5rem;
}

.input-group .btn {
    border-radius: 0 0.5rem 0.5rem 0;
}
```

#### 3.4 Tables
```css
/* Table Component */
.table-container {
    overflow-x: auto;
    border-radius: 0.75rem;
    border: 1px solid var(--neutral-200);
    background-color: var(--bg-secondary);
}

.table {
    width: 100%;
    border-collapse: collapse;
    font-size: var(--text-sm);
}

.table th {
    background-color: var(--bg-tertiary);
    color: var(--text-primary);
    font-weight: var(--font-semibold);
    text-align: left;
    padding: var(--space-4) var(--space-6);
    border-bottom: 1px solid var(--neutral-300);
}

.table td {
    padding: var(--space-4) var(--space-6);
    border-bottom: 1px solid var(--neutral-200);
    vertical-align: middle;
}

.table tbody tr:hover {
    background-color: var(--bg-tertiary);
}

/* Table Status Badges */
.status-badge {
    display: inline-flex;
    align-items: center;
    padding: var(--space-1) var(--space-3);
    border-radius: 9999px;
    font-size: var(--text-xs);
    font-weight: var(--font-medium);
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.status-active {
    background-color: rgba(39, 174, 96, 0.1);
    color: var(--secondary-600);
}

.status-inactive {
    background-color: rgba(231, 76, 60, 0.1);
    color: var(--danger-600);
}

.status-pending {
    background-color: rgba(243, 156, 18, 0.1);
    color: var(--warning-600);
}
```

### 4. LAYOUT SYSTEM

#### 4.1 Grid System
```css
/* Container */
.container {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 var(--space-4);
}

.container-fluid {
    width: 100%;
    padding: 0 var(--space-4);
}

/* Grid */
.grid {
    display: grid;
    gap: var(--space-6);
}

.grid-cols-1 { grid-template-columns: repeat(1, 1fr); }
.grid-cols-2 { grid-template-columns: repeat(2, 1fr); }
.grid-cols-3 { grid-template-columns: repeat(3, 1fr); }
.grid-cols-4 { grid-template-columns: repeat(4, 1fr); }

/* Responsive Grid */
@media (min-width: 640px) {
    .sm\\:grid-cols-2 { grid-template-columns: repeat(2, 1fr); }
    .sm\\:grid-cols-3 { grid-template-columns: repeat(3, 1fr); }
}

@media (min-width: 768px) {
    .md\\:grid-cols-2 { grid-template-columns: repeat(2, 1fr); }
    .md\\:grid-cols-3 { grid-template-columns: repeat(3, 1fr); }
    .md\\:grid-cols-4 { grid-template-columns: repeat(4, 1fr); }
}

@media (min-width: 1024px) {
    .lg\\:grid-cols-3 { grid-template-columns: repeat(3, 1fr); }
    .lg\\:grid-cols-4 { grid-template-columns: repeat(4, 1fr); }
}
```

#### 4.2 Flexbox Utilities
```css
/* Flex Container */
.flex {
    display: flex;
}

.flex-col {
    flex-direction: column;
}

.flex-row {
    flex-direction: row;
}

.flex-wrap {
    flex-wrap: wrap;
}

/* Flex Items */
.flex-1 {
    flex: 1 1 0%;
}

.flex-auto {
    flex: 1 1 auto;
}

.flex-none {
    flex: none;
}

/* Justify Content */
.justify-start { justify-content: flex-start; }
.justify-center { justify-content: center; }
.justify-end { justify-content: flex-end; }
.justify-between { justify-content: space-between; }
.justify-around { justify-content: space-around; }

/* Align Items */
.items-start { align-items: flex-start; }
.items-center { align-items: center; }
.items-end { align-items: flex-end; }
.items-stretch { align-items: stretch; }

/* Gap */
.gap-2 { gap: var(--space-2); }
.gap-4 { gap: var(--space-4); }
.gap-6 { gap: var(--space-6); }
.gap-8 { gap: var(--space-8); }
```

### 5. NAVIGATION SYSTEM

#### 5.1 Header
```css
.header {
    background-color: var(--bg-secondary);
    border-bottom: 1px solid var(--neutral-200);
    padding: var(--space-4) var(--space-6);
    position: sticky;
    top: 0;
    z-index: 100;
}

.header-content {
    display: flex;
    align-items: center;
    justify-content: between;
    gap: var(--space-4);
}

.header-brand {
    display: flex;
    align-items: center;
    gap: var(--space-3);
    font-weight: var(--font-bold);
    font-size: var(--text-lg);
    color: var(--primary-800);
}

.header-actions {
    display: flex;
    align-items: center;
    gap: var(--space-4);
    margin-left: auto;
}
```

#### 5.2 Sidebar Navigation
```css
.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 280px;
    height: 100vh;
    background-color: var(--bg-secondary);
    border-right: 1px solid var(--neutral-200);
    padding: var(--space-6);
    overflow-y: auto;
    z-index: 200;
    transform: translateX(-100%);
    transition: transform 0.3s ease-in-out;
}

.sidebar.open {
    transform: translateX(0);
}

.sidebar-nav {
    list-style: none;
    padding: 0;
    margin: 0;
}

.sidebar-nav-item {
    margin-bottom: var(--space-2);
}

.sidebar-nav-link {
    display: flex;
    align-items: center;
    gap: var(--space-3);
    padding: var(--space-3) var(--space-4);
    border-radius: 0.5rem;
    color: var(--text-secondary);
    text-decoration: none;
    transition: all 0.2s ease-in-out;
    font-weight: var(--font-medium);
}

.sidebar-nav-link:hover,
.sidebar-nav-link.active {
    background-color: var(--primary-100);
    color: var(--primary-800);
}

.sidebar-nav-link i {
    width: 20px;
    text-align: center;
}
```

### 6. RESPONSIVE DESIGN

#### 6.1 Breakpoints
```css
/* Mobile First Approach */
/* Small devices (landscape phones, 576px and up) */
@media (min-width: 576px) {
    .container { max-width: 540px; }
}

/* Medium devices (tablets, 768px and up) */
@media (min-width: 768px) {
    .container { max-width: 720px; }
    
    .sidebar {
        transform: translateX(0);
        position: relative;
        width: 280px;
    }
    
    .main-content {
        margin-left: 280px;
    }
}

/* Large devices (desktops, 992px and up) */
@media (min-width: 992px) {
    .container { max-width: 960px; }
}

/* Extra large devices (large desktops, 1200px and up) */
@media (min-width: 1200px) {
    .container { max-width: 1140px; }
}
```

#### 6.2 Mobile Navigation
```css
.mobile-nav-toggle {
    display: block;
    background: none;
    border: none;
    font-size: var(--text-xl);
    color: var(--text-primary);
    cursor: pointer;
    padding: var(--space-2);
}

@media (min-width: 768px) {
    .mobile-nav-toggle {
        display: none;
    }
}
```

### 7. ANIMATION & TRANSITIONS

#### 7.1 Transitions
```css
/* Smooth transitions */
.transition-all {
    transition: all 0.2s ease-in-out;
}

.transition-colors {
    transition: color 0.2s ease-in-out, background-color 0.2s ease-in-out, border-color 0.2s ease-in-out;
}

.transition-transform {
    transition: transform 0.2s ease-in-out;
}

/* Hover effects */
.hover\\:lift:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.hover\\:scale:hover {
    transform: scale(1.02);
}
```

#### 7.2 Loading States
```css
/* Loading spinner */
.spinner {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 2px solid var(--neutral-300);
    border-radius: 50%;
    border-top-color: var(--primary-500);
    animation: spin 1s ease-in-out infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Skeleton loading */
.skeleton {
    background: linear-gradient(90deg, var(--neutral-200) 25%, var(--neutral-300) 50%, var(--neutral-200) 75%);
    background-size: 200% 100%;
    animation: loading 1.5s infinite;
}

@keyframes loading {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}
```

### 8. ACCESSIBILITY

#### 8.1 Focus States
```css
/* Focus indicators */
.focus\\:outline-none:focus {
    outline: none;
}

.focus\\:ring:focus {
    outline: none;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.3);
}

.focus\\:ring-offset:focus {
    outline: none;
    box-shadow: 0 0 0 2px var(--bg-secondary), 0 0 0 4px var(--primary-500);
}
```

#### 8.2 Screen Reader Support
```css
/* Screen reader only */
.sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
}
```

### 9. UTILITIES

#### 9.1 Display Utilities
```css
/* Display */
.block { display: block; }
.inline-block { display: inline-block; }
.inline { display: inline; }
.flex { display: flex; }
.inline-flex { display: inline-flex; }
.table { display: table; }
.grid { display: grid; }
.hidden { display: none; }

/* Visibility */
.visible { visibility: visible; }
.invisible { visibility: hidden; }

/* Opacity */
.opacity-0 { opacity: 0; }
.opacity-50 { opacity: 0.5; }
.opacity-75 { opacity: 0.75; }
.opacity-100 { opacity: 1; }
```

#### 9.2 Position Utilities
```css
/* Position */
.static { position: static; }
.relative { position: relative; }
.absolute { position: absolute; }
.fixed { position: fixed; }
.sticky { position: sticky; }

/* Z-index */
.z-10 { z-index: 10; }
.z-20 { z-index: 20; }
.z-30 { z-index: 30; }
.z-40 { z-index: 40; }
.z-50 { z-index: 50; }
```

### 10. CUSTOM COMPONENTS

#### 10.1 Financial Cards
```css
/* Financial Summary Cards */
.financial-card {
    background: linear-gradient(135deg, var(--bg-secondary) 0%, var(--bg-tertiary) 100%);
    border: 1px solid var(--neutral-200);
    border-radius: 1rem;
    padding: var(--space-6);
    position: relative;
    overflow: hidden;
}

.financial-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-500), var(--secondary-500));
}

.financial-card.income::before {
    background: var(--secondary-500);
}

.financial-card.expense::before {
    background: var(--danger-500);
}

.financial-card.balance::before {
    background: var(--info-500);
}

.financial-amount {
    font-size: var(--text-2xl);
    font-weight: var(--font-bold);
    color: var(--text-primary);
    margin-top: var(--space-2);
}

.financial-label {
    font-size: var(--text-sm);
    color: var(--text-secondary);
    font-weight: var(--font-medium);
}
```

#### 10.2 Chart Containers
```css
/* Chart Wrapper */
.chart-container {
    position: relative;
    height: 300px;
    padding: var(--space-4);
    background-color: var(--bg-secondary);
    border-radius: 0.75rem;
    border: 1px solid var(--neutral-200);
}

.chart-container.large {
    height: 400px;
}

.chart-container.small {
    height: 200px;
}
```

---

**Design System Version**: 1.0  
**Last Updated**: November 2025  
**Author**: Muhammad Rizky Ramdhan  
**Institution**: Universitas Faletehan