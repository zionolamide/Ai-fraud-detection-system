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
