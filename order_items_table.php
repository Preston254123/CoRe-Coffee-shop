<?php
include('dbconnection.php');

$sql = "CREATE TABLE IF NOT EXISTS order_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES items(id)
);";

if (mysqli_query($conn, $sql)) {
    echo "Orders table created successfully";
} else {
    echo "Error creating table: " . mysqli_error($conn);
}
?>