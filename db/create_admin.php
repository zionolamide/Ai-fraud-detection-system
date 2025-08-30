<?php
// Script to create an admin user
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=ai_fraud', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if admin user already exists
    $email = 'admin@fraudguard.com';
    $email_hash = hash('sha256', $email);
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email_hash = ?");
    $stmt->execute([$email_hash]);
    
    if ($stmt->fetch()) {
        echo "Admin user already exists!\n";
        exit;
    }
    
    // Create admin user
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (email_hash, password_hash, first_name, last_name, phone_number) VALUES (?, ?, ?, ?, ?)");
    
    if ($stmt->execute([$email_hash, $admin_password, 'Admin', 'User', '1234567890'])) {
        echo "Admin user created successfully!\n";
        echo "Email: admin@fraudguard.com\n";
        echo "Password: admin123\n";
        echo "Note: You may need to manually add user_type column to make admin functionality work\n";
    } else {
        echo "Error creating admin user\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
