<?php
/**
 * Multi-Tenant White-Label Solution
 * Allows businesses to brand and customize the payment gateway
 */

class WhiteLabelManager {
    private $db;
    private $currentTenant;
    private $tenantConfig;
    
    public function __construct($database) {
        $this->db = $database;
        $this->loadTenantConfiguration();
    }
    
    /**
     * Load tenant configuration based on domain/subdomain
     */
    private function loadTenantConfiguration() {
        $domain = $_SERVER['HTTP_HOST'] ?? 'localhost';
        
        // Extract tenant from subdomain or custom domain
        $tenantIdentifier = $this->extractTenantFromDomain($domain);
        
        if ($tenantIdentifier) {
            $this->loadTenantData($tenantIdentifier);
        } else {
            // Load default configuration
            $this->loadDefaultConfiguration();
        }
    }
    
    /**
     * Extract tenant identifier from domain
     */
    private function extractTenantFromDomain($domain) {
        // Check for subdomain pattern (tenant.africacrypto.com)
        if (preg_match('/^([a-zA-Z0-9-]+)\.africacrypto\.com$/', $domain, $matches)) {
            return $matches[1];
        }
        
        // Check for custom domain mapping
        $sql = "SELECT tenant_identifier FROM tenant_domains WHERE domain = :domain AND status = 'active'";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':domain', $domain);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['tenant_identifier'] : null;
    }
    
    /**
     * Load tenant data from database
     */
    private function loadTenantData($tenantIdentifier) {
        $sql = "SELECT * FROM tenants WHERE identifier = :identifier AND status = 'active'";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':identifier', $tenantIdentifier);
        $stmt->execute();
        
        $tenant = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($tenant) {
            $this->currentTenant = $tenant;
            $this->tenantConfig = json_decode($tenant['configuration'], true);
            
            // Set tenant-specific session
            $_SESSION['tenant_id'] = $tenant['id'];
            $_SESSION['tenant_identifier'] = $tenant['identifier'];
        }
    }
    
    /**
     * Load default configuration
     */
    private function loadDefaultConfiguration() {
        $this->currentTenant = [
            'id' => 1,
            'identifier' => 'default',
            'name' => 'Africa Crypto Payment',
            'status' => 'active'
        ];
        
        $this->tenantConfig = $this->getDefaultConfiguration();
    }
    
    /**
     * Get tenant branding configuration
     */
    public function getBrandingConfig() {
        return [
            'company_name' => $this->tenantConfig['branding']['company_name'] ?? 'Africa Crypto Payment',
            'logo_url' => $this->tenantConfig['branding']['logo_url'] ?? '/assets/logo.png',
            'favicon_url' => $this->tenantConfig['branding']['favicon_url'] ?? '/favicon.ico',
            'primary_color' => $this->tenantConfig['branding']['primary_color'] ?? '#6366f1',
            'secondary_color' => $this->tenantConfig['branding']['secondary_color'] ?? '#8b5cf6',
            'accent_color' => $this->tenantConfig['branding']['accent_color'] ?? '#ec4899',
            'font_family' => $this->tenantConfig['branding']['font_family'] ?? 'Inter',
            'custom_css' => $this->tenantConfig['branding']['custom_css'] ?? '',
            'custom_js' => $this->tenantConfig['branding']['custom_js'] ?? '',
            'footer_text' => $this->tenantConfig['branding']['footer_text'] ?? '© 2024 Africa Crypto Payment. All rights reserved.',
            'support_email' => $this->tenantConfig['branding']['support_email'] ?? 'support@africacrypto.com',
            'support_phone' => $this->tenantConfig['branding']['support_phone'] ?? '+234-800-000-0000'
        ];
    }
    
    /**
     * Get tenant payment configuration
     */
    public function getPaymentConfig() {
        return [
            'enabled_methods' => $this->tenantConfig['payments']['enabled_methods'] ?? ['crypto', 'card', 'mobile_money'],
            'crypto_currencies' => $this->tenantConfig['payments']['crypto_currencies'] ?? ['BTC', 'ETH', 'USDT'],
            'fiat_currencies' => $this->tenantConfig['payments']['fiat_currencies'] ?? ['NGN', 'GHS', 'XOF'],
            'transaction_fees' => $this->tenantConfig['payments']['transaction_fees'] ?? [
                'crypto' => 0.01,
                'card' => 0.029,
                'mobile_money' => 0.025
            ],
            'min_amount' => $this->tenantConfig['payments']['min_amount'] ?? 10,
            'max_amount' => $this->tenantConfig['payments']['max_amount'] ?? 100000,
            'auto_settlement' => $this->tenantConfig['payments']['auto_settlement'] ?? true,
            'settlement_frequency' => $this->tenantConfig['payments']['settlement_frequency'] ?? 'daily'
        ];
    }
    
    /**
     * Get tenant security configuration
     */
    public function getSecurityConfig() {
        return [
            'two_factor_auth' => $this->tenantConfig['security']['two_factor_auth'] ?? true,
            'session_timeout' => $this->tenantConfig['security']['session_timeout'] ?? 3600,
            'max_login_attempts' => $this->tenantConfig['security']['max_login_attempts'] ?? 5,
            'password_requirements' => $this->tenantConfig['security']['password_requirements'] ?? [
                'min_length' => 8,
                'require_uppercase' => true,
                'require_lowercase' => true,
                'require_numbers' => true,
                'require_symbols' => true
            ],
            'ip_whitelist' => $this->tenantConfig['security']['ip_whitelist'] ?? [],
            'api_rate_limit' => $this->tenantConfig['security']['api_rate_limit'] ?? 1000
        ];
    }
    
    /**
     * Get tenant notification configuration
     */
    public function getNotificationConfig() {
        return [
            'email_notifications' => $this->tenantConfig['notifications']['email_notifications'] ?? true,
            'sms_notifications' => $this->tenantConfig['notifications']['sms_notifications'] ?? false,
            'webhook_notifications' => $this->tenantConfig['notifications']['webhook_notifications'] ?? false,
            'webhook_url' => $this->tenantConfig['notifications']['webhook_url'] ?? '',
            'notification_events' => $this->tenantConfig['notifications']['notification_events'] ?? [
                'payment_received',
                'payment_failed',
                'refund_processed',
                'subscription_created',
                'subscription_cancelled'
            ],
            'email_templates' => $this->tenantConfig['notifications']['email_templates'] ?? []
        ];
    }
    
    /**
     * Create new tenant
     */
    public function createTenant($tenantData) {
        try {
            // Validate tenant data
            $this->validateTenantData($tenantData);
            
            // Generate unique identifier
            $identifier = $this->generateTenantIdentifier($tenantData['company_name']);
            
            // Create tenant record
            $sql = "INSERT INTO tenants 
                    (identifier, name, company_name, email, phone, configuration, status, created_at) 
                    VALUES (:identifier, :name, :company_name, :email, :phone, :configuration, :status, NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':identifier', $identifier);
            $stmt->bindParam(':name', $tenantData['name']);
            $stmt->bindParam(':company_name', $tenantData['company_name']);
            $stmt->bindParam(':email', $tenantData['email']);
            $stmt->bindParam(':phone', $tenantData['phone']);
            $stmt->bindParam(':configuration', json_encode($this->getDefaultConfiguration()));
            $stmt->bindParam(':status', $tenantData['status'] ?? 'pending');
            
            $stmt->execute();
            
            $tenantId = $this->db->lastInsertId();
            
            // Create default admin user
            $this->createTenantAdmin($tenantId, $tenantData);
            
            // Create tenant database schema
            $this->createTenantSchema($tenantId, $identifier);
            
            // Send welcome email
            $this->sendTenantWelcomeEmail($tenantData);
            
            return [
                'success' => true,
                'tenant_id' => $tenantId,
                'identifier' => $identifier,
                'subdomain' => $identifier . '.africacrypto.com'
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Update tenant configuration
     */
    public function updateTenantConfig($tenantId, $configData) {
        try {
            // Get current configuration
            $currentConfig = $this->getTenantConfiguration($tenantId);
            
            // Merge with new configuration
            $updatedConfig = array_merge_recursive($currentConfig, $configData);
            
            // Update database
            $sql = "UPDATE tenants SET configuration = :configuration, updated_at = NOW() 
                    WHERE id = :tenant_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':configuration', json_encode($updatedConfig));
            $stmt->bindParam(':tenant_id', $tenantId);
            
            $stmt->execute();
            
            // Clear cache
            $this->clearTenantCache($tenantId);
            
            return ['success' => true];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Add custom domain to tenant
     */
    public function addCustomDomain($tenantId, $domain) {
        try {
            // Validate domain
            if (!$this->validateDomain($domain)) {
                throw new Exception('Invalid domain format');
            }
            
            // Check if domain is already used
            if ($this->isDomainUsed($domain)) {
                throw new Exception('Domain is already in use');
            }
            
            // Add domain mapping
            $sql = "INSERT INTO tenant_domains (tenant_id, domain, status, created_at) 
                    VALUES (:tenant_id, :domain, 'pending', NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':tenant_id', $tenantId);
            $stmt->bindParam(':domain', $domain);
            
            $stmt->execute();
            
            // Generate SSL certificate (mock)
            $sslConfig = $this->generateSSLCertificate($domain);
            
            // Update DNS records (mock)
            $this->updateDNSRecords($domain);
            
            return [
                'success' => true,
                'domain' => $domain,
                'ssl_config' => $sslConfig,
                'dns_records' => $this->getDNSRecords($domain)
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Get tenant analytics
     */
    public function getTenantAnalytics($tenantId, $timeframe = '30d') {
        $days = $this->convertTimeframeToDays($timeframe);
        
        $sql = "SELECT 
                    COUNT(DISTINCT u.id) as total_users,
                    COUNT(DISTINCT t.id) as total_transactions,
                    SUM(t.amount) as total_volume,
                    AVG(t.amount) as avg_transaction_amount,
                    COUNT(DISTINCT c.id) as total_customers,
                    COUNT(DISTINCT s.id) as total_subscriptions
                FROM users u
                LEFT JOIN transactions t ON u.id = t.user_id
                LEFT JOIN customers c ON u.id = c.user_id
                LEFT JOIN subscriptions s ON u.id = s.user_id
                WHERE u.tenant_id = :tenant_id 
                AND u.created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':tenant_id', $tenantId);
        $stmt->bindParam(':days', $days);
        $stmt->execute();
        
        $overview = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get daily transaction trends
        $trendsSql = "SELECT DATE(t.created_at) as date, COUNT(*) as transactions, SUM(t.amount) as volume
                      FROM transactions t
                      JOIN users u ON t.user_id = u.id
                      WHERE u.tenant_id = :tenant_id 
                      AND t.created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                      GROUP BY DATE(t.created_at)
                      ORDER BY date";
        
        $stmt = $this->db->prepare($trendsSql);
        $stmt->bindParam(':tenant_id', $tenantId);
        $stmt->bindParam(':days', $days);
        $stmt->execute();
        
        $trends = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'overview' => $overview,
            'trends' => $trends,
            'growth_metrics' => $this->calculateGrowthMetrics($tenantId, $timeframe),
            'revenue_breakdown' => $this->getRevenueBreakdown($tenantId, $timeframe)
        ];
    }
    
    /**
     * Get all tenants (for admin)
     */
    public function getAllTenants($status = null) {
        $sql = "SELECT id, identifier, name, company_name, email, status, created_at 
                FROM tenants";
        
        if ($status) {
            $sql .= " WHERE status = :status";
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        
        if ($status) {
            $stmt->bindParam(':status', $status);
        }
        
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Generate tenant dashboard URL
     */
    public function generateTenantDashboard($tenantId) {
        $tenant = $this->getTenantById($tenantId);
        
        if (!$tenant) {
            return null;
        }
        
        return [
            'dashboard_url' => "https://{$tenant['identifier']}.africacrypto.com/dashboard",
            'api_url' => "https://{$tenant['identifier']}.africacrypto.com/api",
            'webhook_url' => "https://{$tenant['identifier']}.africacrypto.com/webhooks",
            'support_url' => "https://{$tenant['identifier']}.africacrypto.com/support"
        ];
    }
    
    /**
     * Get default configuration
     */
    private function getDefaultConfiguration() {
        return [
            'branding' => [
                'company_name' => 'Africa Crypto Payment',
                'logo_url' => '/assets/logo.png',
                'primary_color' => '#6366f1',
                'secondary_color' => '#8b5cf6',
                'accent_color' => '#ec4899',
                'font_family' => 'Inter',
                'footer_text' => '© 2024 Africa Crypto Payment. All rights reserved.',
                'support_email' => 'support@africacrypto.com'
            ],
            'payments' => [
                'enabled_methods' => ['crypto', 'card', 'mobile_money'],
                'crypto_currencies' => ['BTC', 'ETH', 'USDT'],
                'fiat_currencies' => ['NGN', 'GHS', 'XOF'],
                'transaction_fees' => [
                    'crypto' => 0.01,
                    'card' => 0.029,
                    'mobile_money' => 0.025
                ],
                'min_amount' => 10,
                'max_amount' => 100000
            ],
            'security' => [
                'two_factor_auth' => true,
                'session_timeout' => 3600,
                'max_login_attempts' => 5,
                'password_requirements' => [
                    'min_length' => 8,
                    'require_uppercase' => true,
                    'require_lowercase' => true,
                    'require_numbers' => true,
                    'require_symbols' => true
                ]
            ],
            'notifications' => [
                'email_notifications' => true,
                'sms_notifications' => false,
                'webhook_notifications' => false,
                'notification_events' => [
                    'payment_received',
                    'payment_failed',
                    'refund_processed'
                ]
            ],
            'features' => [
                'subscriptions' => true,
                'invoices' => true,
                'refunds' => true,
                'analytics' => true,
                'api_access' => true,
                'white_label' => true
            ]
        ];
    }
    
    /**
     * Generate tenant identifier
     */
    private function generateTenantIdentifier($companyName) {
        $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $companyName));
        $identifier = $base;
        $counter = 1;
        
        while ($this->isIdentifierUsed($identifier)) {
            $identifier = $base . $counter;
            $counter++;
        }
        
        return $identifier;
    }
    
    /**
     * Check if identifier is used
     */
    private function isIdentifierUsed($identifier) {
        $sql = "SELECT id FROM tenants WHERE identifier = :identifier";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':identifier', $identifier);
        $stmt->execute();
        
        return $stmt->fetch() !== false;
    }
    
    /**
     * Validate tenant data
     */
    private function validateTenantData($data) {
        $required = ['name', 'company_name', 'email', 'phone'];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("Field {$field} is required");
            }
        }
        
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format');
        }
    }
    
    /**
     * Create tenant admin user
     */
    private function createTenantAdmin($tenantId, $tenantData) {
        $password = $this->generateRandomPassword();
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO users 
                (tenant_id, name, email, password, role, status, created_at) 
                VALUES (:tenant_id, :name, :email, :password, 'admin', 'active', NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':tenant_id', $tenantId);
        $stmt->bindParam(':name', $tenantData['name']);
        $stmt->bindParam(':email', $tenantData['email']);
        $stmt->bindParam(':password', $hashedPassword);
        
        $stmt->execute();
        
        return $password;
    }
    
    /**
     * Create tenant database schema
     */
    private function createTenantSchema($tenantId, $identifier) {
        // In production, create separate database or schema for tenant
        // For now, use tenant_id in queries for data isolation
    }
    
    /**
     * Send tenant welcome email
     */
    private function sendTenantWelcomeEmail($tenantData) {
        // Mock email sending
        error_log("Welcome email sent to {$tenantData['email']}");
    }
    
    /**
     * Validate domain
     */
    private function validateDomain($domain) {
        return filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME);
    }
    
    /**
     * Check if domain is used
     */
    private function isDomainUsed($domain) {
        $sql = "SELECT id FROM tenant_domains WHERE domain = :domain AND status = 'active'";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':domain', $domain);
        $stmt->execute();
        
        return $stmt->fetch() !== false;
    }
    
    /**
     * Generate SSL certificate (mock)
     */
    private function generateSSLCertificate($domain) {
        return [
            'certificate' => '-----BEGIN CERTIFICATE-----\nMOCK_CERTIFICATE\n-----END CERTIFICATE-----',
            'private_key' => '-----BEGIN PRIVATE KEY-----\nMOCK_PRIVATE_KEY\n-----END PRIVATE KEY-----',
            'expires_at' => date('Y-m-d', strtotime('+1 year'))
        ];
    }
    
    /**
     * Update DNS records (mock)
     */
    private function updateDNSRecords($domain) {
        // Mock DNS update
        error_log("DNS records updated for {$domain}");
    }
    
    /**
     * Get DNS records
     */
    private function getDNSRecords($domain) {
        return [
            'A' => '192.168.1.1',
            'CNAME' => 'africacrypto.com',
            'TXT' => 'v=spf1 include:_spf.africacrypto.com ~all'
        ];
    }
    
    /**
     * Get tenant configuration
     */
    private function getTenantConfiguration($tenantId) {
        $sql = "SELECT configuration FROM tenants WHERE id = :tenant_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':tenant_id', $tenantId);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? json_decode($result['configuration'], true) : [];
    }
    
    /**
     * Clear tenant cache
     */
    private function clearTenantCache($tenantId) {
        // Clear any cached configuration
    }
    
    /**
     * Convert timeframe to days
     */
    private function convertTimeframeToDays($timeframe) {
        $timeframes = [
            '1d' => 1,
            '7d' => 7,
            '30d' => 30,
            '90d' => 90,
            '1y' => 365
        ];
        
        return $timeframes[$timeframe] ?? 30;
    }
    
    /**
     * Calculate growth metrics
     */
    private function calculateGrowthMetrics($tenantId, $timeframe) {
        // Mock growth metrics calculation
        return [
            'user_growth' => rand(10, 50),
            'transaction_growth' => rand(15, 60),
            'revenue_growth' => rand(20, 70),
            'customer_retention' => rand(70, 95)
        ];
    }
    
    /**
     * Get revenue breakdown
     */
    private function getRevenueBreakdown($tenantId, $timeframe) {
        // Mock revenue breakdown
        return [
            'crypto' => rand(10000, 50000),
            'card' => rand(20000, 80000),
            'mobile_money' => rand(15000, 60000)
        ];
    }
    
    /**
     * Get tenant by ID
     */
    private function getTenantById($tenantId) {
        $sql = "SELECT * FROM tenants WHERE id = :tenant_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':tenant_id', $tenantId);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Generate random password
     */
    private function generateRandomPassword($length = 12) {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        return substr(str_shuffle($chars), 0, $length);
    }
}
?>
