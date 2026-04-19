-- Database Updates for Additional 30 Features and Interswitch Integration
-- Run this script to add new tables and columns to existing database

USE africa_crypto_payment;

-- Add Interswitch payments table
CREATE TABLE interswitch_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    payment_link_id INT,
    transaction_ref VARCHAR(100) UNIQUE NOT NULL,
    interswitch_ref VARCHAR(100),
    amount DECIMAL(20, 2) NOT NULL,
    currency VARCHAR(10) NOT NULL,
    payment_method ENUM('card', 'bank_transfer', 'ussd', 'mobile_money', 'wallet') NOT NULL,
    card_type VARCHAR(50),
    bank_name VARCHAR(100),
    mobile_money_provider VARCHAR(50),
    customer_email VARCHAR(255) NOT NULL,
    customer_name VARCHAR(255),
    customer_phone VARCHAR(20),
    status ENUM('pending', 'processing', 'completed', 'failed', 'refunded', 'cancelled') DEFAULT 'pending',
    response_code VARCHAR(20),
    response_message TEXT,
    fraud_score DECIMAL(5, 2) DEFAULT 0.00,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (payment_link_id) REFERENCES payment_links(id) ON DELETE SET NULL
);

-- Customer management system
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    customer_ref VARCHAR(32) UNIQUE NOT NULL,
    email VARCHAR(255) NOT NULL,
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    phone VARCHAR(20),
    country VARCHAR(50),
    date_of_birth DATE,
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    postal_code VARCHAR(20),
    verification_status ENUM('unverified', 'pending', 'verified') DEFAULT 'unverified',
    risk_score DECIMAL(5, 2) DEFAULT 0.00,
    total_transactions INT DEFAULT 0,
    total_spent DECIMAL(20, 2) DEFAULT 0.00,
    last_transaction_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_customer_email (email),
    INDEX idx_customer_ref (customer_ref)
);

-- Subscription/Recurring payments
CREATE TABLE subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    customer_id INT,
    subscription_ref VARCHAR(32) UNIQUE NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    amount DECIMAL(20, 2) NOT NULL,
    currency VARCHAR(10) NOT NULL,
    billing_cycle ENUM('daily', 'weekly', 'monthly', 'quarterly', 'yearly') NOT NULL,
    billing_interval INT DEFAULT 1,
    trial_period_days INT DEFAULT 0,
    grace_period_days INT DEFAULT 3,
    max_billing_attempts INT DEFAULT 3,
    payment_method ENUM('crypto', 'card', 'mobile_money', 'bank_transfer') NOT NULL,
    crypto_type ENUM('BTC', 'ETH', 'USDT'),
    card_last_four VARCHAR(4),
    status ENUM('active', 'paused', 'cancelled', 'expired', 'failed') DEFAULT 'active',
    current_period_start TIMESTAMP,
    current_period_end TIMESTAMP,
    next_billing_date TIMESTAMP,
    cancelled_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
);

-- Subscription payments
CREATE TABLE subscription_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subscription_id INT NOT NULL,
    payment_ref VARCHAR(32) UNIQUE NOT NULL,
    amount DECIMAL(20, 2) NOT NULL,
    currency VARCHAR(10) NOT NULL,
    status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(50),
    transaction_id INT,
    interswitch_transaction_id INT,
    billing_attempt INT DEFAULT 1,
    failure_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL,
    FOREIGN KEY (interswitch_transaction_id) REFERENCES interswitch_transactions(id) ON DELETE SET NULL
);

-- Invoice system
CREATE TABLE invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    customer_id INT,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    items JSON NOT NULL, -- [{"description": "Item 1", "quantity": 2, "unit_price": 100.00, "total": 200.00}]
    subtotal DECIMAL(20, 2) NOT NULL,
    tax_rate DECIMAL(5, 2) DEFAULT 0.00,
    tax_amount DECIMAL(20, 2) DEFAULT 0.00,
    discount_amount DECIMAL(20, 2) DEFAULT 0.00,
    total_amount DECIMAL(20, 2) NOT NULL,
    currency VARCHAR(10) NOT NULL,
    status ENUM('draft', 'sent', 'paid', 'overdue', 'cancelled') DEFAULT 'draft',
    due_date DATE,
    paid_date DATE NULL,
    payment_method VARCHAR(50),
    notes TEXT,
    terms TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
);

