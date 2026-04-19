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
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$sql = "SELECT * FROM payment_links WHERE user_id = :user_id";
$params = [':user_id' => $_SESSION['user_id']];

if (!empty($status_filter)) {
    if ($status_filter == 'active') {
        $sql .= " AND is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())";
    } elseif ($status_filter == 'inactive') {
        $sql .= " AND is_active = 0";
    } elseif ($status_filter == 'expired') {
        $sql .= " AND expires_at IS NOT NULL AND expires_at <= NOW()";
    }
}

if (!empty($search)) {
    $sql .= " AND (title LIKE :search OR description LIKE :search)";
    $search_param = '%' . $search . '%';
    $params[':search'] = $search_param;
}

$sql .= " ORDER BY created_at DESC";

// Get payment links
$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$payment_links = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total_links,
    SUM(CASE WHEN is_active = 1 AND (expires_at IS NULL OR expires_at > NOW()) THEN 1 ELSE 0 END) as active_links,
    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_links,
    SUM(CASE WHEN expires_at IS NOT NULL AND expires_at <= NOW() THEN 1 ELSE 0 END) as expired_links
FROM payment_links WHERE user_id = :user_id";

$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->bindParam(':user_id', $_SESSION['user_id']);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Handle link status toggle
if (isset($_GET['toggle']) && isset($_GET['link_id'])) {
    $link_id = $_GET['link_id'];
    
    try {
        $toggle_sql = "UPDATE payment_links SET is_active = NOT is_active WHERE id = :id AND user_id = :user_id";
        $toggle_stmt = $db->prepare($toggle_sql);
        $toggle_stmt->bindParam(':id', $link_id);
        $toggle_stmt->bindParam(':user_id', $_SESSION['user_id']);
        $toggle_stmt->execute();
        
        header('Location: payment-links.php?success=toggle');
        exit();
    } catch(PDOException $exception) {
        $error = 'Error toggling link status';
    }
}

