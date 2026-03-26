<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/QueueManager.php';

$queueNumber = $_GET['q'] ?? '';

if (empty($queueNumber)) {
    echo json_encode(['success' => false, 'error' => 'Queue number required']);
    exit;
}

$queueManager = new QueueManager();
$ticket = $queueManager->getTicketByNumber($queueNumber);

if (!$ticket) {
    echo json_encode(['success' => false, 'error' => 'Queue number not found']);
    exit;
}

if ($ticket['status'] === 'waiting') {
    $ticket['position'] = $queueManager->getQueuePosition($ticket['id']);
}

echo json_encode([
    'success' => true,
    'ticket' => $ticket
]);
?>
