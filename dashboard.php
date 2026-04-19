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

// Get user data
$user_sql = "SELECT * FROM users WHERE id = :user_id";
$stmt = $db->prepare($user_sql);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get dashboard statistics
$stats_sql = "SELECT 
    COUNT(DISTINCT pl.id) as total_links,
    COUNT(DISTINCT t.id) as total_transactions,
    COALESCE(SUM(CASE WHEN t.status = 'completed' THEN t.amount ELSE 0 END), 0) as total_revenue,
    COALESCE(SUM(CASE WHEN t.status = 'pending' THEN 1 ELSE 0 END), 0) as pending_payments
FROM users u
LEFT JOIN payment_links pl ON u.id = pl.user_id
LEFT JOIN transactions t ON pl.id = t.payment_link_id
WHERE u.id = :user_id";

$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->bindParam(':user_id', $_SESSION['user_id']);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get recent transactions
$recent_sql = "SELECT t.*, pl.title as payment_title
FROM transactions t
JOIN payment_links pl ON t.payment_link_id = pl.id
WHERE pl.user_id = :user_id
ORDER BY t.created_at DESC
LIMIT 5";

$recent_stmt = $db->prepare($recent_sql);
$recent_stmt->bindParam(':user_id', $_SESSION['user_id']);
$recent_stmt->execute();
$recent_transactions = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent payment links
$links_sql = "SELECT * FROM payment_links 
WHERE user_id = :user_id 
ORDER BY created_at DESC 
LIMIT 5";

$links_stmt = $db->prepare($links_sql);
$links_stmt->bindParam(':user_id', $_SESSION['user_id']);
$links_stmt->execute();
$recent_links = $links_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Africa Crypto Payment</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
        
        .top-nav {
            background: white;
            padding: 1rem 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .stat-card.success {
            border-left-color: var(--success-color);
        }
        
        .stat-card.warning {
            border-left-color: var(--warning-color);
        }
        
        .stat-card.danger {
            border-left-color: var(--danger-color);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 1rem;
        }
        
        .stat-icon.primary {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
        }
        
        .stat-icon.success {
            background: linear-gradient(45deg, var(--success-color), #059669);
        }
        
        .stat-icon.warning {
            background: linear-gradient(45deg, var(--warning-color), #d97706);
        }
        
        .stat-icon.danger {
            background: linear-gradient(45deg, var(--danger-color), #dc2626);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-bg);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #64748b;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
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
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(99, 102, 241, 0.3);
            color: white;
        }
        
        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            height: 400px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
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
            <a href="dashboard.php" class="sidebar-item active">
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
        <!-- Top Navigation -->
        <div class="top-nav">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="mb-0">Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>!</h3>
                    <small class="text-muted">Here's what's happening with your crypto payments today.</small>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-gradient" onclick="window.location.href='create-payment-link.php'">
                        <i class="fas fa-plus"></i> Create Payment Link
                    </button>
                    <div class="d-flex align-items-center gap-2">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                        </div>
                        <div>
                            <div class="fw-bold"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                            <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-link"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_links']); ?></div>
                    <div class="stat-label">Payment Links</div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card success">
                    <div class="stat-icon success">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-number">$<?php echo number_format($stats['total_revenue'], 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card warning">
                    <div class="stat-icon warning">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_transactions']); ?></div>
                    <div class="stat-label">Transactions</div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card danger">
                    <div class="stat-icon danger">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['pending_payments']); ?></div>
                    <div class="stat-label">Pending Payments</div>
                </div>
            </div>
        </div>
        
        <!-- Charts and Tables -->
        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="chart-container">
                    <h5 class="mb-4">Revenue Overview</h5>
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
            
            <div class="col-lg-4 mb-4">
                <div class="chart-container">
                    <h5 class="mb-4">Payment Methods</h5>
                    <canvas id="paymentMethodsChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Recent Transactions -->
        <div class="row">
            <div class="col-lg-6 mb-4">
                <div class="table-container">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5>Recent Transactions</h5>
                        <a href="transactions.php" class="text-decoration-none">View All</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Amount</th>
                                    <th>Crypto</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_transactions)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No transactions yet</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recent_transactions as $transaction): ?>
                                        <tr>
                                            <td>
                                                <small class="text-muted">#<?php echo substr($transaction['transaction_id'], 0, 8); ?></small>
                                            </td>
                                            <td>$<?php echo number_format($transaction['amount'], 2); ?></td>
                                            <td>
                                                <span class="badge badge-primary"><?php echo $transaction['crypto_type']; ?></span>
                                            </td>
                                            <td>
                                                <?php
                                                $status_class = 'badge-warning';
                                                if ($transaction['status'] == 'completed') $status_class = 'badge-success';
                                                elseif ($transaction['status'] == 'failed') $status_class = 'badge-danger';
                                                ?>
                                                <span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($transaction['status']); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6 mb-4">
                <div class="table-container">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5>Recent Payment Links</h5>
                        <a href="payment-links.php" class="text-decoration-none">View All</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_links)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No payment links yet</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recent_links as $link): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($link['title']); ?></td>
                                            <td>$<?php echo number_format($link['amount'], 2); ?></td>
                                            <td>
                                                <span class="badge <?php echo $link['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                                    <?php echo $link['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="copyLink('<?php echo $link['link_id']; ?>')">
                                                    <i class="fas fa-copy"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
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
        
        // Copy payment link
        function copyLink(linkId) {
            const url = window.location.origin + '/pay/' + linkId;
            navigator.clipboard.writeText(url).then(() => {
                alert('Payment link copied to clipboard!');
            });
        }
        
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Revenue',
                    data: [12000, 19000, 15000, 25000, 22000, 30000],
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
        
        // Payment Methods Chart
        const methodsCtx = document.getElementById('paymentMethodsChart').getContext('2d');
        new Chart(methodsCtx, {
            type: 'doughnut',
            data: {
                labels: ['Bitcoin', 'Ethereum', 'USDT'],
                datasets: [{
                    data: [45, 35, 20],
                    backgroundColor: ['#f7931a', '#627eea', '#26a17b'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html>
