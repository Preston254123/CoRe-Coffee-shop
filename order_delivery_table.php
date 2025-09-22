<?php

include('dbconnection.php');

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

$sql = "CREATE TABLE `order_delivery` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `delivery_person_id` INT NOT NULL,
  `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('assigned', 'picked_up', 'in_transit', 'delivered', 'failed') DEFAULT 'assigned',
  `delivered_at` TIMESTAMP NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`order_id`),
  FOREIGN KEY (`delivery_person_id`) REFERENCES `delivery_personnel`(`id`)
)";

if (mysqli_query($conn, $sql)) {
    echo "Order delivery table created successfully!<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}

mysqli_close($conn);
?>