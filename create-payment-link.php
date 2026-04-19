<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $amount = floatval($_POST['amount']);
    $currency = $_POST['currency'];
    $accepted_cryptos = isset($_POST['accepted_cryptos']) ? $_POST['accepted_cryptos'] : [];
    $callback_url = trim($_POST['callback_url']);
    $success_url = trim($_POST['success_url']);
    $cancel_url = trim($_POST['cancel_url']);
    $expires_in = intval($_POST['expires_in']);
    
    // Validation
    if (empty($title) || empty($amount) || empty($currency)) {
        $errors[] = 'Title, amount, and currency are required';
    }
    
    if ($amount <= 0) {
        $errors[] = 'Amount must be greater than 0';
    }
    
    if (empty($accepted_cryptos)) {
        $errors[] = 'Please select at least one cryptocurrency';
    }
    
    // Generate unique link ID
    $link_id = '';
    if (empty($errors)) {
        do {
            $link_id = bin2hex(random_bytes(16));
            $check_sql = "SELECT id FROM payment_links WHERE link_id = :link_id";
            $stmt = $db->prepare($check_sql);
            $stmt->bindParam(':link_id', $link_id);
            $stmt->execute();
        } while ($stmt->rowCount() > 0);
        
        // Calculate expiration time
        $expires_at = null;
        if ($expires_in > 0) {
            $expires_at = date('Y-m-d H:i:s', strtotime("+$expires_in hours"));
        }
        
        // Insert payment link
        try {
            $sql = "INSERT INTO payment_links 
                    (user_id, link_id, title, description, amount, currency, accepted_cryptos, callback_url, success_url, cancel_url, expires_at) 
                    VALUES 
                    (:user_id, :link_id, :title, :description, :amount, :currency, :accepted_cryptos, :callback_url, :success_url, :cancel_url, :expires_at)";
            
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->bindParam(':link_id', $link_id);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':currency', $currency);
            $stmt->bindParam(':accepted_cryptos', json_encode($accepted_cryptos));
            $stmt->bindParam(':callback_url', $callback_url);
            $stmt->bindParam(':success_url', $success_url);
            $stmt->bindParam(':cancel_url', $cancel_url);
            $stmt->bindParam(':expires_at', $expires_at);
            
            if ($stmt->execute()) {
                $success = 'Payment link created successfully!';
                $payment_url = "http://" . $_SERVER['HTTP_HOST'] . "/pay/" . $link_id;
                
                // Log the action
                $audit_sql = "INSERT INTO audit_log (user_id, action, description, ip_address, user_agent) 
                             VALUES (:user_id, 'create_payment_link', 'Created payment link: $link_id', :ip_address, :user_agent)";
                
                $audit_stmt = $db->prepare($audit_sql);
                $audit_stmt->bindParam(':user_id', $_SESSION['user_id']);
                $audit_stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
                $audit_stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
                $audit_stmt->execute();
            } else {
                $errors[] = 'Failed to create payment link. Please try again.';
            }
        } catch(PDOException $exception) {
            $errors[] = 'Database error: ' . $exception->getMessage();
        }
    }
}

