<?php
/**
 * Database Configuration
 * Equipment Lending CMS
 */

// Database configuration constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'equipment_lending_cms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Database Connection Class
 */
class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset = DB_CHARSET;
    private $pdo;
    
    /**
     * Get database connection
     */
    public function getConnection() {
        $this->pdo = null;
        
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
        } catch(PDOException $exception) {
            // Don't die() here, let the calling code handle the error
            throw new Exception("Database connection failed: " . $exception->getMessage());
        }
        
        return $this->pdo;
    }
    
    /**
     * Test database connection
     */
    public static function testConnection() {
        try {
            $db = new Database();
            $connection = $db->getConnection();
            return $connection !== null;
        } catch(Exception $e) {
            return false;
        }
    }
}

/**
 * Get database instance
 */
function getDB() {
    $database = new Database();
    return $database->getConnection();
}
?>

