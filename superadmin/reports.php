<?php
$pageTitle = 'Reports';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/ReportManager.php';
require_once __DIR__ . '/../classes/DecisionSupport.php';

requireRole(ROLE_SUPERADMIN);

$reportManager = new ReportManager();
$dss = new DecisionSupport();

$selectedDate = $_GET['date'] ?? date('Y-m-d');
$dailyReport = $reportManager->getDailyReport($selectedDate);
$peakHours = $reportManager->getPeakHourReport($selectedDate);
$categoryReport = $reportManager->getTransactionCategoryReport($selectedDate);
$cashierPerformance = $reportManager->getCashierPerformance($selectedDate);

if (isset($_GET['export'])) {
    if ($_GET['export'] === 'daily') {
        $data = [$dailyReport];
        $reportManager->exportToCSV($data, "daily_report_$selectedDate.csv");
    } elseif ($_GET['export'] === 'category') {
        $reportManager->exportToCSV($categoryReport, "category_report_$selectedDate.csv");
    } elseif ($_GET['export'] === 'hourly') {
        $reportManager->exportToCSV($peakHours, "hourly_report_$selectedDate.csv");
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="layout-with-sidebar">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="users.php" class="sidebar-link"><i class="fas fa-users"></i> User Management</a></li>
            <li><a href="config.php" class="sidebar-link"><i class="fas fa-cogs"></i> Configuration</a></li>
            <li><a href="windows.php" class="sidebar-link"><i class="fas fa-window-maximize"></i> Windows</a></li>
            <li><a href="reports.php" class="sidebar-link active"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="logs.php" class="sidebar-link"><i class="fas fa-history"></i> Activity Logs</a></li>
            <li><a href="backup.php" class="sidebar-link"><i class="fas fa-database"></i> Backup</a></li>
        </ul>
    </aside>
    
    <main class="main-content">
        <div class="flex flex-between flex-center mb-4">
            <h1 style="font-size: 1.5rem;">Reports & Analytics</h1>
            <form method="GET" class="flex gap-2">
                <input type="date" name="date" class="form-input" value="<?php echo $selectedDate; ?>" onchange="this.form.submit()">
            </form>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-ticket-alt"></i></div>
                <div class="stat-content">
                    <h3>Total Transactions</h3>
                    <div class="value"><?php echo $dailyReport['total_transactions']; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                <div class="stat-content">
                    <h3>Completed</h3>
                    <div class="value"><?php echo $dailyReport['completed']; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
                <div class="stat-content">
                    <h3>Avg Wait Time</h3>
                    <div class="value"><?php echo formatTime($dailyReport['avg_wait_time'] ?? 0); ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple"><i class="fas fa-peso-sign"></i></div>
                <div class="stat-content">
                    <h3>Total Revenue</h3>
                    <div class="value">₱<?php echo number_format($dailyReport['total_revenue'] ?? 0, 0); ?></div>
                </div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-area"></i> Hourly Distribution</h3>
                        <a href="?date=<?php echo $selectedDate; ?>&export=hourly" class="btn btn-sm btn-secondary">
                            <i class="fas fa-download"></i> Export
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Hour</th>
                                        <th>Total</th>
                                        <th>Completed</th>
                                        <th>Avg Wait</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($peakHours as $hour): ?>
                                    <tr>
                                        <td><?php echo str_pad($hour['hour'], 2, '0', STR_PAD_LEFT); ?>:00</td>
                                        <td><?php echo $hour['total']; ?></td>
                                        <td><?php echo $hour['completed']; ?></td>
                                        <td><?php echo formatTime($hour['avg_wait'] ?? 0); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($peakHours)): ?>
                                    <tr><td colspan="4" class="text-center text-muted">No data available</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h3><i class="fas fa-user-tie"></i> Cashier Performance</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Cashier</th>
                                        <th>Window</th>
                                        <th>Transactions</th>
                                        <th>Avg Service</th>
                                        <th>Collected</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cashierPerformance as $perf): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($perf['full_name']); ?></td>
                                        <td><?php echo $perf['window_number']; ?></td>
                                        <td><?php echo $perf['transactions_handled']; ?></td>
                                        <td><?php echo formatTime($perf['avg_service_time'] ?? 0); ?></td>
                                        <td>₱<?php echo number_format($perf['total_collected'] ?? 0, 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($cashierPerformance)): ?>
                                    <tr><td colspan="5" class="text-center text-muted">No data available</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-pie-chart"></i> Transaction Categories</h3>
                        <a href="?date=<?php echo $selectedDate; ?>&export=category" class="btn btn-sm btn-secondary">
                            <i class="fas fa-download"></i> Export
                        </a>
                    </div>
                    <div class="card-body">
                        <?php foreach ($categoryReport as $cat): ?>
                        <div style="padding: 0.75rem 0; border-bottom: 1px solid var(--gray-100);">
                            <div class="flex flex-between flex-center">
                                <span><strong><?php echo $cat['type_name']; ?></strong></span>
                                <span class="badge badge-info"><?php echo $cat['total']; ?></span>
                            </div>
                            <div style="font-size: 0.8125rem; color: var(--gray-500); margin-top: 0.25rem;">
                                Completed: <?php echo $cat['completed']; ?> | 
                                Avg: <?php echo formatTime($cat['avg_service_time'] ?? 0); ?> |
                                ₱<?php echo number_format($cat['total_amount'] ?? 0, 0); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($categoryReport)): ?>
                        <p class="text-center text-muted">No data available</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h3><i class="fas fa-calendar-day"></i> Daily Summary</h3>
                        <a href="?date=<?php echo $selectedDate; ?>&export=daily" class="btn btn-sm btn-secondary">
                            <i class="fas fa-download"></i> Export
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="ticket-info">
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Date</span>
                                <span class="ticket-info-value"><?php echo date('F d, Y', strtotime($selectedDate)); ?></span>
                            </div>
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
                                <span class="ticket-info-label">Cancelled</span>
                                <span class="ticket-info-value text-danger"><?php echo $dailyReport['cancelled']; ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Pending</span>
                                <span class="ticket-info-value"><?php echo $dailyReport['pending']; ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Peak Hour</span>
                                <span class="ticket-info-value"><?php echo $dailyReport['peak_hour'] !== null ? $dailyReport['peak_hour'] . ':00 (' . $dailyReport['peak_hour_count'] . ' transactions)' : 'N/A'; ?></span>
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
                                <span class="ticket-info-label">Total Revenue</span>
                                <span class="ticket-info-value">₱<?php echo number_format($dailyReport['total_revenue'] ?? 0, 2); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
