<?php
include('dbconnection.php');

$sql = "CREATE TABLE IF NOT EXISTS orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_amount DECIMAL(10,2) NOT NULL,
    tax_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'preparing', 'ready', 'completed', 'cancelled') DEFAULT 'pending',
    payment_method VARCHAR(50),
    delivery_address TEXT,
    contact_number VARCHAR(20),
    special_instructions TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id)
);";

if (mysqli_query($conn, $sql)) {
    echo "Orders table created successfully";
} else {
    echo "Error creating table: " . mysqli_error($conn);
}
?>