<?php
// Database Configuration
class Database {
    private $host = 'localhost';
    private $db_name = 'homeshub';
    private $username = 'root'; // Change to your MySQL username
    private $password = ''; // Change to your MySQL password
    private $conn;

    // Get database connection
    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }

        return $this->conn;
    }

    // Test database connection
    public function testConnection() {
        try {
            $conn = $this->getConnection();
            if ($conn) {
                return ["success" => true, "message" => "Database connected successfully"];
            }
        } catch(Exception $e) {
            return ["success" => false, "message" => "Connection failed: " . $e->getMessage()];
        }
    }
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();
?> 