<?php
/**
 * Database Configuration
 * Student Portal Database Connection
 */

class Database {
    private $host = 'localhost';
    private $username = 'root';
    private $password = '';
    private $database = 'school_management';
    private $conn;
    
    public function __construct() {
        $this->connect();
    }
    
    private function connect() {
        try {
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database);
            
            if ($this->conn->connect_error) {
                throw new Exception("Connection failed: " . $this->conn->connect_error);
            }
            
            // Set charset to utf8mb4
            $this->conn->set_charset("utf8mb4");
            
        } catch (Exception $e) {
            die("Database connection error: " . $e->getMessage());
        }
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public function query($sql, $params = [], $types = "") {
        try {
            $stmt = $this->conn->prepare($sql);
            
            if ($params && is_array($params)) {
                if (empty($types)) {
                    $types = str_repeat('s', count($params));
                }
                $stmt->bind_param($types, ...$params);
            }
            
            $stmt->execute();
            return $stmt;
            
        } catch (Exception $e) {
            error_log("Database query error: " . $e->getMessage());
            throw new Exception("Database query failed");
        }
    }
    
    public function fetch($sql, $params = [], $types = "") {
        $stmt = $this->query($sql, $params, $types);
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function fetchAll($sql, $params = [], $types = "") {
        $stmt = $this->query($sql, $params, $types);
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    public function insert($sql, $params = [], $types = "") {
        $stmt = $this->query($sql, $params, $types);
        return $stmt->insert_id;
    }
    
    public function update($sql, $params = [], $types = "") {
        $stmt = $this->query($sql, $params, $types);
        return $stmt->affected_rows;
    }
    
    public function delete($sql, $params = [], $types = "") {
        $stmt = $this->query($sql, $params, $types);
        return $stmt->affected_rows;
    }
    
    public function beginTransaction() {
        $this->conn->begin_transaction();
    }
    
    public function commit() {
        $this->conn->commit();
    }
    
    public function rollback() {
        $this->conn->rollback();
    }
    
    public function escape($string) {
        return $this->conn->real_escape_string($string);
    }
    
    public function lastInsertId() {
        return $this->conn->insert_id;
    }
    
    public function close() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
    
    public function __destruct() {
        $this->close();
    }
}

// Create database instance
$database = new Database();
?>
