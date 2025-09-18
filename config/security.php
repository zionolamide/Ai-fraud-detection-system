<?php
/**
 * Security Configuration
 * Security-related settings and constants
 */

// Password hashing
define('PASSWORD_ALGO', PASSWORD_ARGON2ID);
define('PASSWORD_OPTIONS', [
    'memory_cost' => 65536, // 64MB
    'time_cost' => 4,
    'threads' => 3,
]);

// Rate limiting
define('RATE_LIMIT_MAX_ATTEMPTS', 5);
define('RATE_LIMIT_WINDOW', 900); // 15 minutes
define('RATE_LIMIT_BLOCK_TIME', 3600); // 1 hour

// CSRF protection
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_LENGTH', 32);

// Session security
define('SESSION_SECURE', false); // Set to true in production with HTTPS
define('SESSION_HTTP_ONLY', true);
define('SESSION_SAME_SITE', 'Strict');

// Input validation
define('MAX_INPUT_LENGTH', 10000);
define('SANITIZE_HTML', true);

// File upload security
define('MAX_FILENAME_LENGTH', 255);
define('DISALLOWED_EXTENSIONS', [
    'php', 'php3', 'php4', 'php5', 'phtml', 'exe', 'bat', 'cmd', 'com',
    'scr', 'pif', 'jar', 'java', 'class', 'vb', 'vbs', 'js', 'hta'
]);

// Security headers
define('SECURITY_HEADERS', [
    'X-Frame-Options' => 'SAMEORIGIN',
    'X-Content-Type-Options' => 'nosniff',
    'X-XSS-Protection' => '1; mode=block',
    'Referrer-Policy' => 'strict-origin-when-cross-origin',
    'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; connect-src 'self'",
]);

// Encryption
define('ENCRYPTION_KEY', 'your-32-character-encryption-key-here'); // Change this!
define('ENCRYPTION_METHOD', 'AES-256-CBC');

// API security
define('API_RATE_LIMIT', 100); // requests per minute
define('API_KEY_LENGTH', 64);
define('JWT_SECRET', 'your-jwt-secret-key-here'); // Change this!
define('JWT_EXPIRY', 3600); // 1 hour

// Audit logging
define('AUDIT_LOG_ENABLED', true);
define('AUDIT_LOG_PATH', ROOT_PATH . '/logs/audit.log');
define('AUDIT_SENSITIVE_ACTIONS', [
    'login', 'logout', 'password_change', 'admin_action',
    'fund_transfer', 'payment', 'user_creation', 'user_deletion'
]);
