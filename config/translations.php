<?php
/**
 * Multi-language Translation System
 * Supports English, French, and Arabic for Africa Crypto Payment
 */

class TranslationSystem {
    private $currentLanguage = 'en';
    private $translations = [];
    
    public function __construct($language = 'en') {
        $this->currentLanguage = $language;
        $this->loadTranslations();
    }
    
    private function loadTranslations() {
        $this->translations = [
            'en' => [
                // General
                'welcome' => 'Welcome',
                'login' => 'Login',
                'register' => 'Register',
                'logout' => 'Logout',
                'dashboard' => 'Dashboard',
                'settings' => 'Settings',
                'profile' => 'Profile',
                'help' => 'Help',
                'support' => 'Support',
                'about' => 'About',
                'contact' => 'Contact',
                'privacy' => 'Privacy Policy',
                'terms' => 'Terms of Service',
                'save' => 'Save',
                'cancel' => 'Cancel',
                'edit' => 'Edit',
                'delete' => 'Delete',
                'view' => 'View',
                'search' => 'Search',
                'filter' => 'Filter',
                'export' => 'Export',
                'print' => 'Print',
                'close' => 'Close',
                'back' => 'Back',
                'next' => 'Next',
                'previous' => 'Previous',
                'submit' => 'Submit',
                'confirm' => 'Confirm',
                'yes' => 'Yes',
                'no' => 'No',
                'loading' => 'Loading...',
                'error' => 'Error',
                'success' => 'Success',
                'warning' => 'Warning',
                'info' => 'Information',
                
                // Authentication
                'email_address' => 'Email Address',
                'password' => 'Password',
                'confirm_password' => 'Confirm Password',
                'first_name' => 'First Name',
                'last_name' => 'Last Name',
                'phone_number' => 'Phone Number',
                'business_name' => 'Business Name',
                'business_type' => 'Business Type',
                'country' => 'Country',
                'remember_me' => 'Remember Me',
                'forgot_password' => 'Forgot Password?',
                'already_have_account' => 'Already have an account?',
                'dont_have_account' => "Don't have an account?",
                'register_here' => 'Register here',
                'login_here' => 'Login here',
                'create_account' => 'Create Account',
                'sign_in' => 'Sign In',
                'sign_up' => 'Sign Up',
                'password_strength' => 'Password Strength',
                'weak' => 'Weak',
                'medium' => 'Medium',
                'strong' => 'Strong',
                
                // Dashboard
                'total_revenue' => 'Total Revenue',
                'total_transactions' => 'Total Transactions',
                'pending_payments' => 'Pending Payments',
                'active_links' => 'Active Links',
                'payment_links' => 'Payment Links',
                'transactions' => 'Transactions',
                'customers' => 'Customers',
                'analytics' => 'Analytics',
                'reports' => 'Reports',
                'recent_transactions' => 'Recent Transactions',
                'recent_links' => 'Recent Links',
                'quick_stats' => 'Quick Statistics',
                'revenue_overview' => 'Revenue Overview',
                'payment_methods' => 'Payment Methods',
                'welcome_back' => 'Welcome back',
                'todays_summary' => "Today's Summary",
                'this_month' => 'This Month',
                'last_30_days' => 'Last 30 Days',
                
                // Payment Links
                'create_payment_link' => 'Create Payment Link',
                'payment_title' => 'Payment Title',
                'description' => 'Description',
                'amount' => 'Amount',
                'currency' => 'Currency',
                'accepted_cryptos' => 'Accepted Cryptocurrencies',
                'payment_methods' => 'Payment Methods',
                'callback_url' => 'Callback URL',
                'success_url' => 'Success URL',
                'cancel_url' => 'Cancel URL',
                'link_expiration' => 'Link Expiration',
                'never_expires' => 'Never Expires',
                'hours' => 'Hours',
                'days' => 'Days',
                'generate_link' => 'Generate Link',
                'copy_link' => 'Copy Link',
                'test_link' => 'Test Link',
                'share_link' => 'Share Link',
                'link_created' => 'Payment Link Created',
                'link_status' => 'Link Status',
                'active' => 'Active',
                'inactive' => 'Inactive',
                'expired' => 'Expired',
                'activate' => 'Activate',
                'deactivate' => 'Deactivate',
                
                // Transactions
                'transaction_id' => 'Transaction ID',
                'payment_title' => 'Payment Title',
                'customer_name' => 'Customer Name',
                'customer_email' => 'Customer Email',
                'transaction_amount' => 'Transaction Amount',
                'crypto_type' => 'Crypto Type',
                'crypto_amount' => 'Crypto Amount',
                'transaction_status' => 'Transaction Status',
                'pending' => 'Pending',
                'confirmed' => 'Confirmed',
                'completed' => 'Completed',
                'failed' => 'Failed',
                'cancelled' => 'Cancelled',
                'refunded' => 'Refunded',
                'transaction_date' => 'Transaction Date',
                'confirmations' => 'Confirmations',
                'fee_amount' => 'Fee Amount',
                'exchange_rate' => 'Exchange Rate',
                'refund_transaction' => 'Refund Transaction',
                'cancel_transaction' => 'Cancel Transaction',
                'view_details' => 'View Details',
                'transaction_history' => 'Transaction History',
                'filter_by_status' => 'Filter by Status',
                'filter_by_crypto' => 'Filter by Crypto',
                'date_range' => 'Date Range',
                'from_date' => 'From Date',
                'to_date' => 'To Date',
                
                // Payment Processing
                'select_payment_method' => 'Select Payment Method',
                'cryptocurrency_payment' => 'Cryptocurrency Payment',
                'card_payment' => 'Card Payment',
                'mobile_money' => 'Mobile Money',
                'bank_transfer' => 'Bank Transfer',
                'proceed_to_payment' => 'Proceed to Payment',
                'complete_payment' => 'Complete Your Payment',
                'send_cryptocurrency' => 'Send Cryptocurrency',
                'waiting_for_payment' => 'Waiting for Payment Confirmation',
                'payment_successful' => 'Payment Successful',
                'payment_failed' => 'Payment Failed',
                'payment_cancelled' => 'Payment Cancelled',
                'payment_expired' => 'Payment Expired',
                'time_remaining' => 'Time Remaining',
                'minutes' => 'Minutes',
                'seconds' => 'Seconds',
                'copy_address' => 'Copy Address',
                'address_copied' => 'Address Copied to Clipboard',
                'check_payment_status' => 'Check Payment Status',
                'payment_initiated' => 'Payment Initiated',
                
                // Cryptocurrencies
                'bitcoin' => 'Bitcoin',
                'ethereum' => 'Ethereum',
                'usdt' => 'USDT',
                'btc' => 'BTC',
                'eth' => 'ETH',
                'wallet_address' => 'Wallet Address',
                'qr_code' => 'QR Code',
                'scan_qr' => 'Scan QR Code',
                
                // Mobile Money
                'select_provider' => 'Select Provider',
                'mtn_mobile_money' => 'MTN Mobile Money',
                'airtel_money' => 'Airtel Money',
                'orange_money' => 'Orange Money',
                'm_pesa' => 'M-Pesa',
                'vodafone_cash' => 'Vodafone Cash',
                'check_your_phone' => 'Check Your Phone',
                'payment_prompt' => 'You should receive a prompt to authorize the payment on your mobile device',
                
                // Interswitch
                'secure_payment' => 'Secure Payment',
                'processed_by_interswitch' => 'Your payment will be processed securely through Interswitch',
                'card_details' => 'Card Details',
                'card_number' => 'Card Number',
                'expiry_date' => 'Expiry Date',
                'cvv' => 'CVV',
                'cardholder_name' => 'Cardholder Name',
                'visa' => 'Visa',
                'mastercard' => 'Mastercard',
                'verve' => 'Verve',
                
                // Customers
                'customer_management' => 'Customer Management',
                'add_customer' => 'Add Customer',
                'edit_customer' => 'Edit Customer',
                'customer_details' => 'Customer Details',
                'customer_since' => 'Customer Since',
                'total_spent' => 'Total Spent',
                'transaction_count' => 'Transaction Count',
                'last_transaction' => 'Last Transaction',
                'customer_email' => 'Customer Email',
                'customer_phone' => 'Customer Phone',
                'customer_address' => 'Customer Address',
                'customer_city' => 'Customer City',
                'customer_country' => 'Customer Country',
                'verification_status' => 'Verification Status',
                'verified' => 'Verified',
                'unverified' => 'Unverified',
                'risk_score' => 'Risk Score',
                'low_risk' => 'Low Risk',
                'medium_risk' => 'Medium Risk',
                'high_risk' => 'High Risk',
                
                // Subscriptions
                'subscriptions' => 'Subscriptions',
                'create_subscription' => 'Create Subscription',
                'subscription_title' => 'Subscription Title',
                'billing_cycle' => 'Billing Cycle',
                'daily' => 'Daily',
                'weekly' => 'Weekly',
                'monthly' => 'Monthly',
                'quarterly' => 'Quarterly',
                'yearly' => 'Yearly',
                'trial_period' => 'Trial Period',
                'trial_days' => 'Trial Days',
                'next_billing' => 'Next Billing',
                'subscription_status' => 'Subscription Status',
                'active' => 'Active',
                'paused' => 'Paused',
                'cancelled' => 'Cancelled',
                'expired' => 'Expired',
                'failed' => 'Failed',
                'cancel_subscription' => 'Cancel Subscription',
                'pause_subscription' => 'Pause Subscription',
                'resume_subscription' => 'Resume Subscription',
                
                // Invoices
                'invoices' => 'Invoices',
                'create_invoice' => 'Create Invoice',
                'invoice_number' => 'Invoice Number',
                'invoice_items' => 'Invoice Items',
                'item_description' => 'Item Description',
                'quantity' => 'Quantity',
                'unit_price' => 'Unit Price',
                'total' => 'Total',
                'subtotal' => 'Subtotal',
                'tax_amount' => 'Tax Amount',
                'tax_rate' => 'Tax Rate',
                'discount_amount' => 'Discount Amount',
                'invoice_total' => 'Invoice Total',
                'due_date' => 'Due Date',
                'paid_date' => 'Paid Date',
                'invoice_status' => 'Invoice Status',
                'draft' => 'Draft',
                'sent' => 'Sent',
                'overdue' => 'Overdue',
                'paid' => 'Paid',
                'generate_pdf' => 'Generate PDF',
                'send_invoice' => 'Send Invoice',
                'mark_as_paid' => 'Mark as Paid',
                
                // Fraud Detection
                'fraud_detection' => 'Fraud Detection',
                'fraud_alerts' => 'Fraud Alerts',
                'risk_assessment' => 'Risk Assessment',
                'suspicious_activity' => 'Suspicious Activity',
                'high_amount' => 'High Amount',
                'suspicious_location' => 'Suspicious Location',
                'velocity_check' => 'Velocity Check',
                'blacklisted_card' => 'Blacklisted Card',
                'multiple_attempts' => 'Multiple Attempts',
                'fraud_score' => 'Fraud Score',
                'action_required' => 'Action Required',
                'review_transaction' => 'Review Transaction',
                'block_transaction' => 'Block Transaction',
                'allow_transaction' => 'Allow Transaction',
                'flag_as_safe' => 'Flag as Safe',
                'investigate' => 'Investigate',
                
                // Two-Factor Authentication
                'two_factor_auth' => 'Two-Factor Authentication',
                'enable_2fa' => 'Enable 2FA',
                'disable_2fa' => 'Disable 2FA',
                'setup_2fa' => 'Setup 2FA',
                'scan_qr_code' => 'Scan QR Code',
                'enter_verification_code' => 'Enter Verification Code',
                'verification_code' => 'Verification Code',
                'backup_codes' => 'Backup Codes',
                'save_backup_codes' => 'Save Backup Codes',
                '2fa_enabled' => '2FA Enabled',
                '2fa_disabled' => '2FA Disabled',
                'security_code' => 'Security Code',
                'authenticate' => 'Authenticate',
                
                // Email Notifications
                'email_notifications' => 'Email Notifications',
                'notification_settings' => 'Notification Settings',
                'payment_received' => 'Payment Received',
                'payment_failed' => 'Payment Failed',
                'subscription_created' => 'Subscription Created',
                'subscription_cancelled' => 'Subscription Cancelled',
                'invoice_sent' => 'Invoice Sent',
                'refund_processed' => 'Refund Processed',
                'email_template' => 'Email Template',
                'send_test_email' => 'Send Test Email',
                'notification_preferences' => 'Notification Preferences',
                
                // Support
                'support_tickets' => 'Support Tickets',
                'create_ticket' => 'Create Ticket',
                'ticket_number' => 'Ticket Number',
                'ticket_subject' => 'Ticket Subject',
                'ticket_description' => 'Ticket Description',
                'ticket_category' => 'Ticket Category',
                'payment_issue' => 'Payment Issue',
                'account_issue' => 'Account Issue',
                'technical_issue' => 'Technical Issue',
                'feature_request' => 'Feature Request',
                'other' => 'Other',
                'ticket_priority' => 'Ticket Priority',
                'low' => 'Low',
                'medium' => 'Medium',
                'high' => 'High',
                'urgent' => 'Urgent',
                'ticket_status' => 'Ticket Status',
                'open' => 'Open',
                'in_progress' => 'In Progress',
                'awaiting_response' => 'Awaiting Response',
                'resolved' => 'Resolved',
                'closed' => 'Closed',
                'add_reply' => 'Add Reply',
                'internal_note' => 'Internal Note',
                'assign_ticket' => 'Assign Ticket',
                
                // API
                'api_keys' => 'API Keys',
                'create_api_key' => 'Create API Key',
                'api_key_name' => 'API Key Name',
                'api_key_permissions' => 'API Key Permissions',
                'read_only' => 'Read Only',
                'read_write' => 'Read & Write',
                'api_usage' => 'API Usage',
                'rate_limits' => 'Rate Limits',
                'api_documentation' => 'API Documentation',
                'webhook_url' => 'Webhook URL',
                'webhook_events' => 'Webhook Events',
                'test_webhook' => 'Test Webhook',
                
                // Reports
                'advanced_reports' => 'Advanced Reports',
                'generate_report' => 'Generate Report',
                'report_type' => 'Report Type',
                'transaction_report' => 'Transaction Report',
                'revenue_report' => 'Revenue Report',
                'customer_report' => 'Customer Report',
                'subscription_report' => 'Subscription Report',
                'fraud_report' => 'Fraud Report',
                'export_format' => 'Export Format',
                'csv' => 'CSV',
                'excel' => 'Excel',
                'pdf' => 'PDF',
                'date_range' => 'Date Range',
                'custom_range' => 'Custom Range',
                'last_7_days' => 'Last 7 Days',
                'last_30_days' => 'Last 30 Days',
                'last_90_days' => 'Last 90 Days',
                'this_year' => 'This Year',
                'last_year' => 'Last Year',
                
                // Countries and Currencies
                'nigeria' => 'Nigeria',
                'ghana' => 'Ghana',
                'kenya' => 'Kenya',
                'south_africa' => 'South Africa',
                'ivory_coast' => 'Ivory Coast',
                'senegal' => 'Senegal',
                'mali' => 'Mali',
                'burkina_faso' => 'Burkina Faso',
                'niger' => 'Niger',
                'togo' => 'Togo',
                'benin' => 'Benin',
                'guinea' => 'Guinea',
                'sierra_leone' => 'Sierra Leone',
                'liberia' => 'Liberia',
                'gambia' => 'Gambia',
                'cape_verde' => 'Cape Verde',
                'uganda' => 'Uganda',
                'tanzania' => 'Tanzania',
                'zambia' => 'Zambia',
                'mozambique' => 'Mozambique',
                'angola' => 'Angola',
                'botswana' => 'Botswana',
                
                // Error Messages
                'invalid_email' => 'Invalid email format',
                'password_required' => 'Password is required',
                'password_mismatch' => 'Passwords do not match',
                'email_required' => 'Email is required',
                'name_required' => 'Name is required',
                'amount_required' => 'Amount is required',
                'amount_invalid' => 'Amount must be greater than 0',
                'currency_required' => 'Currency is required',
                'payment_method_required' => 'Payment method is required',
                'crypto_required' => 'Please select a cryptocurrency',
                'provider_required' => 'Please select a provider',
                'phone_required' => 'Phone number is required',
                'general_error' => 'An error occurred. Please try again.',
                'network_error' => 'Network error. Please check your connection.',
                'server_error' => 'Server error. Please try again later.',
                'not_found' => 'Not found',
                'access_denied' => 'Access denied',
                'session_expired' => 'Session expired. Please login again.',
                
                // Success Messages
                'login_successful' => 'Login successful',
                'registration_successful' => 'Registration successful',
                'profile_updated' => 'Profile updated successfully',
                'password_changed' => 'Password changed successfully',
                'link_created' => 'Payment link created successfully',
                'link_updated' => 'Payment link updated successfully',
                'link_deleted' => 'Payment link deleted successfully',
                'transaction_completed' => 'Transaction completed successfully',
                'refund_processed' => 'Refund processed successfully',
                'customer_added' => 'Customer added successfully',
                'customer_updated' => 'Customer updated successfully',
                'invoice_created' => 'Invoice created successfully',
                'subscription_created' => 'Subscription created successfully',
                'ticket_created' => 'Support ticket created successfully',
                'api_key_created' => 'API key created successfully',
                'settings_saved' => 'Settings saved successfully',
                'email_sent' => 'Email sent successfully',
                
                // Validation Messages
                'required_field' => 'This field is required',
                'invalid_format' => 'Invalid format',
                'too_short' => 'Too short',
                'too_long' => 'Too long',
                'invalid_number' => 'Invalid number',
                'invalid_date' => 'Invalid date',
                'invalid_phone' => 'Invalid phone number',
                'invalid_url' => 'Invalid URL',
                'email_exists' => 'Email already exists',
                'weak_password' => 'Password is too weak',
                'terms_required' => 'You must agree to the terms and conditions'
            ],
            
            'fr' => [
                // General
                'welcome' => 'Bienvenue',
                'login' => 'Connexion',
                'register' => "S'inscrire",
                'logout' => 'Déconnexion',
                'dashboard' => 'Tableau de bord',
                'settings' => 'Paramètres',
                'profile' => 'Profil',
                'help' => 'Aide',
                'support' => 'Support',
                'about' => 'À propos',
                'contact' => 'Contact',
                'privacy' => 'Politique de confidentialité',
                'terms' => 'Conditions d\'utilisation',
                'save' => 'Enregistrer',
                'cancel' => 'Annuler',
                'edit' => 'Modifier',
                'delete' => 'Supprimer',
                'view' => 'Voir',
                'search' => 'Rechercher',
                'filter' => 'Filtrer',
                'export' => 'Exporter',
                'print' => 'Imprimer',
                'close' => 'Fermer',
                'back' => 'Retour',
                'next' => 'Suivant',
                'previous' => 'Précédent',
                'submit' => 'Soumettre',
                'confirm' => 'Confirmer',
                'yes' => 'Oui',
                'no' => 'Non',
                'loading' => 'Chargement...',
                'error' => 'Erreur',
                'success' => 'Succès',
                'warning' => 'Avertissement',
                'info' => 'Information',
                
                // Authentication
                'email_address' => 'Adresse e-mail',
                'password' => 'Mot de passe',
                'confirm_password' => 'Confirmer le mot de passe',
                'first_name' => 'Prénom',
                'last_name' => 'Nom de famille',
                'phone_number' => 'Numéro de téléphone',
                'business_name' => 'Nom de l\'entreprise',
                'business_type' => 'Type d\'entreprise',
                'country' => 'Pays',
                'remember_me' => 'Se souvenir de moi',
                'forgot_password' => 'Mot de passe oublié?',
                'already_have_account' => 'Vous avez déjà un compte?',
                'dont_have_account' => 'Vous n\'avez pas de compte?',
                'register_here' => 'Inscrivez-vous ici',
                'login_here' => 'Connectez-vous ici',
                'create_account' => 'Créer un compte',
                'sign_in' => 'Se connecter',
                'sign_up' => "S'inscrire",
                'password_strength' => 'Force du mot de passe',
                'weak' => 'Faible',
                'medium' => 'Moyen',
                'strong' => 'Fort',
                
                // Dashboard
                'total_revenue' => 'Revenu total',
                'total_transactions' => 'Total des transactions',
                'pending_payments' => 'Paiements en attente',
                'active_links' => 'Liens actifs',
                'payment_links' => 'Liens de paiement',
                'transactions' => 'Transactions',
                'customers' => 'Clients',
                'analytics' => 'Analytiques',
                'reports' => 'Rapports',
                'recent_transactions' => 'Transactions récentes',
                'recent_links' => 'Liens récents',
                'quick_stats' => 'Statistiques rapides',
                'revenue_overview' => 'Aperçu des revenus',
                'payment_methods' => 'Méthodes de paiement',
                'welcome_back' => 'Bon retour',
                'todays_summary' => 'Résumé du jour',
                'this_month' => 'Ce mois',
                'last_30_days' => '30 derniers jours',
                
                // Payment Links
                'create_payment_link' => 'Créer un lien de paiement',
                'payment_title' => 'Titre du paiement',
                'description' => 'Description',
                'amount' => 'Montant',
                'currency' => 'Devise',
                'accepted_cryptos' => 'Cryptomonnaies acceptées',
                'payment_methods' => 'Méthodes de paiement',
                'callback_url' => 'URL de callback',
                'success_url' => 'URL de succès',
                'cancel_url' => 'URL d\'annulation',
                'link_expiration' => 'Expiration du lien',
                'never_expires' => 'N\'expire jamais',
                'hours' => 'Heures',
                'days' => 'Jours',
                'generate_link' => 'Générer le lien',
                'copy_link' => 'Copier le lien',
                'test_link' => 'Tester le lien',
                'share_link' => 'Partager le lien',
                'link_created' => 'Lien de paiement créé',
                'link_status' => 'Statut du lien',
                'active' => 'Actif',
                'inactive' => 'Inactif',
                'expired' => 'Expiré',
                'activate' => 'Activer',
                'deactivate' => 'Désactiver',
                
                // Transactions
                'transaction_id' => 'ID de transaction',
                'payment_title' => 'Titre du paiement',
                'customer_name' => 'Nom du client',
                'customer_email' => 'E-mail du client',
                'transaction_amount' => 'Montant de la transaction',
                'crypto_type' => 'Type de crypto',
                'crypto_amount' => 'Montant crypto',
                'transaction_status' => 'Statut de la transaction',
                'pending' => 'En attente',
                'confirmed' => 'Confirmé',
                'completed' => 'Terminé',
                'failed' => 'Échoué',
                'cancelled' => 'Annulé',
                'refunded' => 'Remboursé',
                'transaction_date' => 'Date de transaction',
                'confirmations' => 'Confirmations',
                'fee_amount' => 'Montant des frais',
                'exchange_rate' => 'Taux de change',
                'refund_transaction' => 'Rembourser la transaction',
                'cancel_transaction' => 'Annuler la transaction',
                'view_details' => 'Voir les détails',
                'transaction_history' => 'Historique des transactions',
                'filter_by_status' => 'Filtrer par statut',
                'filter_by_crypto' => 'Filtrer par crypto',
                'date_range' => 'Plage de dates',
                'from_date' => 'Date de début',
                'to_date' => 'Date de fin',
                
                // Payment Processing
                'select_payment_method' => 'Sélectionnez le mode de paiement',
                'cryptocurrency_payment' => 'Paiement en cryptomonnaie',
                'card_payment' => 'Paiement par carte',
                'mobile_money' => 'Mobile Money',
                'bank_transfer' => 'Virement bancaire',
                'proceed_to_payment' => 'Procéder au paiement',
                'complete_payment' => 'Complétez votre paiement',
                'send_cryptocurrency' => 'Envoyer la cryptomonnaie',
                'waiting_for_payment' => 'En attente de confirmation de paiement',
                'payment_successful' => 'Paiement réussi',
                'payment_failed' => 'Paiement échoué',
                'payment_cancelled' => 'Paiement annulé',
                'payment_expired' => 'Paiement expiré',
                'time_remaining' => 'Temps restant',
                'minutes' => 'Minutes',
                'seconds' => 'Secondes',
                'copy_address' => 'Copier l\'adresse',
                'address_copied' => 'Adresse copiée dans le presse-papiers',
                'check_payment_status' => 'Vérifier le statut du paiement',
                'payment_initiated' => 'Paiement initié',
                
                // Cryptocurrencies
                'bitcoin' => 'Bitcoin',
                'ethereum' => 'Ethereum',
                'usdt' => 'USDT',
                'btc' => 'BTC',
                'eth' => 'ETH',
                'wallet_address' => 'Adresse du portefeuille',
                'qr_code' => 'Code QR',
                'scan_qr' => 'Scanner le code QR',
                
                // Mobile Money
                'select_provider' => 'Sélectionner le fournisseur',
                'mtn_mobile_money' => 'MTN Mobile Money',
                'airtel_money' => 'Airtel Money',
                'orange_money' => 'Orange Money',
                'm_pesa' => 'M-Pesa',
                'vodafone_cash' => 'Vodafone Cash',
                'check_your_phone' => 'Vérifiez votre téléphone',
                'payment_prompt' => 'Vous devriez recevoir une invite pour autoriser le paiement sur votre appareil mobile',
                
                // Countries and Currencies
                'nigeria' => 'Nigéria',
                'ghana' => 'Ghana',
                'senegal' => 'Sénégal',
                'ivory_coast' => 'Côte d\'Ivoire',
                'mali' => 'Mali',
                'burkina_faso' => 'Burkina Faso',
                'niger' => 'Niger',
                'togo' => 'Togo',
                'benin' => 'Bénin',
                'guinea' => 'Guinée',
                'sierra_leone' => 'Sierra Leone',
                'liberia' => 'Libéria',
                'gambia' => 'Gambie',
                
                // Error Messages
                'invalid_email' => 'Format d\'e-mail invalide',
                'password_required' => 'Le mot de passe est requis',
                'password_mismatch' => 'Les mots de passe ne correspondent pas',
                'email_required' => 'L\'e-mail est requis',
                'name_required' => 'Le nom est requis',
                'amount_required' => 'Le montant est requis',
                'amount_invalid' => 'Le montant doit être supérieur à 0',
                'currency_required' => 'La devise est requise',
                'general_error' => 'Une erreur s\'est produite. Veuillez réessayer.',
                
                // Success Messages
                'login_successful' => 'Connexion réussie',
                'registration_successful' => 'Inscription réussie',
                'profile_updated' => 'Profil mis à jour avec succès',
                'link_created' => 'Lien de paiement créé avec succès',
                'transaction_completed' => 'Transaction terminée avec succès'
            ],
            
            'ar' => [
                // General
                'welcome' => 'Welcome',
                'login' => 'Login',
                'register' => 'Register',
                'logout' => 'Logout',
                'dashboard' => 'Dashboard',
                'settings' => 'Settings',
                'save' => 'Save',
                'cancel' => 'Cancel',
                'edit' => 'Edit',
                'delete' => 'Delete',
                'view' => 'View',
                'search' => 'Search',
                'filter' => 'Filter',
                'export' => 'Export',
                'close' => 'Close',
                'back' => 'Back',
                'next' => 'Next',
                'submit' => 'Submit',
                'confirm' => 'Confirm',
                'yes' => 'Yes',
                'no' => 'No',
                'loading' => 'Loading...',
                'error' => 'Error',
                'success' => 'Success',
                'warning' => 'Warning',
                
                // Authentication
                'email_address' => 'Email Address',
                'password' => 'Password',
                'confirm_password' => 'Confirm Password',
                'first_name' => 'First Name',
                'last_name' => 'Last Name',
                'phone_number' => 'Phone Number',
                'business_name' => 'Business Name',
                'country' => 'Country',
                'remember_me' => 'Remember Me',
                'forgot_password' => 'Forgot Password?',
                'create_account' => 'Create Account',
                'sign_in' => 'Sign In',
                'sign_up' => 'Sign Up',
                
                // Payment
                'amount' => 'Amount',
                'currency' => 'Currency',
                'payment' => 'Payment',
                'transaction' => 'Transaction',
                'customer' => 'Customer',
                'pending' => 'Pending',
                'completed' => 'Completed',
                'failed' => 'Failed',
                'cancelled' => 'Cancelled',
                
                // Countries
                'nigeria' => 'Nigeria',
                'ghana' => 'Ghana',
                'egypt' => 'Egypt',
                'morocco' => 'Morocco',
                'algeria' => 'Algeria',
                'tunisia' => 'Tunisia',
                'sudan' => 'Sudan',
                'libya' => 'Libya',
                
                // Error Messages
                'required' => 'Required',
                'invalid' => 'Invalid',
                'error_occurred' => 'An error occurred'
            ]
        ];
    }
    
