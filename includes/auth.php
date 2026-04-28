<?php
/**
 * AUTHENTICATION CLASS
 * Handles user authentication and sessions
 */

session_start();

class Auth {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    /**
     * Register new user
     */
    public function register($name, $email, $password, $phone = '', $address = '') {
        // Validation
        if (empty($name) || empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Tous les champs requis'];
        }

        // Check if email exists
        $query = "SELECT id FROM users WHERE email = '" . $this->conn->real_escape_string($email) . "'";
        $result = $this->conn->query($query);
        
        if ($result->num_rows > 0) {
            return ['success' => false, 'message' => 'Email déjà enregistré'];
        }

        // Hash password
        $hashed = password_hash($password, PASSWORD_BCRYPT);

        // Insert user
        $query = "INSERT INTO users (name, email, password, phone, address, role) 
                  VALUES (
                    '" . $this->conn->real_escape_string($name) . "',
                    '" . $this->conn->real_escape_string($email) . "',
                    '" . $this->conn->real_escape_string($hashed) . "',
                    '" . $this->conn->real_escape_string($phone) . "',
                    '" . $this->conn->real_escape_string($address) . "',
                    'user'
                  )";

        if ($this->conn->query($query)) {
            return ['success' => true, 'message' => 'Inscription réussie!'];
        }
        return ['success' => false, 'message' => 'Erreur lors de l\'inscription'];
    }

    /**
     * Login user
     */
    public function login($email, $password) {
        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email et mot de passe requis'];
        }

        $query = "SELECT id, name, email, password, role FROM users WHERE email = '" . $this->conn->real_escape_string($email) . "'";
        $result = $this->conn->query($query);

        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'Email ou mot de passe incorrect'];
        }

        $user = $result->fetch_assoc();

        // Verify password
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Email ou mot de passe incorrect'];
        }

        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['logged_in'] = true;

        return [
            'success' => true,
            'message' => 'Connexion réussie!',
            'role' => $user['role']
        ];
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    /**
     * Check if user is admin
     */
    public function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }

    /**
     * Get current user
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['name'],
            'email' => $_SESSION['email'],
            'role' => $_SESSION['role']
        ];
    }

    /**
     * Logout
     */
    public function logout() {
        session_destroy();
        return ['success' => true];
    }

    /**
     * Require login
     */
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: /scooter-rental/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            exit();
        }
    }

    /**
     * Require admin
     */
    public function requireAdmin() {
        if (!$this->isLoggedIn()) {
            header('Location: /scooter-rental/login.php');
            exit();
        }
        if (!$this->isAdmin()) {
            header('Location: /scooter-rental/dashboard.php');
            exit();
        }
    }
}

// Create auth instance
global $auth_instance;
$auth_instance = new Auth($conn);
?>
