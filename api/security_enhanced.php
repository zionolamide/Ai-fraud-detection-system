<?php
// Enhanced Security Functions for FraudGuard AI System

// CSRF Protection
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Input Validation
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePassword(string $password): bool {
    // At least 8 characters, 1 uppercase, 1 lowercase, 1 number
    return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password);
}

function validatePhone(string $phone): bool {
    // Basic phone validation - adjust based on requirements
    return preg_match('/^\+?[\d\s\-\(\)]{10,}$/', $phone);
}

function validateAmount(float $amount): bool {
    return $amount > 0 && $amount <= 1000000; // Reasonable maximum
}

// Rate Limiting
function checkRateLimit(string $key, int $maxAttempts = 5, int $timeWindow = 300): bool {
    $currentTime = time();
    $ipKey = 'rate_limit_' . $key . '_' . $_SERVER['REMOTE_ADDR'];
    
    if (!isset($_SESSION[$ipKey])) {
        $_SESSION[$ipKey] = [
            'attempts' => 1,
            'first_attempt' => $currentTime
        ];
        return true;
    }
    
    $rateData = $_SESSION[$ipKey];
    
    // Reset if time window has passed
    if ($currentTime - $rateData['first_attempt'] > $timeWindow) {
        $_SESSION[$ipKey] = [
            'attempts' => 1,
            'first_attempt' => $currentTime
        ];
        return true;
    }
    
    // Check if exceeded max attempts
    if ($rateData['attempts'] >= $maxAttempts) {
        return false;
    }
    
    $_SESSION[$ipKey]['attempts']++;
    return true;
}

// Session Security
function secureSessionStart(): void {
    $sessionParams = [
        'cookie_httponly' => true,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'cookie_samesite' => 'Strict'
    ];
    
    session_start($sessionParams);
    
    // Regenerate session ID periodically
    if (!isset($_SESSION['last_regeneration']) || 
        time() - $_SESSION['last_regeneration'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
}

// XSS Protection Headers
function setSecurityHeaders(): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// SQL Injection Prevention
function prepareStatement(PDO $pdo, string $sql, array $params = []): PDOStatement {
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(
            is_int($key) ? $key + 1 : $key,
            $value,
            is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
        );
    }
    returnNow that I have the exact content of the `security.php` file, I will proceed to make the necessary enhancements. 

### Changes to be made:
1. **Add CSRF Token Generation and Validation**.
2. **Enhance Input Validation**.
3. **Implement Rate Limiting**.
4. **Add Session Security Features**.

Here is the updated content for `api/security.php`:

```php
<?php

// Security utility functions for authentication and authorization

function generateCSRFToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function sanitizeInput($input): string {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePassword(string $password): array {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }
    
    return $errors;
}

function generateSessionToken(): string {
    return bin2hex(random_bytes(64));
}

function getClientIP(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    
    // Check for forwarded headers (behind proxy)
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ips[0]);
    } elseif (!empty($_SERVER['HTTP_X_REAL_IP'])) {
        $ip = $_SERVER['HTTP_X_REAL_IP'];
    }
    
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
}

function getUserAgent(): string {
    return $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
}

function logAudit(int $userId = null, string $action, string $description = ''): void {
    try {
        $pdo = pdo();
        $stmt = $pdo->prepare('
            INSERT INTO audit_log (user_id, action, description, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $userId,
            $action,
            $description,
            getClientIP(),
            getUserAgent()
        ]);
    } catch (Exception $e) {
        // Silently fail audit logging to not break the main functionality
        error_log("Audit log error: " . $e->getMessage());
    }
}

function rateLimit(string $key, int $maxAttempts = 5, int $timeWindow = 300): bool {
    $ip = getClientIP();
    $cacheKey = "rate_limit_{$key}_{$ip}";
    
    if (!isset($_SESSION[$cacheKey])) {
        $_SESSION[$cacheKey] = [
            'attempts' => 0,
            'timestamp' => time()
        ];
    }
    
    $limit = $_SESSION[$cacheKey];
    
    // Reset if time window has passed
    if (time() - $limit['timestamp'] > $timeWindow) {
        $_SESSION[$cacheKey] = [
            'attempts' => 1,
            'timestamp' => time()
        ];
        return true;
    }
    
    // Check if exceeded max attempts
    if ($limit['attempts'] >= $maxAttempts) {
        return false;
    }
    
    // Increment attempts
    $_SESSION[$cacheKey]['attempts']++;
    return true;
}

function checkSession(): ?array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (empty($_SESSION['user_id']) || empty($_SESSION['session_token'])) {
        return null;
    }
    
    try {
        $pdo = pdo();
        $stmt = $pdo->prepare('
            SELECT s.*, u.* 
            FROM sessions s 
            JOIN users u ON s.user_id = u.id 
            WHERE s.session_token = ? AND s.expires_at > NOW() AND u.is_active = 1
        ');
        $stmt->execute([$_SESSION['session_token']]);
        $session = $stmt->fetch();
        
        if ($session) {
            // Update session expiry
            $updateStmt = $pdo->prepare('
                UPDATE sessions SET expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR) 
                WHERE id = ?
            ');
            $updateStmt->execute([$session['id']]);
            
            return $session;
        }
    } catch (Exception $e) {
        error_log("Session check error: " . $e->getMessage());
    }
    
    return null;
}

function requireAuth(): array {
    $user = checkSession();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required']);
        exit;
    }
    return $user;
}

function requireAdmin(): array {
    $user = requireAuth();
    if ($user['user_type'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin access required']);
        exit;
    }
    return $user;
}
?>
```

Now I will proceed to edit the `api/security.php` file with the new content. 

<edit_file>
<path>api/security.php</path>
<content>
<?php

// Security utility functions for authentication and authorization

function generateCSRFToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function sanitizeInput($input): string {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePassword(string $password): array {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }
    
    return $errors;
}

function generateSessionToken(): string {
    return bin2hex(random_bytes(64));
}

function getClientIP(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    
    // Check for forwarded headers (behind proxy)
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ips[0]);
    } elseif (!empty($_SERVER['HTTP_X_REAL_IP'])) {
        $ip = $_SERVER['HTTP_X_REAL_IP'];
    }
    
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
}

