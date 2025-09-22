<?php

include('dbconnection.php');

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

$sql = "CREATE TABLE admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    username VARCHAR(50) UNIQUE NOT NULL,
    country VARCHAR(50),
    profile_photo VARCHAR(255),
    profile VARCHAR(255),
    password VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP


)";

if (mysqli_query($conn, $sql)) {
    echo "Admin table created successfully!<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}

mysqli_close($conn);
?>