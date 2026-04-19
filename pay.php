<?php
require_once 'config/database.php';

// Get the payment link ID from URL
$link_id = isset($_GET['id']) ? trim($_GET['id']) : '';

if (empty($link_id)) {
    http_response_code(404);
    echo '<h1>Payment link not found</h1>';
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get payment link details
$sql = "SELECT pl.*, u.first_name, u.last_name, u.business_name 
        FROM payment_links pl 
        JOIN users u ON pl.user_id = u.id 
        WHERE pl.link_id = :link_id AND pl.is_active = 1 
        AND (pl.expires_at IS NULL OR pl.expires_at > NOW())";

$stmt = $db->prepare($sql);
$stmt->bindParam(':link_id', $link_id);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    echo '<h1>Payment link not found or expired</h1>';
    exit();
}

$payment_link = $stmt->fetch(PDO::FETCH_ASSOC);
$accepted_cryptos = json_decode($payment_link['accepted_cryptos'], true);

// Get current exchange rates
$exchange_rates = [];
foreach ($accepted_cryptos as $crypto) {
    $rate_sql = "SELECT rate FROM exchange_rates WHERE from_crypto = :crypto AND to_currency = :currency ORDER BY updated_at DESC LIMIT 1";
    $rate_stmt = $db->prepare($rate_sql);
    $rate_stmt->bindParam(':crypto', $crypto);
    $rate_stmt->bindParam(':currency', $payment_link['currency']);
    $rate_stmt->execute();
    
    $rate_data = $rate_stmt->fetch(PDO::FETCH_ASSOC);
    $exchange_rates[$crypto] = $rate_data ? $rate_data['rate'] : getMockExchangeRate($crypto, $payment_link['currency']);
}

// Mock exchange rates for demo
function getMockExchangeRate($crypto, $currency) {
    $rates = [
        'BTC' => ['USD' => 45000, 'NGN' => 18000000, 'GHS' => 270000, 'XOF' => 27000000],
        'ETH' => ['USD' => 3000, 'NGN' => 1200000, 'GHS' => 18000, 'XOF' => 1800000],
        'USDT' => ['USD' => 1, 'NGN' => 400, 'GHS' => 6, 'XOF' => 600]
    ];
    return $rates[$crypto][$currency] ?? 1;
}

// Process payment form submission
$errors = [];
$success = '';
$transaction_id = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = trim($_POST['customer_name']);
    $customer_email = trim($_POST['customer_email']);
    $selected_crypto = $_POST['crypto_type'];
    $crypto_amount = floatval($_POST['crypto_amount']);
    
    // Validation
    if (empty($customer_name) || empty($customer_email)) {
        $errors[] = 'Customer name and email are required';
    }
    
    if (!filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    if (!in_array($selected_crypto, $accepted_cryptos)) {
        $errors[] = 'Invalid cryptocurrency selected';
    }
    
    // Create transaction record
    if (empty($errors)) {
        try {
            $transaction_id = 'TXN_' . strtoupper(bin2hex(random_bytes(16)));
            $crypto_address = generateCryptoAddress($selected_crypto);
            $fee_amount = $crypto_amount * 0.01; // 1% fee
            
            $sql = "INSERT INTO transactions 
                    (payment_link_id, transaction_id, customer_name, customer_email, amount, currency, 
                     crypto_type, crypto_amount, crypto_address, fee_amount, exchange_rate, status) 
                    VALUES 
                    (:payment_link_id, :transaction_id, :customer_name, :customer_email, :amount, :currency, 
                     :crypto_type, :crypto_amount, :crypto_address, :fee_amount, :exchange_rate, 'pending')";
            
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':payment_link_id', $payment_link['id']);
            $stmt->bindParam(':transaction_id', $transaction_id);
            $stmt->bindParam(':customer_name', $customer_name);
            $stmt->bindParam(':customer_email', $customer_email);
            $stmt->bindParam(':amount', $payment_link['amount']);
            $stmt->bindParam(':currency', $payment_link['currency']);
            $stmt->bindParam(':crypto_type', $selected_crypto);
            $stmt->bindParam(':crypto_amount', $crypto_amount);
            $stmt->bindParam(':crypto_address', $crypto_address);
            $stmt->bindParam(':fee_amount', $fee_amount);
            $stmt->bindParam(':exchange_rate', $exchange_rates[$selected_crypto]);
            
            if ($stmt->execute()) {
                $success = 'Transaction initiated! Please send the crypto amount to complete payment.';
                
                // Send webhook if configured
                if (!empty($payment_link['callback_url'])) {
                    sendWebhook($payment_link['callback_url'], [
                        'event' => 'payment.initiated',
                        'transaction_id' => $transaction_id,
                        'amount' => $payment_link['amount'],
                        'currency' => $payment_link['currency'],
                        'crypto_type' => $selected_crypto,
                        'crypto_amount' => $crypto_amount,
                        'crypto_address' => $crypto_address
                    ]);
                }
            } else {
                $errors[] = 'Failed to create transaction. Please try again.';
            }
        } catch(PDOException $exception) {
            $errors[] = 'Database error: ' . $exception->getMessage();
        }
    }
}

