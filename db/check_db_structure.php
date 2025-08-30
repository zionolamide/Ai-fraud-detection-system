<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=ai_fraud', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== DATABASE STRUCTURE ===\n";
    echo "Users table structure:\n";
    $stmt = $pdo->query('DESCRIBE users');
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "- {$row['Field']}: {$row['Type']} {$row['Null']} {$row['Key']} {$row['Default']}\n";
    }
    
    echo "\n=== ADMIN USER DETAILS ===\n";
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_type = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "Admin user found:\n";
        echo "- ID: {$admin['id']}\n";
        echo "- First Name: {$admin['first_name']}\n";
        echo "- Last Name: {$admin['last_name']}\n";
        echo "- User Type: {$admin['user_type']}\n";
        echo "- Email Hash: {$admin['email_hash']}\n";
        
        // Test the email hash
        $test_email = 'admin@fraudguard.com';
        $test_hash = hash('sha256', $test_email);
        echo "- Test email: {$test_email}\n";
        echo "- Test hash: {$test_hash}\n";
        echo "- Hash matches: " . ($test_hash === $admin['email_hash'] ? 'YES' : 'NO') . "\n";
    } else {
        echo "No admin user found!\n";
    }
    
} catch(Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
?>
