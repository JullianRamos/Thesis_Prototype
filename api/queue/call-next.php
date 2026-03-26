<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/QueueManager.php';

if (!isLoggedIn() || !in_array(getUserRole(), [ROLE_ADMIN, ROLE_SUPERADMIN])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$windowNumber = $input['window_number'] ?? $_SESSION['window_number'] ?? 1;

$queueManager = new QueueManager();
$result = $queueManager->callNext($windowNumber, $_SESSION['user_id']);

echo json_encode($result);
?>
