<?php
/**
 * Advanced Configuration File - Complements config.php
 * 
 * This file contains advanced configuration settings, environment-specific configs,
 * and additional functionality that extends the base configuration.
 * 
 * Include this file after config.php for enhanced configuration options.
 */

// Include the base configuration first
require_once 'config.php';

// Environment Detection
define('ENVIRONMENT', getEnvironment());
define('IS_PRODUCTION', ENVIRONMENT === 'production');
define('IS_STAGING', ENVIRONMENT === 'staging');
define('IS_DEVELOPMENT', ENVIRONMENT === 'development');
define('IS_LOCAL', ENVIRONMENT === 'local');

// Advanced Database Configuration
define('DB_PERSISTENT', false);
define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
]);

// Database Connection Pooling (for production)
define('DB_MAX_CONNECTIONS', IS_PRODUCTION ? 50 : 10);
define('DB_MIN_CONNECTIONS', IS_PRODUCTION ? 5 : 2);
define('DB_CONNECTION_TIMEOUT', 30);

// Advanced Security Configuration
define('ENCRYPTION_KEY', getEncryptionKey());
define('HASH_ALGORITHM', 'sha256');
define('PASSWORD_ALGORITHM', PASSWORD_ARGON2ID);
define('PASSWORD_COST', 12);
define('PASSWORD_MEMORY_COST', 65536);
define('PASSWORD_TIME_COST', 4);
define('PASSWORD_THREADS', 3);

// Session Security Enhancements
define('SESSION_SECURE_COOKIE', IS_PRODUCTION);
define('SESSION_HTTP_ONLY', true);
define('SESSION_SAME_SITE', 'Strict');
define('SESSION_REFRESH_TIME', 300); // 5 minutes
define('SESSION_MAX_AGE', 86400); // 24 hours

// Rate Limiting Configuration
define('RATE_LIMIT_ENABLED', true);
define('RATE_LIMIT_WINDOW', 3600); // 1 hour
define('RATE_LIMIT_MAX_REQUESTS', [
    'login' => 5,
    'register' => 3,
    'submit_bid' => 10,
    'api' => 100,
    'default' => 50
]);

// Advanced File Upload Configuration
define('UPLOAD_SECURITY', [
    'scan_viruses' => IS_PRODUCTION,
    'validate_mime_types' => true,
    'check_file_signatures' => true,
    'max_filename_length' => 255,
    'allowed_extensions' => ALLOWED_FILE_TYPES
]);

define('UPLOAD_PROCESSING', [
    'create_thumbnails' => true,
    'compress_images' => true,
    'watermark_images' => false,
    'backup_originals' => true
]);

// Advanced Notification Configuration
define('NOTIFICATION_CHANNELS', [
    'email' => ENABLE_EMAIL_NOTIFICATIONS,
    'sms' => false,
    'push' => false,
    'in_app' => true,
    'webhook' => false
]);

define('NOTIFICATION_TEMPLATES', [
    'bid_submitted' => 'templates/notifications/bid_submitted.html',
    'bid_accepted' => 'templates/notifications/bid_accepted.html',
    'bid_rejected' => 'templates/notifications/bid_rejected.html',
    'tender_created' => 'templates/notifications/tender_created.html',
    'tender_updated' => 'templates/notifications/tender_updated.html'
]);

// Advanced Email Configuration
define('EMAIL_TEMPLATES_DIR', 'templates/emails/');
define('EMAIL_FROM_NAME', APP_NAME);
define('EMAIL_FROM_ADDRESS', 'noreply@' . parse_url(APP_URL, PHP_URL_HOST));
define('EMAIL_REPLY_TO', 'support@' . parse_url(APP_URL, PHP_URL_HOST));

define('EMAIL_SMTP_OPTIONS', [
    'auth' => true,
    'verify_peer' => IS_PRODUCTION,
    'verify_peer_name' => IS_PRODUCTION,
    'allow_self_signed' => !IS_PRODUCTION
]);

// Advanced Caching Configuration
define('CACHE_DRIVER', 'file'); // file, redis, memcached
define('CACHE_PREFIX', 'tms_');
define('CACHE_TTL', [
    'tenders' => 1800,      // 30 minutes
    'categories' => 86400,   // 24 hours
    'users' => 3600,        // 1 hour
    'bids' => 900,          // 15 minutes
    'notifications' => 300  // 5 minutes
]);

// Redis Configuration (if using Redis cache)
define('REDIS_HOST', '127.0.0.1');
define('REDIS_PORT', 6379);
define('REDIS_PASSWORD', '');
define('REDIS_DATABASE', 0);

// Memcached Configuration (if using Memcached cache)
define('MEMCACHED_HOST', '127.0.0.1');
define('MEMCACHED_PORT', 11211);
define('MEMCACHED_WEIGHT', 100);

// Advanced Logging Configuration
define('LOG_LEVELS', [
    'ERROR' => 0,
    'WARNING' => 1,
    'INFO' => 2,
    'DEBUG' => 3
]);

