<?php
$pageTitle = 'Activity Logs';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/ReportManager.php';

requireRole(ROLE_SUPERADMIN);

$reportManager = new ReportManager();

$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
$logs = $reportManager->getActivityLogs($limit);
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="layout-with-sidebar">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="users.php" class="sidebar-link"><i class="fas fa-users"></i> User Management</a></li>
            <li><a href="config.php" class="sidebar-link"><i class="fas fa-cogs"></i> Configuration</a></li>
            <li><a href="windows.php" class="sidebar-link"><i class="fas fa-window-maximize"></i> Windows</a></li>
            <li><a href="reports.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="logs.php" class="sidebar-link active"><i class="fas fa-history"></i> Activity Logs</a></li>
            <li><a href="backup.php" class="sidebar-link"><i class="fas fa-database"></i> Backup</a></li>
        </ul>
    </aside>
    
    <main class="main-content">
        <div class="flex flex-between flex-center mb-4">
            <h1 style="font-size: 1.5rem;">Activity Logs</h1>
            <form method="GET" class="flex gap-2">
                <select name="limit" class="form-select" onchange="this.form.submit()">
                    <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>Last 50</option>
                    <option value="100" <?php echo $limit == 100 ? 'selected' : ''; ?>>Last 100</option>
                    <option value="200" <?php echo $limit == 200 ? 'selected' : ''; ?>>Last 200</option>
                    <option value="500" <?php echo $limit == 500 ? 'selected' : ''; ?>>Last 500</option>
                </select>
            </form>
        </div>
        
        <div class="card">
            <div class="card-body">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Details</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                            <tr>
                                <td style="white-space: nowrap;"><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                                <td>
                                    <?php if ($log['username']): ?>
                                    <strong><?php echo htmlspecialchars($log['username']); ?></strong>
                                    <?php else: ?>
                                    <span class="text-muted">System</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo strpos($log['action'], 'login') !== false ? 'success' : 
                                            (strpos($log['action'], 'logout') !== false ? 'gray' : 
                                            (strpos($log['action'], 'delete') !== false ? 'danger' : 
                                            (strpos($log['action'], 'create') !== false ? 'info' : 'warning'))); 
                                    ?>">
                                        <?php echo htmlspecialchars($log['action']); ?>
                                    </span>
                                </td>
                                <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis;">
                                    <?php echo htmlspecialchars($log['details'] ?? ''); ?>
                                </td>
                                <td><code><?php echo htmlspecialchars($log['ip_address']); ?></code></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($logs)): ?>
                            <tr><td colspan="5" class="text-center text-muted">No activity logs found</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
