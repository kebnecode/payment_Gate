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
$risk_filter = isset($_GET['risk']) ? $_GET['risk'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$sql = "SELECT * FROM customers WHERE user_id = :user_id";

$params = [':user_id' => $_SESSION['user_id']];

if (!empty($status_filter)) {
    $sql .= " AND verification_status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($risk_filter)) {
    if ($risk_filter === 'low') {
        $sql .= " AND risk_score < 30";
    } elseif ($risk_filter === 'medium') {
        $sql .= " AND risk_score >= 30 AND risk_score < 60";
    } elseif ($risk_filter === 'high') {
        $sql .= " AND risk_score >= 60";
    }
}

if (!empty($search)) {
    $sql .= " AND (email LIKE :search OR first_name LIKE :search OR last_name LIKE :search OR phone LIKE :search)";
    $search_param = '%' . $search . '%';
    $params[':search'] = $search_param;
}

$sql .= " ORDER BY created_at DESC";

// Get customers
$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total_customers,
    SUM(CASE WHEN verification_status = 'verified' THEN 1 ELSE 0 END) as verified_customers,
    SUM(CASE WHEN verification_status = 'unverified' THEN 1 ELSE 0 END) as unverified_customers,
    SUM(total_spent) as total_revenue,
    AVG(risk_score) as avg_risk_score,
    SUM(CASE WHEN risk_score >= 60 THEN 1 ELSE 0 END) as high_risk_customers
FROM customers WHERE user_id = :user_id";

$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->bindParam(':user_id', $_SESSION['user_id']);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Handle customer creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_customer'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $country = $_POST['country'];
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);
    $postal_code = trim($_POST['postal_code']);
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $errors[] = 'First name, last name, and email are required';
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    // Check if customer already exists
    if (empty($errors)) {
        $check_sql = "SELECT id FROM customers WHERE user_id = :user_id AND email = :email";
        $check_stmt = $db->prepare($check_sql);
        $check_stmt->bindParam(':user_id', $_SESSION['user_id']);
        $check_stmt->bindParam(':email', $email);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $errors[] = 'Customer with this email already exists';
        }
    }
    
    // Create customer
    if (empty($errors)) {
        try {
            $customer_ref = 'CUST_' . substr(md5($email), 0, 8);
            
            $sql = "INSERT INTO customers 
                    (user_id, customer_ref, first_name, last_name, email, phone, country, address, city, state, postal_code) 
                    VALUES 
                    (:user_id, :customer_ref, :first_name, :last_name, :email, :phone, :country, :address, :city, :state, :postal_code)";
            
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->bindParam(':customer_ref', $customer_ref);
            $stmt->bindParam(':first_name', $first_name);
            $stmt->bindParam(':last_name', $last_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':country', $country);
            $stmt->bindParam(':address', $address);
            $stmt->bindParam(':city', $city);
            $stmt->bindParam(':state', $state);
            $stmt->bindParam(':postal_code', $postal_code);
            
            if ($stmt->execute()) {
                $success = 'Customer added successfully!';
                
                // Log the action
                $audit_sql = "INSERT INTO audit_log (user_id, action, description, ip_address, user_agent) 
                             VALUES (:user_id, 'add_customer', 'Added customer: $email', :ip_address, :user_agent)";
                
                $audit_stmt = $db->prepare($audit_sql);
                $audit_stmt->bindParam(':user_id', $_SESSION['user_id']);
                $audit_stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
                $audit_stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
                $audit_stmt->execute();
                
                header('Location: customers.php?success=added');
                exit();
            } else {
                $errors[] = 'Failed to add customer. Please try again.';
            }
        } catch(PDOException $exception) {
            $errors[] = 'Database error: ' . $exception->getMessage();
        }
    }
}

// Handle customer verification
if (isset($_GET['verify']) && isset($_GET['id'])) {
    $customer_id = intval($_GET['id']);
    
    try {
        $sql = "UPDATE customers SET verification_status = 'verified' WHERE id = :id AND user_id = :user_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $customer_id);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        
        header('Location: customers.php?success=verified');
        exit();
    } catch(PDOException $exception) {
        $error = 'Error verifying customer: ' . $exception->getMessage();
    }
}

// Handle customer deletion
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $customer_id = intval($_GET['id']);
    
    try {
        $sql = "DELETE FROM customers WHERE id = :id AND user_id = :user_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $customer_id);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        
        header('Location: customers.php?success=deleted');
        exit();
    } catch(PDOException $exception) {
        $error = 'Error deleting customer: ' . $exception->getMessage();
    }
}

