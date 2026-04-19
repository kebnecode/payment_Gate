<?php
/**
 * Real-time WebSocket Server for Payment Processing
 * Handles live payment updates, notifications, and real-time analytics
 */

class WebSocketServer {
    private $clients = [];
    private $server;
    private $port = 8080;
    private $host = '0.0.0.0';
    
    public function __construct() {
        $this->server = new swoole_websocket_server($this->host, $this->port);
        
        $this->server->on('open', [$this, 'onOpen']);
        $this->server->on('message', [$this, 'onMessage']);
        $this->server->on('close', [$this, 'onClose']);
        $this->server->on('workerStart', [$this, 'onWorkerStart']);
    }
    
    /**
     * Handle new WebSocket connection
     */
    public function onOpen($server, $request) {
        $clientId = $request->fd;
        $userId = $this->authenticateConnection($request);
        
        if ($userId) {
            $this->clients[$clientId] = [
                'user_id' => $userId,
                'connected_at' => time(),
                'subscriptions' => [],
                'last_ping' => time()
            ];
            
            // Send welcome message
            $this->sendToClient($clientId, [
                'type' => 'connection_established',
                'data' => [
                    'client_id' => $clientId,
                    'server_time' => time(),
                    'features' => ['live_payments', 'notifications', 'analytics']
                ]
            ]);
            
            // Join user-specific room
            $this->joinRoom($clientId, 'user_' . $userId);
        } else {
            $server->close($clientId);
        }
    }
    
    /**
     * Handle WebSocket messages
     */
    public function onMessage($server, $frame) {
        $clientId = $frame->fd;
        $message = json_decode($frame->data, true);
        
        if (!$message || !isset($message['type'])) {
            return;
        }
        
        switch ($message['type']) {
            case 'subscribe':
                $this->handleSubscription($clientId, $message['data']);
                break;
                
            case 'unsubscribe':
                $this->handleUnsubscription($clientId, $message['data']);
                break;
                
            case 'ping':
                $this->handlePing($clientId);
                break;
                
            case 'get_transaction_status':
                $this->handleTransactionStatus($clientId, $message['data']);
                break;
                
            case 'get_analytics':
                $this->handleAnalyticsRequest($clientId, $message['data']);
                break;
                
            case 'notification_ack':
                $this->handleNotificationAck($clientId, $message['data']);
                break;
        }
    }
    
    /**
     * Handle WebSocket disconnection
     */
    public function onClose($server, $clientId) {
        if (isset($this->clients[$clientId])) {
            unset($this->clients[$clientId]);
        }
    }
    
    /**
     * Handle worker start (for periodic tasks)
     */
    public function onWorkerStart($server) {
        // Start periodic tasks
        $server->tick(30000, function() use ($server) {
            $this->checkClientHeartbeats();
        });
        
        $server->tick(10000, function() use ($server) {
            $this->processPendingTransactions();
        });
        
        $server->tick(60000, function() use ($server) {
            $this->broadcastAnalytics();
        });
    }
    
    /**
     * Start the WebSocket server
     */
    public function start() {
        echo "WebSocket server started on {$this->host}:{$this->port}\n";
        $this->server->start();
    }
    
    /**
     * Handle subscription to events
     */
    private function handleSubscription($clientId, $data) {
        if (!isset($this->clients[$clientId])) {
            return;
        }
        
        $userId = $this->clients[$clientId]['user_id'];
        $event = $data['event'];
        $filters = $data['filters'] ?? [];
        
        // Validate subscription
        if ($this->validateSubscription($userId, $event)) {
            $this->clients[$clientId]['subscriptions'][$event] = $filters;
            
            // Join appropriate room
            $this->joinRoom($clientId, $event);
            
            $this->sendToClient($clientId, [
                'type' => 'subscription_confirmed',
                'data' => [
                    'event' => $event,
                    'filters' => $filters
                ]
            ]);
        }
    }
    
