<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ai_fallback.php';

function respond($status, $data) {
  http_response_code($status);
  echo json_encode($data);
  exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) respond(400, ["error" => "Invalid JSON body"]);

$userId = $input['userId'] ?? 'guest';
$transactionId = $input['transactionId'] ?? '';
$reasonText = $input['reasonText'] ?? '';
$userReturnRate = floatval($input['userReturnRate'] ?? 0.1);
$itemCategoryRisk = floatval($input['itemCategoryRisk'] ?? 0.2);
$daysSincePurchase = intval($input['daysSincePurchase'] ?? 10);
$imageMatchScore = floatval($input['imageMatchScore'] ?? 0.8);

$aiPayload = [
  'userId' => $userId,
  'transactionId' => $transactionId,
  'reasonText' => $reasonText,
  'userReturnRate' => $userReturnRate,
  'itemCategoryRisk' => $itemCategoryRisk,
  'daysSincePurchase' => $daysSincePurchase,
  'imageMatchScore' => $imageMatchScore,
];

// Try Python AI; fallback to PHP model
$ai = null; $statusCode = 0; $result = '';
try {
  $ch = curl_init('http://127.0.0.1:8000/score/return');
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
  $ai = is_array($parsed) ? $parsed : ai_score_return($aiPayload);
} else {
  $ai = ai_score_return($aiPayload);
}

// Persist return + risk (best-effort demo)
try {
  $userKey = hash('sha256', $userId);
  $uid = ensureUser($userKey);
  // Note: we don't know the txn id in demo; keep as 0
  $rid = insertReturn($uid, 0, $reasonText, 0);
  insertRiskScore('return', $rid, 'return', floatval($ai['score'] ?? 0), $ai['recommendedAction'] ?? 'approve', $ai['topFactors'] ?? []);
} catch (Throwable $e) {}

respond(200, [
  'aiScore' => $ai['score'] ?? 0,
  'confidence' => $ai['confidence'] ?? 0,
  'action' => $ai['recommendedAction'] ?? 'approve',
  'topFactors' => $ai['topFactors'] ?? [],
]);