define('LOG_CONFIG', [
    'max_file_size' => 10 * 1024 * 1024, // 10MB
    'max_files' => 30,
    'log_format' => '[{timestamp}] [{level}] [{ip}] {message}',
    'log_rotation' => 'daily'
]);

// Advanced API Configuration
define('API_VERSION', 'v1');
define('API_RATE_LIMIT_STRATEGY', 'sliding_window'); // sliding_window, fixed_window
define('API_AUTHENTICATION', [
    'jwt' => true,
    'api_key' => true,
    'oauth2' => false,
    'session' => false
]);

define('API_JWT_CONFIG', [
    'secret' => ENCRYPTION_KEY,
    'algorithm' => 'HS256',
    'expiration' => 3600, // 1 hour
    'refresh_expiration' => 604800 // 7 days
]);

// Advanced User Management Configuration
define('USER_REGISTRATION', [
    'require_email_verification' => true,
    'require_admin_approval' => ENABLE_VENDOR_APPROVAL,
    'auto_approve_vendors' => false,
    'max_login_attempts' => LOGIN_MAX_ATTEMPTS,
    'lockout_duration' => LOGIN_LOCKOUT_TIME
]);

define('USER_ROLES', [
    'super_admin' => [
        'permissions' => ['*'],
        'max_tenders' => -1,
        'max_bids' => -1
    ],
    'admin' => [
        'permissions' => ['manage_tenders', 'manage_users', 'view_reports', 'manage_categories'],
        'max_tenders' => 100,
        'max_bids' => -1
    ],
    'vendor' => [
        'permissions' => ['submit_bids', 'view_tenders', 'manage_profile', 'view_notifications'],
        'max_tenders' => 0,
        'max_bids' => 50
    ]
]);

// Advanced Tender Management Configuration
define('TENDER_CONFIG', [
    'auto_extend_deadline' => false,
    'allow_bid_modification' => true,
    'bid_modification_deadline' => 24, // hours before tender deadline
    'require_bid_documents' => true,
    'min_bid_amount' => 0.01,
    'max_bid_amount' => 999999999.99
]);

define('BID_EVALUATION', [
    'criteria' => ['price', 'quality', 'delivery_time', 'vendor_rating'],
    'weightage' => [
        'price' => 40,
        'quality' => 30,
        'delivery_time' => 20,
        'vendor_rating' => 10
    ],
    'auto_approval_threshold' => 80
]);

// Advanced Search and Filter Configuration
define('SEARCH_CONFIG', [
    'fulltext_search' => true,
    'fuzzy_search' => true,
    'search_weights' => [
        'title' => 3,
        'description' => 2,
        'category' => 1.5,
        'tags' => 1
    ],
    'max_search_results' => 1000
]);

// Advanced Export Configuration
define('EXPORT_CONFIG', [
    'formats' => ['csv', 'pdf', 'excel'],
    'max_records_per_export' => EXPORT_MAX_RECORDS,
    'include_sensitive_data' => false,
    'export_compression' => true
]);

// Advanced Backup Configuration
define('BACKUP_CONFIG', [
    'compression' => true,
    'encryption' => IS_PRODUCTION,
    'encryption_key' => ENCRYPTION_KEY,
    'verify_backup' => true,
    'backup_notification' => true
]);

// Advanced Monitoring Configuration
define('MONITORING_CONFIG', [
    'performance_monitoring' => true,
    'error_tracking' => true,
    'uptime_monitoring' => IS_PRODUCTION,
    'resource_usage_monitoring' => true,
    'alert_thresholds' => [
        'cpu_usage' => 80,
        'memory_usage' => 85,
        'disk_usage' => 90,
        'response_time' => 2000 // milliseconds
    ]
]);

// Advanced SEO Configuration
define('SEO_CONFIG', [
    'meta_tags' => true,
    'open_graph' => true,
    'twitter_cards' => true,
    'structured_data' => true,
    'sitemap_generation' => true,
    'robots_txt' => true
]);

// Advanced Analytics Configuration
define('ANALYTICS_CONFIG', [
    'google_analytics' => !empty(GOOGLE_ANALYTICS_ID),
    'facebook_pixel' => !empty(FACEBOOK_PIXEL_ID),
    'custom_tracking' => true,
    'privacy_compliant' => true,
    'anonymize_ip' => true
]);

// Advanced Integration Configuration
define('INTEGRATION_CONFIG', [
    'payment_gateway' => [
        'stripe' => false,
        'paypal' => false,
        'razorpay' => false
    ],
    'sms_gateway' => [
        'twilio' => false,
        'aws_sns' => false
    ],
    'storage' => [
        'aws_s3' => false,
        'google_cloud' => false,
        'azure_blob' => false
    ]
]);

