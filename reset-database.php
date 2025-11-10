<?php
/**
 * Database Reset Script
 * PERINGATAN: Script ini akan menghapus semua data!
 * Gunakan hanya untuk development/testing
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'keuangan_swadaya');

$reset_complete = false;
$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_reset'])) {
    try {
        // Connect to MySQL
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }

        // Drop database if exists
        $conn->query("DROP DATABASE IF EXISTS " . DB_NAME);

        // Create new database
        if (!$conn->query("CREATE DATABASE " . DB_NAME)) {
            throw new Exception("Error creating database: " . $conn->error);
        }

        $conn->select_db(DB_NAME);

        // Read SQL file
        $sql_file = __DIR__ . '/database-schema.sql';
        if (!file_exists($sql_file)) {
            throw new Exception("File database-schema.sql tidak ditemukan");
        }

        $sql_content = file_get_contents($sql_file);

        // Remove USE database statement (we already selected it)
        $sql_content = preg_replace('/USE\s+keuangan_swadaya;/i', '', $sql_content);
        $sql_content = preg_replace('/CREATE\s+DATABASE\s+IF\s+NOT\s+EXISTS\s+keuangan_swadaya;/i', '', $sql_content);

        // Remove comments
        $sql_content = preg_replace('/--.*$/m', '', $sql_content);
        $sql_content = preg_replace('/\/\*.*?\*\//s', '', $sql_content);

        // Handle stored procedures and triggers with DELIMITER
        $current_delimiter = ';';
        $statements = [];
        $buffer = '';
        $in_delimiter = false;

        $lines = explode("\n", $sql_content);
        foreach ($lines as $line) {
            $line = trim($line);

            // Check for DELIMITER change
            if (preg_match('/^DELIMITER\s+(.+)$/i', $line, $matches)) {
                if (!empty($buffer)) {
                    $statements[] = trim($buffer);
                    $buffer = '';
                }
                $current_delimiter = trim($matches[1]);
                $in_delimiter = ($current_delimiter !== ';');
                continue;
            }

            // Skip empty lines
            if (empty($line)) continue;

            $buffer .= $line . "\n";

            // Check if statement is complete
            if ($in_delimiter) {
                // Look for the custom delimiter
                if (substr(rtrim($line), -strlen($current_delimiter)) === $current_delimiter) {
                    $statements[] = trim(substr($buffer, 0, -strlen($current_delimiter)));
                    $buffer = '';
                }
            } else {
                // Look for semicolon
                if (substr(rtrim($line), -1) === ';') {
                    $statements[] = trim($buffer);
                    $buffer = '';
                }
            }
        }

        // Add remaining buffer
        if (!empty(trim($buffer))) {
            $statements[] = trim($buffer);
        }

        // Execute each statement
        $success_count = 0;
        $error_count = 0;

        foreach ($statements as $statement) {
            if (empty($statement) || strlen($statement) < 5) continue;

            // Skip SELECT messages at the end
            if (stripos($statement, 'SELECT \'Database schema created') !== false ||
                stripos($statement, 'SELECT \'Tables created') !== false ||
                stripos($statement, 'SELECT \'Views created') !== false ||
                stripos($statement, 'SELECT \'Triggers created') !== false ||
                stripos($statement, 'SELECT \'Sample data inserted') !== false) {
                continue;
            }

            if ($conn->multi_query($statement)) {
                do {
                    if ($result = $conn->store_result()) {
                        $result->free();
                    }
                } while ($conn->more_results() && $conn->next_result());

                $success_count++;
            } else {
                // Some errors are expected, log them but continue
                error_log("SQL Error: " . $conn->error . " - Statement: " . substr($statement, 0, 100));
                $error_count++;
            }

            // Clear any remaining results
            while ($conn->more_results()) {
                $conn->next_result();
            }
        }

        $conn->close();

        $reset_complete = true;
        $success_message = "Database berhasil direset!<br><br>" .
                          "✅ Statements berhasil: {$success_count}<br>" .
                          ($error_count > 0 ? "⚠️ Statements dengan error: {$error_count}<br>" : "") .
                          "<br><strong>Akun Login:</strong><br>" .
                          "• Operator: operator / admin123<br>" .
                          "• Bendahara: bendahara / admin123<br>" .
                          "• Kepala Sekolah: kepala / admin123<br>" .
                          "• Yayasan: yayasan / admin123";

    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Database - Sistem Laporan Keuangan</title>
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
            --warning: #F39C12;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .reset-container {
            background: var(--light);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            padding: 60px;
            max-width: 600px;
            width: 100%;
        }

        .reset-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .reset-header i {
            font-size: 4rem;
            color: var(--danger);
            margin-bottom: 20px;
        }

        .reset-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 10px;
        }

        .reset-header p {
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

        .alert-warning {
            background: #fff3cd;
            border: 1px solid #ffeeba;
            color: #856404;
        }

        .warning-box {
            background: #fff3cd;
            border: 2px solid var(--warning);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }

        .warning-box h3 {
            font-size: 1.1rem;
            margin-bottom: 15px;
            color: var(--warning);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .warning-box ul {
            list-style: none;
            padding-left: 0;
        }

        .warning-box li {
            padding: 8px 0;
            color: #856404;
            display: flex;
            align-items: center;
            gap: 10px;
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

        .btn-danger {
            background: var(--danger);
            color: var(--light);
        }

        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(231, 76, 60, 0.3);
        }

        .btn-success {
            background: var(--secondary);
            color: var(--light);
        }

        .btn-success:hover {
            background: #1e8449;
            transform: translateY(-2px);
        }

        .text-center {
            text-align: center;
        }

        .mt-20 {
            margin-top: 20px;
        }

        a {
            color: var(--info);
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-header">
            <i class="fas fa-exclamation-triangle"></i>
            <h1>Reset Database</h1>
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

        <?php if (!$reset_complete): ?>
        <div class="warning-box">
            <h3>
                <i class="fas fa-exclamation-triangle"></i>
                PERINGATAN!
            </h3>
            <ul>
                <li>
                    <i class="fas fa-times"></i>
                    Semua data akan dihapus PERMANEN
                </li>
                <li>
                    <i class="fas fa-times"></i>
                    Database akan dibuat ulang dari awal
                </li>
                <li>
                    <i class="fas fa-times"></i>
                    Aksi ini TIDAK DAPAT dibatalkan
                </li>
                <li>
                    <i class="fas fa-check"></i>
                    Gunakan hanya untuk development/testing
                </li>
            </ul>
        </div>

        <form method="POST" onsubmit="return confirm('Apakah Anda YAKIN ingin mereset database? Semua data akan hilang!');">
            <button type="submit" name="confirm_reset" class="btn btn-danger">
                <i class="fas fa-trash-restore"></i>
                Reset Database Sekarang
            </button>
        </form>

        <div class="text-center mt-20">
            <a href="index.php">
                <i class="fas fa-arrow-left"></i>
                Kembali ke Login
            </a>
        </div>

        <?php else: ?>
        <div class="text-center mt-20">
            <a href="index.php" class="btn btn-success">
                <i class="fas fa-sign-in-alt"></i>
                Lanjut ke Login
            </a>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
