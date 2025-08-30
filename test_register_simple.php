<?php
// Test the register endpoint by calling it through the web server
echo "Testing register.php through web server...\n";

// Test GET request using file_get_contents
$url = 'http://localhost/Ai-fraud-detection-system/api/register.php';
echo "GET request to: $url\n";

$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => "Content-Type: application/json\r\n"
    ]
]);

try {
    $response = file_get_contents($url, false, $context);
    echo "Response: " . $response . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    
    // Check if we can access the file directly
    echo "\nTrying to access file directly...\n";
    if (file_exists('api/register.php')) {
        echo "File exists. Testing syntax...\n";
        system('php -l api/register.php');
    } else {
        echo "File does not exist.\n";
    }
}
?>
