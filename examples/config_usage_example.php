<?php
/**
 * Configuration Usage Examples
 * 
 * This file demonstrates how to use the advanced configuration system
 * in practical scenarios.
 */

// Include the configuration files
require_once '../config.php';
require_once '../configuration.php';
require_once '../includes/config_helper.php';

// Example 1: Environment-based configuration
echo "<h2>Environment Information</h2>";
echo "Current Environment: " . getCurrentEnvironment() . "<br>";
echo "Is Production: " . (isProduction() ? 'Yes' : 'No') . "<br>";
echo "Is Development: " . (isDevelopment() ? 'Yes' : 'No') . "<br>";

// Example 2: Feature checks
echo "<h2>Feature Status</h2>";
$features = ['search_filters', 'notifications', 'file_uploads', 'caching', 'api'];
foreach ($features as $feature) {
    $status = isFeatureEnabled($feature) ? 'Enabled' : 'Disabled';
    echo ucfirst(str_replace('_', ' ', $feature)) . ": $status<br>";
}

// Example 3: User permissions
echo "<h2>User Permissions</h2>";
$roles = ['super_admin', 'admin', 'vendor'];
$permissions = ['manage_tenders', 'submit_bids', 'view_reports'];

foreach ($roles as $role) {
    echo "<h3>$role</h3>";
    foreach ($permissions as $permission) {
        $has_permission = hasPermission($role, $permission) ? 'Yes' : 'No';
        echo "$permission: $has_permission<br>";
    }
}

// Example 4: Configuration values
echo "<h2>Configuration Values</h2>";
echo "Cache TTL for tenders: " . getCacheTTL('tenders') . " seconds<br>";
echo "Rate limit for login: " . getRateLimit('login') . " requests per hour<br>";
echo "Upload max file size: " . (MAX_FILE_SIZE / (1024 * 1024)) . " MB<br>";

// Example 5: Environment-specific settings
echo "<h2>Environment-Specific Settings</h2>";
if (isProduction()) {
    echo "Production settings:<br>";
    echo "- Debug mode: " . (DEBUG_MODE ? 'Enabled' : 'Disabled') . "<br>";
    echo "- Caching: " . (ENABLE_CACHING ? 'Enabled' : 'Disabled') . "<br>";
    echo "- Error display: " . (SHOW_ERRORS ? 'Enabled' : 'Disabled') . "<br>";
} else {
    echo "Development settings:<br>";
    echo "- Debug mode: " . (DEBUG_MODE ? 'Enabled' : 'Disabled') . "<br>";
    echo "- Caching: " . (ENABLE_CACHING ? 'Enabled' : 'Disabled') . "<br>";
    echo "- Error display: " . (SHOW_ERRORS ? 'Enabled' : 'Disabled') . "<br>";
}

// Example 6: Advanced configuration access
echo "<h2>Advanced Configuration</h2>";
echo "Password algorithm: " . PASSWORD_ALGORITHM . "<br>";
echo "Session security: " . (SESSION_SECURE_COOKIE ? 'Secure' : 'Standard') . "<br>";
echo "Rate limiting: " . (RATE_LIMIT_ENABLED ? 'Enabled' : 'Disabled') . "<br>";

// Example 7: Cache configuration
echo "<h2>Cache Configuration</h2>";
echo "Cache driver: " . CACHE_DRIVER . "<br>";
echo "Cache prefix: " . CACHE_PREFIX . "<br>";
echo "Cache TTL settings:<br>";
foreach (CACHE_TTL as $type => $ttl) {
    echo "- $type: $ttl seconds<br>";
}

// Example 8: Upload configuration
echo "<h2>Upload Configuration</h2>";
echo "Upload security:<br>";
foreach (UPLOAD_SECURITY as $setting => $value) {
    if (is_bool($value)) {
        $value = $value ? 'Yes' : 'No';
    }
    echo "- $setting: $value<br>";
}

echo "Upload processing:<br>";
foreach (UPLOAD_PROCESSING as $setting => $value) {
    $value = $value ? 'Yes' : 'No';
    echo "- $setting: $value<br>";
}

// Example 9: Notification configuration
echo "<h2>Notification Configuration</h2>";
echo "Available channels:<br>";
foreach (NOTIFICATION_CHANNELS as $channel => $enabled) {
    $status = $enabled ? 'Enabled' : 'Disabled';
    echo "- $channel: $status<br>";
}

echo "Available templates:<br>";
foreach (NOTIFICATION_TEMPLATES as $type => $template) {
    echo "- $type: $template<br>";
}

// Example 10: Bid evaluation configuration
echo "<h2>Bid Evaluation Configuration</h2>";
echo "Evaluation criteria:<br>";
foreach (BID_EVALUATION['criteria'] as $criterion) {
    $weight = getBidEvaluationWeightage($criterion);
    echo "- $criterion: $weight%<br>";
}
echo "Auto-approval threshold: " . BID_EVALUATION['auto_approval_threshold'] . "%<br>";

