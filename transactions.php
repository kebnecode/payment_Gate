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

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$crypto_filter = isset($_GET['crypto']) ? $_GET['crypto'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$sql = "SELECT t.*, pl.title as payment_title, pl.currency as payment_currency 
        FROM transactions t 
        JOIN payment_links pl ON t.payment_link_id = pl.id 
        WHERE pl.user_id = :user_id";

$params = [':user_id' => $_SESSION['user_id']];

if (!empty($status_filter)) {
    $sql .= " AND t.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($crypto_filter)) {
    $sql .= " AND t.crypto_type = :crypto";
    $params[':crypto'] = $crypto_filter;
}

if (!empty($date_from)) {
    $sql .= " AND t.created_at >= :date_from";
    $params[':date_from'] = $date_from . ' 00:00:00';
}

if (!empty($date_to)) {
    $sql .= " AND t.created_at <= :date_to";
    $params[':date_to'] = $date_to . ' 23:59:59';
}

if (!empty($search)) {
    $sql .= " AND (t.transaction_id LIKE :search OR t.customer_email LIKE :search OR t.customer_name LIKE :search OR pl.title LIKE :search)";
    $search_param = '%' . $search . '%';
    $params[':search'] = $search_param;
}

$sql .= " ORDER BY t.created_at DESC";

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Get total count
$count_sql = str_replace("SELECT t.*, pl.title as payment_title, pl.currency as payment_currency", "SELECT COUNT(*)", $sql);
$count_stmt = $db->prepare($count_sql);
foreach ($params as $key => $value) {
    $count_stmt->bindValue($key, $value);
}
$count_stmt->execute();
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $per_page);

// Get transactions
$sql .= " LIMIT :offset, :per_page";
$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get transaction statistics
$stats_sql = "SELECT 
    COUNT(*) as total_transactions,
    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_revenue,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count,
    SUM(fee_amount) as total_fees
FROM transactions t
JOIN payment_links pl ON t.payment_link_id = pl.id
WHERE pl.user_id = :user_id";

