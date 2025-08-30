<?php
header("Content-Type: application/json");
require 'db.php'; // Include database connection

function call_ai_service($endpoint, $data) {
    $url = "http://127.0.0.1:8000" . $endpoint;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        return json_decode($response, true);
    } else {
        return ["error" => "HTTP $httpCode: " . $response];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    // Transaction scoring
    if (isset($data['transaction'])) {
        $result = call_ai_service("/score/transaction", $data['transaction']);
        echo json_encode($result);
    }
    // Login scoring
    elseif (isset($data['login'])) {
        $result = call_ai_service("/score/login", $data['login']);
        echo json_encode($result);
    }
    // Return scoring
    elseif (isset($data['return'])) {
        $result = call_ai_service("/score/return", $data['return']);
        echo json_encode($result);
    } else {
        echo json_encode(["error" => "Invalid request"]);
    }
} else {
    echo json_encode(["error" => "Only POST requests are allowed"]);
}
