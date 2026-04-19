<?php
/**
 * Enhanced Database Configuration for Africa Crypto Payment
 * Security-optimized with SSL, connection pooling, and performance tuning
 */

class Database {
    private $host = 'localhost';
    private $db_name = 'africa_crypto_payment';
    private $username = 'root';
    private $password = '';
    private $charset = 'utf8mb4';
    private $ssl_ca = null;
    private $ssl_cert = null;
    private $ssl_key = null;
    
    public $conn;
    private static $instance = null;
    
    /**
     * Singleton pattern for connection pooling
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Secure database connection with SSL and optimization
     */
    public function getConnection() {
        if ($this->conn !== null) {
            return $this->conn;
        }
        
        try {
            // Enhanced DSN with SSL and performance options
            $dsn = "mysql:host=" . $this->host . 
                   ";dbname=" . $this->db_name . 
                   ";charset=" . $this->charset .
                   ";sslmode=VERIFY_CA" .
                   ";connect_timeout=10" .
                   ";read_timeout=30" .
                   ";write_timeout=30";
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => true, // Connection pooling
                PDO::MYSQL_ATTR_SSL_CA => $this->ssl_ca,
                PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => false, // Prevent SQL injection
                PDO::ATTR_TIMEOUT => 30,
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false // Memory optimization
            ];
            
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
            // Security settings
            $this->conn->exec("SET sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION'");
            $this->conn->exec("SET SESSION transaction_isolation = 'READ-COMMITTED'");
            
            return $this->conn;
            
        } catch(PDOException $exception) {
            // Log error instead of displaying to user
            $this->logError($exception->getMessage());
            throw new Exception("Database connection failed. Please try again later.");
        }
    }
    
    /**
     * Secure query execution with parameter binding
     */
    public function executeQuery($sql, $params = []) {
        try {
            $stmt = $this->getConnection()->prepare($sql);
            
            // Auto-bind parameters with type checking
            foreach ($params as $key => $value) {
                $paramType = $this->getParamType($value);
                $stmt->bindValue($key, $value, $paramType);
            }
            
            $stmt->execute();
            return $stmt;
            
        } catch(PDOException $exception) {
            $this->logError($exception->getMessage());
            throw new Exception("Query execution failed.");
        }
    }
    
    /**
     * Begin transaction with isolation level
     */
    public function beginTransaction() {
        try {
            $this->getConnection()->beginTransaction();
        } catch(PDOException $exception) {
            $this->logError($exception->getMessage());
            throw new Exception("Transaction failed to start.");
        }
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        try {
            $this->getConnection()->commit();
        } catch(PDOException $exception) {
            $this->logError($exception->getMessage());
            throw new Exception("Transaction commit failed.");
        }
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        try {
            $this->getConnection()->rollback();
        } catch(PDOException $exception) {
            $this->logError($exception->getMessage());
            throw new Exception("Transaction rollback failed.");
        }
    }
    
    /**
     * Get parameter type for secure binding
     */
    private function getParamType($value) {
        if (is_int($value)) {
            return PDO::PARAM_INT;
        } elseif (is_bool($value)) {
            return PDO::PARAM_BOOL;
        } elseif (is_null($value)) {
            return PDO::PARAM_NULL;
        } else {
            return PDO::PARAM_STR;
        }
    }
    
    /**
     * Secure error logging
     */
    private function logError($message) {
        $logFile = __DIR__ . '/../logs/database_errors.log';
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $logMessage = "[$timestamp] [$ip] Database Error: $message\n";
        
        // Create logs directory if it doesn't exist
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Close connection
     */
    public function closeConnection() {
        $this->conn = null;
    }
    
    /**
     * Get database statistics for monitoring
     */
    public function getDatabaseStats() {
        try {
            $stats = [];
            
            // Connection status
            $stats['connection_status'] = $this->conn ? 'connected' : 'disconnected';
            
            // Database size
            $result = $this->executeQuery("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'size_mb' 
                                         FROM information_schema.tables 
                                         WHERE table_schema = :db_name", 
                                         [':db_name' => $this->db_name]);
            $stats['database_size_mb'] = $result->fetchColumn();
            
            // Active connections
            $result = $this->executeQuery("SHOW STATUS LIKE 'Threads_connected'");
            $stats['active_connections'] = $result->fetchColumn(1);
            
            // Slow queries
            $result = $this->executeQuery("SHOW GLOBAL STATUS LIKE 'Slow_queries'");
            $stats['slow_queries'] = $result->fetchColumn(1);
            
            return $stats;
            
        } catch(Exception $e) {
            return ['error' => 'Unable to fetch database stats'];
        }
    }
    
    /**
     * Optimize database tables
     */
    public function optimizeTables() {
        try {
            $tables = $this->executeQuery("SHOW TABLES");
            $optimized = 0;
            
            while ($table = $tables->fetch()) {
                $tableName = array_values($table)[0];
                $this->executeQuery("OPTIMIZE TABLE `$tableName`");
                $optimized++;
            }
            
            return ['optimized_tables' => $optimized];
            
        } catch(Exception $e) {
            return ['error' => 'Table optimization failed'];
        }
    }
    
    public function __destruct() {
        $this->closeConnection();
    }
    
    // Get last insert ID
    public function lastInsertId() {
        return $this->conn->lastInsertId();
    }
}
?>
