<?php
/**
 * API Pengeluaran (Expense Transactions)
 * CRUD operations for pengeluaran table
 */

require_once '../config.php';
require_once '../auth.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    json_response(['success' => false, 'message' => 'Unauthorized'], 401);
}

$db = Database::getInstance()->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGet($db, $auth);
            break;

        case 'POST':
            handlePost($db, $auth);
            break;

        case 'PUT':
            handlePut($db, $auth);
            break;

        case 'DELETE':
            handleDelete($db, $auth);
            break;

        default:
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}

function handleGet($db, $auth) {
    if (!$auth->hasPermission('view_transactions')) {
        json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
    }

    // Get single or all pengeluaran
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $db->prepare("SELECT * FROM v_laporan_pengeluaran WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            json_response(['success' => false, 'message' => 'Pengeluaran tidak ditemukan'], 404);
        }

        $data = $result->fetch_assoc();
        json_response(['success' => true, 'data' => $data]);

    } else {
        // Get all pengeluaran with filters
        $kegiatan_id = $_GET['kegiatan_id'] ?? null;
        $kategori_biaya_id = $_GET['kategori_biaya_id'] ?? null;
        $klasifikasi = $_GET['klasifikasi'] ?? null;
        $start_date = $_GET['start_date'] ?? null;
        $end_date = $_GET['end_date'] ?? null;
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
        $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;

        $query = "SELECT * FROM v_laporan_pengeluaran WHERE 1=1";
        $params = [];
        $types = "";

        if ($kegiatan_id) {
            $query .= " AND kegiatan_id = ?";
            $params[] = $kegiatan_id;
            $types .= "i";
        }

        if ($kategori_biaya_id) {
            $query .= " AND kategori_biaya_id = ?";
            $params[] = $kategori_biaya_id;
            $types .= "i";
        }

        if ($klasifikasi) {
            $query .= " AND klasifikasi = ?";
            $params[] = $klasifikasi;
            $types .= "s";
        }

        if ($start_date && $end_date) {
            $query .= " AND tanggal BETWEEN ? AND ?";
            $params[] = $start_date;
            $params[] = $end_date;
            $types .= "ss";
        }

        $query .= " ORDER BY tanggal DESC, created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= "ii";

        $stmt = $db->prepare($query);

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }

        // Get total count
        $count_query = "SELECT COUNT(*) as total FROM pengeluaran WHERE 1=1";
        $count_params = [];
        $count_types = "";

        if ($kegiatan_id) {
            $count_query .= " AND kegiatan_id = ?";
            $count_params[] = $kegiatan_id;
            $count_types .= "i";
        }

        if ($kategori_biaya_id) {
            $count_query .= " AND kategori_biaya_id = ?";
            $count_params[] = $kategori_biaya_id;
            $count_types .= "i";
        }

        if ($klasifikasi) {
            $count_query .= " AND klasifikasi = ?";
            $count_params[] = $klasifikasi;
            $count_types .= "s";
        }

        if ($start_date && $end_date) {
            $count_query .= " AND tanggal BETWEEN ? AND ?";
            $count_params[] = $start_date;
            $count_params[] = $end_date;
            $count_types .= "ss";
        }

        $count_stmt = $db->prepare($count_query);
        if (!empty($count_params)) {
            $count_stmt->bind_param($count_types, ...$count_params);
        }
        $count_stmt->execute();
        $total = $count_stmt->get_result()->fetch_assoc()['total'];

        json_response([
            'success' => true,
            'data' => $data,
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset
        ]);
    }
}

