<?php
require_once __DIR__ . '/config/db.php';

$paymentsStmt = $pdo->query("SELECT * FROM payments ORDER BY created_at DESC LIMIT 20");
$payments = $paymentsStmt->fetchAll();

$webhookStmt = $pdo->query("SELECT * FROM webhook_logs ORDER BY fired_at DESC LIMIT 20");
$webhooks = $webhookStmt->fetchAll();

function statusBadge($status) {
    $colors = [
        'SUCCESS' => 'bg-emerald-600 text-white',
        'PENDING' => 'bg-yellow-600 text-white',
        'DECLINED_INSUFFICIENT_FUNDS' => 'bg-red-600 text-white',
        'DECLINED_EXPIRED_CARD' => 'bg-red-600 text-white'
    ];
    $color = isset($colors[$status]) ? $colors[$status] : 'bg-gray-600 text-white';
    return '<span class="' . $color . ' px-3 py-1 rounded-full text-xs font-bold">' . htmlspecialchars($status) . '</span>';
}

function httpBadge($code) {
    $color = ($code >= 200 && $code < 300) ? 'bg-emerald-600' : 'bg-red-600';
    return '<span class="' . $color . ' text-white px-3 py-1 rounded-full text-xs font-bold">' . $code . '</span>';
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>ZATM Payment Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .glass { background: rgba(30, 30, 30, 0.8); backdrop-filter: blur(10px); }
        .modal-backdrop { background: rgba(0, 0, 0, 0.85); backdrop-filter: blur(4px); }
        .json-pre { background: #1a1a2e; border: 1px solid #2d2d44; border-radius: 8px; padding: 12px; overflow-x: auto; }
        .json-key { color: #7dd3fc; }
        .json-string { color: #86efac; }
        .json-number { color: #fbbf24; }
        .json-boolean { color: #f472b6; }
    </style>
</head>
<body class="bg-gray-950 text-white min-h-screen">
    <div id="jsonModal" class="fixed inset-0 modal-backdrop hidden z-50 flex items-center justify-center p-4">
        <div class="bg-gray-900 border border-gray-700 rounded-xl max-w-3xl w-full max-h-[80vh] overflow-hidden shadow-2xl">
            <div class="flex items-center justify-between p-4 border-b border-gray-700">
                <h3 class="text-lg font-bold text-cyan-400">📦 Webhook Payload</h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-white text-2xl leading-none">&times;</button>
            </div>
            <div class="p-4 overflow-y-auto max-h-[60vh]">
                <pre id="modalContent" class="json-pre text-xs font-mono"></pre>
            </div>
        </div>
    </div>

    <div class="p-6 max-w-7xl mx-auto">
        <h1 class="text-3xl font-bold mb-8 text-center bg-gradient-to-r from-emerald-400 to-cyan-400 bg-clip-text text-transparent">
             ZATM Payment Gateway Dashboard
        </h1>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="glass rounded-xl p-6 border border-gray-700">
                <h2 class="text-xl font-bold mb-4 text-emerald-400 flex items-center gap-2">
                    <span></span> Son 20 Ödeme
                </h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-600 text-gray-400">
                                <th class="text-left py-2">ID</th>
                                <th class="text-left py-2">Tür</th>
                                <th class="text-left py-2">Tutar</th>
                                <th class="text-left py-2">Durum</th>
                                <th class="text-left py-2">Tarih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $p): ?>
                            <tr class="border-b border-gray-800 hover:bg-gray-800 transition">
                                <td class="py-3 font-mono text-xs text-gray-400"><?php echo htmlspecialchars($p['id']); ?></td>
                                <td class="py-3">
                                    <span class="px-2 py-1 rounded text-xs <?php echo $p['type'] === 'DIRECT' ? 'bg-blue-600' : 'bg-purple-600'; ?>">
                                        <?php echo $p['type']; ?>
                                    </span>
                                </td>
                                <td class="py-3 font-bold"><?php echo number_format($p['amount'], 2); ?> <?php echo $p['currency']; ?></td>
                                <td class="py-3"><?php echo statusBadge($p['status']); ?></td>
                                <td class="py-3 text-gray-400 text-xs"><?php echo $p['created_at']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="glass rounded-xl p-6 border border-gray-700">
                <h2 class="text-xl font-bold mb-4 text-cyan-400 flex items-center gap-2">
                    <span></span> Son 20 Webhook
                </h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-600 text-gray-400">
                                <th class="text-left py-2">Payment ID</th>
                                <th class="text-left py-2">HTTP</th>
                                <th class="text-left py-2">Durum</th>
                                <th class="text-left py-2">Payload</th>
                                <th class="text-left py-2">Tarih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($webhooks as $w): ?>
                            <tr class="border-b border-gray-800 hover:bg-gray-800 transition">
                                <td class="py-3 font-mono text-xs text-gray-400"><?php echo htmlspecialchars($w['payment_id']); ?></td>
                                <td class="py-3"><?php echo httpBadge($w['response_code']); ?></td>
                                <td class="py-3">
                                    <span class="px-2 py-1 rounded text-xs <?php echo $w['status'] === 'SUCCESS' ? 'bg-emerald-600' : 'bg-red-600'; ?>">
                                        <?php echo $w['status']; ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <button onclick='openModal(<?php echo json_encode($w["payload"]); ?>)' class="bg-gray-700 hover:bg-gray-600 text-cyan-400 px-3 py-1 rounded text-xs font-mono transition border border-gray-600">
                                         JSON
                                    </button>
                                </td>
                                <td class="py-3 text-gray-400 text-xs"><?php echo $w['fired_at']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-6 glass rounded-xl p-6 border border-gray-700">
            <h2 class="text-xl font-bold mb-4 text-purple-400 flex items-center gap-2">
                <span></span> Son Webhook Detayları
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach (array_slice($webhooks, 0, 6) as $w): ?>
                <div class="bg-gray-800 rounded-lg p-4 border border-gray-700">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-mono text-xs text-gray-400"><?php echo htmlspecialchars($w['payment_id']); ?></span>
                        <?php echo httpBadge($w['response_code']); ?>
                    </div>
                    <pre class="json-pre text-xs font-mono"><?php echo htmlspecialchars($w['payload']); ?></pre>
                    <div class="mt-2 text-xs text-gray-500 truncate"><?php echo htmlspecialchars($w['url']); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        function syntaxHighlight(json) {
            if (typeof json !== 'string') json = JSON.stringify(json, null, 2);
            json = json.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            return json.replace(/("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g, function (match) {
                let cls = 'json-number';
                if (/^"/.test(match)) {
                    if (/:$/.test(match)) cls = 'json-key';
                    else cls = 'json-string';
                } else if (/true|false/.test(match)) cls = 'json-boolean';
                else if (/null/.test(match)) cls = 'json-boolean';
                return '<span class="' + cls + '">' + match + '</span>';
            });
        }

        function openModal(payload) {
            const modal = document.getElementById('jsonModal');
            const content = document.getElementById('modalContent');
            try {
                const parsed = JSON.parse(payload);
                content.innerHTML = syntaxHighlight(JSON.stringify(parsed, null, 2));
            } catch (e) {
                content.innerHTML = '<span class="text-red-400">Invalid JSON</span>\n' + payload;
            }
            modal.classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('jsonModal').classList.add('hidden');
        }

        document.getElementById('jsonModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeModal();
        });
    </script>
</body>
</html>