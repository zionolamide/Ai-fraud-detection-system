<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=ai_fraud', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Tables in database:\n";
    $stmt = $pdo->query('SHOW TABLES');
    while($row = $stmt->fetch()) {
        print_r($row);
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
