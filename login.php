<?php
session_start();
require_once 'config/database.php';

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    // Validation
    if (empty($email) || empty($password)) {
        $errors[] = 'Email and password are required';
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    // Authenticate user
    if (empty($errors)) {
        try {
            $sql = "SELECT id, email, password_hash, first_name, last_name, business_name, is_active, is_verified 
                    FROM users WHERE email = :email";
            
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() === 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user['is_active'] == 0) {
                    $errors[] = 'Your account has been deactivated. Please contact support.';
                } elseif (!password_verify($password, $user['password_hash'])) {
                    $errors[] = 'Invalid email or password';
                } else {
                    // Password is correct, create session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['business_name'] = $user['business_name'];
                    $_SESSION['is_verified'] = $user['is_verified'];
                    
                    // Create session token for "remember me"
                    if ($remember) {
                        $session_token = bin2hex(random_bytes(32));
                        $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
                        $ip_address = $_SERVER['REMOTE_ADDR'];
                        $user_agent = $_SERVER['HTTP_USER_AGENT'];
                        
                        $session_sql = "INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at) 
                                      VALUES (:user_id, :session_token, :ip_address, :user_agent, :expires_at)";
                        
                        $session_stmt = $db->prepare($session_sql);
                        $session_stmt->bindParam(':user_id', $user['id']);
                        $session_stmt->bindParam(':session_token', $session_token);
                        $session_stmt->bindParam(':ip_address', $ip_address);
                        $session_stmt->bindParam(':user_agent', $user_agent);
                        $session_stmt->bindParam(':expires_at', $expires_at);
                        $session_stmt->execute();
                        
                        setcookie('remember_token', $session_token, time() + (30 * 24 * 60 * 60), '/', '', true, true);
                    }
                    
                    // Log the login
                    $audit_sql = "INSERT INTO audit_log (user_id, action, description, ip_address, user_agent) 
                                 VALUES (:user_id, 'login', 'User logged in', :ip_address, :user_agent)";
                    
                    $audit_stmt = $db->prepare($audit_sql);
                    $audit_stmt->bindParam(':user_id', $user['id']);
                    $audit_stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
                    $audit_stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
                    $audit_stmt->execute();
                    
                    // Redirect to dashboard
                    header('Location: dashboard.php');
                    exit();
                }
            } else {
                $errors[] = 'Invalid email or password';
            }
        } catch(PDOException $exception) {
            $errors[] = 'Database error: ' . $exception->getMessage();
        }
    }
}

// Check for "remember me" cookie
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $session_sql = "SELECT u.id, u.email, u.password_hash, u.first_name, u.last_name, u.business_name, u.is_active, u.is_verified 
                       FROM user_sessions s 
                       JOIN users u ON s.user_id = u.id 
                       WHERE s.session_token = :session_token AND s.expires_at > NOW() AND s.is_active = 1";
        
        $stmt = $db->prepare($session_sql);
        $stmt->bindParam(':session_token', $_COOKIE['remember_token']);
        $stmt->execute();
        
        if ($stmt->rowCount() === 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user['is_active'] == 1) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['business_name'] = $user['business_name'];
                $_SESSION['is_verified'] = $user['is_verified'];
                
                header('Location: dashboard.php');
                exit();
            }
        }
    } catch(PDOException $exception) {
        // Log error but don't show to user
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Africa Crypto Payment</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --accent-color: #ec4899;
            --dark-bg: #0f172a;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 0;
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
        }
        
        .login-header {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .login-form {
            padding: 3rem;
        }
        
        .form-floating {
            margin-bottom: 1.5rem;
        }
        
        .form-control {
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            padding: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(99, 102, 241, 0.25);
        }
        
        .btn-login {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.3);
            color: white;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 1rem;
        }
        
        .social-login {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e5e7eb;
        }
        
        .social-btn {
            border: 2px solid #e5e7eb;
            background: white;
            padding: 10px 20px;
            border-radius: 50px;
            margin: 0 5px;
            transition: all 0.3s ease;
        }
        
        .social-btn:hover {
            background: #f8fafc;
            transform: translateY(-2px);
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6b7280;
            z-index: 10;
        }
        
        .form-floating {
            position: relative;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h2><i class="fas fa-coins"></i> Africa Crypto Payment</h2>
                <p class="mb-0">Welcome back! Login to your account</p>
            </div>
            
            <div class="login-form">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-floating">
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                               required>
                        <label for="email">Email Address</label>
                    </div>
                    
                    <div class="form-floating">
                        <input type="password" class="form-control" id="password" name="password" required>
                        <label for="password">Password</label>
                        <span class="password-toggle" onclick="togglePassword()">
                            <i class="fas fa-eye" id="passwordIcon"></i>
                        </span>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="remember" name="remember">
                            <label class="form-check-label" for="remember">
                                Remember me
                            </label>
                        </div>
                        <a href="forgot-password.php" class="text-decoration-none">Forgot Password?</a>
                    </div>
                    
                    <button type="submit" class="btn btn-login">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>
                
                <div class="text-center mt-3">
                    <p class="mb-0">Don't have an account? <a href="register.php" class="text-decoration-none">Register here</a></p>
                </div>
                
                <div class="social-login">
                    <p class="text-muted mb-3">Or login with</p>
                    <button class="btn social-btn">
                        <i class="fab fa-google"></i> Google
                    </button>
                    <button class="btn social-btn">
                        <i class="fab fa-facebook"></i> Facebook
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const passwordIcon = document.getElementById('passwordIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordIcon.classList.remove('fa-eye');
                passwordIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                passwordIcon.classList.remove('fa-eye-slash');
                passwordIcon.classList.add('fa-eye');
            }
        }
        
        // Auto-focus email field
        document.getElementById('email').focus();
        
        // Add form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            if (!email || !password) {
                e.preventDefault();
                alert('Please fill in all fields');
            }
        });
    </script>
</body>
</html>
