<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ai_fallback.php';
require_once __DIR__ . '/security.php';

// Start session for authentication
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => true,
        'cookie_samesite' => 'Strict'
    ]);
}

function respond($status, $data) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Handle GET request for CSRF token
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    respond(200, ['csrf_token' => generateCSRFToken()]);
    exit;
}

// Handle POST request for login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        respond(400, ['error' => 'Invalid JSON body']);
    }
    
    // Validate CSRF token
    $csrfToken = $input['csrf_token'] ?? '';
    if (!validateCSRFToken($csrfToken)) {
        logAudit(null, 'LOGIN_CSRF_FAIL', 'Invalid CSRF token');
        respond(403, ['error' => 'Invalid CSRF token']);
    }
    
    // Rate limiting
    if (!rateLimit('login', 5, 900)) {
        logAudit(null, 'LOGIN_RATE_LIMIT', 'Too many login attempts');
        respond(429, ['error' => 'Too many login attempts. Please try again later.']);
    }
    
    // Validate required fields
    if (empty($input['email']) || empty($input['password'])) {
        respond(400, ['error' => 'Email and password are required']);
    }
    
    // Sanitize inputs
    $email = sanitizeInput($input['email']);
    $password = $input['password'];
    $deviceFingerprint = $input['device_fingerprint'] ?? 'web_browser';
    $country = $input['country'] ?? 'US';
    
    // Validate email
    if (!validateEmail($email)) {
        respond(400, ['error' => 'Invalid email format']);
    }
    
    try {
        $pdo = pdo();
        
        // Authenticate user
        $user = validateUser($email, $password);
        
        if (!$user) {
            logAudit(null, 'LOGIN_FAIL', "Failed login attempt for email: $email");
            respond(401, ['error' => 'Invalid email or password']);
        }
        
        // Check if user is active
        $stmt = $pdo->prepare('SELECT is_active FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $userStatus = $stmt->fetch();
        
        if (!$userStatus || !$userStatus['is_active']) {
            logAudit($user['id'], 'LOGIN_INACTIVE', 'Attempt to login to inactive account');
            respond(403, ['error' => 'Account is deactivated']);
        }
        
        // AI Fraud Detection for login
        $ip = getClientIP();
        $userAgent = getUserAgent();
        
        $aiPayload = [
            'userId' => $user['id'],
            'deviceFingerprint' => $deviceFingerprint,
            'ip' => $ip,
            'country' => $country,
            'failedAttempts' => $_SESSION['login_attempts'] ?? 0,
            'newDevice' => 0, // Will be determined by device check
            'geoDistanceKm' => 0.0,
            'loginVelocity1h' => 0,
            'behaviorDeviation' => 0.0,
        ];
        
        // Try Python AI; fallback to PHP model
        $ai = null; $statusCode = 0; $result = '';
        try {
            $ch = curl_init('http://127.0.0.1:8000/score/login');
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($aiPayload));
            $result = curl_exec($ch) ?: '';
            $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE) ?: 0;
            curl_close($ch);
        } catch (Throwable $e) {}
        
        if ($statusCode >= 200 && $statusCode < 300) {
            $parsed = json_decode($result, true);
            $ai = is_array($parsed) ? $parsed : ai_score_login($aiPayload);
        } else {
            $ai = ai_score_login($aiPayload);
        }
        
        // Check AI recommendation
        $recommendedAction = $ai['recommendedAction'] ?? 'allow';
        if ($recommendedAction === 'block') {
            logAudit($user['id'], 'LOGIN_BLOCKED', 'Login blocked by AI fraud detection');
            respond(403, ['error' => 'Login blocked due to security concerns']);
        }
        
        // Create session
        $sessionToken = generateSessionToken();
        $deviceId = ensureDevice($user['id'], $deviceFingerprint, $userAgent);
        
        // Insert session with 1-hour expiry
        $sessionStmt = $pdo->prepare('
            INSERT INTO sessions (user_id, device_id, session_token, ip, country, user_agent, expires_at)
            VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))
        ');
        $sessionStmt->execute([$user['id'], $deviceId, $sessionToken, $ip, $country, $userAgent]);
        
        // Update user last login
        $updateStmt = $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
        $updateStmt->execute([$user['id']]);
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['session_token'] = $sessionToken;
        $_SESSION['email'] = $email;
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        
        // Persist risk score
        try {
            insertRiskScore('login', $user['id'], 'ato', floatval($ai['score'] ?? 0), $recommendedAction, $ai['topFactors'] ?? []);
        } catch (Throwable $e) {
            error_log("Risk score insertion error: " . $e->getMessage());
        }
        
        // Log successful login
        logAudit($user['id'], 'LOGIN_SUCCESS', 'User logged in successfully');
        
        respond(200, [
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $user['id'],
                'email' => $email,
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name']
            ],
            'session_token' => $sessionToken,
            'fraud_detection' => [
                'score' => $ai['score'] ?? 0,
                'confidence' => $ai['confidence'] ?? 0,
                'action' => $recommendedAction,
                'topFactors' => $ai['topFactors'] ?? []
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        logAudit(null, 'LOGIN_ERROR', 'Database error during login');
        respond(500, ['error' => 'Internal server error']);
    }
}

// Invalid method
respond(405, ['error' => 'Method not allowed']);


