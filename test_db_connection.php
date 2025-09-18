<?php
// Simple database connection test

echo "<h1>Database Connection Test</h1>";

try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=ai_fraud', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<p style='color: green;'>✓ Database connection successful!</p>";

    // Test if tables exist
    $tables = ['users', 'products', 'orders', 'transactions'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green;'>✓ Table '$table' exists</p>";
        } else {
            echo "<p style='color: red;'>✗ Table '$table' does not exist</p>";
        }
    }

    // Check if admin user exists
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE user_type = 'admin'");
    $stmt->execute();
    $result = $stmt->fetch();
    echo "<p style='color: blue;'>Admin users: " . $result['count'] . "</p>";

    // Check if regular users exist
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE user_type = 'user'");
    $stmt->execute();
    $result = $stmt->fetch();
    echo "<p style='color: blue;'>Regular users: " . $result['count'] . "</p>";

} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    echo "<p>Please make sure:</p>";
    echo "<ul>";
    echo "<li>XAMPP is running</li>";
    echo "<li>MySQL service is started</li>";
    echo "<li>The database 'ai_fraud' exists</li>";
    echo "</ul>";
}
?>