    public function translate($key, $params = []) {
        if (isset($this->translations[$this->currentLanguage][$key])) {
            $translation = $this->translations[$this->currentLanguage][$key];
            
            // Replace parameters in translation
            foreach ($params as $param => $value) {
                $translation = str_replace('{' . $param . '}', $value, $translation);
            }
            
            return $translation;
        }
        
        // Fallback to English if translation not found
        if (isset($this->translations['en'][$key])) {
            $translation = $this->translations['en'][$key];
            
            foreach ($params as $param => $value) {
                $translation = str_replace('{' . $param . '}', $value, $translation);
            }
            
            return $translation;
        }
        
        // Return key if no translation found
        return $key;
    }
    
    public function getCurrentLanguage() {
        return $this->currentLanguage;
    }
    
    public function setLanguage($language) {
        if (isset($this->translations[$language])) {
            $this->currentLanguage = $language;
            return true;
        }
        return false;
    }
    
    public function getSupportedLanguages() {
        return [
            'en' => 'English',
            'fr' => 'Français',
            'ar' => 'Arabic'
        ];
    }
    
    public function getLanguageDirection() {
        return $this->currentLanguage === 'ar' ? 'rtl' : 'ltr';
    }
    
    // Helper function to get language from browser or session
    public static function detectLanguage() {
        // Check session first
        if (isset($_SESSION['language'])) {
            return $_SESSION['language'];
        }
        
        // Check user preference if logged in
        if (isset($_SESSION['user_id'])) {
            // In a real implementation, fetch from database
            // For now, return default
        }
        
        // Check browser language
        if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            $browser_lang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
            $supported_langs = ['en', 'fr', 'ar'];
            
            if (in_array($browser_lang, $supported_langs)) {
                return $browser_lang;
            }
        }
        
