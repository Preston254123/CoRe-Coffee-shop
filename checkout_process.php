<?php
session_start();
include('dbconnection.php');

// Check if user is logged in (optional)
$user_id = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : null;

// Get form data
$name = mysqli_real_escape_string($conn, $_POST['name']);
$phone = mysqli_real_escape_string($conn, $_POST['phone']);
$address = mysqli_real_escape_string($conn, $_POST['address']);
$city = mysqli_real_escape_string($conn, $_POST['city']);
$state = mysqli_real_escape_string($conn, $_POST['state']);
$zip = mysqli_real_escape_string($conn, $_POST['zip']);

// Get cart items from session or POST data
$cart = json_decode($_POST['cart_items'], true);

// Calculate totals
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$tax = $subtotal * 0.08; // 8% tax
$total = $subtotal + $tax;

// Generate order number
$order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(uniqid());

// Prepare full address
$full_address = "$address, $city, $state $zip";

// Insert order into database
$items_json = mysqli_real_escape_string($conn, json_encode($cart));
$query = "INSERT INTO orders (user_id, order_number, customer_name, customer_phone, customer_address, items, subtotal, tax, total) 
          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($query);
$stmt->bind_param("isssssddd", $user_id, $order_number, $name, $phone, $full_address, $items_json, $subtotal, $tax, $total);

if ($stmt->execute()) {
    // Clear the cart after successful order
    unset($_SESSION['cart']);
    
    // Return success response
    echo json_encode([
        'status' => 'success',
        'order_number' => $order_number,
        'order_id' => $stmt->insert_id
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to save order: ' . $conn->error
    ]);
}

$stmt->close();
$conn->close();
?>