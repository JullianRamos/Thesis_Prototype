<?php
$pageTitle = 'Queue Management';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/QueueManager.php';
require_once __DIR__ . '/../classes/DecisionSupport.php';

requireRole([ROLE_ADMIN, ROLE_SUPERADMIN]);

$queueManager = new QueueManager();
$dss = new DecisionSupport();

$waiting = $queueManager->getWaitingQueue();
$serving = $queueManager->getCurrentlyServing();
$stats = $queueManager->getDailyStats();

$db = new Database();
$result = $db->query("
    SELECT qt.*, tt.type_name, pc.category_name
    FROM queue_tickets qt
    LEFT JOIN transaction_types tt ON qt.transaction_type_id = tt.id
    LEFT JOIN priority_categories pc ON qt.priority_category_id = pc.id
    WHERE DATE(qt.created_at) = CURDATE()
    ORDER BY qt.created_at DESC
    LIMIT 100
");
$allTickets = [];
while ($row = $result->fetch_assoc()) {
    $allTickets[] = $row;
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="layout-with-sidebar">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="queue.php" class="sidebar-link active"><i class="fas fa-list-ol"></i> Queue Management</a></li>
            <li><a href="reports.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="window.php" class="sidebar-link"><i class="fas fa-desktop"></i> My Window</a></li>
        </ul>
    </aside>
    
    <main class="main-content">
        <div class="flex flex-between flex-center mb-4">
            <h1 style="font-size: 1.5rem;">Queue Management</h1>
            <div class="flex gap-2">
                <span class="badge badge-info" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                    <i class="fas fa-users"></i> <?php echo count($waiting); ?> Waiting
                </span>
                <span class="badge badge-success" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                    <i class="fas fa-user-check"></i> <?php echo count($serving); ?> Serving
                </span>
            </div>
        </div>
        
        <div class="stats-grid" style="grid-template-columns: repeat(5, 1fr);">
            <div class="stat-card">
                <div class="stat-content">
                    <h3>Total Today</h3>
                    <div class="value"><?php echo $stats['total'] ?? 0; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-content">
                    <h3>Waiting</h3>
                    <div class="value"><?php echo $stats['waiting'] ?? 0; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-content">
                    <h3>Serving</h3>
                    <div class="value"><?php echo $stats['serving'] ?? 0; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-content">
                    <h3>Completed</h3>
                    <div class="value"><?php echo $stats['completed'] ?? 0; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-content">
                    <h3>Skipped</h3>
                    <div class="value"><?php echo $stats['skipped'] ?? 0; ?></div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> All Transactions Today</h3>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Queue #</th>
                                <th>Name</th>
                                <th>Student No.</th>
                                <th>Transaction</th>
                                <th>Amount</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Time</th>
                                <th>Wait Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allTickets as $ticket): ?>
                            <tr>
                                <td><strong><?php echo $ticket['queue_number']; ?></strong></td>
                                <td><?php echo htmlspecialchars($ticket['full_name']); ?></td>
                                <td><?php echo $ticket['student_number'] ?: '-'; ?></td>
                                <td><?php echo $ticket['type_name']; ?></td>
                                <td>₱<?php echo number_format($ticket['payment_amount'], 2); ?></td>
                                <td>
                                    <?php if ($ticket['category_name'] && $ticket['category_name'] !== 'Normal'): ?>
                                    <span class="badge badge-purple"><?php echo $ticket['category_name']; ?></span>
                                    <?php else: ?>
                                    <span class="badge badge-gray">Normal</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $ticket['status'] === 'completed' ? 'success' : 
                                            ($ticket['status'] === 'serving' ? 'info' : 
                                            ($ticket['status'] === 'skipped' ? 'warning' : 
                                            ($ticket['status'] === 'cancelled' ? 'danger' : 'gray'))); 
                                    ?>">
                                        <?php echo ucfirst($ticket['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('H:i', strtotime($ticket['created_at'])); ?></td>
                                <td>
                                    <?php if ($ticket['status'] === 'completed'): ?>
                                    <?php echo formatTime($ticket['actual_wait_time']); ?>
                                    <?php elseif ($ticket['status'] === 'waiting'): ?>
                                    <?php echo formatTime(time() - strtotime($ticket['created_at'])); ?>
                                    <?php else: ?>
                                    -
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($allTickets)): ?>
                            <tr><td colspan="9" class="text-center text-muted">No transactions today</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
