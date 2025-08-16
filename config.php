<?php
/**
 * Tender Management System Configuration
 * 
 * This file contains all the configuration settings for the system.
 * Update these values according to your environment and requirements.
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'tender_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Configuration
define('APP_NAME', 'Tender Management System');
define('APP_VERSION', '1.1.0');
define('APP_URL', 'http://localhost/tender-management-system');
define('APP_TIMEZONE', 'UTC');

// File Upload Configuration
define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_FILE_TYPES', ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png']);

// Session Configuration
define('SESSION_LIFETIME', 3600); // 1 hour
define('SESSION_NAME', 'TMS_SESSION');

// Security Configuration
define('PASSWORD_MIN_LENGTH', 8);
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes

// Pagination Configuration
define('ITEMS_PER_PAGE', 20);
define('MAX_PAGINATION_LINKS', 5);

// Notification Configuration
define('NOTIFICATION_CLEANUP_DAYS', 90); // Delete notifications older than 90 days
define('ENABLE_EMAIL_NOTIFICATIONS', false); // Set to true when email is configured

// Email Configuration (for future use)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('SMTP_ENCRYPTION', 'tls');

// System Limits
define('MAX_TENDERS_PER_USER', 50);
define('MAX_BIDS_PER_TENDER', 100);
define('MAX_VENDORS_PER_TENDER', 1000);

// Feature Flags
define('ENABLE_SEARCH_FILTERS', true);
define('ENABLE_NOTIFICATIONS', true);
define('ENABLE_FILE_UPLOADS', true);
define('ENABLE_VENDOR_APPROVAL', true);
define('ENABLE_BID_EVALUATION', true);

// Debug Configuration
define('DEBUG_MODE', true);
define('LOG_ERRORS', true);
define('SHOW_ERRORS', false);

// Cache Configuration
define('ENABLE_CACHING', false);
define('CACHE_DURATION', 3600); // 1 hour

// API Configuration (for future use)
define('API_ENABLED', false);
define('API_RATE_LIMIT', 100); // requests per hour
define('API_KEY_REQUIRED', true);

// Maintenance Mode
define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', 'System is under maintenance. Please try again later.');

// Customization
define('THEME_COLOR_PRIMARY', '#667eea');
define('THEME_COLOR_SECONDARY', '#764ba2');
define('THEME_COLOR_SUCCESS', '#28a745');
define('THEME_COLOR_WARNING', '#ffc107');
define('THEME_COLOR_DANGER', '#dc3545');
define('THEME_COLOR_INFO', '#17a2b8');

// Time Settings
define('TENDER_EXTENSION_DAYS', 7); // Days to extend tender deadline
define('BID_EVALUATION_DAYS', 14); // Days to evaluate bids
define('VENDOR_APPROVAL_DAYS', 3); // Days to approve vendors

// Export Configuration
define('ENABLE_CSV_EXPORT', true);
define('ENABLE_PDF_EXPORT', false);
define('EXPORT_MAX_RECORDS', 1000);

// Backup Configuration
define('ENABLE_AUTO_BACKUP', false);
define('BACKUP_FREQUENCY', 'daily'); // daily, weekly, monthly
define('BACKUP_RETENTION_DAYS', 30);

// Third-party Integrations
define('GOOGLE_ANALYTICS_ID', '');
define('FACEBOOK_PIXEL_ID', '');
define('RECAPTCHA_SITE_KEY', '');
define('RECAPTCHA_SECRET_KEY', '');

// Error Reporting
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set timezone
date_default_timezone_set(APP_TIMEZONE);

// Session configuration - Only set if session hasn't started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    ini_set('session.cookie_lifetime', SESSION_LIFETIME);
}

// Create upload directory if it doesn't exist
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// Log function for debugging
function logMessage($message, $level = 'INFO') {
    if (LOG_ERRORS) {
        $logFile = 'logs/system.log';
        $logDir = dirname($logFile);
        
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] [$level] $message" . PHP_EOL;
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
}

// Configuration validation
function validateConfig() {
    $errors = [];
    
    if (!is_dir(UPLOAD_DIR) || !is_writable(UPLOAD_DIR)) {
        $errors[] = "Upload directory is not writable: " . UPLOAD_DIR;
    }
    
    if (MAX_FILE_SIZE > 100 * 1024 * 1024) { // 100MB
        $errors[] = "Maximum file size is too large";
    }
    
    if (ITEMS_PER_PAGE < 1 || ITEMS_PER_PAGE > 100) {
        $errors[] = "Invalid items per page setting";
    }
    
    return $errors;
}

// Run configuration validation
if (DEBUG_MODE) {
    $configErrors = validateConfig();
    if (!empty($configErrors)) {
        foreach ($configErrors as $error) {
            logMessage($error, 'ERROR');
        }
    }
}
?>
