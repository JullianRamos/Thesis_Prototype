<?php
$pageTitle = 'Login';
require_once 'config/config.php';
require_once 'classes/UserManager.php';

if (isLoggedIn()) {
    $role = getUserRole();
    if ($role === ROLE_SUPERADMIN) {
        header('Location: superadmin/dashboard.php');
    } else {
        header('Location: admin/dashboard.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userManager = new UserManager();
    $result = $userManager->login($_POST['username'], $_POST['password']);
    
    if ($result['success']) {
        $role = $result['user']['role'];
        if ($role === ROLE_SUPERADMIN) {
            header('Location: superadmin/dashboard.php');
        } else {
            header('Location: admin/dashboard.php');
        }
        exit;
    } else {
        $error = $result['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body>
    <div class="login-page">
        <div class="login-card">
            <div class="login-header">
                <div class="logo-icon" style="width:60px;height:60px;font-size:1.75rem;margin:0 auto 1rem;">Q</div>
                <h1><?php echo SITE_NAME; ?></h1>
                <p><?php echo SITE_FULL_NAME; ?></p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo $error; ?></span>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-input" required autofocus>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-input" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:1rem;">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>
            
            <div class="text-center mt-4">
                <a href="index.php" style="color:var(--gray-500);font-size:0.875rem;">
                    <i class="fas fa-arrow-left"></i> Back to Queue Registration
                </a>
            </div>
        </div>
    </div>
</body>
</html>
