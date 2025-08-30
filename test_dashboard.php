<?php
// Test script for enhanced dashboard
session_start();

// Simulate a logged-in user session for testing
$_SESSION['user_id'] = 1;
$_SESSION['user_name'] = 'Test User';
$_SESSION['user_type'] = 'customer';

echo "<h2>Testing Enhanced Dashboard</h2>";
echo "<p>Simulating user session for testing...</p>";

// Test database connection
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=ai_fraud', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✅ Database connection successful</p>";
    
    // Test products loading
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
    $product_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p>✅ Products table accessible - {$product_count} products found</p>";
    
    // Test user data
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "<p>✅ User data accessible - {$user['first_name']} {$user['last_name']}</p>";
    }
    
    echo "<hr>";
    echo "<h3>Enhanced Dashboard Test Results:</h3>";
    echo "<p><strong>Status:</strong> READY</p>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ul>";
    echo "<li><a href='ecommerce/dashboard_enhanced.php' target='_blank'>Test Enhanced Dashboard</a></li>";
    echo "<li><a href='ecommerce/dashboard.php' target='_blank'>Test Original Dashboard</a></li>";
    echo "<li><a href='test_system.php' target='_blank'>Run Full System Test</a></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>
