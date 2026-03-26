<?php
$pageTitle = 'Track Queue Status';
require_once 'config/config.php';
?>
<?php include 'includes/header.php'; ?>

<main class="container" style="padding: 2rem 1rem;">
    <div style="max-width: 500px; margin: 0 auto;">
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-search"></i> Track Your Queue</h2>
            </div>
            <div class="card-body">
                <form id="track-queue-form">
                    <div class="form-group">
                        <label class="form-label" for="queue-number-input">Enter Queue Number</label>
                        <input type="text" id="queue-number-input" name="queue_number" class="form-input" 
                               placeholder="e.g., Q-0001" required 
                               value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-search"></i> Track Status
                    </button>
                </form>
            </div>
        </div>
        
        <div id="tracking-result" class="mt-4"></div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h3><i class="fas fa-tv"></i> Now Serving</h3>
            </div>
            <div class="card-body" id="now-serving-preview">
                <div class="text-center text-muted">Loading...</div>
            </div>
        </div>
    </div>
</main>

<script>
async function loadNowServing() {
    try {
        const response = await fetch('<?php echo BASE_URL; ?>api/display/status.php');
        const data = await response.json();
        const container = document.getElementById('now-serving-preview');
        
        if (data.success && data.serving && data.serving.length > 0) {
            container.innerHTML = data.serving.map(s => `
                <div class="queue-item">
                    <span class="queue-item-number">${s.queue_number}</span>
                    <div class="queue-item-info">
                        <div class="queue-item-type">Window ${s.window_number}</div>
                    </div>
                    <span class="badge badge-success">Serving</span>
                </div>
            `).join('');
        } else {
            container.innerHTML = '<div class="text-center text-muted">No active transactions</div>';
        }
    } catch (e) {
        console.error(e);
    }
}

loadNowServing();
setInterval(loadNowServing, 5000);

<?php if (isset($_GET['q'])): ?>
document.getElementById('track-queue-form').dispatchEvent(new Event('submit'));
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>
