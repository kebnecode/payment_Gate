<?php
/**
 * Advanced GraphQL API
 * Provides flexible and efficient API access for developers
 */

require_once '../config/database.php';
require_once '../config/translations.php';

// Enable CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

class GraphQLAPI {
    private $db;
    private $schema;
    private $resolvers;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->initializeSchema();
        $this->initializeResolvers();
    }
    
    /**
     * Initialize GraphQL schema
     */
    private function initializeSchema() {
        $this->schema = [
            'query' => [
                'user' => 'User',
                'users' => '[User]',
                'transaction' => 'Transaction',
                'transactions' => '[Transaction]',
                'customer' => 'Customer',
                'customers' => '[Customer]',
                'subscription' => 'Subscription',
                'subscriptions' => '[Subscription]',
                'invoice' => 'Invoice',
                'invoices' => '[Invoice]',
                'paymentLink' => 'PaymentLink',
                'paymentLinks' => '[PaymentLink]',
                'analytics' => 'Analytics',
                'exchangeRates' => '[ExchangeRate]',
                'blockchainAnalytics' => 'BlockchainAnalytics'
            ],
            'mutation' => [
                'createPaymentLink' => 'PaymentLink',
                'updatePaymentLink' => 'PaymentLink',
                'deletePaymentLink' => 'Boolean',
                'createCustomer' => 'Customer',
                'updateCustomer' => 'Customer',
                'deleteCustomer' => 'Boolean',
                'createSubscription' => 'Subscription',
                'updateSubscription' => 'Subscription',
                'cancelSubscription' => 'Subscription',
                'createInvoice' => 'Invoice',
                'sendInvoice' => 'Invoice',
                'markInvoicePaid' => 'Invoice',
                'processRefund' => 'Refund',
                'approveRefund' => 'Refund',
                'rejectRefund' => 'Refund'
            ],
            'subscription' => [
                'transactionUpdates' => 'Transaction',
                'paymentUpdates' => 'PaymentUpdate',
                'analyticsUpdates' => 'Analytics'
            ]
        ];
    }
    
    /**
     * Initialize resolvers
     */
    private function initializeResolvers() {
        $this->resolvers = [
            'Query' => [
                'user' => [$this, 'resolveUser'],
                'users' => [$this, 'resolveUsers'],
                'transaction' => [$this, 'resolveTransaction'],
                'transactions' => [$this, 'resolveTransactions'],
                'customer' => [$this, 'resolveCustomer'],
                'customers' => [$this, 'resolveCustomers'],
                'subscription' => [$this, 'resolveSubscription'],
                'subscriptions' => [$this, 'resolveSubscriptions'],
                'invoice' => [$this, 'resolveInvoice'],
                'invoices' => [$this, 'resolveInvoices'],
                'paymentLink' => [$this, 'resolvePaymentLink'],
                'paymentLinks' => [$this, 'resolvePaymentLinks'],
                'analytics' => [$this, 'resolveAnalytics'],
                'exchangeRates' => [$this, 'resolveExchangeRates'],
                'blockchainAnalytics' => [$this, 'resolveBlockchainAnalytics']
            ],
            'Mutation' => [
                'createPaymentLink' => [$this, 'resolveCreatePaymentLink'],
                'updatePaymentLink' => [$this, 'resolveUpdatePaymentLink'],
                'deletePaymentLink' => [$this, 'resolveDeletePaymentLink'],
                'createCustomer' => [$this, 'resolveCreateCustomer'],
                'updateCustomer' => [$this, 'resolveUpdateCustomer'],
                'deleteCustomer' => [$this, 'resolveDeleteCustomer'],
                'createSubscription' => [$this, 'resolveCreateSubscription'],
                'updateSubscription' => [$this, 'resolveUpdateSubscription'],
                'cancelSubscription' => [$this, 'resolveCancelSubscription'],
                'createInvoice' => [$this, 'resolveCreateInvoice'],
                'sendInvoice' => [$this, 'resolveSendInvoice'],
                'markInvoicePaid' => [$this, 'resolveMarkInvoicePaid'],
                'processRefund' => [$this, 'resolveProcessRefund'],
                'approveRefund' => [$this, 'resolveApproveRefund'],
                'rejectRefund' => [$this, 'resolveRejectRefund']
            ]
        ];
    }
    
    /**
     * Handle GraphQL request
     */
    public function handleRequest() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['query'])) {
            $this->sendError('Invalid GraphQL query');
            return;
        }
        
        $query = $input['query'];
        $variables = $input['variables'] ?? [];
        $operationName = $input['operationName'] ?? null;
        
        try {
            $result = $this->executeQuery($query, $variables, $operationName);
            $this->sendResponse($result);
        } catch (Exception $e) {
            $this->sendError($e->getMessage());
        }
    }
    
    /**
     * Execute GraphQL query
     */
    private function executeQuery($query, $variables, $operationName) {
        // Parse query (simplified parser for demonstration)
        $parsedQuery = $this->parseQuery($query);
        
        if ($operationName) {
            $operation = $parsedQuery['operations'][$operationName] ?? null;
        } else {
            $operation = $parsedQuery['operations'][array_key_first($parsedQuery['operations'])] ?? null;
        }
        
        if (!$operation) {
            throw new Exception('Operation not found');
        }
        
        return $this->executeOperation($operation, $variables);
    }
    
    /**
     * Execute GraphQL operation
     */
    private function executeOperation($operation, $variables) {
        $type = $operation['type']; // query or mutation
        $field = $operation['field'];
        $args = $this->resolveArguments($operation['arguments'], $variables);
        
        if (!isset($this->resolvers[ucfirst($type)][$field])) {
            throw new Exception("Field {$field} not found");
        }
        
        $resolver = $this->resolvers[ucfirst($type)][$field];
        
        // Authenticate user
        $userId = $this->authenticate();
        
        return call_user_func($resolver, $args, $userId);
    }
    
    /**
     * Resolve user query
     */
    public function resolveUser($args, $userId) {
        if (!$userId) {
            throw new Exception('Authentication required');
        }
        
        $sql = "SELECT id, name, email, role, status, created_at, updated_at 
                FROM users WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $userId);
        $stmt->execute();
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            throw new Exception('User not found');
        }
        
        return $this->formatUser($user);
    }
    
    /**
     * Resolve transactions query
     */
    public function resolveTransactions($args, $userId) {
        if (!$userId) {
            throw new Exception('Authentication required');
        }
        
        $limit = $args['limit'] ?? 50;
        $offset = $args['offset'] ?? 0;
        $status = $args['status'] ?? null;
        $paymentMethod = $args['paymentMethod'] ?? null;
        
        $sql = "SELECT t.*, c.name as customer_name, c.email as customer_email
                FROM transactions t
                LEFT JOIN customers c ON t.customer_id = c.id
                WHERE t.user_id = :user_id";
        
        $params = [':user_id' => $userId];
        
        if ($status) {
            $sql .= " AND t.status = :status";
            $params[':status'] = $status;
        }
        
        if ($paymentMethod) {
            $sql .= " AND t.payment_method = :payment_method";
            $params[':payment_method'] = $paymentMethod;
        }
        
        $sql .= " ORDER BY t.created_at DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        
        $stmt->execute();
        
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return array_map([$this, 'formatTransaction'], $transactions);
    }
    
    /**
     * Resolve customers query
     */
    public function resolveCustomers($args, $userId) {
        if (!$userId) {
            throw new Exception('Authentication required');
        }
        
        $limit = $args['limit'] ?? 50;
        $offset = $args['offset'] ?? 0;
        $search = $args['search'] ?? null;
        
        $sql = "SELECT c.*, 
                       COUNT(t.id) as transaction_count,
                       COALESCE(SUM(t.amount), 0) as total_spent
                FROM customers c
                LEFT JOIN transactions t ON c.id = t.customer_id
                WHERE c.user_id = :user_id";
        
        $params = [':user_id' => $userId];
        
        if ($search) {
            $sql .= " AND (c.name LIKE :search OR c.email LIKE :search)";
            $searchParam = '%' . $search . '%';
            $params[':search'] = $searchParam;
        }
        
        $sql .= " GROUP BY c.id ORDER BY c.created_at DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        
        $stmt->execute();
        
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return array_map([$this, 'formatCustomer'], $customers);
    }
    
    /**
     * Resolve analytics query
     */
    public function resolveAnalytics($args, $userId) {
        if (!$userId) {
            throw new Exception('Authentication required');
        }
        
        $timeframe = $args['timeframe'] ?? '30d';
        $days = $this->convertTimeframeToDays($timeframe);
        
        // Revenue analytics
        $revenueSql = "SELECT 
                          SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_revenue,
                          COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_transactions,
                          COUNT(*) as total_transactions,
                          AVG(amount) as avg_transaction_amount
                       FROM transactions 
                       WHERE user_id = :user_id AND created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)";
        
        $stmt = $this->db->prepare($revenueSql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':days', $days);
        $stmt->execute();
        
        $revenue = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Customer analytics
        $customerSql = "SELECT 
                           COUNT(*) as total_customers,
                           COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL :days DAY) THEN 1 END) as new_customers
                        FROM customers 
                        WHERE user_id = :user_id";
        
        $stmt = $this->db->prepare($customerSql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':days', $days);
        $stmt->execute();
        
        $customers = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Payment method breakdown
        $paymentSql = "SELECT payment_method, COUNT(*) as count, SUM(amount) as total
                       FROM transactions 
                       WHERE user_id = :user_id AND created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                       GROUP BY payment_method";
        
        $stmt = $this->db->prepare($paymentSql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':days', $days);
        $stmt->execute();
        
        $paymentMethods = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'revenue' => $revenue,
            'customers' => $customers,
            'paymentMethods' => $paymentMethods,
            'timeframe' => $timeframe,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Resolve create payment link mutation
     */
    public function resolveCreatePaymentLink($args, $userId) {
        if (!$userId) {
            throw new Exception('Authentication required');
        }
        
        $required = ['title', 'amount', 'currency'];
        foreach ($required as $field) {
            if (!isset($args[$field])) {
                throw new Exception("Field {$field} is required");
            }
        }
        
        $sql = "INSERT INTO payment_links 
                (user_id, title, description, amount, currency, payment_methods, 
                 redirect_url, webhook_url, status, created_at) 
                VALUES (:user_id, :title, :description, :amount, :currency, :payment_methods, 
                       :redirect_url, :webhook_url, 'active', NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':title', $args['title']);
        $stmt->bindParam(':description', $args['description'] ?? '');
        $stmt->bindParam(':amount', $args['amount']);
        $stmt->bindParam(':currency', $args['currency']);
        $stmt->bindParam(':payment_methods', json_encode($args['paymentMethods'] ?? ['crypto', 'card']));
        $stmt->bindParam(':redirect_url', $args['redirectUrl'] ?? '');
        $stmt->bindParam(':webhook_url', $args['webhookUrl'] ?? '');
        
        $stmt->execute();
        
        $paymentLinkId = $this->db->lastInsertId();
        
        // Return the created payment link
        return $this->resolvePaymentLink(['id' => $paymentLinkId], $userId);
    }
    
    /**
     * Resolve create customer mutation
     */
    public function resolveCreateCustomer($args, $userId) {
        if (!$userId) {
            throw new Exception('Authentication required');
        }
        
        $required = ['name', 'email'];
        foreach ($required as $field) {
            if (!isset($args[$field])) {
                throw new Exception("Field {$field} is required");
            }
        }
        
        // Check if customer already exists
        $checkSql = "SELECT id FROM customers WHERE user_id = :user_id AND email = :email";
        $stmt = $this->db->prepare($checkSql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':email', $args['email']);
        $stmt->execute();
        
        if ($stmt->fetch()) {
            throw new Exception('Customer with this email already exists');
        }
        
        $sql = "INSERT INTO customers 
                (user_id, name, email, phone, address, city, country, postal_code, 
                 metadata, status, created_at) 
                VALUES (:user_id, :name, :email, :phone, :address, :city, :country, :postal_code, 
                       :metadata, 'active', NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':name', $args['name']);
        $stmt->bindParam(':email', $args['email']);
        $stmt->bindParam(':phone', $args['phone'] ?? '');
        $stmt->bindParam(':address', $args['address'] ?? '');
        $stmt->bindParam(':city', $args['city'] ?? '');
        $stmt->bindParam(':country', $args['country'] ?? '');
        $stmt->bindParam(':postal_code', $args['postalCode'] ?? '');
        $stmt->bindParam(':metadata', json_encode($args['metadata'] ?? []));
        
        $stmt->execute();
        
        $customerId = $this->db->lastInsertId();
        
        // Return the created customer
        return $this->resolveCustomer(['id' => $customerId], $userId);
    }
    
    /**
     * Authenticate request
     */
    private function authenticate() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        
        if (!$authHeader || !preg_match('/Bearer\s+(.*)$/', $authHeader, $matches)) {
            return null;
        }
        
        $token = $matches[1];
        
        // Validate JWT token (simplified for demonstration)
        try {
            $payload = $this->validateJWT($token);
            return $payload['user_id'] ?? null;
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Validate JWT token
     */
    private function validateJWT($token) {
        // Simplified JWT validation - in production, use proper JWT library
        $parts = explode('.', $token);
        
        if (count($parts) !== 3) {
            throw new Exception('Invalid token format');
        }
        
        $payload = json_decode(base64_decode($parts[1]), true);
        
        if (!$payload || !isset($payload['user_id']) || !isset($payload['exp'])) {
            throw new Exception('Invalid token payload');
        }
        
        if ($payload['exp'] < time()) {
            throw new Exception('Token expired');
        }
        
        return $payload;
    }
    
    /**
     * Parse GraphQL query (simplified)
     */
    private function parseQuery($query) {
        // This is a very simplified parser for demonstration
        // In production, use a proper GraphQL parser
        
        $operations = [];
        
        // Extract operation type and field
        if (preg_match('/(query|mutation)\s*(\w+)?\s*\{([^}]+)\}/', $query, $matches)) {
            $type = $matches[1];
            $operationName = $matches[2] ?? 'default';
            $field = trim(explode('(', $matches[3])[0]);
            
            $operations[$operationName] = [
                'type' => $type,
                'field' => $field,
                'arguments' => $this->extractArguments($matches[3])
            ];
        }
        
        return ['operations' => $operations];
    }
    
    /**
     * Extract arguments from query
     */
    private function extractArguments($queryString) {
        $args = [];
        
        if (preg_match('/\(([^)]+)\)/', $queryString, $matches)) {
            $argString = $matches[1];
            
            // Simple argument parsing
            preg_match_all('/(\w+):\s*([^,]+)/', $argString, $matches);
            
            for ($i = 0; $i < count($matches[1]); $i++) {
                $value = trim($matches[2][$i], '"\'');
                $args[$matches[1][$i]] = is_numeric($value) ? (float)$value : $value;
            }
        }
        
        return $args;
    }
    
    /**
     * Resolve arguments with variables
     */
    private function resolveArguments($args, $variables) {
        $resolved = [];
        
        foreach ($args as $key => $value) {
            if (is_string($value) && strpos($value, '$') === 0) {
                $varName = substr($value, 1);
                $resolved[$key] = $variables[$varName] ?? null;
            } else {
                $resolved[$key] = $value;
            }
        }
        
        return $resolved;
    }
    
    /**
     * Format user data
     */
    private function formatUser($user) {
        return [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'status' => $user['status'],
            'createdAt' => $user['created_at'],
            'updatedAt' => $user['updated_at']
        ];
    }
    
    /**
     * Format transaction data
     */
    private function formatTransaction($transaction) {
        return [
            'id' => $transaction['id'],
            'paymentLinkId' => $transaction['payment_link_id'],
            'customerId' => $transaction['customer_id'],
            'customerName' => $transaction['customer_name'],
            'customerEmail' => $transaction['customer_email'],
            'amount' => (float)$transaction['amount'],
            'currency' => $transaction['currency'],
            'paymentMethod' => $transaction['payment_method'],
            'cryptoType' => $transaction['crypto_type'],
            'status' => $transaction['status'],
            'txHash' => $transaction['tx_hash'],
            'confirmations' => $transaction['confirmations'],
            'createdAt' => $transaction['created_at'],
            'updatedAt' => $transaction['updated_at']
        ];
    }
    
    /**
     * Format customer data
     */
    private function formatCustomer($customer) {
        return [
            'id' => $customer['id'],
            'name' => $customer['name'],
            'email' => $customer['email'],
            'phone' => $customer['phone'],
            'address' => $customer['address'],
            'city' => $customer['city'],
            'country' => $customer['country'],
            'postalCode' => $customer['postal_code'],
            'status' => $customer['status'],
            'transactionCount' => (int)$customer['transaction_count'],
            'totalSpent' => (float)$customer['total_spent'],
            'createdAt' => $customer['created_at'],
            'updatedAt' => $customer['updated_at']
        ];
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
     * Send GraphQL response
     */
    private function sendResponse($data) {
        header('Content-Type: application/json');
        echo json_encode([
            'data' => $data,
            'errors' => []
        ]);
    }
    
    /**
     * Send error response
     */
    private function sendError($message) {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode([
            'data' => null,
            'errors' => [
                [
                    'message' => $message,
                    'locations' => [],
                    'path' => []
                ]
            ]
        ]);
    }
}

// Handle the request
$api = new GraphQLAPI();
$api->handleRequest();
?>
