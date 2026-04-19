<?php
/**
 * Enhanced Security Configuration for Africa Crypto Payment
 * Comprehensive security measures and protection systems
 */

class SecurityManager {
    private $db;
    private $encryptionKey;
    private $allowedIPs = [];
    private $blockedIPs = [];
    
    public function __construct($database) {
        $this->db = $database;
        $this->encryptionKey = $this->getEncryptionKey();
        $this->loadSecurityConfig();
    }
    
    /**
     * Initialize security headers and protections
     */
    public function initializeSecurity() {
        // Set security headers
        $this->setSecurityHeaders();
        
        // Initialize session security
        $this->secureSession();
        
        // Rate limiting
        $this->rateLimiting();
        
        // CSRF protection
        $this->csrfProtection();
        
        // Input validation
        $this->validateInput();
        
        // XSS protection
        $this->xssProtection();
        
        // SQL injection protection
        $this->sqlInjectionProtection();
    }
    
    /**
     * Set comprehensive security headers
     */
    private function setSecurityHeaders() {
        // Prevent clickjacking
        header("X-Frame-Options: DENY");
        
        // Prevent MIME type sniffing
        header("X-Content-Type-Options: nosniff");
        
        // XSS Protection
        header("X-XSS-Protection: 1; mode=block");
        
        // Content Security Policy
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://www.google.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; connect-src 'self' https://api.coindesk.com; frame-ancestors 'none';");
        
        // Strict Transport Security
        header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
        
        // Referrer Policy
        header("Referrer-Policy: strict-origin-when-cross-origin");
        
        // Permissions Policy
        header("Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=(), usb=(), magnetometer=(), gyroscope=()");
    }
    
    /**
     * Secure session configuration
     */
    private function secureSession() {
        // Set secure session settings
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', 1);
        ini_set('session.use_strict_mode', 1);
        ini_set('session.cookie_samesite', 'Strict');
        
        // Regenerate session ID
        if (!isset($_SESSION['initialized'])) {
            session_regenerate_id(true);
            $_SESSION['initialized'] = true;
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
        }
        
        // Validate session
        $this->validateSession();
    }
    
    /**
     * Validate session integrity
     */
    private function validateSession() {
        if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
            $this->logSecurityEvent('Session hijacking attempt detected', 'high');
            session_destroy();
            $this->redirect('/login.php?error=session_expired');
        }
        