// Get customer details for modal
if (isset($_GET['details']) && isset($_GET['id'])) {
    $customer_id = intval($_GET['id']);
    
    $sql = "SELECT c.*, 
                   COUNT(DISTINCT t.id) as transaction_count,
                   COALESCE(SUM(t.amount), 0) as total_spent,
                   MAX(t.created_at) as last_transaction
            FROM customers c
            LEFT JOIN transactions t ON c.id = t.customer_id
            WHERE c.id = :id AND c.user_id = :user_id
            GROUP BY c.id";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':id', $customer_id);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    
    $customer_details = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($customer_details) {
        header('Content-Type: application/json');
        echo json_encode($customer_details);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - Africa Crypto Payment</title>
    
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
        
        .customer-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .customer-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .customer-card.verified {
            border-left-color: var(--success-color);
        }
        
        .customer-card.unverified {
            border-left-color: var(--warning-color);
        }
        
        .customer-card.pending {
            border-left-color: var(--primary-color);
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
        
        .badge-primary {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary-color);
        }
        
        .badge-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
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
        
        .customer-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.2rem;
        }
        
        .risk-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 0.5rem;
        }
        
        .risk-low { background: var(--success-color); }
        .risk-medium { background: var(--warning-color); }
        .risk-high { background: var(--danger-color); }
        
        .customer-stats {
            background: #f8fafc;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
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
            <a href="subscriptions.php" class="sidebar-item">
                <i class="fas fa-sync"></i> Subscriptions
            </a>
            <a href="customers.php" class="sidebar-item active">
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
                    <h2><i class="fas fa-users"></i> Customers</h2>
                    <p class="text-muted mb-0">Manage your customer database and relationships</p>
                </div>
                <div>
                    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
                        <i class="fas fa-plus"></i> Add Customer
                    </button>
                </div>
            </div>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <?php if ($_GET['success'] == 'added'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Customer added successfully!
                </div>
            <?php elseif ($_GET['success'] == 'verified'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Customer verified successfully!
                </div>
            <?php elseif ($_GET['success'] == 'deleted'): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-trash"></i> Customer deleted successfully!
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
                    <h6>Total Customers</h6>
                    <h3><?php echo number_format($stats['total_customers']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card success">
                    <h6>Verified</h6>
                    <h3><?php echo number_format($stats['verified_customers']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card warning">
                    <h6>Unverified</h6>
                    <h3><?php echo number_format($stats['unverified_customers']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card">
                    <h6>Total Revenue</h6>
                    <h3>$<?php echo number_format($stats['total_revenue'], 2); ?></h3>
                </div>
            </div>
        </div>
        
        <!-- Customers List -->
        <div class="customer-section">
            <?php if (empty($customers)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-users" style="font-size: 4rem; color: #cbd5e1;"></i>
                    <h4 class="mt-3">No customers yet</h4>
                    <p class="text-muted">Add your first customer to start building relationships</p>
                    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
                        <i class="fas fa-plus"></i> Add Your First Customer
                    </button>
                </div>
            <?php else: ?>
                <?php foreach ($customers as $customer): ?>
                    <?php
                    $status_class = $customer['verification_status'];
                    $status_badge = 'badge-primary';
                    $status_text = 'Pending';
                    
                    if ($customer['verification_status'] === 'verified') {
                        $status_class = 'verified';
                        $status_badge = 'badge-success';
                        $status_text = 'Verified';
                    } elseif ($customer['verification_status'] === 'unverified') {
                        $status_class = 'unverified';
                        $status_badge = 'badge-warning';
                        $status_text = 'Unverified';
                    }
                    
                    // Determine risk level
                    $risk_class = 'risk-low';
                    $risk_text = 'Low';
                    if ($customer['risk_score'] >= 60) {
                        $risk_class = 'risk-high';
                        $risk_text = 'High';
                    } elseif ($customer['risk_score'] >= 30) {
                        $risk_class = 'risk-medium';
                        $risk_text = 'Medium';
                    }
                    ?>
                    
                    <div class="customer-card <?php echo $status_class; ?>">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-start mb-3">
                                    <div class="customer-avatar me-3">
                                        <?php echo strtoupper(substr($customer['first_name'], 0, 1) . substr($customer['last_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <h5 class="mb-1">
                                            <?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>
                                            <span class="badge <?php echo $status_badge; ?> ms-2"><?php echo $status_text; ?></span>
                                        </h5>
                                        <p class="text-muted mb-0">
                                            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($customer['email']); ?>
                                            <?php if (!empty($customer['phone'])): ?>
                                                | <i class="fas fa-phone"></i> <?php echo htmlspecialchars($customer['phone']); ?>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="customer-stats">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <strong>Customer ID:</strong><br>
                                            <small><?php echo htmlspecialchars($customer['customer_ref']); ?></small>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>Risk Score:</strong><br>
                                            <span class="risk-indicator <?php echo $risk_class; ?>"></span>
                                            <small><?php echo $risk_text; ?> (<?php echo number_format($customer['risk_score'], 1); ?>%)</small>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>Total Spent:</strong><br>
                                            <small>$<?php echo number_format($customer['total_spent'], 2); ?></small>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>Transactions:</strong><br>
                                            <small><?php echo number_format($customer['total_transactions']); ?></small>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if (!empty($customer['country']) || !empty($customer['city'])): ?>
                                    <div class="text-muted small">
                                        <?php if (!empty($customer['city'])): ?>
                                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($customer['city']); ?>
                                        <?php endif; ?>
                                        <?php if (!empty($customer['country'])): ?>
                                            <?php echo !empty($customer['city']) ? ', ' : ''; ?>
                                            <?php echo htmlspecialchars($customer['country']); ?>
                                        <?php endif; ?>
                                        <?php if ($customer['last_transaction']): ?>
                                            | Last transaction: <?php echo date('M j, Y', strtotime($customer['last_transaction'])); ?>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-md-4 text-end">
                                <div class="d-flex flex-column gap-2">
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewCustomerDetails(<?php echo $customer['id']; ?>)">
                                        <i class="fas fa-eye"></i> View Details
                                    </button>
                                    
                                    <?php if ($customer['verification_status'] !== 'verified'): ?>
                                        <a href="?verify=<?php echo $customer['id']; ?>" class="btn btn-sm btn-outline-success">
                                            <i class="fas fa-check"></i> Verify
                                        </a>
                                    <?php endif; ?>
                                    
                                    <a href="?delete=<?php echo $customer['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this customer?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Add Customer Modal -->
    <div class="modal fade" id="addCustomerModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Customer</h5>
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
                                    <label class="form-label">First Name *</label>
                                    <input type="text" class="form-control" name="first_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Last Name *</label>
                                    <input type="text" class="form-control" name="last_name" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" name="email" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" name="phone">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Country</label>
                                    <select class="form-select" name="country">
                                        <option value="">Select Country</option>
                                        <option value="Nigeria">Nigeria</option>
                                        <option value="Ghana">Ghana</option>
                                        <option value="Kenya">Kenya</option>
                                        <option value="South Africa">South Africa</option>
                                        <option value="Ivory Coast">Ivory Coast</option>
                                        <option value="Senegal">Senegal</option>
                                        <option value="Mali">Mali</option>
                                        <option value="Burkina Faso">Burkina Faso</option>
                                        <option value="Niger">Niger</option>
                                        <option value="Togo">Togo</option>
                                        <option value="Benin">Benin</option>
                                        <option value="Guinea">Guinea</option>
                                        <option value="Sierra Leone">Sierra Leone</option>
                                        <option value="Liberia">Liberia</option>
                                        <option value="Gambia">Gambia</option>
                                        <option value="Cape Verde">Cape Verde</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">City</label>
                                    <input type="text" class="form-control" name="city">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">State/Province</label>
                                    <input type="text" class="form-control" name="state">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Postal Code</label>
                                    <input type="text" class="form-control" name="postal_code">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_customer" class="btn btn-gradient">
                            <i class="fas fa-plus"></i> Add Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Customer Details Modal -->
    <div class="modal fade" id="customerDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Customer Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="customerDetailsContent">
                    <!-- Customer details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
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
        
        // View customer details
        function viewCustomerDetails(customerId) {
            fetch(`customers.php?details=1&id=${customerId}`)
                .then(response => response.json())
                .then(data => {
                    const content = `
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Personal Information</h6>
                                <p><strong>Name:</strong> ${data.first_name} ${data.last_name}</p>
                                <p><strong>Email:</strong> ${data.email}</p>
                                <p><strong>Phone:</strong> ${data.phone || 'Not provided'}</p>
                                <p><strong>Customer ID:</strong> ${data.customer_ref}</p>
                                <p><strong>Verification Status:</strong> ${data.verification_status}</p>
                                <p><strong>Risk Score:</strong> ${data.risk_score}%</p>
                            </div>
                            <div class="col-md-6">
                                <h6>Address Information</h6>
                                <p><strong>Address:</strong> ${data.address || 'Not provided'}</p>
                                <p><strong>City:</strong> ${data.city || 'Not provided'}</p>
                                <p><strong>State:</strong> ${data.state || 'Not provided'}</p>
                                <p><strong>Country:</strong> ${data.country || 'Not provided'}</p>
                                <p><strong>Postal Code:</strong> ${data.postal_code || 'Not provided'}</p>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Transaction Summary</h6>
                                <p><strong>Total Transactions:</strong> ${data.transaction_count || 0}</p>
                                <p><strong>Total Spent:</strong> $${parseFloat(data.total_spent || 0).toFixed(2)}</p>
                                <p><strong>Last Transaction:</strong> ${data.last_transaction ? new Date(data.last_transaction).toLocaleDateString() : 'No transactions yet'}</p>
                            </div>
                            <div class="col-md-6">
                                <h6>Account Information</h6>
                                <p><strong>Customer Since:</strong> ${new Date(data.created_at).toLocaleDateString()}</p>
                                <p><strong>Last Updated:</strong> ${new Date(data.updated_at).toLocaleDateString()}</p>
                            </div>
                        </div>
                    `;
                    
                    document.getElementById('customerDetailsContent').innerHTML = content;
                    new bootstrap.Modal(document.getElementById('customerDetailsModal')).show();
                })
                .catch(error => {
                    console.error('Error loading customer details:', error);
                    alert('Error loading customer details');
                });
        }
        
        // Auto-refresh customer data every 5 minutes
        setInterval(() => {
            console.log('Refreshing customer data...');
            // In production, this would make an AJAX call to refresh data
        }, 300000);
    </script>
</body>
</html>
