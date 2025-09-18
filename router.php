<?php
// router.php - Router script for PHP built-in server to handle subdirectory base path

// Get the requested URI and remove query string
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Define the base subdirectory path of the project
$basePath = '/Ai-fraud-detection-system/';

// Remove the base path prefix from URI
if (strpos($uri, $basePath) === 0) {
    $uri = substr($uri, strlen($basePath) - 1);
}

// Map to the actual file path relative to this router script
$file = __DIR__ . $uri;

// If the file exists and is not a directory, serve it directly
if ($uri !== '/' && file_exists($file) && !is_dir($file)) {
    return false; // Serve the requested resource as-is
}

// Otherwise, route all requests to index.php or appropriate front controller
// Adjust this if your project uses a different front controller
require_once __DIR__ . '/index.php';
?>
