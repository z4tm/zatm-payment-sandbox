<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON payload']);
    exit;
}

$amount = isset($data['amount']) ? floatval($data['amount']) : 0;
$webhook_url = isset($data['webhook_url']) ? $data['webhook_url'] : null;

if ($amount <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Amount must be greater than 0']);
    exit;
}

$link_id = 'lnk_' . bin2hex(random_bytes(4));

$stmt = $pdo->prepare("INSERT INTO payments (id, amount, currency, status, webhook_url, type) VALUES (?, ?, 'TRY', 'PENDING', ?, 'LINK')");
$stmt->execute([$link_id, $amount, $webhook_url]);

$payment_url = 'https://zatmdev.cloud/pay.php?id=' . $link_id;

http_response_code(200);
echo json_encode([
    'id' => $link_id,
    'payment_url' => $payment_url,
    'amount' => $amount,
    'status' => 'PENDING',
    'type' => 'LINK'
]);
?>