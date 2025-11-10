<?php
/**
 * API Kategori Biaya (Cost Categories)
 * CRUD operations for kategori_biaya table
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
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $db->prepare("SELECT * FROM kategori_biaya WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            json_response(['success' => false, 'message' => 'Kategori biaya tidak ditemukan'], 404);
        }

        $data = $result->fetch_assoc();
        json_response(['success' => true, 'data' => $data]);

    } else {
        $status = $_GET['status'] ?? null;
        $klasifikasi = $_GET['klasifikasi'] ?? null;

        $query = "SELECT * FROM kategori_biaya WHERE 1=1";
        $params = [];
        $types = "";

        if ($status) {
            $query .= " AND status = ?";
            $params[] = $status;
            $types .= "s";
        }

        if ($klasifikasi) {
            $query .= " AND klasifikasi = ?";
            $params[] = $klasifikasi;
            $types .= "s";
        }

        $query .= " ORDER BY klasifikasi, nama_kategori";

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
    if (!$auth->hasPermission('create_master_data')) {
        json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
    }

    $input = json_decode(file_get_contents('php://input'), true);

    $nama_kategori = sanitize_input($input['nama_kategori'] ?? '');
    $klasifikasi = sanitize_input($input['klasifikasi'] ?? '');
    $deskripsi = sanitize_input($input['deskripsi'] ?? '');
    $status = sanitize_input($input['status'] ?? 'aktif');

    if (empty($nama_kategori) || empty($klasifikasi)) {
        json_response(['success' => false, 'message' => 'Nama kategori dan klasifikasi harus diisi'], 400);
    }

    if (!in_array($klasifikasi, ['langsung', 'tidak_langsung'])) {
        json_response(['success' => false, 'message' => 'Klasifikasi tidak valid'], 400);
    }

    $stmt = $db->prepare("INSERT INTO kategori_biaya (nama_kategori, klasifikasi, deskripsi, status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $nama_kategori, $klasifikasi, $deskripsi, $status);

    if ($stmt->execute()) {
        $new_id = $stmt->insert_id;

        log_audit($auth->getCurrentUser()['id'], 'CREATE', 'kategori_biaya', $new_id, null, [
            'nama_kategori' => $nama_kategori,
            'klasifikasi' => $klasifikasi
        ]);

        json_response([
            'success' => true,
            'message' => 'Kategori biaya berhasil ditambahkan',
            'id' => $new_id
        ], 201);
    } else {
        json_response(['success' => false, 'message' => 'Gagal menambahkan kategori biaya'], 500);
    }
}

function handlePut($db, $auth) {
    if (!$auth->hasPermission('edit_master_data')) {
        json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
    }

    $input = json_decode(file_get_contents('php://input'), true);

    $id = intval($input['id'] ?? 0);
    $nama_kategori = sanitize_input($input['nama_kategori'] ?? '');
    $klasifikasi = sanitize_input($input['klasifikasi'] ?? '');
    $deskripsi = sanitize_input($input['deskripsi'] ?? '');
    $status = sanitize_input($input['status'] ?? 'aktif');

    if ($id === 0) {
        json_response(['success' => false, 'message' => 'ID tidak valid'], 400);
    }

    if (empty($nama_kategori) || empty($klasifikasi)) {
        json_response(['success' => false, 'message' => 'Nama kategori dan klasifikasi harus diisi'], 400);
    }

    // Get old values
    $stmt = $db->prepare("SELECT * FROM kategori_biaya WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $old_data = $stmt->get_result()->fetch_assoc();

    $stmt = $db->prepare("UPDATE kategori_biaya SET nama_kategori = ?, klasifikasi = ?, deskripsi = ?, status = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $nama_kategori, $klasifikasi, $deskripsi, $status, $id);

    if ($stmt->execute()) {
        log_audit($auth->getCurrentUser()['id'], 'UPDATE', 'kategori_biaya', $id, $old_data, [
            'nama_kategori' => $nama_kategori,
            'klasifikasi' => $klasifikasi
        ]);

        json_response([
            'success' => true,
            'message' => 'Kategori biaya berhasil diupdate'
        ]);
    } else {
        json_response(['success' => false, 'message' => 'Gagal mengupdate kategori biaya'], 500);
    }
}

function handleDelete($db, $auth) {
    if (!$auth->hasPermission('delete_master_data')) {
        json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? $_GET['id'] ?? 0);

    if ($id === 0) {
        json_response(['success' => false, 'message' => 'ID tidak valid'], 400);
    }

    // Check if kategori has transactions
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM pengeluaran WHERE kategori_biaya_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    if ($row['count'] > 0) {
        json_response(['success' => false, 'message' => 'Kategori biaya tidak dapat dihapus karena memiliki transaksi'], 400);
    }

    // Get old values
    $stmt = $db->prepare("SELECT * FROM kategori_biaya WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $old_data = $stmt->get_result()->fetch_assoc();

    $stmt = $db->prepare("DELETE FROM kategori_biaya WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        log_audit($auth->getCurrentUser()['id'], 'DELETE', 'kategori_biaya', $id, $old_data, null);

        json_response([
            'success' => true,
            'message' => 'Kategori biaya berhasil dihapus'
        ]);
    } else {
        json_response(['success' => false, 'message' => 'Gagal menghapus kategori biaya'], 500);
    }
}
