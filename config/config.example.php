<?php
// =====================================================
// AKWAABA 360
// DATABASE CONFIGURATION TEMPLATE
// PDO CONNECTION
// =====================================================

// Database server address.
$host = "localhost";

// Database username.
$username = "root";

// Database password.
// Set this to the password configured on your own computer.
$password = "";

// Database name.
$database = "akwaaba360";

// Create the PDO connection.
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$database;charset=utf8mb4",
        $username,
        $password,
        [
            // Return database errors as exceptions.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            // Return database records as associative arrays.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            // Use real prepared statements.
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {
    // Log the technical error without exposing credentials.
    error_log("Database connection failed: " . $e->getMessage());

    // Display a safe message to the user.
    die("Database connection failed. Please check your configuration.");
}
?>