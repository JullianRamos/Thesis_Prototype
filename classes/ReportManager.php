<?php
require_once __DIR__ . '/../config/config.php';

class ReportManager {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function getDailyReport($date = null) {
        $date = $date ?? date('Y-m-d');
        
        $result = $this->db->query("
            SELECT 
                COUNT(*) as total_transactions,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'skipped' THEN 1 ELSE 0 END) as skipped,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) as pending,
                AVG(CASE WHEN status = 'completed' THEN actual_wait_time ELSE NULL END) as avg_wait_time,
                AVG(CASE WHEN status = 'completed' THEN service_time ELSE NULL END) as avg_service_time,
                SUM(payment_amount) as total_revenue
            FROM queue_tickets 
            WHERE DATE(created_at) = '$date'
        ");
        
        $report = $result->fetch_assoc();
        
        $result = $this->db->query("
            SELECT HOUR(created_at) as hour, COUNT(*) as count
            FROM queue_tickets 
            WHERE DATE(created_at) = '$date'
            GROUP BY HOUR(created_at)
            ORDER BY count DESC
            LIMIT 1
        ");
        $peak = $result->fetch_assoc();
        $report['peak_hour'] = $peak ? $peak['hour'] : null;
        $report['peak_hour_count'] = $peak ? $peak['count'] : 0;
        
        $report['date'] = $date;
        
        return $report;
    }
    
    public function getPeakHourReport($date = null) {
        $date = $date ?? date('Y-m-d');
        
        $result = $this->db->query("
            SELECT 
                HOUR(created_at) as hour,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                AVG(CASE WHEN status = 'completed' THEN actual_wait_time ELSE NULL END) as avg_wait
            FROM queue_tickets 
            WHERE DATE(created_at) = '$date'
            GROUP BY HOUR(created_at)
            ORDER BY hour
        ");
        
        $hours = [];
        while ($row = $result->fetch_assoc()) {
            $hours[] = $row;
        }
        return $hours;
    }
    
    public function getTransactionCategoryReport($date = null) {
        $date = $date ?? date('Y-m-d');
        
        $result = $this->db->query("
            SELECT 
                tt.type_name,
                COUNT(*) as total,
                SUM(CASE WHEN qt.status = 'completed' THEN 1 ELSE 0 END) as completed,
                AVG(CASE WHEN qt.status = 'completed' THEN qt.service_time ELSE NULL END) as avg_service_time,
                SUM(qt.payment_amount) as total_amount
            FROM queue_tickets qt
            JOIN transaction_types tt ON qt.transaction_type_id = tt.id
            WHERE DATE(qt.created_at) = '$date'
            GROUP BY qt.transaction_type_id
            ORDER BY total DESC
        ");
        
        $categories = [];
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
        return $categories;
    }
    
    public function getWeeklyReport() {
        $result = $this->db->query("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                AVG(CASE WHEN status = 'completed' THEN actual_wait_time ELSE NULL END) as avg_wait
            FROM queue_tickets 
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            GROUP BY DATE(created_at)
            ORDER BY date
        ");
        
        $days = [];
        while ($row = $result->fetch_assoc()) {
            $days[] = $row;
        }
        return $days;
    }
    
    public function getMonthlyReport($month = null, $year = null) {
        $month = $month ?? date('m');
        $year = $year ?? date('Y');
        
        $result = $this->db->query("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(payment_amount) as revenue
            FROM queue_tickets 
            WHERE MONTH(created_at) = $month AND YEAR(created_at) = $year
            GROUP BY DATE(created_at)
            ORDER BY date
        ");
        
        $days = [];
        while ($row = $result->fetch_assoc()) {
            $days[] = $row;
        }
        return $days;
    }
    
    public function getCashierPerformance($date = null) {
        $date = $date ?? date('Y-m-d');
        
        $result = $this->db->query("
            SELECT 
                u.full_name,
                u.window_number,
                COUNT(*) as transactions_handled,
                AVG(qt.service_time) as avg_service_time,
                SUM(qt.payment_amount) as total_collected
            FROM queue_tickets qt
            JOIN users u ON qt.served_by = u.id
            WHERE DATE(qt.created_at) = '$date' AND qt.status = 'completed'
            GROUP BY qt.served_by
            ORDER BY transactions_handled DESC
        ");
        
        $performance = [];
        while ($row = $result->fetch_assoc()) {
            $performance[] = $row;
        }
        return $performance;
    }
    
    public function saveDailyReport($date = null) {
        $report = $this->getDailyReport($date);
        $date = $report['date'];
        
        $stmt = $this->db->prepare("
            INSERT INTO daily_reports 
            (report_date, total_transactions, completed_transactions, skipped_transactions, 
             cancelled_transactions, avg_waiting_time, avg_service_time, peak_hour, 
             peak_hour_count, total_revenue)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            total_transactions = VALUES(total_transactions),
            completed_transactions = VALUES(completed_transactions),
            skipped_transactions = VALUES(skipped_transactions),
            cancelled_transactions = VALUES(cancelled_transactions),
            avg_waiting_time = VALUES(avg_waiting_time),
            avg_service_time = VALUES(avg_service_time),
            peak_hour = VALUES(peak_hour),
            peak_hour_count = VALUES(peak_hour_count),
            total_revenue = VALUES(total_revenue)
        ");
        
        $stmt->bind_param("siiiiddiid",
            $date,
            $report['total_transactions'],
            $report['completed'],
            $report['skipped'],
            $report['cancelled'],
            $report['avg_wait_time'],
            $report['avg_service_time'],
            $report['peak_hour'],
            $report['peak_hour_count'],
            $report['total_revenue']
        );
        
        return $stmt->execute();
    }
    
    public function getHistoricalReports($startDate, $endDate) {
        $stmt = $this->db->prepare("
            SELECT * FROM daily_reports 
            WHERE report_date BETWEEN ? AND ?
            ORDER BY report_date DESC
        ");
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $reports = [];
        while ($row = $result->fetch_assoc()) {
            $reports[] = $row;
        }
        return $reports;
    }
    
    public function exportToCSV($data, $filename) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        if (!empty($data)) {
            fputcsv($output, array_keys($data[0]));
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }
        
        fclose($output);
        exit;
    }
    
    public function getActivityLogs($limit = 100, $userId = null) {
        $sql = "
            SELECT al.*, u.username, u.full_name
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
        ";
        
        if ($userId) {
            $sql .= " WHERE al.user_id = $userId";
        }
        
        $sql .= " ORDER BY al.created_at DESC LIMIT $limit";
        
        $result = $this->db->query($sql);
        $logs = [];
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
        return $logs;
    }
}
?>
