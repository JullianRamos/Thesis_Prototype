<?php
$pageTitle = 'Reports';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/ReportManager.php';

requireRole([ROLE_ADMIN, ROLE_SUPERADMIN]);

$reportManager = new ReportManager();

$selectedDate = $_GET['date'] ?? date('Y-m-d');
$dailyReport = $reportManager->getDailyReport($selectedDate);
$peakHours = $reportManager->getPeakHourReport($selectedDate);
$categoryReport = $reportManager->getTransactionCategoryReport($selectedDate);
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="layout-with-sidebar">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="queue.php" class="sidebar-link"><i class="fas fa-list-ol"></i> Queue Management</a></li>
            <li><a href="reports.php" class="sidebar-link active"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="window.php" class="sidebar-link"><i class="fas fa-desktop"></i> My Window</a></li>
        </ul>
    </aside>
    
    <main class="main-content">
        <div class="flex flex-between flex-center mb-4">
            <h1 style="font-size: 1.5rem;">Daily Reports</h1>
            <form method="GET" class="flex gap-2">
                <input type="date" name="date" class="form-input" value="<?php echo $selectedDate; ?>" onchange="this.form.submit()">
            </form>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-ticket-alt"></i></div>
                <div class="stat-content">
                    <h3>Total</h3>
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
                    <h3>Avg Wait</h3>
                    <div class="value"><?php echo formatTime($dailyReport['avg_wait_time'] ?? 0); ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple"><i class="fas fa-fire"></i></div>
                <div class="stat-content">
                    <h3>Peak Hour</h3>
                    <div class="value"><?php echo $dailyReport['peak_hour'] !== null ? $dailyReport['peak_hour'] . ':00' : 'N/A'; ?></div>
                </div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-area"></i> Hourly Distribution</h3>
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
                                    <tr><td colspan="4" class="text-center text-muted">No data</td></tr>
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
                        <h3><i class="fas fa-pie-chart"></i> By Category</h3>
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
                                ₱<?php echo number_format($cat['total_amount'] ?? 0, 0); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($categoryReport)): ?>
                        <p class="text-center text-muted">No data</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h3><i class="fas fa-calendar-day"></i> Summary</h3>
                    </div>
                    <div class="card-body">
                        <div class="ticket-info">
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Date</span>
                                <span class="ticket-info-value"><?php echo date('M d, Y', strtotime($selectedDate)); ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Total</span>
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
                                <span class="ticket-info-label">Avg Wait</span>
                                <span class="ticket-info-value"><?php echo formatTime($dailyReport['avg_wait_time'] ?? 0); ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Revenue</span>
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
