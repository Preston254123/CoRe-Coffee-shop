<?php
// admin_order_control.php
session_start();
require 'dbconnection.php';

// Admin check
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    $notes = $_POST['notes'] ?? '';
    
    try {
        // 1. Update main order status
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->bind_param("si", $status, $order_id);
        $stmt->execute();
        
        // 2. Update tracking info (only for time estimates)
        if (in_array($status, ['preparing', 'ready'])) {
            $stmt = $conn->prepare("
                INSERT INTO order_tracking (order_id, estimated_ready_time)
                VALUES (?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))
                ON DUPLICATE KEY UPDATE estimated_ready_time = VALUES(estimated_ready_time)
            ");
            $stmt->bind_param("i", $order_id);
            $stmt->execute();
        }
        
        // 3. Record status change
        $stmt = $conn->prepare("
            INSERT INTO order_status (order_id, status, notes)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iss", $order_id, $status, $notes);
        $stmt->execute();
        
        $_SESSION['success'] = "Order #$order_id updated to '$status'";
        header("Location: admin_order_control.php?order_id=$order_id");
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error'] = "Error updating order: " . $e->getMessage();
    }
}

// Get current order
$order_id = $_GET['order_id'] ?? null;
$order = [];
$status_history = [];

if ($order_id) {
    $stmt = $conn->prepare("
        SELECT o.*, ot.current_location, ot.estimated_ready_time
        FROM orders o
        LEFT JOIN order_tracking ot ON o.order_id = ot.order_id
        WHERE o.order_id = ?
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    
    $stmt = $conn->prepare("SELECT * FROM order_status WHERE order_id = ? ORDER BY status_time DESC");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $status_history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Control Panel | CoRe Coffee</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Base Styles */
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 20px;
            color: #333;
        }

        .admin-container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        h1 {
            font-family: 'Playfair Display', serif;
            color: #5D4037;
            border-bottom: 2px solid #C4B19E;
            padding-bottom: 10px;
            margin-top: 0;
        }

        /* Navigation */
        .navigation-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .nav-button {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            background: #5D4037;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: all 0.3s;
        }

        .nav-button:hover {
            background: #3E2723;
            transform: translateY(-2px);
        }

        .nav-button i {
            margin-right: 8px;
        }

        /* Status Form */
        .status-form {
            background: #F5F1E9;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #5D4037;
        }

        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #C4B19E;
            border-radius: 4px;
            background: white;
            font-family: inherit;
        }

        .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }

        button[type="submit"] {
            background: #8B7259;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        button[type="submit"]:hover {
            background: #5D4037;
            transform: translateY(-2px);
        }

        /* Order Info */
        .order-info {
            background: #F5F1E9;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .order-info h2 {
            margin-top: 0;
            color: #5D4037;
        }

        /* Status History */
        .status-history {
            background: white;
            border: 1px solid #C4B19E;
            border-radius: 8px;
            padding: 15px;
        }

        .status-history h3 {
            margin-top: 0;
            color: #5D4037;
        }

        .status-history ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .status-history li {
            padding: 10px 0;
            border-bottom: 1px dashed #C4B19E;
        }

        .status-history li:last-child {
            border-bottom: none;
        }

        .status-history strong {
            color: #5D4037;
        }

        .status-history span {
            color: #8B7259;
            font-size: 0.9em;
            margin-left: 10px;
        }

        .status-history p {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 0.9em;
        }

        /* Status Badges */
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 500;
        }

        .status-pending {
            color: #7f8c8d;
            background: #ecf0f1;
        }

        .status-preparing {
            color: #e67e22;
            background: #fef9e7;
        }

        .status-ready {
            color: #27ae60;
            background: #e8f8f5;
        }

        .status-delivered {
            color: #2980b9;
            background: #ebf5fb;
        }

        .status-cancelled {
            color: #e74c3c;
            background: #fdedec;
        }

        /* Notices */
        .notice {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            text-align: center;
        }

        .notice-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .notice-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-container {
                padding: 15px;
            }
            
            .navigation-buttons {
                flex-direction: column;
            }
            
            .nav-button {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Top Navigation -->
        <div class="navigation-buttons">
            <a href="admin_dashboard.php" class="nav-button">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="admin_orders.php" class="nav-button">
                <i class="fas fa-list"></i> All Orders
            </a>
            <a href="admin_order_control.php?order_id=<?= $order_id ?>" class="nav-button">
                <i class="fas fa-sync-alt"></i> Refresh
            </a>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="notice notice-success">
                <i class="fas fa-check-circle"></i> <?= $_SESSION['success'] ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="notice notice-error">
                <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['error'] ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <h1>Order Control Panel</h1>
        
        <!-- Status Update Form -->
        <form method="POST" class="status-form">
            <input type="hidden" name="order_id" value="<?= $order_id ?>">
            
            <div class="form-group">
                <label>Update Status:</label>
                <select name="status" required>
                    <option value="preparing" <?= ($order['status'] ?? '') === 'preparing' ? 'selected' : '' ?>>Preparing</option>
                    <option value="ready" <?= ($order['status'] ?? '') === 'ready' ? 'selected' : '' ?>>Ready</option>
                    <option value="delivered" <?= ($order['status'] ?? '') === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Staff Notes:</label>
                <textarea name="notes" placeholder="E.g. 'Extra sugar added'"></textarea>
            </div>
            
            <button type="submit">
                <i class="fas fa-save"></i> Update Order
            </button>
        </form>
        
        <!-- Current Order Info -->
        <?php if ($order): ?>
        <div class="order-info">
            <h2>Order #<?= $order['order_id'] ?></h2>
            <p><strong>Customer ID:</strong> <?= $order['user_id'] ?></p>
            <p><strong>Current Status:</strong> 
                <span class="status-badge status-<?= $order['status'] ?>">
                    <?= ucfirst($order['status']) ?>
                </span>
            </p>
            <p><strong>Order Date:</strong> <?= date('M j, Y g:i A', strtotime($order['order_date'])) ?></p>
            <p><strong>Estimated Ready:</strong> <?= $order['estimated_ready_time'] ? date('g:i A', strtotime($order['estimated_ready_time'])) : 'Not set' ?></p>
        </div>
        
        <div class="status-history">
            <h3><i class="fas fa-history"></i> Status History</h3>
            <ul>
                <?php foreach ($status_history as $status): ?>
                <li>
                    <strong><?= ucfirst($status['status']) ?></strong>
                    <span><?= date('M j g:i A', strtotime($status['status_time'])) ?></span>
                    <?php if ($status['notes']): ?>
                    <p><i class="fas fa-sticky-note"></i> <?= htmlspecialchars($status['notes']) ?></p>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <!-- Delivery Assignment Section -->
<div class="delivery-assignment" style="margin-top: 30px; background: #F5F1E9; padding: 20px; border-radius: 8px;">
    <h3><i class="fas fa-truck"></i> Delivery Management</h3>
    
    <?php if ($order['status'] === 'ready'): ?>
        <form method="POST" action="assign_delivery.php">
            <input type="hidden" name="order_id" value="<?= $order_id ?>">
            
            <div class="form-group">
                <label>Assign Delivery Person:</label>
                <select name="delivery_person_id" required>
                    <?php
                    $delivery_people = $conn->query("SELECT * FROM delivery_personnel WHERE status = 'available'");
                    while ($person = $delivery_people->fetch_assoc()): ?>
                        <option value="<?= $person['id'] ?>">
                            <?= htmlspecialchars($person['name']) ?> (<?= $person['vehicle_type'] ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-paper-plane"></i> Assign for Delivery
            </button>
        </form>
    <?php elseif ($order['status'] === 'out_for_delivery'): ?>
        <p>Delivery assigned to: 
            <?php
            $delivery_info = $conn->query("
                SELECT dp.name, dp.phone 
                FROM order_delivery od
                JOIN delivery_personnel dp ON od.delivery_person_id = dp.id
                WHERE od.order_id = $order_id
            ")->fetch_assoc();
            echo htmlspecialchars($delivery_info['name']) . " (" . $delivery_info['phone'] . ")";
            ?>
        </p>
    <?php endif; ?>
</div>

        <!-- Bottom Navigation -->
        <div class="navigation-buttons" style="margin-top: 30px;">
            <a href="admin_dashboard.php" class="nav-button">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            <?php if ($order_id): ?>
            <a href="order_tracking.php?order_id=<?= $order_id ?>" class="nav-button" target="_blank">
                <i class="fas fa-eye"></i> View Customer Tracking
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Keyboard Shortcuts -->
    <script>
        document.addEventListener('keydown', function(e) {
            // Escape key returns to dashboard
            if (e.key === 'Escape') {
                window.location.href = 'admin_dashboard.php';
            }
            // Ctrl+Enter submits the form
            if (e.ctrlKey && e.key === 'Enter') {
                document.querySelector('form').submit();
            }
        });
    </script>
</body>
</html>