// Handle link deletion
if (isset($_GET['delete']) && isset($_GET['link_id'])) {
    $link_id = $_GET['link_id'];
    
    try {
        $delete_sql = "DELETE FROM payment_links WHERE id = :id AND user_id = :user_id";
        $delete_stmt = $db->prepare($delete_sql);
        $delete_stmt->bindParam(':id', $link_id);
        $delete_stmt->bindParam(':user_id', $_SESSION['user_id']);
        $delete_stmt->execute();
        
        header('Location: payment-links.php?success=delete');
        exit();
    } catch(PDOException $exception) {
        $error = 'Error deleting link';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Links - Africa Crypto Payment</title>
    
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
        
        .link-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .link-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .link-card.active {
            border-left-color: var(--success-color);
        }
        
        .link-card.inactive {
            border-left-color: var(--danger-color);
        }
        
        .link-card.expired {
            border-left-color: var(--warning-color);
        }
        
        .link-url {
            background: #f8fafc;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-family: monospace;
            font-size: 0.875rem;
            word-break: break-all;
            border: 1px solid #e5e7eb;
        }
        
        .crypto-badges {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .crypto-badge {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary-color);
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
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
        
        .badge-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }
        
        .badge-warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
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
            <a href="payment-links.php" class="sidebar-item active">
                <i class="fas fa-link"></i> Payment Links
            </a>
            <a href="transactions.php" class="sidebar-item">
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
                    <h2><i class="fas fa-link"></i> Payment Links</h2>
                    <p class="text-muted mb-0">Manage your crypto payment links</p>
                </div>
                <div>
                    <a href="create-payment-link.php" class="btn btn-gradient">
                        <i class="fas fa-plus"></i> Create New Link
                    </a>
                </div>
            </div>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <?php if ($_GET['success'] == 'toggle'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Link status updated successfully!
                </div>
            <?php elseif ($_GET['success'] == 'delete'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Link deleted successfully!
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
                    <h6>Total Links</h6>
                    <h3><?php echo number_format($stats['total_links']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card success">
                    <h6>Active</h6>
                    <h3><?php echo number_format($stats['active_links']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card danger">
                    <h6>Inactive</h6>
                    <h3><?php echo number_format($stats['inactive_links']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card warning">
                    <h6>Expired</h6>
                    <h3><?php echo number_format($stats['expired_links']); ?></h3>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="filter-card">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by title or description...">
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status">
                        <option value="">All Links</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="expired" <?php echo $status_filter == 'expired' ? 'selected' : ''; ?>>Expired</option>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">&nbsp;</label><br>
                    <button type="submit" class="btn btn-outline-primary w-100">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Payment Links -->
        <div class="link-section">
            <?php if (empty($payment_links)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-link" style="font-size: 4rem; color: #cbd5e1;"></i>
                    <h4 class="mt-3">No payment links yet</h4>
                    <p class="text-muted">Create your first payment link to start accepting crypto payments</p>
                    <a href="create-payment-link.php" class="btn btn-gradient">
                        <i class="fas fa-plus"></i> Create Your First Link
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($payment_links as $link): ?>
                    <?php
                    $status_class = 'active';
                    $status_badge = 'badge-success';
                    $status_text = 'Active';
                    
                    if (!$link['is_active']) {
                        $status_class = 'inactive';
                        $status_badge = 'badge-danger';
                        $status_text = 'Inactive';
                    } elseif ($link['expires_at'] && strtotime($link['expires_at']) <= time()) {
                        $status_class = 'expired';
                        $status_badge = 'badge-warning';
                        $status_text = 'Expired';
                    }
                    
                    $accepted_cryptos = json_decode($link['accepted_cryptos'], true);
                    ?>
                    
                    <div class="link-card <?php echo $status_class; ?>">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-start mb-2">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($link['title']); ?></h5>
                                    <span class="badge <?php echo $status_badge; ?> ms-2"><?php echo $status_text; ?></span>
                                </div>
                                
                                <?php if (!empty($link['description'])): ?>
                                    <p class="text-muted mb-2"><?php echo htmlspecialchars($link['description']); ?></p>
                                <?php endif; ?>
                                
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <div>
                                        <strong><?php echo $link['currency']; ?> <?php echo number_format($link['amount'], 2); ?></strong>
                                    </div>
                                    <div class="crypto-badges">
                                        <?php foreach ($accepted_cryptos as $crypto): ?>
                                            <span class="crypto-badge"><?php echo $crypto; ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <div class="link-url">
                                    <?php echo 'http://' . $_SERVER['HTTP_HOST'] . '/pay/' . $link['link_id']; ?>
                                </div>
                                
                                <div class="mt-2">
                                    <small class="text-muted">
                                        Created: <?php echo date('M j, Y H:i', strtotime($link['created_at'])); ?>
                                        <?php if ($link['expires_at']): ?>
                                            | Expires: <?php echo date('M j, Y H:i', strtotime($link['expires_at'])); ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                            </div>
                            
                            <div class="col-md-4 text-end">
                                <div class="d-flex flex-column gap-2">
                                    <button class="btn btn-sm btn-outline-primary" onclick="copyLink('<?php echo $link['link_id']; ?>')">
                                        <i class="fas fa-copy"></i> Copy Link
                                    </button>
                                    <a href="pay/<?php echo $link['link_id']; ?>" target="_blank" class="btn btn-sm btn-outline-success">
                                        <i class="fas fa-external-link-alt"></i> Test Link
                                    </a>
                                    <a href="?toggle=<?php echo $link['id']; ?>&link_id=<?php echo $link['id']; ?>" class="btn btn-sm btn-outline-warning">
                                        <i class="fas fa-toggle-<?php echo $link['is_active'] ? 'on' : 'off'; ?>"></i> 
                                        <?php echo $link['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </a>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteLink(<?php echo $link['id']; ?>)">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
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
        
        // Copy payment link
        function copyLink(linkId) {
            const url = 'http://' + window.location.host + '/pay/' + linkId;
            navigator.clipboard.writeText(url).then(() => {
                showToast('Payment link copied to clipboard!');
            });
        }
        
        // Delete link
        function deleteLink(linkId) {
            if (confirm('Are you sure you want to delete this payment link? This action cannot be undone.')) {
                window.location.href = '?delete=1&link_id=' + linkId;
            }
        }
        
        // Show toast notification
        function showToast(message) {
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
            
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }
        
        // Auto-refresh for expired links
        setInterval(() => {
            const expiredLinks = document.querySelectorAll('.link-card.expired');
            if (expiredLinks.length > 0) {
                console.log('Found ' + expiredLinks.length + ' expired links');
            }
        }, 60000);
    </script>
</body>
</html>
