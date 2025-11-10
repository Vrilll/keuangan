<?php
/**
 * API Audit Log
 * View audit log activities
 */

require_once '../config.php';
require_once '../auth.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    json_response(['success' => false, 'message' => 'Unauthorized'], 401);
}

// Check permission
if (!$auth->hasPermission('view_audit_log')) {
    json_response(['success' => false, 'message' => 'Tidak memiliki akses'], 403);
}

$db = Database::getInstance()->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        handleGet($db);
    } else {
        json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}

function handleGet($db) {
    // Get filters
    $user_id = $_GET['user_id'] ?? null;
    $action = $_GET['action'] ?? null;
    $table_name = $_GET['table_name'] ?? null;
    $start_date = $_GET['start_date'] ?? null;
    $end_date = $_GET['end_date'] ?? null;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
    $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;

    // Build query
    $query = "
        SELECT
            al.id,
            al.user_id,
            u.username,
            u.nama_lengkap,
            u.role,
            al.action,
            al.table_name,
            al.record_id,
            al.old_values,
            al.new_values,
            al.ip_address,
            al.user_agent,
            al.created_at
        FROM audit_log al
        LEFT JOIN users u ON al.user_id = u.id
        WHERE 1=1
    ";

    $params = [];
    $types = "";

    if ($user_id) {
        $query .= " AND al.user_id = ?";
        $params[] = $user_id;
        $types .= "i";
    }

    if ($action) {
        $query .= " AND al.action = ?";
        $params[] = $action;
        $types .= "s";
    }

    if ($table_name) {
        $query .= " AND al.table_name = ?";
        $params[] = $table_name;
        $types .= "s";
    }

    if ($start_date && $end_date) {
        $query .= " AND DATE(al.created_at) BETWEEN ? AND ?";
        $params[] = $start_date;
        $params[] = $end_date;
        $types .= "ss";
    }

    $query .= " ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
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
        // Decode JSON values
        if ($row['old_values']) {
            $row['old_values'] = json_decode($row['old_values'], true);
        }
        if ($row['new_values']) {
            $row['new_values'] = json_decode($row['new_values'], true);
        }

        $data[] = $row;
    }

    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM audit_log WHERE 1=1";
    $count_params = [];
    $count_types = "";

    if ($user_id) {
        $count_query .= " AND user_id = ?";
        $count_params[] = $user_id;
        $count_types .= "i";
    }

    if ($action) {
        $count_query .= " AND action = ?";
        $count_params[] = $action;
        $count_types .= "s";
    }

    if ($table_name) {
        $count_query .= " AND table_name = ?";
        $count_params[] = $table_name;
        $count_types .= "s";
    }

    if ($start_date && $end_date) {
        $count_query .= " AND DATE(created_at) BETWEEN ? AND ?";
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

    // Get statistics
    $stats = [];

    // Total logs today
    $today_query = "SELECT COUNT(*) as total FROM audit_log WHERE DATE(created_at) = CURDATE()";
    $stats['today'] = $db->query($today_query)->fetch_assoc()['total'];

    // Total logs this week
    $week_query = "SELECT COUNT(*) as total FROM audit_log WHERE YEARWEEK(created_at) = YEARWEEK(NOW())";
    $stats['this_week'] = $db->query($week_query)->fetch_assoc()['total'];

    // Total logs this month
    $month_query = "SELECT COUNT(*) as total FROM audit_log WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())";
    $stats['this_month'] = $db->query($month_query)->fetch_assoc()['total'];

    // Most active users (top 5)
    $active_users_query = "
        SELECT
            u.nama_lengkap,
            u.role,
            COUNT(*) as activity_count
        FROM audit_log al
        JOIN users u ON al.user_id = u.id
        GROUP BY al.user_id, u.nama_lengkap, u.role
        ORDER BY activity_count DESC
        LIMIT 5
    ";
    $active_users_result = $db->query($active_users_query);
    $stats['most_active_users'] = [];
    while ($row = $active_users_result->fetch_assoc()) {
        $stats['most_active_users'][] = $row;
    }

    // Activity by action type
    $action_stats_query = "
        SELECT
            action,
            COUNT(*) as count
        FROM audit_log
        GROUP BY action
        ORDER BY count DESC
    ";
    $action_stats_result = $db->query($action_stats_query);
    $stats['by_action'] = [];
    while ($row = $action_stats_result->fetch_assoc()) {
        $stats['by_action'][] = $row;
    }

    json_response([
        'success' => true,
        'data' => $data,
        'total' => $total,
        'limit' => $limit,
        'offset' => $offset,
        'statistics' => $stats
    ]);
}
