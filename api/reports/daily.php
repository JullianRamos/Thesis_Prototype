<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/ReportManager.php';

$reportManager = new ReportManager();
$date = $_GET['date'] ?? date('Y-m-d');

$report = $reportManager->getDailyReport($date);
$peakHours = $reportManager->getPeakHourReport($date);
$categories = $reportManager->getTransactionCategoryReport($date);

echo json_encode([
    'success' => true,
    'report' => $report,
    'peak_hours' => $peakHours,
    'categories' => $categories
]);
?>