function handlePost($db, $auth) {
    if (!$auth->hasPermission('create_transactions')) {
        json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
    }

    $input = json_decode(file_get_contents('php://input'), true);

    $kegiatan_id = intval($input['kegiatan_id'] ?? 0);
    $kategori_biaya_id = intval($input['kategori_biaya_id'] ?? 0);
    $tanggal = sanitize_input($input['tanggal'] ?? '');
    $klasifikasi = sanitize_input($input['klasifikasi'] ?? '');
    $jumlah = floatval($input['jumlah'] ?? 0);
    $keterangan = sanitize_input($input['keterangan'] ?? '');
    $bukti_nota = sanitize_input($input['bukti_nota'] ?? '');
    $user_id = $auth->getCurrentUser()['id'];

    // Validation
    if ($kegiatan_id === 0) {
        json_response(['success' => false, 'message' => 'Kegiatan harus dipilih'], 400);
    }

    if ($kategori_biaya_id === 0) {
        json_response(['success' => false, 'message' => 'Kategori biaya harus dipilih'], 400);
    }

    if (empty($tanggal)) {
        json_response(['success' => false, 'message' => 'Tanggal harus diisi'], 400);
    }

    if (!in_array($klasifikasi, ['langsung', 'tidak_langsung'])) {
        json_response(['success' => false, 'message' => 'Klasifikasi tidak valid'], 400);
    }

    if ($jumlah <= 0) {
        json_response(['success' => false, 'message' => 'Jumlah harus lebih dari 0'], 400);
    }

    // Check if kegiatan exists
    $stmt = $db->prepare("SELECT id FROM kegiatan WHERE id = ? AND status = 'aktif'");
    $stmt->bind_param("i", $kegiatan_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        json_response(['success' => false, 'message' => 'Kegiatan tidak ditemukan atau tidak aktif'], 400);
    }

    // Check if kategori exists and klasifikasi matches
    $stmt = $db->prepare("SELECT klasifikasi FROM kategori_biaya WHERE id = ? AND status = 'aktif'");
    $stmt->bind_param("i", $kategori_biaya_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        json_response(['success' => false, 'message' => 'Kategori biaya tidak ditemukan atau tidak aktif'], 400);
    }
    $kategori = $result->fetch_assoc();
    if ($kategori['klasifikasi'] !== $klasifikasi) {
        json_response(['success' => false, 'message' => 'Klasifikasi tidak sesuai dengan kategori biaya'], 400);
    }

    $stmt = $db->prepare("INSERT INTO pengeluaran (kegiatan_id, kategori_biaya_id, tanggal, klasifikasi, jumlah, keterangan, bukti_nota, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissdssi", $kegiatan_id, $kategori_biaya_id, $tanggal, $klasifikasi, $jumlah, $keterangan, $bukti_nota, $user_id);

    if ($stmt->execute()) {
        $new_id = $stmt->insert_id;

        // Trigger akan otomatis mencatat ke audit_log

        json_response([
            'success' => true,
            'message' => 'Pengeluaran berhasil ditambahkan',
            'id' => $new_id
        ], 201);
    } else {
        json_response(['success' => false, 'message' => 'Gagal menambahkan pengeluaran'], 500);
    }
}

function handlePut($db, $auth) {
    if (!$auth->hasPermission('edit_transactions')) {
        json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
    }

    $input = json_decode(file_get_contents('php://input'), true);

    $id = intval($input['id'] ?? 0);
    $kegiatan_id = intval($input['kegiatan_id'] ?? 0);
    $kategori_biaya_id = intval($input['kategori_biaya_id'] ?? 0);
    $tanggal = sanitize_input($input['tanggal'] ?? '');
    $klasifikasi = sanitize_input($input['klasifikasi'] ?? '');
    $jumlah = floatval($input['jumlah'] ?? 0);
    $keterangan = sanitize_input($input['keterangan'] ?? '');
    $bukti_nota = sanitize_input($input['bukti_nota'] ?? '');
    $user_id = $auth->getCurrentUser()['id'];

    if ($id === 0) {
        json_response(['success' => false, 'message' => 'ID tidak valid'], 400);
    }

    if ($kegiatan_id === 0 || $kategori_biaya_id === 0 || empty($tanggal) || $jumlah <= 0) {
        json_response(['success' => false, 'message' => 'Data tidak valid'], 400);
    }

    if (!in_array($klasifikasi, ['langsung', 'tidak_langsung'])) {
        json_response(['success' => false, 'message' => 'Klasifikasi tidak valid'], 400);
    }

    $stmt = $db->prepare("UPDATE pengeluaran SET kegiatan_id = ?, kategori_biaya_id = ?, tanggal = ?, klasifikasi = ?, jumlah = ?, keterangan = ?, bukti_nota = ?, user_id = ? WHERE id = ?");
    $stmt->bind_param("iissdssii", $kegiatan_id, $kategori_biaya_id, $tanggal, $klasifikasi, $jumlah, $keterangan, $bukti_nota, $user_id, $id);

    if ($stmt->execute()) {
        // Trigger akan otomatis mencatat ke audit_log

        json_response([
            'success' => true,
            'message' => 'Pengeluaran berhasil diupdate'
        ]);
    } else {
        json_response(['success' => false, 'message' => 'Gagal mengupdate pengeluaran'], 500);
    }
}

function handleDelete($db, $auth) {
    if (!$auth->hasPermission('delete_transactions')) {
        json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? $_GET['id'] ?? 0);

    if ($id === 0) {
        json_response(['success' => false, 'message' => 'ID tidak valid'], 400);
    }

    $stmt = $db->prepare("DELETE FROM pengeluaran WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        // Trigger akan otomatis mencatat ke audit_log

        json_response([
            'success' => true,
            'message' => 'Pengeluaran berhasil dihapus'
        ]);
    } else {
        json_response(['success' => false, 'message' => 'Gagal menghapus pengeluaran'], 500);
    }
}
