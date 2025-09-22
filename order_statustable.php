<?php

include('dbconnection.php');


if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}


$sql = "CREATE TABLE IF NOT EXISTS order_status (
    status_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    status VARCHAR(50) NOT NULL,
    status_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (order_id) REFERENCES orders(order_id)
)";



if (mysqli_query($conn, $sql)) {
    echo "Order_status table created successfully!<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}


mysqli_close($conn);
?>
