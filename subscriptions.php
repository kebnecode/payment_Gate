<?php
session_start();
require_once 'config/database.php';
require_once 'config/translations.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$sql = "SELECT s.*, c.first_name, c.last_name, c.email as customer_email,
               COUNT(sp.id) as payment_count, 
               SUM(CASE WHEN sp.status = 'completed' THEN 1 ELSE 0 END) as completed_payments
        FROM subscriptions s
        LEFT JOIN customers c ON s.customer_id = c.id
        LEFT JOIN subscription_payments sp ON s.id = sp.subscription_id
        WHERE s.user_id = :user_id";

$params = [':user_id' => $_SESSION['user_id']];

if (!empty($status_filter)) {
    $sql .= " AND s.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($search)) {
    $sql .= " AND (s.title LIKE :search OR s.description LIKE :search OR c.email LIKE :search OR c.first_name LIKE :search OR c.last_name LIKE :search)";
    $search_param = '%' . $search . '%';
    $params[':search'] = $search_param;
}

$sql .= " GROUP BY s.id ORDER BY s.created_at DESC";

// Get subscriptions
$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total_subscriptions,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_subscriptions,
    SUM(CASE WHEN status = 'paused' THEN 1 ELSE 0 END) as paused_subscriptions,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_subscriptions,
    SUM(amount) as total_monthly_revenue
FROM subscriptions WHERE user_id = :user_id AND status = 'active'";

$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->bindParam(':user_id', $_SESSION['user_id']);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Handle subscription creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_subscription'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $amount = floatval($_POST['amount']);
    $currency = $_POST['currency'];
    $billing_cycle = $_POST['billing_cycle'];
    $billing_interval = intval($_POST['billing_interval']);
    $trial_period_days = intval($_POST['trial_period_days']);
    $payment_method = $_POST['payment_method'];
    $crypto_type = $_POST['crypto_type'] ?? null;
    $customer_email = trim($_POST['customer_email']);
    $customer_name = trim($_POST['customer_name']);
    $customer_phone = trim($_POST['customer_phone']);
    
    // Validation
    if (empty($title) || empty($amount) || empty($currency) || empty($billing_cycle)) {
        $errors[] = 'All required fields must be filled';
    }
    
    if ($amount <= 0) {
        $errors[] = 'Amount must be greater than 0';
    }
    
    if ($payment_method === 'crypto' && empty($crypto_type)) {
        $errors[] = 'Please select a cryptocurrency';
    }
    
    // Create subscription
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Create or get customer
            $customer_id = createOrUpdateCustomer($db, $_SESSION['user_id'], $customer_email, $customer_name, $customer_phone);
            
            // Generate subscription reference
            $subscription_ref = 'SUB_' . time() . '_' . substr(uniqid(), -6);
            
            // Calculate next billing date
            $next_billing_date = calculateNextBillingDate($billing_cycle, $billing_interval, $trial_period_days);
            
            $sql = "INSERT INTO subscriptions 
                    (user_id, customer_id, subscription_ref, title, description, amount, currency, 
                     billing_cycle, billing_interval, trial_period_days, payment_method, crypto_type, 
                     next_billing_date, status) 
                    VALUES 
                    (:user_id, :customer_id, :subscription_ref, :title, :description, :amount, :currency, 
                     :billing_cycle, :billing_interval, :trial_period_days, :payment_method, :crypto_type, 
                     :next_billing_date, 'active')";
            
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->bindParam(':customer_id', $customer_id);
            $stmt->bindParam(':subscription_ref', $subscription_ref);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':currency', $currency);
            $stmt->bindParam(':billing_cycle', $billing_cycle);
            $stmt->bindParam(':billing_interval', $billing_interval);
            $stmt->bindParam(':trial_period_days', $trial_period_days);
            $stmt->bindParam(':payment_method', $payment_method);
            $stmt->bindParam(':crypto_type', $crypto_type);
            $stmt->bindParam(':next_billing_date', $next_billing_date);
            
            if ($stmt->execute()) {
                $db->commit();
                $success = 'Subscription created successfully!';
                
                // If trial period is 0, create first payment immediately
                if ($trial_period_days == 0) {
                    createSubscriptionPayment($db, $db->lastInsertId(), $amount, $currency, $payment_method);
                }
                
                header('Location: subscriptions.php?success=created');
                exit();
            } else {
                $db->rollback();
                $errors[] = 'Failed to create subscription. Please try again.';
            }
        } catch(PDOException $exception) {
            $db->rollback();
            $errors[] = 'Database error: ' . $exception->getMessage();
        }
    }
}

