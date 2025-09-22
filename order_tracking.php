<?php
session_start();
require 'dbconnection.php';

// Redirect if not logged in or missing order ID
if (!isset($_GET['order_id']) || !isset($_SESSION['user'])) {
    header('Location: coffee_home.php');
    exit;
}

$order_id = $_GET['order_id'];
$user_id = $_SESSION['user']['id'];

// Get order details
try {
    // Basic order info
    $orderQuery = $conn->prepare("
        SELECT o.*, 
               ot.estimated_ready_time,
               ot.current_location
        FROM orders o
        LEFT JOIN order_tracking ot ON o.order_id = ot.order_id
        WHERE o.order_id = ? AND o.user_id = ?
    ");
    $orderQuery->bind_param("ii", $order_id, $user_id);
    $orderQuery->execute();
    $order = $orderQuery->get_result()->fetch_assoc();
    
    if (!$order) {
        header('Location: coffee_home.php');
        exit;
    }

    // Get status history
    $statusQuery = $conn->prepare("
        SELECT * FROM order_status 
        WHERE order_id = ? 
        ORDER BY status_time DESC
    ");
    $statusQuery->bind_param("i", $order_id);
    $statusQuery->execute();
    $statusHistory = $statusQuery->get_result()->fetch_all(MYSQLI_ASSOC);
    
} catch (Exception $e) {
    error_log("Order tracking error: " . $e->getMessage());
    header('Location: coffee_home.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order #<?= $order_id ?> | CoRe Coffee</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="order_tracking.css?">
  
</head>
<body>
    <main class="order-tracking-container">
        <div class="tracking-card">
            <!-- Header Section -->
            <div class="tracking-header">
                <h1>Tracking Order #<?= $order_id ?></h1>
                <div class="status-banner status-<?= strtolower($order['status']) ?>">
                    <?= ucfirst($order['status']) ?>
                </div>
            </div>

            <!-- Tracking Timeline -->
            <div class="timeline-container">
                <h2><i class="fas fa-map-marker-alt"></i> Order Journey</h2>
                
                <div class="timeline">
                    <?php
                    // Simplified status flow to match admin_order_control.php
                    $statuses = [
                        'preparing' => 'Preparing Your Order',
                        'ready' => 'Ready for Pickup',
                        'delivered' => 'Delivered'
                    ];
                    
                    foreach ($statuses as $key => $label): 
                        $statusFound = false;
                        $statusTime = '';
                        $statusNote = '';
                        
                        foreach ($statusHistory as $status) {
                            if ($status['status'] === $key) {
                                $statusFound = true;
                                $statusTime = date('g:i A', strtotime($status['status_time']));
                                $statusNote = $status['notes'];
                                break;
                            }
                        }
                    ?>
                    <div class="timeline-step <?= $statusFound ? 'completed' : '' ?>">
                        <div class="timeline-marker">
                            <div class="marker-circle"></div>
                            <?php if ($statusFound): ?>
                            <div class="marker-time"><?= $statusTime ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="timeline-content">
                            <h3><?= $label ?></h3>
                            <?php if ($statusFound && !empty($statusNote)): ?>
                            <p class="timeline-note"><?= htmlspecialchars($statusNote) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Delivery Information -->
            <div class="delivery-info">
                <h2><i class="fas fa-coffee"></i> Order Information</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <span>Estimated Ready Time:</span>
                        <strong>
                            <?= $order['estimated_ready_time'] 
                                ? date('g:i A', strtotime($order['estimated_ready_time'])) 
                                : 'Not specified yet' ?>
                        </strong>
                    </div>
                    
                    <?php if ($order['current_location']): ?>
                    <div class="info-item">
                        <span>Current Location:</span>
                        <strong><?= htmlspecialchars($order['current_location']) ?></strong>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="order_confirmation.php?order_id=<?= $order_id ?>" class="btn details-btn">
                    <i class="fas fa-receipt"></i> Order Details
                </a>
                <a href="coffee_home.php" class="btn home-btn">
                    <i class="fas fa-home"></i> Back to Home
                </a>
            </div>
        </div>
    </main>
    <script>
        // Auto-refresh every 30 seconds
        setInterval(() => {
            window.location.reload();
        }, 30000);
    </script>
</body>
</html>