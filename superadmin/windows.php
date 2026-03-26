<?php
$pageTitle = 'Window Management';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/WindowManager.php';

requireRole(ROLE_SUPERADMIN);

$windowManager = new WindowManager();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        if ($windowManager->createWindow($_POST['window_number'], $_POST['window_name'])) {
            $message = 'Window created successfully';
        } else {
            $error = 'Failed to create window';
        }
    } elseif ($action === 'update') {
        $windowManager->updateWindow($_POST['window_number'], [
            'window_name' => $_POST['window_name'],
            'specialization' => $_POST['specialization']
        ]);
        $message = 'Window updated';
    } elseif ($action === 'delete') {
        if ($windowManager->deleteWindow($_POST['window_number'])) {
            $message = 'Window deleted';
        } else {
            $error = 'Cannot delete open window';
        }
    } elseif ($action === 'open') {
        $windowManager->openWindow($_POST['window_number']);
        $message = 'Window opened';
    } elseif ($action === 'close') {
        $result = $windowManager->closeWindow($_POST['window_number']);
        if ($result['success']) {
            $message = 'Window closed';
        } else {
            $error = $result['error'] ?? 'Failed to close window';
        }
    }
}

$windows = $windowManager->getAllWindows();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="layout-with-sidebar">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="users.php" class="sidebar-link"><i class="fas fa-users"></i> User Management</a></li>
            <li><a href="config.php" class="sidebar-link"><i class="fas fa-cogs"></i> Configuration</a></li>
            <li><a href="windows.php" class="sidebar-link active"><i class="fas fa-window-maximize"></i> Windows</a></li>
            <li><a href="reports.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="logs.php" class="sidebar-link"><i class="fas fa-history"></i> Activity Logs</a></li>
            <li><a href="backup.php" class="sidebar-link"><i class="fas fa-database"></i> Backup</a></li>
        </ul>
    </aside>
    
    <main class="main-content">
        <div class="flex flex-between flex-center mb-4">
            <h1 style="font-size: 1.5rem;">Cashier Windows</h1>
            <button class="btn btn-primary" data-modal-toggle="addWindowModal">
                <i class="fas fa-plus"></i> Add Window
            </button>
        </div>
        
        <?php if ($message): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="stats-grid" style="grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));">
            <?php foreach ($windows as $window): ?>
            <div class="card">
                <div class="card-header">
                    <h3><?php echo htmlspecialchars($window['window_name']); ?></h3>
                    <span class="badge badge-<?php echo $window['status'] === 'open' ? 'success' : ($window['status'] === 'break' ? 'warning' : 'gray'); ?>">
                        <?php echo ucfirst($window['status']); ?>
                    </span>
                </div>
                <div class="card-body">
                    <div class="ticket-info">
                        <div class="ticket-info-row">
                            <span class="ticket-info-label">Window #</span>
                            <span class="ticket-info-value"><?php echo $window['window_number']; ?></span>
                        </div>
                        <div class="ticket-info-row">
                            <span class="ticket-info-label">Assigned To</span>
                            <span class="ticket-info-value"><?php echo $window['assigned_user_name'] ?? 'None'; ?></span>
                        </div>
                        <div class="ticket-info-row">
                            <span class="ticket-info-label">Current Queue</span>
                            <span class="ticket-info-value"><?php echo $window['current_queue'] ?? 'None'; ?></span>
                        </div>
                        <div class="ticket-info-row">
                            <span class="ticket-info-label">Specialization</span>
                            <span class="ticket-info-value"><?php echo $window['specialization'] ?? 'General'; ?></span>
                        </div>
                    </div>
                    
                    <div class="flex gap-2 mt-3">
                        <?php if ($window['status'] === 'closed'): ?>
                        <form method="POST" style="flex:1;">
                            <input type="hidden" name="action" value="open">
                            <input type="hidden" name="window_number" value="<?php echo $window['window_number']; ?>">
                            <button type="submit" class="btn btn-success btn-sm" style="width:100%;">
                                <i class="fas fa-door-open"></i> Open
                            </button>
                        </form>
                        <?php else: ?>
                        <form method="POST" style="flex:1;">
                            <input type="hidden" name="action" value="close">
                            <input type="hidden" name="window_number" value="<?php echo $window['window_number']; ?>">
                            <button type="submit" class="btn btn-warning btn-sm" style="width:100%;">
                                <i class="fas fa-door-closed"></i> Close
                            </button>
                        </form>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="window_number" value="<?php echo $window['window_number']; ?>">
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this window?')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>

<div class="modal-overlay" id="addWindowModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Add New Window</h2>
            <button class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="create">
                
                <div class="form-group">
                    <label class="form-label">Window Number</label>
                    <input type="number" name="window_number" class="form-input" required min="1">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Window Name</label>
                    <input type="text" name="window_name" class="form-input" placeholder="e.g., Window 4">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Window</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
