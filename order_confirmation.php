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

// Get order details with enhanced error handling
try {
    $orderQuery = $conn->prepare("SELECT * FROM orders WHERE order_id = ? AND user_id = ?");
    $orderQuery->bind_param("ii", $order_id, $user_id);
    $orderQuery->execute();
    $order = $orderQuery->get_result()->fetch_assoc();
    
    if (!$order) {
        header('Location: coffee_home.php');
        exit;
    }

    // Get order items with product details
    $itemsQuery = $conn->prepare("
        SELECT oi.*, i.name, i.image, i.description 
        FROM order_items oi
        JOIN items i ON oi.product_id = i.id
        WHERE oi.order_id = ?
    ");
    $itemsQuery->bind_param("i", $order_id);
    $itemsQuery->execute();
    $items = $itemsQuery->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Calculate estimated ready time (current time + 15 mins)
    $ready_time = date('g:i A', strtotime('+15 minutes'));
    
} catch (Exception $e) {
    // Log error and redirect
    error_log("Order confirmation error: " . $e->getMessage());
    header('Location: coffee_home.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?= $order_id ?> Confirmed | CoRe Coffee</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="order_confirmation.css">
</head>
<body>
    <!-- Navigation would be included here -->
    
    <main class="order-confirmation-container">
        <div class="confirmation-card">
            <!-- Header Section -->
            <div class="confirmation-header">
                <div class="confirmation-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h1>Order Confirmed!</h1>
                <p class="order-status-message">
                    Your order #<?= $order_id ?> will be ready at <?= $ready_time ?>
                </p>
            </div>

            <!-- Main Content Grid -->
            <div class="confirmation-grid">
                <!-- Order Items Column -->
                <div class="order-items-column">
                    <h2><i class="fas fa-mug-hot"></i> Your Order</h2>
                    
                    <div class="order-items-list">
                        <?php foreach ($items as $item): ?>
                        <div class="order-item">
                            <div class="item-image">
                                <img src="<?= htmlspecialchars($item['image']) ?>" 
                                     alt="<?= htmlspecialchars($item['name']) ?>"
                                     loading="lazy">
                            </div>
                            <div class="item-details">
                                <h3><?= htmlspecialchars($item['name']) ?></h3>
                                <?php if (!empty($item['description'])): ?>
                                <p class="item-description"><?= htmlspecialchars($item['description']) ?></p>
                                <?php endif; ?>
                                <div class="item-meta">
                                    <span class="item-quantity">Qty: <?= $item['quantity'] ?></span>
                                    <span class="item-price">$<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Order Details Column -->
                <div class="order-details-column">
                    <!-- Order Information -->
                    <div class="order-info-card">
                        <h2><i class="fas fa-receipt"></i> Order Details</h2>
                        <div class="info-grid">
                            <div class="info-item">
                                <span>Order Number:</span>
                                <strong>#<?= $order_id ?></strong>
                            </div>
                            <div class="info-item">
                                <span>Date:</span>
                                <strong><?= date('F j, Y \a\t g:i a', strtotime($order['order_date'])) ?></strong>
                            </div>
                            <div class="info-item">
                                <span>Status:</span>
                                <strong class="status-<?= strtolower($order['status']) ?>">
                                    <?= ucfirst($order['status']) ?>
                                </strong>
                            </div>
                            <div class="info-item">
                                <span>Payment:</span>
                                <strong>
                                    <?= !empty($order['payment_method']) ? htmlspecialchars($order['payment_method']) : 'Not specified' ?>
                                </strong>
                            </div>
                            <?php if (!empty($order['special_instructions'])): ?>
                            <div class="info-item full-width">
                                <span>Special Instructions:</span>
                                <p><?= htmlspecialchars($order['special_instructions']) ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Order Summary -->
                    <div class="order-summary-card">
                        <h2><i class="fas fa-calculator"></i> Order Summary</h2>
                        <div class="summary-item">
                            <span>Subtotal</span>
                            <span>$<?= number_format($order['total_amount'] - $order['tax_amount'], 2) ?></span>
                        </div>
                        <div class="summary-item">
                            <span>Tax (8%)</span>
                            <span>$<?= number_format($order['tax_amount'], 2) ?></span>
                        </div>
                        <div class="summary-total">
                            <span>Total</span>
                            <span>$<?= number_format($order['total_amount'], 2) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="coffee_home.php" class="btn home-btn">
                    <i class="fas fa-chevron-left"></i> Back to Home
                </a>
                <a href="order_tracking.php?order_id=<?= $order_id ?>" class="btn track-btn">
                    Track Order <i class="fas fa-chevron-right"></i>
                </a>
            </div>
        </div>
    </main>

    <!-- Footer would be included here -->
</body>
</html>