-- Affiliate/Referral system
CREATE TABLE affiliates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    affiliate_code VARCHAR(20) UNIQUE NOT NULL,
    referral_link VARCHAR(255) UNIQUE NOT NULL,
    commission_rate DECIMAL(5, 2) DEFAULT 5.00,
    payout_threshold DECIMAL(20, 2) DEFAULT 50.00,
    total_earnings DECIMAL(20, 2) DEFAULT 0.00,
    total_paid DECIMAL(20, 2) DEFAULT 0.00,
    total_referrals INT DEFAULT 0,
    active_referrals INT DEFAULT 0,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE affiliate_referrals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    affiliate_id INT NOT NULL,
    referred_user_id INT,
    referral_code VARCHAR(20) NOT NULL,
    commission_earned DECIMAL(20, 2) DEFAULT 0.00,
    commission_paid DECIMAL(20, 2) DEFAULT 0.00,
    status ENUM('pending', 'confirmed', 'paid', 'cancelled') DEFAULT 'pending',
    first_transaction_amount DECIMAL(20, 2),
    referral_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    confirmed_date TIMESTAMP NULL,
    paid_date TIMESTAMP NULL,
    FOREIGN KEY (affiliate_id) REFERENCES affiliates(id) ON DELETE CASCADE,
    FOREIGN KEY (referred_user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Fraud detection system
CREATE TABLE fraud_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    transaction_id INT,
    interswitch_transaction_id INT,
    customer_id INT,
    alert_type ENUM('high_amount', 'suspicious_location', 'velocity_check', 'blacklisted_card', 'multiple_attempts') NOT NULL,
    risk_score DECIMAL(5, 2) NOT NULL,
    description TEXT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    device_fingerprint VARCHAR(255),
    status ENUM('pending', 'reviewed', 'false_positive', 'confirmed_fraud') DEFAULT 'pending',
    action_taken ENUM('none', 'blocked', 'manual_review', 'customer_contacted') DEFAULT 'none',
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL,
    FOREIGN KEY (interswitch_transaction_id) REFERENCES interswitch_transactions(id) ON DELETE SET NULL,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Two-factor authentication
CREATE TABLE user_2fa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    secret_key VARCHAR(255) NOT NULL,
    backup_codes JSON,
    enabled BOOLEAN DEFAULT FALSE,
    last_used TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Mobile money providers
CREATE TABLE mobile_money_providers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    country VARCHAR(50) NOT NULL,
    provider_name VARCHAR(100) NOT NULL,
    provider_code VARCHAR(20) NOT NULL,
    currency VARCHAR(10) NOT NULL,
    supported_countries JSON,
    fees JSON,
    limits JSON,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Mobile money transactions
CREATE TABLE mobile_money_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    payment_link_id INT,
    transaction_ref VARCHAR(100) UNIQUE NOT NULL,
    provider_id INT NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    amount DECIMAL(20, 2) NOT NULL,
    currency VARCHAR(10) NOT NULL,
    customer_name VARCHAR(255),
    status ENUM('pending', 'processing', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    provider_transaction_id VARCHAR(100),
    provider_response JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (payment_link_id) REFERENCES payment_links(id) ON DELETE SET NULL,
    FOREIGN KEY (provider_id) REFERENCES mobile_money_providers(id) ON DELETE CASCADE
);

-- Email notifications
CREATE TABLE email_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    customer_id INT,
    transaction_id INT,
    email_type ENUM('payment_received', 'payment_failed', 'subscription_created', 'subscription_cancelled', 'invoice_sent', 'refund_processed') NOT NULL,
    recipient_email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    template_name VARCHAR(100),
    sent_status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    sent_at TIMESTAMP NULL,
    error_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL
);

-- Support ticket system
CREATE TABLE support_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    ticket_number VARCHAR(20) UNIQUE NOT NULL,
    subject VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    category ENUM('payment_issue', 'account_issue', 'technical_issue', 'feature_request', 'other') NOT NULL,
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    status ENUM('open', 'in_progress', 'awaiting_response', 'resolved', 'closed') DEFAULT 'open',
    assigned_to INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE support_ticket_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    user_id INT,
    message TEXT NOT NULL,
    is_internal BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- API rate limiting
