-- QO-DSS Database Schema
-- Queue Optimization and Decision Support System
-- Emilio Aguinaldo College - Cavite, Cashier's Office

CREATE DATABASE IF NOT EXISTS qodss_db;
USE qodss_db;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('superadmin', 'admin', 'user') NOT NULL DEFAULT 'user',
    status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    window_number INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    created_by INT DEFAULT NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- System Configuration Table
CREATE TABLE IF NOT EXISTS system_config (
    id INT PRIMARY KEY AUTO_INCREMENT,
    config_key VARCHAR(50) UNIQUE NOT NULL,
    config_value TEXT NOT NULL,
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Transaction Types Table
CREATE TABLE IF NOT EXISTS transaction_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    type_code VARCHAR(50) UNIQUE NOT NULL,
    type_name VARCHAR(100) NOT NULL,
    priority_weight DECIMAL(3,2) DEFAULT 1.00,
    estimated_service_time INT DEFAULT 180,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Priority Categories Table
CREATE TABLE IF NOT EXISTS priority_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_code VARCHAR(50) UNIQUE NOT NULL,
    category_name VARCHAR(100) NOT NULL,
    priority_level INT DEFAULT 1,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Queue Tickets Table
CREATE TABLE IF NOT EXISTS queue_tickets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    queue_number VARCHAR(20) UNIQUE NOT NULL,
    student_number VARCHAR(20),
    full_name VARCHAR(100) NOT NULL,
    section VARCHAR(50),
    transaction_type_id INT NOT NULL,
    payment_amount DECIMAL(12,2) DEFAULT 0.00,
    priority_category_id INT DEFAULT NULL,
    status ENUM('waiting', 'serving', 'completed', 'skipped', 'cancelled') DEFAULT 'waiting',
    priority_score DECIMAL(10,4) DEFAULT 0.0000,
    aging_bonus DECIMAL(10,4) DEFAULT 0.0000,
    window_number INT DEFAULT NULL,
    served_by INT DEFAULT NULL,
    skip_reason VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    called_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    estimated_wait_time INT DEFAULT 0,
    actual_wait_time INT DEFAULT 0,
    service_time INT DEFAULT 0,
    FOREIGN KEY (transaction_type_id) REFERENCES transaction_types(id),
    FOREIGN KEY (priority_category_id) REFERENCES priority_categories(id),
    FOREIGN KEY (served_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Cashier Windows Table
CREATE TABLE IF NOT EXISTS cashier_windows (
    id INT PRIMARY KEY AUTO_INCREMENT,
    window_number INT UNIQUE NOT NULL,
    window_name VARCHAR(50),
    status ENUM('open', 'closed', 'break') DEFAULT 'closed',
    current_ticket_id INT DEFAULT NULL,
    assigned_user_id INT DEFAULT NULL,
    specialization VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (current_ticket_id) REFERENCES queue_tickets(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Queue Statistics Table (Hourly aggregates)
CREATE TABLE IF NOT EXISTS queue_statistics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    stat_date DATE NOT NULL,
    stat_hour INT NOT NULL,
    total_tickets INT DEFAULT 0,
    completed_tickets INT DEFAULT 0,
    skipped_tickets INT DEFAULT 0,
    avg_wait_time DECIMAL(10,2) DEFAULT 0.00,
    avg_service_time DECIMAL(10,2) DEFAULT 0.00,
    arrival_rate DECIMAL(10,4) DEFAULT 0.0000,
    service_rate DECIMAL(10,4) DEFAULT 0.0000,
    utilization DECIMAL(5,4) DEFAULT 0.0000,
    congestion_level ENUM('low', 'moderate', 'high') DEFAULT 'low',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_stat (stat_date, stat_hour)
);

-- Daily Reports Table
CREATE TABLE IF NOT EXISTS daily_reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_date DATE UNIQUE NOT NULL,
    total_transactions INT DEFAULT 0,
    completed_transactions INT DEFAULT 0,
    skipped_transactions INT DEFAULT 0,
    cancelled_transactions INT DEFAULT 0,
    avg_waiting_time DECIMAL(10,2) DEFAULT 0.00,
    avg_service_time DECIMAL(10,2) DEFAULT 0.00,
    peak_hour INT DEFAULT NULL,
    peak_hour_count INT DEFAULT 0,
    total_revenue DECIMAL(15,2) DEFAULT 0.00,
    server_utilization DECIMAL(5,4) DEFAULT 0.0000,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Activity Logs Table
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Alerts Table
CREATE TABLE IF NOT EXISTS system_alerts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    alert_type ENUM('congestion', 'staffing', 'utilization', 'system') NOT NULL,
    alert_level ENUM('info', 'warning', 'critical') DEFAULT 'info',
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    is_dismissed TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    dismissed_at TIMESTAMP NULL
);

-- Insert Default Transaction Types
INSERT INTO transaction_types (type_code, type_name, priority_weight, estimated_service_time) VALUES
('full_payment', 'Full Payment', 1.20, 300),
('downpayment', 'Downpayment', 1.10, 240),
('exact_payment', 'Exact Payment', 1.30, 120),
('complex_adjustment', 'Complex Adjustment', 0.80, 600),
('general_transaction', 'General Transaction', 1.00, 180);

-- Insert Default Priority Categories
INSERT INTO priority_categories (category_code, category_name, priority_level) VALUES
('normal', 'Normal', 1),
('pwd', 'Person with Disability', 3),
('senior', 'Senior Citizen', 3),
('pregnant', 'Pregnant', 3);

-- Insert Default System Configuration
INSERT INTO system_config (config_key, config_value, description) VALUES
('aging_rate', '0.01', 'Rate at which waiting time increases priority score per minute'),
('max_aging_bonus', '2.0', 'Maximum aging bonus that can be applied'),
('peak_threshold', '20', 'Number of waiting customers to trigger peak alert'),
('utilization_warning', '0.85', 'Server utilization threshold for warning'),
('utilization_critical', '0.95', 'Server utilization threshold for critical alert'),
('service_time_full_payment', '300', 'Estimated service time for full payment in seconds'),
('service_time_downpayment', '240', 'Estimated service time for downpayment in seconds'),
('service_time_exact_payment', '120', 'Estimated service time for exact payment in seconds'),
('service_time_complex', '600', 'Estimated service time for complex adjustments in seconds'),
('service_time_general', '180', 'Estimated service time for general transactions in seconds'),
('refresh_interval', '5000', 'Dashboard refresh interval in milliseconds'),
('display_name_on_screen', '0', 'Show customer name on public display (0=no, 1=yes)'),
('audio_notification', '1', 'Enable audio notification when number is called'),
('prediction_window', '30', 'Minutes ahead for congestion prediction');

-- Insert Default Cashier Windows
INSERT INTO cashier_windows (window_number, window_name, status) VALUES
(1, 'Window 1', 'closed'),
(2, 'Window 2', 'closed'),
(3, 'Window 3', 'closed');

-- Create Default Superadmin Account (password: admin123)
INSERT INTO users (username, email, password, full_name, role, status) VALUES
('superadmin', 'superadmin@eac.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'superadmin', 'active');

-- Indexes for performance
CREATE INDEX idx_queue_status ON queue_tickets(status);
CREATE INDEX idx_queue_date ON queue_tickets(created_at);
CREATE INDEX idx_queue_priority ON queue_tickets(priority_score DESC);
CREATE INDEX idx_stats_date ON queue_statistics(stat_date);
CREATE INDEX idx_logs_date ON activity_logs(created_at);
