<?php
// SkyBook AI - Database Connection

require_once __DIR__ . '/config.php';

class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($this->conn->connect_error) {
            die(json_encode(['error' => 'Database connection failed: ' . $this->conn->connect_error]));
        }
        $this->conn->set_charset('utf8mb4');
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->conn;
    }

    // Prepared statement query - returns result
    public function query($sql, $types = '', $params = []) {
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            error_log('DB Prepare Error: ' . $this->conn->error . ' | SQL: ' . $sql);
            return false;
        }
        if ($types && $params) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        return $result;
    }

    // Execute (INSERT/UPDATE/DELETE) - returns affected rows
    public function execute($sql, $types = '', $params = []) {
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            error_log('DB Prepare Error: ' . $this->conn->error . ' | SQL: ' . $sql);
            return false;
        }
        if ($types && $params) {
            $stmt->bind_param($types, ...$params);
        }
        $result = $stmt->execute();
        $affected = $stmt->affected_rows;
        $insert_id = $stmt->insert_id;
        $stmt->close();
        return ['success' => $result, 'affected' => $affected, 'insert_id' => $insert_id];
    }

    // Fetch single row
    public function fetchOne($sql, $types = '', $params = []) {
        $result = $this->query($sql, $types, $params);
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        return null;
    }

    // Fetch all rows
    public function fetchAll($sql, $types = '', $params = []) {
        $result = $this->query($sql, $types, $params);
        if ($result) {
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        return [];
    }

    // Escape string (fallback)
    public function escape($str) {
        return $this->conn->real_escape_string($str);
    }

    // Get last insert ID
    public function lastInsertId() {
        return $this->conn->insert_id;
    }
}

// Global DB instance
$db = Database::getInstance();