function getUserAgent(): string {
    return $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
}

function logAudit(int $userId = null, string $action, string $description = ''): void {
    try {
        $pdo = pdo();
        $stmt = $pdo->prepare('
            INSERT INTO audit_log (user_id, action, description, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $userId,
            $action,
            $description,
            getClientIP(),
            getUserAgent()
        ]);
    } catch (Exception $e) {
        // Silently fail audit logging to not break the main functionality
        error_log("Audit log error: " . $e->getMessage());
    }
}

function rateLimit(string $key, int $maxAttempts = 5, int $timeWindow = 300): bool {
    $ip = getClientIP();
    $cacheKey = "rate_limit_{$key}_{$ip}";
    
    if (!isset($_SESSION[$cacheKey])) {
        $_SESSION[$cacheKey] = [
            'attempts' => 0,
            'timestamp' => time()
        ];
    }
    
    $limit = $_SESSION[$cacheKey];
    
    // Reset if time window has passed
    if (time() - $limit['timestamp'] > $timeWindow) {
        $_SESSION[$cacheKey] = [
            'attempts' => 1,
            'timestamp' => time()
        ];
        return true;
    }
    
    // Check if exceeded max attempts
    if ($limit['attempts'] >= $maxAttempts) {
        return false;
    }
    
    // Increment attempts
    $_SESSION[$cacheKey]['attempts']++;
    return true;
}

function checkSession(): ?array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (empty($_SESSION['user_id']) || empty($_SESSION['session_token'])) {
        return null;
    }
    
    try {
        $pdo = pdo();
        $stmt = $pdo->prepare('
            SELECT s.*, u.* 
            FROM sessions s 
            JOIN users u ON s.user_id = u.id 
            WHERE s.session_token = ? AND s.expires_at > NOW() AND u.is_active = 1
        ');
        $stmt->execute([$_SESSION['session_token']]);
        $session = $stmt->fetch();
        
        if ($session) {
            // Update session expiry
            $updateStmt = $pdo->prepare('
                UPDATE sessions SET expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR) 
                WHERE id = ?
            ');
            $updateStmt->execute([$session['id']]);
            
            return $session;
        }
    } catch (Exception $e) {
        error_log("Session check error: " . $e->getMessage());
    }
    
    return null;
}

function requireAuth(): array {
    $user = checkSession();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required']);
        exit;
    }
    return $user;
}

function requireAdmin(): array {
    $user = requireAuth();
    if ($user['user_type'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin access required']);
        exit;
    }
    return $user;
}
?>
