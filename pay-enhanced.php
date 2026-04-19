<?php
require_once 'config/database.php';
require_once 'config/interswitch.php';

// Get the payment link ID from URL
$link_id = isset($_GET['id']) ? trim($_GET['id']) : '';

if (empty($link_id)) {
    http_response_code(404);
    echo '<h1>Payment link not found</h1>';
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get payment link details with enhanced fields
$sql = "SELECT pl.*, u.first_name, u.last_name, u.business_name, u.preferred_language 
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
$payment_methods = json_decode($payment_link['payment_methods'] ?? '["crypto", "card"]', true);
$accepted_cryptos = json_decode($payment_link['accepted_cryptos'], true);
$user_language = $payment_link['preferred_language'] ?? 'en';

// Initialize Interswitch gateway
$interswitch_config = [
    'test_mode' => true,
    'merchant_code' => 'D3D1D05E42',
    'payment_item_id' => 'Default',
    'secret_key' => 'D3D1D05E42F8E269C1453295115E9485'
];

$interswitch = new InterswitchGateway($interswitch_config);

// Get current exchange rates
$exchange_rates = [];
foreach ($accepted_cryptos as $crypto) {
    $rate_sql = "SELECT rate FROM exchange_rates 
                WHERE from_crypto = :crypto AND to_currency = :currency ORDER BY updated_at DESC LIMIT 1";
    $rate_stmt = $db->prepare($rate_sql);
    $rate_stmt->bindParam(':crypto', $crypto);
    $rate_stmt->bindParam(':currency', $payment_link['currency']);
    $rate_stmt->execute();
    
    $rate_data = $rate_stmt->fetch(PDO::FETCH_ASSOC);
    $exchange_rates[$crypto] = $rate_data ? $rate_data['rate'] : getMockExchangeRate($crypto, $payment_link['currency']);
}

// Get mobile money providers for the merchant's country
$mobile_providers = [];
if (in_array('mobile_money', $payment_methods)) {
    $provider_sql = "SELECT * FROM mobile_money_providers WHERE country = :country AND is_active = 1";
    $provider_stmt = $db->prepare($provider_sql);
    $provider_stmt->bindParam(':country', $payment_link['country']);
    $provider_stmt->execute();
    $mobile_providers = $provider_stmt->fetchAll(PDO::FETCH_ASSOC);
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
$payment_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_type = $_POST['payment_type'];
    $customer_name = trim($_POST['customer_name']);
    $customer_email = trim($_POST['customer_email']);
    $customer_phone = trim($_POST['customer_phone']);
    
    // Validation
    if (empty($customer_name) || empty($customer_email)) {
        $errors[] = 'Customer name and email are required';
    }
    
    if (!filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    // Process based on payment type
    if ($payment_type === 'crypto') {
        $selected_crypto = $_POST['crypto_type'];
        $crypto_amount = floatval($_POST['crypto_amount']);
        
        if (!in_array($selected_crypto, $accepted_cryptos)) {
            $errors[] = 'Invalid cryptocurrency selected';
        }
        
        if (empty($errors)) {
            // Create crypto transaction
            try {
                $transaction_id = 'TXN_CRYPTO_' . strtoupper(bin2hex(random_bytes(16)));
                $crypto_address = generateCryptoAddress($selected_crypto);
                $fee_amount = $crypto_amount * 0.01; // 1% fee
                
                // Create or get customer
                $customer_id = createOrUpdateCustomer($db, $payment_link['user_id'], $customer_email, $customer_name, $customer_phone);
                
                $sql = "INSERT INTO transactions 
                        (payment_link_id, transaction_id, customer_id, customer_name, customer_email, amount, currency, 
                         crypto_type, crypto_amount, crypto_address, fee_amount, exchange_rate, ip_address, user_agent, status) 
                        VALUES 
                        (:payment_link_id, :transaction_id, :customer_id, :customer_name, :customer_email, :amount, :currency, 
                         :crypto_type, :crypto_amount, :crypto_address, :fee_amount, :exchange_rate, :ip_address, :user_agent, 'pending')";
                
                $stmt = $db->prepare($sql);
                $stmt->bindParam(':payment_link_id', $payment_link['id']);
                $stmt->bindParam(':transaction_id', $transaction_id);
                $stmt->bindParam(':customer_id', $customer_id);
                $stmt->bindParam(':customer_name', $customer_name);
                $stmt->bindParam(':customer_email', $customer_email);
                $stmt->bindParam(':amount', $payment_link['amount']);
                $stmt->bindParam(':currency', $payment_link['currency']);
                $stmt->bindParam(':crypto_type', $selected_crypto);
                $stmt->bindParam(':crypto_amount', $crypto_amount);
                $stmt->bindParam(':crypto_address', $crypto_address);
                $stmt->bindParam(':fee_amount', $fee_amount);
                $stmt->bindParam(':exchange_rate', $exchange_rates[$selected_crypto]);
                $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
                $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
                
                if ($stmt->execute()) {
                    $success = 'Crypto transaction initiated! Please send the crypto amount to complete payment.';
                } else {
                    $errors[] = 'Failed to create crypto transaction. Please try again.';
                }
            } catch(PDOException $exception) {
                $errors[] = 'Database error: ' . $exception->getMessage();
            }
        }
        
    } elseif ($payment_type === 'card') {
        // Process Interswitch card payment
        $interswitch_data = [
            'transaction_ref' => 'TXN_ISW_' . time(),
            'amount' => $payment_link['amount'],
            'currency' => $payment_link['currency'],
            'customer_email' => $customer_email,
            'customer_name' => $customer_name,
            'redirect_url' => "http://" . $_SERVER['HTTP_HOST'] . "/payment-callback.php?type=interswitch&link_id=" . $link_id,
            'description' => $payment_link['title']
        ];
        
        $validation_errors = $interswitch->validatePaymentData($interswitch_data);
        if (!empty($validation_errors)) {
            $errors = array_merge($errors, $validation_errors);
        }
        
        if (empty($errors)) {
            $interswitch_result = $interswitch->createTransaction($interswitch_data);
            
            if ($interswitch_result['success']) {
                // Create Interswitch transaction record
                try {
                    $customer_id = createOrUpdateCustomer($db, $payment_link['user_id'], $customer_email, $customer_name, $customer_phone);
                    
                    $sql = "INSERT INTO interswitch_transactions 
                            (user_id, payment_link_id, transaction_ref, amount, currency, payment_method, 
                             customer_email, customer_name, customer_phone, ip_address, user_agent) 
                            VALUES 
                            (:user_id, :payment_link_id, :transaction_ref, :amount, :currency, :payment_method, 
                             :customer_email, :customer_name, :customer_phone, :ip_address, :user_agent)";
                    
                    $stmt = $db->prepare($sql);
                    $stmt->bindParam(':user_id', $payment_link['user_id']);
                    $stmt->bindParam(':payment_link_id', $payment_link['id']);
                    $stmt->bindParam(':transaction_ref', $interswitch_result['transaction_ref']);
                    $stmt->bindParam(':amount', $payment_link['amount']);
                    $stmt->bindParam(':currency', $payment_link['currency']);
                    $stmt->bindParam(':payment_method', $payment_type);
                    $stmt->bindParam(':customer_email', $customer_email);
                    $stmt->bindParam(':customer_name', $customer_name);
                    $stmt->bindParam(':customer_phone', $customer_phone);
                    $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
                    $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
                    $stmt->execute();
                    
                    // Redirect to Interswitch payment page
                    header('Location: ' . $interswitch_result['checkout_url']);
                    exit();
                    
                } catch(PDOException $exception) {
                    $errors[] = 'Database error: ' . $exception->getMessage();
                }
            } else {
                $errors[] = 'Failed to initialize card payment. Please try again.';
            }
        }
        
    } elseif ($payment_type === 'mobile_money') {
        $provider_id = intval($_POST['mobile_provider']);
        $phone_number = $_POST['phone_number'];
        
        if (empty($phone_number)) {
            $errors[] = 'Phone number is required for mobile money payments';
        }
        
        if (empty($errors)) {
            try {
                // Get provider details
                $provider_sql = "SELECT * FROM mobile_money_providers WHERE id = :provider_id";
                $provider_stmt = $db->prepare($provider_sql);
                $provider_stmt->bindParam(':provider_id', $provider_id);
                $provider_stmt->execute();
                $provider = $provider_stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$provider) {
                    $errors[] = 'Invalid mobile money provider selected';
                } else {
                    $transaction_ref = 'TXN_MM_' . strtoupper(bin2hex(random_bytes(16)));
                    $customer_id = createOrUpdateCustomer($db, $payment_link['user_id'], $customer_email, $customer_name, $phone_number);
                    
                    $sql = "INSERT INTO mobile_money_transactions 
                            (user_id, payment_link_id, transaction_ref, provider_id, phone_number, amount, currency, 
                             customer_name, ip_address, user_agent) 
                            VALUES 
                            (:user_id, :payment_link_id, :transaction_ref, :provider_id, :phone_number, :amount, :currency, 
                             :customer_name, :ip_address, :user_agent)";
                    
                    $stmt = $db->prepare($sql);
                    $stmt->bindParam(':user_id', $payment_link['user_id']);
                    $stmt->bindParam(':payment_link_id', $payment_link['id']);
                    $stmt->bindParam(':transaction_ref', $transaction_ref);
                    $stmt->bindParam(':provider_id', $provider_id);
                    $stmt->bindParam(':phone_number', $phone_number);
                    $stmt->bindParam(':amount', $payment_link['amount']);
                    $stmt->bindParam(':currency', $payment_link['currency']);
                    $stmt->bindParam(':customer_name', $customer_name);
                    $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
                    $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
                    
                    if ($stmt->execute()) {
                        $success = 'Mobile money payment initiated! You will receive a prompt on your phone to complete the payment.';
                        $transaction_id = $transaction_ref;
                        
                        // In production, this would trigger the actual mobile money payment flow
                        // For demo purposes, we'll simulate the process
                    } else {
                        $errors[] = 'Failed to initiate mobile money payment. Please try again.';
                    }
                }
            } catch(PDOException $exception) {
                $errors[] = 'Database error: ' . $exception->getMessage();
            }
        }
    }
}

// Helper function to create or update customer
function createOrUpdateCustomer($db, $user_id, $email, $name, $phone = '') {
    $customer_ref = 'CUST_' . substr(md5($email), 0, 8);
    
    // Check if customer exists
    $check_sql = "SELECT id FROM customers WHERE user_id = :user_id AND email = :email";
    $check_stmt = $db->prepare($check_sql);
    $check_stmt->bindParam(':user_id', $user_id);
    $check_stmt->bindParam(':email', $email);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() > 0) {
        $customer = $check_stmt->fetch(PDO::FETCH_ASSOC);
        $customer_id = $customer['id'];
        
        // Update last transaction
        $update_sql = "UPDATE customers SET last_transaction_at = NOW(), total_transactions = total_transactions + 1 WHERE id = :id";
        $update_stmt = $db->prepare($update_sql);
        $update_stmt->bindParam(':id', $customer_id);
        $update_stmt->execute();
    } else {
        // Create new customer
        $name_parts = explode(' ', $name, 2);
        $first_name = $name_parts[0] ?? '';
        $last_name = $name_parts[1] ?? '';
        
        $insert_sql = "INSERT INTO customers 
                       (user_id, customer_ref, email, first_name, last_name, phone, total_transactions, total_spent) 
                       VALUES 
                       (:user_id, :customer_ref, :email, :first_name, :last_name, :phone, 1, 0)";
        
        $insert_stmt = $db->prepare($insert_sql);
        $insert_stmt->bindParam(':user_id', $user_id);
        $insert_stmt->bindParam(':customer_ref', $customer_ref);
        $insert_stmt->bindParam(':email', $email);
        $insert_stmt->bindParam(':first_name', $first_name);
        $insert_stmt->bindParam(':last_name', $last_name);
        $insert_stmt->bindParam(':phone', $phone);
        $insert_stmt->execute();
        
        $customer_id = $db->lastInsertId();
    }
    
    return $customer_id;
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

// Multi-language support
$translations = [
    'en' => [
        'payment_title' => 'Complete Your Payment',
        'select_method' => 'Select Payment Method',
        'crypto_payment' => 'Cryptocurrency Payment',
        'card_payment' => 'Card Payment',
        'mobile_money' => 'Mobile Money',
        'customer_name' => 'Customer Name',
        'customer_email' => 'Customer Email',
        'customer_phone' => 'Phone Number',
        'proceed_payment' => 'Proceed to Payment',
        'send_crypto' => 'Send Cryptocurrency',
        'waiting_payment' => 'Waiting for Payment Confirmation'
    ],
    'fr' => [
        'payment_title' => 'Complétez Votre Paiement',
        'select_method' => 'Sélectionnez le Moyen de Paiement',
        'crypto_payment' => 'Paiement en Cryptomonnaie',
        'card_payment' => 'Paiement par Carte',
        'mobile_money' => 'Mobile Money',
        'customer_name' => 'Nom du Client',
        'customer_email' => 'Email du Client',
        'customer_phone' => 'Numéro de Téléphone',
        'proceed_payment' => 'Procéder au Paiement',
        'send_crypto' => 'Envoyer la Cryptomonnaie',
        'waiting_payment' => 'En Attente de Confirmation'
    ]
];

$t = $translations[$user_language] ?? $translations['en'];
?>

<!DOCTYPE html>
<html lang="<?php echo $user_language; ?>">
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
            --interswitch-color: #00a652;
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
            max-width: 800px;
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
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .payment-method {
            border: 2px solid #e5e7eb;
            border-radius: 15px;
            padding: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            position: relative;
        }
        
        .payment-method:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(99, 102, 241, 0.2);
        }
        
        .payment-method.selected {
            border-color: var(--primary-color);
            background: rgba(99, 102, 241, 0.1);
        }
        
        .payment-method.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .payment-icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            display: block;
        }
        
        .crypto-icon.bitcoin { color: #f7931a; }
        .crypto-icon.ethereum { color: #627eea; }
        .crypto-icon.usdt { color: #26a17b; }
        .card-icon { color: var(--interswitch-color); }
        .mobile-icon { color: var(--success-color); }
        
        .method-name {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .method-description {
            font-size: 0.875rem;
            color: #64748b;
        }
        
        .form-section {
            display: none;
            animation: slideIn 0.3s ease;
        }
        
        .form-section.active {
            display: block;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .crypto-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .crypto-option {
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .crypto-option:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        .crypto-option.selected {
            border-color: var(--primary-color);
            background: rgba(99, 102, 241, 0.1);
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
        
        .mobile-provider {
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .mobile-provider:hover {
            border-color: var(--success-color);
            transform: translateY(-2px);
        }
        
        .mobile-provider.selected {
            border-color: var(--success-color);
            background: rgba(16, 185, 129, 0.1);
        }
        
        .provider-logo {
            width: 60px;
            height: 30px;
            background: linear-gradient(45deg, var(--success-color), #059669);
            border-radius: 5px;
            display: inline-block;
            margin-right: 1rem;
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
        
        .btn-interswitch {
            background: var(--interswitch-color);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .btn-interswitch:hover {
            background: #008c44;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 166, 82, 0.3);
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
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        
        .loading-spinner {
            display: none;
            text-align: center;
            padding: 2rem;
        }
        
        .loading-spinner.active {
            display: block;
        }
        
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <div class="payment-card">
            <div class="payment-header">
                <h3><i class="fas fa-coins"></i> Africa Crypto Payment</h3>
                <p class="mb-0"><?php echo $t['payment_title']; ?></p>
            </div>
            
            <div class="payment-body">
                <!-- Merchant Info -->
                <div class="text-center mb-4">
                    <h6><?php echo htmlspecialchars($payment_link['business_name'] ?: $payment_link['first_name'] . ' ' . $payment_link['last_name']); ?></h6>
                    <p class="text-muted mb-2"><?php echo htmlspecialchars($payment_link['title']); ?></p>
                    <h4 class="text-primary"><?php echo $payment_link['currency']; ?> <?php echo number_format($payment_link['amount'], 2); ?></h4>
                </div>
                
                <?php if (!empty($payment_link['description'])): ?>
                    <div class="text-center text-muted mb-4">
                        <?php echo htmlspecialchars($payment_link['description']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <?php if ($payment_type === 'crypto'): ?>
                        <!-- Crypto Payment Instructions -->
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                        </div>
                        
                        <div class="qr-container">
                            <h5><?php echo $t['send_crypto']; ?></h5>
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
                                <small><?php echo $t['waiting_payment']; ?>...</small>
                            </div>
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
                        </script>
                        
                    <?php elseif ($payment_type === 'mobile_money'): ?>
                        <!-- Mobile Money Instructions -->
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                        </div>
                        
                        <div class="text-center">
                            <i class="fas fa-mobile-alt" style="font-size: 4rem; color: var(--success-color);"></i>
                            <h5 class="mt-3">Check Your Phone</h5>
                            <p>You should receive a prompt to authorize the payment on your mobile device.</p>
                            <div class="timer">
                                <i class="fas fa-clock"></i> <span id="countdown">5:00</span> remaining
                            </div>
                        </div>
                        
                        <script>
                            let timeLeft = 300; // 5 minutes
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
                        </script>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <!-- Payment Method Selection -->
                    <h5 class="mb-3"><?php echo $t['select_method']; ?></h5>
                    
                    <div class="payment-methods">
                        <?php if (in_array('crypto', $payment_methods)): ?>
                            <div class="payment-method" onclick="selectPaymentMethod('crypto')">
                                <span class="payment-icon crypto-icon">
                                    <i class="fab fa-bitcoin"></i>
                                </span>
                                <div class="method-name"><?php echo $t['crypto_payment']; ?></div>
                                <div class="method-description">Bitcoin, Ethereum, USDT</div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('card', $payment_methods)): ?>
                            <div class="payment-method" onclick="selectPaymentMethod('card')">
                                <span class="payment-icon card-icon">
                                    <i class="fas fa-credit-card"></i>
                                </span>
                                <div class="method-name"><?php echo $t['card_payment']; ?></div>
                                <div class="method-description">Visa, Mastercard, Verve</div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (in_array('mobile_money', $payment_methods) && !empty($mobile_providers)): ?>
                            <div class="payment-method" onclick="selectPaymentMethod('mobile_money')">
                                <span class="payment-icon mobile-icon">
                                    <i class="fas fa-mobile-alt"></i>
                                </span>
                                <div class="method-name"><?php echo $t['mobile_money']; ?></div>
                                <div class="method-description">Mobile Money Providers</div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Payment Forms -->
                    <form method="POST" id="paymentForm">
                        <input type="hidden" name="payment_type" id="paymentType" required>
                        
                        <!-- Customer Information (Common for all methods) -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label"><?php echo $t['customer_name']; ?> *</label>
                                <input type="text" class="form-control" name="customer_name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?php echo $t['customer_email']; ?> *</label>
                                <input type="email" class="form-control" name="customer_email" required>
                            </div>
                        </div>
                        
                        <!-- Crypto Payment Form -->
                        <div class="form-section" id="cryptoForm">
                            <h6>Select Cryptocurrency</h6>
                            <div class="crypto-options">
                                <?php foreach ($accepted_cryptos as $crypto): ?>
                                    <div class="crypto-option" onclick="selectCrypto('<?php echo $crypto; ?>', this)">
                                        <span class="crypto-icon <?php echo strtolower($crypto); ?>">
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
                            </div>
                            <input type="hidden" name="crypto_type" id="selectedCrypto" required>
                        </div>
                        
                        <!-- Card Payment Form -->
                        <div class="form-section" id="cardForm">
                            <div class="text-center mb-3">
                                <i class="fas fa-lock" style="font-size: 2rem; color: var(--success-color);"></i>
                                <p class="text-muted">Your payment will be processed securely through Interswitch</p>
                            </div>
                        </div>
                        
                        <!-- Mobile Money Form -->
                        <div class="form-section" id="mobileMoneyForm">
                            <h6>Select Mobile Money Provider</h6>
                            <?php foreach ($mobile_providers as $provider): ?>
                                <div class="mobile-provider" onclick="selectProvider(<?php echo $provider['id']; ?>, this)">
                                    <div class="d-flex align-items-center">
                                        <div class="provider-logo"></div>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($provider['provider_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($provider['provider_code']); ?></small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <div class="mt-3">
                                <label class="form-label"><?php echo $t['customer_phone']; ?> *</label>
                                <input type="tel" class="form-control" name="phone_number" placeholder="+234XXXXXXXXXX" required>
                            </div>
                            <input type="hidden" name="mobile_provider" id="selectedProvider" required>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-gradient" id="submitBtn" style="display: none;">
                                <i class="fas fa-lock"></i> <?php echo $t['proceed_payment']; ?>
                            </button>
                        </div>
                    </form>
                    
                    <div class="loading-spinner" id="loadingSpinner">
                        <div class="spinner"></div>
                        <p class="mt-2">Processing your payment...</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        let selectedMethod = null;
        
        function selectPaymentMethod(method) {
            // Remove previous selection
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('selected');
            });
            
            // Add selection to clicked method
            event.target.closest('.payment-method').classList.add('selected');
            
            // Hide all form sections
            document.querySelectorAll('.form-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Show relevant form section
            if (method === 'crypto') {
                document.getElementById('cryptoForm').classList.add('active');
            } else if (method === 'card') {
                document.getElementById('cardForm').classList.add('active');
            } else if (method === 'mobile_money') {
                document.getElementById('mobileMoneyForm').classList.add('active');
            }
            
            // Set payment type and show submit button
            selectedMethod = method;
            document.getElementById('paymentType').value = method;
            document.getElementById('submitBtn').style.display = 'block';
        }
        
        function selectCrypto(crypto, element) {
            // Remove previous selection
            document.querySelectorAll('.crypto-option').forEach(el => {
                el.classList.remove('selected');
            });
            
            // Add selection to clicked element
            element.classList.add('selected');
            document.getElementById('selectedCrypto').value = crypto;
        }
        
        function selectProvider(providerId, element) {
            // Remove previous selection
            document.querySelectorAll('.mobile-provider').forEach(el => {
                el.classList.remove('selected');
            });
            
            // Add selection to clicked element
            element.classList.add('selected');
            document.getElementById('selectedProvider').value = providerId;
        }
        
        // Form submission
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            if (!selectedMethod) {
                e.preventDefault();
                alert('Please select a payment method');
                return;
            }
            
            if (selectedMethod === 'crypto' && !document.getElementById('selectedCrypto').value) {
                e.preventDefault();
                alert('Please select a cryptocurrency');
                return;
            }
            
            if (selectedMethod === 'mobile_money' && !document.getElementById('selectedProvider').value) {
                e.preventDefault();
                alert('Please select a mobile money provider');
                return;
            }
            
            // Show loading spinner
            document.getElementById('loadingSpinner').classList.add('active');
            document.getElementById('submitBtn').disabled = true;
        });
        
        // Auto-focus customer name field
        document.querySelector('input[name="customer_name"]').focus();
    </script>
</body>
</html>
