<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

// Start session for CSRF protection
if (session_status() === PHP_SESSION_NONE) {
    session_start();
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

// Handle POST request for registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        respond(400, ['error' => 'Invalid JSON body']);
    }
    
    // Validate CSRF token
    $csrfToken = $input['csrf_token'] ?? '';
    if (!validateCSRFToken($csrfToken)) {
        logAudit(null, 'REGISTRATION_CSRF_FAIL', 'Invalid CSRF token');
        respond(403, ['error' => 'Invalid CSRF token']);
    }
    
    // Rate limiting
    if (!rateLimit('registration', 3, 3600)) {
        logAudit(null, 'REGISTRATION_RATE_LIMIT', 'Too many registration attempts');
        respond(429, ['error' => 'Too many registration attempts. Please try again later.']);
    }
    
    // Validate required fields
    $required = ['email', 'password', 'first_name', 'last_name'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            respond(400, ['error' => "Missing required field: $field"]);
        }
    }
    
    // Sanitize inputs
    $email = sanitizeInput($input['email']);
    $password = $input['password'];
    $firstName = sanitizeInput($input['first_name']);
    $lastName = sanitizeInput($input['last_name']);
    $phone = sanitizeInput($input['phone'] ?? '');
    
    // Validate email
    if (!validateEmail($email)) {
        respond(400, ['error' => 'Invalid email format']);
    }
    
    // Validate password
    $passwordErrors = validatePassword($password);
    if (!empty($passwordErrors)) {
        respond(400, ['error' => 'Password validation failed', 'details' => $passwordErrors]);
    }
    
    try {
        $pdo = pdo();
        
        // Check if email already exists
        $emailHash = hash('sha256', $email);
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email_hash = ? LIMIT 1');
        $stmt->execute([$emailHash]);
        
        if ($stmt->fetch()) {
            logAudit(null, 'REGISTRATION_DUPLICATE_EMAIL', "Duplicate email attempt: $email");
            respond(409, ['error' => 'Email already registered']);
        }
        
        // Create user
        $userId = createUser($email, $password, $firstName, $lastName, $phone);
        
        // Create virtual bank account for the user
        $accountNumber = createBankAccount($userId, 'checking');
        
        // Log successful registration
        logAudit($userId, 'REGISTRATION_SUCCESS', "User registered successfully with account $accountNumber");
        
        // Create session
        $sessionToken = generateSessionToken();
        $deviceFingerprint = $input['device_fingerprint'] ?? 'web_browser';
        $ip = getClientIP();
        $country = $input['country'] ?? 'US';
        $userAgent = getUserAgent();
        
        $deviceId = ensureDevice($userId, $deviceFingerprint, $userAgent);
        
        // Insert session with 1-hour expiry
        $sessionStmt = $pdo->prepare('
            INSERT INTO sessions (user_id, device_id, session_token, ip, country, user_agent, expires_at)
            VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))
        ');
        $sessionStmt->execute([$userId, $deviceId, $sessionToken, $ip, $country, $userAgent]);
        
        // Update user last login
        $updateStmt = $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
        $updateStmt->execute([$userId]);
        
        // Set session variables
        $_SESSION['user_id'] = $userId;
        $_SESSION['session_token'] = $sessionToken;
        $_SESSION['email'] = $email;
        
        respond(201, [
            'success' => true,
            'message' => 'Registration successful',
            'user' => [
                'id' => $userId,
                'email' => $email,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'account_number' => $accountNumber
            ],
            'session_token' => $sessionToken
        ]);
        
    } catch (Exception $e) {
        error_log("Registration error: " . $e->getMessage());
        logAudit(null, 'REGISTRATION_ERROR', 'Database error during registration');
        respond(500, ['error' => 'Internal server error']);
    }
}

// Invalid method
respond(405, ['error' => 'Method not allowed']);
