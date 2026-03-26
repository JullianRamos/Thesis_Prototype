<?php
$pageTitle = 'Backup & Maintenance';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/SystemConfig.php';
require_once __DIR__ . '/../classes/QueueManager.php';

requireRole(ROLE_SUPERADMIN);

$config = new SystemConfig();
$queueManager = new QueueManager();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'backup') {
        $config->downloadBackup();
    } elseif ($action === 'reset_queue') {
        $queueManager->resetDailyQueue();
        logActivity($_SESSION['user_id'], 'reset_queue', 'Daily queue reset');
        $message = 'Daily queue has been reset';
    }
}

if (isset($_GET['download_backup'])) {
    $config->downloadBackup();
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
            <li><a href="reports.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="logs.php" class="sidebar-link"><i class="fas fa-history"></i> Activity Logs</a></li>
            <li><a href="backup.php" class="sidebar-link active"><i class="fas fa-database"></i> Backup</a></li>
        </ul>
    </aside>
    
    <main class="main-content">
        <h1 style="font-size: 1.5rem; margin-bottom: 1.5rem;">Backup & Maintenance</h1>
        
        <?php if ($message): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-database"></i> Database Backup</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">Download a complete backup of the database including all tables and data.</p>
                    <a href="?download_backup=1" class="btn btn-primary">
                        <i class="fas fa-download"></i> Download Backup
                    </a>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-sync"></i> Reset Daily Queue</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">Cancel all waiting tickets and reset the queue for the day. This action cannot be undone.</p>
                    <form method="POST" onsubmit="return confirm('Are you sure you want to reset the daily queue? All waiting tickets will be cancelled.')">
                        <input type="hidden" name="action" value="reset_queue">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash-alt"></i> Reset Queue
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-info-circle"></i> System Information</h3>
                </div>
                <div class="card-body">
                    <div class="ticket-info">
                        <div class="ticket-info-row">
                            <span class="ticket-info-label">PHP Version</span>
                            <span class="ticket-info-value"><?php echo phpversion(); ?></span>
                        </div>
                        <div class="ticket-info-row">
                            <span class="ticket-info-label">Server Software</span>
                            <span class="ticket-info-value"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></span>
                        </div>
                        <div class="ticket-info-row">
                            <span class="ticket-info-label">Database</span>
                            <span class="ticket-info-value">MySQL (<?php echo DB_NAME; ?>)</span>
                        </div>
                        <div class="ticket-info-row">
                            <span class="ticket-info-label">System Time</span>
                            <span class="ticket-info-value"><?php echo date('Y-m-d H:i:s'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
