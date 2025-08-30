<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=ai_fraud', 'root', '');
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM products');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo 'Total products: ' . $result['count'] . "\n";
    
    // Show sample products
    $stmt = $pdo->query('SELECT name, price, category_id FROM products LIMIT 5');
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "\nSample products:\n";
    foreach ($products as $product) {
        echo "- {$product['name']} - \${$product['price']} (Category: {$product['category_id']})\n";
    }
    
} catch(Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
?>

