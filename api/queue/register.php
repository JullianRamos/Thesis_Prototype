<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/QueueManager.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['full_name']) || empty($input['transaction_type_id'])) {
    echo json_encode(['success' => false, 'error' => 'Name and transaction type are required']);
    exit;
}

$queueManager = new QueueManager();

$data = [
    'student_number' => sanitize($input['student_number'] ?? ''),
    'full_name' => sanitize($input['full_name']),
    'section' => sanitize($input['section'] ?? ''),
    'transaction_type_id' => (int)$input['transaction_type_id'],
    'payment_amount' => (float)($input['payment_amount'] ?? 0),
    'priority_category_id' => !empty($input['priority_category_id']) ? (int)$input['priority_category_id'] : null
];

$result = $queueManager->createTicket($data);

echo json_encode($result);
?>
