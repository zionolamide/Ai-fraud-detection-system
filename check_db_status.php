<?php
echo "Checking Database Status...\n\n";

try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=ai_fraud', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "✓ Connected to database successfully\n";

    // Check tables
    $stmt = $pdo->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Found " . count($tables) . " tables:\n";
    foreach ($tables as $table) {
        echo "  - $table\n";
    }

    // Check users
    if (in_array('users', $tables)) {
        $stmt = $pdo->prepare('SELECT COUNT(*) as count FROM users');
        $stmt->execute();
        $result = $stmt->fetch();
        echo "\nUsers in database: " . $result['count'] . "\n";

        // Check admin users
        $stmt = $pdo->prepare('SELECT COUNT(*) as count FROM users WHERE user_type = ?');
        $stmt->execute(['admin']);
        $result = $stmt->fetch();
        echo "Admin users: " . $result['count'] . "\n";

        // Check regular users
        $stmt = $pdo->prepare('SELECT COUNT(*) as count FROM users WHERE user_type = ?');
        $stmt->execute(['user']);
        $result = $stmt->fetch();
        echo "Regular users: " . $result['count'] . "\n";
    }

} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
    echo "The database might not be set up yet.\n";
    echo "Run: php setup_database.php\n";
}
?>
