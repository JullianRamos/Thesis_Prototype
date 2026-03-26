<?php
$pageTitle = 'Queue Display';
require_once 'config/config.php';
require_once 'classes/SystemConfig.php';

$config = new SystemConfig();
$showName = $config->get('display_name_on_screen', '0') === '1';
$audioEnabled = $config->get('audio_notification', '1') === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Display - <?php echo SITE_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        body {
            overflow: hidden;
        }
        .display-now-serving .number {
            transition: transform 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="public-display" id="public-display">
        <div class="display-header">
            <h1><i class="fas fa-university"></i> <?php echo ORGANIZATION; ?></h1>
            <p><?php echo DEPARTMENT; ?> - Queue Management System</p>
        </div>
        
        <div class="display-now-serving">
            <div class="label">Now Serving</div>
            <div class="number" id="now-serving-number">---</div>
            <div class="window" id="now-serving-window">Please Wait</div>
        </div>
        
        <div style="margin-top: 2rem;">
            <h2 style="text-align: center; margin-bottom: 1rem; opacity: 0.8;">
                <i class="fas fa-list"></i> Next in Line
            </h2>
            <div class="display-next-grid" id="next-in-line">
                <div class="display-next-item">
                    <div class="number">---</div>
                    <div class="type">Waiting</div>
                </div>
            </div>
        </div>
        
        <div style="position: fixed; bottom: 2rem; left: 2rem; right: 2rem; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div class="congestion-indicator congestion-low" id="congestion-display">
                    <span class="congestion-dot"></span>
                    <span>Low Traffic</span>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 2rem; opacity: 0.7;">
                <div>
                    <i class="fas fa-users"></i>
                    <span id="display-queue-count">0</span> in queue
                </div>
                <div id="current-time"></div>
            </div>
        </div>
    </div>
    
    <?php if ($audioEnabled): ?>
    <audio id="notification-audio" preload="auto">
        <source src="<?php echo BASE_URL; ?>assets/audio/notification.mp3" type="audio/mpeg">
    </audio>
    <?php endif; ?>
    
    <script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>
    <script>
        function updateTime() {
            const now = new Date();
            document.getElementById('current-time').textContent = now.toLocaleTimeString();
        }
        updateTime();
        setInterval(updateTime, 1000);
        
        DisplayModule.init();
    </script>
</body>
</html>
