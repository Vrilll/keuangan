<?php
/**
 * Authentication & Session Management
 * Sistem Laporan Keuangan Swadaya Orangtua Siswa
 * SMP Asy Syarifiyah Tarogong
 */

require_once 'config.php';

class Auth {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();

        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Check session timeout
        $this->checkSessionTimeout();
    }

    /**
     * Login user
     */
    public function login($username, $password) {
        try {
            // Sanitize input
            $username = sanitize_input($username);

            // Query user
            $stmt = $this->db->prepare("SELECT id, username, password, nama_lengkap, role, email, no_hp, status FROM users WHERE username = ? AND status = 'aktif'");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                return [
                    'success' => false,
                    'message' => 'Username atau password salah'
                ];
            }

            $user = $result->fetch_assoc();

            // Verify password
            if (!password_verify($password, $user['password'])) {
                return [
                    'success' => false,
                    'message' => 'Username atau password salah'
                ];
            }

            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['no_hp'] = $user['no_hp'];
            $_SESSION['status'] = $user['status'];
            $_SESSION['last_activity'] = time();
            $_SESSION['login_time'] = time();

            // Log audit
            log_audit($user['id'], 'LOGIN');

            return [
                'success' => true,
                'message' => 'Login berhasil',
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'nama_lengkap' => $user['nama_lengkap'],
                    'role' => $user['role']
                ]
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Logout user
     */
    public function logout() {
        // Save user_id before destroying session
        $user_id = null;
        if ($this->isLoggedIn()) {
            $user_id = $_SESSION['user_id'];
        }

        // Destroy session
        session_unset();
        session_destroy();

        // Log after session is destroyed, with saved user_id
        if ($user_id) {
            log_audit($user_id, 'LOGOUT');
        }

        return [
            'success' => true,
            'message' => 'Logout berhasil'
        ];
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }

    /**
     * Check session timeout
     */
    private function checkSessionTimeout() {
        if (isset($_SESSION['last_activity'])) {
            $elapsed = time() - $_SESSION['last_activity'];

            if ($elapsed > SESSION_TIMEOUT) {
                $this->logout();
                header('Location: index.php?timeout=1');
                exit;
            }
        }

        $_SESSION['last_activity'] = time();
    }

    /**
     * Require login - redirect to login page if not logged in
     */
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: index.php');
            exit;
        }
    }

    /**
     * Check if user has specific role
     */
    public function hasRole($roles) {
        if (!$this->isLoggedIn()) {
            return false;
        }

        if (is_array($roles)) {
            return in_array($_SESSION['role'], $roles);
        }

        return $_SESSION['role'] === $roles;
    }

    /**
     * Require specific role - redirect if user doesn't have permission
     */
    public function requireRole($roles) {
        $this->requireLogin();

        if (!$this->hasRole($roles)) {
            header('Location: dashboard.php?error=access_denied');
            exit;
        }
    }

    /**
     * Get current user data
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }

        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'nama_lengkap' => $_SESSION['nama_lengkap'],
            'role' => $_SESSION['role'],
            'email' => $_SESSION['email'] ?? null,
            'no_hp' => $_SESSION['no_hp'] ?? null,
            'status' => $_SESSION['status'] ?? 'aktif'
        ];
    }

    /**
     * Get user role display name
     */
    public function getRoleDisplayName($role = null) {
        $role = $role ?? $_SESSION['role'] ?? '';

        $roles = [
            'operator' => 'Operator',
            'bendahara' => 'Bendahara',
            'kepala_sekolah' => 'Kepala Sekolah',
            'yayasan' => 'Yayasan'
        ];

        return $roles[$role] ?? 'Unknown';
    }

    /**
     * Change password
     */
    public function changePassword($user_id, $old_password, $new_password) {
        try {
            // Get current password
            $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                return [
                    'success' => false,
                    'message' => 'User tidak ditemukan'
                ];
            }

            $user = $result->fetch_assoc();

            // Verify old password
            if (!password_verify($old_password, $user['password'])) {
                return [
                    'success' => false,
                    'message' => 'Password lama salah'
                ];
            }

            // Hash new password
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);

            // Update password
            $stmt = $this->db->prepare("UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->bind_param("si", $new_password_hash, $user_id);
            $stmt->execute();

            // Log audit
            log_audit($user_id, 'CHANGE_PASSWORD', 'users', $user_id);

            return [
                'success' => true,
                'message' => 'Password berhasil diubah'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Update profile
     */
    public function updateProfile($user_id, $data) {
        try {
            $nama_lengkap = sanitize_input($data['nama_lengkap'] ?? '');
            $email = sanitize_input($data['email'] ?? '');
            $no_hp = sanitize_input($data['no_hp'] ?? '');

            if (empty($nama_lengkap)) {
                return [
                    'success' => false,
                    'message' => 'Nama lengkap harus diisi'
                ];
            }

            $stmt = $this->db->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->bind_param("sssi", $nama_lengkap, $email, $no_hp, $user_id);
            $stmt->execute();

            // Update session
            if ($_SESSION['user_id'] == $user_id) {
                $_SESSION['nama_lengkap'] = $nama_lengkap;
                $_SESSION['email'] = $email;
                $_SESSION['no_hp'] = $no_hp;
            }

            // Log audit
            log_audit($user_id, 'UPDATE_PROFILE', 'users', $user_id);

            return [
                'success' => true,
                'message' => 'Profile berhasil diupdate'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get role permissions
     */
    public function getPermissions($role = null) {
        $role = $role ?? $_SESSION['role'] ?? '';

        $permissions = [
            'operator' => [
                'view_dashboard' => true,
                'view_master_data' => true,
                'create_master_data' => true,
                'edit_master_data' => true,
                'delete_master_data' => true,
                'view_transactions' => true,
                'create_transactions' => true,
                'edit_transactions' => true,
                'delete_transactions' => true,
                'view_reports' => true,
                'export_reports' => true,
                'view_settings' => true,
                'edit_settings' => true,
                'manage_users' => true,
                'backup_database' => true,
                'view_audit_log' => true
            ],
            'bendahara' => [
                'view_dashboard' => true,
                'view_master_data' => true,
                'create_master_data' => false,
                'edit_master_data' => false,
                'delete_master_data' => false,
                'view_transactions' => true,
                'create_transactions' => true,
                'edit_transactions' => true,
                'delete_transactions' => false,
                'view_reports' => true,
                'export_reports' => true,
                'view_settings' => false,
                'edit_settings' => false,
                'manage_users' => false,
                'backup_database' => false,
                'view_audit_log' => false
            ],
            'kepala_sekolah' => [
                'view_dashboard' => true,
                'view_master_data' => true,
                'create_master_data' => false,
                'edit_master_data' => false,
                'delete_master_data' => false,
                'view_transactions' => true,
                'create_transactions' => false,
                'edit_transactions' => false,
                'delete_transactions' => false,
                'view_reports' => true,
                'export_reports' => true,
                'view_settings' => false,
                'edit_settings' => false,
                'manage_users' => false,
                'backup_database' => false,
                'view_audit_log' => true
            ],
            'yayasan' => [
                'view_dashboard' => true,
                'view_master_data' => true,
                'create_master_data' => false,
                'edit_master_data' => false,
                'delete_master_data' => false,
                'view_transactions' => true,
                'create_transactions' => false,
                'edit_transactions' => false,
                'delete_transactions' => false,
                'view_reports' => true,
                'export_reports' => true,
                'view_settings' => false,
                'edit_settings' => false,
                'manage_users' => false,
                'backup_database' => false,
                'view_audit_log' => true
            ]
        ];

        return $permissions[$role] ?? [];
    }

    /**
     * Check if user has permission
     */
    public function hasPermission($permission) {
        if (!$this->isLoggedIn()) {
            return false;
        }

        $permissions = $this->getPermissions();
        return $permissions[$permission] ?? false;
    }
}

// Initialize Auth
$auth = new Auth();
