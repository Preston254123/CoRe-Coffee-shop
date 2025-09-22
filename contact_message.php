<?php

include('dbconnection.php');


if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}


$sql= "CREATE TABLE contact_message (
     id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
   
)";



if (mysqli_query($conn, $sql)) {
    echo "Contact table created successfully!<br>";
} else {
    echo "Error creating table: " . mysqli_error($connection) . "<br>";
}


mysqli_close($conn);
?>