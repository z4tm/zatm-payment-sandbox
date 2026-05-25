<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/helpers/webhook-engine.php';

$link_id = isset($_GET['id']) ? $_GET['id'] : '';
$card_number = isset($_POST['card_number']) ? $_POST['card_number'] : '';

if (empty($link_id) || empty($card_number)) {
    header('Location: pay.php?id=' . urlencode($link_id));
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
$stmt->execute([$link_id]);
$payment = $stmt->fetch();

if (!$payment || $payment['status'] !== 'PENDING') {
    http_response_code(403);
    echo '<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Geçersiz İşlem</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 min-h-screen flex items-center justify-center">
    <div class="text-center">
        <div class="bg-red-600 text-white px-8 py-6 rounded-xl shadow-lg">
            <h1 class="text-2xl font-bold mb-2">❌ Bu Link Kullanılamaz</h1>
            <p class="text-red-100">Bu ödeme linki zaten işleme alınmış veya geçersiz.</p>
            <p class="text-red-100 mt-2">Durum: ' . htmlspecialchars($payment['status'] ?? 'BULUNAMADI') . '</p>
        </div>
    </div>
</body>
</html>';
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

$stmt = $pdo->prepare("UPDATE payments SET card_number = ?, status = ? WHERE id = ? AND status = 'PENDING'");
$stmt->execute([$card_number, $status, $link_id]);

if ($stmt->rowCount() === 0) {
    http_response_code(409);
    echo '<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Çakışma</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 min-h-screen flex items-center justify-center">
    <div class="text-center">
        <div class="bg-orange-600 text-white px-8 py-6 rounded-xl shadow-lg">
            <h1 class="text-2xl font-bold mb-2">⚠️ Çakışma Tespit Edildi</h1>
            <p class="text-orange-100">Bu işlem başka bir oturum tarafından zaten tamamlandı.</p>
        </div>
    </div>
</body>
</html>';
    exit;
}

if ($payment['webhook_url']) {
    triggerWebhook($link_id, $payment['webhook_url'], $status, $payment['amount']);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="refresh" content="3;url=dashboard.php">
    <title>İşlem Sonucu</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 min-h-screen flex items-center justify-center">
    <div class="text-center">
        <?php if ($status === 'SUCCESS'): ?>
            <div class="bg-emerald-600 text-white px-8 py-6 rounded-xl shadow-lg">
                <h1 class="text-2xl font-bold mb-2"> Ödemeniz Başarıyla Alındı</h1>
                <p class="text-emerald-100">Yönlendiriliyorsunuz...</p>
            </div>
        <?php else: ?>
            <div class="bg-red-600 text-white px-8 py-6 rounded-xl shadow-lg">
                <h1 class="text-2xl font-bold mb-2"> Ödeme Reddedildi</h1>
                <p class="text-red-100">Sebep: <?php echo htmlspecialchars($status); ?></p>
                <p class="text-red-100 mt-2">Yönlendiriliyorsunuz...</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>