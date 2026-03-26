<?php
session_start();

define('BASE_URL', 'http://localhost/thesis_prototype_2/');
define('SITE_NAME', 'QO-DSS');
define('SITE_FULL_NAME', 'Queue Optimization and Decision Support System');
define('ORGANIZATION', 'Emilio Aguinaldo College - Cavite');
define('DEPARTMENT', "Cashier's Office");

define('ROLE_SUPERADMIN', 'superadmin');
define('ROLE_ADMIN', 'admin');
define('ROLE_USER', 'user');

define('STATUS_WAITING', 'waiting');
define('STATUS_SERVING', 'serving');
define('STATUS_COMPLETED', 'completed');
define('STATUS_SKIPPED', 'skipped');
define('STATUS_CANCELLED', 'cancelled');

define('TRANSACTION_FULL_PAYMENT', 'full_payment');
define('TRANSACTION_DOWNPAYMENT', 'downpayment');
define('TRANSACTION_EXACT_PAYMENT', 'exact_payment');
define('TRANSACTION_COMPLEX_ADJUSTMENT', 'complex_adjustment');
define('TRANSACTION_GENERAL', 'general_transaction');

define('PRIORITY_NORMAL', 'normal');
define('PRIORITY_PWD', 'pwd');
define('PRIORITY_SENIOR', 'senior');
define('PRIORITY_PREGNANT', 'pregnant');

define('CONGESTION_LOW', 'low');
define('CONGESTION_MODERATE', 'moderate');
define('CONGESTION_HIGH', 'high');

require_once __DIR__ . '/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['role'] ?? null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

function requireRole($roles) {
    requireLogin();
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    if (!in_array(getUserRole(), $roles)) {
        header('Location: ' . BASE_URL . 'unauthorized.php');
        exit;
    }
}

function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function generateQueueNumber($prefix = 'Q') {
    $date = date('Ymd');
    $db = new Database();
    $result = $db->query("SELECT COUNT(*) as count FROM queue_tickets WHERE DATE(created_at) = CURDATE()");
    $row = $result->fetch_assoc();
    $number = str_pad($row['count'] + 1, 4, '0', STR_PAD_LEFT);
    return $prefix . $date . '-' . $number;
}

function formatTime($seconds) {
    if ($seconds < 60) {
        return $seconds . ' sec';
    } elseif ($seconds < 3600) {
        return round($seconds / 60) . ' min';
    } else {
        return round($seconds / 3600, 1) . ' hr';
    }
}

function logActivity($userId, $action, $details = '') {
    $db = new Database();
    $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, created_at) VALUES (?, ?, ?, ?, NOW())");
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt->bind_param("isss", $userId, $action, $details, $ip);
    $stmt->execute();
}
?>