// Handle subscription actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $subscription_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    try {
        switch ($action) {
            case 'pause':
                $sql = "UPDATE subscriptions SET status = 'paused' WHERE id = :id AND user_id = :user_id";
                $stmt = $db->prepare($sql);
                $stmt->bindParam(':id', $subscription_id);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->execute();
                header('Location: subscriptions.php?success=paused');
                exit();
                
            case 'resume':
                $sql = "UPDATE subscriptions SET status = 'active' WHERE id = :id AND user_id = :user_id";
                $stmt = $db->prepare($sql);
                $stmt->bindParam(':id', $subscription_id);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->execute();
                header('Location: subscriptions.php?success=resumed');
                exit();
                
            case 'cancel':
                $sql = "UPDATE subscriptions SET status = 'cancelled', cancelled_at = NOW() WHERE id = :id AND user_id = :user_id";
                $stmt = $db->prepare($sql);
                $stmt->bindParam(':id', $subscription_id);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->execute();
                header('Location: subscriptions.php?success=cancelled');
                exit();
        }
    } catch(PDOException $exception) {
        $error = 'Error updating subscription: ' . $exception->getMessage();
    }
}

// Helper functions
function createOrUpdateCustomer($db, $user_id, $email, $name, $phone = '') {
    $customer_ref = 'CUST_' . substr(md5($email), 0, 8);
    
    $check_sql = "SELECT id FROM customers WHERE user_id = :user_id AND email = :email";
    $check_stmt = $db->prepare($check_sql);
    $check_stmt->bindParam(':user_id', $user_id);
    $check_stmt->bindParam(':email', $email);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() > 0) {
        return $check_stmt->fetch()['id'];
    } else {
        $name_parts = explode(' ', $name, 2);
        $first_name = $name_parts[0] ?? '';
        $last_name = $name_parts[1] ?? '';
        
        $insert_sql = "INSERT INTO customers (user_id, customer_ref, email, first_name, last_name, phone) 
                       VALUES (:user_id, :customer_ref, :email, :first_name, :last_name, :phone)";
        
        $insert_stmt = $db->prepare($insert_sql);
        $insert_stmt->bindParam(':user_id', $user_id);
        $insert_stmt->bindParam(':customer_ref', $customer_ref);
        $insert_stmt->bindParam(':email', $email);
        $insert_stmt->bindParam(':first_name', $first_name);
        $insert_stmt->bindParam(':last_name', $last_name);
        $insert_stmt->bindParam(':phone', $phone);
        $insert_stmt->execute();
        
        return $db->lastInsertId();
    }
}

function calculateNextBillingDate($cycle, $interval, $trial_days) {
    $date = new DateTime();
    
    if ($trial_days > 0) {
        $date->add(new DateInterval("P{$trial_days}D"));
    }
    
    switch ($cycle) {
        case 'daily':
            $date->add(new DateInterval("P{$interval}D"));
            break;
        case 'weekly':
            $date->add(new DateInterval("P{$interval}W"));
            break;
        case 'monthly':
            $date->add(new DateInterval("P{$interval}M"));
            break;
        case 'quarterly':
            $date->add(new DateInterval("P" . ($interval * 3) . "M"));
            break;
        case 'yearly':
            $date->add(new DateInterval("P{$interval}Y"));
            break;
    }
    
    return $date->format('Y-m-d');
}

