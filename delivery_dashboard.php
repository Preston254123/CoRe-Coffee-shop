<?php
session_start();
require 'dbconnection.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'delivery') {
    header('Location: login.php');
    exit;
}

$delivery_person_id = $_SESSION['user']['id'];
$stmt = $conn->prepare("
    SELECT o.*, od.status as delivery_status
    FROM order_delivery od
    JOIN orders o ON od.order_id = o.order_id
    WHERE od.delivery_person_id = ? AND od.status != 'delivered'
");
$stmt->bind_param("i", $delivery_person_id);
$stmt->execute();
$assigned_orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!-- HTML interface for delivery personnel to update status -->