<?php
$pageTitle = 'Superadmin Dashboard';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/QueueManager.php';
require_once __DIR__ . '/../classes/DecisionSupport.php';
require_once __DIR__ . '/../classes/ReportManager.php';
require_once __DIR__ . '/../classes/WindowManager.php';

requireRole(ROLE_SUPERADMIN);

$queueManager = new QueueManager();
$dss = new DecisionSupport();
$reportManager = new ReportManager();
$windowManager = new WindowManager();

$stats = $queueManager->getDailyStats();
$metrics = $dss->getSystemMetrics();
$dailyReport = $reportManager->getDailyReport();
$windows = $windowManager->getAllWindows();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="layout-with-sidebar">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="users.php" class="sidebar-link"><i class="fas fa-users"></i> User Management</a></li>
            <li><a href="config.php" class="sidebar-link"><i class="fas fa-cogs"></i> Configuration</a></li>
            <li><a href="windows.php" class="sidebar-link"><i class="fas fa-window-maximize"></i> Windows</a></li>
            <li><a href="reports.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="logs.php" class="sidebar-link"><i class="fas fa-history"></i> Activity Logs</a></li>
            <li><a href="backup.php" class="sidebar-link"><i class="fas fa-database"></i> Backup</a></li>
        </ul>
    </aside>
    
    <main class="main-content">
        <h1 style="font-size: 1.5rem; margin-bottom: 1.5rem;">Dashboard Overview</h1>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-ticket-alt"></i></div>
                <div class="stat-content">
                    <h3>Total Transactions</h3>
                    <div class="value"><?php echo $stats['total'] ?? 0; ?></div>
                    <div class="sub">Today</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                <div class="stat-content">
                    <h3>Completed</h3>
                    <div class="value"><?php echo $stats['completed'] ?? 0; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
                <div class="stat-content">
                    <h3>Waiting</h3>
                    <div class="value"><?php echo $stats['waiting'] ?? 0; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple"><i class="fas fa-desktop"></i></div>
                <div class="stat-content">
                    <h3>Open Windows</h3>
                    <div class="value"><?php echo $stats['open_windows'] ?? 0; ?></div>
                </div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-line"></i> System Metrics</h3>
                        <div class="congestion-indicator congestion-<?php echo $metrics['congestion_level']; ?>">
                            <span class="congestion-dot"></span>
                            <span><?php echo ucfirst($metrics['congestion_level']); ?> Congestion</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
                            <div style="text-align: center; padding: 1rem;">
                                <div style="font-size: 0.8125rem; color: var(--gray-500);">Arrival Rate (λ)</div>
                                <div style="font-size: 1.5rem; font-weight: 700;"><?php echo number_format($metrics['arrival_rate'], 2); ?>/min</div>
                            </div>
                            <div style="text-align: center; padding: 1rem;">
                                <div style="font-size: 0.8125rem; color: var(--gray-500);">Service Rate (μ)</div>
                                <div style="font-size: 1.5rem; font-weight: 700;"><?php echo number_format($metrics['service_rate'], 2); ?>/min</div>
                            </div>
                            <div style="text-align: center; padding: 1rem;">
                                <div style="font-size: 0.8125rem; color: var(--gray-500);">Utilization (ρ)</div>
                                <div style="font-size: 1.5rem; font-weight: 700;"><?php echo number_format($metrics['utilization'] * 100, 1); ?>%</div>
                            </div>
                            <div style="text-align: center; padding: 1rem;">
                                <div style="font-size: 0.8125rem; color: var(--gray-500);">Avg Wait Time (Wq)</div>
                                <div style="font-size: 1.5rem; font-weight: 700;"><?php echo formatTime($metrics['avg_wait_time']); ?></div>
                            </div>
                            <div style="text-align: center; padding: 1rem;">
                                <div style="font-size: 0.8125rem; color: var(--gray-500);">Throughput</div>
                                <div style="font-size: 1.5rem; font-weight: 700;"><?php echo $metrics['throughput']; ?>/hr</div>
                            </div>
                            <div style="text-align: center; padding: 1rem;">
                                <div style="font-size: 0.8125rem; color: var(--gray-500);">Queue Length</div>
                                <div style="font-size: 1.5rem; font-weight: 700;"><?php echo $metrics['queue_length']; ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h3><i class="fas fa-window-restore"></i> Cashier Windows</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Window</th>
                                        <th>Status</th>
                                        <th>Assigned To</th>
                                        <th>Current Queue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($windows as $window): ?>
                                    <tr>
                                        <td><strong><?php echo $window['window_name']; ?></strong></td>
                                        <td>
                                            <span class="badge badge-<?php echo $window['status'] === 'open' ? 'success' : ($window['status'] === 'break' ? 'warning' : 'gray'); ?>">
                                                <?php echo ucfirst($window['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $window['assigned_user_name'] ?? '-'; ?></td>
                                        <td><?php echo $window['current_queue'] ?? '-'; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-calendar-day"></i> Today's Summary</h3>
                    </div>
                    <div class="card-body">
                        <div class="ticket-info">
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Total Transactions</span>
                                <span class="ticket-info-value"><?php echo $dailyReport['total_transactions']; ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Completed</span>
                                <span class="ticket-info-value text-success"><?php echo $dailyReport['completed']; ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Skipped</span>
                                <span class="ticket-info-value text-warning"><?php echo $dailyReport['skipped']; ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Avg Wait Time</span>
                                <span class="ticket-info-value"><?php echo formatTime($dailyReport['avg_wait_time'] ?? 0); ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Avg Service Time</span>
                                <span class="ticket-info-value"><?php echo formatTime($dailyReport['avg_service_time'] ?? 0); ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Peak Hour</span>
                                <span class="ticket-info-value"><?php echo $dailyReport['peak_hour'] !== null ? $dailyReport['peak_hour'] . ':00' : 'N/A'; ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Total Revenue</span>
                                <span class="ticket-info-value">₱<?php echo number_format($dailyReport['total_revenue'] ?? 0, 2); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h3><i class="fas fa-tools"></i> Quick Actions</h3>
                    </div>
                    <div class="card-body">
                        <a href="users.php?action=add" class="btn btn-primary btn-sm" style="width:100%;margin-bottom:0.5rem;">
                            <i class="fas fa-user-plus"></i> Add New Admin
                        </a>
                        <a href="config.php" class="btn btn-secondary btn-sm" style="width:100%;margin-bottom:0.5rem;">
                            <i class="fas fa-cogs"></i> System Configuration
                        </a>
                        <a href="reports.php?export=daily" class="btn btn-secondary btn-sm" style="width:100%;margin-bottom:0.5rem;">
                            <i class="fas fa-download"></i> Export Daily Report
                        </a>
                        <a href="backup.php" class="btn btn-outline btn-sm" style="width:100%;">
                            <i class="fas fa-database"></i> Backup Database
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
