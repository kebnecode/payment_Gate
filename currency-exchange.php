<?php
require_once 'config/database.php';

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get all supported cryptocurrencies
$cryptos = ['BTC', 'ETH', 'USDT'];

// Get all West African currencies
$currency_sql = "SELECT * FROM west_african_currencies WHERE is_active = 1 ORDER BY country";
$currency_stmt = $db->prepare($currency_sql);
$currency_stmt->execute();
$currencies = $currency_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current exchange rates
$rates = [];
foreach ($cryptos as $crypto) {
    foreach ($currencies as $currency) {
        $rate_sql = "SELECT rate, updated_at FROM exchange_rates 
                    WHERE from_crypto = :crypto AND to_currency = :currency_code 
                    ORDER BY updated_at DESC LIMIT 1";
        
        $rate_stmt = $db->prepare($rate_sql);
        $rate_stmt->bindParam(':crypto', $crypto);
        $rate_stmt->bindParam(':currency_code', $currency['currency_code']);
        $rate_stmt->execute();
        
        $rate_data = $rate_stmt->fetch(PDO::FETCH_ASSOC);
        $rates[$crypto][$currency['currency_code']] = $rate_data ?: null;
    }
}

// Handle rate updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_rates'])) {
    try {
        $db->beginTransaction();
        
        foreach ($_POST['rates'] as $crypto => $currency_rates) {
            foreach ($currency_rates as $currency_code => $rate) {
                if (!empty($rate) && is_numeric($rate) && $rate > 0) {
                    // Check if rate exists
                    $check_sql = "SELECT id FROM exchange_rates WHERE from_crypto = :crypto AND to_currency = :currency";
                    $check_stmt = $db->prepare($check_sql);
                    $check_stmt->bindParam(':crypto', $crypto);
                    $check_stmt->bindParam(':currency', $currency_code);
                    $check_stmt->execute();
                    
                    if ($check_stmt->rowCount() > 0) {
                        // Update existing rate
                        $update_sql = "UPDATE exchange_rates SET rate = :rate, updated_at = NOW() 
                                     WHERE from_crypto = :crypto AND to_currency = :currency";
                        $update_stmt = $db->prepare($update_sql);
                        $update_stmt->bindParam(':rate', $rate);
                        $update_stmt->bindParam(':crypto', $crypto);
                        $update_stmt->bindParam(':currency', $currency_code);
                        $update_stmt->execute();
                    } else {
                        // Insert new rate
                        $insert_sql = "INSERT INTO exchange_rates (from_crypto, to_currency, rate) 
                                     VALUES (:crypto, :currency, :rate)";
                        $insert_stmt = $db->prepare($insert_sql);
                        $insert_stmt->bindParam(':crypto', $crypto);
                        $insert_stmt->bindParam(':currency', $currency_code);
                        $insert_stmt->bindParam(':rate', $rate);
                        $insert_stmt->execute();
                    }
                }
            }
        }
        
        $db->commit();
        $success = 'Exchange rates updated successfully!';
        
        // Refresh rates
        header('Location: currency-exchange.php?success=1');
        exit();
        
    } catch(PDOException $exception) {
        $db->rollback();
        $error = 'Error updating rates: ' . $exception->getMessage();
    }
}

// Handle bulk rate import from API
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_rates'])) {
    // Mock API call - in production, this would call real crypto exchanges
    $mock_rates = [
        'BTC' => [
            'USD' => 45000,
            'NGN' => 18000000,
            'GHS' => 270000,
            'XOF' => 27000000,
            'GNF' => 4500000,
            'SLL' => 450000,
            'LRD' => 7200000,
            'GMD' => 2250000,
            'CVE' => 4050000
        ],
        'ETH' => [
            'USD' => 3000,
            'NGN' => 1200000,
            'GHS' => 18000,
            'XOF' => 1800000,
            'GNF' => 300000,
            'SLL' => 30000,
            'LRD' => 480000,
            'GMD' => 150000,
            'CVE' => 270000
        ],
        'USDT' => [
            'USD' => 1,
            'NGN' => 400,
            'GHS' => 6,
            'XOF' => 600,
            'GNF' => 100,
            'SLL' => 10,
            'LRD' => 160,
            'GMD' => 50,
            'CVE' => 90
        ]
    ];
    
    try {
        $db->beginTransaction();
        
        foreach ($mock_rates as $crypto => $currency_rates) {
            foreach ($currency_rates as $currency_code => $rate) {
                // Check if rate exists
                $check_sql = "SELECT id FROM exchange_rates WHERE from_crypto = :crypto AND to_currency = :currency";
                $check_stmt = $db->prepare($check_sql);
                $check_stmt->bindParam(':crypto', $crypto);
                $check_stmt->bindParam(':currency', $currency_code);
                $check_stmt->execute();
                
                if ($check_stmt->rowCount() > 0) {
                    // Update existing rate
                    $update_sql = "UPDATE exchange_rates SET rate = :rate, updated_at = NOW() 
                                 WHERE from_crypto = :crypto AND to_currency = :currency";
                    $update_stmt = $db->prepare($update_sql);
                    $update_stmt->bindParam(':rate', $rate);
                    $update_stmt->bindParam(':crypto', $crypto);
                    $update_stmt->bindParam(':currency', $currency_code);
                    $update_stmt->execute();
                } else {
                    // Insert new rate
                    $insert_sql = "INSERT INTO exchange_rates (from_crypto, to_currency, rate) 
                                 VALUES (:crypto, :currency, :rate)";
                    $insert_stmt = $db->prepare($insert_sql);
                    $insert_stmt->bindParam(':crypto', $crypto);
                    $insert_stmt->bindParam(':currency', $currency_code);
                    $insert_stmt->bindParam(':rate', $rate);
                    $insert_stmt->execute();
                }
            }
        }
        
        $db->commit();
        $success = 'Exchange rates imported successfully!';
        
        // Refresh rates
        header('Location: currency-exchange.php?imported=1');
        exit();
        
    } catch(PDOException $exception) {
        $db->rollback();
        $error = 'Error importing rates: ' . $exception->getMessage();
    }
}

