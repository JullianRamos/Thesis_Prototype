<?php
$pageTitle = 'My Window';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/WindowManager.php';
require_once __DIR__ . '/../classes/QueueManager.php';

requireRole([ROLE_ADMIN, ROLE_SUPERADMIN]);

$windowManager = new WindowManager();
$queueManager = new QueueManager();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'select_window') {
        $windowNumber = (int)$_POST['window_number'];
        $result = $windowManager->openWindow($windowNumber, $_SESSION['user_id']);
        if ($result['success']) {
            $_SESSION['window_number'] = $windowNumber;
            $message = "You are now assigned to Window $windowNumber";
        }
    } elseif ($action === 'close_window') {
        $windowNumber = $_SESSION['window_number'];
        $result = $windowManager->closeWindow($windowNumber);
        if ($result['success']) {
            $_SESSION['window_number'] = null;
            $message = "Window closed";
        } else {
            $message = $result['error'] ?? 'Cannot close window';
        }
    }
}

$windows = $windowManager->getAllWindows();
$currentWindow = $_SESSION['window_number'] ?? null;
$myWindow = null;
$currentTicket = null;

if ($currentWindow) {
    $myWindow = $windowManager->getWindow($currentWindow);
    if ($myWindow && $myWindow['current_ticket_id']) {
        $currentTicket = $queueManager->getTicketById($myWindow['current_ticket_id']);
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="layout-with-sidebar">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="queue.php" class="sidebar-link"><i class="fas fa-list-ol"></i> Queue Management</a></li>
            <li><a href="reports.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="window.php" class="sidebar-link active"><i class="fas fa-desktop"></i> My Window</a></li>
        </ul>
    </aside>
    
    <main class="main-content">
        <h1 style="font-size: 1.5rem; margin-bottom: 1.5rem;">My Window</h1>
        
        <?php if ($message): ?>
        <div class="alert alert-info"><i class="fas fa-info-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if (!$currentWindow): ?>
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-desktop"></i> Select Your Window</h3>
            </div>
            <div class="card-body">
                <p class="text-muted mb-4">Please select a window to start serving customers.</p>
                
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));">
                    <?php foreach ($windows as $window): ?>
                    <div class="card" style="<?php echo $window['status'] === 'open' ? 'opacity: 0.6;' : ''; ?>">
                        <div class="card-body text-center">
                            <div style="font-size: 2rem; color: var(--primary); margin-bottom: 0.5rem;">
                                <i class="fas fa-desktop"></i>
                            </div>
                            <h3><?php echo $window['window_name']; ?></h3>
                            <span class="badge badge-<?php echo $window['status'] === 'open' ? 'success' : 'gray'; ?> mb-3">
                                <?php echo ucfirst($window['status']); ?>
                            </span>
                            
                            <?php if ($window['status'] === 'closed'): ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="select_window">
                                <input type="hidden" name="window_number" value="<?php echo $window['window_number']; ?>">
                                <button type="submit" class="btn btn-primary btn-sm" style="width: 100%;">
                                    <i class="fas fa-sign-in-alt"></i> Select
                                </button>
                            </form>
                            <?php else: ?>
                            <p class="text-muted" style="font-size: 0.8125rem;">
                                <?php echo $window['assigned_user_name'] ?? 'In use'; ?>
                            </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <?php else: ?>
        
        <div class="dashboard-grid">
            <div>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-desktop"></i> <?php echo $myWindow['window_name']; ?></h3>
                        <span class="badge badge-success">Open</span>
                    </div>
                    <div class="card-body">
                        <div class="ticket-info mb-4">
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Window Number</span>
                                <span class="ticket-info-value"><?php echo $currentWindow; ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Assigned To</span>
                                <span class="ticket-info-value"><?php echo $_SESSION['full_name']; ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Status</span>
                                <span class="ticket-info-value"><?php echo $currentTicket ? 'Serving' : 'Available'; ?></span>
                            </div>
                        </div>
                        
                        <form method="POST">
                            <input type="hidden" name="action" value="close_window">
                            <button type="submit" class="btn btn-danger" style="width: 100%;" 
                                    <?php echo $currentTicket ? 'disabled' : ''; ?>
                                    onclick="return confirm('Close this window?')">
                                <i class="fas fa-door-closed"></i> Close Window
                            </button>
                        </form>
                        <?php if ($currentTicket): ?>
                        <p class="text-muted text-center mt-2" style="font-size: 0.8125rem;">
                            Complete current transaction before closing
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user-clock"></i> Current Transaction</h3>
                    </div>
                    <div class="card-body" id="current-transaction">
                        <input type="hidden" id="current-window" value="<?php echo $currentWindow; ?>">
                        
                        <?php if ($currentTicket): ?>
                        <div class="queue-display">
                            <div class="queue-number-large"><?php echo $currentTicket['queue_number']; ?></div>
                            <div class="queue-label">Now Serving</div>
                        </div>
                        <div class="ticket-info">
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Name</span>
                                <span class="ticket-info-value"><?php echo htmlspecialchars($currentTicket['full_name']); ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Student No.</span>
                                <span class="ticket-info-value"><?php echo $currentTicket['student_number'] ?: 'N/A'; ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Section</span>
                                <span class="ticket-info-value"><?php echo $currentTicket['section'] ?: 'N/A'; ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Transaction</span>
                                <span class="ticket-info-value"><?php echo $currentTicket['type_name']; ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Amount</span>
                                <span class="ticket-info-value">₱<?php echo number_format($currentTicket['payment_amount'], 2); ?></span>
                            </div>
                        </div>
                        <div class="flex gap-2 mt-3">
                            <button class="btn btn-success flex-1" id="btn-complete">
                                <i class="fas fa-check"></i> Complete
                            </button>
                            <button class="btn btn-warning" id="btn-skip">
                                <i class="fas fa-forward"></i> Skip
                            </button>
                        </div>
                        <?php else: ?>
                        <div class="text-center text-muted" style="padding: 3rem;">
                            <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                            <p>No active transaction</p>
                            <button class="btn btn-primary btn-lg mt-3" id="btn-call-next">
                                <i class="fas fa-bullhorn"></i> Call Next
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <?php endif; ?>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    QueueModule.init();
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
