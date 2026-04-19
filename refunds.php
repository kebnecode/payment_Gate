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

// Build query for refunds
$sql = "SELECT r.*, t.transaction_id, t.amount as original_amount, t.currency, 
               t.customer_name, t.customer_email,
               pl.title as payment_title
        FROM refunds r
        JOIN transactions t ON r.transaction_id = t.id
        JOIN payment_links pl ON t.payment_link_id = pl.id
        WHERE r.user_id = :user_id";

$params = [':user_id' => $_SESSION['user_id']];

if (!empty($status_filter)) {
    $sql .= " AND r.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($search)) {
    $sql .= " AND (r.refund_id LIKE :search OR t.transaction_id LIKE :search OR t.customer_email LIKE :search OR t.customer_name LIKE :search)";
    $search_param = '%' . $search . '%';
    $params[':search'] = $search_param;
}

$sql .= " ORDER BY r.created_at DESC";

// Get refunds
$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$refunds = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total_refunds,
    SUM(CASE WHEN status = 'completed' THEN refund_amount ELSE 0 END) as total_refunded,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_refunds,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_refunds,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_refunds
FROM refunds WHERE user_id = :user_id";

$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->bindParam(':user_id', $_SESSION['user_id']);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Handle refund creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_refund'])) {
    $transaction_id = intval($_POST['transaction_id']);
    $refund_amount = floatval($_POST['refund_amount']);
    $reason = trim($_POST['reason']);
    $customer_notification = isset($_POST['customer_notification']);
    
    // Validation
    if (empty($transaction_id) || $refund_amount <= 0 || empty($reason)) {
        $errors[] = 'Transaction ID, refund amount, and reason are required';
    }
    
    // Get transaction details
    if (empty($errors)) {
        $trans_sql = "SELECT * FROM transactions WHERE id = :id AND user_id = :user_id";
        $trans_stmt = $db->prepare($trans_sql);
        $trans_stmt->bindParam(':id', $transaction_id);
        $trans_stmt->bindParam(':user_id', $_SESSION['user_id']);
        $trans_stmt->execute();
        $transaction = $trans_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$transaction) {
            $errors[] = 'Transaction not found';
        } elseif ($transaction['status'] !== 'completed') {
            $errors[] = 'Refunds can only be processed for completed transactions';
        } elseif ($transaction['refund_amount'] > 0) {
            $errors[] = 'Refund has already been processed for this transaction';
        } elseif ($refund_amount > ($transaction['amount'] - $transaction['refund_amount'])) {
            $errors[] = 'Refund amount cannot exceed the original transaction amount';
        }
    }
    
    // Create refund
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Generate refund ID
            $refund_id = 'REF_' . time() . '_' . substr(uniqid(), -6);
            
            $sql = "INSERT INTO refunds 
                    (user_id, transaction_id, refund_id, refund_amount, reason, customer_notification, status) 
                    VALUES 
                    (:user_id, :transaction_id, :refund_id, :refund_amount, :reason, :customer_notification, 'pending')";
            
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->bindParam(':transaction_id', $transaction_id);
            $stmt->bindParam(':refund_id', $refund_id);
            $stmt->bindParam(':refund_amount', $refund_amount);
            $stmt->bindParam(':reason', $reason);
            $stmt->bindParam(':customer_notification', $customer_notification);
            
            if ($stmt->execute()) {
                // Update transaction refund amount
                $update_sql = "UPDATE transactions SET refund_amount = refund_amount + :refund_amount WHERE id = :id";
                $update_stmt = $db->prepare($update_sql);
                $update_stmt->bindParam(':refund_amount', $refund_amount);
                $update_stmt->bindParam(':id', $transaction_id);
                $update_stmt->execute();
                
                $db->commit();
                $success = 'Refund request created successfully!';
                
                // Send notification to customer if requested
                if ($customer_notification) {
                    sendRefundNotification($transaction['customer_email'], $refund_id, $refund_amount, $reason);
                }
                
                header('Location: refunds.php?success=created');
                exit();
            } else {
                $db->rollback();
                $errors[] = 'Failed to create refund request. Please try again.';
            }
        } catch(PDOException $exception) {
            $db->rollback();
            $errors[] = 'Database error: ' . $exception->getMessage();
        }
    }
}

// Handle refund actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $refund_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    try {
        switch ($action) {
            case 'approve':
                $sql = "UPDATE refunds SET status = 'completed', processed_at = NOW() WHERE id = :id AND user_id = :user_id";
                $stmt = $db->prepare($sql);
                $stmt->bindParam(':id', $refund_id);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->execute();
                header('Location: refunds.php?success=approved');
                exit();
                
            case 'reject':
                $sql = "UPDATE refunds SET status = 'rejected', processed_at = NOW() WHERE id = :id AND user_id = :user_id";
                $stmt = $db->prepare($sql);
                $stmt->bindParam(':id', $refund_id);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->execute();
                header('Location: refunds.php?success=rejected');
                exit();
        }
    } catch(PDOException $exception) {
        $error = 'Error updating refund: ' . $exception->getMessage();
    }
}