CREATE TABLE api_rate_limits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    api_key_id INT,
    endpoint VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45),
    request_count INT DEFAULT 1,
    window_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    window_duration INT DEFAULT 3600, -- 1 hour
    limit_reached BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE NULL,
    FOREIGN KEY (api_key_id) REFERENCES api_keys(id) ON DELETE NULL
);

-- Merchant verification
CREATE TABLE merchant_verification (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    business_type ENUM('individual', 'business', 'enterprise') NOT NULL,
    business_name VARCHAR(255),
    registration_number VARCHAR(100),
    tax_id VARCHAR(100),
    business_address TEXT,
    business_phone VARCHAR(20),
    business_email VARCHAR(255),
    website VARCHAR(255),
    description TEXT,
    documents JSON, -- {"id_document": "url", "business_registration": "url", "proof_of_address": "url"}
    verification_status ENUM('pending', 'under_review', 'verified', 'rejected', 'needs_more_info') DEFAULT 'pending',
    rejection_reason TEXT,
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Payment scheduling
CREATE TABLE scheduled_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    customer_id INT,
    payment_link_id INT,
    schedule_name VARCHAR(255) NOT NULL,
    description TEXT,
    amount DECIMAL(20, 2) NOT NULL,
    currency VARCHAR(10) NOT NULL,
    payment_method ENUM('crypto', 'card', 'mobile_money', 'bank_transfer') NOT NULL,
    crypto_type ENUM('BTC', 'ETH', 'USDT'),
    schedule_type ENUM('once', 'recurring') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE,
    frequency ENUM('daily', 'weekly', 'monthly', 'quarterly', 'yearly'),
    day_of_month INT,
    day_of_week INT,
    next_payment_date DATE,
    total_payments INT DEFAULT 0,
    completed_payments INT DEFAULT 0,
    status ENUM('active', 'paused', 'completed', 'cancelled') DEFAULT 'active',
    last_payment_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (payment_link_id) REFERENCES payment_links(id) ON DELETE SET NULL
);

-- Compliance monitoring
CREATE TABLE compliance_checks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    transaction_id INT,
    interswitch_transaction_id INT,
    check_type ENUM('aml', 'kyc', 'sanctions', 'transaction_monitoring') NOT NULL,
    risk_level ENUM('low', 'medium', 'high', 'critical') NOT NULL,
    score DECIMAL(5, 2) NOT NULL,
    details JSON,
    status ENUM('pending', 'passed', 'failed', 'manual_review') DEFAULT 'pending',
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE NULL,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE NULL,
    FOREIGN KEY (interswitch_transaction_id) REFERENCES interswitch_transactions(id) ON DELETE NULL,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE NULL
);

-- Add new columns to existing users table
ALTER TABLE users ADD COLUMN preferred_language VARCHAR(10) DEFAULT 'en';
ALTER TABLE users ADD COLUMN timezone VARCHAR(50) DEFAULT 'UTC';
ALTER TABLE users ADD COLUMN theme_preference ENUM('light', 'dark', 'auto') DEFAULT 'light';
ALTER TABLE users ADD COLUMN phone_verified BOOLEAN DEFAULT FALSE;
ALTER TABLE users ADD COLUMN email_verified BOOLEAN DEFAULT FALSE;
ALTER TABLE users ADD COLUMN verification_token VARCHAR(255);
ALTER TABLE users ADD COLUMN last_login_ip VARCHAR(45);
ALTER TABLE users ADD COLUMN last_login_device VARCHAR(255);

-- Add new columns to payment_links table
ALTER TABLE payment_links ADD COLUMN payment_methods JSON; -- ["crypto", "card", "mobile_money"]
ALTER TABLE payment_links ADD COLUMN max_payments INT DEFAULT NULL;
ALTER TABLE payment_links ADD COLUMN payment_count INT DEFAULT 0;
ALTER TABLE payment_links ADD COLUMN expiration_notifications BOOLEAN DEFAULT TRUE;

-- Add new columns to transactions table
ALTER TABLE transactions ADD COLUMN customer_id INT;
ALTER TABLE transactions ADD COLUMN ip_address VARCHAR(45);
ALTER TABLE transactions ADD COLUMN device_fingerprint VARCHAR(255);
ALTER TABLE transactions ADD COLUMN fraud_score DECIMAL(5, 2) DEFAULT 0.00;
ALTER TABLE transactions ADD COLUMN refund_amount DECIMAL(20, 2) DEFAULT 0.00;
ALTER TABLE transactions ADD COLUMN refunded_at TIMESTAMP NULL;
ALTER TABLE transactions ADD COLUMN chargeback_status ENUM('none', 'requested', 'processing', 'completed') DEFAULT 'none';
ALTER TABLE transactions ADD COLUMN FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL;

