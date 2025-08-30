<?php
// Simple transaction endpoint: builds features, calls AI scoring service, persists to DB

header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ai_fallback.php';

function respond($status, $data) {
  http_response_code($status);
  echo json_encode($data);
  exit;
}

// Basic input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
  respond(400, ["error" => "Invalid JSON body"]);
}

// Extract fields with defaults
$userId = $input['userId'] ?? 'guest';
$amount = floatval($input['amount'] ?? 0);
$currency = $input['currency'] ?? 'USD';
$mcc = intval($input['mcc'] ?? 5999);
$deviceFingerprint = $input['deviceFingerprint'] ?? 'unknown';
$ip = $_SERVER['REMOTE_ADDR'] ?? ($input['ip'] ?? '127.0.0.1');
$country = $input['country'] ?? 'US';
$cvvMatch = intval($input['cvvMatch'] ?? 1);
$avsMatch = intval($input['avsMatch'] ?? 1);
$velocity10m = intval($input['velocity10m'] ?? 0);
$velocity30m = intval($input['velocity30m'] ?? 0);
$binCountry = $input['binCountry'] ?? $country;
$userMedianAmount = floatval($input['userMedianAmount'] ?? 50.0);
$hourOfDay = intval($input['hourOfDay'] ?? (int)date('G'));
$isNewDevice = intval($input['isNewDevice'] ?? 0);

// Call AI service
$aiPayload = [
  'userId' => $userId,
  'amount' => $amount,
  'currency' => $currency,
  'mcc' => $mcc,
  'deviceFingerprint' => $deviceFingerprint,
  'ip' => $ip,
  'country' => $country,
  'cvvMatch' => $cvvMatch,
  'avsMatch' => $avsMatch,
  'velocity10m' => $velocity10m,
  'velocity30m' => $velocity30m,
  'binCountry' => $binCountry,
  'userMedianAmount' => $userMedianAmount,
  'hourOfDay' => $hourOfDay,
  'isNewDevice' => $isNewDevice,
];

// Try Python AI; fallback to PHP model if unavailable
$ai = null;
$statusCode = 0;
$result = '';
try {
  $ch = curl_init('http://127.0.0.1:8000/score/transaction');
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
  $ai = is_array($parsed) ? $parsed : ai_score_transaction($aiPayload);
} else {
  $ai = ai_score_transaction($aiPayload);
}

// Build simulated payment state
$action = $ai['recommendedAction'] ?? 'allow';
$clientId = 'pi_' . bin2hex(random_bytes(6));

// Persist transaction + risk
try {
  $userKey = hash('sha256', $userId);
  $uid = ensureUser($userKey);
  $deviceId = ensureDevice($uid, $deviceFingerprint, $_SERVER['HTTP_USER_AGENT'] ?? '');
  $txnId = insertTransaction($uid, $amount, $currency, $mcc, $deviceId, $ip, $country, $cvvMatch, $avsMatch);
  insertRiskScore('transaction', $txnId, 'cc', floatval($ai['score'] ?? 0), $action, $ai['topFactors'] ?? []);
} catch (Throwable $e) {
  // Non-fatal for demo
}

respond(200, [
  'clientId' => $clientId,
  'aiScore' => $ai['score'] ?? 0,
  'confidence' => $ai['confidence'] ?? 0,
  'action' => $action,
  'topFactors' => $ai['topFactors'] ?? [],
]);


