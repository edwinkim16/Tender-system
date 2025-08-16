# Configuration System Documentation

## Overview

The Tender Management System uses a two-tier configuration system:

1. **`config.php`** - Base configuration with essential settings
2. **`configuration.php`** - Advanced configuration that extends and complements the base config

## File Structure

```
├── config.php              # Base configuration
├── configuration.php       # Advanced configuration
├── includes/
│   └── config_helper.php  # Configuration utility functions
└── config/                 # Configuration files directory
    └── encryption.key     # Auto-generated encryption key
```

## Usage

### Basic Usage

Include the advanced configuration in your PHP files:

```php
<?php
require_once 'config.php';           // Base configuration
require_once 'configuration.php';     // Advanced configuration
require_once 'includes/config_helper.php'; // Helper functions
?>
```

### Environment Detection

The system automatically detects your environment based on the hostname:

- **Local**: `localhost`, `127.0.0.1`
- **Development**: Contains `dev` or `development`
- **Staging**: Contains `staging` or `test`
- **Production**: All other hostnames

### Configuration Constants

#### Environment Constants
```php
ENVIRONMENT          // Current environment (local, development, staging, production)
IS_PRODUCTION        // Boolean for production environment
IS_STAGING          // Boolean for staging environment
IS_DEVELOPMENT      // Boolean for development environment
IS_LOCAL            // Boolean for local environment
```

#### Advanced Security
```php
ENCRYPTION_KEY      // Auto-generated 32-character encryption key
HASH_ALGORITHM      // Hashing algorithm (sha256)
PASSWORD_ALGORITHM  // Password hashing algorithm (PASSWORD_ARGON2ID)
PASSWORD_COST       // Password hashing cost factor
```

#### Rate Limiting
```php
RATE_LIMIT_ENABLED  // Enable/disable rate limiting
RATE_LIMIT_WINDOW   // Time window for rate limiting (seconds)
RATE_LIMIT_MAX_REQUESTS  // Maximum requests per action type
```

#### Advanced Caching
```php
CACHE_DRIVER        // Cache driver (file, redis, memcached)
CACHE_PREFIX        // Cache key prefix
CACHE_TTL           // Time-to-live for different content types
```

## Helper Functions

### Feature Checks
```php
// Check if a feature is enabled
if (isFeatureEnabled('search_filters')) {
    // Search filters are enabled
}

// Check if notifications are enabled
if (isFeatureEnabled('notifications')) {
    // Notifications are enabled
}
```

### User Permissions
```php
// Check if user has specific permission
if (hasPermission('admin', 'manage_tenders')) {
    // User can manage tenders
}

// Get role configuration
$role_config = getUserRoleConfig('vendor');
```

### Configuration Values
```php
// Get configuration value with fallback
$cache_ttl = getConfig('CACHE_TTL', 3600);

// Get specific cache TTL
$tender_cache_ttl = getCacheTTL('tenders');

// Get rate limit for specific action
$login_rate_limit = getRateLimit('login');
```

### Environment Checks
```php
// Check environment
if (isProduction()) {
    // Production-specific code
}

if (isDevelopment()) {
    // Development-specific code
}

$env = getCurrentEnvironment();
```

## Configuration Categories

### 1. Database Configuration
- Connection pooling settings
- PDO options
- Connection limits

### 2. Security Configuration
- Encryption keys
- Password policies
- Session security
- Rate limiting

### 3. File Upload Configuration
- Security settings
- Processing options
- File validation

### 4. Notification Configuration
- Multiple channels (email, SMS, push, webhook)
- Template management
- Channel enable/disable

### 5. Caching Configuration
- Multiple drivers (file, Redis, Memcached)
- TTL settings per content type
- Cache prefixes

### 6. API Configuration
- JWT settings
- Authentication methods
- Rate limiting strategies

### 7. User Management
- Role-based permissions
- Registration settings
- Approval workflows

### 8. Tender Management
- Bid evaluation criteria
- Modification policies
- Document requirements

### 9. Search and Export
- Search algorithms
- Export formats
- Result limits

### 10. Monitoring and Analytics
- Performance monitoring
- Error tracking
- Analytics integration

## Environment-Specific Overrides

The advanced configuration automatically adjusts settings based on environment:

### Production
- Debug mode disabled
- Caching enabled
- Auto-backup enabled
- Secure cookies enabled
- Error display disabled

### Development/Local
- Debug mode enabled
- Caching disabled
- Error display enabled
- Less strict security

## Validation

The configuration system includes built-in validation:

```php
// Validate specific feature
$errors = validateFeatureConfig('database');

// Get all configuration errors
$all_errors = getAllConfigErrors();

// Check if configuration is valid
if (isConfigurationValid()) {
    // Configuration is valid
}
```

## Security Features

### Encryption
- Auto-generated encryption keys
- Secure key storage
- Key rotation support

### Session Security
- HTTP-only cookies
- Secure cookies (production)
- Same-site policy
- Session lifetime management

### Rate Limiting
- Per-action rate limits
- Configurable time windows
- IP-based tracking

## Performance Features

### Caching
- Multiple cache drivers
- Content-specific TTL
- Cache invalidation
- Redis/Memcached support

### Database
- Connection pooling
- PDO optimization
- Query optimization settings

## Monitoring and Logging

### Logging
- Structured logging
- Log rotation
- Multiple log levels
- Performance logging

### Monitoring
- Resource usage tracking
- Performance metrics
- Alert thresholds
- Uptime monitoring

## Integration Support

### Payment Gateways
- Stripe
- PayPal
- Razorpay

### SMS Services
- Twilio
- AWS SNS

### Storage Services
- AWS S3
- Google Cloud Storage
- Azure Blob Storage

## Best Practices

### 1. Environment Separation
- Use different configurations for different environments
- Never commit production keys to version control
- Use environment variables for sensitive data

### 2. Security
- Regularly rotate encryption keys
- Use strong password policies
- Enable rate limiting in production
- Validate all configuration values

### 3. Performance
- Enable caching in production
- Use appropriate TTL values
- Monitor resource usage
- Optimize database connections

### 4. Maintenance
- Regular configuration validation
- Monitor configuration errors
- Update configuration documentation
- Test configuration changes

## Troubleshooting

### Common Issues

1. **Configuration not loading**
   - Check file paths
   - Verify PHP syntax
   - Check file permissions

2. **Environment detection issues**
   - Verify hostname configuration
   - Check server variables
   - Manual environment override

3. **Feature not working**
   - Check if feature is enabled
   - Verify configuration values
   - Check validation errors

### Debug Mode

Enable debug mode to see configuration errors:

```php
define('DEBUG_MODE', true);
```

Configuration errors will be logged and displayed when debug mode is enabled.

## Migration Guide

### From Single Config File

1. Keep existing `config.php` as base configuration
2. Add `require_once 'configuration.php';` after base config
3. Use helper functions for configuration access
4. Gradually migrate to advanced configuration features

### Adding New Configuration

1. Add constants to appropriate section in `configuration.php`
2. Add validation in `validateAdvancedConfig()`
3. Add helper functions in `config_helper.php`
4. Update documentation

## Support

For configuration-related issues:

1. Check the validation functions
2. Review environment detection
3. Verify file permissions
4. Check PHP error logs
5. Use debug mode for detailed error information

## Version History

- **v1.0.0** - Initial advanced configuration
- **v1.1.0** - Added helper functions and validation
- **v1.2.0** - Enhanced security and monitoring features
