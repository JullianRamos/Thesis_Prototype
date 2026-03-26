<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/QueueManager.php';
require_once __DIR__ . '/../../classes/DecisionSupport.php';

$queueManager = new QueueManager();
$dss = new DecisionSupport();

$waiting = $queueManager->getWaitingQueue();
$serving = $queueManager->getCurrentlyServing();
$metrics = $dss->getSystemMetrics();

echo json_encode([
    'success' => true,
    'waiting' => $waiting,
    'serving' => $serving,
    'waiting_count' => count($waiting),
    'congestion_level' => $metrics['congestion_level']
]);
?>