$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->bindParam(':user_id', $_SESSION['user_id']);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Export functionality
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="transactions_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Transaction ID', 'Payment Title', 'Customer', 'Amount', 'Currency', 'Crypto', 'Crypto Amount', 'Status', 'Created At']);
    
    foreach ($transactions as $transaction) {
        fputcsv($output, [
            $transaction['transaction_id'],
            $transaction['payment_title'],
            $transaction['customer_name'] . ' (' . $transaction['customer_email'] . ')',
            $transaction['amount'],
            $transaction['payment_currency'],
            $transaction['crypto_type'],
            $transaction['crypto_amount'],
            $transaction['status'],
            $transaction['created_at']
        ]);
    }
    
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - Africa Crypto Payment</title>
    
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
        
        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }
        
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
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
        
        .transaction-row {
            transition: all 0.3s ease;
        }
        
        .transaction-row:hover {
            background: #f8fafc;
        }
        
        .crypto-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.875rem;
            font-weight: 600;
            color: white;
            margin-right: 0.5rem;
        }
        
        .crypto-icon.btc { background: #f7931a; }
        .crypto-icon.eth { background: #627eea; }
        .crypto-icon.usdt { background: #26a17b; }
        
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
            <a href="transactions.php" class="sidebar-item active">
                <i class="fas fa-exchange-alt"></i> Transactions
            </a>
            <a href="wallets.php" class="sidebar-item">
                <i class="fas fa-wallet"></i> Wallets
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
                    <h2><i class="fas fa-exchange-alt"></i> Transactions</h2>
                    <p class="text-muted mb-0">Track and manage all your crypto payment transactions</p>
                </div>
                <div>
                    <a href="?export=csv" class="btn btn-outline-success">
                        <i class="fas fa-download"></i> Export CSV
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card">
                    <h6>Total Transactions</h6>
                    <h3><?php echo number_format($stats['total_transactions']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card success">
                    <h6>Total Revenue</h6>
                    <h3>$<?php echo number_format($stats['total_revenue'], 2); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card warning">
                    <h6>Pending</h6>
                    <h3><?php echo number_format($stats['pending_count']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card danger">
                    <h6>Failed</h6>
                    <h3><?php echo number_format($stats['failed_count']); ?></h3>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="filter-card">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Search</label>
                    <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Transaction ID, Customer...">
                </div>
                
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="failed" <?php echo $status_filter == 'failed' ? 'selected' : ''; ?>>Failed</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label">Crypto</label>
                    <select class="form-select" name="crypto">
                        <option value="">All Crypto</option>
                        <option value="BTC" <?php echo $crypto_filter == 'BTC' ? 'selected' : ''; ?>>Bitcoin</option>
                        <option value="ETH" <?php echo $crypto_filter == 'ETH' ? 'selected' : ''; ?>>Ethereum</option>
                        <option value="USDT" <?php echo $crypto_filter == 'USDT' ? 'selected' : ''; ?>>USDT</option>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label">From Date</label>
                    <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                </div>
                
                <div class="col-md-2">
                    <label class="form-label">To Date</label>
                    <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                </div>
                
                <div class="col-md-1">
                    <label class="form-label">&nbsp;</label><br>
                    <button type="submit" class="btn btn-gradient w-100">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Transactions Table -->
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5>Transaction History</h5>
                <small class="text-muted">Showing <?php echo count($transactions); ?> of <?php echo $total_rows; ?> transactions</small>
            </div>
            
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Transaction ID</th>
                            <th>Payment</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Crypto</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox" style="font-size: 3rem;"></i>
                                    <div class="mt-2">No transactions found</div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $transaction): ?>
                                <tr class="transaction-row">
                                    <td>
                                        <small class="text-muted"><?php echo substr($transaction['transaction_id'], 0, 12); ?>...</small>
                                        <br>
                                        <button class="btn btn-sm btn-link p-0" onclick="copyTransactionId('<?php echo $transaction['transaction_id']; ?>')">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </td>
                                    <td>
                                        <div><?php echo htmlspecialchars($transaction['payment_title']); ?></div>
                                        <small class="text-muted"><?php echo $transaction['payment_currency']; ?></small>
                                    </td>
                                    <td>
                                        <div><?php echo htmlspecialchars($transaction['customer_name']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($transaction['customer_email']); ?></small>
                                    </td>
                                    <td>
                                        <strong>$<?php echo number_format($transaction['amount'], 2); ?></strong>
                                        <?php if ($transaction['fee_amount'] > 0): ?>
                                            <br><small class="text-muted">Fee: $<?php echo number_format($transaction['fee_amount'], 2); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <span class="crypto-icon <?php echo strtolower($transaction['crypto_type']); ?>">
                                                <?php echo $transaction['crypto_type']; ?>
                                            </span>
                                            <div>
                                                <div><?php echo number_format($transaction['crypto_amount'], 8); ?></div>
                                                <small class="text-muted">Rate: <?php echo number_format($transaction['exchange_rate'], 8); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        $status_class = 'badge-warning';
                                        $status_icon = 'fas fa-clock';
                                        if ($transaction['status'] == 'completed') {
                                            $status_class = 'badge-success';
                                            $status_icon = 'fas fa-check-circle';
                                        } elseif ($transaction['status'] == 'confirmed') {
                                            $status_class = 'badge-primary';
                                            $status_icon = 'fas fa-check';
                                        } elseif ($transaction['status'] == 'failed') {
                                            $status_class = 'badge-danger';
                                            $status_icon = 'fas fa-times-circle';
                                        } elseif ($transaction['status'] == 'cancelled') {
                                            $status_class = 'badge-secondary';
                                            $status_icon = 'fas fa-ban';
                                        }
                                        ?>
                                        <span class="badge <?php echo $status_class; ?>">
                                            <i class="<?php echo $status_icon; ?>"></i>
                                            <?php echo ucfirst($transaction['status']); ?>
                                        </span>
                                        <?php if ($transaction['confirmations'] > 0): ?>
                                            <br><small class="text-muted"><?php echo $transaction['confirmations']; ?> confirmations</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><?php echo date('M j, Y', strtotime($transaction['created_at'])); ?></div>
                                        <small class="text-muted"><?php echo date('H:i', strtotime($transaction['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="viewTransaction('<?php echo $transaction['transaction_id']; ?>')">
                                                    <i class="fas fa-eye"></i> View Details
                                                </a></li>
                                                <li><a class="dropdown-item" href="#" onclick="refundTransaction('<?php echo $transaction['transaction_id']; ?>')">
                                                    <i class="fas fa-undo"></i> Refund
                                                </a></li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item text-danger" href="#" onclick="cancelTransaction('<?php echo $transaction['transaction_id']; ?>')">
                                                    <i class="fas fa-ban"></i> Cancel
                                                </a></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Transaction pagination">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($status_filter) ? '&status=' . $status_filter : ''; ?><?php echo !empty($crypto_filter) ? '&crypto=' . $crypto_filter : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . $date_from : ''; ?><?php echo !empty($date_to) ? '&date_to=' . $date_to : ''; ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($status_filter) ? '&status=' . $status_filter : ''; ?><?php echo !empty($crypto_filter) ? '&crypto=' . $crypto_filter : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . $date_from : ''; ?><?php echo !empty($date_to) ? '&date_to=' . $date_to : ''; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($status_filter) ? '&status=' . $status_filter : ''; ?><?php echo !empty($crypto_filter) ? '&crypto=' . $crypto_filter : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . $date_from : ''; ?><?php echo !empty($date_to) ? '&date_to=' . $date_to : ''; ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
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
        
        // Copy transaction ID
        function copyTransactionId(transactionId) {
            navigator.clipboard.writeText(transactionId).then(() => {
                // Show toast notification
                showToast('Transaction ID copied to clipboard!');
            });
        }
        
        // View transaction details
        function viewTransaction(transactionId) {
            // This would open a modal with detailed transaction information
            alert('Viewing transaction: ' + transactionId);
        }
        
        // Refund transaction
        function refundTransaction(transactionId) {
            if (confirm('Are you sure you want to refund this transaction?')) {
                // This would process the refund
                alert('Refunding transaction: ' + transactionId);
            }
        }
        
        // Cancel transaction
        function cancelTransaction(transactionId) {
            if (confirm('Are you sure you want to cancel this transaction?')) {
                // This would cancel the transaction
                alert('Cancelling transaction: ' + transactionId);
            }
        }
        
        // Show toast notification
        function showToast(message) {
            // Create toast element
            const toast = document.createElement('div');
            toast.className = 'position-fixed top-0 end-0 p-3';
            toast.style.zIndex = '9999';
            toast.innerHTML = `
                <div class="toast show" role="alert">
                    <div class="toast-header">
                        <strong class="me-auto">Success</strong>
                        <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
                    </div>
                    <div class="toast-body">
                        ${message}
                    </div>
                </div>
            `;
            
            document.body.appendChild(toast);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }
        
        // Auto-refresh transactions every 30 seconds
        setInterval(() => {
            // This would refresh the table via AJAX
            console.log('Refreshing transactions...');
        }, 30000);
        
        // Real-time updates for pending transactions
        function checkPendingTransactions() {
            // This would check for status updates on pending transactions
            const pendingRows = document.querySelectorAll('.badge-warning');
            if (pendingRows.length > 0) {
                console.log('Checking ' + pendingRows.length + ' pending transactions...');
            }
        }
        
        // Check pending transactions every 10 seconds
        setInterval(checkPendingTransactions, 10000);
    </script>
</body>
</html>
