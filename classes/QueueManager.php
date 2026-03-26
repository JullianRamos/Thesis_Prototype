<?php
require_once __DIR__ . '/../config/config.php';

class QueueManager {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function createTicket($data) {
        $queueNumber = $this->generateQueueNumber($data['priority_category_id']);
        $priorityScore = $this->calculateInitialPriority($data['transaction_type_id'], $data['priority_category_id']);
        $estimatedWait = $this->estimateWaitTime($data['transaction_type_id']);
        
        $stmt = $this->db->prepare("
            INSERT INTO queue_tickets 
            (queue_number, student_number, full_name, section, transaction_type_id, 
             payment_amount, priority_category_id, priority_score, estimated_wait_time, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'waiting')
        ");
        
        $stmt->bind_param("ssssiidis", 
            $queueNumber,
            $data['student_number'],
            $data['full_name'],
            $data['section'],
            $data['transaction_type_id'],
            $data['payment_amount'],
            $data['priority_category_id'],
            $priorityScore,
            $estimatedWait
        );
        
        if ($stmt->execute()) {
            $ticketId = $this->db->lastInsertId();
            $this->updateQueuePositions();
            return [
                'success' => true,
                'ticket_id' => $ticketId,
                'queue_number' => $queueNumber,
                'estimated_wait' => $estimatedWait,
                'position' => $this->getQueuePosition($ticketId)
            ];
        }
        
        return ['success' => false, 'error' => 'Failed to create ticket'];
    }
    
    private function generateQueueNumber($priorityCategoryId) {
        $prefix = 'Q';
        
        if ($priorityCategoryId) {
            $result = $this->db->query("SELECT category_code FROM priority_categories WHERE id = $priorityCategoryId");
            $row = $result->fetch_assoc();
            if ($row && in_array($row['category_code'], ['pwd', 'senior', 'pregnant'])) {
                $prefix = 'P';
            }
        }
        
        $result = $this->db->query("SELECT COUNT(*) as count FROM queue_tickets WHERE DATE(created_at) = CURDATE()");
        $row = $result->fetch_assoc();
        $number = str_pad($row['count'] + 1, 4, '0', STR_PAD_LEFT);
        
        return $prefix . '-' . $number;
    }
    
    private function calculateInitialPriority($transactionTypeId, $priorityCategoryId) {
        $baseScore = 1.0;
        
        $result = $this->db->query("SELECT priority_weight FROM transaction_types WHERE id = $transactionTypeId");
        $row = $result->fetch_assoc();
        $transactionWeight = $row ? $row['priority_weight'] : 1.0;
        
        $priorityMultiplier = 1.0;
        if ($priorityCategoryId) {
            $result = $this->db->query("SELECT priority_level FROM priority_categories WHERE id = $priorityCategoryId");
            $row = $result->fetch_assoc();
            $priorityMultiplier = $row ? $row['priority_level'] : 1.0;
        }
        
        return $baseScore * $transactionWeight * $priorityMultiplier;
    }
    
