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

// Handle marketplace actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'install_plugin':
            $result = installPlugin($db, $_SESSION['user_id'], $_POST['plugin_id']);
            break;
        case 'uninstall_plugin':
            $result = uninstallPlugin($db, $_SESSION['user_id'], $_POST['plugin_id']);
            break;
        case 'purchase_plugin':
            $result = purchasePlugin($db, $_SESSION['user_id'], $_POST['plugin_id']);
            break;
        case 'submit_plugin':
            $result = submitPlugin($db, $_SESSION['user_id'], $_POST);
            break;
    }
}

// Get marketplace data
$plugins = getMarketplacePlugins($db);
$installedPlugins = getInstalledPlugins($db, $_SESSION['user_id']);
$purchasedPlugins = getPurchasedPlugins($db, $_SESSION['user_id']);

function getMarketplacePlugins($db) {
    $sql = "SELECT p.*, u.name as developer_name, u.email as developer_email,
                   COUNT(pr.id) as review_count, AVG(pr.rating) as average_rating,
                   COUNT(DISTINCT pu.user_id) as purchase_count
            FROM marketplace_plugins p
            LEFT JOIN users u ON p.developer_id = u.id
            LEFT JOIN plugin_reviews pr ON p.id = pr.plugin_id
            LEFT JOIN plugin_purchases pu ON p.id = pu.plugin_id
            WHERE p.status = 'approved'
            GROUP BY p.id
            ORDER BY p.featured DESC, p.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getInstalledPlugins($db, $userId) {
    $sql = "SELECT pi.*, p.name as plugin_name, p.version as current_version,
                   p.description, p.category, p.icon_url
            FROM plugin_installations pi
            JOIN marketplace_plugins p ON pi.plugin_id = p.id
            WHERE pi.user_id = :user_id AND pi.status = 'active'";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPurchasedPlugins($db, $userId) {
    $sql = "SELECT pu.*, p.name as plugin_name, p.price, p.category,
                   pu.purchase_date, pu.license_key
            FROM plugin_purchases pu
            JOIN marketplace_plugins p ON pu.plugin_id = p.id
            WHERE pu.user_id = :user_id";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function installPlugin($db, $userId, $pluginId) {
    try {
        // Check if user has purchased the plugin
        $sql = "SELECT id FROM plugin_purchases 
                WHERE user_id = :user_id AND plugin_id = :plugin_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':plugin_id', $pluginId);
        $stmt->execute();
        
        if (!$stmt->fetch()) {
            return ['success' => false, 'error' => 'You must purchase this plugin first'];
        }
        
        // Check if already installed
        $sql = "SELECT id FROM plugin_installations 
                WHERE user_id = :user_id AND plugin_id = :plugin_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':plugin_id', $pluginId);
        $stmt->execute();
        
        if ($stmt->fetch()) {
            return ['success' => false, 'error' => 'Plugin already installed'];
        }
        
        // Install plugin
        $sql = "INSERT INTO plugin_installations 
                (user_id, plugin_id, status, installed_at) 
                VALUES (:user_id, :plugin_id, 'active', NOW())";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':plugin_id', $pluginId);
        $stmt->execute();
        
        return ['success' => true, 'message' => 'Plugin installed successfully'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function uninstallPlugin($db, $userId, $pluginId) {
    try {
        $sql = "UPDATE plugin_installations 
                SET status = 'uninstalled', uninstalled_at = NOW() 
                WHERE user_id = :user_id AND plugin_id = :plugin_id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':plugin_id', $pluginId);
        $stmt->execute();
        
        return ['success' => true, 'message' => 'Plugin uninstalled successfully'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function purchasePlugin($db, $userId, $pluginId) {
    try {
        // Get plugin details
        $sql = "SELECT price, name FROM marketplace_plugins WHERE id = :plugin_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':plugin_id', $pluginId);
        $stmt->execute();
        
        $plugin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$plugin) {
            return ['success' => false, 'error' => 'Plugin not found'];
        }
        
        // Check if already purchased
        $sql = "SELECT id FROM plugin_purchases 
                WHERE user_id = :user_id AND plugin_id = :plugin_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':plugin_id', $pluginId);
        $stmt->execute();
        
        if ($stmt->fetch()) {
            return ['success' => false, 'error' => 'Plugin already purchased'];
        }
        
        // Process payment (mock)
        $paymentResult = processPluginPayment($userId, $pluginId, $plugin['price']);
        
        if (!$paymentResult['success']) {
            return $paymentResult;
        }
        
        // Record purchase
        $licenseKey = generateLicenseKey();
        
        $sql = "INSERT INTO plugin_purchases 
                (user_id, plugin_id, price, license_key, purchase_date) 
                VALUES (:user_id, :plugin_id, :price, :license_key, NOW())";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':plugin_id', $pluginId);
        $stmt->bindParam(':price', $plugin['price']);
        $stmt->bindParam(':license_key', $licenseKey);
        $stmt->execute();
        
        return ['success' => true, 'message' => 'Plugin purchased successfully', 'license_key' => $licenseKey];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function submitPlugin($db, $userId, $pluginData) {
    try {
        $sql = "INSERT INTO marketplace_plugins 
                (developer_id, name, description, category, price, version, 
                 documentation_url, support_url, icon_url, status, created_at) 
                VALUES (:developer_id, :name, :description, :category, :price, :version, 
                       :documentation_url, :support_url, :icon_url, 'pending', NOW())";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':developer_id', $userId);
        $stmt->bindParam(':name', $pluginData['name']);
        $stmt->bindParam(':description', $pluginData['description']);
        $stmt->bindParam(':category', $pluginData['category']);
        $stmt->bindParam(':price', $pluginData['price']);
        $stmt->bindParam(':version', $pluginData['version']);
        $stmt->bindParam(':documentation_url', $pluginData['documentation_url']);
        $stmt->bindParam(':support_url', $pluginData['support_url']);
        $stmt->bindParam(':icon_url', $pluginData['icon_url']);
        
        $stmt->execute();
        
        return ['success' => true, 'message' => 'Plugin submitted for review'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function processPluginPayment($userId, $pluginId, $amount) {
    // Mock payment processing
    return ['success' => true, 'transaction_id' => uniqid('PAY_')];
}

function generateLicenseKey() {
    return strtoupper(uniqid('LIC_') . '-' . bin2hex(random_bytes(8)));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plugin Marketplace - Africa Crypto Payment</title>
    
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
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f8fafc;
        }
        
        .sidebar {
            background: white;
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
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
            color: #64748b;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .sidebar-item:hover {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }
        
        .sidebar-item.active {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary-color);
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
        
        .plugin-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .plugin-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .plugin-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .plugin-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .badge-free {
            background: #10b981;
            color: white;
        }
        
        .badge-paid {
            background: var(--warning-color);
            color: white;
        }
        
        .badge-featured {
            background: var(--accent-color);
            color: white;
        }
        
        .rating-stars {
            color: #fbbf24;
        }
        
        .category-filter {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 2rem;
        }
        
        .category-btn {
            padding: 0.5rem 1rem;
            border: 2px solid #e5e7eb;
            background: white;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .category-btn:hover,
        .category-btn.active {
            border-color: var(--primary-color);
            background: var(--primary-color);
            color: white;
        }
        
        .installed-plugins {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }
        
        .plugin-status {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 5px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-coins"></i> Africa Crypto</h4>
            <small>Payment Gateway</small>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard.php" class="sidebar-item">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="analytics-advanced.php" class="sidebar-item">
                <i class="fas fa-chart-line"></i> Advanced Analytics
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
            <a href="refunds.php" class="sidebar-item">
                <i class="fas fa-undo"></i> Refunds
            </a>
            <a href="marketplace.php" class="sidebar-item active">
                <i class="fas fa-store"></i> Marketplace
            </a>
            <a href="currency-exchange.php" class="sidebar-item">
                <i class="fas fa-exchange-alt"></i> Exchange Rates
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
                    <h2><i class="fas fa-store"></i> Plugin Marketplace</h2>
                    <p class="text-muted mb-0">Extend your payment gateway with powerful plugins</p>
                </div>
                <div>
                    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#submitPluginModal">
                        <i class="fas fa-plus"></i> Submit Plugin
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Installed Plugins -->
        <div class="installed-plugins">
            <h5><i class="fas fa-plug"></i> Installed Plugins</h5>
            <?php if (empty($installedPlugins)): ?>
                <p class="text-muted">No plugins installed yet. Browse the marketplace below.</p>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($installedPlugins as $plugin): ?>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="d-flex align-items-center p-3 border rounded">
                                <div class="plugin-icon me-3">
                                    <i class="fas fa-puzzle-piece"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($plugin['plugin_name']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars($plugin['category']); ?></small>
                                </div>
                                <div>
                                    <span class="plugin-status status-active">Active</span>
                                    <button class="btn btn-sm btn-outline-danger ms-2" 
                                            onclick="uninstallPlugin(<?php echo $plugin['plugin_id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Category Filter -->
        <div class="category-filter">
            <button class="category-btn active" onclick="filterCategory('all')">All</button>
            <button class="category-btn" onclick="filterCategory('analytics')">Analytics</button>
            <button class="category-btn" onclick="filterCategory('security')">Security</button>
            <button class="category-btn" onclick="filterCategory('integration')">Integration</button>
            <button class="category-btn" onclick="filterCategory('automation')">Automation</button>
            <button class="category-btn" onclick="filterCategory('reporting')">Reporting</button>
            <button class="category-btn" onclick="filterCategory('customization')">Customization</button>
        </div>
        
        <!-- Plugin Grid -->
        <div class="row" id="pluginGrid">
            <?php foreach ($plugins as $plugin): ?>
                <div class="col-lg-4 col-md-6 mb-4 plugin-item" data-category="<?php echo htmlspecialchars($plugin['category']); ?>">
                    <div class="plugin-card">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="plugin-icon">
                                <i class="fas fa-<?php echo getPluginIcon($plugin['category']); ?>"></i>
                            </div>
                            <div>
                                <?php if ($plugin['price'] == 0): ?>
                                    <span class="plugin-badge badge-free">Free</span>
                                <?php else: ?>
                                    <span class="plugin-badge badge-paid">$<?php echo number_format($plugin['price'], 2); ?></span>
                                <?php endif; ?>
                                <?php if ($plugin['featured']): ?>
                                    <span class="plugin-badge badge-featured ms-1">Featured</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <h5><?php echo htmlspecialchars($plugin['name']); ?></h5>
                        <p class="text-muted mb-3"><?php echo htmlspecialchars(substr($plugin['description'], 0, 100)); ?>...</p>
                        
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="rating-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= round($plugin['average_rating']) ? '' : 'far'; ?>"></i>
                                <?php endfor; ?>
                                <small class="text-muted ms-1">(<?php echo $plugin['review_count']; ?>)</small>
                            </div>
                            <small class="text-muted">
                                <i class="fas fa-download"></i> <?php echo $plugin['purchase_count']; ?>
                            </small>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                by <?php echo htmlspecialchars($plugin['developer_name']); ?>
                            </small>
                            <div>
                                <?php if (isPluginInstalled($plugin['id'], $installedPlugins)): ?>
                                    <button class="btn btn-sm btn-success" disabled>
                                        <i class="fas fa-check"></i> Installed
                                    </button>
                                <?php elseif (isPluginPurchased($plugin['id'], $purchasedPlugins)): ?>
                                    <button class="btn btn-sm btn-primary" onclick="installPlugin(<?php echo $plugin['id']; ?>)">
                                        <i class="fas fa-download"></i> Install
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-gradient" onclick="purchasePlugin(<?php echo $plugin['id']; ?>)">
                                        <i class="fas fa-shopping-cart"></i> Purchase
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
    
    <!-- Submit Plugin Modal -->
    <div class="modal fade" id="submitPluginModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Submit Plugin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="submit_plugin">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Plugin Name</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Category</label>
                                <select class="form-control" name="category" required>
                                    <option value="">Select Category</option>
                                    <option value="analytics">Analytics</option>
                                    <option value="security">Security</option>
                                    <option value="integration">Integration</option>
                                    <option value="automation">Automation</option>
                                    <option value="reporting">Reporting</option>
                                    <option value="customization">Customization</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="4" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Price ($)</label>
                                <input type="number" class="form-control" name="price" step="0.01" min="0" value="0">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Version</label>
                                <input type="text" class="form-control" name="version" value="1.0.0" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Icon URL</label>
                                <input type="url" class="form-control" name="icon_url">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Documentation URL</label>
                                <input type="url" class="form-control" name="documentation_url">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Support URL</label>
                                <input type="url" class="form-control" name="support_url">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gradient">Submit for Review</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function filterCategory(category) {
            // Update active button
            document.querySelectorAll('.category-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Filter plugins
            document.querySelectorAll('.plugin-item').forEach(item => {
                if (category === 'all' || item.dataset.category === category) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
        
        function installPlugin(pluginId) {
            if (confirm('Are you sure you want to install this plugin?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="install_plugin">' +
                               '<input type="hidden" name="plugin_id" value="' + pluginId + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function uninstallPlugin(pluginId) {
            if (confirm('Are you sure you want to uninstall this plugin?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="uninstall_plugin">' +
                               '<input type="hidden" name="plugin_id" value="' + pluginId + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function purchasePlugin(pluginId) {
            if (confirm('Are you sure you want to purchase this plugin?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="purchase_plugin">' +
                               '<input type="hidden" name="plugin_id" value="' + pluginId + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Show notifications
        <?php if (isset($result)): ?>
            <?php if ($result['success']): ?>
                showNotification('success', '<?php echo htmlspecialchars($result['message']); ?>');
            <?php else: ?>
                showNotification('error', '<?php echo htmlspecialchars($result['error']); ?>');
            <?php endif; ?>
        <?php endif; ?>
        
        function showNotification(type, message) {
            const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
            const alert = document.createElement('div');
            alert.className = `alert ${alertClass} alert-dismissible fade show position-fixed top-0 end-0 m-3`;
            alert.style.zIndex = '9999';
            alert.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(alert);
            
            setTimeout(() => {
                alert.remove();
            }, 5000);
        }
    </script>
</body>
</html>

<?php
function getPluginIcon($category) {
    $icons = [
        'analytics' => 'chart-line',
        'security' => 'shield-alt',
        'integration' => 'plug',
        'automation' => 'robot',
        'reporting' => 'file-chart-line',
        'customization' => 'palette'
    ];
    
    return $icons[$category] ?? 'puzzle-piece';
}

function isPluginInstalled($pluginId, $installedPlugins) {
    foreach ($installedPlugins as $plugin) {
        if ($plugin['plugin_id'] == $pluginId) {
            return true;
        }
    }
    return false;
}

function isPluginPurchased($pluginId, $purchasedPlugins) {
    foreach ($purchasedPlugins as $plugin) {
        if ($plugin['plugin_id'] == $pluginId) {
            return true;
        }
    }
    return false;
}
?>