    /**
     * Broadcast payment update to relevant clients
     */
    public function broadcastPaymentUpdate($transactionData) {
        $message = [
            'type' => 'payment_update',
            'data' => [
                'transaction_id' => $transactionData['transaction_id'],
                'status' => $transactionData['status'],
                'amount' => $transactionData['amount'],
                'currency' => $transactionData['currency'],
                'crypto_type' => $transactionData['crypto_type'],
                'confirmations' => $transactionData['confirmations'] ?? 0,
                'timestamp' => time(),
                'customer_email' => $transactionData['customer_email'],
                'payment_link_id' => $transactionData['payment_link_id']
            ]
        ];
        
        // Send to user-specific room
        $this->broadcastToRoom('user_' . $transactionData['user_id'], $message);
        
        // Send to payment link room if applicable
        if ($transactionData['payment_link_id']) {
            $this->broadcastToRoom('payment_link_' . $transactionData['payment_link_id'], $message);
        }
        
        // Send to transaction-specific room
        $this->broadcastToRoom('transaction_' . $transactionData['transaction_id'], $message);
    }
    
    /**
     * Broadcast notification to user
     */
    public function broadcastNotification($userId, $notification) {
        $message = [
            'type' => 'notification',
            'data' => [
                'id' => $notification['id'],
                'title' => $notification['title'],
                'message' => $notification['message'],
                'type' => $notification['type'], // success, warning, error, info
                'timestamp' => time(),
                'action_required' => $notification['action_required'] ?? false,
                'actions' => $notification['actions'] ?? []
            ]
        ];
        
        $this->broadcastToRoom('user_' . $userId, $message);
    }
    
    /**
     * Broadcast analytics update
     */
    public function broadcastAnalytics() {
        $analyticsData = $this->getRealTimeAnalytics();
        
        $message = [
            'type' => 'analytics_update',
            'data' => $analyticsData
        ];
        
        $this->broadcastToAll($message);
    }
    
    /**
     * Handle transaction status request
     */
    private function handleTransactionStatus($clientId, $data) {
        $transactionId = $data['transaction_id'];
        
        // Get transaction status from database
        $status = $this->getTransactionStatus($transactionId);
        
        $this->sendToClient($clientId, [
            'type' => 'transaction_status_response',
            'data' => $status
        ]);
    }
    
    /**
     * Handle analytics request
     */
    private function handleAnalyticsRequest($clientId, $data) {
        $userId = $this->clients[$clientId]['user_id'];
        $timeframe = $data['timeframe'] ?? '1h';
        $metrics = $data['metrics'] ?? ['revenue', 'transactions', 'customers'];
        
        $analytics = $this->getAnalytics($userId, $timeframe, $metrics);
        
        $this->sendToClient($clientId, [
            'type' => 'analytics_response',
            'data' => $analytics
        ]);
    }
    
    /**
     * Send message to specific client
     */
    private function sendToClient($clientId, $message) {
        $this->server->push($clientId, json_encode($message));
    }
    
    /**
     * Broadcast to all clients
     */
    private function broadcastToAll($message) {
        foreach ($this->clients as $clientId => $client) {
            $this->sendToClient($clientId, $message);
        }
    }
    
    /**
     * Broadcast to specific room
     */
    private function broadcastToRoom($room, $message) {
        // In production, use proper room management
        // For now, send to all clients subscribed to the room
        foreach ($this->clients as $clientId => $client) {
            if (in_array($room, $client['subscriptions'])) {
                $this->sendToClient($clientId, $message);
            }
        }
    }
    
    /**
     * Join room
     */
    private function joinRoom($clientId, $room) {
        if (!isset($this->clients[$clientId])) {
            return;
        }
        
        $this->clients[$clientId]['subscriptions'][] = $room;
    }
    
    /**
     * Authenticate WebSocket connection
     */
    private function authenticateConnection($request) {
        // Extract token from headers or query parameters
        $token = $request->header['authorization'] ?? $request->get['token'] ?? null;
        
        if (!$token) {
            return null;
        }
        
        // Validate token and get user ID
        return $this->validateToken($token);
    }
    
    /**
     * Validate authentication token
     */
    private function validateToken($token) {
        // In production, validate JWT or session token
        // For now, return mock user ID
        return 1; // Mock user ID
    }
    
