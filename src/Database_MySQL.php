<?php

/**
 * Database Configuration for MySQL (Hostinger)
 * 
 * INSTRUCTIONS:
 * 1. Create MySQL database in Hostinger control panel
 * 2. Update the credentials below
 * 3. Upload this file to your server
 */

class Database
{
    private static $instance = null;
    private $conn;

    private function __construct()
    {
        try {
            // ========================================
            // UPDATE THESE CREDENTIALS FOR HOSTINGER
            // ========================================
            $host = 'localhost';              // Usually 'localhost' on Hostinger
            $dbname = 'your_database_name';   // Your MySQL database name
            $username = 'your_username';      // Your MySQL username
            $password = 'your_password';      // Your MySQL password
            // ========================================

            $this->conn = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
                ]
            );
        } catch (PDOException $e) {
            // Log error and show user-friendly message
            error_log("Database connection failed: " . $e->getMessage());
            die("Unable to connect to database. Please contact administrator.");
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection()
    {
        return $this->conn;
    }

    /**
     * Execute a query from SQL file
     */
    public function executeSQLFile($filepath)
    {
        if (!file_exists($filepath)) {
            throw new Exception("SQL file not found: $filepath");
        }

        $sql = file_get_contents($filepath);
        return $this->conn->exec($sql);
    }
}
