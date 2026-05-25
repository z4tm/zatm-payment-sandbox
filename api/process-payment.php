<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/webhook-engine.php';

header('Content-Type: application/json');

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON payload']);
    exit;
}

$amount = isset($data['amount']) ? floatval($data['amount']) : 0;
$currency = isset($data['currency']) ? strtoupper($data['currency']) : 'TRY';
$card_number = isset($data['card_number']) ? $data['card_number'] : '';
$webhook_url = isset($data['webhook_url']) ? $data['webhook_url'] : null;

if ($amount <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Amount must be greater than 0']);
    exit;
}

$last4 = substr($card_number, -4);

if ($last4 === '0000') {
    $status = 'DECLINED_INSUFFICIENT_FUNDS';
} elseif ($last4 === '9999') {
    $status = 'DECLINED_EXPIRED_CARD';
} else {
    $status = 'SUCCESS';
}

$payment_id = 'pay_' . bin2hex(random_bytes(4));

$stmt = $pdo->prepare("INSERT INTO payments (id, amount, currency, card_number, status, webhook_url, type) VALUES (?, ?, ?, ?, ?, ?, 'DIRECT')");
$stmt->execute([$payment_id, $amount, $currency, $card_number, $status, $webhook_url]);

if ($webhook_url) {
    triggerWebhook($payment_id, $webhook_url, $status, $amount);
}

http_response_code(200);
echo json_encode([
    'id' => $payment_id,
    'status' => $status,
    'amount' => $amount,
    'currency' => $currency,
    'type' => 'DIRECT'
]);
?>