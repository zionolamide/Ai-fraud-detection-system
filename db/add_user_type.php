<?php
// Script to add user_type column to users table
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=ai_fraud', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if user_type column already exists
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('user_type', $columns)) {
        echo "user_type column already exists!\n";
    } else {
        // Add user_type column
        $pdo->exec("ALTER TABLE users ADD COLUMN user_type ENUM('user', 'admin') DEFAULT 'user'");
        echo "user_type column added successfully!\n";
    }
    
    // Update existing admin user to have admin role
    $email = 'admin@fraudguard.com';
    $email_hash = hash('sha256', $email);
    
    $stmt = $pdo->prepare("UPDATE users SET user_type = 'admin' WHERE email_hash = ?");
    if ($stmt->execute([$email_hash])) {
        echo "Admin user updated with admin role!\n";
    }
    
    echo "Database structure updated successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
