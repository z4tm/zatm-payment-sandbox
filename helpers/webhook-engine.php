<?php
require_once __DIR__ . '/../config/db.php';

function triggerWebhook($payment_id, $url, $status, $amount) {
    global $pdo;
    
    $payload = [
        "event" => "payment.processed",
        "data" => [
            "id" => $payment_id,
            "status" => $status,
            "amount" => $amount
        ]
    ];
    
    $jsonPayload = json_encode($payload);
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($jsonPayload)
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    $webhookStatus = ($httpCode >= 200 && $httpCode < 300) ? 'SUCCESS' : 'FAILED';
    
    $stmt = $pdo->prepare("INSERT INTO webhook_logs (payment_id, url, payload, response_code, response_body, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $payment_id,
        $url,
        $jsonPayload,
        $httpCode,
        $response ?: $curlError,
        $webhookStatus
    ]);
    
    return $webhookStatus;
}
?>