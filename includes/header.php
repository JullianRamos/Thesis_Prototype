<?php
require_once __DIR__ . '/../config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <div class="logo-icon">Q</div>
                    <div class="logo-text">
                        <h1><?php echo SITE_NAME; ?></h1>
                        <span><?php echo DEPARTMENT; ?></span>
                    </div>
                </div>
                
                <?php if (isLoggedIn()): ?>
                <nav class="nav-menu">
                    <?php if (getUserRole() === ROLE_SUPERADMIN): ?>
                        <a href="<?php echo BASE_URL; ?>superadmin/dashboard.php" class="nav-link">Dashboard</a>
                        <a href="<?php echo BASE_URL; ?>superadmin/users.php" class="nav-link">Users</a>
                        <a href="<?php echo BASE_URL; ?>superadmin/config.php" class="nav-link">Configuration</a>
                        <a href="<?php echo BASE_URL; ?>superadmin/reports.php" class="nav-link">Reports</a>
                        <a href="<?php echo BASE_URL; ?>superadmin/logs.php" class="nav-link">Logs</a>
                    <?php elseif (getUserRole() === ROLE_ADMIN): ?>
                        <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="nav-link">Dashboard</a>
                        <a href="<?php echo BASE_URL; ?>admin/queue.php" class="nav-link">Queue</a>
                        <a href="<?php echo BASE_URL; ?>admin/reports.php" class="nav-link">Reports</a>
                    <?php endif; ?>
                </nav>
                
                <div class="user-menu">
                    <div class="user-info">
                        <div class="name"><?php echo $_SESSION['full_name']; ?></div>
                        <div class="role"><?php echo $_SESSION['role']; ?></div>
                    </div>
                    <a href="<?php echo BASE_URL; ?>logout.php" class="btn btn-sm btn-outline" style="color:#fff;border-color:rgba(255,255,255,0.3);">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
                <?php else: ?>
                <div class="nav-menu">
                    <a href="<?php echo BASE_URL; ?>index.php" class="nav-link">Get Queue</a>
                    <a href="<?php echo BASE_URL; ?>track.php" class="nav-link">Track Status</a>
                    <a href="<?php echo BASE_URL; ?>display.php" class="nav-link">Display</a>
                    <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-sm" style="background:rgba(255,255,255,0.15);color:#fff;">Login</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </header>
