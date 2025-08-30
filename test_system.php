<?php
// Simple test script to verify the system
echo "<h2>FraudGuard AI System Test</h2>";

try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=ai_fraud', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✅ Database connection successful</p>";
    
    // Check users table
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $user_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p>✅ Users table accessible - {$user_count} users found</p>";
    
    // Check admin user
    $email = 'admin@fraudguard.com';
    $email_hash = hash('sha256', $email);
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, user_type FROM users WHERE email_hash = ?");
    $stmt->execute([$email_hash]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "<p>✅ Admin user found: {$admin['first_name']} {$admin['last_name']} (Role: {$admin['user_type']})</p>";
    } else {
        echo "<p>❌ Admin user not found</p>";
    }
    
    // Check products table
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
    $product_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p>✅ Products table accessible - {$product_count} products found</p>";
    
    echo "<hr>";
    echo "<h3>System Status: READY</h3>";
    echo "<p><strong>Test the system:</strong></p>";
    echo "<ul>";
    echo "<li><a href='ecommerce/index.php' target='_blank'>Go to Login Page</a></li>";
    echo "<li><strong>Admin Login:</strong> admin@fraudguard.com / admin123</li>";
    echo "<li><strong>Or create a new user account</strong></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>
