<?php
session_start();
require 'dbconnection.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to place an order']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

// Validate input
if (empty($data['items']) || !is_array($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'Your cart is empty']);
    exit;
}

try {
    $conn->begin_transaction();
    
    // 1. Create order record
    $stmt = $conn->prepare("INSERT INTO orders 
                          (user_id, total_amount, tax_amount, payment_method, delivery_address, contact_number, special_instructions) 
                          VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iddssss", 
        $_SESSION['user']['id'],
        $data['total'],
        $data['tax'],
        $data['paymentMethod'],
        $data['deliveryAddress'],
        $data['contactNumber'],
        $data['specialInstructions']
    );
    $stmt->execute();
    $order_id = $conn->insert_id;
    
    // 2. Add order items
    $stmt = $conn->prepare("INSERT INTO order_items 
                          (order_id, product_id, quantity, price) 
                          VALUES (?, ?, ?, ?)");
    
    foreach ($data['items'] as $item) {
        // Validate each item exists in database
        $checkItem = $conn->prepare("SELECT id, price FROM items WHERE id = ?");
        $checkItem->bind_param("i", $item['id']);
        $checkItem->execute();
        $itemData = $checkItem->get_result()->fetch_assoc();
        
        if (!$itemData) {
            throw new Exception("Invalid item in cart");
        }
        
        $stmt->bind_param("iiid", 
            $order_id, 
            $item['id'],
            $item['quantity'],
            $itemData['price'] // Use price from database to prevent tampering
        );
        $stmt->execute();
    }
    
    $conn->commit();
    
    // Clear cart after successful order
    unset($_SESSION['cart']);
    
    echo json_encode(['success' => true, 'order_id' => $order_id]);
    
} catch (Exception $e) {
    $conn->rollback();
    error_log("Order Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Order failed. Please try again.']);
}
?>