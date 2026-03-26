<?php
require_once 'config/config.php';
require_once 'classes/UserManager.php';

$userManager = new UserManager();
$userManager->logout();

header('Location: login.php');
exit;
?>
