<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/QueueManager.php';

$queueManager = new QueueManager();

$waiting = $queueManager->getWaitingQueue();
$serving = $queueManager->getCurrentlyServing();
$stats = $queueManager->getDailyStats();

echo json_encode([
    'success' => true,
    'waiting' => $waiting,
    'serving' => $serving,
    'waiting_count' => count($waiting),
    'serving_count' => count($serving),
    'stats' => $stats
]);
?>
