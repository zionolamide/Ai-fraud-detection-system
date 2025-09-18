<?php
/**
 * Application Configuration
 * General application settings and constants
 */

// Application settings
define('APP_NAME', 'FraudGuard AI');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'development'); // development, staging, production

// Security settings
define('SESSION_LIFETIME', 3600); // 1 hour
define('CSRF_TOKEN_LIFETIME', 3600); // 1 hour
define('PASSWORD_MIN_LENGTH', 8);

// AI Service settings
define('AI_SERVICE_URL', 'http://localhost:5000');
define('AI_SERVICE_TIMEOUT', 30); // seconds

// Email settings
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('EMAIL_FROM', 'noreply@fraudguard.ai');

// File upload settings
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf']);

// Pagination settings
define('ITEMS_PER_PAGE', 20);
define('MAX_PAGES', 100);

// Cache settings
define('CACHE_ENABLED', true);
define('CACHE_LIFETIME', 300); // 5 minutes

// Debug settings
define('DEBUG_MODE', APP_ENV === 'development');
define('LOG_ERRORS', true);
define('DISPLAY_ERRORS', DEBUG_MODE);

// Paths
define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('UPLOADS_PATH', PUBLIC_PATH . '/uploads');
