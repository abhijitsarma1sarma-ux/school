<?php
// Database connection settings
$servername = "localhost";
$username = "root";
$password = "";          // leave blank if no password in XAMPP
$database = "school";
$port = 3307;            // your MySQL port

// Create connection
$conn = new mysqli($servername, $username, $password, $database, $port);

// Check connection
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
}

// Optional test
// echo "✅ Connected successfully!";
?>