        if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
            $this->logSecurityEvent('Session hijacking attempt - user agent mismatch', 'medium');
            session_destroy();
            $this->redirect('/login.php?error=session_expired');
        }
    }
    
    /**
     * Rate limiting implementation
     */
    private function rateLimiting() {
        $ip = $_SERVER['REMOTE_ADDR'];
        $current_time = time();
        
        // Check if IP is blocked
        if (in_array($ip, $this->blockedIPs)) {
            $this->logSecurityEvent('Blocked IP attempted access', 'high');
            http_response_code(403);
            die('Access denied');
        }
        
        // Rate limiting for API endpoints
        $endpoint = $_SERVER['REQUEST_URI'];
        $key = "rate_limit_{$ip}_{$endpoint}";
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['count' => 0, 'reset_time' => $current_time + 300]; // 5 minutes
        }
        
        $rate_limit_data = $_SESSION[$key];
        
        // Reset if time expired
        if ($current_time > $rate_limit_data['reset_time']) {
            $_SESSION[$key] = ['count' => 1, 'reset_time' => $current_time + 300];
        } else {
            $_SESSION[$key]['count']++;
            
            // Check limits
            $limits = $this->getRateLimits($endpoint);
            if ($_SESSION[$key]['count'] > $limits['requests']) {
                $this->logSecurityEvent('Rate limit exceeded', 'medium');
                http_response_code(429);
                die('Rate limit exceeded');
            }
        }
    }
    
    /**
     * Get rate limits by endpoint
     */
    private function getRateLimits($endpoint) {
        if (strpos($endpoint, '/api/') !== false) {
            return ['requests' => 100, 'window' => 300]; // 100 requests per 5 minutes
        } elseif (strpos($endpoint, 'login') !== false) {
            return ['requests' => 5, 'window' => 300]; // 5 login attempts per 5 minutes
        } elseif (strpos($endpoint, 'register') !== false) {
            return ['requests' => 3, 'window' => 300]; // 3 registration attempts per 5 minutes
        }
        
        return ['requests' => 60, 'window' => 300]; // Default: 60 requests per 5 minutes
    }
    
    /**
     * CSRF protection
     */
    private function csrfProtection() {
        // Generate CSRF token if not exists
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        // Validate CSRF token for POST requests
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            
            if (!$this->validateCSRFToken($token)) {
                $this->logSecurityEvent('CSRF token validation failed', 'high');
                http_response_code(403);
                die('CSRF validation failed');
            }
        }
    }
    
    /**
     * Validate CSRF token
     */
    private function validateCSRFToken($token) {
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Get CSRF token
     */
    public function getCSRFToken() {
        return $_SESSION['csrf_token'] ?? '';
    }
    
    /**
     * Input validation and sanitization
     */
    private function validateInput() {
        // Sanitize all input data
        $_GET = $this->sanitizeInput($_GET);
        $_POST = $this->sanitizeInput($_POST);
        $_REQUEST = $this->sanitizeInput($_REQUEST);
        $_COOKIE = $this->sanitizeInput($_COOKIE);
    }
    
    /**
     * Sanitize input data
     */
    private function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map([$this, 'sanitizeInput'], $data);
        }
        
        // Remove potentially harmful characters
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        
        return $data;
    }
    
    /**
     * XSS protection
     */
    private function xssProtection() {
        // Check for common XSS patterns
        $patterns = [
            '/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/mi',
            '/<iframe\b[^<]*(?:(?!<\/iframe>)<[^<]*)*<\/iframe>/mi',
            '/javascript:/i',
            '/on\w+\s*=/i'
        ];
        
        $input_sources = [$_GET, $_POST, $_REQUEST, $_COOKIE];
        
        foreach ($input_sources as $source) {
            foreach ($source as $key => $value) {
                if (is_string($value)) {
                    foreach ($patterns as $pattern) {
                        if (preg_match($pattern, $value)) {
                            $this->logSecurityEvent('XSS attempt detected in parameter: ' . $key, 'high');
                            http_response_code(400);
                            die('Invalid input detected');
                        }
                    }
                }
            }
        }
    }
    
    /**
     * SQL injection protection
     */
    private function sqlInjectionProtection() {
        $patterns = [
            '/(\b(SELECT|INSERT|UPDATE|DELETE|DROP|CREATE|ALTER|EXEC|UNION|SCRIPT)\b)/i',
            '/(\b(OR|AND)\s+\d+\s*=\s*\d+)/i',
            '/(\'\s*(OR|AND)\s*\'\s*=\s*\'\')/i',
            '/(\-\-|\#|\/\*)/i'
        ];
        
        $input_sources = [$_GET, $_POST, $_REQUEST];
        
        foreach ($input_sources as $source) {
            foreach ($source as $key => $value) {
                if (is_string($value)) {
                    foreach ($patterns as $pattern) {
                        if (preg_match($pattern, $value)) {
                            $this->logSecurityEvent('SQL injection attempt detected in parameter: ' . $key, 'high');
                            http_response_code(400);
                            die('Invalid input detected');
                        }
                    }
                }
            }
        }
    }
    
    /**
     * Password hashing and verification
     */
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }
    
    /**
     * Verify password
     */
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Encrypt sensitive data
     */
    public function encrypt($data) {
        $method = 'AES-256-GCM';
        $iv = random_bytes(16);
        $tag = random_bytes(16);
        
        $encrypted = openssl_encrypt($data, $method, $this->encryptionKey, 0, $iv, $tag);
        
        return base64_encode($iv . $tag . $encrypted);
    }
    
    /**
     * Decrypt sensitive data
     */
    public function decrypt($encryptedData) {
        $method = 'AES-256-GCM';
        $data = base64_decode($encryptedData);
        
        $iv = substr($data, 0, 16);
        $tag = substr($data, 16, 16);
        $encrypted = substr($data, 32);
        
        return openssl_decrypt($encrypted, $method, $this->encryptionKey, 0, $iv, $tag);
    }
    
    /**
     * Generate secure random token
     */
    public function generateSecureToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    /**
     * Validate email format
     */
    public function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) && 
               preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email);
    }
    
    /**
     * Validate phone number (African format)
     */
    public function validatePhone($phone) {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Check if it's a valid African phone number (10-15 digits)
        return preg_match('/^[0-9]{10,15}$/', $phone);
    }
    
    /**
     * Log security events
     */
    private function logSecurityEvent($message, $severity = 'medium') {
        $logFile = __DIR__ . '/../logs/security.log';
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        $endpoint = $_SERVER['REQUEST_URI'] ?? 'unknown';
        
        $logMessage = "[$timestamp] [$severity] IP: $ip | Endpoint: $endpoint | Message: $message | User-Agent: $user_agent\n";
        
        // Create logs directory if it doesn't exist
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
        
        // Send email alert for high severity events
        if ($severity === 'high') {
            $this->sendSecurityAlert($message, $ip, $endpoint);
        }
    }
    
    /**
     * Send security alert
     */
    private function sendSecurityAlert($message, $ip, $endpoint) {
        $to = 'security@africacrypto.com';
        $subject = 'Security Alert - Africa Crypto Payment';
        $body = "A security event has been detected:\n\n";
        $body .= "Message: $message\n";
        $body .= "IP Address: $ip\n";
        $body .= "Endpoint: $endpoint\n";
        $body .= "Time: " . date('Y-m-d H:i:s') . "\n";
        
        // In production, use proper email sending
        error_log("SECURITY ALERT: $body");
    }
    
    /**
     * Get encryption key
     */
    private function getEncryptionKey() {
        $keyFile = __DIR__ . '/../.encryption_key';
        
        if (file_exists($keyFile)) {
            return file_get_contents($keyFile);
        }
        
        // Generate new encryption key
        $key = random_bytes(32);
        file_put_contents($keyFile, $key);
        chmod($keyFile, 0600); // Restrict permissions
        
        return $key;
    }
    
    /**
     * Load security configuration
     */
    private function loadSecurityConfig() {
        // Load allowed and blocked IPs from database or config file
        // For now, using empty arrays - can be extended
        $this->allowedIPs = [];
        $this->blockedIPs = [];
    }
    
    /**
     * Redirect with security headers
     */
    private function redirect($url) {
        header("Location: $url");
        exit();
    }
    
    /**
     * Check if user is authenticated
     */
    public function isAuthenticated() {
        return isset($_SESSION['user_id']) && 
               isset($_SESSION['authenticated']) && 
               $_SESSION['authenticated'] === true;
    }
    
    /**
     * Require authentication
     */
    public function requireAuth() {
        if (!$this->isAuthenticated()) {
            $this->redirect('/login.php?error=auth_required');
        }
    }
    
    /**
     * Check user permissions
     */
    public function hasPermission($permission) {
        if (!$this->isAuthenticated()) {
            return false;
        }
        
        // Check user permissions from database
        $userId = $_SESSION['user_id'];
        
        try {
            $stmt = $this->db->prepare("SELECT permissions FROM users WHERE id = :user_id");
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && $user['permissions']) {
                $permissions = json_decode($user['permissions'], true);
                return in_array($permission, $permissions);
            }
            
        } catch (Exception $e) {
            $this->logSecurityEvent('Permission check failed: ' . $e->getMessage(), 'medium');
        }
        
        return false;
    }
    
    /**
     * Audit logging for sensitive operations
     */
    public function auditLog($action, $details = []) {
        $userId = $_SESSION['user_id'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $timestamp = date('Y-m-d H:i:s');
        
        try {
            $stmt = $this->db->prepare("INSERT INTO audit_logs 
                                       (user_id, action, details, ip_address, created_at) 
                                       VALUES (:user_id, :action, :details, :ip_address, :timestamp)");
            
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':details', json_encode($details));
            $stmt->bindParam(':ip_address', $ip);
            $stmt->bindParam(':timestamp', $timestamp);
            
            $stmt->execute();
            
        } catch (Exception $e) {
            $this->logSecurityEvent('Audit logging failed: ' . $e->getMessage(), 'medium');
        }
    }
    
    /**
     * Check for brute force attempts
     */
    public function checkBruteForce($identifier) {
        $key = "brute_force_{$identifier}";
        $current_time = time();
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['attempts' => 0, 'reset_time' => $current_time + 900]; // 15 minutes
        }
        
        $brute_data = $_SESSION[$key];
        
        // Reset if time expired
        if ($current_time > $brute_data['reset_time']) {
            $_SESSION[$key] = ['attempts' => 1, 'reset_time' => $current_time + 900];
        } else {
            $_SESSION[$key]['attempts']++;
            
            if ($_SESSION[$key]['attempts'] > 5) {
                $this->logSecurityEvent('Brute force attack detected: ' . $identifier, 'high');
                return false;
            }
        }
        
        return true;
    }
}
?>