// Calculate conversion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['convert'])) {
    $from_crypto = $_POST['from_crypto'];
    $to_currency = $_POST['to_currency'];
    $amount = floatval($_POST['amount']);
    
    if (isset($rates[$from_crypto][$to_currency])) {
        $rate = $rates[$from_crypto][$to_currency]['rate'];
        $converted_amount = $amount * $rate;
        $conversion_result = [
            'from' => $amount . ' ' . $from_crypto,
            'to' => number_format($converted_amount, 2) . ' ' . $to_currency,
            'rate' => $rate
        ];
    } else {
        $conversion_error = 'Exchange rate not available for this pair';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Currency Exchange - Africa Crypto Payment</title>
    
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
        
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: none;
            margin-bottom: 2rem;
        }
        
        .card-header {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 15px 15px 0 0 !important;
            border: none;
            padding: 1.5rem;
        }
        
        .table {
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .table th {
            border-bottom: 2px solid #e5e7eb;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            background: #f8fafc;
        }
        
        .rate-input {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 0.5rem;
            width: 120px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .rate-input:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 0.2rem rgba(99, 102, 241, 0.25);
        }
        
        .rate-updated {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }
        
        .rate-old {
            color: #64748b;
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
        
        .conversion-calculator {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
        }
        
        .conversion-result {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            border-radius: 10px;
            margin-top: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 1rem;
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
            <a href="currency-exchange.php" class="sidebar-item active">
                <i class="fas fa-exchange-alt"></i> Exchange Rates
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
                    <h2><i class="fas fa-exchange-alt"></i> Currency Exchange Rates</h2>
                    <p class="text-muted mb-0">Manage cryptocurrency exchange rates for West African currencies</p>
                </div>
                <div>
                    <form method="POST" class="d-inline">
                        <button type="submit" name="import_rates" class="btn btn-outline-success">
                            <i class="fas fa-download"></i> Import Live Rates
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Exchange rates updated successfully!
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['imported'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Live rates imported successfully!
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Conversion Calculator -->
        <div class="conversion-calculator">
            <h4 class="mb-3">Quick Conversion Calculator</h4>
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-3">
                        <input type="number" class="form-control" name="amount" step="0.00000001" min="0.00000001" value="1" required>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="from_crypto" required>
                            <?php foreach ($cryptos as $crypto): ?>
                                <option value="<?php echo $crypto; ?>"><?php echo $crypto; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="to_currency" required>
                            <option value="USD">USD - US Dollar</option>
                            <?php foreach ($currencies as $currency): ?>
                                <option value="<?php echo $currency['currency_code']; ?>">
                                    <?php echo $currency['currency_code']; ?> - <?php echo $currency['currency_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" name="convert" class="btn btn-light w-100">
                            <i class="fas fa-calculator"></i> Convert
                        </button>
                    </div>
                </div>
                
                <?php if (isset($conversion_result)): ?>
                    <div class="conversion-result mt-3">
                        <h5>Conversion Result</h5>
                        <div class="row">
                            <div class="col-md-4">
                                <strong>From:</strong><br>
                                <?php echo htmlspecialchars($conversion_result['from']); ?>
                            </div>
                            <div class="col-md-4">
                                <strong>To:</strong><br>
                                <?php echo htmlspecialchars($conversion_result['to']); ?>
                            </div>
                            <div class="col-md-4">
                                <strong>Rate:</strong><br>
                                1 = <?php echo number_format($conversion_result['rate'], 8); ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($conversion_error)): ?>
                    <div class="alert alert-warning mt-3">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($conversion_error); ?>
                    </div>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Exchange Rates Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Exchange Rates Management</h5>
            </div>
            <div class="card-body">
                <form method="POST" id="ratesForm">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Crypto</th>
                                    <th>Currency</th>
                                    <th>Current Rate</th>
                                    <th>Last Updated</th>
                                    <th>New Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cryptos as $crypto): ?>
                                    <?php foreach ($currencies as $currency): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo $crypto; ?></strong>
                                                <?php
                                                $icons = [
                                                    'BTC' => '<i class="fab fa-bitcoin text-warning"></i>',
                                                    'ETH' => '<i class="fab fa-ethereum text-primary"></i>',
                                                    'USDT' => '<i class="fas fa-dollar-sign text-success"></i>'
                                                ];
                                                echo ' ' . ($icons[$crypto] ?? '');
                                                ?>
                                            </td>
                                            <td>
                                                <?php echo $currency['currency_code']; ?>
                                                <small class="text-muted">-<?php echo $currency['country']; ?></small>
                                            </td>
                                            <td>
                                                <?php if ($rates[$crypto][$currency['currency_code']]): ?>
                                                    <span class="badge bg-success">
                                                        <?php echo number_format($rates[$crypto][$currency['currency_code']]['rate'], 8); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Not Set</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($rates[$crypto][$currency['currency_code']]): ?>
                                                    <small class="text-muted">
                                                        <?php echo date('M j, Y H:i', strtotime($rates[$crypto][$currency['currency_code']]['updated_at'])); ?>
                                                    </small>
                                                <?php else: ?>
                                                    <small class="text-muted">Never</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <input type="number" 
                                                       class="rate-input" 
                                                       name="rates[<?php echo $crypto; ?>][<?php echo $currency['currency_code']; ?>]"
                                                       step="0.00000001" 
                                                       min="0.00000001"
                                                       placeholder="0.00000000">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="d-flex gap-3">
                        <button type="submit" name="update_rates" class="btn btn-gradient">
                            <i class="fas fa-save"></i> Update Rates
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="fillWithCurrentRates()">
                            <i class="fas fa-copy"></i> Fill with Current Rates
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Currency Statistics -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6>Supported Cryptocurrencies</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-around text-center">
                            <div>
                                <i class="fab fa-bitcoin text-warning" style="font-size: 2rem;"></i>
                                <h6 class="mt-2">Bitcoin</h6>
                                <small class="text-muted">BTC</small>
                            </div>
                            <div>
                                <i class="fab fa-ethereum text-primary" style="font-size: 2rem;"></i>
                                <h6 class="mt-2">Ethereum</h6>
                                <small class="text-muted">ETH</small>
                            </div>
                            <div>
                                <i class="fas fa-dollar-sign text-success" style="font-size: 2rem;"></i>
                                <h6 class="mt-2">Tether</h6>
                                <small class="text-muted">USDT</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6>Supported Countries</h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <?php 
                            $country_count = count($currencies);
                            for ($i = 0; $i < min(6, $country_count); $i++): 
                                $currency = $currencies[$i];
                            ?>
                                <div class="col-4 mb-2">
                                    <div class="badge bg-primary">
                                        <?php echo $currency['country']; ?>
                                    </div>
                                </div>
                            <?php endfor; ?>
                            <?php if ($country_count > 6): ?>
                                <div class="col-12">
                                    <small class="text-muted">+<?php echo $country_count - 6; ?> more countries</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Toggle sidebar for mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('show');
        }
        
        // Fill form with current rates
        function fillWithCurrentRates() {
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach(row => {
                const currentRateCell = row.cells[2];
                const inputCell = row.cells[4];
                const input = inputCell.querySelector('input');
                
                if (currentRateCell && input) {
                    const rateText = currentRateCell.textContent.trim();
                    const rate = parseFloat(rateText);
                    if (!isNaN(rate)) {
                        input.value = rate;
                        input.classList.add('rate-updated');
                        setTimeout(() => input.classList.remove('rate-updated'), 1000);
                    }
                }
            });
        }
        
        // Auto-save functionality (optional)
        let autoSaveTimer;
        document.querySelectorAll('.rate-input').forEach(input => {
            input.addEventListener('input', () => {
                clearTimeout(autoSaveTimer);
                autoSaveTimer = setTimeout(() => {
                    // Could implement auto-save here
                    console.log('Auto-save triggered');
                }, 2000);
            });
        });
        
        // Form validation
        document.getElementById('ratesForm').addEventListener('submit', function(e) {
            const inputs = document.querySelectorAll('.rate-input');
            let hasValidInput = false;
            
            inputs.forEach(input => {
                if (input.value && !isNaN(input.value) && parseFloat(input.value) > 0) {
                    hasValidInput = true;
                }
            });
            
            if (!hasValidInput) {
                e.preventDefault();
                alert('Please enter at least one valid exchange rate');
            }
        });
    </script>
</body>
</html>
