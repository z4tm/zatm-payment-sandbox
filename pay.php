<?php
require_once __DIR__ . '/config/db.php';

$link_id = isset($_GET['id']) ? $_GET['id'] : '';

if (empty($link_id)) {
    echo '<div style="background:#0a0a0a;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:system-ui,sans-serif;"><div style="color:#fff;text-align:center;"><h1 style="font-size:48px;margin:0;">404</h1><p style="color:#666;">Link Bulunamadi</p></div></div>';
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
$stmt->execute([$link_id]);
$payment = $stmt->fetch();

if (!$payment) {
    echo '<div style="background:#0a0a0a;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:system-ui,sans-serif;"><div style="color:#fff;text-align:center;"><h1 style="font-size:48px;margin:0;">404</h1><p style="color:#666;">Link Bulunamadi</p></div></div>';
    exit;
}

if ($payment['status'] !== 'PENDING') {
    echo '<div style="background:#0a0a0a;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:system-ui,sans-serif;"><div style="color:#fff;text-align:center;max-width:400px;padding:20px;"><div style="width:60px;height:60px;border:2px solid #333;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;"><svg width="24" height="24" fill="none" stroke="#666" stroke-width="2" viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12"/></svg></div><h2 style="margin:0 0 10px;font-size:20px;">Bu Link Kullanilamaz</h2><p style="color:#666;margin:0;font-size:14px;">Bu odeme linki zaten isleme alinmis.<br>Durum: <strong style="color:#fff;">' . htmlspecialchars($payment['status']) . '</strong></p></div></div>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Odeme - ZATM</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #0a0a0a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 20px;
        }
        .card {
            background: #141414;
            border: 1px solid #222;
            border-radius: 16px;
            width: 100%;
            max-width: 420px;
            padding: 40px;
        }
        .header {
            text-align: center;
            margin-bottom: 32px;
        }
        .header h1 {
            color: #fff;
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .header .amount {
            color: #10b981;
            font-size: 32px;
            font-weight: 700;
        }
        .header .amount span {
            color: #666;
            font-size: 16px;
            font-weight: 400;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            color: #888;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        .form-group input {
            width: 100%;
            background: #0a0a0a;
            border: 1px solid #333;
            border-radius: 10px;
            padding: 14px 16px;
            color: #fff;
            font-size: 15px;
            font-family: inherit;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }
        .form-group input::placeholder {
            color: #444;
        }
        .row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .card-visual {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 28px;
            border: 1px solid #2a2a4a;
            position: relative;
            overflow: hidden;
        }
        .card-visual::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(16, 185, 129, 0.03) 0%, transparent 70%);
        }
        .card-visual .chip {
            width: 40px;
            height: 30px;
            background: linear-gradient(135deg, #c9a227 0%, #b8941f 100%);
            border-radius: 6px;
            margin-bottom: 20px;
            position: relative;
        }
        .card-visual .chip::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 24px;
            height: 18px;
            border: 1px solid rgba(0,0,0,0.3);
            border-radius: 3px;
        }
        .card-visual .number {
            color: #fff;
            font-size: 18px;
            font-family: 'Courier New', monospace;
            letter-spacing: 2px;
            margin-bottom: 16px;
        }
        .card-visual .info {
            display: flex;
            justify-content: space-between;
            color: #888;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .card-visual .info span {
            color: #ccc;
            font-size: 13px;
            text-transform: none;
            letter-spacing: 0;
            display: block;
            margin-top: 4px;
        }
        .submit-btn {
            width: 100%;
            background: #10b981;
            color: #000;
            border: none;
            border-radius: 10px;
            padding: 16px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
            margin-top: 8px;
        }
        .submit-btn:hover {
            background: #059669;
        }
        .submit-btn:active {
            transform: scale(0.98);
        }
        .secure {
            text-align: center;
            margin-top: 20px;
            color: #444;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .secure svg {
            width: 14px;
            height: 14px;
        }
        .test-info {
            text-align: center;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid #222;
        }
        .test-info p {
            color: #444;
            font-size: 11px;
            margin: 0;
        }
        .test-info code {
            background: #1a1a1a;
            color: #666;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <h1>Guvenli Odeme</h1>
            <div class="amount"><?php echo number_format($payment['amount'], 2); ?> <span><?php echo $payment['currency']; ?></span></div>
        </div>

        <div class="card-visual">
            <div class="chip"></div>
            <div class="number" id="cardDisplay">**** **** **** ****</div>
            <div class="info">
                <div>Ad Soyad<span id="nameDisplay">AD SOYAD</span></div>
                <div>Son Kullanma<span id="expDisplay">MM/YY</span></div>
            </div>
        </div>

        <form action="complete-link.php?id=<?php echo htmlspecialchars($link_id); ?>" method="POST">
            <div class="form-group">
                <label>Kart Uzerindeki Isim</label>
                <input type="text" name="card_name" id="cardName" placeholder="AD SOYAD" required autocomplete="off">
            </div>

            <div class="form-group">
                <label>Kart Numarasi</label>
                <input type="text" name="card_number" id="cardNumber" placeholder="0000 0000 0000 0000" maxlength="19" required autocomplete="off">
            </div>

            <div class="row">
                <div class="form-group">
                    <label>Son Kullanma</label>
                    <input type="text" name="expiry" id="expiry" placeholder="MM/YY" maxlength="5" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label>CVC</label>
                    <input type="text" name="cvc" placeholder="123" maxlength="4" required autocomplete="off">
                </div>
            </div>

            <button type="submit" class="submit-btn">Odemeyi Tamamla</button>
        </form>

        <div class="secure">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            256-bit SSL ile sifrelenmistir
        </div>

        <div class="test-info">
            <p>Test: <code>...0000</code> = Yetersiz Bakiye | <code>...9999</code> = Suresi Dolmus</p>
        </div>
    </div>

    <script>
        const cardNumber = document.getElementById('cardNumber');
        const cardDisplay = document.getElementById('cardDisplay');
        const cardName = document.getElementById('cardName');
        const nameDisplay = document.getElementById('nameDisplay');
        const expiry = document.getElementById('expiry');
        const expDisplay = document.getElementById('expDisplay');

        cardNumber.addEventListener('input', function(e) {
            let val = e.target.value.replace(/\D/g, '');
            val = val.substring(0, 16);
            let formatted = '';
            for (let i = 0; i < val.length; i++) {
                if (i > 0 && i % 4 === 0) formatted += ' ';
                formatted += val[i];
            }
            e.target.value = formatted;
            cardDisplay.textContent = formatted || '**** **** **** ****';
        });

        cardName.addEventListener('input', function(e) {
            nameDisplay.textContent = e.target.value.toUpperCase() || 'AD SOYAD';
        });

        expiry.addEventListener('input', function(e) {
            let val = e.target.value.replace(/\D/g, '');
            if (val.length >= 2) {
                val = val.substring(0, 2) + '/' + val.substring(2, 4);
            }
            e.target.value = val;
            expDisplay.textContent = val || 'MM/YY';
        });
    </script>
</body>
</html>