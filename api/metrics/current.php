<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/DecisionSupport.php';

$dss = new DecisionSupport();

$metrics = $dss->getSystemMetrics();
$alerts = $dss->generateAlerts();

echo json_encode([
    'success' => true,
    'metrics' => $metrics,
    'alerts' => $alerts
]);
?>
