<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/UserManager.php';

if (!isLoggedIn() || getUserRole() !== ROLE_SUPERADMIN) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$userManager = new UserManager();
$role = $_GET['role'] ?? null;

$users = $userManager->getAllUsers($role);

echo json_encode([
    'success' => true,
    'users' => $users
]);
?>
