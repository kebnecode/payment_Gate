<?php
session_start();
require_once 'config/database.php';
require_once 'config/security.php';

// Initialize security
$database = new Database();
$db = $database->getConnection();
$security = new SecurityManager($db);
$security->initializeSecurity();

// Get statistics for landing page
$stats = getLandingPageStats($db);

function getLandingPageStats($db) {
    try {
        // Mock statistics for demonstration
        return [
            'total_transactions' => rand(50000, 100000),
            'total_volume' => '$' . number_format(rand(1000000, 5000000), 0),
            'active_merchants' => rand(1000, 5000),
            'countries_served' => 15,
            'supported_cryptos' => 10,
            'payment_methods' => 5,
            'uptime' => '99.9%',
            'response_time' => '< 100ms'
        ];
    } catch (Exception $e) {
        return [];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Africa Crypto Payment - Revolutionary Payment Gateway for Africa</title>
    <meta name="description" content="Advanced payment gateway supporting cryptocurrency, mobile money, and traditional payments across 15+ African countries. AI-powered fraud detection, real-time analytics, and enterprise-grade security.">
    <meta name="keywords" content="payment gateway, Africa, cryptocurrency, mobile money, fintech, payments, Nigeria, Ghana, Kenya, South Africa">
    <meta name="author" content="Africa Crypto Payment">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://africacrypto.com/">
    <meta property="og:title" content="Africa Crypto Payment - Revolutionary Payment Gateway">
    <meta property="og:description" content="Advanced payment gateway supporting cryptocurrency, mobile money, and traditional payments across Africa">
    <meta property="og:image" content="https://africacrypto.com/assets/og-image.jpg">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="https://africacrypto.com/">
    <meta property="twitter:title" content="Africa Crypto Payment">
    <meta property="twitter:description" content="Advanced payment gateway for Africa">
    <meta property="twitter:image" content="https://africacrypto.com/assets/og-image.jpg">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- AOS Animation -->
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --accent-color: #ec4899;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --dark-color: #1f2937;
            --light-color: #f8fafc;
            --gradient-primary: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            --gradient-secondary: linear-gradient(135deg, #ec4899 0%, #f59e0b 100%);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            line-height: 1.6;
            color: var(--dark-color);
            overflow-x: hidden;
        }
        
        /* Smooth Scrolling */
        html {
            scroll-behavior: smooth;
        }
        
        /* Navigation */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .nav-link {
            font-weight: 500;
            color: var(--dark-color) !important;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .nav-link:hover {
            color: var(--primary-color) !important;
        }
        
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--gradient-primary);
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }
        
        .nav-link:hover::after {
            width: 80%;
        }
        
        /* Hero Section */
        .hero {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,165.3C384,171,480,149,576,138.7C672,128,768,128,864,149.3C960,171,1056,213,1152,213.3C1248,213,1344,171,1392,149.3L1440,128L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
        }
        
        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            color: white;
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }
        
        .hero-subtitle {
            font-size: 1.25rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 2rem;
            max-width: 600px;
        }
        
        .btn-gradient {
            background: var(--gradient-primary);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }
        
        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(99, 102, 241, 0.4);
            color: white;
        }
        
        .btn-outline-gradient {
            background: transparent;
            color: white;
            padding: 12px 30px;
            border: 2px solid white;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .btn-outline-gradient:hover {
            background: white;
            color: var(--primary-color);
        }
        
        /* Features Section */
        .feature-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            height: 100%;
            position: relative;
            overflow: hidden;
        }
        
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .feature-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        /* Stats Section */
        .stats-section {
            background: var(--gradient-primary);
            padding: 4rem 0;
            position: relative;
        }
        
        .stat-card {
            text-align: center;
            color: white;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        /* Payment Methods */
        .payment-method {
            text-align: center;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .payment-method:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .payment-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
        }
        
        .payment-icon.crypto {
            background: linear-gradient(135deg, #f7931a, #ffb84d);
        }
        
        .payment-icon.card {
            background: linear-gradient(135deg, #4267b2, #6b8cce);
        }
        
        .payment-icon.mobile {
            background: linear-gradient(135deg, #10b981, #34d399);
        }
        
        .payment-icon.bank {
            background: linear-gradient(135deg, #8b5cf6, #a78bfa);
        }
        
        .payment-icon.wallet {
            background: linear-gradient(135deg, #ec4899, #f472b6);
        }
        
        /* Countries Section */
        .country-flag {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 1rem;
            display: block;
        }
        
        /* Pricing Section */
        .pricing-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
        }
        
        .pricing-card.featured {
            transform: scale(1.05);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .pricing-card.featured::before {
            content: 'POPULAR';
            position: absolute;
            top: -15px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--gradient-secondary);
            color: white;
            padding: 5px 20px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .pricing-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .pricing-card.featured:hover {
            transform: scale(1.05) translateY(-5px);
        }
        
        .price {
            font-size: 3rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        /* Footer */
        footer {
            background: var(--dark-color);
            color: white;
            padding: 3rem 0 1rem;
        }
        
        .footer-link {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .footer-link:hover {
            color: white;
        }
        
        /* Animations */
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        .float-animation {
            animation: float 6s ease-in-out infinite;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero-subtitle {
                font-size: 1.1rem;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .pricing-card.featured {
                transform: scale(1);
            }
        }
        
        /* Loading Animation */
        .loader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            transition: opacity 0.5s ease;
        }
        
        .loader.hidden {
            opacity: 0;
            pointer-events: none;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Loader -->
    <div class="loader" id="loader">
        <div class="spinner"></div>
    </div>
    
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#home">
                <i class="fas fa-coins"></i> Africa Crypto
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#payment-methods">Payment Methods</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#countries">Countries</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#pricing">Pricing</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php" class="btn-gradient">Get Started</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Hero Section -->
    <section class="hero d-flex align-items-center" id="home">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 hero-content" data-aos="fade-right">
                    <h1 class="hero-title">Revolutionary Payment Gateway for Africa</h1>
                    <p class="hero-subtitle">Accept cryptocurrency, mobile money, and traditional payments across 15+ African countries with AI-powered security and real-time analytics.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="register.php" class="btn-gradient">
                            <i class="fas fa-rocket"></i> Start Free Trial
                        </a>
                        <a href="#features" class="btn-outline-gradient">
                            <i class="fas fa-play-circle"></i> Learn More
                        </a>
                    </div>
                    <div class="mt-4">
                        <small class="text-white-50">
                            <i class="fas fa-shield-alt"></i> Bank-level Security | 
                            <i class="fas fa-bolt"></i> 99.9% Uptime | 
                            <i class="fas fa-award"></i> PCI Compliant
                        </small>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <div class="float-animation">
                        <img src="https://via.placeholder.com/600x400/6366f1/ffffff?text=Payment+Dashboard" 
                             alt="Payment Dashboard" class="img-fluid rounded-4 shadow-lg">
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Stats Section -->
    <section class="stats-section" data-aos="fade-up">
        <div class="container">
            <div class="row">
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-card">
                        <div class="stat-number" data-count="<?php echo $stats['total_transactions']; ?>">0</div>
                        <div class="stat-label">Transactions</div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-card">
                        <div class="stat-number" data-count="<?php echo $stats['active_merchants']; ?>">0</div>
                        <div class="stat-label">Active Merchants</div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['countries_served']; ?>+</div>
                        <div class="stat-label">Countries Served</div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['uptime']; ?></div>
                        <div class="stat-label">Uptime</div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Features Section -->
    <section class="py-5" id="features">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="display-4 fw-bold mb-3">Powerful Features</h2>
                <p class="lead text-muted">Everything you need to grow your business across Africa</p>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-brain"></i>
                        </div>
                        <h4>AI-Powered Analytics</h4>
                        <p class="text-muted">Advanced machine learning for fraud detection, revenue prediction, and customer insights.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-link"></i>
                        </div>
                        <h4>Multi-Payment Methods</h4>
                        <p class="text-muted">Accept crypto, cards, mobile money, and bank transfers through a single integration.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4>Enterprise Security</h4>
                        <p class="text-muted">Bank-level security with zero-knowledge proofs, encryption, and compliance monitoring.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="400">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <h4>Real-Time Processing</h4>
                        <p class="text-muted">Lightning-fast payment processing with WebSocket updates and instant confirmations.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="500">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4>Advanced Dashboard</h4>
                        <p class="text-muted">Comprehensive analytics dashboard with custom reports and business insights.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="600">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-plug"></i>
                        </div>
                        <h4>Plugin Marketplace</h4>
                        <p class="text-muted">Extend functionality with our growing ecosystem of third-party plugins and integrations.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Payment Methods Section -->
    <section class="py-5 bg-light" id="payment-methods">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="display-4 fw-bold mb-3">Comprehensive Payment Solutions</h2>
                <p class="lead text-muted">Support all major payment methods across Africa</p>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-2 col-md-4 col-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="payment-method">
                        <div class="payment-icon crypto">
                            <i class="fab fa-bitcoin"></i>
                        </div>
                        <h5>Cryptocurrency</h5>
                        <p class="small text-muted">BTC, ETH, USDT & 10+ more</p>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-4 col-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="payment-method">
                        <div class="payment-icon card">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <h5>Cards</h5>
                        <p class="small text-muted">Visa, Mastercard, Verve</p>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-4 col-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="payment-method">
                        <div class="payment-icon mobile">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h5>Mobile Money</h5>
                        <p class="small text-muted">MTN, Airtel, Orange</p>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-4 col-6" data-aos="fade-up" data-aos-delay="400">
                    <div class="payment-method">
                        <div class="payment-icon bank">
                            <i class="fas fa-university"></i>
                        </div>
                        <h5>Bank Transfer</h5>
                        <p class="small text-muted">Direct bank integration</p>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-4 col-6" data-aos="fade-up" data-aos-delay="500">
                    <div class="payment-method">
                        <div class="payment-icon wallet">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <h5>Digital Wallets</h5>
                        <p class="small text-muted">Multiple wallet support</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Countries Section -->
    <section class="py-5" id="countries">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="display-4 fw-bold mb-3">Pan-African Coverage</h2>
                <p class="lead text-muted">Serving businesses across 15+ African countries</p>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-2 col-md-4 col-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="text-center">
                        <div class="country-flag">
                            <img src="https://flagcdn.com/w40/ng.png" alt="Nigeria" class="rounded-circle">
                        </div>
                        <h6>Nigeria</h6>
                        <small class="text-muted">NGN</small>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-4 col-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="text-center">
                        <div class="country-flag">
                            <img src="https://flagcdn.com/w40/gh.png" alt="Ghana" class="rounded-circle">
                        </div>
                        <h6>Ghana</h6>
                        <small class="text-muted">GHS</small>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-4 col-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="text-center">
                        <div class="country-flag">
                            <img src="https://flagcdn.com/w40/ke.png" alt="Kenya" class="rounded-circle">
                        </div>
                        <h6>Kenya</h6>
                        <small class="text-muted">KES</small>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-4 col-6" data-aos="fade-up" data-aos-delay="400">
                    <div class="text-center">
                        <div class="country-flag">
                            <img src="https://flagcdn.com/w40/za.png" alt="South Africa" class="rounded-circle">
                        </div>
                        <h6>South Africa</h6>
                        <small class="text-muted">ZAR</small>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-4 col-6" data-aos="fade-up" data-aos-delay="500">
                    <div class="text-center">
                        <div class="country-flag">
                            <img src="https://flagcdn.com/w40/sn.png" alt="Senegal" class="rounded-circle">
                        </div>
                        <h6>Senegal</h6>
                        <small class="text-muted">XOF</small>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-4 col-6" data-aos="fade-up" data-aos-delay="600">
                    <div class="text-center">
                        <div class="country-flag">
                            <img src="https://flagcdn.com/w40/ug.png" alt="Uganda" class="rounded-circle">
                        </div>
                        <h6>Uganda</h6>
                        <small class="text-muted">UGX</small>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-4">
                <p class="text-muted">And 9+ more countries across West, East, and Southern Africa</p>
            </div>
        </div>
    </section>
    
    <!-- Pricing Section -->
    <section class="py-5 bg-light" id="pricing">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="display-4 fw-bold mb-3">Simple, Transparent Pricing</h2>
                <p class="lead text-muted">Choose the perfect plan for your business</p>
            </div>
            
            <div class="row g-4 align-items-center">
                <div class="col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="pricing-card">
                        <h4>Starter</h4>
                        <div class="price">Free</div>
                        <p class="text-muted">Perfect for small businesses</p>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="fas fa-check text-success"></i> Up to 100 transactions/month</li>
                            <li class="mb-2"><i class="fas fa-check text-success"></i> Basic analytics</li>
                            <li class="mb-2"><i class="fas fa-check text-success"></i> Email support</li>
                            <li class="mb-2"><i class="fas fa-check text-success"></i> 2.9% + $0.30 per transaction</li>
                        </ul>
                        <a href="register.php" class="btn btn-outline-primary w-100">Get Started</a>
                    </div>
                </div>
                
                <div class="col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="pricing-card featured">
                        <h4>Professional</h4>
                        <div class="price">$49<span class="text-muted">/mo</span></div>
                        <p class="text-muted">For growing businesses</p>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="fas fa-check text-success"></i> Unlimited transactions</li>
                            <li class="mb-2"><i class="fas fa-check text-success"></i> Advanced analytics dashboard</li>
                            <li class="mb-2"><i class="fas fa-check text-success"></i> Priority support</li>
                            <li class="mb-2"><i class="fas fa-check text-success"></i> 2.5% + $0.25 per transaction</li>
                            <li class="mb-2"><i class="fas fa-check text-success"></i> API access</li>
                            <li class="mb-2"><i class="fas fa-check text-success"></i> Custom branding</li>
                        </ul>
                        <a href="register.php" class="btn-gradient w-100">Start Free Trial</a>
                    </div>
                </div>
                
                <div class="col-lg-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="pricing-card">
                        <h4>Enterprise</h4>
                        <div class="price">Custom</div>
                        <p class="text-muted">For large organizations</p>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="fas fa-check text-success"></i> Everything in Professional</li>
                            <li class="mb-2"><i class="fas fa-check text-success"></i> White-label solution</li>
                            <li class="mb-2"><i class="fas fa-check text-success"></i> Dedicated account manager</li>
                            <li class="mb-2"><i class="fas fa-check text-success"></i> Custom pricing</li>
                            <li class="mb-2"><i class="fas fa-check text-success"></i> SLA guarantee</li>
                            <li class="mb-2"><i class="fas fa-check text-success"></i> On-premise deployment</li>
                        </ul>
                        <a href="#" class="btn btn-outline-primary w-100">Contact Sales</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="py-5" style="background: var(--gradient-primary);">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8" data-aos="fade-right">
                    <h2 class="text-white mb-3">Ready to Transform Your Payment Processing?</h2>
                    <p class="text-white-50 mb-4">Join thousands of businesses across Africa using our revolutionary payment gateway.</p>
                </div>
                <div class="col-lg-4 text-end" data-aos="fade-left">
                    <a href="register.php" class="btn btn-light btn-lg px-4">
                        <i class="fas fa-rocket"></i> Get Started Now
                    </a>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5 class="mb-3">Africa Crypto Payment</h5>
                    <p class="text-muted">Revolutionary payment gateway designed for Africa, supporting cryptocurrency, mobile money, and traditional payments with enterprise-grade security.</p>
                    <div class="d-flex gap-3">
                        <a href="#" class="text-white"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-linkedin"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="mb-3">Product</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#features" class="footer-link">Features</a></li>
                        <li class="mb-2"><a href="#pricing" class="footer-link">Pricing</a></li>
                        <li class="mb-2"><a href="#" class="footer-link">API Documentation</a></li>
                        <li class="mb-2"><a href="#" class="footer-link">Integrations</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="mb-3">Company</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="footer-link">About Us</a></li>
                        <li class="mb-2"><a href="#" class="footer-link">Blog</a></li>
                        <li class="mb-2"><a href="#" class="footer-link">Careers</a></li>
                        <li class="mb-2"><a href="#" class="footer-link">Contact</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="mb-3">Support</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="footer-link">Help Center</a></li>
                        <li class="mb-2"><a href="#" class="footer-link">Status Page</a></li>
                        <li class="mb-2"><a href="#" class="footer-link">Terms of Service</a></li>
                        <li class="mb-2"><a href="#" class="footer-link">Privacy Policy</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="mb-3">Legal</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="footer-link">Compliance</a></li>
                        <li class="mb-2"><a href="#" class="footer-link">Security</a></li>
                        <li class="mb-2"><a href="#" class="footer-link">GDPR</a></li>
                        <li class="mb-2"><a href="#" class="footer-link">AML/KYC</a></li>
                    </ul>
                </div>
            </div>
            
            <hr class="my-4 border-secondary">
            
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="text-muted mb-0">&copy; 2024 Africa Crypto Payment. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="text-muted mb-0">
                        <i class="fas fa-shield-alt"></i> PCI DSS Compliant | 
                        <i class="fas fa-lock"></i> Bank-level Security | 
                        <i class="fas fa-globe"></i> Pan-African Coverage
                    </p>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- AOS Animation JS -->
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100
        });
        
        // Hide loader when page is loaded
        window.addEventListener('load', function() {
            setTimeout(function() {
                document.getElementById('loader').classList.add('hidden');
            }, 500);
        });
        
        // Animated counter for stats
        function animateCounter() {
            const counters = document.querySelectorAll('.stat-number[data-count]');
            
            counters.forEach(counter => {
                const target = parseInt(counter.getAttribute('data-count'));
                const increment = target / 100;
                let current = 0;
                
                const updateCounter = () => {
                    if (current < target) {
                        current += increment;
                        counter.textContent = Math.ceil(current).toLocaleString();
                        requestAnimationFrame(updateCounter);
                    } else {
                        counter.textContent = target.toLocaleString();
                    }
                };
                
                updateCounter();
            });
        }
        
        // Trigger counter animation when stats section is visible
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounter();
                    observer.disconnect();
                }
            });
        });
        
        const statsSection = document.querySelector('.stats-section');
        if (statsSection) {
            observer.observe(statsSection);
        }
        
        // Smooth scroll for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Navbar background on scroll
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.style.background = 'rgba(255, 255, 255, 0.98)';
            } else {
                navbar.style.background = 'rgba(255, 255, 255, 0.95)';
            }
        });
        
        // Form validation for registration/login
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
        
        function validatePhone(phone) {
            const re = /^[0-9]{10,15}$/;
            return re.test(phone.replace(/[^0-9]/g, ''));
        }
        
        // Security: Prevent right-click on sensitive areas
        document.addEventListener('contextmenu', function(e) {
            if (e.target.closest('.hero') || e.target.closest('.pricing-card')) {
                e.preventDefault();
            }
        });
        
        // Performance: Lazy load images
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        img.classList.remove('lazy');
                        imageObserver.unobserve(img);
                    }
                });
            });
            
            document.querySelectorAll('img[data-src]').forEach(img => {
                imageObserver.observe(img);
            });
        }
    </script>
</body>
</html>
