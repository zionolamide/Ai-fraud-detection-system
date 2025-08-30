<?php
/**
 * Test Script for AI Fraud Detection System
 * 
 * This script tests the core functionality of the e-commerce and fraud detection integration.
 */

require_once 'api/db.php';

echo "<h1>AI Fraud Detection System - Test Script</h1>";
echo "<h2>Testing Database Connection</h2>";

// Test database connection
try {
    $conn = getDbConnection();
    echo "<p style='color: green;'>✓ Database connection successful</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Test user creation
echo "<h2>Testing User Creation</h2>";
try {
    $email = 'test_user_' . time() . '@example.com';
    $password = 'Test123!';
    $firstName = 'Test';
    $lastName = 'User';
    $phone = '555-123-4567';
    
    $userId = createUser($email, $password, $firstName, $lastName, $phone);
    echo "<p style='color: green;'>✓ User created successfully with ID: $userId</p>";
    
    // Test user validation
    $user = validateUser($email, $password);
    if ($user) {
        echo "<p style='color: green;'>✓ User validation successful</p>";
    } else {
        echo "<p style='color: red;'>✗ User validation failed</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ User creation/validation failed: " . $e->getMessage() . "</p>";
}

// Test virtual bank account creation
echo "<h2>Testing Virtual Bank Account</h2>";
try {
    $accountNumber = createBankAccount($userId, 'checking');
    echo "<p style='color: green;'>✓ Bank account created successfully: $accountNumber</p>";
    
    // Test account balance
    $balance = getAccountBalance($userId, $accountNumber);
    echo "<p style='color: green;'>✓ Account balance: $balance</p>";
    
    // Test balance update
    $newBalance = updateAccountBalance($userId, $accountNumber, 1000.00);
    echo "<p style='color: green;'>✓ Updated balance: $newBalance</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Bank account operations failed: " . $e->getMessage() . "</p>";
}

// Test product creation
echo "<h2>Testing Product Management</h2>";
try {
    // Create a test category first
    $categoryId = 1; // Assuming category 1 exists or create it
    
    $productName = 'Test Product ' . time();
    $productDesc = 'This is a test product';
    $price = 99.99;
    $stock = 100;
    $imageUrl = 'https://via.placeholder.com/150';
    
    $productId = createProduct($categoryId, $productName, $productDesc, $price, $stock, $imageUrl);
    echo "<p style='color: green;'>✓ Product created successfully with ID: $productId</p>";
    
    // Test product retrieval
    $products = getProducts($categoryId);
    if (count($products) > 0) {
        echo "<p style='color: green;'>✓ Products retrieved successfully. Count: " . count($products) . "</p>";
    } else {
        echo "<p style='color: red;'>✗ No products found</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Product operations failed: " . $e->getMessage() . "</p>";
}

// Test shopping cart
echo "<h2>Testing Shopping Cart</h2>";
try {
    $result = addToCart($userId, $productId, 2);
    if ($result) {
        echo "<p style='color: green;'>✓ Product added to cart successfully</p>";
    } else {
        echo "<p style='color: red;'>✗ Failed to add product to cart</p>";
    }
    
    // Test cart retrieval
    $cart = getCart($userId);
    if ($cart && isset($cart['items']) && count($cart['items']) > 0) {
        echo "<p style='color: green;'>✓ Cart retrieved successfully. Items: " . count($cart['items']) . "</p>";
        echo "<p style='color: green;'>✓ Cart total: $" . $cart['total'] . "</p>";
    } else {
        echo "<p style='color: red;'>✗ Cart retrieval failed or cart is empty</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Cart operations failed: " . $e->getMessage() . "</p>";
}

// Test order creation
echo "<h2>Testing Order Creation</h2>";
try {
    $shippingAddress = [
        'street' => '123 Test St',
        'city' => 'Test City',
        'state' => 'TS',
        'zip' => '12345',
        'country' => 'Test Country'
    ];
    
    $orderId = createOrder($userId, $cart['items'], $shippingAddress);
    echo "<p style='color: green;'>✓ Order created successfully with ID: $orderId</p>";
    
    // Check if cart is cleared after order
    $newCart = getCart($userId);
    if (count($newCart['items']) === 0) {
        echo "<p style='color: green;'>✓ Cart cleared after order creation</p>";
    } else {
        echo "<p style='color: red;'>✗ Cart not cleared after order creation</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Order creation failed: " . $e->getMessage() . "</p>";
}

echo "<h2>Test Summary</h2>";
echo "<p>All tests completed. Check the results above for any failures.</p>";
echo "<p><a href='index.html'>Go to Application</a></p>";