<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Africa Crypto Payment - Secure Crypto Payment Gateway</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --accent-color: #ec4899;
            --dark-bg: #0f172a;
            --light-bg: #f8fafc;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            overflow-x: hidden;
        }
        
        .navbar {
            background: rgba(15, 23, 42, 0.95) !important;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            background: linear-gradient(45deg, var(--primary-color), var(--accent-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .hero-section {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            display: flex;
            align-items: center;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,112C672,96,768,96,864,112C960,128,1056,160,1152,160C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
        }
        
        .crypto-animation {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }
        
        .floating-crypto {
            position: absolute;
            font-size: 2rem;
            opacity: 0.1;
            animation: float 20s infinite linear;
        }
        
        @keyframes float {
            from {
                transform: translateY(100vh) rotate(0deg);
            }
            to {
                transform: translateY(-100px) rotate(360deg);
            }
        }
        
        .hero-content h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .hero-content p {
            font-size: 1.25rem;
            margin-bottom: 2rem;
            opacity: 0.95;
        }
        
        .btn-gradient {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.3);
            color: white;
        }
        
        .btn-outline-gradient {
            background: transparent;
            color: white;
            padding: 12px 30px;
            border: 2px solid white;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-outline-gradient:hover {
            background: white;
            color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        .feature-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            font-size: 2rem;
            color: white;
        }
        
        .crypto-badges {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            margin: 2rem 0;
        }
        
        .crypto-badge {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            padding: 0.5rem 1rem;
            border-radius: 25px;
            border: 1px solid rgba(255,255,255,0.3);
            font-weight: 600;
        }
        
        .stats-section {
            background: var(--light-bg);
            padding: 5rem 0;
        }
        
        .stat-card {
            text-align: center;
            padding: 2rem;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            background: linear-gradient(45deg, var(--primary-color), var(--accent-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .currency-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .currency-item {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .currency-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .footer {
            background: var(--dark-bg);
            color: white;
            padding: 3rem 0 1rem;
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(99, 102, 241, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(99, 102, 241, 0);
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-coins"></i> Africa Crypto Payment
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#currencies">Currencies</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#pricing">Pricing</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php" class="btn-gradient btn-sm">Get Started</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="crypto-animation">
            <div class="floating-crypto" style="left: 10%; animation-delay: 0s;"> Bitcoin </div>
            <div class="floating-crypto" style="left: 30%; animation-delay: 3s;"> Ethereum </div>
            <div class="floating-crypto" style="left: 50%; animation-delay: 6s;"> USDT </div>
            <div class="floating-crypto" style="left: 70%; animation-delay: 9s;"> BTC </div>
            <div class="floating-crypto" style="left: 90%; animation-delay: 12s;"> ETH </div>
        </div>
        
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6 hero-content" data-aos="fade-right">
                    <h1 class="text-white">Accept Crypto Payments Across Africa</h1>
                    <p class="text-white">
                        The most trusted crypto payment gateway for African businesses. 
                        Accept Bitcoin, Ethereum, and USDT payments with instant settlement 
                        to your local currency.
                    </p>
                    
                    <div class="crypto-badges">
                        <div class="crypto-badge">
                            <i class="fab fa-bitcoin"></i> Bitcoin
                        </div>
                        <div class="crypto-badge">
                            <i class="fab fa-ethereum"></i> Ethereum
                        </div>
                        <div class="crypto-badge">
                            <i class="fas fa-dollar-sign"></i> USDT
                        </div>
                    </div>
                    
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="register.php" class="btn-gradient pulse">
                            <i class="fas fa-rocket"></i> Start Free
                        </a>
                        <a href="#features" class="btn-outline-gradient">
                            <i class="fas fa-play-circle"></i> Learn More
                        </a>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <div class="text-center">
                        <img src="https://via.placeholder.com/500x400/6366f1/ffffff?text=Crypto+Payment+Dashboard" 
                             alt="Crypto Payment Dashboard" 
                             class="img-fluid rounded-3 shadow-lg">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="display-4 fw-bold">Powerful Features</h2>
                <p class="lead text-muted">Everything you need to accept crypto payments</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-link"></i>
                        </div>
                        <h4>Payment Links</h4>
                        <p class="text-muted">Generate payment links instantly and share them with customers via email, social media, or messaging apps.</p>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4>Real-time Analytics</h4>
                        <p class="text-muted">Track your transactions, monitor revenue, and get insights into your payment performance.</p>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4>Secure Payments</h4>
                        <p class="text-muted">Bank-level security with blockchain verification and fraud detection systems.</p>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <h4>Instant Conversion</h4>
                        <p class="text-muted">Automatically convert crypto to your local currency with competitive exchange rates.</p>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="500">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h4>Mobile Optimized</h4>
                        <p class="text-muted">Accept payments anywhere with our mobile-friendly interface and responsive design.</p>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="600">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <h4>Instant Notifications</h4>
                        <p class="text-muted">Get real-time notifications for every payment received via email or webhook.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-3" data-aos="zoom-in">
                    <div class="stat-card">
                        <div class="stat-number" data-count="50000">0</div>
                        <p class="text-muted">Transactions</p>
                    </div>
                </div>
                <div class="col-md-3" data-aos="zoom-in" data-aos-delay="100">
                    <div class="stat-card">
                        <div class="stat-number" data-count="1000">0</div>
                        <p class="text-muted">Merchants</p>
                    </div>
                </div>
                <div class="col-md-3" data-aos="zoom-in" data-aos-delay="200">
                    <div class="stat-card">
                        <div class="stat-number" data-count="15">0</div>
                        <p class="text-muted">Countries</p>
                    </div>
                </div>
                <div class="col-md-3" data-aos="zoom-in" data-aos-delay="300">
                    <div class="stat-card">
                        <div class="stat-number" data-count="99">0</div>
                        <p class="text-muted">% Uptime</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Currencies Section -->
    <section id="currencies" class="py-5">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="display-4 fw-bold">West African Currencies Supported</h2>
                <p class="lead text-muted">Convert crypto to 15+ West African currencies</p>
            </div>
            
            <div class="currency-grid" data-aos="fade-up">
                <div class="currency-item">
                    <h5> Nigeria </h5>
                    <p class="mb-0"> NGN </p>
                    <small> Nigerian Naira </small>
                </div>
                <div class="currency-item">
                    <h5> Ghana </h5>
                    <p class="mb-0"> GHS </p>
                    <small> Ghanaian Cedi </small>
                </div>
                <div class="currency-item">
                    <h5> Senegal </h5>
                    <p class="mb-0"> XOF </p>
                    <small> West African CFA </small>
                </div>
                <div class="currency-item">
                    <h5> Ivory Coast </h5>
                    <p class="mb-0"> XOF </p>
                    <small> West African CFA </small>
                </div>
                <div class="currency-item">
                    <h5> Mali </h5>
                    <p class="mb-0"> XOF </p>
                    <small> West African CFA </small>
                </div>
                <div class="currency-item">
                    <h5> Burkina Faso </h5>
                    <p class="mb-0"> XOF </p>
                    <small> West African CFA </small>
                </div>
                <div class="currency-item">
                    <h5> Niger </h5>
                    <p class="mb-0"> XOF </p>
                    <small> West African CFA </small>
                </div>
                <div class="currency-item">
                    <h5> Togo </h5>
                    <p class="mb-0"> XOF </p>
                    <small> West African CFA </small>
                </div>
                <div class="currency-item">
                    <h5> Benin </h5>
                    <p class="mb-0"> XOF </p>
                    <small> West African CFA </small>
                </div>
                <div class="currency-item">
                    <h5> Guinea </h5>
                    <p class="mb-0"> GNF </p>
                    <small> Guinean Franc </small>
                </div>
                <div class="currency-item">
                    <h5> Sierra Leone </h5>
                    <p class="mb-0"> SLL </p>
                    <small> Sierra Leonean Leone </small>
                </div>
                <div class="currency-item">
                    <h5> Liberia </h5>
                    <p class="mb-0"> LRD </p>
                    <small> Liberian Dollar </small>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5 bg-gradient text-white">
        <div class="container text-center">
            <h2 class="display-4 fw-bold mb-4" data-aos="fade-up">
                Ready to Accept Crypto Payments?
            </h2>
            <p class="lead mb-4" data-aos="fade-up" data-aos-delay="100">
                Join thousands of African businesses using our platform
            </p>
            <a href="register.php" class="btn-gradient btn-lg" data-aos="fade-up" data-aos-delay="200">
                <i class="fas fa-rocket"></i> Get Started Now
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>Africa Crypto Payment</h5>
                    <p class="text-muted">The leading crypto payment gateway for African businesses.</p>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-muted">About Us</a></li>
                        <li><a href="#" class="text-muted">API Documentation</a></li>
                        <li><a href="#" class="text-muted">Support</a></li>
                        <li><a href="#" class="text-muted">Privacy Policy</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Connect</h5>
                    <div class="d-flex gap-3">
                        <a href="#" class="text-muted fs-4"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-muted fs-4"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="text-muted fs-4"><i class="fab fa-linkedin"></i></a>
                        <a href="#" class="text-muted fs-4"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
            <hr class="my-4 bg-secondary">
            <div class="text-center">
                <p class="mb-0">&copy; 2024 Africa Crypto Payment. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true
        });

        // Animated counter
        function animateCounter() {
            const counters = document.querySelectorAll('.stat-number');
            const speed = 200;

            counters.forEach(counter => {
                const animate = () => {
                    const count = +counter.getAttribute('data-count');
                    const data = +counter.innerText;
                    const time = count / speed;

                    if (data < count) {
                        counter.innerText = Math.ceil(data + time);
                        setTimeout(animate, 1);
                    } else {
                        counter.innerText = count.toLocaleString();
                    }
                }
                animate();
            });
        }

        // Trigger counter animation when in view
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounter();
                    observer.unobserve(entry.target);
                }
            });
        });

        document.querySelectorAll('.stat-number').forEach(counter => {
            observer.observe(counter);
        });

        // Smooth scrolling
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

        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.style.background = 'rgba(15, 23, 42, 0.98)';
            } else {
                navbar.style.background = 'rgba(15, 23, 42, 0.95)';
            }
        });
    </script>
</body>
</html>
