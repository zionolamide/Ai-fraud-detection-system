<?php
/**
 * Database Setup Script
 * 
 * This script executes the SQL in ecommerce_database.sql to set up the database schema
 * and populate it with sample data for the AI Fraud Detection System.
 */

// Database connection parameters
$host = 'localhost';
$username = 'root'; // Default XAMPP username
$password = ''; // Default XAMPP password is empty
$database = 'ai_fraud'; // Align with API DB_NAME

// Connect to MySQL server
$mysqli = new mysqli($host, $username, $password);

// Check connection
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

echo "Connected to MySQL server successfully.\n";

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS `$database`";
if ($mysqli->query($sql) === TRUE) {
    echo "Database '$database' created or already exists.\n";
} else {
    die("Error creating database: " . $mysqli->error);
}

// Select the database
$mysqli->select_db($database);

// Read the SQL file
$sqlFile = file_get_contents(__DIR__ . '/ecommerce_database.sql');

if ($sqlFile === false) {
    die("Error reading SQL file.\n");
}

echo "Executing SQL commands...\n";

// Split SQL file into individual statements
$statements = explode(';', $sqlFile);

// Execute each statement
$success = true;
foreach ($statements as $statement) {
    $statement = trim($statement);
    
    if (empty($statement)) {
        continue;
    }
    
    if ($mysqli->query($statement) === FALSE) {
        echo "Error executing statement: " . $mysqli->error . "\n";
        echo "Statement: " . $statement . "\n";
        $success = false;
    }
}

if ($success) {
    echo "Database setup completed successfully!\n";
} else {
    echo "Database setup completed with errors. Please check the output above.\n";
}

// Close connection
$mysqli->close();
echo "Connection closed.\n";

echo "\nYou can now access the e-commerce platform with the sample data.\n";
?>