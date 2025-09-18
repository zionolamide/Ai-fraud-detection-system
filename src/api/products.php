<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Include the centralized database connection
require_once '../../api/db.php';

try {
    // Use the centralized database connection
    $pdo = pdo();
    
    // Fetch products with categories
    $stmt = $pdo->prepare('
        SELECT p.id, p.name, p.price, p.stock_quantity, p.image_url, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        ORDER BY RAND() LIMIT 12'
    );
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Process image URLs
    foreach ($products as &$product) {
        $product['image'] = './assets/images/products/' . basename($product['image_url']);
        $product['category'] = $product['category_name'] ?? 'General';
        unset($product['category_name']);
    }
    
    echo json_encode([
        'success' => true,
        'products' => $products,
        'count' => count($products)
    ]);
    
} catch (PDOException $e) {
    error_log("Products API Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Database error',
        'products' => []
    ]);
} catch (Exception $e) {
    error_log("Products API General Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Server error',
        'products' => []
    ]);
}
?>

