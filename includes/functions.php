<?php
/**
 * GESCO-BF Centralized Functions
 */

/**
 * Log a user action in the database
 * 
 * @param string $action The action name (e.g., 'LOGIN', 'DELETE_PUPIL')
 * @param string|null $target The target of the action (e.g., 'Pupil ID 43')
 * @param string|null $details Additional JSON or text details
 * @return bool
 */
if (!function_exists('log_action')) {
    function log_action($action, $target = null, $details = null) {
        global $pdo;
        
        if (!$pdo) {
            require_once __DIR__ . '/../config/db.php';
        }
        
        $user_id = $_SESSION['user_id'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        
        try {
            $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, target, details, ip_address) VALUES (?, ?, ?, ?, ?)");
            return $stmt->execute([$user_id, $action, $target, $details, $ip]);
        } catch (Exception $e) {
            // Fallback to error log if DB write fails
            error_log("Audit Log Failure: " . $e->getMessage());
            return false;
        }
    }
}

/**
 * Get system configuration value
 * 
 * @param string $key
 * @param mixed $default
 * @return string
 */
if (!function_exists('get_config')) {
    function get_config($key, $default = '') {
        global $pdo;
        
        try {
            $stmt = $pdo->prepare("SELECT config_value FROM config_systeme WHERE config_key = ?");
            $stmt->execute([$key]);
            $val = $stmt->fetchColumn();
            return ($val !== false) ? $val : $default;
        } catch (Exception $e) {
            return $default;
        }
    }
}

/**
 * CSRF Protection: Generate or retrieve token
 */
if (!function_exists('get_csrf_token')) {
    function get_csrf_token() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

/**
 * CSRF Protection: Validate token
 * Blocks execution and redirects on failure
 */
if (!function_exists('validate_csrf_token')) {
    function validate_csrf_token($redirect_url = 'index.php') {
        $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? null;
        if (!$token || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            log_action('SECURITY_CSRF_FAILURE', 'Invalid or missing CSRF token');
            header("Location: $redirect_url?error=" . urlencode("Action invalide ou session expiree. Veuillez reessayer."));
            exit;
        }
        return true;
    }
}

/**
 * CSRF Protection: HTML hidden input
 */
if (!function_exists('csrf_field')) {
    function csrf_field() {
        echo '<input type="hidden" name="csrf_token" value="' . get_csrf_token() . '">';
    }
}
?>