// Helper function to send refund notification
function sendRefundNotification($email, $refund_id, $amount, $reason) {
    // In production, this would send a real email
    $subject = "Refund Processed - $refund_id";
    $message = "Your refund of $amount has been processed.\n\nReason: $reason\n\nRefund ID: $refund_id";
    
    // Log the notification (in production, use email library)
    error_log("Refund notification sent to $email: $subject\n$message");
}

// Get available transactions for refund
function getAvailableTransactions($db, $user_id) {
    $sql = "SELECT t.id, t.transaction_id, t.amount, t.currency, t.refund_amount, 
                   t.customer_name, t.customer_email, t.created_at,
                   pl.title as payment_title
            FROM transactions t
            JOIN payment_links pl ON t.payment_link_id = pl.id
            WHERE t.user_id = :user_id AND t.status = 'completed' 
            AND (t.refund_amount IS NULL OR t.refund_amount < t.amount)
            ORDER BY t.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$available_transactions = getAvailableTransactions($db, $_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Refunds & Disputes - Africa Crypto Payment</title>
    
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
        
        .refund-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .refund-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .refund-card.pending {
            border-left-color: var(--warning-color);
        }
        
        .refund-card.completed {
            border-left-color: var(--success-color);
        }
        
        .refund-card.rejected {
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
        
        .refund-details {
            background: #f8fafc;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .reason-box {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 8px;
            padding: 0.75rem;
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
            <a href="customers.php" class="sidebar-item">
                <i class="fas fa-users"></i> Customers
            </a>
            <a href="invoices.php" class="sidebar-item">
                <i class="fas fa-file-invoice"></i> Invoices
            </a>
            <a href="refunds.php" class="sidebar-item active">
                <i class="fas fa-undo"></i> Refunds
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
                    <h2><i class="fas fa-undo"></i> Refunds & Disputes</h2>
                    <p class="text-muted mb-0">Manage refund requests and dispute resolutions</p>
                </div>
                <div>
                    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#createRefundModal">
                        <i class="fas fa-plus"></i> Create Refund
                    </button>
                </div>
            </div>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <?php if ($_GET['success'] == 'created'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Refund request created successfully!
                </div>
            <?php elseif ($_GET['success'] == 'approved'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Refund approved successfully!
                </div>
            <?php elseif ($_GET['success'] == 'rejected'): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-times-circle"></i> Refund rejected successfully!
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
                    <h6>Total Refunds</h6>
                    <h3><?php echo number_format($stats['total_refunds']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card success">
                    <h6>Total Refunded</h6>
                    <h3>$<?php echo number_format($stats['total_refunded'], 2); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card warning">
                    <h6>Pending</h6>
                    <h3><?php echo number_format($stats['pending_refunds']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card danger">
                    <h6>Rejected</h6>
                    <h3><?php echo number_format($stats['rejected_refunds']); ?></h3>
                </div>
            </div>
        </div>
        
        <!-- Refunds List -->
        <div class="refund-section">
            <?php if (empty($refunds)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-undo" style="font-size: 4rem; color: #cbd5e1;"></i>
                    <h4 class="mt-3">No refunds yet</h4>
                    <p class="text-muted">No refund requests have been created yet</p>
                    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#createRefundModal">
                        <i class="fas fa-plus"></i> Create First Refund
                    </button>
                </div>
            <?php else: ?>
                <?php foreach ($refunds as $refund): ?>
                    <?php
                    $status_class = $refund['status'];
                    $status_badge = 'badge-primary';
                    $status_text = 'Pending';
                    
                    if ($refund['status'] === 'completed') {
                        $status_class = 'completed';
                        $status_badge = 'badge-success';
                        $status_text = 'Completed';
                    } elseif ($refund['status'] === 'rejected') {
                        $status_class = 'rejected';
                        $status_badge = 'badge-danger';
                        $status_text = 'Rejected';
                    }
                    ?>
                    
                    <div class="refund-card <?php echo $status_class; ?>">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-start mb-2">
                                    <h5 class="mb-0">
                                        Refund Request
                                        <span class="badge <?php echo $status_badge; ?> ms-2"><?php echo $status_text; ?></span>
                                    </h5>
                                    <small class="text-muted ms-3">#<?php echo htmlspecialchars($refund['refund_id']); ?></small>
                                </div>
                                
                                <div class="refund-details">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <strong>Transaction ID:</strong><br>
                                            <small><?php echo htmlspecialchars($refund['transaction_id']); ?></small>
                                        </div>
                                        <div class="col-md-4">
                                            <strong>Original Amount:</strong><br>
                                            <small><?php echo $refund['currency']; ?> <?php echo number_format($refund['original_amount'], 2); ?></small>
                                        </div>
                                        <div class="col-md-4">
                                            <strong>Refund Amount:</strong><br>
                                            <small class="text-danger"><?php echo $refund['currency']; ?> <?php echo number_format($refund['refund_amount'], 2); ?></small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4">
                                        <strong>Customer:</strong><br>
                                        <small><?php echo htmlspecialchars($refund['customer_name']); ?></small><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($refund['customer_email']); ?></small>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Payment:</strong><br>
                                        <small><?php echo htmlspecialchars($refund['payment_title']); ?></small>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Dates:</strong><br>
                                        <small>Created: <?php echo date('M j, Y', strtotime($refund['created_at'])); ?></small><br>
                                        <small class="text-muted">
                                            <?php if ($refund['processed_at']): ?>
                                                Processed: <?php echo date('M j, Y', strtotime($refund['processed_at'])); ?>
                                            <?php else: ?>
                                                Not processed yet
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="reason-box">
                                <strong>Reason:</strong><br>
                                <small><?php echo htmlspecialchars($refund['reason']); ?></small>
                            </div>
                            
                            <?php if ($refund['customer_notification']): ?>
                                <div class="text-muted small">
                                    <i class="fas fa-envelope"></i> Customer was notified
                                </div>
                            <?php endif; ?>
                        </div>
                            
                            <div class="col-md-4 text-end">
                                <div class="d-flex flex-column gap-2">
                                    <?php if ($refund['status'] === 'pending'): ?>
                                        <a href="?action=approve&id=<?php echo $refund['id']; ?>" class="btn btn-sm btn-outline-success">
                                            <i class="fas fa-check"></i> Approve
                                        </a>
                                        <a href="?action=reject&id=<?php echo $refund['id']; ?>" class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-times"></i> Reject
                                        </a>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewRefundDetails(<?php echo $refund['id']; ?>)">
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
    
    <!-- Create Refund Modal -->
    <div class="modal fade" id="createRefundModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create Refund Request</h5>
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
                        
                        <div class="mb-3">
                            <label class="form-label">Select Transaction *</label>
                            <select class="form-select" name="transaction_id" required>
                                <option value="">Choose a transaction to refund</option>
                                <?php foreach ($available_transactions as $transaction): ?>
                                    <option value="<?php echo $transaction['id']; ?>">
                                        <?php echo htmlspecialchars($transaction['transaction_id']); ?> - 
                                        <?php echo htmlspecialchars($transaction['customer_name']); ?> - 
                                        <?php echo $transaction['currency']; ?> <?php echo number_format($transaction['amount'], 2); ?>
                                        <?php if ($transaction['refund_amount'] > 0): ?>
                                            (Already refunded: <?php echo number_format($transaction['refund_amount'], 2); ?>)
                                        <?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Refund Amount *</label>
                                    <input type="number" class="form-control" name="refund_amount" step="0.01" min="0.01" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Customer Notification</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="customer_notification" id="customerNotification" checked>
                                        <label class="form-check-label" for="customerNotification">
                                            Notify customer about this refund
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Refund Reason *</label>
                            <textarea class="form-control" name="reason" rows="3" required placeholder="Please provide a detailed reason for this refund..."></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Note:</strong> Refunds are processed manually. Once created, you can approve or reject the refund request from the refunds page.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_refund" class="btn btn-gradient">
                            <i class="fas fa-plus"></i> Create Refund Request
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
        
        // View refund details
        function viewRefundDetails(refundId) {
            // This would open a detailed view modal
            alert('Viewing details for refund ID: ' + refundId);
        }
        
        // Auto-update refund amount when transaction is selected
        document.querySelector('select[name="transaction_id"]').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const maxAmount = parseFloat(selectedOption.textContent.match(/[\d.]+\s*$/)?.[0] || '0');
            
            if (maxAmount > 0) {
                const amountInput = document.querySelector('input[name="refund_amount"]');
                amountInput.max = maxAmount;
                amountInput.placeholder = `Max: ${maxAmount.toFixed(2)}`;
            }
        });
        
        // Auto-refresh refund data every 5 minutes
        setInterval(() => {
            console.log('Refreshing refund data...');
            // In production, this would make an AJAX call to refresh data
        }, 300000);
    </script>
</body>
</html>
