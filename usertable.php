<?php

include('dbconnection.php');


if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}


$sql= "CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20),
    profile_photo VARCHAR(255),
    password VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";



if (mysqli_query($conn, $sql)) {
    echo "User table created successfully!<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}


mysqli_close($conn);
?>