// Example 11: Search configuration
echo "<h2>Search Configuration</h2>";
echo "Fulltext search: " . (getSearchConfig('fulltext_search') ? 'Enabled' : 'Disabled') . "<br>";
echo "Fuzzy search: " . (getSearchConfig('fuzzy_search') ? 'Enabled' : 'Disabled') . "<br>";
echo "Max search results: " . getSearchConfig('max_search_results') . "<br>";

// Example 12: Export configuration
echo "<h2>Export Configuration</h2>";
echo "Supported formats:<br>";
foreach (getExportConfig('formats') as $format) {
    echo "- $format<br>";
}
echo "Max records per export: " . getExportConfig('max_records_per_export') . "<br>";

// Example 13: Monitoring configuration
echo "<h2>Monitoring Configuration</h2>";
echo "Performance monitoring: " . (getMonitoringConfig('performance_monitoring') ? 'Enabled' : 'Disabled') . "<br>";
echo "Error tracking: " . (getMonitoringConfig('error_tracking') ? 'Enabled' : 'Disabled') . "<br>";
echo "Uptime monitoring: " . (getMonitoringConfig('uptime_monitoring') ? 'Enabled' : 'Disabled') . "<br>";

// Example 14: SEO configuration
echo "<h2>SEO Configuration</h2>";
$seo_features = ['meta_tags', 'open_graph', 'twitter_cards', 'structured_data', 'sitemap_generation'];
foreach ($seo_features as $feature) {
    $enabled = getSEOConfig($feature) ? 'Enabled' : 'Disabled';
    echo ucfirst(str_replace('_', ' ', $feature)) . ": $enabled<br>";
}

// Example 15: Analytics configuration
echo "<h2>Analytics Configuration</h2>";
echo "Google Analytics: " . (getAnalyticsConfig('google_analytics') ? 'Enabled' : 'Disabled') . "<br>";
echo "Facebook Pixel: " . (getAnalyticsConfig('facebook_pixel') ? 'Enabled' : 'Disabled') . "<br>";
echo "Custom tracking: " . (getAnalyticsConfig('custom_tracking') ? 'Enabled' : 'Disabled') . "<br>";

// Example 16: Integration configuration
echo "<h2>Integration Configuration</h2>";
echo "Payment gateways:<br>";
foreach (getIntegrationConfig('payment_gateway') as $gateway => $enabled) {
    $status = $enabled ? 'Enabled' : 'Disabled';
    echo "- $gateway: $status<br>";
}

echo "SMS gateways:<br>";
foreach (getIntegrationConfig('sms_gateway') as $gateway => $enabled) {
    $status = $enabled ? 'Enabled' : 'Disabled';
    echo "- $gateway: $status<br>";
}

// Example 17: Configuration validation
echo "<h2>Configuration Validation</h2>";
$config_errors = getAllConfigErrors();
if (empty($config_errors)) {
    echo "Configuration is valid!<br>";
} else {
    echo "Configuration errors found:<br>";
    foreach ($config_errors as $feature => $errors) {
        echo "<h3>$feature</h3>";
        foreach ($errors as $error) {
            echo "- $error<br>";
        }
    }
}

// Example 18: Session configuration
echo "<h2>Session Configuration</h2>";
$session_config = getSessionConfig();
foreach ($session_config as $setting => $value) {
    if (is_bool($value)) {
        $value = $value ? 'Yes' : 'No';
    }
    echo ucfirst(str_replace('_', ' ', $setting)) . ": $value<br>";
}

// Example 19: Database configuration
echo "<h2>Database Configuration</h2>";
echo "Host: " . DB_HOST . "<br>";
echo "Database: " . DB_NAME . "<br>";
echo "Charset: " . DB_CHARSET . "<br>";
echo "Max connections: " . DB_MAX_CONNECTIONS . "<br>";
echo "Min connections: " . DB_MIN_CONNECTIONS . "<br>";

// Example 20: Practical usage in conditional logic
echo "<h2>Practical Usage Examples</h2>";

// Example: Conditional feature display
if (isFeatureEnabled('search_filters')) {
    echo "Search filters are available for this user.<br>";
}

// Example: Role-based content
if (hasPermission('admin', 'manage_tenders')) {
    echo "Admin can manage tenders.<br>";
}

// Example: Environment-specific behavior
if (isProduction()) {
    echo "Running in production mode with enhanced security.<br>";
} else {
    echo "Running in development mode with debugging enabled.<br>";
}

// Example: Cache-aware content
if (ENABLE_CACHING) {
    echo "Caching is enabled. Content will be cached for " . getCacheTTL('tenders') . " seconds.<br>";
}

// Example: Rate limiting awareness
if (RATE_LIMIT_ENABLED) {
    echo "Rate limiting is enabled. Login attempts are limited to " . getRateLimit('login') . " per hour.<br>";
}

echo "<br><strong>Configuration system demonstration completed!</strong>";
?>
