<?php
/**
 * Login Page
 * Sistem Laporan Keuangan Swadaya Orangtua Siswa
 * SMP Asy Syarifiyah Tarogong
 */

require_once 'config.php';
require_once 'auth.php';

// If already logged in, redirect to dashboard
if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Handle login form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi';
    } else {
        $result = $auth->login($username, $password);

        if ($result['success']) {
            header('Location: dashboard.php');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

// Check for timeout message
if (isset($_GET['timeout'])) {
    $error = 'Sesi Anda telah berakhir. Silakan login kembali.';
}

// Check for logout message
if (isset($_GET['logout'])) {
    $success = 'Anda telah berhasil logout.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Laporan Keuangan Swadaya</title>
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
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            background: var(--light);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 1200px;
            display: flex;
            min-height: 600px;
        }

        .login-form-section {
            flex: 1;
            padding: 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-info-section {
            flex: 1;
            background: linear-gradient(135deg, var(--primary) 0%, var(--info) 100%);
            padding: 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            color: var(--light);
            position: relative;
            overflow: hidden;
        }

        .login-info-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="2" fill="rgba(255,255,255,0.1)"/></svg>') repeat;
            animation: float 20s infinite linear;
        }

        @keyframes float {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(-100px, -100px) rotate(360deg); }
        }

        .school-logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .school-logo i {
            font-size: 4rem;
            color: var(--primary);
            margin-bottom: 15px;
        }

        .school-logo h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 5px;
        }

        .school-logo p {
            color: var(--muted);
            font-size: 0.9rem;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text);
            font-size: 0.9rem;
        }

        .form-control {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: var(--light);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--info);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-control.error {
            border-color: var(--danger);
        }

        .input-group {
            position: relative;
        }

        .input-group .form-control {
            padding-right: 50px;
        }

        .input-group-append {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
            cursor: pointer;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-primary {
            background: var(--primary);
            color: var(--light);
            width: 100%;
        }

        .btn-primary:hover {
            background: var(--info);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.3);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .info-content {
            position: relative;
            z-index: 1;
        }

        .info-content h2 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .info-content p {
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 30px;
            opacity: 0.9;
        }

        .features-list {
            list-style: none;
            margin: 30px 0;
        }

        .features-list li {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            font-size: 1rem;
        }

        .features-list li i {
            margin-right: 15px;
            color: var(--secondary);
            font-size: 1.2rem;
        }

        .demo-credentials {
            background: rgba(52, 152, 219, 0.1);
            border: 1px solid rgba(52, 152, 219, 0.2);
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
        }

        .demo-credentials h4 {
            color: var(--info);
            margin-bottom: 15px;
            font-size: 1rem;
        }

        .demo-credentials .credential-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 0.9rem;
        }

        .demo-credentials .credential-item:last-child {
            margin-bottom: 0;
        }

        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
                margin: 20px;
            }

            .login-form-section,
            .login-info-section {
                padding: 40px 30px;
            }

            .login-info-section {
                display: none;
            }

            .school-logo h1 {
                font-size: 1.2rem;
            }

            .info-content h2 {
                font-size: 2rem;
            }
        }

        @media (max-width: 480px) {
            .login-form-section {
                padding: 30px 20px;
            }

            .form-control {
                padding: 12px 15px;
                font-size: 0.9rem;
            }

            .btn {
                padding: 12px 25px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-form-section">
            <div class="school-logo">
                <i class="fas fa-school"></i>
                <h1>SMP Asy Syarifiyah Tarogong</h1>
                <p>Sistem Laporan Keuangan Swadaya Orangtua Siswa</p>
                <small class="text-muted">Dengan Metode Full Costing Berbasis Agile</small>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="username" name="username" required autofocus>
                        <div class="input-group-append">
                            <i class="fas fa-user"></i>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="input-group-append" id="toggle-password">
                            <i class="fas fa-eye"></i>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <button type="submit" name="login" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i>
                        Login
                    </button>
                </div>
            </form>

            <div class="demo-credentials">
                <h4><i class="fas fa-info-circle"></i> Demo Credentials</h4>
                <div class="credential-item">
                    <span><strong>Operator:</strong></span>
                    <span>operator / admin123</span>
                </div>
                <div class="credential-item">
                    <span><strong>Bendahara:</strong></span>
                    <span>bendahara / admin123</span>
                </div>
                <div class="credential-item">
                    <span><strong>Kepala Sekolah:</strong></span>
                    <span>kepala / admin123</span>
                </div>
                <div class="credential-item">
                    <span><strong>Yayasan:</strong></span>
                    <span>yayasan / admin123</span>
                </div>
            </div>
        </div>

        <div class="login-info-section">
            <div class="info-content">
                <h2>Sistem Laporan Keuangan Swadaya</h2>
                <p>
                    Sistem ini dirancang untuk meningkatkan transparansi dan akuntabilitas
                    pengelolaan dana swadaya orangtua siswa di SMP Asy Syarifiyah Tarogong.
                </p>

                <ul class="features-list">
                    <li>
                        <i class="fas fa-chart-line"></i>
                        <span>Metode Full Costing untuk perhitungan biaya lengkap</span>
                    </li>
                    <li>
                        <i class="fas fa-shield-alt"></i>
                        <span>Sistem keamanan dengan role-based access control</span>
                    </li>
                    <li>
                        <i class="fas fa-file-export"></i>
                        <span>Export laporan ke PDF dan Excel</span>
                    </li>
                    <li>
                        <i class="fas fa-mobile-alt"></i>
                        <span>Desain responsif untuk semua perangkat</span>
                    </li>
                    <li>
                        <i class="fas fa-database"></i>
                        <span>Audit trail dan backup otomatis</span>
                    </li>
                    <li>
                        <i class="fas fa-clock"></i>
                        <span>Real-time processing dan dashboard analytics</span>
                    </li>
                </ul>

                <p>
                    <strong>Fitur Utama:</strong> Dashboard Analytics, Transaksi Keuangan,
                    Laporan Full Costing, Manajemen Kegiatan, dan Sistem Audit.
                </p>
            </div>
        </div>
    </div>

    <script>
        // Password visibility toggle
        document.getElementById('toggle-password').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    </script>
</body>
</html>
