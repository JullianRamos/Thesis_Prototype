<?php
require_once __DIR__ . '/../config/config.php';

class DecisionSupport {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function getSystemMetrics() {
        $metrics = [];
        
        $result = $this->db->query("
            SELECT COUNT(*) as total_waiting
            FROM queue_tickets 
            WHERE status = 'waiting' AND DATE(created_at) = CURDATE()
        ");
        $metrics['queue_length'] = $result->fetch_assoc()['total_waiting'];
        
        $result = $this->db->query("SELECT COUNT(*) as open FROM cashier_windows WHERE status = 'open'");
        $metrics['open_windows'] = max(1, $result->fetch_assoc()['open']);
        
        $metrics['arrival_rate'] = $this->calculateArrivalRate();
        $metrics['service_rate'] = $this->calculateServiceRate();
        $metrics['utilization'] = $this->calculateUtilization($metrics['arrival_rate'], $metrics['service_rate'], $metrics['open_windows']);
        $metrics['avg_wait_time'] = $this->calculateAverageWaitTime();
        $metrics['throughput'] = $this->calculateThroughput();
        $metrics['congestion_level'] = $this->determineCongestionLevel($metrics);
        
        return $metrics;
    }
    
    public function calculateArrivalRate() {
        $result = $this->db->query("
            SELECT COUNT(*) as arrivals
            FROM queue_tickets 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
            AND DATE(created_at) = CURDATE()
        ");
        $arrivals = $result->fetch_assoc()['arrivals'];
        return round($arrivals / 60, 4);
    }
    
    public function calculateServiceRate() {
        $result = $this->db->query("
            SELECT AVG(service_time) as avg_service
            FROM queue_tickets 
            WHERE status = 'completed' 
            AND DATE(created_at) = CURDATE()
            AND service_time > 0
        ");
        $avgService = $result->fetch_assoc()['avg_service'] ?? 180;
        
        if ($avgService <= 0) $avgService = 180;
        
        return round(60 / ($avgService / 60), 4);
    }
    
    public function calculateUtilization($arrivalRate, $serviceRate, $servers) {
        if ($serviceRate <= 0 || $servers <= 0) return 0;
        $utilization = $arrivalRate / ($servers * $serviceRate);
        return min(1, round($utilization, 4));
    }
    
    public function calculateAverageWaitTime() {
        $result = $this->db->query("
            SELECT AVG(actual_wait_time) as avg_wait
            FROM queue_tickets 
            WHERE status = 'completed' 
            AND DATE(created_at) = CURDATE()
            AND actual_wait_time > 0
        ");
        return round($result->fetch_assoc()['avg_wait'] ?? 0, 2);
    }
    
    public function calculateThroughput() {
        $result = $this->db->query("
            SELECT COUNT(*) as completed
            FROM queue_tickets 
            WHERE status = 'completed' 
            AND completed_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        return $result->fetch_assoc()['completed'];
    }
    
    public function determineCongestionLevel($metrics) {
        $result = $this->db->query("SELECT config_value FROM system_config WHERE config_key = 'peak_threshold'");
        $peakThreshold = $result->fetch_assoc()['config_value'] ?? 20;
        
        $result = $this->db->query("SELECT config_value FROM system_config WHERE config_key = 'utilization_warning'");
        $utilizationWarning = $result->fetch_assoc()['config_value'] ?? 0.85;
        
        $result = $this->db->query("SELECT config_value FROM system_config WHERE config_key = 'utilization_critical'");
        $utilizationCritical = $result->fetch_assoc()['config_value'] ?? 0.95;
        
        if ($metrics['utilization'] >= $utilizationCritical || $metrics['queue_length'] >= $peakThreshold * 1.5) {
            return CONGESTION_HIGH;
        } elseif ($metrics['utilization'] >= $utilizationWarning || $metrics['queue_length'] >= $peakThreshold) {
            return CONGESTION_MODERATE;
        }
        return CONGESTION_LOW;
    }
    
    public function generateAlerts() {
        $alerts = [];
        $metrics = $this->getSystemMetrics();
        
        if ($metrics['congestion_level'] === CONGESTION_HIGH) {
            $alerts[] = [
                'type' => 'congestion',
                'level' => 'critical',
                'message' => 'High congestion detected! Queue length: ' . $metrics['queue_length']
            ];
        }
        
        if ($metrics['utilization'] >= 0.90) {
            $alerts[] = [
                'type' => 'utilization',
                'level' => 'warning',
                'message' => 'Server utilization at ' . round($metrics['utilization'] * 100) . '% — overload risk.'
            ];
        }
        
        $staffingRec = $this->getStaffingRecommendation($metrics);
        if ($staffingRec['action'] !== 'none') {
            $alerts[] = [
                'type' => 'staffing',
                'level' => 'info',
                'message' => $staffingRec['message']
            ];
        }
        
        $prediction = $this->predictCongestion();
        if ($prediction['alert']) {
            $alerts[] = [
                'type' => 'prediction',
                'level' => 'warning',
                'message' => $prediction['message']
            ];
        }
        
        $transactionAlert = $this->analyzeTransactionTrends();
        if ($transactionAlert) {
            $alerts[] = $transactionAlert;
        }
        
        return $alerts;
    }
    
    public function getStaffingRecommendation($metrics = null) {
        if (!$metrics) {
            $metrics = $this->getSystemMetrics();
        }
        
        $optimalUtilization = 0.75;
        $currentServers = $metrics['open_windows'];
        
        if ($metrics['service_rate'] <= 0) {
            return ['action' => 'none', 'windows' => 0, 'message' => ''];
        }
        
        $optimalServers = ceil($metrics['arrival_rate'] / ($metrics['service_rate'] * $optimalUtilization));
        
        if ($optimalServers > $currentServers) {
            $additional = $optimalServers - $currentServers;
            return [
                'action' => 'open',
                'windows' => $additional,
                'message' => "Recommend opening $additional additional cashier window(s)."
            ];
        } elseif ($optimalServers < $currentServers && $metrics['utilization'] < 0.5) {
            $reduce = $currentServers - max(1, $optimalServers);
            if ($reduce > 0) {
                return [
                    'action' => 'close',
                    'windows' => $reduce,
                    'message' => "Low traffic — consider closing $reduce window(s)."
                ];
            }
        }
        
        return ['action' => 'none', 'windows' => 0, 'message' => ''];
    }
    
    public function predictCongestion() {
        $result = $this->db->query("SELECT config_value FROM system_config WHERE config_key = 'prediction_window'");
        $predictionWindow = $result->fetch_assoc()['config_value'] ?? 30;
        
        $currentHour = (int)date('G');
        $dayOfWeek = date('N');
        
        $result = $this->db->query("
            SELECT AVG(total_tickets) as avg_arrivals
            FROM queue_statistics 
            WHERE stat_hour = $currentHour 
            AND DAYOFWEEK(stat_date) = $dayOfWeek
        ");
        $historicalAvg = $result->fetch_assoc()['avg_arrivals'] ?? 0;
        
        $result = $this->db->query("
            SELECT COUNT(*) as current_arrivals
            FROM queue_tickets 
            WHERE HOUR(created_at) = $currentHour
            AND DATE(created_at) = CURDATE()
        ");
        $currentArrivals = $result->fetch_assoc()['current_arrivals'];
        
        if ($historicalAvg > 0 && $currentArrivals > $historicalAvg * 1.2) {
            return [
                'alert' => true,
                'message' => "High influx expected in next $predictionWindow minutes based on current trends."
            ];
        }
        
        $peakHours = [9, 10, 11, 14, 15];
        if (in_array($currentHour + 1, $peakHours)) {
            return [
                'alert' => true,
                'message' => "Approaching peak hour — prepare for increased traffic."
            ];
        }
        
        return ['alert' => false, 'message' => ''];
    }
    
    public function analyzeTransactionTrends() {
        $result = $this->db->query("
            SELECT tt.type_name, COUNT(*) as count
            FROM queue_tickets qt
            JOIN transaction_types tt ON qt.transaction_type_id = tt.id
            WHERE qt.status = 'waiting' AND DATE(qt.created_at) = CURDATE()
            GROUP BY qt.transaction_type_id
            ORDER BY count DESC
            LIMIT 1
        ");
        
        $dominant = $result->fetch_assoc();
        if ($dominant && $dominant['count'] >= 5) {
            return [
                'type' => 'trend',
                'level' => 'info',
                'message' => $dominant['type_name'] . ' transactions increasing — consider prioritizing dedicated window.'
            ];
        }
        
        return null;
    }
    
    public function getTransactionBreakdown() {
        $result = $this->db->query("
            SELECT tt.type_name, tt.type_code,
                   COUNT(*) as total,
                   SUM(CASE WHEN qt.status = 'waiting' THEN 1 ELSE 0 END) as waiting,
                   SUM(CASE WHEN qt.status = 'completed' THEN 1 ELSE 0 END) as completed
            FROM queue_tickets qt
            JOIN transaction_types tt ON qt.transaction_type_id = tt.id
            WHERE DATE(qt.created_at) = CURDATE()
            GROUP BY qt.transaction_type_id
        ");
        
        $breakdown = [];
        while ($row = $result->fetch_assoc()) {
            $breakdown[] = $row;
        }
        return $breakdown;
    }
    
    public function getPriorityBreakdown() {
        $result = $this->db->query("
            SELECT COALESCE(pc.category_name, 'Normal') as category,
                   COUNT(*) as total,
                   SUM(CASE WHEN qt.status = 'waiting' THEN 1 ELSE 0 END) as waiting
            FROM queue_tickets qt
            LEFT JOIN priority_categories pc ON qt.priority_category_id = pc.id
            WHERE DATE(qt.created_at) = CURDATE()
            GROUP BY qt.priority_category_id
        ");
        
        $breakdown = [];
        while ($row = $result->fetch_assoc()) {
            $breakdown[] = $row;
        }
        return $breakdown;
    }
    
    public function getHourlyDistribution() {
        $result = $this->db->query("
            SELECT HOUR(created_at) as hour, COUNT(*) as count
            FROM queue_tickets 
            WHERE DATE(created_at) = CURDATE()
            GROUP BY HOUR(created_at)
            ORDER BY hour
        ");
        
        $distribution = array_fill(0, 24, 0);
        while ($row = $result->fetch_assoc()) {
            $distribution[$row['hour']] = $row['count'];
        }
        return $distribution;
    }
    
    public function recordHourlyStats() {
        $hour = (int)date('G');
        $date = date('Y-m-d');
        $metrics = $this->getSystemMetrics();
        
        $result = $this->db->query("
            SELECT COUNT(*) as total, 
                   SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                   SUM(CASE WHEN status = 'skipped' THEN 1 ELSE 0 END) as skipped
            FROM queue_tickets 
            WHERE HOUR(created_at) = $hour AND DATE(created_at) = '$date'
        ");
        $stats = $result->fetch_assoc();
        
        $this->db->query("
            INSERT INTO queue_statistics 
            (stat_date, stat_hour, total_tickets, completed_tickets, skipped_tickets, 
             avg_wait_time, avg_service_time, arrival_rate, service_rate, utilization, congestion_level)
            VALUES ('$date', $hour, {$stats['total']}, {$stats['completed']}, {$stats['skipped']},
                    {$metrics['avg_wait_time']}, 0, {$metrics['arrival_rate']}, {$metrics['service_rate']}, 
                    {$metrics['utilization']}, '{$metrics['congestion_level']}')
            ON DUPLICATE KEY UPDATE
            total_tickets = {$stats['total']},
            completed_tickets = {$stats['completed']},
            skipped_tickets = {$stats['skipped']},
            avg_wait_time = {$metrics['avg_wait_time']},
            arrival_rate = {$metrics['arrival_rate']},
            service_rate = {$metrics['service_rate']},
            utilization = {$metrics['utilization']},
            congestion_level = '{$metrics['congestion_level']}'
        ");
    }
}
?>
