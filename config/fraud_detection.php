<?php
/**
 * Advanced Fraud Detection System
 * Real-time fraud analysis and prevention for African crypto payments
 */

class FraudDetectionSystem {
    private $db;
    private $riskThresholds = [
        'low' => 30,
        'medium' => 60,
        'high' => 80,
        'critical' => 95
    ];
    
    private $blacklistedCountries = [
        'XX', 'ZZ' // Placeholder for high-risk countries
    ];
    
    private $suspiciousIPRanges = [
        '192.168.1.0/24', // Example ranges
        '10.0.0.0/8'
    ];
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Analyze transaction for fraud risk
     */
    public function analyzeTransaction($transactionData) {
        $riskScore = 0;
        $riskFactors = [];
        
        // 1. Amount Analysis (Weight: 25%)
        $amountRisk = $this->analyzeAmount($transactionData['amount'], $transactionData['currency']);
        $riskScore += $amountRisk * 0.25;
        if ($amountRisk > 50) {
            $riskFactors[] = 'high_amount';
        }
        
        // 2. Location Analysis (Weight: 20%)
        $locationRisk = $this->analyzeLocation($transactionData['ip_address'], $transactionData['country']);
        $riskScore += $locationRisk * 0.20;
        if ($locationRisk > 50) {
            $riskFactors[] = 'suspicious_location';
        }
        
        // 3. Velocity Check (Weight: 20%)
        $velocityRisk = $this->analyzeVelocity($transactionData['customer_email'], $transactionData['ip_address']);
        $riskScore += $velocityRisk * 0.20;
        if ($velocityRisk > 50) {
            $riskFactors[] = 'velocity_check';
        }
        
        // 4. Device/Behavior Analysis (Weight: 15%)
        $deviceRisk = $this->analyzeDevice($transactionData['user_agent'], $transactionData['device_fingerprint']);
        $riskScore += $deviceRisk * 0.15;
        
        // 5. Customer History (Weight: 10%)
        $historyRisk = $this->analyzeCustomerHistory($transactionData['customer_email']);
        $riskScore += $historyRisk * 0.10;
        
        // 6. Payment Method Risk (Weight: 10%)
        $paymentRisk = $this->analyzePaymentMethod($transactionData['payment_method']);
        $riskScore += $paymentRisk * 0.10;
        
        // Determine risk level
        $riskLevel = $this->getRiskLevel($riskScore);
        
        // Create fraud alert if high risk
        if ($riskLevel === 'high' || $riskLevel === 'critical') {
            $this->createFraudAlert($transactionData, $riskScore, $riskFactors);
        }
        
        return [
            'risk_score' => round($riskScore, 2),
            'risk_level' => $riskLevel,
            'risk_factors' => $riskFactors,
            'recommendation' => $this->getRecommendation($riskLevel, $riskFactors),
            'should_block' => $riskScore >= $this->riskThresholds['high']
        ];
    }
    
    /**
     * Analyze transaction amount for risk
     */
    private function analyzeAmount($amount, $currency) {
        // Convert to USD for comparison
        $usdAmount = $this->convertToUSD($amount, $currency);
        
        // High amount thresholds (in USD)
        $thresholds = [
            'very_high' => 10000,
            'high' => 5000,
            'medium' => 1000,
            'low' => 100
        ];
        
        if ($usdAmount > $thresholds['very_high']) {
            return 85; // Very high risk
        } elseif ($usdAmount > $thresholds['high']) {
            return 70; // High risk
        } elseif ($usdAmount > $thresholds['medium']) {
            return 40; // Medium risk
        } elseif ($usdAmount > $thresholds['low']) {
            return 20; // Low risk
        }
        
        return 10; // Very low risk
    }
    
    /**
     * Analyze location for risk
     */
    private function analyzeLocation($ipAddress, $country) {
        $risk = 0;
        
        // Check if country is blacklisted
        if (in_array($country, $this->blacklistedCountries)) {
            $risk += 80;
        }
        
        // Check IP against suspicious ranges
        foreach ($this->suspiciousIPRanges as $range) {
            if ($this->ipInRange($ipAddress, $range)) {
                $risk += 60;
                break;
            }
        }
        
        // Check for proxy/VPN usage
        if ($this->isProxyOrVPN($ipAddress)) {
            $risk += 40;
        }
        
        // Check geographic consistency
        $geoInconsistency = $this->checkGeographicInconsistency($ipAddress, $country);
        $risk += $geoInconsistency;
        
        return min($risk, 100);
    }
    
    /**
     * Analyze transaction velocity
     */
    private function analyzeVelocity($customerEmail, $ipAddress) {
        $risk = 0;
        $timeWindow = '1 HOUR';
        
        // Check multiple transactions from same email
        $sql = "SELECT COUNT(*) as count FROM transactions 
                WHERE customer_email = :email AND created_at > DATE_SUB(NOW(), INTERVAL $timeWindow)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':email', $customerEmail);
        $stmt->execute();
        $emailCount = $stmt->fetch()['count'];
        
