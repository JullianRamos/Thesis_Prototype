<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/QueueManager.php';

$queueManager = new QueueManager();
$stats = $queueManager->getDailyStats();

$waitingCount = $stats['waiting'] ?? 0;
$avgWait = $stats['avg_wait'] ?? 0;

$estimatedWait = $avgWait > 0 ? formatTime($avgWait) : 'N/A';

echo json_encode([
    'success' => true,
    'waiting_count' => $waitingCount,
    'estimated_wait' => $estimatedWait
]);
?>