-- Insert mobile money providers
INSERT INTO mobile_money_providers (country, provider_name, provider_code, currency, supported_countries, fees, limits) VALUES
('Nigeria', 'MTN Mobile Money', 'MTN', 'NGN', '["NG"]', '{"percentage": 1.5, "fixed": 50}', '{"min": 100, "max": 500000}'),
('Nigeria', 'Airtel Money', 'AIRTEL', 'NGN', '["NG"]', '{"percentage": 1.5, "fixed": 50}', '{"min": 100, "max": 500000}'),
('Nigeria', '9PSB', '9PSB', 'NGN', '["NG"]', '{"percentage": 1.0, "fixed": 25}', '{"min": 100, "max": 1000000}'),
('Ghana', 'MTN Mobile Money', 'MTN', 'GHS', '["GH"]', '{"percentage": 1.0, "fixed": 1}', '{"min": 1, "max": 10000}'),
('Ghana', 'AirtelTigo Money', 'AIRTELTIGO', 'GHS', '["GH"]', '{"percentage": 1.0, "fixed": 1}', '{"min": 1, "max": 10000}'),
('Ghana', 'Vodafone Cash', 'VODAFONE', 'GHS', '["GH"]', '{"percentage": 1.0, "fixed": 1}', '{"min": 1, "max": 10000}'),
('Kenya', 'M-Pesa', 'MPESA', 'KES', '["KE"]', '{"percentage": 0.5, "fixed": 10}', '{"min": 10, "max": 140000}'),
('Kenya', 'Airtel Money', 'AIRTEL', 'KES', '["KE"]', '{"percentage": 0.5, "fixed": 10}', '{"min": 10, "max": 140000}'),
('South Africa', 'Ozow', 'OZOW', 'ZAR', '["ZA"]', '{"percentage": 1.0, "fixed": 5}', '{"min": 5, "max": 500000}'),
('Ivory Coast', 'Orange Money', 'ORANGE', 'XOF', '["CI"]', '{"percentage": 1.0, "fixed": 100}', '{"min": 100, "max": 1000000}'),
('Senegal', 'Orange Money', 'ORANGE', 'XOF', '["SN"]', '{"percentage": 1.0, "fixed": 100}', '{"min": 100, "max": 1000000}'),
('Uganda', 'MTN Mobile Money', 'MTN', 'UGX', '["UG"]', '{"percentage": 1.0, "fixed": 500}', '{"min": 500, "max": 7000000}');

-- Create indexes for performance
CREATE INDEX idx_interswitch_transactions_ref ON interswitch_transactions(transaction_ref);
CREATE INDEX idx_interswitch_transactions_user ON interswitch_transactions(user_id);
CREATE INDEX idx_interswitch_transactions_status ON interswitch_transactions(status);
CREATE INDEX idx_customers_user_email ON customers(user_id, email);
CREATE INDEX idx_subscriptions_user ON subscriptions(user_id);
CREATE INDEX idx_subscriptions_status ON subscriptions(status);
CREATE INDEX idx_subscription_payments_subscription ON subscription_payments(subscription_id);
CREATE INDEX idx_invoices_user_number ON invoices(user_id, invoice_number);
CREATE INDEX idx_affiliates_code ON affiliates(affiliate_code);
CREATE INDEX idx_affiliate_referrals_affiliate ON affiliate_referrals(affiliate_id);
CREATE INDEX idx_fraud_alerts_user ON fraud_alerts(user_id);
CREATE INDEX idx_fraud_alerts_status ON fraud_alerts(status);
CREATE INDEX idx_support_tickets_user ON support_tickets(user_id);
CREATE INDEX idx_support_tickets_status ON support_tickets(status);
CREATE INDEX idx_api_rate_limits_user_endpoint ON api_rate_limits(user_id, endpoint);
CREATE INDEX idx_compliance_checks_user ON compliance_checks(user_id);
CREATE INDEX idx_compliance_checks_status ON compliance_checks(status);

-- Add foreign key constraints for new columns
ALTER TABLE payment_links ADD CONSTRAINT fk_payment_links_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL;
