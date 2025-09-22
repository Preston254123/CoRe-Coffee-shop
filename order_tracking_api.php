<?php
// order_tracking_api.php
session_start();
require 'dbconnection.php';

$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    header('HTTP/1.1 400 Bad Request');
    exit;
}

// Get latest status
$stmt = $conn->prepare("
    SELECT o.status, ot.current_location,
           (SELECT status_time FROM order_status 
            WHERE order_id = ? 
            ORDER BY status_time DESC LIMIT 1) as last_update
    FROM orders o
    LEFT JOIN order_tracking ot ON o.order_id = ot.order_id
    WHERE o.order_id = ?
");
$stmt->bind_param("ii", $order_id, $order_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

header('Content-Type: application/json');
echo json_encode([
    'updated' => true,
    'status' => $result['status'],
    'location' => $result['current_location'],
    'lastUpdate' => $result['last_update']
]);