        if ($emailCount > 10) {
            $risk += 60;
        } elseif ($emailCount > 5) {
            $risk += 30;
        }
        
        // Check multiple transactions from same IP
        $sql = "SELECT COUNT(*) as count FROM transactions 
                WHERE ip_address = :ip AND created_at > DATE_SUB(NOW(), INTERVAL $timeWindow)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':ip', $ipAddress);
        $stmt->execute();
        $ipCount = $stmt->fetch()['count'];
        
        if ($ipCount > 20) {
            $risk += 50;
        } elseif ($ipCount > 10) {
            $risk += 25;
        }
        
        // Check rapid successive transactions
        $sql = "SELECT COUNT(*) as count FROM transactions 
                WHERE customer_email = :email AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':email', $customerEmail);
        $stmt->execute();
        $rapidCount = $stmt->fetch()['count'];
        
        if ($rapidCount > 3) {
            $risk += 40;
        }
        
        return min($risk, 100);
    }
    
    /**
     * Analyze device and user agent
     */
    private function analyzeDevice($userAgent, $deviceFingerprint) {
        $risk = 0;
        
        // Check for suspicious user agents
        $suspiciousAgents = ['bot', 'crawler', 'spider', 'scraper'];
        foreach ($suspiciousAgents as $agent) {
            if (stripos($userAgent, $agent) !== false) {
                $risk += 70;
                break;
            }
        }
        
        // Check for headless browsers
        $headlessIndicators = ['HeadlessChrome', 'PhantomJS', 'Selenium'];
        foreach ($headlessIndicators as $indicator) {
            if (stripos($userAgent, $indicator) !== false) {
                $risk += 80;
                break;
            }
        }
        
        // Check device fingerprint consistency
        if ($deviceFingerprint) {
            $sql = "SELECT COUNT(*) as count FROM transactions 
                    WHERE device_fingerprint = :fingerprint AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':fingerprint', $deviceFingerprint);
            $stmt->execute();
            $fingerprintCount = $stmt->fetch()['count'];
            
            if ($fingerprintCount > 50) {
                $risk += 30; // Possible data center
            }
        }
        
        return min($risk, 100);
    }
    
    /**
     * Analyze customer history
     */
    private function analyzeCustomerHistory($customerEmail) {
        $sql = "SELECT 
                COUNT(*) as total_transactions,
                SUM(amount) as total_spent,
                AVG(amount) as avg_amount,
                MAX(created_at) as last_transaction,
                COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_transactions
                FROM transactions WHERE customer_email = :email";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':email', $customerEmail);
        $stmt->execute();
        $history = $stmt->fetch();
        
        $risk = 0;
        
        // New customer (no history)
        if ($history['total_transactions'] == 0) {
            return 30; // Medium risk for new customers
        }
        
        // High failure rate
        if ($history['total_transactions'] > 0) {
            $failureRate = ($history['failed_transactions'] / $history['total_transactions']) * 100;
            if ($failureRate > 50) {
                $risk += 60;
            } elseif ($failureRate > 25) {
                $risk += 30;
            }
        }
        
        // Unusual spending pattern
        if ($history['avg_amount'] > 0) {
            $sql = "SELECT amount FROM transactions 
                    WHERE customer_email = :email ORDER BY created_at DESC LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':email', $customerEmail);
            $stmt->execute();
            $lastAmount = $stmt->fetch()['amount'];
            
            $deviation = abs($lastAmount - $history['avg_amount']) / $history['avg_amount'];
            if ($deviation > 5) { // More than 5x average
                $risk += 40;
            }
        }
        
        // Account age
        $sql = "SELECT created_at FROM customers WHERE email = :email";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':email', $customerEmail);
        $stmt->execute();
        $customer = $stmt->fetch();
        
        if ($customer) {
            $accountAge = time() - strtotime($customer['created_at']);
            $daysOld = $accountAge / (60 * 60 * 24);
            
            if ($daysOld < 1) {
                $risk += 40; // Very new account
            } elseif ($daysOld < 7) {
                $risk += 20; // New account
            }
        }
        
        return min($risk, 100);
    }
    
    /**
     * Analyze payment method risk
     */
    private function analyzePaymentMethod($paymentMethod) {
        $riskScores = [
            'crypto' => 25,    // Medium risk due to anonymity
            'card' => 15,      // Low risk with verification
            'mobile_money' => 20, // Low-medium risk
            'bank_transfer' => 10, // Low risk
            'ussd' => 30       // Medium risk
        ];
        
        return $riskScores[$paymentMethod] ?? 25;
    }
    
    /**
     * Create fraud alert
     */
    private function createFraudAlert($transactionData, $riskScore, $riskFactors) {
        $alertType = $this->determineAlertType($riskFactors);
        $description = $this->generateAlertDescription($riskScore, $riskFactors);
        
        $sql = "INSERT INTO fraud_alerts 
                (user_id, transaction_id, customer_id, alert_type, risk_score, description, 
                 ip_address, user_agent, device_fingerprint, status) 
                VALUES 
                (:user_id, :transaction_id, :customer_id, :alert_type, :risk_score, :description, 
                 :ip_address, :user_agent, :device_fingerprint, 'pending')";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', $transactionData['user_id']);
        $stmt->bindParam(':transaction_id', $transactionData['transaction_id']);
        $stmt->bindParam(':customer_id', $transactionData['customer_id']);
        $stmt->bindParam(':alert_type', $alertType);
        $stmt->bindParam(':risk_score', $riskScore);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':ip_address', $transactionData['ip_address']);
        $stmt->bindParam(':user_agent', $transactionData['user_agent']);
        $stmt->bindParam(':device_fingerprint', $transactionData['device_fingerprint']);
        
        $stmt->execute();
        
        // Send notification to admin
        $this->notifyFraudTeam($transactionData, $riskScore, $description);
    }
    
    /**
     * Determine alert type based on risk factors
     */
    private function determineAlertType($riskFactors) {
        if (in_array('high_amount', $riskFactors)) {
            return 'high_amount';
        } elseif (in_array('suspicious_location', $riskFactors)) {
            return 'suspicious_location';
        } elseif (in_array('velocity_check', $riskFactors)) {
            return 'velocity_check';
        } elseif (in_array('blacklisted_card', $riskFactors)) {
            return 'blacklisted_card';
        } elseif (in_array('multiple_attempts', $riskFactors)) {
            return 'multiple_attempts';
        }
        
        return 'suspicious_activity';
    }
    
    /**
     * Generate alert description
     */
    private function generateAlertDescription($riskScore, $riskFactors) {
        $descriptions = [];
        
        if (in_array('high_amount', $riskFactors)) {
            $descriptions[] = 'High transaction amount detected';
        }
        
        if (in_array('suspicious_location', $riskFactors)) {
            $descriptions[] = 'Suspicious geographic location or IP address';
        }
        
        if (in_array('velocity_check', $riskFactors)) {
            $descriptions[] = 'Unusual transaction velocity pattern';
        }
        
        if (in_array('multiple_attempts', $riskFactors)) {
            $descriptions[] = 'Multiple failed payment attempts';
        }
        
        return implode('; ', $descriptions) . ". Risk Score: {$riskScore}%";
    }
    
    /**
     * Get risk level based on score
     */
    private function getRiskLevel($score) {
        if ($score >= $this->riskThresholds['critical']) {
            return 'critical';
        } elseif ($score >= $this->riskThresholds['high']) {
            return 'high';
        } elseif ($score >= $this->riskThresholds['medium']) {
            return 'medium';
        }
        
        return 'low';
    }
    
    /**
     * Get recommendation based on risk level
     */
    private function getRecommendation($riskLevel, $riskFactors) {
        $recommendations = [
            'low' => 'Transaction appears safe. Proceed normally.',
            'medium' => 'Transaction requires monitoring. Consider additional verification.',
            'high' => 'High risk detected. Manual review recommended before approval.',
            'critical' => 'Critical risk. Transaction should be blocked immediately.'
        ];
        
        $baseRecommendation = $recommendations[$riskLevel];
        
        // Add specific recommendations based on factors
        if (in_array('high_amount', $riskFactors)) {
            $baseRecommendation .= ' Consider ID verification for large amounts.';
        }
        
        if (in_array('suspicious_location', $riskFactors)) {
            $baseRecommendation .= ' Verify customer location and identity.';
        }
        
        return $baseRecommendation;
    }
    
    /**
     * Notify fraud team
     */
    private function notifyFraudTeam($transactionData, $riskScore, $description) {
        // In production, this would send email/SMS/push notification
        $message = "High Risk Transaction Alert\n";
        $message .= "Transaction ID: {$transactionData['transaction_id']}\n";
        $message .= "Risk Score: {$riskScore}%\n";
        $message .= "Description: {$description}\n";
        $message .= "Customer: {$transactionData['customer_email']}\n";
        $message .= "Amount: {$transactionData['amount']} {$transactionData['currency']}\n";
        
        // Log notification
        error_log("Fraud Alert: " . $message);
    }
    
    /**
     * Check if IP is in range
     */
    private function ipInRange($ip, $range) {
        if (strpos($range, '/') === false) {
            return $ip === $range;
        }
        
        list($range_ip, $netmask) = explode('/', $range);
        $range_decimal = ip2long($range_ip);
        $ip_decimal = ip2long($ip);
        $wildcard_decimal = pow(2, (32 - $netmask)) - 1;
        $netmask_decimal = ~$wildcard_decimal;
        
        return ($ip_decimal & $netmask_decimal) === ($range_decimal & $netmask_decimal);
    }
    
    /**
     * Check if IP is proxy/VPN
     */
    private function isProxyOrVPN($ip) {
        // In production, use a real proxy detection service
        $proxyPorts = [8080, 3128, 1080, 80];
        
        // Simple check for common proxy ports (not reliable in production)
        foreach ($proxyPorts as $port) {
            if (@fsockopen($ip, $port, $errno, $errstr, 1)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Check geographic inconsistency
     */
    private function checkGeographicInconsistency($ip, $country) {
        // In production, use a real IP geolocation service
        // This is a simplified version
        
        $geoData = $this->getGeoData($ip);
        if ($geoData && $geoData['country'] !== $country) {
            return 40; // Inconsistent location
        }
        
        return 0;
    }
    
    /**
     * Get geolocation data for IP
     */
    private function getGeoData($ip) {
        // Mock implementation - in production use MaxMind or similar
        $geoData = [
            '197.210.0.1' => ['country' => 'NG', 'city' => 'Lagos'],
            '41.217.0.1' => ['country' => 'GH', 'city' => 'Accra'],
            '154.72.0.1' => ['country' => 'KE', 'city' => 'Nairobi']
        ];
        
        return $geoData[$ip] ?? null;
    }
    
    /**
     * Convert currency to USD
     */
    private function convertToUSD($amount, $currency) {
        $rates = [
            'USD' => 1,
            'NGN' => 0.0024,
            'GHS' => 0.16,
            'KES' => 0.0087,
            'ZAR' => 0.064,
            'XOF' => 0.0017,
            'EUR' => 1.08,
            'GBP' => 1.27
        ];
        
        return $amount * ($rates[$currency] ?? 1);
    }
    
    /**
     * Update fraud rules
     */
    public function updateFraudRules($rules) {
        // Update risk thresholds
        if (isset($rules['thresholds'])) {
            $this->riskThresholds = array_merge($this->riskThresholds, $rules['thresholds']);
        }
        
        // Update blacklisted countries
        if (isset($rules['blacklisted_countries'])) {
            $this->blacklistedCountries = $rules['blacklisted_countries'];
        }
        
        // Update suspicious IP ranges
        if (isset($rules['suspicious_ips'])) {
            $this->suspiciousIPRanges = $rules['suspicious_ips'];
        }
    }
    
    /**
     * Get fraud statistics
     */
    public function getFraudStatistics($timeframe = '24 hours') {
        $sql = "SELECT 
                COUNT(*) as total_alerts,
                AVG(risk_score) as avg_risk_score,
                COUNT(CASE WHEN status = 'confirmed_fraud' THEN 1 END) as confirmed_fraud,
                COUNT(CASE WHEN status = 'false_positive' THEN 1 END) as false_positives,
                alert_type,
                COUNT(*) as count
                FROM fraud_alerts 
                WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
                GROUP BY alert_type";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Machine learning model integration (placeholder)
     */
    public function getMLPrediction($transactionData) {
        // In production, this would call a trained ML model
        // For now, return a simple heuristic-based prediction
        
        $features = [
            $transactionData['amount'],
            $this->getHourOfDay(),
            $this->getDayOfWeek(),
            count(explode('.', $transactionData['ip_address'])),
            strlen($transactionData['user_agent'])
        ];
        
        // Simple scoring function (placeholder for real ML)
        $score = array_sum($features) % 100;
        
        return [
            'prediction' => $score > 70 ? 'fraud' : 'legitimate',
            'confidence' => abs($score - 50) / 50,
            'model_version' => 'v1.0'
        ];
    }
    
    /**
     * Get current hour of day
     */
    private function getHourOfDay() {
        return (int)date('H');
    }
    
    /**
     * Get current day of week
     */
    private function getDayOfWeek() {
        return (int)date('w');
    }
    
    /**
     * Blacklist customer
     */
    public function blacklistCustomer($customerEmail, $reason) {
        $sql = "INSERT INTO blacklisted_customers (email, reason, created_at) 
                VALUES (:email, :reason, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':email', $customerEmail);
        $stmt->bindParam(':reason', $reason);
        
        return $stmt->execute();
    }
    
    /**
     * Check if customer is blacklisted
     */
    public function isCustomerBlacklisted($customerEmail) {
        $sql = "SELECT COUNT(*) as count FROM blacklisted_customers WHERE email = :email";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':email', $customerEmail);
        $stmt->execute();
        
        return $stmt->fetch()['count'] > 0;
    }
}
?>
