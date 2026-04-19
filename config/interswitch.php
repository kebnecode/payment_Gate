<?php
/**
 * Interswitch Payment Gateway Integration for Africa
 * Supports card payments, bank transfers, and mobile money across Africa
 */

class InterswitchGateway {
    private $testMode = true;
    private $testMerchantCode = "D3D1D05E42";
    private $testPaymentItemId = "Default";
    private $testSecretKey = "D3D1D05E42F8E269C1453295115E9485";
    
    private $liveMerchantCode;
    private $livePaymentItemId;
    private $liveSecretKey;
    
    private $merchantCode;
    private $paymentItemId;
    private $secretKey;
    private $baseUrl;
    
    public function __construct($config = []) {
        $this->testMode = $config['test_mode'] ?? true;
        
        if ($this->testMode) {
            $this->merchantCode = $this->testMerchantCode;
            $this->paymentItemId = $this->testPaymentItemId;
            $this->secretKey = $this->testSecretKey;
            $this->baseUrl = "https://sandbox.interswitchng.com";
        } else {
            $this->merchantCode = $config['merchant_code'] ?? '';
            $this->paymentItemId = $config['payment_item_id'] ?? '';
            $this->secretKey = $config['secret_key'] ?? '';
            $this->baseUrl = "https://api.interswitchng.com";
        }
    }
    
    /**
     * Generate transaction hash for Interswitch
     */
    public function generateTransactionHash($transactionRef, $amount) {
        $hashString = $this->merchantCode . $transactionRef . $amount . $this->paymentItemId . $this->secretKey;
        return hash('sha512', $hashString);
    }
    
    /**
     * Create payment transaction
     */
    public function createTransaction($data) {
        $transactionRef = $data['transaction_ref'] ?? $this->generateTransactionRef();
        $amount = $data['amount'] * 100; // Convert to kobo/cents
        $currency = $data['currency'] ?? 'NGN';
        $customerEmail = $data['customer_email'];
        $customerName = $data['customer_name'] ?? '';
        $redirectUrl = $data['redirect_url'];
        $paymentDescription = $data['description'] ?? 'Payment for goods/services';
        
        $hash = $this->generateTransactionHash($transactionRef, $amount);
        
        $payload = [
            'merchantCode' => $this->merchantCode,
            'paymentItemId' => $this->paymentItemId,
            'customerEmail' => $customerEmail,
            'customerName' => $customerName,
            'amount' => $amount,
            'currency' => $currency,
            'transactionRef' => $transactionRef,
            'paymentDescription' => $paymentDescription,
            'redirectUrl' => $redirectUrl,
            'hash' => $hash
        ];
        
        return [
            'success' => true,
            'transaction_ref' => $transactionRef,
            'hash' => $hash,
            'payment_url' => $this->baseUrl . '/api/v1/transactions',
            'payload' => $payload,
            'checkout_url' => $this->baseUrl . '/webpay?txref=' . $transactionRef . '&hash=' . $hash
        ];
    }
    
    /**
     * Verify transaction status
     */
    public function verifyTransaction($transactionRef) {
        $amount = 0; // Amount needed for hash generation
        $hash = $this->generateTransactionHash($transactionRef, $amount);
        
        $url = $this->baseUrl . '/api/v1/transactions/' . $transactionRef . '/status';
        
        $headers = [
            'Authorization: Basic ' . base64_encode($this->merchantCode . ':' . $this->secretKey),
            'Content-Type: application/json'
        ];
        
        $response = $this->makeRequest('GET', $url, [], $headers);
        
        if ($response && isset($response['data'])) {
            $transactionData = $response['data'];
            
            // Verify the response hash
            $responseHash = $transactionData['hash'] ?? '';
            $expectedHash = $this->generateTransactionHash($transactionRef, $transactionData['amount'] ?? 0);
            
            if ($responseHash === $expectedHash) {
                return [
                    'success' => true,
                    'status' => $transactionData['status'] ?? 'unknown',
                    'amount' => ($transactionData['amount'] ?? 0) / 100, // Convert back from kobo
                    'currency' => $transactionData['currency'] ?? 'NGN',
                    'payment_method' => $transactionData['paymentMethod'] ?? 'card',
                    'transaction_date' => $transactionData['transactionDate'] ?? '',
                    'response_code' => $transactionData['responseCode'] ?? '',
                    'response_message' => $transactionData['responseMessage'] ?? ''
                ];
            }
        }
        
        return ['success' => false, 'error' => 'Transaction verification failed'];
    }
    
    /**
     * Process refund
     */
    public function processRefund($transactionRef, $refundAmount, $reason = '') {
        $url = $this->baseUrl . '/api/v1/transactions/refund';
        
        $payload = [
            'transactionRef' => $transactionRef,
            'refundAmount' => $refundAmount * 100, // Convert to kobo
            'reason' => $reason
        ];
        
        $headers = [
            'Authorization: Basic ' . base64_encode($this->merchantCode . ':' . $this->secretKey),
            'Content-Type: application/json'
        ];
        
        $response = $this->makeRequest('POST', $url, $payload, $headers);
        
        if ($response && isset($response['data'])) {
            return [
                'success' => true,
                'refund_ref' => $response['data']['refundReference'] ?? '',
                'status' => $response['data']['status'] ?? 'pending',
                'message' => $response['data']['message'] ?? 'Refund initiated'
            ];
        }
        
        return ['success' => false, 'error' => 'Refund failed'];
    }
    
