<?php
$pageTitle = 'System Configuration';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/SystemConfig.php';

requireRole(ROLE_SUPERADMIN);

$config = new SystemConfig();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_config') {
        foreach ($_POST['config'] as $key => $value) {
            $config->set($key, $value, $_SESSION['user_id']);
        }
        $message = 'Configuration updated successfully';
    } elseif ($action === 'update_transaction') {
        $config->updateTransactionType($_POST['type_id'], [
            'type_name' => $_POST['type_name'],
            'priority_weight' => $_POST['priority_weight'],
            'estimated_service_time' => $_POST['estimated_service_time']
        ]);
        $message = 'Transaction type updated';
    } elseif ($action === 'update_priority') {
        $config->updatePriorityCategory($_POST['category_id'], [
            'category_name' => $_POST['category_name'],
            'priority_level' => $_POST['priority_level']
        ]);
        $message = 'Priority category updated';
    }
}

$allConfig = $config->getAll();
$transactionTypes = $config->getTransactionTypes();
$priorityCategories = $config->getPriorityCategories();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="layout-with-sidebar">
    <aside class="sidebar">
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="users.php" class="sidebar-link"><i class="fas fa-users"></i> User Management</a></li>
            <li><a href="config.php" class="sidebar-link active"><i class="fas fa-cogs"></i> Configuration</a></li>
            <li><a href="windows.php" class="sidebar-link"><i class="fas fa-window-maximize"></i> Windows</a></li>
            <li><a href="reports.php" class="sidebar-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="logs.php" class="sidebar-link"><i class="fas fa-history"></i> Activity Logs</a></li>
            <li><a href="backup.php" class="sidebar-link"><i class="fas fa-database"></i> Backup</a></li>
        </ul>
    </aside>
    
    <main class="main-content">
        <h1 style="font-size: 1.5rem; margin-bottom: 1.5rem;">System Configuration</h1>
        
        <?php if ($message): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        
        <div class="dashboard-grid">
            <div>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-sliders-h"></i> Queue Parameters</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_config">
                            
                            <div class="form-group">
                                <label class="form-label">Aging Rate (per minute)</label>
                                <input type="number" name="config[aging_rate]" class="form-input" step="0.001" 
                                       value="<?php echo $allConfig['aging_rate']['config_value'] ?? '0.01'; ?>">
                                <small class="text-muted">How much priority increases per minute waiting</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Max Aging Bonus</label>
                                <input type="number" name="config[max_aging_bonus]" class="form-input" step="0.1" 
                                       value="<?php echo $allConfig['max_aging_bonus']['config_value'] ?? '2.0'; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Peak Threshold (customers)</label>
                                <input type="number" name="config[peak_threshold]" class="form-input" 
                                       value="<?php echo $allConfig['peak_threshold']['config_value'] ?? '20'; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Utilization Warning (%)</label>
                                <input type="number" name="config[utilization_warning]" class="form-input" step="0.01" 
                                       value="<?php echo $allConfig['utilization_warning']['config_value'] ?? '0.85'; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Utilization Critical (%)</label>
                                <input type="number" name="config[utilization_critical]" class="form-input" step="0.01" 
                                       value="<?php echo $allConfig['utilization_critical']['config_value'] ?? '0.95'; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Prediction Window (minutes)</label>
                                <input type="number" name="config[prediction_window]" class="form-input" 
                                       value="<?php echo $allConfig['prediction_window']['config_value'] ?? '30'; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Dashboard Refresh Interval (ms)</label>
                                <input type="number" name="config[refresh_interval]" class="form-input" 
                                       value="<?php echo $allConfig['refresh_interval']['config_value'] ?? '5000'; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <input type="checkbox" name="config[display_name_on_screen]" value="1" 
                                           <?php echo ($allConfig['display_name_on_screen']['config_value'] ?? '0') === '1' ? 'checked' : ''; ?>>
                                    Show customer name on public display
                                </label>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <input type="checkbox" name="config[audio_notification]" value="1" 
                                           <?php echo ($allConfig['audio_notification']['config_value'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                    Enable audio notifications
                                </label>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Configuration
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-exchange-alt"></i> Transaction Types</h3>
                    </div>
                    <div class="card-body">
                        <?php foreach ($transactionTypes as $type): ?>
                        <form method="POST" class="mb-3" style="padding: 1rem; background: var(--gray-50); border-radius: 8px;">
                            <input type="hidden" name="action" value="update_transaction">
                            <input type="hidden" name="type_id" value="<?php echo $type['id']; ?>">
                            
                            <div class="form-group">
                                <label class="form-label"><?php echo $type['type_code']; ?></label>
                                <input type="text" name="type_name" class="form-input" value="<?php echo htmlspecialchars($type['type_name']); ?>">
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                                <div class="form-group">
                                    <label class="form-label">Weight</label>
                                    <input type="number" name="priority_weight" class="form-input" step="0.01" value="<?php echo $type['priority_weight']; ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Est. Time (sec)</label>
                                    <input type="number" name="estimated_service_time" class="form-input" value="<?php echo $type['estimated_service_time']; ?>">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-sm btn-secondary">Update</button>
                        </form>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h3><i class="fas fa-star"></i> Priority Categories</h3>
                    </div>
                    <div class="card-body">
                        <?php foreach ($priorityCategories as $cat): ?>
                        <form method="POST" class="mb-3" style="padding: 1rem; background: var(--gray-50); border-radius: 8px;">
                            <input type="hidden" name="action" value="update_priority">
                            <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                            
                            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 0.5rem;">
                                <div class="form-group">
                                    <label class="form-label"><?php echo $cat['category_code']; ?></label>
                                    <input type="text" name="category_name" class="form-input" value="<?php echo htmlspecialchars($cat['category_name']); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Level</label>
                                    <input type="number" name="priority_level" class="form-input" value="<?php echo $cat['priority_level']; ?>">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-sm btn-secondary">Update</button>
                        </form>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
