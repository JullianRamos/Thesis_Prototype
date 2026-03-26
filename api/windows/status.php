<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/WindowManager.php';

$windowManager = new WindowManager();
$windows = $windowManager->getAllWindows();

echo json_encode([
    'success' => true,
    'windows' => $windows,
    'open_count' => $windowManager->getOpenWindowsCount()
]);
?>
