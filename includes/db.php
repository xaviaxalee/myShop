<?php
require_once __DIR__ . '/../config.php';

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $dsn = sprintf(
                "mysql:host=%s;dbname=%s;charset=utf8mb4",
                $_ENV['DB_HOST'],
                $_ENV['DB_NAME']
            );
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];
            
            $this->connection = new PDO($dsn, $_ENV['DB_USER'], $_ENV['DB_PASS'], $options);
            
        } catch (PDOException $e) {
            if (APP_DEBUG) {
                die("Database connection failed: " . $e->getMessage());
            } else {
                error_log($e->getMessage());
                die("Database connection failed. Please try again later.");
            }
        }
    }
    
    // Prevent cloning
    private function __clone() {}
    
    // Get instance (Singleton pattern)
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    // Get connection
    public function getConnection() {
        return $this->connection;
    }
    
    // Prepared statement helper
    public function prepare($sql) {
        return $this->connection->prepare($sql);
    }
    
    // Escape string (when needed)
    public function quote($value) {
        return $this->connection->quote($value);
    }
    
    // Last insert ID
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
}