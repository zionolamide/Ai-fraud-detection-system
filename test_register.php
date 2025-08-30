<?php
// Test the register endpoint directly by including the file
echo "Testing register.php directly...\n";

// Simulate a GET request
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/api/register.php';

// Include the register file
require_once 'api/register.php';

// Reset for POST test
echo "\nTesting POST request...\n";
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = []; // Clear any existing POST data

// Set the raw POST data
file_put_contents('php://input', json_encode([
    'csrf_token' => 'test_token',
    'email' => 'test@example.com',
    'password' => 'test123',
    'first_name' => 'Test',
    'last_name' => 'User'
]));

// Include the register file again
require_once 'api/register.php';
?>
