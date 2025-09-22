<?php
session_start();
require 'dbconnection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$userId = $_SESSION['user']['id'];
$itemId = $_POST['item_id'];
$itemName = $_POST['item_name'];
$itemPrice = $_POST['item_price'];

try {
    // Check if item already exists in cart
    $stmt = $conn->prepare("SELECT * FROM items WHERE user_id = ? AND item_id = ?");
    $stmt->bind_param("ii", $userId, $itemId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update quantity if exists
        $stmt = $conn->prepare("UPDATE items SET quantity = quantity + 1 WHERE user_id = ? AND item_id = ?");
        $stmt->bind_param("ii", $userId, $itemId);
    } else {
        // Insert new item
        $stmt = $conn->prepare("INSERT INTO items (user_id, item_id, quantity) VALUES (?, ?, 1)");
        $stmt->bind_param("ii", $userId, $itemId);
    }
    $stmt->execute();
    
    // Get updated cart count
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM items WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $count = $stmt->get_result()->fetch_assoc()['count'];
    
    echo json_encode(['success' => true, 'cartCount' => $count]);
} catch (Exception $e) {
    error_log("Error adding to cart: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error adding to cart']);
}
?>