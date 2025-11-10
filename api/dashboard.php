<?php
/**
 * API Dashboard
 * Get dashboard statistics and summary data
 */

require_once '../config.php';
require_once '../auth.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    json_response(['success' => false, 'message' => 'Unauthorized'], 401);
}

$db = Database::getInstance()->getConnection();

try {
    $dashboard_data = [];

    // Get total kegiatan aktif
    $result = $db->query("SELECT COUNT(*) as total FROM kegiatan WHERE status = 'aktif'");
    $dashboard_data['total_kegiatan'] = $result->fetch_assoc()['total'];

    // Get total pemasukan
    $result = $db->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM pemasukan");
    $dashboard_data['total_pemasukan'] = floatval($result->fetch_assoc()['total']);

    // Get total pengeluaran
    $result = $db->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM pengeluaran");
    $dashboard_data['total_pengeluaran'] = floatval($result->fetch_assoc()['total']);

    // Get total biaya langsung
    $result = $db->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM pengeluaran WHERE klasifikasi = 'langsung'");
    $dashboard_data['total_biaya_langsung'] = floatval($result->fetch_assoc()['total']);

    // Get total biaya tidak langsung
    $result = $db->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM pengeluaran WHERE klasifikasi = 'tidak_langsung'");
    $dashboard_data['total_biaya_tidak_langsung'] = floatval($result->fetch_assoc()['total']);

    // Calculate saldo
    $dashboard_data['saldo'] = $dashboard_data['total_pemasukan'] - $dashboard_data['total_pengeluaran'];

    // Calculate efisiensi
    if ($dashboard_data['total_pemasukan'] > 0) {
        $dashboard_data['efisiensi_persen'] = round(($dashboard_data['total_pengeluaran'] / $dashboard_data['total_pemasukan']) * 100, 2);
    } else {
        $dashboard_data['efisiensi_persen'] = 0;
    }

    // Get summary per kegiatan
    $result = $db->query("SELECT * FROM v_summary_kegiatan ORDER BY created_at DESC LIMIT 10");
    $kegiatan_summary = [];
    while ($row = $result->fetch_assoc()) {
        $kegiatan_summary[] = $row;
    }
    $dashboard_data['kegiatan_summary'] = $kegiatan_summary;

    // Get recent transactions - pemasukan
    $result = $db->query("SELECT * FROM v_laporan_pemasukan ORDER BY tanggal DESC, created_at DESC LIMIT 5");
    $recent_pemasukan = [];
    while ($row = $result->fetch_assoc()) {
        $recent_pemasukan[] = $row;
    }
    $dashboard_data['recent_pemasukan'] = $recent_pemasukan;

    // Get recent transactions - pengeluaran
    $result = $db->query("SELECT * FROM v_laporan_pengeluaran ORDER BY tanggal DESC, created_at DESC LIMIT 5");
    $recent_pengeluaran = [];
    while ($row = $result->fetch_assoc()) {
        $recent_pengeluaran[] = $row;
    }
    $dashboard_data['recent_pengeluaran'] = $recent_pengeluaran;

    // Get monthly trends (last 6 months)
    $monthly_query = "
        SELECT
            DATE_FORMAT(tanggal, '%Y-%m') as bulan,
            COALESCE(SUM(jumlah), 0) as total
        FROM pemasukan
        WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
        ORDER BY bulan
    ";
    $result = $db->query($monthly_query);
    $monthly_pemasukan = [];
    while ($row = $result->fetch_assoc()) {
        $monthly_pemasukan[$row['bulan']] = floatval($row['total']);
    }

    $monthly_query = "
        SELECT
            DATE_FORMAT(tanggal, '%Y-%m') as bulan,
            COALESCE(SUM(jumlah), 0) as total
        FROM pengeluaran
        WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
        ORDER BY bulan
    ";
    $result = $db->query($monthly_query);
    $monthly_pengeluaran = [];
    while ($row = $result->fetch_assoc()) {
        $monthly_pengeluaran[$row['bulan']] = floatval($row['total']);
    }

    $dashboard_data['monthly_trends'] = [
        'pemasukan' => $monthly_pemasukan,
        'pengeluaran' => $monthly_pengeluaran
    ];

    // Get kategori biaya breakdown
    $result = $db->query("
        SELECT
            kb.nama_kategori,
            kb.klasifikasi,
            COALESCE(SUM(p.jumlah), 0) as total
        FROM kategori_biaya kb
        LEFT JOIN pengeluaran p ON kb.id = p.kategori_biaya_id
        WHERE kb.status = 'aktif'
        GROUP BY kb.id, kb.nama_kategori, kb.klasifikasi
        ORDER BY total DESC
    ");
    $kategori_breakdown = [];
    while ($row = $result->fetch_assoc()) {
        $kategori_breakdown[] = [
            'nama_kategori' => $row['nama_kategori'],
            'klasifikasi' => $row['klasifikasi'],
            'total' => floatval($row['total'])
        ];
    }
    $dashboard_data['kategori_breakdown'] = $kategori_breakdown;

    json_response([
        'success' => true,
        'data' => $dashboard_data
    ]);

} catch (Exception $e) {
    json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
