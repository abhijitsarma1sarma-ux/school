<?php
include("connection.php");

// Delete old admin if exists (optional but recommended)
$conn->query("DELETE FROM users WHERE username='admin'");

// Create new admin with proper PHP hash
$username = "admin";
$password = password_hash("admin123", PASSWORD_DEFAULT);
$role = "admin";
$name = "System Admin";
$email = "admin@school.com";

$sql = "INSERT INTO users (username, password, role, name, email)
        VALUES ('$username', '$password', '$role', '$name', '$email')";

if ($conn->query($sql)) {
    echo "✅ Admin user created successfully!<br>";
    echo "Username: admin<br>Password: admin123";
} else {
    echo "❌ Error: " . $conn->error;
}

$conn->close();
?>
