<?php
$pageTitle = 'Queue Registration';
require_once 'config/config.php';
require_once 'classes/SystemConfig.php';

$config = new SystemConfig();
$transactionTypes = $config->getTransactionTypes();
$priorityCategories = $config->getPriorityCategories();
?>
<?php include 'includes/header.php'; ?>

<main class="container" style="padding: 2rem 1rem;">
    <div style="max-width: 600px; margin: 0 auto;">
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-ticket-alt"></i> Queue Registration</h2>
            </div>
            <div class="card-body" id="registration-container">
                <form id="queue-registration-form">
                    <div class="form-group">
                        <label class="form-label" for="student_number">Student Number</label>
                        <input type="text" id="student_number" name="student_number" class="form-input" placeholder="e.g., 2024-00001">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="full_name">Full Name <span class="text-danger">*</span></label>
                        <input type="text" id="full_name" name="full_name" class="form-input" required placeholder="Last Name, First Name MI">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="section">Section / Course</label>
                        <input type="text" id="section" name="section" class="form-input" placeholder="e.g., BSIT 3-A">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="transaction_type_id">Transaction Type <span class="text-danger">*</span></label>
                        <select id="transaction_type_id" name="transaction_type_id" class="form-select" required>
                            <option value="">Select Transaction Type</option>
                            <?php foreach ($transactionTypes as $type): ?>
                            <option value="<?php echo $type['id']; ?>"><?php echo $type['type_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="payment_amount">Payment Amount (₱)</label>
                        <input type="number" id="payment_amount" name="payment_amount" class="form-input" step="0.01" min="0" placeholder="0.00">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Priority Status (Optional)</label>
                        <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 0.5rem;">
                            <?php foreach ($priorityCategories as $cat): ?>
                            <?php if ($cat['category_code'] !== 'normal'): ?>
                            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="radio" name="priority_category_id" value="<?php echo $cat['id']; ?>">
                                <span><?php echo $cat['category_name']; ?></span>
                            </label>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 1rem;">
                        <i class="fas fa-ticket-alt"></i> Get Queue Number
                    </button>
                </form>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h3><i class="fas fa-info-circle"></i> Queue Information</h3>
            </div>
            <div class="card-body">
                <div class="stats-grid" style="grid-template-columns: repeat(2, 1fr);">
                    <div class="stat-card">
                        <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                        <div class="stat-content">
                            <h3>In Queue</h3>
                            <div class="value" id="current-queue-count">--</div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green"><i class="fas fa-clock"></i></div>
                        <div class="stat-content">
                            <h3>Est. Wait</h3>
                            <div class="value" id="est-wait-time">--</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
async function updateQueueInfo() {
    try {
        const response = await fetch('<?php echo BASE_URL; ?>api/queue/info.php');
        const data = await response.json();
        if (data.success) {
            document.getElementById('current-queue-count').textContent = data.waiting_count;
            document.getElementById('est-wait-time').textContent = data.estimated_wait;
        }
    } catch (e) {}
}

updateQueueInfo();
setInterval(updateQueueInfo, 10000);
</script>

<?php include 'includes/footer.php'; ?>