// Generate mock crypto address
function generateCryptoAddress($crypto) {
    $addresses = [
        'BTC' => 'bc1qxy2kgdygjrsqtzq2n0yrf2493p83kkfjhx0wlh',
        'ETH' => '0x742d35Cc6634C0532925a3b8D4C9db96C4b4Db45',
        'USDT' => '0x742d35Cc6634C0532925a3b8D4C9db96C4b4Db45'
    ];
    return $addresses[$crypto] ?? 'Unknown Address';
}

// Send webhook notification
function sendWebhook($url, $data) {
    $payload = json_encode($data);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_exec($ch);
    curl_close($ch);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Africa Crypto Payment</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- QR Code -->
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --accent-color: #ec4899;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .payment-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 0;
        }
        
        .payment-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 600px;
            width: 100%;
        }
        
        .payment-header {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .payment-body {
            padding: 2rem;
        }
        
        .merchant-info {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .amount-display {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            text-align: center;
            margin: 2rem 0;
        }
        
        .crypto-option {
            border: 2px solid #e5e7eb;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .crypto-option:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(99, 102, 241, 0.2);
        }
        
        .crypto-option.selected {
            border-color: var(--primary-color);
            background: rgba(99, 102, 241, 0.1);
        }
        
        .crypto-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: block;
        }
        
        .crypto-amount {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .qr-container {
            text-align: center;
            margin: 2rem 0;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            border: 2px solid #e5e7eb;
        }
        
        #qrcode {
            margin: 1rem auto;
        }
        
        .crypto-address {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 10px;
            font-family: monospace;
            word-break: break-all;
            margin: 1rem 0;
            border: 1px solid #e5e7eb;
        }
        
        .timer {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--warning-color);
            text-align: center;
            margin: 1rem 0;
        }
        
        .status-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 0.5rem;
        }
        
        .status-pending {
            background: var(--warning-color);
            animation: pulse 2s infinite;
        }
        
        .status-success {
            background: var(--success-color);
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        
        .btn-gradient {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.3);
            color: white;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 1rem;
        }
        
        .copy-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .copy-btn:hover {
            background: var(--secondary-color);
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <div class="payment-card">
            <div class="payment-header">
                <h3><i class="fas fa-coins"></i> Africa Crypto Payment</h3>
                <p class="mb-0">Secure Crypto Payment Gateway</p>
            </div>
            
            <div class="payment-body">
                <!-- Merchant Info -->
                <div class="merchant-info">
                    <h6>Payment to</h6>
                    <h5><?php echo htmlspecialchars($payment_link['business_name'] ?: $payment_link['first_name'] . ' ' . $payment_link['last_name']); ?></h5>
                    <p class="text-muted mb-0"><?php echo htmlspecialchars($payment_link['title']); ?></p>
                </div>
                
                <!-- Amount Display -->
                <div class="amount-display">
                    <?php echo $payment_link['currency']; ?> <?php echo number_format($payment_link['amount'], 2); ?>
                </div>
                
                <?php if (!empty($payment_link['description'])): ?>
                    <div class="text-center text-muted mb-3">
                        <?php echo htmlspecialchars($payment_link['description']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <!-- Payment Instructions -->
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                    </div>
                    
                    <div class="qr-container">
                        <h5>Send <?php echo $selected_crypto; ?> to complete payment</h5>
                        <div id="qrcode"></div>
                        <div class="crypto-amount">
                            <?php echo number_format($crypto_amount, 8); ?> <?php echo $selected_crypto; ?>
                        </div>
                        <div class="crypto-address">
                            <?php echo htmlspecialchars($crypto_address); ?>
                            <br>
                            <button class="copy-btn mt-2" onclick="copyAddress()">
                                <i class="fas fa-copy"></i> Copy Address
                            </button>
                        </div>
                        
                        <div class="timer">
                            <i class="fas fa-clock"></i> <span id="countdown">15:00</span> remaining
                        </div>
                        
                        <div class="mt-3">
                            <span class="status-indicator status-pending"></span>
                            <small>Waiting for payment confirmation...</small>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <button class="btn btn-gradient" onclick="checkPaymentStatus()">
                            <i class="fas fa-sync"></i> Check Payment Status
                        </button>
                    </div>
                    
                    <script>
                        // Generate QR Code
                        new QRCode(document.getElementById("qrcode"), {
                            text: "<?php echo $crypto_address; ?>",
                            width: 200,
                            height: 200,
                            colorDark : "#000000",
                            colorLight : "#ffffff",
                            correctLevel : QRCode.CorrectLevel.H
                        });
                        
                        // Copy address to clipboard
                        function copyAddress() {
                            const address = "<?php echo $crypto_address; ?>";
                            navigator.clipboard.writeText(address).then(() => {
                                alert('Address copied to clipboard!');
                            });
                        }
                        
                        // Countdown timer
                        let timeLeft = 900; // 15 minutes
                        const timer = setInterval(() => {
                            timeLeft--;
                            const minutes = Math.floor(timeLeft / 60);
                            const seconds = timeLeft % 60;
                            document.getElementById('countdown').textContent = 
                                `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                            
                            if (timeLeft <= 0) {
                                clearInterval(timer);
                                window.location.reload();
                            }
                        }, 1000);
                        
                        // Check payment status
                        function checkPaymentStatus() {
                            // This would typically make an AJAX call to check the transaction status
                            alert('Checking payment status... (This would check blockchain confirmations)');
                        }
                    </script>
                    
                <?php else: ?>
                    <!-- Payment Form -->
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?php foreach ($errors as $error): ?>
                                <div><?php echo htmlspecialchars($error); ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Customer Name *</label>
                            <input type="text" class="form-control" name="customer_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Customer Email *</label>
                            <input type="email" class="form-control" name="customer_email" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Select Cryptocurrency</label>
                            <?php foreach ($accepted_cryptos as $crypto): ?>
                                <div class="crypto-option" onclick="selectCrypto('<?php echo $crypto; ?>', this)">
                                    <span class="crypto-icon">
                                        <?php
                                        $icons = ['BTC' => 'Bitcoin', 'ETH' => 'Ethereum', 'USDT' => 'USDT'];
                                        echo $icons[$crypto] ?? $crypto;
                                        ?>
                                    </span>
                                    <div class="crypto-amount">
                                        <?php echo number_format($payment_link['amount'] / $exchange_rates[$crypto], 8); ?> <?php echo $crypto; ?>
                                    </div>
                                    <small class="text-muted">Rate: 1 <?php echo $crypto; ?> = <?php echo number_format($exchange_rates[$crypto], 2); ?> <?php echo $payment_link['currency']; ?></small>
                                    <input type="hidden" name="crypto_amount" value="<?php echo $payment_link['amount'] / $exchange_rates[$crypto]; ?>">
                                </div>
                            <?php endforeach; ?>
                            <input type="hidden" name="crypto_type" id="selected_crypto" required>
                        </div>
                        
                        <button type="submit" class="btn btn-gradient">
                            <i class="fas fa-lock"></i> Proceed to Payment
                        </button>
                    </form>
                    
                    <script>
                        function selectCrypto(crypto, element) {
                            // Remove previous selection
                            document.querySelectorAll('.crypto-option').forEach(opt => {
                                opt.classList.remove('selected');
                            });
                            
                            // Add selection to clicked element
                            element.classList.add('selected');
                            
                            // Set hidden input value
                            document.getElementById('selected_crypto').value = crypto;
                        }
                    </script>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
