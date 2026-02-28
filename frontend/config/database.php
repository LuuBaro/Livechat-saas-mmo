<?php
/**
 * Database Configuration for Live Chat SaaS
 * PostgreSQL Connection using PDO
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'livechat_saas');
define('DB_USER', 'livechat_user');
define('DB_PASSWORD', 'your_secure_password');

// API Backend URL
define('API_BASE_URL', 'http://localhost:8000/api/v1');
define('SOCKET_IO_URL', 'http://localhost:8000');

// Application settings
define('APP_NAME', 'Live Chat SaaS');
define('APP_URL', 'http://localhost:8080');
define('UPLOAD_DIR', '../uploads/');
define('MAX_UPLOAD_SIZE', 10485760); // 10MB

// Session settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
session_start();

/**
 * Database Connection Class
 */
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
            $this->connection = new PDO($dsn, DB_USER, DB_PASSWORD);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch(PDOException $e) {
            error_log("Query error: " . $e->getMessage());
            return false;
        }
    }
    
    public function fetch($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->fetch() : false;
    }
    
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->fetchAll() : [];
    }
    
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
}

/**
 * API Helper Class
 */
class APIHelper {
    private static $token = null;
    
    public static function setToken($token) {
        self::$token = $token;
        $_SESSION['api_token'] = $token;
    }
    
    public static function getToken() {
        if (self::$token === null && isset($_SESSION['api_token'])) {
            self::$token = $_SESSION['api_token'];
        }
        return self::$token;
    }
    
    public static function request($endpoint, $method = 'GET', $data = null) {
        $url = API_BASE_URL . $endpoint;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];
        
        if (self::getToken()) {
            $headers[] = 'Authorization: Bearer ' . self::getToken();
        }
        
        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode >= 200 && $httpCode < 300) {
            return json_decode($response, true);
        }
        
        return false;
    }
}

/**
 * Auth Helper
 */
class Auth {
    public static function login($email, $password) {
        $response = APIHelper::request('/auth/login', 'POST', [
            'email' => $email,
            'password' => $password
        ]);
        
        if ($response && isset($response['access_token'])) {
            APIHelper::setToken($response['access_token']);
            $_SESSION['user'] = $response['user'];
            return true;
        }
        
        return false;
    }
    
    public static function logout() {
        session_destroy();
        return true;
    }
    
    public static function isLoggedIn() {
        return isset($_SESSION['user']) && isset($_SESSION['api_token']);
    }
    
    public static function getCurrentUser() {
        return $_SESSION['user'] ?? null;
    }
    
    public static function hasRole($role) {
        $user = self::getCurrentUser();
        return $user && $user['role'] === $role;
    }
}

/**
 * Utility Functions
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

function requireAuth() {
    if (!Auth::isLoggedIn()) {
        redirect('login.php');
    }
}

function formatDate($date) {
    return date('d/m/Y H:i', strtotime($date));
}

function formatRelativeTime($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return $diff . ' giây trước';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' phút trước';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' giờ trước';
    } elseif ($diff < 604800) {
        return floor($diff / 86400) . ' ngày trước';
    } else {
        return formatDate($datetime);
    }
}

function getAvatarUrl($url) {
    return $url ?: 'https://ui-avatars.com/api/?name=' . urlencode('User');
}
?>