// Get West African currencies for dropdown
$currency_sql = "SELECT * FROM west_african_currencies WHERE is_active = 1 ORDER BY country";
$currency_stmt = $db->prepare($currency_sql);
$currency_stmt->execute();
$currencies = $currency_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Payment Link - Africa Crypto Payment</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --accent-color: #ec4899;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --dark-bg: #0f172a;
            --sidebar-bg: #1e293b;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f8fafc;
        }
        
        .sidebar {
            background: var(--sidebar-bg);
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            background: var(--primary-color);
            color: white;
            text-align: center;
        }
        
        .sidebar-menu {
            padding: 1rem 0;
        }
        
        .sidebar-item {
            display: block;
            padding: 0.75rem 1.5rem;
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .sidebar-item:hover {
            background: rgba(99, 102, 241, 0.1);
            color: white;
            border-left-color: var(--primary-color);
        }
        
        .sidebar-item.active {
            background: rgba(99, 102, 241, 0.2);
            color: white;
            border-left-color: var(--primary-color);
        }
        
        .main-content {
            margin-left: 250px;
            padding: 2rem;
        }
        
        .page-header {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }
        
        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .form-floating {
            margin-bottom: 1.5rem;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            padding: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(99, 102, 241, 0.25);
        }
        
        .btn-gradient {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.3);
            color: white;
        }
        
        .crypto-checkbox {
            display: none;
        }
        
        .crypto-label {
            display: inline-block;
            padding: 1rem 1.5rem;
            margin: 0.5rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            min-width: 120px;
        }
        
        .crypto-checkbox:checked + .crypto-label {
            border-color: var(--primary-color);
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary-color);
        }
        
        .crypto-label:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        .crypto-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: block;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 1rem;
        }
        
        .success-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .success-modal.show {
            display: flex;
        }
        
        .success-content {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            max-width: 500px;
            width: 90%;
            text-align: center;
        }
        
        .payment-link-display {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            font-family: monospace;
            word-break: break-all;
            margin: 1rem 0;
        }
        
        .mobile-toggle {
            display: none;
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 1001;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 0.75rem;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .mobile-toggle {
                display: block;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Toggle -->
    <button class="mobile-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-coins"></i> Africa Crypto</h4>
            <small>Payment Gateway</small>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard.php" class="sidebar-item">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="payment-links.php" class="sidebar-item">
                <i class="fas fa-link"></i> Payment Links
            </a>
            <a href="transactions.php" class="sidebar-item">
                <i class="fas fa-exchange-alt"></i> Transactions
            </a>
            <a href="wallets.php" class="sidebar-item">
                <i class="fas fa-wallet"></i> Wallets
            </a>
            <a href="analytics.php" class="sidebar-item">
                <i class="fas fa-chart-line"></i> Analytics
            </a>
            <a href="settings.php" class="sidebar-item">
                <i class="fas fa-cog"></i> Settings
            </a>
            <a href="api-keys.php" class="sidebar-item">
                <i class="fas fa-key"></i> API Keys
            </a>
            <a href="logout.php" class="sidebar-item">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2><i class="fas fa-plus"></i> Create Payment Link</h2>
                    <p class="text-muted mb-0">Generate a new payment link to accept crypto payments</p>
                </div>
                <a href="payment-links.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left"></i> Back to Links
                </a>
            </div>
        </div>
        
        <!-- Form Container -->
        <div class="form-container">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php foreach ($errors as $error): ?>
                        <div><?php echo htmlspecialchars($error); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="paymentLinkForm">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" 
                                   required>
                            <label for="title">Payment Title *</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="number" class="form-control" id="amount" name="amount" 
                                   value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : ''; ?>" 
                                   step="0.01" min="0.01" required>
                            <label for="amount">Amount *</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-floating">
                    <textarea class="form-control" id="description" name="description" 
                              style="height: 100px"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    <label for="description">Description</label>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-floating">
                            <select class="form-select" id="currency" name="currency" required>
                                <option value="">Select Currency</option>
                                <option value="USD" <?php echo isset($_POST['currency']) && $_POST['currency'] == 'USD' ? 'selected' : ''; ?>>USD - US Dollar</option>
                                <?php foreach ($currencies as $currency): ?>
                                    <option value="<?php echo $currency['currency_code']; ?>" 
                                            <?php echo isset($_POST['currency']) && $_POST['currency'] == $currency['currency_code'] ? 'selected' : ''; ?>>
                                        <?php echo $currency['currency_code']; ?> - <?php echo $currency['currency_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label for="currency">Currency *</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating">
                            <select class="form-select" id="expires_in" name="expires_in">
                                <option value="0">Never expires</option>
                                <option value="1" <?php echo isset($_POST['expires_in']) && $_POST['expires_in'] == '1' ? 'selected' : ''; ?>>1 hour</option>
                                <option value="6" <?php echo isset($_POST['expires_in']) && $_POST['expires_in'] == '6' ? 'selected' : ''; ?>>6 hours</option>
                                <option value="24" <?php echo isset($_POST['expires_in']) && $_POST['expires_in'] == '24' ? 'selected' : ''; ?>>24 hours</option>
                                <option value="72" <?php echo isset($_POST['expires_in']) && $_POST['expires_in'] == '72' ? 'selected' : ''; ?>>3 days</option>
                                <option value="168" <?php echo isset($_POST['expires_in']) && $_POST['expires_in'] == '168' ? 'selected' : ''; ?>>7 days</option>
                            </select>
                            <label for="expires_in">Link Expiration</label>
                        </div>
                    </div>
                </div>
                
                <div class="mb-4">
                    <h5 class="mb-3">Accept Cryptocurrencies *</h5>
                    <div class="text-center">
                        <input type="checkbox" id="btc" name="accepted_cryptos[]" value="BTC" 
                               <?php echo isset($_POST['accepted_cryptos']) && in_array('BTC', $_POST['accepted_cryptos']) ? 'checked' : ''; ?> 
                               class="crypto-checkbox">
                        <label for="btc" class="crypto-label">
                            <span class="crypto-icon">Bitcoin</span>
                            <span>BTC</span>
                        </label>
                        
                        <input type="checkbox" id="eth" name="accepted_cryptos[]" value="ETH" 
                               <?php echo isset($_POST['accepted_cryptos']) && in_array('ETH', $_POST['accepted_cryptos']) ? 'checked' : ''; ?> 
                               class="crypto-checkbox">
                        <label for="eth" class="crypto-label">
                            <span class="crypto-icon">Ethereum</span>
                            <span>ETH</span>
                        </label>
                        
                        <input type="checkbox" id="usdt" name="accepted_cryptos[]" value="USDT" 
                               <?php echo isset($_POST['accepted_cryptos']) && in_array('USDT', $_POST['accepted_cryptos']) ? 'checked' : ''; ?> 
                               class="crypto-checkbox">
                        <label for="usdt" class="crypto-label">
                            <span class="crypto-icon">USDT</span>
                            <span>USDT</span>
                        </label>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-floating">
                            <input type="url" class="form-control" id="callback_url" name="callback_url" 
                                   value="<?php echo isset($_POST['callback_url']) ? htmlspecialchars($_POST['callback_url']) : ''; ?>">
                            <label for="callback_url">Callback URL</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-floating">
                            <input type="url" class="form-control" id="success_url" name="success_url" 
                                   value="<?php echo isset($_POST['success_url']) ? htmlspecialchars($_POST['success_url']) : ''; ?>">
                            <label for="success_url">Success URL</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-floating">
                            <input type="url" class="form-control" id="cancel_url" name="cancel_url" 
                                   value="<?php echo isset($_POST['cancel_url']) ? htmlspecialchars($_POST['cancel_url']) : ''; ?>">
                            <label for="cancel_url">Cancel URL</label>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex gap-3">
                    <button type="submit" class="btn btn-gradient">
                        <i class="fas fa-plus"></i> Create Payment Link
                    </button>
                    <a href="payment-links.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </main>
    
    <!-- Success Modal -->
    <div class="success-modal" id="successModal">
        <div class="success-content">
            <div class="text-success mb-3">
                <i class="fas fa-check-circle" style="font-size: 3rem;"></i>
            </div>
            <h4>Payment Link Created!</h4>
            <p class="text-muted">Your payment link has been created successfully. Share this link with your customers to receive payments.</p>
            
            <?php if (isset($payment_url)): ?>
                <div class="payment-link-display">
                    <?php echo htmlspecialchars($payment_url); ?>
                </div>
                
                <div class="d-flex gap-2 justify-content-center">
                    <button class="btn btn-gradient" onclick="copyPaymentLink()">
                        <i class="fas fa-copy"></i> Copy Link
                    </button>
                    <button class="btn btn-outline-primary" onclick="window.open('<?php echo $payment_url; ?>', '_blank')">
                        <i class="fas fa-external-link-alt"></i> Test Link
                    </button>
                </div>
            <?php endif; ?>
            
            <div class="mt-3">
                <a href="payment-links.php" class="btn btn-outline-secondary">View All Links</a>
                <button class="btn btn-gradient ms-2" onclick="createAnother()">Create Another</button>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Toggle sidebar for mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('show');
        }
        
        // Show success modal if link was created
        <?php if (!empty($success)): ?>
            document.getElementById('successModal').classList.add('show');
        <?php endif; ?>
        
        // Copy payment link
        function copyPaymentLink() {
            const linkText = document.querySelector('.payment-link-display').textContent;
            navigator.clipboard.writeText(linkText).then(() => {
                alert('Payment link copied to clipboard!');
            });
        }
        
        // Create another link
        function createAnother() {
            document.getElementById('successModal').classList.remove('show');
            document.getElementById('paymentLinkForm').reset();
        }
        
        // Form validation
        document.getElementById('paymentLinkForm').addEventListener('submit', function(e) {
            const checkboxes = document.querySelectorAll('input[name="accepted_cryptos[]"]:checked');
            if (checkboxes.length === 0) {
                e.preventDefault();
                alert('Please select at least one cryptocurrency to accept');
            }
        });
        
        // Auto-calculate estimated crypto amounts
        document.getElementById('amount').addEventListener('input', function() {
            const amount = parseFloat(this.value);
            if (amount > 0) {
                // This would typically fetch real exchange rates
                console.log('Calculating crypto amounts for $' + amount);
            }
        });
    </script>
</body>
</html>
