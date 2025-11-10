<?php
/**
 * API Kegiatan (Activities)
 * CRUD operations for kegiatan table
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
    // Get single or all kegiatan
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $db->prepare("SELECT * FROM kegiatan WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            json_response(['success' => false, 'message' => 'Kegiatan tidak ditemukan'], 404);
        }

        $data = $result->fetch_assoc();
        json_response(['success' => true, 'data' => $data]);

    } else {
        // Get all kegiatan with filters
        $status = $_GET['status'] ?? null;
        $periode = $_GET['periode'] ?? null;

        $query = "SELECT * FROM kegiatan WHERE 1=1";
        $params = [];
        $types = "";

        if ($status) {
            $query .= " AND status = ?";
            $params[] = $status;
            $types .= "s";
        }

        if ($periode) {
            $query .= " AND periode = ?";
            $params[] = $periode;
            $types .= "s";
        }

        $query .= " ORDER BY created_at DESC";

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

        json_response(['success' => true, 'data' => $data]);
    }
}

function handlePost($db, $auth) {
    // Create new kegiatan
    if (!$auth->hasPermission('create_master_data')) {
        json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
    }

    $input = json_decode(file_get_contents('php://input'), true);

    $nama_kegiatan = sanitize_input($input['nama_kegiatan'] ?? '');
    $deskripsi = sanitize_input($input['deskripsi'] ?? '');
    $periode = sanitize_input($input['periode'] ?? '');
    $tahun_ajaran = sanitize_input($input['tahun_ajaran'] ?? '');
    $target_anggaran = floatval($input['target_anggaran'] ?? 0);
    $status = sanitize_input($input['status'] ?? 'aktif');

    if (empty($nama_kegiatan)) {
        json_response(['success' => false, 'message' => 'Nama kegiatan harus diisi'], 400);
    }

    $stmt = $db->prepare("INSERT INTO kegiatan (nama_kegiatan, deskripsi, periode, tahun_ajaran, target_anggaran, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssds", $nama_kegiatan, $deskripsi, $periode, $tahun_ajaran, $target_anggaran, $status);

    if ($stmt->execute()) {
        $new_id = $stmt->insert_id;

        log_audit($auth->getCurrentUser()['id'], 'CREATE', 'kegiatan', $new_id, null, [
            'nama_kegiatan' => $nama_kegiatan,
            'periode' => $periode
        ]);

        json_response([
            'success' => true,
            'message' => 'Kegiatan berhasil ditambahkan',
            'id' => $new_id
        ], 201);
    } else {
        json_response(['success' => false, 'message' => 'Gagal menambahkan kegiatan'], 500);
    }
}

function handlePut($db, $auth) {
    // Update kegiatan
    if (!$auth->hasPermission('edit_master_data')) {
        json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
    }

    $input = json_decode(file_get_contents('php://input'), true);

    $id = intval($input['id'] ?? 0);
    $nama_kegiatan = sanitize_input($input['nama_kegiatan'] ?? '');
    $deskripsi = sanitize_input($input['deskripsi'] ?? '');
    $periode = sanitize_input($input['periode'] ?? '');
    $tahun_ajaran = sanitize_input($input['tahun_ajaran'] ?? '');
    $target_anggaran = floatval($input['target_anggaran'] ?? 0);
    $status = sanitize_input($input['status'] ?? 'aktif');

    if ($id === 0) {
        json_response(['success' => false, 'message' => 'ID tidak valid'], 400);
    }

    if (empty($nama_kegiatan)) {
        json_response(['success' => false, 'message' => 'Nama kegiatan harus diisi'], 400);
    }

    // Get old values
    $stmt = $db->prepare("SELECT * FROM kegiatan WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $old_data = $stmt->get_result()->fetch_assoc();

    $stmt = $db->prepare("UPDATE kegiatan SET nama_kegiatan = ?, deskripsi = ?, periode = ?, tahun_ajaran = ?, target_anggaran = ?, status = ? WHERE id = ?");
    $stmt->bind_param("ssssdsi", $nama_kegiatan, $deskripsi, $periode, $tahun_ajaran, $target_anggaran, $status, $id);

    if ($stmt->execute()) {
        log_audit($auth->getCurrentUser()['id'], 'UPDATE', 'kegiatan', $id, $old_data, [
            'nama_kegiatan' => $nama_kegiatan,
            'periode' => $periode,
            'status' => $status
        ]);

        json_response([
            'success' => true,
            'message' => 'Kegiatan berhasil diupdate'
        ]);
    } else {
        json_response(['success' => false, 'message' => 'Gagal mengupdate kegiatan'], 500);
    }
}

function handleDelete($db, $auth) {
    // Delete kegiatan
    if (!$auth->hasPermission('delete_master_data')) {
        json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? $_GET['id'] ?? 0);

    if ($id === 0) {
        json_response(['success' => false, 'message' => 'ID tidak valid'], 400);
    }

    // Check if kegiatan has transactions
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM pemasukan WHERE kegiatan_id = ? UNION SELECT COUNT(*) as count FROM pengeluaran WHERE kegiatan_id = ?");
    $stmt->bind_param("ii", $id, $id);
    $stmt->execute();
    $result = $stmt->get_result();

    $has_transactions = false;
    while ($row = $result->fetch_assoc()) {
        if ($row['count'] > 0) {
            $has_transactions = true;
            break;
        }
    }

    if ($has_transactions) {
        json_response(['success' => false, 'message' => 'Kegiatan tidak dapat dihapus karena memiliki transaksi'], 400);
    }

    // Get old values
    $stmt = $db->prepare("SELECT * FROM kegiatan WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $old_data = $stmt->get_result()->fetch_assoc();

    $stmt = $db->prepare("DELETE FROM kegiatan WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        log_audit($auth->getCurrentUser()['id'], 'DELETE', 'kegiatan', $id, $old_data, null);

        json_response([
            'success' => true,
            'message' => 'Kegiatan berhasil dihapus'
        ]);
    } else {
        json_response(['success' => false, 'message' => 'Gagal menghapus kegiatan'], 500);
    }
}
