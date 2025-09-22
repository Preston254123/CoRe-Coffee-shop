<?php
session_start();
require 'dbconnection.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = $_POST['order_id'];
    $delivery_person_id = $_POST['delivery_person_id'];

    // 1. Assign delivery person
    $stmt = $conn->prepare("
        INSERT INTO order_delivery (order_id, delivery_person_id, status)
        VALUES (?, ?, 'assigned')
    ");
    $stmt->bind_param("ii", $order_id, $delivery_person_id);
    $stmt->execute();

    // 2. Update order status to "out_for_delivery"
    $stmt = $conn->prepare("UPDATE orders SET status = 'out_for_delivery' WHERE order_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    // 3. Update delivery person status
    $stmt = $conn->prepare("UPDATE delivery_personnel SET status = 'on_delivery' WHERE id = ?");
    $stmt->bind_param("i", $delivery_person_id);
    $stmt->execute();

    $_SESSION['success'] = "Delivery assigned successfully!";
    header("Location: admin_order_control.php?order_id=$order_id");
    exit;
}
?>