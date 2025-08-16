<?php
/**
 * Configuration Helper Functions
 * 
 * This file provides utility functions for working with the advanced configuration
 * settings defined in configuration.php
 */

/**
 * Get configuration value with fallback
 */
function getConfig($key, $default = null) {
    if (defined($key)) {
        return constant($key);
    }
    return $default;
}

/**
 * Check if a feature is enabled
 */
function isFeatureEnabled($feature) {
    $feature_map = [
        'search_filters' => ENABLE_SEARCH_FILTERS,
        'notifications' => ENABLE_NOTIFICATIONS,
        'file_uploads' => ENABLE_FILE_UPLOADS,
        'vendor_approval' => ENABLE_VENDOR_APPROVAL,
        'bid_evaluation' => ENABLE_BID_EVALUATION,
        'caching' => ENABLE_CACHING,
        'api' => API_ENABLED,
        'email_notifications' => ENABLE_EMAIL_NOTIFICATIONS,
        'auto_backup' => ENABLE_AUTO_BACKUP
    ];
    
    return isset($feature_map[$feature]) ? $feature_map[$feature] : false;
}

/**
 * Get user role configuration
 */
function getUserRoleConfig($role) {
    if (isset(USER_ROLES[$role])) {
        return USER_ROLES[$role];
    }
    return null;
}

/**
 * Check if user has permission
 */
function hasPermission($user_role, $permission) {
    $role_config = getUserRoleConfig($user_role);
    if (!$role_config) {
        return false;
    }
    
    // Super admin has all permissions
    if (in_array('*', $role_config['permissions'])) {
        return true;
    }
    
    return in_array($permission, $role_config['permissions']);
}

/**
 * Get cache TTL for specific item type
 */
function getCacheTTL($item_type) {
    if (isset(CACHE_TTL[$item_type])) {
        return CACHE_TTL[$item_type];
    }
    return CACHE_TTL['tenders']; // Default fallback
}

/**
 * Get rate limit for specific action
 */
function getRateLimit($action) {
    if (isset(RATE_LIMIT_MAX_REQUESTS[$action])) {
        return RATE_LIMIT_MAX_REQUESTS[$action];
    }
    return RATE_LIMIT_MAX_REQUESTS['default'];
}

/**
 * Get upload security settings
 */
function getUploadSecurity($setting = null) {
    if ($setting === null) {
        return UPLOAD_SECURITY;
    }
    return UPLOAD_SECURITY[$setting] ?? null;
}

/**
 * Get upload processing settings
 */
function getUploadProcessing($setting = null) {
    if ($setting === null) {
        return UPLOAD_PROCESSING;
    }
    return UPLOAD_PROCESSING[$setting] ?? null;
}

/**
 * Get notification channel status
 */
function isNotificationChannelEnabled($channel) {
    if (isset(NOTIFICATION_CHANNELS[$channel])) {
        return NOTIFICATION_CHANNELS[$channel];
    }
    return false;
}

/**
 * Get notification template path
 */
function getNotificationTemplate($type) {
    if (isset(NOTIFICATION_TEMPLATES[$type])) {
        return NOTIFICATION_TEMPLATES[$type];
    }
    return null;
}

/**
 * Get bid evaluation criteria
 */
function getBidEvaluationCriteria() {
    return BID_EVALUATION['criteria'];
}

/**
 * Get bid evaluation weightage
 */
function getBidEvaluationWeightage($criterion) {
    if (isset(BID_EVALUATION['weightage'][$criterion])) {
        return BID_EVALUATION['weightage'][$criterion];
    }
    return 0;
}

/**
 * Get search configuration
 */
function getSearchConfig($setting = null) {
    if ($setting === null) {
        return SEARCH_CONFIG;
    }
    return SEARCH_CONFIG[$setting] ?? null;
}

/**
 * Get export configuration
 */
function getExportConfig($setting = null) {
    if ($setting === null) {
        return EXPORT_CONFIG;
    }
    return EXPORT_CONFIG[$setting] ?? null;
}

/**
 * Get monitoring configuration
 */
function getMonitoringConfig($setting = null) {
    if ($setting === null) {
        return MONITORING_CONFIG;
    }
    return MONITORING_CONFIG[$setting] ?? null;
}

/**
 * Get SEO configuration
 */
function getSEOConfig($setting = null) {
    if ($setting === null) {
        return SEO_CONFIG;
    }
    return SEO_CONFIG[$setting] ?? null;
}

/**
 * Get analytics configuration
 */
function getAnalyticsConfig($setting = null) {
    if ($setting === null) {
        return ANALYTICS_CONFIG;
    }
    return ANALYTICS_CONFIG[$setting] ?? null;
}

/**
 * Get integration configuration
 */
function getIntegrationConfig($category, $service = null) {
    if (!isset(INTEGRATION_CONFIG[$category])) {
        return null;
    }
    
    if ($service === null) {
        return INTEGRATION_CONFIG[$category];
    }
    
    return INTEGRATION_CONFIG[$category][$service] ?? false;
}

/**
 * Check if environment is production
 */
function isProduction() {
    return IS_PRODUCTION;
}

/**
 * Check if environment is development
 */
function isDevelopment() {
    return IS_DEVELOPMENT || IS_LOCAL;
}

/**
 * Get current environment
 */
function getCurrentEnvironment() {
    return ENVIRONMENT;
}

/**
 * Get database options for PDO
 */
function getDatabaseOptions() {
    return DB_OPTIONS;
}

/**
 * Get session configuration
 */
function getSessionConfig() {
    return [
        'lifetime' => SESSION_LIFETIME,
        'secure' => SESSION_SECURE_COOKIE,
        'httponly' => SESSION_HTTP_ONLY,
        'samesite' => SESSION_SAME_SITE,
        'refresh_time' => SESSION_REFRESH_TIME,
        'max_age' => SESSION_MAX_AGE
    ];
}

/**
 * Validate configuration for specific feature
 */
function validateFeatureConfig($feature) {
    $errors = [];
    
    switch ($feature) {
        case 'database':
            if (!defined('DB_HOST') || !defined('DB_NAME')) {
                $errors[] = "Database configuration is incomplete";
            }
            break;
            
        case 'email':
            if (ENABLE_EMAIL_NOTIFICATIONS && empty(SMTP_HOST)) {
                $errors[] = "SMTP configuration is required for email notifications";
            }
            break;
            
        case 'caching':
            if (ENABLE_CACHING && CACHE_DRIVER === 'redis') {
                if (!extension_loaded('redis')) {
                    $errors[] = "Redis extension is required for Redis caching";
                }
            }
            break;
            
        case 'file_uploads':
            if (ENABLE_FILE_UPLOADS && !is_dir(UPLOAD_DIR)) {
                $errors[] = "Upload directory does not exist";
            }
            break;
    }
    
    return $errors;
}

/**
 * Get all configuration errors
 */
function getAllConfigErrors() {
    $errors = [];
    
    $features = ['database', 'email', 'caching', 'file_uploads'];
    foreach ($features as $feature) {
        $feature_errors = validateFeatureConfig($feature);
        if (!empty($feature_errors)) {
            $errors[$feature] = $feature_errors;
        }
    }
    
    return $errors;
}

/**
 * Check if configuration is valid
 */
function isConfigurationValid() {
    return empty(getAllConfigErrors());
}
?>
