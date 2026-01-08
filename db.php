<?php
// db.php
// Handles the connection to your MySQL database using PDO (PHP Data Objects).

class Database {
    // 1. Database Credentials
    // Default XAMPP settings are: User='root', Password='' (empty)
    private $host = "localhost";
    private $db_name = "logistics_db";
    private $username = "root";
    private $password = ""; 
    public $conn;

    // 2. Get Connection Method
    public function getConnection() {
        $this->conn = null;

        try {
            // Create a new PDO instance
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            
            // Set error mode to Exception (Important for debugging)
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Set default fetch mode to Associative Array (easier to use in PHP)
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Force UTF-8 encoding (prevents weird characters)
            $this->conn->exec("set names utf8");

        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }

        return $this->conn;
    }
}
?>