<?php
/**
 * Logout Handler
 * Sistem Laporan Keuangan Swadaya Orangtua Siswa
 * SMP Asy Syarifiyah Tarogong
 */

require_once 'config.php';
require_once 'auth.php';

// Logout
$auth->logout();

// Redirect to login page with logout message
header('Location: index.php?logout=1');
exit;
