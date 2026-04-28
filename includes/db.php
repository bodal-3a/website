<?php
/**
 * DATABASE CONNECTION CLASS
 * Handles all database operations
 */

class Database {
    private $host = 'localhost';
    private $db = 'scooter_rental';
    private $user = 'root';
    private $pass = '';
    private $conn;

    /**
     * Constructor - Create connection
     */
    public function __construct() {
        $this->connect();
    }

    /**
     * Connect to database
     */
    private function connect() {
        try {
            $this->conn = new mysqli(
                $this->host,
                $this->user,
                $this->pass,
                $this->db
            );

            if ($this->conn->connect_error) {
                die('Erreur de connexion: ' . $this->conn->connect_error);
            }

            $this->conn->set_charset('utf8mb4');
        } catch (Exception $e) {
            die('Erreur de base de données: ' . $e->getMessage());
        }
    }

    /**
     * Get connection
     */
    public function getConn() {
        return $this->conn;
    }

    /**
     * Select query
     */
    public function select($query) {
        $result = $this->conn->query($query);
        if (!$result) {
            return ['error' => $this->conn->error];
        }
        return $result;
    }

    /**
     * Execute query (INSERT, UPDATE, DELETE)
     */
    public function execute($query) {
        if ($this->conn->query($query) === TRUE) {
            return ['success' => true, 'lastId' => $this->conn->insert_id];
        }
        return ['success' => false, 'error' => $this->conn->error];
    }

    /**
     * Close connection
     */
    public function close() {
        $this->conn->close();
    }
}

// Create instances
$db = new Database();
$conn = $db->getConn();
?>