    /**
     * Get supported payment methods for African countries
     */
    public function getSupportedPaymentMethods($country = 'NG') {
        $methods = [
            'NG' => [
                'card' => ['visa', 'mastercard', 'verve'],
                'bank_transfer' => true,
                'ussd' => true,
                'wallet' => ['paga', 'opay', 'palmpay']
            ],
            'GH' => [
                'card' => ['visa', 'mastercard'],
                'mobile_money' => ['mtn', 'airteltigo', 'vodafone'],
                'bank_transfer' => true
            ],
            'KE' => [
                'card' => ['visa', 'mastercard'],
                'mobile_money' => ['mpesa', 'airtel_money', 'tkash'],
                'bank_transfer' => true
            ],
            'ZA' => [
                'card' => ['visa', 'mastercard'],
                'bank_transfer' => true,
                'instant_eft' => true
            ],
            'CI' => [
                'card' => ['visa', 'mastercard'],
                'mobile_money' => ['orange_money', 'mtn_money'],
                'bank_transfer' => true
            ],
            'SN' => [
                'card' => ['visa', 'mastercard'],
                'mobile_money' => ['orange_money', 'wave'],
                'bank_transfer' => true
            ]
        ];
        
        return $methods[$country] ?? $methods['NG'];
    }
    
    /**
     * Generate unique transaction reference
     */
    private function generateTransactionRef() {
        return 'ACP_' . time() . '_' . substr(uniqid(), -6);
    }
    
    /**
     * Make HTTP request to Interswitch API
     */
    private function makeRequest($method, $url, $data = [], $headers = []) {
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            return json_decode($response, true);
        }
        
        return false;
    }
    
    /**
     * Get exchange rates for African currencies
     */
    public function getExchangeRates() {
        // Mock exchange rates - in production, fetch from Interswitch API
        return [
            'NGN' => 410.50,  // Nigerian Naira
            'GHS' => 6.20,    // Ghanaian Cedi
            'KES' => 115.25,  // Kenyan Shilling
            'ZAR' => 15.75,   // South African Rand
            'XOF' => 605.50,  // West African CFA Franc
            'XAF' => 605.50,  // Central African CFA Franc
            'TZS' => 2335.00, // Tanzanian Shilling
            'UGX' => 3725.00, // Ugandan Shilling
            'ZMW' => 22.50,   // Zambian Kwacha
            'BWP' => 13.25,   // Botswana Pula
            'MZN' => 64.75,   // Mozambican Metical
            'AOA' => 445.00,  // Angolan Kwanza
            'GMD' => 50.25,   // Gambian Dalasi
            'SLL' => 14250.00 // Sierra Leonean Leone
        ];
    }
    
    /**
     * Validate payment data
     */
    public function validatePaymentData($data) {
        $errors = [];
        
        if (empty($data['amount']) || $data['amount'] <= 0) {
            $errors[] = 'Valid amount is required';
        }
        
        if (empty($data['customer_email']) || !filter_var($data['customer_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid customer email is required';
        }
        
        if (empty($data['currency'])) {
            $errors[] = 'Currency is required';
        }
        
        if (empty($data['redirect_url'])) {
            $errors[] = 'Redirect URL is required';
        }
        
        return $errors;
    }
    
    /**
     * Get payment form HTML
     */
    public function getPaymentForm($transactionData) {
        $transactionRef = $transactionData['transaction_ref'];
        $hash = $transactionData['hash'];
        $amount = $transactionData['amount'] * 100;
        $currency = $transactionData['currency'] ?? 'NGN';
        $customerEmail = $transactionData['customer_email'];
        $customerName = $transactionData['customer_name'] ?? '';
        $redirectUrl = $transactionData['redirect_url'];
        
        $form = '
        <form id="interswitchForm" method="POST" action="' . $this->baseUrl . '/webpay">
            <input type="hidden" name="merchant_code" value="' . $this->merchantCode . '">
            <input type="hidden" name="pay_item_id" value="' . $this->paymentItemId . '">
            <input type="hidden" name="amount" value="' . $amount . '">
            <input type="hidden" name="currency" value="' . $currency . '">
            <input type="hidden" name="txn_ref" value="' . $transactionRef . '">
            <input type="hidden" name="hash" value="' . $hash . '">
            <input type="hidden" name="customer_email" value="' . $customerEmail . '">
            <input type="hidden" name="customer_name" value="' . $customerName . '">
            <input type="hidden" name="redirect_url" value="' . $redirectUrl . '">
        </form>';
        
        return $form;
    }
}
?>
