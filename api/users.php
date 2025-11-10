<?php
/**
 * API Users Management
 * CRUD operations for users table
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
    // Check for special actions
    if (isset($_GET['action'])) {
        $action = $_GET['action'];

        if ($action === 'change_password') {
            handleChangePassword($db, $auth);
            exit;
        } elseif ($action === 'update_profile') {
            handleUpdateProfile($db, $auth);
            exit;
        }
    }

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
    // Get single or all users
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);

        // User can view own profile or operator can view all
        if ($id !== $auth->getCurrentUser()['id'] && !$auth->hasPermission('manage_users')) {
            json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
        }

        $stmt = $db->prepare("SELECT id, username, nama_lengkap, role, email, no_hp, status, created_at, updated_at FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            json_response(['success' => false, 'message' => 'User tidak ditemukan'], 404);
        }

        $data = $result->fetch_assoc();
        json_response(['success' => true, 'data' => $data]);

    } else {
        // Only operator can list all users
        if (!$auth->hasPermission('manage_users')) {
            json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
        }

        $status = $_GET['status'] ?? null;
        $role = $_GET['role'] ?? null;

        $query = "SELECT id, username, nama_lengkap, role, email, no_hp, status, created_at, updated_at FROM users WHERE 1=1";
        $params = [];
        $types = "";

        if ($status) {
            $query .= " AND status = ?";
            $params[] = $status;
            $types .= "s";
        }

        if ($role) {
            $query .= " AND role = ?";
            $params[] = $role;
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
    if (!$auth->hasPermission('manage_users')) {
        json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
    }

    $input = json_decode(file_get_contents('php://input'), true);

    $username = sanitize_input($input['username'] ?? '');
    $password = $input['password'] ?? '';
    $nama_lengkap = sanitize_input($input['nama_lengkap'] ?? '');
    $role = sanitize_input($input['role'] ?? '');
    $email = sanitize_input($input['email'] ?? '');
    $no_hp = sanitize_input($input['no_hp'] ?? '');
    $status = sanitize_input($input['status'] ?? 'aktif');

    // Validation
    if (empty($username) || empty($password) || empty($nama_lengkap) || empty($role)) {
        json_response(['success' => false, 'message' => 'Username, password, nama lengkap, dan role harus diisi'], 400);
    }

    if (strlen($password) < 8) {
        json_response(['success' => false, 'message' => 'Password minimal 8 karakter'], 400);
    }

    if (!in_array($role, ['operator', 'bendahara', 'kepala_sekolah', 'yayasan'])) {
        json_response(['success' => false, 'message' => 'Role tidak valid'], 400);
    }

    // Check if username already exists
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result['count'] > 0) {
        json_response(['success' => false, 'message' => 'Username tidak tersedia atau sudah digunakan'], 400);
    }

    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $db->prepare("INSERT INTO users (username, password, nama_lengkap, role, email, no_hp, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $username, $password_hash, $nama_lengkap, $role, $email, $no_hp, $status);

    if ($stmt->execute()) {
        $new_id = $stmt->insert_id;

        log_audit($auth->getCurrentUser()['id'], 'CREATE_USER', 'users', $new_id, null, [
            'username' => $username,
            'nama_lengkap' => $nama_lengkap,
            'role' => $role
        ]);

        json_response([
            'success' => true,
            'message' => 'Akun pengguna berhasil dibuat',
            'id' => $new_id
        ], 201);
    } else {
        json_response(['success' => false, 'message' => 'Gagal membuat akun pengguna'], 500);
    }
}

function handlePut($db, $auth) {
    if (!$auth->hasPermission('manage_users')) {
        json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
    }

    $input = json_decode(file_get_contents('php://input'), true);

    $id = intval($input['id'] ?? 0);
    $username = sanitize_input($input['username'] ?? '');
    $nama_lengkap = sanitize_input($input['nama_lengkap'] ?? '');
    $role = sanitize_input($input['role'] ?? '');
    $email = sanitize_input($input['email'] ?? '');
    $no_hp = sanitize_input($input['no_hp'] ?? '');
    $status = sanitize_input($input['status'] ?? 'aktif');
    $password = $input['password'] ?? null;

    if ($id === 0) {
        json_response(['success' => false, 'message' => 'ID tidak valid'], 400);
    }

    if (empty($username) || empty($nama_lengkap) || empty($role)) {
        json_response(['success' => false, 'message' => 'Username, nama lengkap, dan role harus diisi'], 400);
    }

    // Get old values
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $old_data = $stmt->get_result()->fetch_assoc();

    // Check if username changed and already exists
    if ($username !== $old_data['username']) {
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE username = ? AND id != ?");
        $stmt->bind_param("si", $username, $id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        if ($result['count'] > 0) {
            json_response(['success' => false, 'message' => 'Username tidak tersedia atau sudah digunakan'], 400);
        }
    }

    // Build update query
    if ($password && strlen($password) >= 8) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET username = ?, password = ?, nama_lengkap = ?, role = ?, email = ?, no_hp = ?, status = ? WHERE id = ?");
        $stmt->bind_param("sssssssi", $username, $password_hash, $nama_lengkap, $role, $email, $no_hp, $status, $id);
    } else {
        $stmt = $db->prepare("UPDATE users SET username = ?, nama_lengkap = ?, role = ?, email = ?, no_hp = ?, status = ? WHERE id = ?");
        $stmt->bind_param("ssssssi", $username, $nama_lengkap, $role, $email, $no_hp, $status, $id);
    }

    if ($stmt->execute()) {
        log_audit($auth->getCurrentUser()['id'], 'UPDATE_USER', 'users', $id, [
            'username' => $old_data['username'],
            'role' => $old_data['role'],
            'status' => $old_data['status']
        ], [
            'username' => $username,
            'role' => $role,
            'status' => $status
        ]);

        json_response([
            'success' => true,
            'message' => 'Data pengguna berhasil diupdate'
        ]);
    } else {
        json_response(['success' => false, 'message' => 'Gagal mengupdate data pengguna'], 500);
    }
}

function handleDelete($db, $auth) {
    if (!$auth->hasPermission('manage_users')) {
        json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? $_GET['id'] ?? 0);
    $current_user_id = $auth->getCurrentUser()['id'];

    if ($id === 0) {
        json_response(['success' => false, 'message' => 'ID tidak valid'], 400);
    }

    // Cannot delete self
    if ($id === $current_user_id) {
        json_response(['success' => false, 'message' => 'Tidak dapat menghapus akun sendiri'], 400);
    }

    // Check if user has transactions
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM pemasukan WHERE user_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $pemasukan_count = $stmt->get_result()->fetch_assoc()['count'];

    $stmt = $db->prepare("SELECT COUNT(*) as count FROM pengeluaran WHERE user_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $pengeluaran_count = $stmt->get_result()->fetch_assoc()['count'];

    if ($pemasukan_count > 0 || $pengeluaran_count > 0) {
        json_response(['success' => false, 'message' => 'User tidak dapat dihapus karena memiliki data transaksi. Gunakan fitur nonaktifkan user.'], 400);
    }

    // Get old values
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $old_data = $stmt->get_result()->fetch_assoc();

    // Soft delete - set status to nonaktif instead of hard delete
    $stmt = $db->prepare("UPDATE users SET status = 'nonaktif' WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        log_audit($current_user_id, 'DEACTIVATE_USER', 'users', $id, $old_data, ['status' => 'nonaktif']);

        json_response([
            'success' => true,
            'message' => 'User berhasil dinonaktifkan'
        ]);
    } else {
        json_response(['success' => false, 'message' => 'Gagal menonaktifkan user'], 500);
    }
}

function handleChangePassword($db, $auth) {
    $input = json_decode(file_get_contents('php://input'), true);

    $user_id = $auth->getCurrentUser()['id'];
    $old_password = $input['old_password'] ?? '';
    $new_password = $input['new_password'] ?? '';
    $confirm_password = $input['confirm_password'] ?? '';

    // Validation
    if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
        json_response(['success' => false, 'message' => 'Semua field harus diisi'], 400);
    }

    if (strlen($new_password) < 8) {
        json_response(['success' => false, 'message' => 'Password minimal 8 karakter'], 400);
    }

    if ($new_password !== $confirm_password) {
        json_response(['success' => false, 'message' => 'Password dan konfirmasi password tidak cocok'], 400);
    }

    // Get current password hash
    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        json_response(['success' => false, 'message' => 'User tidak ditemukan'], 404);
    }

    $user = $result->fetch_assoc();

    // Verify old password
    if (!password_verify($old_password, $user['password'])) {
        json_response(['success' => false, 'message' => 'Password lama salah'], 400);
    }

    // Hash new password
    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);

    // Update password
    $stmt = $db->prepare("UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->bind_param("si", $new_password_hash, $user_id);

    if ($stmt->execute()) {
        log_audit($user_id, 'CHANGE_PASSWORD', 'users', $user_id);

        json_response([
            'success' => true,
            'message' => 'Password berhasil diubah'
        ]);
    } else {
        json_response(['success' => false, 'message' => 'Gagal mengubah password'], 500);
    }
}

function handleUpdateProfile($db, $auth) {
    $input = json_decode(file_get_contents('php://input'), true);

    $user_id = $auth->getCurrentUser()['id'];
    $nama_lengkap = sanitize_input($input['nama_lengkap'] ?? '');
    $email = sanitize_input($input['email'] ?? '');
    $no_hp = sanitize_input($input['no_hp'] ?? '');

    if (empty($nama_lengkap)) {
        json_response(['success' => false, 'message' => 'Nama lengkap harus diisi'], 400);
    }

    $stmt = $db->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->bind_param("sssi", $nama_lengkap, $email, $no_hp, $user_id);

    if ($stmt->execute()) {
        // Update session
        $_SESSION['nama_lengkap'] = $nama_lengkap;
        $_SESSION['email'] = $email;
        $_SESSION['no_hp'] = $no_hp;

        log_audit($user_id, 'UPDATE_PROFILE', 'users', $user_id);

        json_response([
            'success' => true,
            'message' => 'Profile berhasil diupdate'
        ]);
    } else {
        json_response(['success' => false, 'message' => 'Gagal mengupdate profile'], 500);
    }
}
