<?php

include('dbconnection.php');


if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}


$sql = "CREATE TABLE IF NOT EXISTS order_tracking (
    tracking_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    status VARCHAR(20), 
    estimated_ready_time DATETIME,
    actual_ready_time DATETIME,
    estimated_delivery_time DATETIME,
    actual_delivery_time DATETIME,
    current_location VARCHAR(255),
    delivery_person_id INT,
    FOREIGN KEY (order_id) REFERENCES orders(order_id)
)";



if (mysqli_query($conn, $sql)) {
    echo "Order_tracking table created successfully!<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}


mysqli_close($conn);
?>
