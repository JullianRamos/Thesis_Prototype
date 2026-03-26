<?php
$pageTitle = 'Cashier Dashboard';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/QueueManager.php';
require_once __DIR__ . '/../classes/DecisionSupport.php';
require_once __DIR__ . '/../classes/WindowManager.php';

requireRole([ROLE_ADMIN, ROLE_SUPERADMIN]);

$queueManager = new QueueManager();
$dss = new DecisionSupport();
$windowManager = new WindowManager();

$stats = $queueManager->getDailyStats();
$metrics = $dss->getSystemMetrics();
$alerts = $dss->generateAlerts();
$transactionBreakdown = $dss->getTransactionBreakdown();
$priorityBreakdown = $dss->getPriorityBreakdown();
$waiting = $queueManager->getWaitingQueue();
$serving = $queueManager->getCurrentlyServing();

$currentWindow = $_SESSION['window_number'] ?? null;
$currentTicket = null;

if ($currentWindow) {
    $window = $windowManager->getWindow($currentWindow);
    if ($window && $window['current_ticket_id']) {
        $currentTicket = $queueManager->getTicketById($window['current_ticket_id']);
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="layout-with-sidebar" id="admin-dashboard">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="queue.php" class="sidebar-link"><i class="fas fa-list-ol"></i> Queue Management</a></li>
            <li><a href="reports.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="window.php" class="sidebar-link"><i class="fas fa-desktop"></i> My Window</a></li>
        </ul>
    </aside>
    
    <main class="main-content">
        <div class="flex flex-between flex-center mb-4">
            <h1 style="font-size: 1.5rem;">Cashier Dashboard</h1>
            <div class="congestion-indicator congestion-<?php echo $metrics['congestion_level']; ?>" id="congestion-indicator">
                <span class="congestion-dot"></span>
                <span><?php echo ucfirst($metrics['congestion_level']); ?> Congestion</span>
            </div>
        </div>
        
        <div id="alerts-container">
            <?php foreach ($alerts as $alert): ?>
            <div class="alert alert-<?php echo $alert['level'] === 'critical' ? 'danger' : ($alert['level'] === 'warning' ? 'warning' : 'info'); ?>">
                <i class="fas fa-<?php echo $alert['type'] === 'congestion' ? 'exclamation-triangle' : ($alert['type'] === 'staffing' ? 'user-plus' : 'info-circle'); ?>"></i>
                <span><?php echo $alert['message']; ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                <div class="stat-content">
                    <h3>In Queue</h3>
                    <div class="value" id="waiting-count"><?php echo count($waiting); ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
                <div class="stat-content">
                    <h3>Now Serving</h3>
                    <div class="value"><?php echo count($serving); ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
                <div class="stat-content">
                    <h3>Avg Wait</h3>
                    <div class="value" id="metric-avg-wait"><?php echo formatTime($metrics['avg_wait_time']); ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple"><i class="fas fa-check-double"></i></div>
                <div class="stat-content">
                    <h3>Completed Today</h3>
                    <div class="value"><?php echo $stats['completed'] ?? 0; ?></div>
                </div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user-clock"></i> Current Transaction</h3>
                        <input type="hidden" id="current-window" value="<?php echo $currentWindow ?? 1; ?>">
                    </div>
                    <div class="card-body" id="current-transaction">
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
                                <span class="ticket-info-label">Transaction</span>
                                <span class="ticket-info-value"><?php echo $currentTicket['type_name']; ?></span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Amount</span>
                                <span class="ticket-info-value">₱<?php echo number_format($currentTicket['payment_amount'], 2); ?></span>
                            </div>
                        </div>
                        <div class="flex gap-2 mt-3">
                            <button class="btn btn-success flex-1" id="btn-complete" data-ticket="<?php echo $currentTicket['id']; ?>">
                                <i class="fas fa-check"></i> Complete
                            </button>
                            <button class="btn btn-warning" id="btn-skip" data-ticket="<?php echo $currentTicket['id']; ?>">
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
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Waiting Queue</h3>
                        <span class="badge badge-info"><?php echo count($waiting); ?> waiting</span>
                    </div>
                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                        <ul class="queue-list" id="waiting-list">
                            <?php foreach (array_slice($waiting, 0, 10) as $index => $ticket): ?>
                            <div class="queue-item">
                                <span class="queue-item-number"><?php echo $ticket['queue_number']; ?></span>
                                <div class="queue-item-info">
                                    <div class="queue-item-name"><?php echo htmlspecialchars($ticket['full_name']); ?></div>
                                    <div class="queue-item-type"><?php echo $ticket['type_name']; ?></div>
                                </div>
                                <span class="badge badge-<?php echo $ticket['category_name'] && $ticket['category_name'] !== 'Normal' ? 'purple' : 'gray'; ?>">
                                    #<?php echo $index + 1; ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($waiting)): ?>
                            <div class="text-center text-muted" style="padding: 2rem;">No customers waiting</div>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-brain"></i> QO-DSS Panel</h3>
                    </div>
                    <div class="card-body">
                        <h4 style="font-size: 0.875rem; color: var(--gray-500); margin-bottom: 0.75rem;">SYSTEM METRICS</h4>
                        <div class="ticket-info">
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Arrival Rate (λ)</span>
                                <span class="ticket-info-value" id="metric-arrival-rate"><?php echo number_format($metrics['arrival_rate'], 2); ?>/min</span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Service Rate (μ)</span>
                                <span class="ticket-info-value" id="metric-service-rate"><?php echo number_format($metrics['service_rate'], 2); ?>/min</span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Utilization (ρ)</span>
                                <span class="ticket-info-value" id="metric-utilization"><?php echo number_format($metrics['utilization'] * 100, 1); ?>%</span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Throughput</span>
                                <span class="ticket-info-value" id="metric-throughput"><?php echo $metrics['throughput']; ?>/hr</span>
                            </div>
                            <div class="ticket-info-row">
                                <span class="ticket-info-label">Queue Length</span>
                                <span class="ticket-info-value" id="metric-queue-length"><?php echo $metrics['queue_length']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-pie"></i> Transaction Breakdown</h3>
                    </div>
                    <div class="card-body">
                        <?php foreach ($transactionBreakdown as $item): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0; border-bottom: 1px solid var(--gray-100);">
                            <span><?php echo $item['type_name']; ?></span>
                            <div>
                                <span class="badge badge-info"><?php echo $item['waiting']; ?> waiting</span>
                                <span class="badge badge-success"><?php echo $item['completed']; ?> done</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($transactionBreakdown)): ?>
                        <p class="text-center text-muted">No transactions yet</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h3><i class="fas fa-star"></i> Priority Groups</h3>
                    </div>
                    <div class="card-body">
                        <?php foreach ($priorityBreakdown as $item): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0; border-bottom: 1px solid var(--gray-100);">
                            <span><?php echo $item['category']; ?></span>
                            <span class="badge badge-<?php echo $item['category'] !== 'Normal' ? 'purple' : 'gray'; ?>">
                                <?php echo $item['waiting']; ?> waiting
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h3><i class="fas fa-desktop"></i> Active Windows</h3>
                    </div>
                    <div class="card-body" id="serving-list">
                        <?php foreach ($serving as $s): ?>
                        <div class="queue-item">
                            <span class="queue-item-number"><?php echo $s['queue_number']; ?></span>
                            <div class="queue-item-info">
                                <div class="queue-item-name"><?php echo htmlspecialchars($s['full_name']); ?></div>
                                <div class="queue-item-type"><?php echo $s['window_name'] ?? 'Window ' . $s['window_number']; ?></div>
                            </div>
                            <span class="badge badge-success">Serving</span>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($serving)): ?>
                        <p class="text-center text-muted">No active transactions</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    QueueModule.init();
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
