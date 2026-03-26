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

if (empty($input['ticket_id'])) {
    echo json_encode(['success' => false, 'error' => 'Ticket ID required']);
    exit;
}

$reason = sanitize($input['reason'] ?? 'No reason provided');

$queueManager = new QueueManager();
$result = $queueManager->skipTransaction($input['ticket_id'], $reason, $_SESSION['user_id']);

echo json_encode($result);
?>
