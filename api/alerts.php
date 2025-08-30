<?php
header("Content-Type: application/json");
require 'db.php'; // Include database connection

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    // Validate input data
    if (!isset($data['userId']) || !isset($data['message'])) {
        echo json_encode(["error" => "Invalid input"]);
        exit;
    }

    $userId = $data['userId'];
    $message = $data['message'];

    // Insert alert into the database
    $stmt = pdo()->prepare("INSERT INTO alerts (user_id, message, created_at) VALUES (?, ?, NOW())");
    $stmt->execute([$userId, $message]);

    echo json_encode(["success" => true, "message" => "Alert created successfully"]);
} else {
    echo json_encode(["error" => "Only POST requests are allowed"]);
}
