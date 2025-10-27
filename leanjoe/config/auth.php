<?php
// FIXED: Correct require path
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Calendar.php';


class Auth {
    private $conn;
    private $table_name = "users";

    public function __construct($db) {
        $this->conn = $db;
        
        // Ensure session is started properly
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // Check if user is logged in - FIXED VERSION
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    // Login user - ENHANCED VERSION
    public function login($username, $password) {
        try {
            $query = "SELECT id, username, email, password_hash, full_name, is_active FROM " . $this->table_name . " WHERE username = :username_param OR email = :email_param";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":username_param", $username);
            $stmt->bindParam(":email_param", $username);
            $stmt->execute();

            if($stmt->rowCount() == 1) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if(!$row['is_active']) {
                    return ["success" => false, "message" => "Account is deactivated"];
                }

                if(password_verify($password, $row['password_hash'])) {
                    // Update last login
                    $this->updateLastLogin($row['id']);

                    // Set session variables properly
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['full_name'] = $row['full_name'];
                    $_SESSION['email'] = $row['email'];
                    $_SESSION['logged_in'] = true;
                    $_SESSION['login_time'] = time();

                    // Regenerate session ID for security
                    session_regenerate_id(true);

                    // Log successful login attempt
                    $this->logLoginAttempt($username, true);

                    return ["success" => true, "message" => "Login successful"];
                }
            }

            // Log failed login attempt
            $this->logLoginAttempt($username, false);
            return ["success" => false, "message" => "Invalid username or password"];

        } catch(PDOException $e) {
            return ["success" => false, "message" => "Database error: " . $e->getMessage()];
        }
    }

    // Update last login timestamp
    private function updateLastLogin($user_id) {
        try {
            $query = "UPDATE " . $this->table_name . " SET last_login = NOW() WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $user_id);
            $stmt->execute();
        } catch(PDOException $e) {
            error_log("Error updating last login: " . $e->getMessage());
        }
    }

    // Create user profile (made public for accessibility)
    public function createUserProfile($user_id) {
        try {
            $query = "INSERT INTO user_profiles (user_id) VALUES (:user_id)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();
        } catch(PDOException $e) {
            error_log("Error creating user profile: " . $e->getMessage());
        }
    }

    // Log login attempts
    private function logLoginAttempt($username, $success) {
        try {
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            
            $query = "INSERT INTO login_attempts (username, ip_address, user_agent, success) VALUES (:username, :ip_address, :user_agent, :success)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":username", $username);
            $stmt->bindParam(":ip_address", $ip_address);
            $stmt->bindParam(":user_agent", $user_agent);
            $stmt->bindParam(":success", $success, PDO::PARAM_BOOL);
            $stmt->execute();
        } catch(PDOException $e) {
            error_log("Error logging login attempt: " . $e->getMessage());
        }
    }

    // Logout user
    public function logout() {
        // Clear all session variables
        $_SESSION = array();

        // Delete the session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        // Destroy the session
        session_destroy();
    }

    // Get user information
    public function getUserInfo() {
        if($this->isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'full_name' => $_SESSION['full_name'],
                'email' => $_SESSION['email']
            ];
        }
        return null;
    }

    // Get user profile
    public function getUserProfile($user_id = null) {
        if(!$user_id && $this->isLoggedIn()) {
            $user_id = $_SESSION['user_id'];
        }

        if(!$user_id) {
            return null;
        }

        try {
            $query = "SELECT up.*, u.username, u.email, u.full_name, u.created_at, u.last_login 
                      FROM user_profiles up 
                      JOIN users u ON up.user_id = u.id 
                      WHERE up.user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->execute();

            if($stmt->rowCount() == 1) {
                return $stmt->fetch(PDO::FETCH_ASSOC);
            }
            return null;
        } catch(PDOException $e) {
            error_log("Error getting user profile: " . $e->getMessage());
            return null;
        }
    }

    // Get recent login attempts (for admin purposes)
    public function getRecentLoginAttempts($limit = 10) {
        try {
            $query = "SELECT username, ip_address, user_agent, attempt_time, success 
                      FROM login_attempts 
                      ORDER BY attempt_time DESC 
                      LIMIT :limit";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error getting login attempts: " . $e->getMessage());
            return [];
        }
    }

    // Validate session
    public function validateSession() {
        if (!$this->isLoggedIn()) {
            return false;
        }

        // Check if session has expired (24 hours)
        $max_session_time = 24 * 60 * 60; // 24 hours in seconds
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > $max_session_time)) {
            $this->logout();
            return false;
        }

        // Update session time to prevent premature expiration
        $_SESSION['login_time'] = time();
        
        return true;
    }

    public function register($username, $password, $email, $full_name, $user_type, $organization_name = '', $department_name = '', $faculty_position = '') {
        try {
            // Check if username already exists
            $check_query = "SELECT id FROM users WHERE username = :username";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->bindParam(':username', $username);
            $check_stmt->execute();
            
            if($check_stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Username already exists!'];
            }
            
            // Check if email already exists
            $check_query = "SELECT id FROM users WHERE email = :email";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->bindParam(':email', $email);
            $check_stmt->execute();
            
            if($check_stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Email already exists!'];
            }
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $query = "INSERT INTO users (username, password_hash, email, full_name, user_type, organization_name, department_name, faculty_position, created_at) 
                      VALUES (:username, :password_hash, :email, :full_name, :user_type, :organization_name, :department_name, :faculty_position, NOW())";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':password_hash', $hashed_password);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':user_type', $user_type);
            $stmt->bindParam(':organization_name', $organization_name);
            $stmt->bindParam(':department_name', $department_name);
            $stmt->bindParam(':faculty_position', $faculty_position);
            
            if($stmt->execute()) {
                $user_id = $this->conn->lastInsertId();
                $this->createUserProfile($user_id);  // Added call to create profile
                return ['success' => true, 'message' => 'Registration successful!'];
            } else {
                return ['success' => false, 'message' => 'Registration failed!'];
            }
            
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
}
?>