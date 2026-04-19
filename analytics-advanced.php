<?php
session_start();
require_once 'config/database.php';
require_once 'config/translations.php';
require_once 'config/ai_insights.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Initialize AI Insights Engine
$aiEngine = new AIInsightsEngine($db);

// Get AI-powered insights
$aiInsights = $aiEngine->generateMerchantInsights($_SESSION['user_id']);

// Get dashboard data
$dashboardData = getDashboardData($db, $_SESSION['user_id']);

function getDashboardData($db, $userId) {
    // Revenue trends
    $revenueSql = "SELECT DATE(created_at) as date, SUM(amount) as revenue, COUNT(*) as transactions
                   FROM transactions 
                   WHERE user_id = :user_id AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                   GROUP BY DATE(created_at) 
                   ORDER BY date";
    
    $stmt = $db->prepare($revenueSql);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $revenueData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Payment methods breakdown
    $paymentSql = "SELECT payment_method, COUNT(*) as count, SUM(amount) as total
                   FROM transactions 
                   WHERE user_id = :user_id AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                   GROUP BY payment_method";
    
    $stmt = $db->prepare($paymentSql);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $paymentData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Customer analytics
    $customerSql = "SELECT 
                       COUNT(*) as total_customers,
                       COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as new_customers,
                       AVG(total_spent) as avg_customer_value,
                       COUNT(CASE WHEN last_transaction >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as active_customers
                       FROM customers 
                       WHERE user_id = :user_id";
    
    $stmt = $db->prepare($customerSql);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $customerData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Geographic distribution
    $geoSql = "SELECT country, COUNT(*) as count, SUM(amount) as total
               FROM transactions 
               WHERE user_id = :user_id AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
               GROUP BY country 
               ORDER BY total DESC 
               LIMIT 10";
    
    $stmt = $db->prepare($geoSql);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $geoData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'revenue_trends' => $revenueData,
        'payment_methods' => $paymentData,
        'customer_analytics' => $customerData,
        'geographic_distribution' => $geoData
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Analytics - Africa Crypto Payment</title>
    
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
        
        .page-header {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }
        
        .insight-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }
        
        .insight-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .insight-card.success {
            border-left-color: var(--success-color);
        }
        
        .insight-card.warning {
            border-left-color: var(--warning-color);
        }
        
        .insight-card.danger {
            border-left-color: var(--danger-color);
        }
        
        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
        }
        
        .metric-card {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(99, 102, 241, 0.3);
        }
        
        .recommendation-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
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
        .risk-critical { background: #dc2626; }
        
        .confidence-bar {
            height: 8px;
            border-radius: 4px;
            background: #e5e7eb;
            overflow: hidden;
            margin-top: 0.5rem;
        }
        
        .confidence-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--success-color), var(--primary-color));
            transition: width 1s ease;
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
            <a href="analytics-advanced.php" class="sidebar-item active">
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
                    <h2><i class="fas fa-brain"></i> AI-Powered Advanced Analytics</h2>
                    <p class="text-muted mb-0">Machine learning insights and predictive analytics for your business</p>
                </div>
                <div>
                    <button class="btn btn-gradient" onclick="refreshInsights()">
                        <i class="fas fa-sync"></i> Refresh Insights
                    </button>
                </div>
            </div>
        </div>
        
        <!-- AI Insights Overview -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="metric-card">
                    <h6>Predicted Revenue</h6>
                    <h4>$<?php echo number_format($aiInsights['revenue_forecast']['predicted_revenue'], 2); ?></h4>
                    <small>
                        <?php if ($aiInsights['revenue_forecast']['growth_rate'] > 0): ?>
                            <i class="fas fa-arrow-up"></i> <?php echo number_format($aiInsights['revenue_forecast']['growth_rate'] * 100, 1); ?>% growth
                        <?php else: ?>
                            <i class="fas fa-arrow-down"></i> <?php echo number_format(abs($aiInsights['revenue_forecast']['growth_rate']) * 100, 1); ?>% decline
                        <?php endif; ?>
                    </small>
                    <div class="confidence-bar">
                        <div class="confidence-fill" style="width: <?php echo $aiInsights['revenue_forecast']['confidence_score'] * 100; ?>%"></div>
                    </div>
                    <small class="text-white-50">Confidence: <?php echo number_format($aiInsights['revenue_forecast']['confidence_score'] * 100, 1); ?>%</small>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="metric-card" style="background: linear-gradient(135deg, var(--success-color), #059669);">
                    <h6>Customer Lifetime Value</h6>
                    <h4>$<?php echo number_format($aiInsights['customer_behavior']['lifetime_value']['average'], 2); ?></h4>
                    <small>Across <?php echo $dashboardData['customer_analytics']['total_customers']; ?> customers</small>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="metric-card" style="background: linear-gradient(135deg, var(--warning-color), #d97706);">
                    <h6>Fraud Risk Score</h6>
                    <h4><?php echo number_format($aiInsights['fraud_risk_score']['overall_risk_score'], 1); ?>%</h4>
                    <small>
                        <span class="risk-indicator risk-<?php echo $aiInsights['fraud_risk_score']['risk_level']; ?>"></span>
                        <?php echo ucfirst($aiInsights['fraud_risk_score']['risk_level']); ?> risk
                    </small>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="metric-card" style="background: linear-gradient(135deg, var(--accent-color), #db2777);">
                    <h6>Growth Potential</h6>
                    <h4><?php echo ucfirst($aiInsights['growth_potential']['growth_stage']); ?></h4>
                    <small>Score: <?php echo number_format($aiInsights['growth_potential']['growth_score'] * 100, 1); ?>%</small>
                </div>
            </div>
        </div>
        
        <!-- Revenue Forecast Chart -->
        <div class="chart-container">
            <h5>Revenue Forecast vs Actual</h5>
            <canvas id="revenueChart" height="100"></canvas>
        </div>
        
        <!-- AI Recommendations -->
        <div class="row">
            <div class="col-lg-8">
                <div class="insight-card">
                    <h5><i class="fas fa-lightbulb"></i> AI-Powered Recommendations</h5>
                    <div id="recommendationsContainer">
                        <?php
                        $recommendations = $aiEngine->generatePersonalizedRecommendations($_SESSION['user_id'], $aiInsights);
                        foreach ($recommendations as $rec): ?>
                            <div class="recommendation-card mb-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-2"><?php echo htmlspecialchars($rec['title']); ?></h6>
                                        <p class="mb-2"><?php echo htmlspecialchars($rec['description']); ?></p>
                                        <ul class="mb-0">
                                            <?php foreach ($rec['actions'] as $action): ?>
                                                <li><?php echo htmlspecialchars($action); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    <span class="badge bg-white text-dark"><?php echo ucfirst($rec['priority']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <!-- Risk Assessment -->
                <div class="insight-card <?php echo $aiInsights['risk_assessment']['risk_level']; ?>">
                    <h5><i class="fas fa-shield-alt"></i> Risk Assessment</h5>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Overall Risk</span>
                            <span><?php echo number_format($aiInsights['risk_assessment']['overall_risk_score'], 1); ?>%</span>
                        </div>
                        <div class="confidence-bar">
                            <div class="confidence-fill" style="width: <?php echo $aiInsights['risk_assessment']['overall_risk_score']; ?>%"></div>
                        </div>
                    </div>
                    
                    <h6>Risk Factors:</h6>
                    <?php foreach ($aiInsights['risk_assessment']['risk_factors'] as $factor => $score): ?>
                        <div class="mb-2">
                            <small><?php echo ucfirst(str_replace('_', ' ', $factor)); ?></small>
                            <div class="confidence-bar">
                                <div class="confidence-fill" style="width: <?php echo $score; ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Customer Segments -->
                <div class="insight-card">
                    <h5><i class="fas fa-users"></i> Customer Segments</h5>
                    <?php foreach ($aiInsights['customer_behavior']['customer_segments'] as $segment): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span><?php echo htmlspecialchars($segment['name']); ?></span>
                            <span class="badge bg-primary"><?php echo $segment['count']; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Payment Methods Analytics -->
        <div class="row">
            <div class="col-lg-6">
                <div class="chart-container">
                    <h5>Payment Methods Distribution</h5>
                    <canvas id="paymentMethodsChart" height="150"></canvas>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="chart-container">
                    <h5>Geographic Distribution</h5>
                    <canvas id="geoChart" height="150"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Market Opportunities -->
        <div class="insight-card success">
            <h5><i class="fas fa-rocket"></i> Market Opportunities</h5>
            <div class="row">
                <?php foreach ($aiInsights['market_opportunities']['untapped_markets'] as $market): ?>
                    <div class="col-md-4 mb-3">
                        <div class="text-center">
                            <h6><?php echo htmlspecialchars($market['country']); ?></h6>
                            <small>Potential: $<?php echo number_format($market['potential'], 0); ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Fraud Detection Alerts -->
        <?php if (!empty($aiInsights['fraud_risk_score']['monitoring_alerts'])): ?>
            <div class="insight-card danger">
                <h5><i class="fas fa-exclamation-triangle"></i> Fraud Detection Alerts</h5>
                <?php foreach ($aiInsights['fraud_risk_score']['monitoring_alerts'] as $alert): ?>
                    <div class="alert alert-danger alert-sm">
                        <strong><?php echo htmlspecialchars($alert['type']); ?></strong><br>
                        <?php echo htmlspecialchars($alert['description']); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Toggle sidebar for mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('show');
        }
        
        // Revenue Forecast Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($dashboardData['revenue_trends'], 'date')); ?>,
                datasets: [{
                    label: 'Actual Revenue',
                    data: <?php echo json_encode(array_column($dashboardData['revenue_trends'], 'revenue')); ?>,
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    tension: 0.4
                }, {
                    label: 'Predicted Revenue',
                    data: <?php echo json_encode(array_fill(0, count($dashboardData['revenue_trends']), $aiInsights['revenue_forecast']['predicted_revenue'])); ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderDash: [5, 5],
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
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
        const paymentCtx = document.getElementById('paymentMethodsChart').getContext('2d');
        const paymentChart = new Chart(paymentCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($dashboardData['payment_methods'], 'payment_method')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($dashboardData['payment_methods'], 'total')); ?>,
                    backgroundColor: [
                        '#6366f1',
                        '#8b5cf6',
                        '#ec4899',
                        '#10b981',
                        '#f59e0b'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });
        
        // Geographic Chart
        const geoCtx = document.getElementById('geoChart').getContext('2d');
        const geoChart = new Chart(geoCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($dashboardData['geographic_distribution'], 'country')); ?>,
                datasets: [{
                    label: 'Revenue by Country',
                    data: <?php echo json_encode(array_column($dashboardData['geographic_distribution'], 'total')); ?>,
                    backgroundColor: '#6366f1'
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
        
        // Refresh insights
        function refreshInsights() {
            location.reload();
        }
        
        // Auto-refresh every 5 minutes
        setInterval(() => {
            console.log('Auto-refreshing AI insights...');
            // In production, this would make an AJAX call to refresh data
        }, 300000);
    </script>
</body>
</html>
