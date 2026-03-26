<?php
require_once __DIR__ . '/../config/config.php';

class WindowManager {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function getAllWindows() {
        $result = $this->db->query("
            SELECT cw.*, u.full_name as assigned_user_name, qt.queue_number as current_queue
            FROM cashier_windows cw
            LEFT JOIN users u ON cw.assigned_user_id = u.id
            LEFT JOIN queue_tickets qt ON cw.current_ticket_id = qt.id
            ORDER BY cw.window_number
        ");
        
        $windows = [];
        while ($row = $result->fetch_assoc()) {
            $windows[] = $row;
        }
        return $windows;
    }
    
    public function getWindow($windowNumber) {
        $stmt = $this->db->prepare("
            SELECT cw.*, u.full_name as assigned_user_name, qt.queue_number as current_queue
            FROM cashier_windows cw
            LEFT JOIN users u ON cw.assigned_user_id = u.id
            LEFT JOIN queue_tickets qt ON cw.current_ticket_id = qt.id
            WHERE cw.window_number = ?
        ");
        $stmt->bind_param("i", $windowNumber);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function openWindow($windowNumber, $userId = null) {
        $stmt = $this->db->prepare("
            UPDATE cashier_windows 
            SET status = 'open', assigned_user_id = ?
            WHERE window_number = ?
        ");
        $stmt->bind_param("ii", $userId, $windowNumber);
        
        if ($stmt->execute()) {
            if ($userId) {
                $this->db->query("UPDATE users SET window_number = $windowNumber WHERE id = $userId");
            }
            logActivity($userId, 'open_window', "Opened window $windowNumber");
            return ['success' => true];
        }
        return ['success' => false];
    }
    
    public function closeWindow($windowNumber) {
        $window = $this->getWindow($windowNumber);
        
        if ($window && $window['current_ticket_id']) {
            return ['success' => false, 'error' => 'Cannot close window with active transaction'];
        }
        
        $stmt = $this->db->prepare("
            UPDATE cashier_windows 
            SET status = 'closed', assigned_user_id = NULL
            WHERE window_number = ?
        ");
        $stmt->bind_param("i", $windowNumber);
        
        if ($stmt->execute()) {
            $this->db->query("UPDATE users SET window_number = NULL WHERE window_number = $windowNumber");
            logActivity($_SESSION['user_id'] ?? null, 'close_window', "Closed window $windowNumber");
            return ['success' => true];
        }
        return ['success' => false];
    }
    
    public function setBreak($windowNumber) {
        $stmt = $this->db->prepare("UPDATE cashier_windows SET status = 'break' WHERE window_number = ?");
        $stmt->bind_param("i", $windowNumber);
        return $stmt->execute();
    }
    
    public function createWindow($windowNumber, $windowName = null) {
        $windowName = $windowName ?? "Window $windowNumber";
        
        $stmt = $this->db->prepare("
            INSERT INTO cashier_windows (window_number, window_name, status)
            VALUES (?, ?, 'closed')
        ");
        $stmt->bind_param("is", $windowNumber, $windowName);
        return $stmt->execute();
    }
    
    public function updateWindow($windowNumber, $data) {
        $updates = [];
        $params = [];
        $types = "";
        
        if (isset($data['window_name'])) {
            $updates[] = "window_name = ?";
            $params[] = $data['window_name'];
            $types .= "s";
        }
        
        if (isset($data['specialization'])) {
            $updates[] = "specialization = ?";
            $params[] = $data['specialization'];
            $types .= "s";
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $params[] = $windowNumber;
        $types .= "i";
        
        $sql = "UPDATE cashier_windows SET " . implode(", ", $updates) . " WHERE window_number = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }
    
    public function deleteWindow($windowNumber) {
        $stmt = $this->db->prepare("DELETE FROM cashier_windows WHERE window_number = ? AND status = 'closed'");
        $stmt->bind_param("i", $windowNumber);
        return $stmt->execute() && $stmt->affected_rows > 0;
    }
    
    public function getOpenWindowsCount() {
        $result = $this->db->query("SELECT COUNT(*) as count FROM cashier_windows WHERE status = 'open'");
        return $result->fetch_assoc()['count'];
    }
    
    public function getAvailableWindows() {
        $result = $this->db->query("
            SELECT * FROM cashier_windows 
            WHERE status = 'open' AND current_ticket_id IS NULL
            ORDER BY window_number
        ");
        
        $windows = [];
        while ($row = $result->fetch_assoc()) {
            $windows[] = $row;
        }
        return $windows;
    }
}
?>