        // Default to English
        return 'en';
    }
    
    // Format date according to language
    public function formatDate($date, $format = 'medium') {
        $timestamp = is_string($date) ? strtotime($date) : $date;
        
        switch ($this->currentLanguage) {
            case 'fr':
                if ($format === 'medium') {
                    return date('d/m/Y H:i', $timestamp);
                }
                return date('d/m/Y', $timestamp);
                
            case 'ar':
                if ($format === 'medium') {
                    return date('Y/m/d H:i', $timestamp);
                }
                return date('Y/m/d', $timestamp);
                
            default: // English
                if ($format === 'medium') {
                    return date('M j, Y H:i', $timestamp);
                }
                return date('Y-m-d', $timestamp);
        }
    }
    
    // Format currency according to language
    public function formatCurrency($amount, $currency = 'USD') {
        $symbols = [
            'USD' => '$',
            'EUR' => 'â',
            'GBP' => 'Â£',
            'NGN' => 'â¦',
            'GHS' => 'GHÂ¢',
            'XOF' => 'CFA',
            'XAF' => 'FCFA'
        ];
        
        $symbol = $symbols[$currency] ?? $currency;
        
        switch ($this->currentLanguage) {
            case 'fr':
                return number_format($amount, 2, ',', ' ') . ' ' . $symbol;
                
            case 'ar':
                return $symbol . ' ' . number_format($amount, 2, '.', ',');
                
            default: // English
                return $symbol . number_format($amount, 2, '.', ',');
        }
    }
    
    // Get translation for JavaScript
    public function getJSTranslations() {
        $js_translations = [];
        
        // Common translations needed in JavaScript
        $common_keys = [
            'loading', 'error', 'success', 'warning', 'confirm',
            'yes', 'no', 'cancel', 'save', 'delete', 'edit',
            'copy_link', 'address_copied', 'time_remaining',
            'minutes', 'seconds', 'check_payment_status'
        ];
        
        foreach ($common_keys as $key) {
            $js_translations[$key] = $this->translate($key);
        }
        
        return json_encode($js_translations);
    }
}

// Global helper function
function t($key, $params = []) {
    global $translator;
    if (!$translator) {
        $language = TranslationSystem::detectLanguage();
        $translator = new TranslationSystem($language);
    }
    return $translator->translate($key, $params);
}

// Initialize global translator
$language = TranslationSystem::detectLanguage();
$translator = new TranslationSystem($language);
?>