    /**
     * Validate subscription
     */
    private function validateSubscription($userId, $event) {
        $allowedEvents = [
            'payments',
            'transactions',
            'notifications',
            'analytics',
            'fraud_alerts',
            'system_updates'
        ];
        
        return in_array($event, $allowedEvents);
    }
    
    /**
     * Check client heartbeats
     */
    private function checkClientHeartbeats() {
        $currentTime = time();
        
        foreach ($this->clients as $clientId => $client) {
            if ($currentTime - $client['last_ping'] > 60) { // 60 seconds timeout
                $this->server->close($clientId);
                unset($this->clients[$clientId]);
            }
        }
    }
    
    /**
     * Process pending transactions
     */
    private function processPendingTransactions() {
        // Get pending transactions from database
        $pendingTransactions = $this->getPendingTransactions();
        
        foreach ($pendingTransactions as $transaction) {
            // Check blockchain status
            $status = $this->checkBlockchainStatus($transaction);
            
            if ($status['status'] !== $transaction['status']) {
                // Update transaction
                $this->updateTransactionStatus($transaction['id'], $status);
                
                // Broadcast update
                $this->broadcastPaymentUpdate(array_merge($transaction, $status));
            }
        }
    }
    
    /**
     * Get real-time analytics
     */
    private function getRealTimeAnalytics() {
        // Mock implementation - in production, fetch from database
        return [
            'active_users' => count($this->clients),
            'pending_transactions' => rand(5, 20),
            'confirmed_transactions_last_hour' => rand(50, 200),
            'total_volume_last_hour' => rand(1000, 10000),
            'average_confirmation_time' => rand(120, 600),
            'network_status' => 'healthy',
            'server_load' => rand(20, 80)
        ];
    }
    
    /**
     * Get transaction status
     */
    private function getTransactionStatus($transactionId) {
        // Mock implementation - in production, fetch from database
        return [
            'transaction_id' => $transactionId,
            'status' => 'confirmed',
            'confirmations' => rand(1, 100),
            'created_at' => date('Y-m-d H:i:s', time() - rand(3600, 86400)),
            'updated_at' => date('Y-m-d H:i:s'),
            'amount' => rand(100, 1000),
            'currency' => 'USD'
        ];
    }
    
    /**
     * Get analytics data
     */
    private function getAnalytics($userId, $timeframe, $metrics) {
        // Mock implementation - in production, fetch from database
        $analytics = [];
        
        foreach ($metrics as $metric) {
            switch ($metric) {
                case 'revenue':
                    $analytics['revenue'] = [
                        'current' => rand(1000, 10000),
                        'previous' => rand(800, 8000),
                        'growth' => rand(-20, 50)
                    ];
                    break;
                    
                case 'transactions':
                    $analytics['transactions'] = [
                        'count' => rand(50, 200),
                        'success_rate' => rand(85, 99),
                        'average_amount' => rand(50, 500)
                    ];
                    break;
                    
                case 'customers':
                    $analytics['customers'] = [
                        'active' => rand(100, 1000),
                        'new' => rand(5, 50),
                        'retention_rate' => rand(70, 95)
                    ];
                    break;
            }
        }
        
        return $analytics;
    }
    
    /**
     * Get pending transactions
     */
    private function getPendingTransactions() {
        // Mock implementation - in production, fetch from database
        return [];
    }
    
    /**
     * Check blockchain status
     */
    private function checkBlockchainStatus($transaction) {
        // Mock implementation - in production, query blockchain APIs
        return [
            'status' => 'confirmed',
            'confirmations' => rand(1, 100),
            'block_number' => rand(700000, 800000)
        ];
    }
    
    /**
     * Update transaction status
     */
    private function updateTransactionStatus($transactionId, $status) {
        // Mock implementation - in production, update database
    }
}

// WebSocket client class for frontend integration
class WebSocketClient {
    private $socket;
    private $url;
    private $callbacks = [];
    private $reconnectAttempts = 0;
    private $maxReconnectAttempts = 5;
    
    public function __construct($url = 'ws://localhost:8080') {
        $this->url = $url;
        $this->connect();
    }
    
