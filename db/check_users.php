<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=ai_fraud', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Users in database:\n";
    $stmt = $pdo->query('SELECT id, first_name, last_name, user_type FROM users');
    while($row = $stmt->fetch()) {
        echo "User: " . $row['first_name'] . " " . $row['last_name'] . " (Role: " . $row['user_type'] . ")\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
