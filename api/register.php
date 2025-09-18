<?php
header("Content-Type: application/json");
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

// Enable CORS for development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');

// Set security headers
setSecurityHeaders();

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Secure session start
if (session_status() === PHP_SESSION_NONE) {
    secureSessionStart();
}

function respond($status, $data) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ["error" => "Only POST requests are allowed"]);
}

$data = json_decode(file_get_contents("php://input"), true);

// Validate input data
if (!isset($data['email']) || !isset($data['password']) || !isset($data['username'])) {
    respond(400, ["error" => "Missing required fields"]);
}

$email = strtolower(trim($data['email']));
$password = $data['password'];
$username = trim($data['username']);
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
$deviceFingerprint = $data['deviceFingerprint'] ?? '';
$promotionalCode = $data['promotionalCode'] ?? '';
$hourOfDay = (int)date('H');

// Connect to DB
$pdo = pdo();

try {
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email_hash = SHA2(?, 256) LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        respond(409, ["error" => "Email already registered"]);
    }

    // Check if username already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        respond(409, ["error" => "Username already taken"]);
    }

    // Count registrations from this IP in last hour and day
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE registration_ip = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    $stmt->execute([$ipAddress]);
    $registrationsLastHour = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE registration_ip = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)");
    $stmt->execute([$ipAddress]);
    $registrationsLastDay = (int)$stmt->fetchColumn();

    // Count accounts on this device fingerprint
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM devices WHERE fingerprint = ?");
    $stmt->execute([$deviceFingerprint]);
    $accountsOnDevice = (int)$stmt->fetchColumn();

    // Count accounts from same IP
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE registration_ip = ?");
    $stmt->execute([$ipAddress]);
    $accountsFromSameIP = (int)$stmt->fetchColumn();

    // Prepare payload for AI scoring
    $aiPayload = [
        "email" => $email,
        "ipAddress" => $ipAddress,
        "registrationsLastHour" => $registrationsLastHour,
        "registrationsLastDay" => $registrationsLastDay,
        "deviceFingerprint" => $deviceFingerprint,
        "accountsOnDevice" => $accountsOnDevice,
        "promotionalCode" => $promotionalCode,
        "accountsFromSameIP" => $accountsFromSameIP,
        "hourOfDay" => $hourOfDay,
        "username" => $username,
        "password" => $password,
    ];

    // Call AI service for registration scoring
    $ch = curl_init("http://127.0.0.1:8000/score/registration");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($aiPayload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        respond(500, ["error" => "AI service error"]);
    }

    $aiResult = json_decode($response, true);
    if (!$aiResult || !isset($aiResult['recommendedAction'])) {
        respond(500, ["error" => "Invalid AI service response"]);
    }

    // Take action based on AI recommendation
    if ($aiResult['recommendedAction'] === 'block') {
        respond(403, ["error" => "Registration blocked due to suspicious activity", "details" => $aiResult]);
    } elseif ($aiResult['recommendedAction'] === 'challenge') {
        // For simplicity, treat challenge as block in this demo
        respond(403, ["error" => "Registration requires additional verification", "details" => $aiResult]);
    }

    // Hash password securely
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Insert user record
    $stmt = $pdo->prepare("INSERT INTO users (email_hash, password_hash, username, registration_ip, created_at) VALUES (SHA2(?, 256), ?, ?, ?, NOW())");
    $stmt->execute([$email, $passwordHash, $username, $ipAddress]);
    $userId = $pdo->lastInsertId();

    // Insert device record
    if ($deviceFingerprint) {
        $stmt = $pdo->prepare("INSERT INTO devices (user_id, fingerprint, first_seen, last_seen) VALUES (?, ?, NOW(), NOW())");
        $stmt->execute([$userId, $deviceFingerprint]);
    }

    respond(201, ["success" => true, "userId" => $userId, "aiAnalysis" => $aiResult]);

} catch (Exception $e) {
    respond(500, ["error" => "Registration failed: " . $e->getMessage()]);
}
?>
