<?php
require_once __DIR__ . '/../config/config.php';

class UserManager {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function login($username, $password) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ? AND status = 'active'");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['window_number'] = $user['window_number'];
            
            $this->db->query("UPDATE users SET last_login = NOW() WHERE id = {$user['id']}");
            logActivity($user['id'], 'login', 'User logged in');
            
            return ['success' => true, 'user' => $user];
        }
        
        return ['success' => false, 'error' => 'Invalid credentials or account inactive'];
    }
    
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            logActivity($_SESSION['user_id'], 'logout', 'User logged out');
        }
        session_destroy();
        return true;
    }
    
    public function register($data, $createdBy = null) {
        if ($this->usernameExists($data['username'])) {
            return ['success' => false, 'error' => 'Username already exists'];
        }
        
        if ($this->emailExists($data['email'])) {
            return ['success' => false, 'error' => 'Email already exists'];
        }
        
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $stmt = $this->db->prepare("
            INSERT INTO users (username, email, password, full_name, role, status, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $status = $data['status'] ?? 'active';
        $stmt->bind_param("ssssssi", 
            $data['username'],
            $data['email'],
            $hashedPassword,
            $data['full_name'],
            $data['role'],
            $status,
            $createdBy
        );
        
        if ($stmt->execute()) {
            $userId = $this->db->lastInsertId();
            logActivity($createdBy, 'create_user', "Created user: {$data['username']}");
            return ['success' => true, 'user_id' => $userId];
        }
        
        return ['success' => false, 'error' => 'Failed to create user'];
    }
    
    public function updateUser($userId, $data) {
        $updates = [];
        $params = [];
        $types = "";
        
        if (isset($data['email'])) {
            $updates[] = "email = ?";
            $params[] = $data['email'];
            $types .= "s";
        }
        
        if (isset($data['full_name'])) {
            $updates[] = "full_name = ?";
            $params[] = $data['full_name'];
            $types .= "s";
        }
        
        if (isset($data['role'])) {
            $updates[] = "role = ?";
            $params[] = $data['role'];
            $types .= "s";
        }
        
        if (isset($data['status'])) {
            $updates[] = "status = ?";
            $params[] = $data['status'];
            $types .= "s";
        }
        
        if (isset($data['window_number'])) {
            $updates[] = "window_number = ?";
            $params[] = $data['window_number'];
            $types .= "i";
        }
        
        if (isset($data['password']) && !empty($data['password'])) {
            $updates[] = "password = ?";
            $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
            $types .= "s";
        }
        
        if (empty($updates)) {
            return ['success' => false, 'error' => 'No fields to update'];
        }
        
        $params[] = $userId;
        $types .= "i";
        
        $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'] ?? null, 'update_user', "Updated user ID: $userId");
            return ['success' => true];
        }
        
        return ['success' => false, 'error' => 'Failed to update user'];
    }
    
    public function deleteUser($userId) {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = ? AND role != 'superadmin'");
        $stmt->bind_param("i", $userId);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            logActivity($_SESSION['user_id'] ?? null, 'delete_user', "Deleted user ID: $userId");
            return ['success' => true];
        }
        
        return ['success' => false, 'error' => 'Failed to delete user or user is superadmin'];
    }
    
    public function suspendUser($userId) {
        return $this->updateUser($userId, ['status' => 'suspended']);
    }
    
    public function activateUser($userId) {
        return $this->updateUser($userId, ['status' => 'active']);
    }
    
    public function getUserById($userId) {
        $stmt = $this->db->prepare("SELECT id, username, email, full_name, role, status, window_number, created_at, last_login FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function getAllUsers($role = null) {
        $sql = "SELECT id, username, email, full_name, role, status, window_number, created_at, last_login FROM users";
        if ($role) {
            $sql .= " WHERE role = '$role'";
        }
        $sql .= " ORDER BY created_at DESC";
        
        $result = $this->db->query($sql);
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        return $users;
    }
    
    public function getAdmins() {
        return $this->getAllUsers('admin');
    }
    
    public function usernameExists($username) {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }
    
    public function emailExists($email) {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }
    
    public function changePassword($userId, $currentPassword, $newPassword) {
        $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        if (!$user || !password_verify($currentPassword, $user['password'])) {
            return ['success' => false, 'error' => 'Current password is incorrect'];
        }
        
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashedPassword, $userId);
        
        if ($stmt->execute()) {
            logActivity($userId, 'change_password', 'Password changed');
            return ['success' => true];
        }
        
        return ['success' => false, 'error' => 'Failed to change password'];
    }
    
    public function resetPassword($userId, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashedPassword, $userId);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'] ?? null, 'reset_password', "Reset password for user ID: $userId");
            return ['success' => true];
        }
        
        return ['success' => false, 'error' => 'Failed to reset password'];
    }
}
?>
