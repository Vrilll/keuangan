<?php
/**
 * Database Setup Script
 * Sistem Laporan Keuangan Swadaya Orangtua Siswa
 * SMP Asy Syarifiyah Tarogong
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'keuangan_swadaya');

$setup_complete = false;
$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['setup'])) {
    try {
        // Connect to MySQL
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }

        // Read SQL file
        $sql_file = __DIR__ . '/database-schema.sql';
        if (!file_exists($sql_file)) {
            throw new Exception("File database-schema.sql tidak ditemukan");
        }

        $sql_content = file_get_contents($sql_file);

        // Remove comments and split by delimiter
        $sql_content = preg_replace('/--.*$/m', '', $sql_content);
        $sql_content = preg_replace('/\/\*.*?\*\//s', '', $sql_content);

        // Handle DELIMITER changes
        $sql_content = preg_replace('/DELIMITER\s+\/\//i', '', $sql_content);
        $sql_content = preg_replace('/DELIMITER\s+;/i', '', $sql_content);

        // Split into statements
        $statements = array_filter(array_map('trim', preg_split('/;(?=([^\']*\'[^\']*\')*[^\']*$)/', $sql_content)));

        // Execute each statement
        foreach ($statements as $statement) {
            if (empty($statement)) continue;

            // Skip empty statements
            if (strlen(trim($statement)) < 5) continue;

            if (!$conn->query($statement)) {
                // Log error but continue (some errors are expected like "database exists")
                if (strpos($conn->error, 'already exists') === false &&
                    strpos($conn->error, 'Duplicate') === false) {
                    error_log("SQL Error: " . $conn->error . " - Statement: " . substr($statement, 0, 100));
                }
            }
        }

        $conn->close();

        $setup_complete = true;
        $success_message = "Database berhasil disetup! Anda dapat login dengan credentials berikut:<br><br>" .
                          "<strong>Operator:</strong> operator / admin123<br>" .
                          "<strong>Bendahara:</strong> bendahara / admin123<br>" .
                          "<strong>Kepala Sekolah:</strong> kepala / admin123<br>" .
                          "<strong>Yayasan:</strong> yayasan / admin123";

    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Check if database already exists
$db_exists = false;
try {
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$conn->connect_error) {
        $db_exists = true;
    }
    @$conn->close();
} catch (Exception $e) {
    // Database doesn't exist
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Database - Sistem Laporan Keuangan</title>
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

        .setup-container {
            background: var(--light);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            padding: 60px;
            max-width: 600px;
            width: 100%;
        }

        .setup-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .setup-header i {
            font-size: 4rem;
            color: var(--info);
            margin-bottom: 20px;
        }

        .setup-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 10px;
        }

        .setup-header p {
            color: var(--muted);
            font-size: 1rem;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }

        .alert-danger {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        .alert-info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }

        .alert-warning {
            background: #fff3cd;
            border: 1px solid #ffeeba;
            color: #856404;
        }

        .info-box {
            background: var(--background);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }

        .info-box h3 {
            font-size: 1.1rem;
            margin-bottom: 15px;
            color: var(--text);
        }

        .info-box ul {
            list-style: none;
            padding-left: 0;
        }

        .info-box li {
            padding: 8px 0;
            color: var(--muted);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-box li i {
            color: var(--success);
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
            width: 100%;
        }

        .btn-primary {
            background: var(--primary);
            color: var(--light);
        }

        .btn-primary:hover {
            background: var(--info);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.3);
        }

        .btn-success {
            background: var(--secondary);
            color: var(--light);
        }

        .btn-success:hover {
            background: #1e8449;
            transform: translateY(-2px);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .text-center {
            text-align: center;
        }

        .mt-20 {
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="setup-header">
            <i class="fas fa-database"></i>
            <h1>Setup Database</h1>
            <p>Sistem Laporan Keuangan Swadaya</p>
        </div>

        <?php if ($error_message): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <div><?= $error_message ?></div>
        </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <div><?= $success_message ?></div>
        </div>
        <?php endif; ?>

        <?php if ($db_exists && !$setup_complete): ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                <strong>Perhatian!</strong> Database sudah ada. Menjalankan setup akan menghapus data yang ada.
            </div>
        </div>
        <?php endif; ?>

        <?php if (!$setup_complete): ?>
        <div class="info-box">
            <h3><i class="fas fa-info-circle"></i> Informasi Setup</h3>
            <ul>
                <li>
                    <i class="fas fa-check"></i>
                    Membuat database: <strong><?= DB_NAME ?></strong>
                </li>
                <li>
                    <i class="fas fa-check"></i>
                    Membuat tabel dan struktur database
                </li>
                <li>
                    <i class="fas fa-check"></i>
                    Membuat user demo untuk testing
                </li>
                <li>
                    <i class="fas fa-check"></i>
                    Mengisi sample data transaksi
                </li>
            </ul>
        </div>

        <form method="POST">
            <button type="submit" name="setup" class="btn btn-primary">
                <i class="fas fa-play"></i>
                Mulai Setup Database
            </button>
        </form>

        <?php if ($db_exists): ?>
        <div class="text-center mt-20">
            <a href="index.php" style="color: var(--info); text-decoration: none;">
                <i class="fas fa-arrow-left"></i>
                Kembali ke Login
            </a>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="text-center mt-20">
            <a href="index.php" class="btn btn-success">
                <i class="fas fa-sign-in-alt"></i>
                Lanjut ke Login
            </a>
        </div>
        <?php endif; ?>

        <div class="text-center mt-20" style="color: var(--muted); font-size: 0.9rem;">
            <p>
                <i class="fas fa-server"></i>
                Host: <?= DB_HOST ?> | User: <?= DB_USER ?>
            </p>
        </div>
    </div>
</body>
</html>
