<?php
// Database setup script for AI Fraud Detection System

echo "Setting up AI Fraud Detection System Database...\n\n";

try {
    // Connect to MySQL (without specifying database)
    $pdo = new PDO('mysql:host=127.0.0.1', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS ai_fraud CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database 'ai_fraud' created or already exists\n";

    // Select the database
    $pdo->exec("USE ai_fraud");

    // Read and execute the SQL file
    $sql = file_get_contents(__DIR__ . '/db/ecommerce_database.sql');

    // Split SQL file into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $statement) {
        if (!empty($statement) && !preg_match('/^--/', $statement)) {
            try {
                $pdo->exec($statement);
            } catch (PDOException $e) {
                // Skip duplicate key errors for sample data
                if ($e->getCode() != '23000') {
                    echo "Warning: " . $e->getMessage() . "\n";
                }
            }
        }
    }

    echo "✓ Database schema and sample data loaded successfully\n";

    // Create a default admin user
    $adminEmail = 'admin@fraudguard.ai';
    $adminPassword = 'Admin123!';

    // Hash email and password
    $emailHash = hash('sha256', $adminEmail);
    $passwordHash = password_hash($adminPassword, PASSWORD_DEFAULT);

    // Check if admin already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email_hash = ?");
    $stmt->execute([$emailHash]);

    if (!$stmt->fetch()) {
        // Create admin user
        $stmt = $pdo->prepare("INSERT INTO users (email_hash, password_hash, first_name, last_name, user_type) VALUES (?, ?, 'System', 'Administrator', 'admin')");
        $stmt->execute([$emailHash, $passwordHash]);

        echo "✓ Default admin user created:\n";
        echo "  Email: $adminEmail\n";
        echo "  Password: $adminPassword\n";
        echo "  Please change the password after first login!\n\n";
    } else {
        echo "✓ Admin user already exists\n";
    }

    // Create a test regular user
    $testEmail = 'user@test.com';
    $testPassword = 'User123!';

    $testEmailHash = hash('sha256', $testEmail);
    $testPasswordHash = password_hash($testPassword, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email_hash = ?");
    $stmt->execute([$testEmailHash]);

    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO users (email_hash, password_hash, first_name, last_name, user_type) VALUES (?, ?, 'Test', 'User', 'user')");
        $stmt->execute([$testEmailHash, $testPasswordHash]);

        echo "✓ Test user created:\n";
        echo "  Email: $testEmail\n";
        echo "  Password: $testPassword\n\n";
    } else {
        echo "✓ Test user already exists\n";
    }

    echo "🎉 Database setup completed successfully!\n";
    echo "You can now access the application at:\n";
    echo "http://localhost/Ai-fraud-detection-system/\n\n";

} catch (PDOException $e) {
    echo "❌ Database setup failed: " . $e->getMessage() . "\n";
    echo "Please make sure:\n";
    echo "1. XAMPP is running\n";
    echo "2. MySQL service is started\n";
    echo "3. Root user has no password (or update the connection details)\n\n";
    exit(1);
}
?>
