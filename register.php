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
    
    // Get form data
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $business_name = trim($_POST['business_name']);
    $business_type = $_POST['business_type'];
    $country = $_POST['country'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $errors[] = 'All required fields must be filled';
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $check_email = "SELECT id FROM users WHERE email = :email";
        $stmt = $db->prepare($check_email);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $errors[] = 'Email already exists';
        }
    }
    
    // Register user if no errors
    if (empty($errors)) {
        try {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $sql = "INSERT INTO users (first_name, last_name, email, phone, business_name, business_type, country, password_hash) 
                    VALUES (:first_name, :last_name, :email, :phone, :business_name, :business_type, :country, :password_hash)";
            
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':first_name', $first_name);
            $stmt->bindParam(':last_name', $last_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':business_name', $business_name);
            $stmt->bindParam(':business_type', $business_type);
            $stmt->bindParam(':country', $country);
            $stmt->bindParam(':password_hash', $password_hash);
            
            if ($stmt->execute()) {
                $success = 'Registration successful! Please login to continue.';
                // Redirect to login after 2 seconds
                header('refresh:2;url=login.php');
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        } catch(PDOException $exception) {
            $errors[] = 'Database error: ' . $exception->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Africa Crypto Payment</title>
    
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
        
        .register-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 0;
        }
        
        .register-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 900px;
            width: 100%;
        }
        
        .register-header {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .register-form {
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
        
        .btn-register {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.3);
            color: white;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 1rem;
        }
        
        .password-strength {
            height: 5px;
            border-radius: 3px;
            margin-top: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .strength-weak { background: #ef4444; width: 33%; }
        .strength-medium { background: #f59e0b; width: 66%; }
        .strength-strong { background: #10b981; width: 100%; }
        
        .floating-labels .form-floating label {
            color: #6b7280;
        }
        
        .floating-labels .form-floating label::after {
            background-color: transparent;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <h2><i class="fas fa-coins"></i> Africa Crypto Payment</h2>
                <p class="mb-0">Create your account to start accepting crypto payments</p>
            </div>
            
            <div class="register-form">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="floating-labels">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="first_name" name="first_name" 
                                       value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>" 
                                       required>
                                <label for="first_name">First Name</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="last_name" name="last_name" 
                                       value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>" 
                                       required>
                                <label for="last_name">Last Name</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-floating">
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                               required>
                        <label for="email">Email Address</label>
                    </div>
                    
                    <div class="form-floating">
                        <input type="tel" class="form-control" id="phone" name="phone" 
                               value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        <label for="phone">Phone Number</label>
                    </div>
                    
                    <div class="form-floating">
                        <input type="text" class="form-control" id="business_name" name="business_name" 
                               value="<?php echo isset($_POST['business_name']) ? htmlspecialchars($_POST['business_name']) : ''; ?>">
                        <label for="business_name">Business Name (Optional)</label>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-floating">
                                <select class="form-select" id="business_type" name="business_type" required>
                                    <option value="">Select Business Type</option>
                                    <option value="individual" <?php echo isset($_POST['business_type']) && $_POST['business_type'] == 'individual' ? 'selected' : ''; ?>>Individual</option>
                                    <option value="business" <?php echo isset($_POST['business_type']) && $_POST['business_type'] == 'business' ? 'selected' : ''; ?>>Business</option>
                                    <option value="enterprise" <?php echo isset($_POST['business_type']) && $_POST['business_type'] == 'enterprise' ? 'selected' : ''; ?>>Enterprise</option>
                                </select>
                                <label for="business_type">Business Type</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <select class="form-select" id="country" name="country" required>
                                    <option value="">Select Country</option>
                                    <option value="Nigeria" <?php echo isset($_POST['country']) && $_POST['country'] == 'Nigeria' ? 'selected' : ''; ?>>Nigeria</option>
                                    <option value="Ghana" <?php echo isset($_POST['country']) && $_POST['country'] == 'Ghana' ? 'selected' : ''; ?>>Ghana</option>
                                    <option value="Senegal" <?php echo isset($_POST['country']) && $_POST['country'] == 'Senegal' ? 'selected' : ''; ?>>Senegal</option>
                                    <option value="Ivory Coast" <?php echo isset($_POST['country']) && $_POST['country'] == 'Ivory Coast' ? 'selected' : ''; ?>>Ivory Coast</option>
                                    <option value="Mali" <?php echo isset($_POST['country']) && $_POST['country'] == 'Mali' ? 'selected' : ''; ?>>Mali</option>
                                    <option value="Burkina Faso" <?php echo isset($_POST['country']) && $_POST['country'] == 'Burkina Faso' ? 'selected' : ''; ?>>Burkina Faso</option>
                                    <option value="Niger" <?php echo isset($_POST['country']) && $_POST['country'] == 'Niger' ? 'selected' : ''; ?>>Niger</option>
                                    <option value="Togo" <?php echo isset($_POST['country']) && $_POST['country'] == 'Togo' ? 'selected' : ''; ?>>Togo</option>
                                    <option value="Benin" <?php echo isset($_POST['country']) && $_POST['country'] == 'Benin' ? 'selected' : ''; ?>>Benin</option>
                                    <option value="Guinea" <?php echo isset($_POST['country']) && $_POST['country'] == 'Guinea' ? 'selected' : ''; ?>>Guinea</option>
                                    <option value="Sierra Leone" <?php echo isset($_POST['country']) && $_POST['country'] == 'Sierra Leone' ? 'selected' : ''; ?>>Sierra Leone</option>
                                    <option value="Liberia" <?php echo isset($_POST['country']) && $_POST['country'] == 'Liberia' ? 'selected' : ''; ?>>Liberia</option>
                                    <option value="Gambia" <?php echo isset($_POST['country']) && $_POST['country'] == 'Gambia' ? 'selected' : ''; ?>>Gambia</option>
                                    <option value="Cape Verde" <?php echo isset($_POST['country']) && $_POST['country'] == 'Cape Verde' ? 'selected' : ''; ?>>Cape Verde</option>
                                </select>
                                <label for="country">Country</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-floating">
                        <input type="password" class="form-control" id="password" name="password" required>
                        <label for="password">Password</label>
                        <div class="password-strength" id="passwordStrength"></div>
                    </div>
                    
                    <div class="form-floating">
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        <label for="confirm_password">Confirm Password</label>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-register">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                    
                    <div class="text-center mt-3">
                        <p class="mb-0">Already have an account? <a href="login.php" class="text-decoration-none">Login here</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrength');
            
            let strength = 0;
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            strengthBar.className = 'password-strength';
            if (strength <= 1) {
                strengthBar.classList.add('strength-weak');
            } else if (strength === 2) {
                strengthBar.classList.add('strength-medium');
            } else {
                strengthBar.classList.add('strength-strong');
            }
        });
        
        // Confirm password validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword !== password) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>