    public function estimateWaitTime($transactionTypeId) {
        $result = $this->db->query("
            SELECT COUNT(*) as waiting_count 
            FROM queue_tickets 
            WHERE status = 'waiting' AND DATE(created_at) = CURDATE()
        ");
        $waitingCount = $result->fetch_assoc()['waiting_count'];
        
        $result = $this->db->query("SELECT estimated_service_time FROM transaction_types WHERE id = $transactionTypeId");
        $serviceTime = $result->fetch_assoc()['estimated_service_time'] ?? 180;
        
        $result = $this->db->query("SELECT COUNT(*) as open_windows FROM cashier_windows WHERE status = 'open'");
        $openWindows = max(1, $result->fetch_assoc()['open_windows']);
        
        return ceil(($waitingCount * $serviceTime) / $openWindows);
    }
    
    public function getQueuePosition($ticketId) {
        $result = $this->db->query("
            SELECT COUNT(*) as position 
            FROM queue_tickets 
            WHERE status = 'waiting' 
            AND DATE(created_at) = CURDATE()
            AND (priority_score > (SELECT priority_score FROM queue_tickets WHERE id = $ticketId)
                 OR (priority_score = (SELECT priority_score FROM queue_tickets WHERE id = $ticketId) 
                     AND id < $ticketId))
        ");
        return $result->fetch_assoc()['position'] + 1;
    }
    
    public function updateQueuePositions() {
        $this->applyAgingMechanism();
    }
    
    public function applyAgingMechanism() {
        $result = $this->db->query("SELECT config_value FROM system_config WHERE config_key = 'aging_rate'");
        $agingRate = $result->fetch_assoc()['config_value'] ?? 0.01;
        
        $result = $this->db->query("SELECT config_value FROM system_config WHERE config_key = 'max_aging_bonus'");
        $maxBonus = $result->fetch_assoc()['config_value'] ?? 2.0;
        
        $this->db->query("
            UPDATE queue_tickets 
            SET aging_bonus = LEAST(
                $maxBonus,
                TIMESTAMPDIFF(MINUTE, created_at, NOW()) * $agingRate
            ),
            priority_score = priority_score + aging_bonus
            WHERE status = 'waiting' AND DATE(created_at) = CURDATE()
        ");
    }
    
    public function getNextInQueue($windowNumber = null) {
        $sql = "
            SELECT qt.*, tt.type_name, pc.category_name
            FROM queue_tickets qt
            LEFT JOIN transaction_types tt ON qt.transaction_type_id = tt.id
            LEFT JOIN priority_categories pc ON qt.priority_category_id = pc.id
            WHERE qt.status = 'waiting' AND DATE(qt.created_at) = CURDATE()
            ORDER BY qt.priority_score DESC, qt.created_at ASC
            LIMIT 1
        ";
        
        $result = $this->db->query($sql);
        return $result->fetch_assoc();
    }
    
    public function callNext($windowNumber, $userId) {
        $this->applyAgingMechanism();
        
        $next = $this->getNextInQueue($windowNumber);
        if (!$next) {
            return ['success' => false, 'error' => 'No customers in queue'];
        }
        
        $ticketId = $next['id'];
        $actualWait = time() - strtotime($next['created_at']);
        
        $stmt = $this->db->prepare("
            UPDATE queue_tickets 
            SET status = 'serving', 
                window_number = ?, 
                served_by = ?, 
                called_at = NOW(),
                actual_wait_time = ?
            WHERE id = ?
        ");
        $stmt->bind_param("iiii", $windowNumber, $userId, $actualWait, $ticketId);
        $stmt->execute();
        
        $this->db->query("UPDATE cashier_windows SET current_ticket_id = $ticketId WHERE window_number = $windowNumber");
        
        return [
            'success' => true,
            'ticket' => $next
        ];
    }
    
    public function completeTransaction($ticketId, $userId) {
        $result = $this->db->query("SELECT called_at FROM queue_tickets WHERE id = $ticketId");
        $ticket = $result->fetch_assoc();
        $serviceTime = time() - strtotime($ticket['called_at']);
        
        $stmt = $this->db->prepare("
            UPDATE queue_tickets 
            SET status = 'completed', 
                completed_at = NOW(),
                service_time = ?
            WHERE id = ?
        ");
        $stmt->bind_param("ii", $serviceTime, $ticketId);
        $stmt->execute();
        
        $this->db->query("UPDATE cashier_windows SET current_ticket_id = NULL WHERE current_ticket_id = $ticketId");
        
        logActivity($userId, 'complete_transaction', "Completed ticket ID: $ticketId");
        
        return ['success' => true];
    }
    
    public function skipTransaction($ticketId, $reason, $userId) {
        $stmt = $this->db->prepare("
            UPDATE queue_tickets 
            SET status = 'skipped', 
                skip_reason = ?,
                completed_at = NOW()
            WHERE id = ?
        ");
        $stmt->bind_param("si", $reason, $ticketId);
        $stmt->execute();
        
        $this->db->query("UPDATE cashier_windows SET current_ticket_id = NULL WHERE current_ticket_id = $ticketId");
        
        logActivity($userId, 'skip_transaction', "Skipped ticket ID: $ticketId, Reason: $reason");
        
        return ['success' => true];
    }
    
    public function transferTransaction($ticketId, $newWindow) {
        $stmt = $this->db->prepare("UPDATE queue_tickets SET window_number = ? WHERE id = ?");
        $stmt->bind_param("ii", $newWindow, $ticketId);
        return $stmt->execute();
    }
    
    public function getWaitingQueue() {
        $result = $this->db->query("
            SELECT qt.*, tt.type_name, pc.category_name
            FROM queue_tickets qt
            LEFT JOIN transaction_types tt ON qt.transaction_type_id = tt.id
            LEFT JOIN priority_categories pc ON qt.priority_category_id = pc.id
            WHERE qt.status = 'waiting' AND DATE(qt.created_at) = CURDATE()
            ORDER BY qt.priority_score DESC, qt.created_at ASC
        ");
        
        $queue = [];
        while ($row = $result->fetch_assoc()) {
            $queue[] = $row;
        }
        return $queue;
    }
    
    public function getCurrentlyServing() {
        $result = $this->db->query("
            SELECT qt.*, tt.type_name, pc.category_name, u.full_name as cashier_name, cw.window_name
            FROM queue_tickets qt
            LEFT JOIN transaction_types tt ON qt.transaction_type_id = tt.id
            LEFT JOIN priority_categories pc ON qt.priority_category_id = pc.id
            LEFT JOIN users u ON qt.served_by = u.id
            LEFT JOIN cashier_windows cw ON qt.window_number = cw.window_number
            WHERE qt.status = 'serving' AND DATE(qt.created_at) = CURDATE()
            ORDER BY qt.window_number ASC
        ");
        
        $serving = [];
        while ($row = $result->fetch_assoc()) {
            $serving[] = $row;
        }
        return $serving;
    }
    
    public function getTicketByNumber($queueNumber) {
        $stmt = $this->db->prepare("
            SELECT qt.*, tt.type_name, pc.category_name
            FROM queue_tickets qt
            LEFT JOIN transaction_types tt ON qt.transaction_type_id = tt.id
            LEFT JOIN priority_categories pc ON qt.priority_category_id = pc.id
            WHERE qt.queue_number = ?
        ");
        $stmt->bind_param("s", $queueNumber);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function getTicketById($ticketId) {
        $result = $this->db->query("
            SELECT qt.*, tt.type_name, pc.category_name
            FROM queue_tickets qt
            LEFT JOIN transaction_types tt ON qt.transaction_type_id = tt.id
            LEFT JOIN priority_categories pc ON qt.priority_category_id = pc.id
            WHERE qt.id = $ticketId
        ");
        return $result->fetch_assoc();
    }
    
    public function getDailyStats() {
        $stats = [];
        
        $result = $this->db->query("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) as waiting,
                SUM(CASE WHEN status = 'serving' THEN 1 ELSE 0 END) as serving,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'skipped' THEN 1 ELSE 0 END) as skipped,
                AVG(CASE WHEN status = 'completed' THEN actual_wait_time ELSE NULL END) as avg_wait,
                AVG(CASE WHEN status = 'completed' THEN service_time ELSE NULL END) as avg_service
            FROM queue_tickets 
            WHERE DATE(created_at) = CURDATE()
        ");
        $stats = $result->fetch_assoc();
        
        $result = $this->db->query("SELECT COUNT(*) as open_windows FROM cashier_windows WHERE status = 'open'");
        $stats['open_windows'] = $result->fetch_assoc()['open_windows'];
        
        return $stats;
    }
    
    public function resetDailyQueue() {
        $this->db->query("UPDATE queue_tickets SET status = 'cancelled' WHERE status = 'waiting' AND DATE(created_at) = CURDATE()");
        $this->db->query("UPDATE cashier_windows SET current_ticket_id = NULL");
        return true;
    }
}
?>