    public function connect() {
        try {
            $this->socket = new WebSocket($this->url);
            $this->socket->onopen = [$this, 'onOpen'];
            $this->socket->onmessage = [$this, 'onMessage'];
            $this->socket->onclose = [$this, 'onClose'];
            $this->socket->onerror = [$this, 'onError'];
        } catch (Exception $e) {
            $this->handleError($e);
        }
    }
    
    public function onOpen($event) {
        echo "Connected to WebSocket server\n";
        $this->reconnectAttempts = 0;
        
        // Send authentication
        $this->send([
            'type' => 'auth',
            'token' => $this->getAuthToken()
        ]);
    }
    
    public function onMessage($event) {
        $message = json_decode($event->data, true);
        
        if (!$message || !isset($message['type'])) {
            return;
        }
        
        $this->handleMessage($message);
    }
    
    public function onClose($event) {
        echo "WebSocket connection closed\n";
        $this->attemptReconnect();
    }
    
    public function onError($error) {
        echo "WebSocket error: " . $error->message . "\n";
    }
    
    public function send($message) {
        if ($this->socket && $this->socket->readyState === WebSocket::OPEN) {
            $this->socket->send(json_encode($message));
        }
    }
    
    public function subscribe($event, $filters = []) {
        $this->send([
            'type' => 'subscribe',
            'data' => [
                'event' => $event,
                'filters' => $filters
            ]
        ]);
    }
    
    public function unsubscribe($event) {
        $this->send([
            'type' => 'unsubscribe',
            'data' => [
                'event' => $event
            ]
        ]);
    }
    
    public function getTransactionStatus($transactionId) {
        $this->send([
            'type' => 'get_transaction_status',
            'data' => [
                'transaction_id' => $transactionId
            ]
        ]);
    }
    
    public function getAnalytics($timeframe = '1h', $metrics = ['revenue', 'transactions']) {
        $this->send([
            'type' => 'get_analytics',
            'data' => [
                'timeframe' => $timeframe,
                'metrics' => $metrics
            ]
        ]);
    }
    
    public function on($event, $callback) {
        $this->callbacks[$event] = $callback;
    }
    
    private function handleMessage($message) {
        $type = $message['type'];
        
        if (isset($this->callbacks[$type])) {
            call_user_func($this->callbacks[$type], $message['data']);
        }
        
        // Handle built-in message types
        switch ($type) {
            case 'payment_update':
                $this->handlePaymentUpdate($message['data']);
                break;
                
            case 'notification':
                $this->handleNotification($message['data']);
                break;
                
            case 'analytics_update':
                $this->handleAnalyticsUpdate($message['data']);
                break;
        }
    }
    
    private function handlePaymentUpdate($data) {
        // Update UI with new payment status
        if (isset($this->callbacks['payment_update'])) {
            call_user_func($this->callbacks['payment_update'], $data);
        }
    }
    
    private function handleNotification($data) {
        // Show notification to user
        if (isset($this->callbacks['notification'])) {
            call_user_func($this->callbacks['notification'], $data);
        }
    }
    
    private function handleAnalyticsUpdate($data) {
        // Update analytics dashboard
        if (isset($this->callbacks['analytics_update'])) {
            call_user_func($this->callbacks['analytics_update'], $data);
        }
    }
    
    private function attemptReconnect() {
        if ($this->reconnectAttempts < $this->maxReconnectAttempts) {
            $this->reconnectAttempts++;
            echo "Attempting to reconnect ({$this->reconnectAttempts}/{$this->maxReconnectAttempts})\n";
            
            setTimeout(function() {
                $this->connect();
            }, 5000 * $this->reconnectAttempts);
        } else {
            echo "Max reconnection attempts reached\n";
        }
    }
    
    private function getAuthToken() {
        // Get authentication token from session or local storage
        return $_SESSION['websocket_token'] ?? 'mock_token';
    }
    
    private function handleError($error) {
        echo "WebSocket connection error: " . $error->getMessage() . "\n";
    }
}

// Example usage:
// Server: $server = new WebSocketServer(); $server->start();
// Client: $client = new WebSocketClient(); $client->subscribe('payments');
?>
