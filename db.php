<?php
// Database connection configuration
$host = 'localhost';
$dbname = 'tender_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Helper function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Helper function to check user role
function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

// Helper function to check if user has specific role
function hasRole($role) {
    $userRole = getUserRole();
    
    // Special handling for superadmin role (check both formats)
    if ($role === 'superadmin') {
        return $userRole === 'superadmin' || $userRole === 'super_admin';
    }
    
    return $userRole === $role;
}

// Comprehensive session validation function
function validateSession($requiredRole = null) {
    if (!isLoggedIn()) {
        if (function_exists('logDebug')) {
            logDebug("Session validation failed: User not logged in");
        }
        redirect('../login.php');
    }
    
    if ($requiredRole && !hasRole($requiredRole)) {
        // Special handling for superadmin role (check both formats)
        if ($requiredRole === 'superadmin') {
            $userRole = getUserRole();
            if ($userRole !== 'superadmin' && $userRole !== 'super_admin') {
                if (function_exists('logDebug')) {
                    logDebug("Session validation failed: User role " . $userRole . " does not match required role " . $requiredRole);
                }
                redirect('../login.php');
            }
        } else {
            if (function_exists('logDebug')) {
                logDebug("Session validation failed: User role " . getUserRole() . " does not match required role " . $requiredRole);
            }
            redirect('../login.php');
        }
    }
    
    if (function_exists('logDebug')) {
        logDebug("Session validation successful for user role: " . getUserRole());
    }
    return true;
}

// Helper function to redirect
function redirect($url) {
    // Log the redirection for debugging
    if (function_exists('logDebug')) {
        logDebug("Redirecting to: $url");
    }
    
    // Ensure proper headers are set
    if (!headers_sent()) {
        header("Location: $url");
        exit();
    } else {
        // Fallback if headers already sent
        echo "<script>window.location.href = '$url';</script>";
        echo "<noscript><meta http-equiv='refresh' content='0;url=$url'></noscript>";
        exit();
    }
}

// Helper function to sanitize input
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}
?>
