<?php

function sigmoid($x) { return 1 / (1 + exp(-$x)); }

function linear_score($features, $weights, $bias) {
  $z = $bias;
  $contribs = [];
  foreach ($features as $name => $value) {
    $w = $weights[$name] ?? 0.0;
    $c = $w * $value;
    $z += $c;
    $contribs[] = [
      'feature' => $name,
      'value' => $value,
      'weight' => $w,
      'contribution' => $c,
    ];
  }
  usort($contribs, function ($a, $b) { return abs($b['contribution']) <=> abs($a['contribution']); });
  $score = sigmoid($z);
  return [ 'score' => max(0.0, min(1.0, $score)), 'contributions' => $contribs ];
}

function ai_score_transaction(array $p) {
  $amountRatio = ($p['amount'] ?? 0) / max(1.0, ($p['userMedianAmount'] ?? 50.0));
  $geoMismatch = (($p['binCountry'] ?? '') !== ($p['country'] ?? '')) ? 1.0 : 0.0;
  $cvvFail = (isset($p['cvvMatch']) && intval($p['cvvMatch']) === 0) ? 1.0 : 0.0;
  $avsFail = (isset($p['avsMatch']) && intval($p['avsMatch']) === 0) ? 1.0 : 0.0;
  $hour = intval($p['hourOfDay'] ?? 12);
  $night = ($hour < 6 || $hour > 23) ? 1.0 : 0.0;
  $mcc = intval($p['mcc'] ?? 5999);
  $features = [
    'amount_ratio' => $amountRatio,
    'velocity10m' => floatval($p['velocity10m'] ?? 0),
    'velocity30m' => floatval($p['velocity30m'] ?? 0),
    'geo_mismatch' => $geoMismatch,
    'cvv_fail' => $cvvFail,
    'avs_fail' => $avsFail,
    'night' => $night,
    'is_new_device' => floatval($p['isNewDevice'] ?? 0),
    'mcc_risk' => in_array($mcc, [4812, 5732, 7995, 5122], true) ? 1.0 : 0.0,
  ];
  $weights = [
    'amount_ratio' => 0.45,
    'velocity10m' => 0.12,
    'velocity30m' => 0.10,
    'geo_mismatch' => 0.38,
    'cvv_fail' => 0.50,
    'avs_fail' => 0.35,
    'night' => 0.08,
    'is_new_device' => 0.25,
    'mcc_risk' => 0.15,
  ];
  $bias = -1.25;
  $res = linear_score($features, $weights, $bias);
  $score = $res['score'];
  $action = ($score < 0.5) ? 'allow' : (($score < 0.8) ? 'step_up' : 'block');
  return [
    'score' => round($score, 3),
    'topFactors' => array_slice($res['contributions'], 0, 3),
    'recommendedAction' => $action,
    'confidence' => round(1 - abs(0.5 - $score) * 2, 3),
  ];
}

function ai_score_login(array $p) {
  $features = [
    'failed_attempts' => floatval($p['failedAttempts'] ?? 0),
    'new_device' => floatval($p['newDevice'] ?? 0),
    'geo_jump' => (floatval($p['geoDistanceKm'] ?? 0) > 1000) ? 1.0 : 0.0,
    'login_velocity' => floatval($p['loginVelocity1h'] ?? 0),
    'behavior_dev' => floatval($p['behaviorDeviation'] ?? 0.0),
  ];
  $weights = [
    'failed_attempts' => 0.28,
    'new_device' => 0.30,
    'geo_jump' => 0.35,
    'login_velocity' => 0.15,
    'behavior_dev' => 0.22,
  ];
  $bias = -1.0;
  $res = linear_score($features, $weights, $bias);
  $score = $res['score'];
  $action = ($score < 0.4) ? 'allow' : (($score < 0.75) ? 'mfa' : 'lock');
  return [
    'score' => round($score, 3),
    'topFactors' => array_slice($res['contributions'], 0, 3),
    'recommendedAction' => $action,
    'confidence' => round(1 - abs(0.5 - $score) * 2, 3),
  ];
}

function ai_score_return(array $p) {
  $reason = strtolower($p['reasonText'] ?? '');
  $keywords = ["not as described","defect","broken","never arrived","fake","damaged"];
  $hits = 0; foreach ($keywords as $kw) { if (strpos($reason, $kw) !== false) $hits++; }
  $features = [
    'user_return_rate' => floatval($p['userReturnRate'] ?? 0.1),
    'category_risk' => floatval($p['itemCategoryRisk'] ?? 0.2),
    'quick_return' => (intval($p['daysSincePurchase'] ?? 10) < 7) ? 1.0 : 0.0,
    'late_return' => (intval($p['daysSincePurchase'] ?? 10) > 30) ? 1.0 : 0.0,
    'low_image_match' => 1.0 - floatval($p['imageMatchScore'] ?? 0.8),
    'keyword_hits' => floatval($hits),
    'sentiment' => 0.0,
  ];
  $weights = [
    'user_return_rate' => 0.40,
    'category_risk' => 0.20,
    'quick_return' => 0.15,
    'late_return' => 0.05,
    'low_image_match' => 0.25,
    'keyword_hits' => 0.10,
    'sentiment' => 0.05,
  ];
  $bias = -0.9;
  $res = linear_score($features, $weights, $bias);
  $score = $res['score'];
  $action = ($score < 0.45) ? 'approve' : (($score < 0.75) ? 'review' : 'reject');
  return [
    'score' => round($score, 3),
    'topFactors' => array_slice($res['contributions'], 0, 3),
    'recommendedAction' => $action,
    'confidence' => round(1 - abs(0.5 - $score) * 2, 3),
  ];
}