function createSubscriptionPayment($db, $subscription_id, $amount, $currency, $payment_method) {
    $payment_ref = 'SUB_PAY_' . time() . '_' . substr(uniqid(), -6);
    
    $sql = "INSERT INTO subscription_payments (subscription_id, payment_ref, amount, currency, status, payment_method) 
            VALUES (:subscription_id, :payment_ref, :amount, :currency, 'pending', :payment_method)";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':subscription_id', $subscription_id);
    $stmt->bindParam(':payment_ref', $payment_ref);
    $stmt->bindParam(':amount', $amount);
    $stmt->bindParam(':currency', $currency);
    $stmt->bindParam(':payment_method', $payment_method);
    
    return $stmt->execute();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscriptions - Africa Crypto Payment</title>
    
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
        
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .stats-card.success {
            border-left-color: var(--success-color);
        }
        
        .stats-card.warning {
            border-left-color: var(--warning-color);
        }
        
        .stats-card.danger {
            border-left-color: var(--danger-color);
        }
        
        .subscription-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .subscription-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .subscription-card.active {
            border-left-color: var(--success-color);
        }
        
        .subscription-card.paused {
            border-left-color: var(--warning-color);
        }
        
        .subscription-card.cancelled {
            border-left-color: var(--danger-color);
        }
        
        .badge {
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.75rem;
        }
        
        .badge-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }
        
        .badge-warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }
        
        .badge-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }
        
        .badge-primary {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary-color);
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
        
        .billing-cycle-badge {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary-color);
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .customer-info {
            background: #f8fafc;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .revenue-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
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
            <a href="subscriptions.php" class="sidebar-item active">
                <i class="fas fa-sync"></i> Subscriptions
            </a>
            <a href="customers.php" class="sidebar-item">
                <i class="fas fa-users"></i> Customers
            </a>
            <a href="invoices.php" class="sidebar-item">
                <i class="fas fa-file-invoice"></i> Invoices
            </a>
            <a href="currency-exchange.php" class="sidebar-item">
                <i class="fas fa-exchange-alt"></i> Exchange Rates
            </a>
            <a href="analytics.php" class="sidebar-item">
                <i class="fas fa-chart-line"></i> Analytics
            </a>
            <a href="settings.php" class="sidebar-item">
                <i class="fas fa-cog"></i> Settings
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
                    <h2><i class="fas fa-sync"></i> Subscriptions</h2>
                    <p class="text-muted mb-0">Manage recurring payment subscriptions</p>
                </div>
                <div>
                    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#createSubscriptionModal">
                        <i class="fas fa-plus"></i> Create Subscription
                    </button>
                </div>
            </div>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <?php if ($_GET['success'] == 'created'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Subscription created successfully!
                </div>
            <?php elseif ($_GET['success'] == 'paused'): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-pause-circle"></i> Subscription paused successfully!
                </div>
            <?php elseif ($_GET['success'] == 'resumed'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-play-circle"></i> Subscription resumed successfully!
                </div>
            <?php elseif ($_GET['success'] == 'cancelled'): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-times-circle"></i> Subscription cancelled successfully!
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card">
                    <h6>Total Subscriptions</h6>
                    <h3><?php echo number_format($stats['total_subscriptions']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card success">
                    <h6>Active</h6>
                    <h3><?php echo number_format($stats['active_subscriptions']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card warning">
                    <h6>Paused</h6>
                    <h3><?php echo number_format($stats['paused_subscriptions']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card">
                    <h6>Monthly Revenue</h6>
                    <h3>$<?php echo number_format($stats['total_monthly_revenue'], 2); ?></h3>
                </div>
            </div>
        </div>
        
        <!-- Subscriptions List -->
        <div class="subscription-section">
            <?php if (empty($subscriptions)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-sync" style="font-size: 4rem; color: #cbd5e1;"></i>
                    <h4 class="mt-3">No subscriptions yet</h4>
                    <p class="text-muted">Create your first recurring payment subscription</p>
                    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#createSubscriptionModal">
                        <i class="fas fa-plus"></i> Create Your First Subscription
                    </button>
                </div>
            <?php else: ?>
                <?php foreach ($subscriptions as $subscription): ?>
                    <?php
                    $status_class = 'active';
                    $status_badge = 'badge-success';
                    $status_text = 'Active';
                    
                    if ($subscription['status'] === 'paused') {
                        $status_class = 'paused';
                        $status_badge = 'badge-warning';
                        $status_text = 'Paused';
                    } elseif ($subscription['status'] === 'cancelled') {
                        $status_class = 'cancelled';
                        $status_badge = 'badge-danger';
                        $status_text = 'Cancelled';
                    } elseif ($subscription['status'] === 'expired') {
                        $status_class = 'expired';
                        $status_badge = 'badge-secondary';
                        $status_text = 'Expired';
                    }
                    ?>
                    
                    <div class="subscription-card <?php echo $status_class; ?>">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-start mb-2">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($subscription['title']); ?></h5>
                                    <span class="badge <?php echo $status_badge; ?> ms-2"><?php echo $status_text; ?></span>
                                </div>
                                
                                <?php if (!empty($subscription['description'])): ?>
                                    <p class="text-muted mb-2"><?php echo htmlspecialchars($subscription['description']); ?></p>
                                <?php endif; ?>
                                
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <div>
                                        <strong><?php echo $subscription['currency']; ?> <?php echo number_format($subscription['amount'], 2); ?></strong>
                                    </div>
                                    <div class="billing-cycle-badge">
                                        <?php echo ucfirst($subscription['billing_cycle']); ?>
                                        <?php if ($subscription['billing_interval'] > 1): ?>
                                            (Every <?php echo $subscription['billing_interval']; ?>)
                                        <?php endif; ?>
                                    </div>
                                    <div class="billing-cycle-badge">
                                        <i class="fas fa-<?php echo $subscription['payment_method']; ?>"></i>
                                        <?php echo ucfirst($subscription['payment_method']); ?>
                                        <?php if ($subscription['crypto_type']): ?>
                                            (<?php echo $subscription['crypto_type']; ?>)
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="customer-info">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <strong>Customer:</strong><br>
                                            <?php echo htmlspecialchars($subscription['first_name'] . ' ' . $subscription['last_name']); ?><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($subscription['customer_email']); ?></small>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Subscription:</strong><br>
                                            Ref: <?php echo htmlspecialchars($subscription['subscription_ref']); ?><br>
                                            <small class="text-muted">
                                                Created: <?php echo date('M j, Y', strtotime($subscription['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-flex align-items-center gap-3">
                                    <div>
                                        <strong>Next Billing:</strong><br>
                                        <?php echo $subscription['next_billing_date'] ? date('M j, Y', strtotime($subscription['next_billing_date'])) : 'N/A'; ?>
                                    </div>
                                    <div>
                                        <strong>Payments:</strong><br>
                                        <?php echo $subscription['completed_payments']; ?> / <?php echo $subscription['payment_count']; ?> completed
                                    </div>
                                    <?php if ($subscription['trial_period_days'] > 0): ?>
                                        <div>
                                            <strong>Trial Period:</strong><br>
                                            <?php echo $subscription['trial_period_days']; ?> days
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-md-4 text-end">
                                <div class="revenue-info mb-3">
                                    <h6>Monthly Revenue</h6>
                                    <h4><?php echo $subscription['currency']; ?> <?php echo number_format($subscription['amount'], 2); ?></h4>
                                </div>
                                
                                <div class="d-flex flex-column gap-2">
                                    <?php if ($subscription['status'] === 'active'): ?>
                                        <a href="?action=pause&id=<?php echo $subscription['id']; ?>" class="btn btn-sm btn-outline-warning">
                                            <i class="fas fa-pause"></i> Pause
                                        </a>
                                    <?php elseif ($subscription['status'] === 'paused'): ?>
                                        <a href="?action=resume&id=<?php echo $subscription['id']; ?>" class="btn btn-sm btn-outline-success">
                                            <i class="fas fa-play"></i> Resume
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($subscription['status'] !== 'cancelled'): ?>
                                        <a href="?action=cancel&id=<?php echo $subscription['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to cancel this subscription?')">
                                            <i class="fas fa-times"></i> Cancel
                                        </a>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewSubscriptionDetails(<?php echo $subscription['id']; ?>)">
                                        <i class="fas fa-eye"></i> View Details
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Create Subscription Modal -->
    <div class="modal fade" id="createSubscriptionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Subscription</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i>
                                <?php foreach ($errors as $error): ?>
                                    <div><?php echo htmlspecialchars($error); ?></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Subscription Title *</label>
                                    <input type="text" class="form-control" name="title" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Amount *</label>
                                    <input type="number" class="form-control" name="amount" step="0.01" min="0.01" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="2"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Currency *</label>
                                    <select class="form-select" name="currency" required>
                                        <option value="USD">USD - US Dollar</option>
                                        <option value="NGN">NGN - Nigerian Naira</option>
                                        <option value="GHS">GHS - Ghanaian Cedi</option>
                                        <option value="XOF">XOF - West African CFA</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Billing Cycle *</label>
                                    <select class="form-select" name="billing_cycle" required>
                                        <option value="daily">Daily</option>
                                        <option value="weekly">Weekly</option>
                                        <option value="monthly" selected>Monthly</option>
                                        <option value="quarterly">Quarterly</option>
                                        <option value="yearly">Yearly</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Billing Interval</label>
                                    <input type="number" class="form-control" name="billing_interval" value="1" min="1">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Payment Method *</label>
                                    <select class="form-select" name="payment_method" required>
                                        <option value="crypto">Cryptocurrency</option>
                                        <option value="card">Card Payment</option>
                                        <option value="mobile_money">Mobile Money</option>
                                        <option value="bank_transfer">Bank Transfer</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Cryptocurrency</label>
                                    <select class="form-select" name="crypto_type">
                                        <option value="BTC">Bitcoin</option>
                                        <option value="ETH">Ethereum</option>
                                        <option value="USDT">USDT</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Trial Period (days)</label>
                                    <input type="number" class="form-control" name="trial_period_days" value="0" min="0">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Customer Email *</label>
                                    <input type="email" class="form-control" name="customer_email" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Customer Name *</label>
                                    <input type="text" class="form-control" name="customer_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Customer Phone</label>
                                    <input type="tel" class="form-control" name="customer_phone">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_subscription" class="btn btn-gradient">
                            <i class="fas fa-plus"></i> Create Subscription
                        </button>
                    </div>
                </form>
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
        
        // Show/hide crypto type based on payment method
        document.querySelector('select[name="payment_method"]').addEventListener('change', function() {
            const cryptoTypeField = document.querySelector('select[name="crypto_type"]');
            const cryptoTypeLabel = cryptoTypeField.closest('.mb-3').querySelector('label');
            
            if (this.value === 'crypto') {
                cryptoTypeField.style.display = 'block';
                cryptoTypeLabel.style.display = 'block';
                cryptoTypeField.required = true;
            } else {
                cryptoTypeField.style.display = 'none';
                cryptoTypeLabel.style.display = 'none';
                cryptoTypeField.required = false;
            }
        });
        
        // View subscription details
        function viewSubscriptionDetails(subscriptionId) {
            // This would open a detailed view modal
            alert('Viewing details for subscription ID: ' + subscriptionId);
        }
        
        // Auto-refresh subscription data every 5 minutes
        setInterval(() => {
            console.log('Refreshing subscription data...');
            // In production, this would make an AJAX call to refresh data
        }, 300000);
    </script>
</body>
</html>