// Environment-specific overrides
if (IS_PRODUCTION) {
    // Only define if not already defined
    if (!defined('DEBUG_MODE')) define('DEBUG_MODE', false);
    if (!defined('LOG_ERRORS')) define('LOG_ERRORS', true);
    if (!defined('SHOW_ERRORS')) define('SHOW_ERRORS', false);
    if (!defined('ENABLE_CACHING')) define('ENABLE_CACHING', true);
    if (!defined('ENABLE_AUTO_BACKUP')) define('ENABLE_AUTO_BACKUP', true);
} elseif (IS_STAGING) {
    // Only define if not already defined
    if (!defined('DEBUG_MODE')) define('DEBUG_MODE', false);
    if (!defined('LOG_ERRORS')) define('LOG_ERRORS', true);
    if (!defined('SHOW_ERRORS')) define('SHOW_ERRORS', false);
    if (!defined('ENABLE_CACHING')) define('ENABLE_CACHING', true);
} elseif (IS_DEVELOPMENT || IS_LOCAL) {
    // Only define if not already defined
    if (!defined('DEBUG_MODE')) define('DEBUG_MODE', true);
    if (!defined('LOG_ERRORS')) define('LOG_ERRORS', true);
    if (!defined('SHOW_ERRORS')) define('SHOW_ERRORS', true);
    if (!defined('ENABLE_CACHING')) define('ENABLE_CACHING', false);
}

// Helper Functions
function getEnvironment() {
    $hostname = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    if (strpos($hostname, 'localhost') !== false || strpos($hostname, '127.0.0.1') !== false) {
        return 'local';
    } elseif (strpos($hostname, 'staging') !== false || strpos($hostname, 'test') !== false) {
        return 'staging';
    } elseif (strpos($hostname, 'dev') !== false || strpos($hostname, 'development') !== false) {
        return 'development';
    } else {
        return 'production';
    }
}

function getEncryptionKey() {
    $key_file = 'config/encryption.key';
    
    if (file_exists($key_file)) {
        return file_get_contents($key_file);
    }
    
    // Generate a new key if none exists
    $key = bin2hex(random_bytes(32));
    
    // Ensure config directory exists
    $config_dir = dirname($key_file);
    if (!file_exists($config_dir)) {
        mkdir($config_dir, 0755, true);
    }
    
    file_put_contents($key_file, $key);
    return $key;
}

// Advanced configuration validation
function validateAdvancedConfig() {
    $errors = [];
    
    // Validate encryption key
    if (strlen(ENCRYPTION_KEY) < 32) {
        $errors[] = "Encryption key must be at least 32 characters long";
    }
    
    // Validate rate limiting
    if (RATE_LIMIT_ENABLED && RATE_LIMIT_WINDOW < 60) {
        $errors[] = "Rate limit window must be at least 60 seconds";
    }
    
    // Validate cache TTL values
    foreach (CACHE_TTL as $key => $ttl) {
        if ($ttl < 0) {
            $errors[] = "Cache TTL for '$key' cannot be negative";
        }
    }
    
    // Validate user roles
    foreach (USER_ROLES as $role => $config) {
        if (!isset($config['permissions']) || !is_array($config['permissions'])) {
            $errors[] = "Invalid permissions configuration for role '$role'";
        }
    }
    
    return $errors;
}

// Run advanced configuration validation
if (DEBUG_MODE) {
    $advancedConfigErrors = validateAdvancedConfig();
    if (!empty($advancedConfigErrors)) {
        foreach ($advancedConfigErrors as $error) {
            logMessage($error, 'ERROR');
        }
    }
}

// Initialize advanced features
if (ENABLE_CACHING && CACHE_DRIVER === 'redis') {
    // Initialize Redis connection
    try {
        $redis = new Redis();
        $redis->connect(REDIS_HOST, REDIS_PORT);
        if (!empty(REDIS_PASSWORD)) {
            $redis->auth(REDIS_PASSWORD);
        }
        $redis->select(REDIS_DATABASE);
        define('REDIS_CONNECTION', $redis);
    } catch (Exception $e) {
        logMessage("Redis connection failed: " . $e->getMessage(), 'ERROR');
        define('REDIS_CONNECTION', null);
    }
}

// Set advanced error handling
if (IS_PRODUCTION) {
    set_error_handler(function($severity, $message, $file, $line) {
        if (!(error_reporting() & $severity)) {
            return;
        }
        throw new ErrorException($message, 0, $severity, $file, $line);
    });
}

// Advanced session security - Only set if session hasn't started
if (session_status() === PHP_SESSION_NONE) {
    if (SESSION_SECURE_COOKIE) {
        ini_set('session.cookie_secure', 1);
    }
    ini_set('session.cookie_httponly', SESSION_HTTP_ONLY ? 1 : 0);
    ini_set('session.cookie_samesite', SESSION_SAME_SITE);
}

// Log configuration load
logMessage("Advanced configuration loaded for environment: " . ENVIRONMENT, 'INFO');
?>
