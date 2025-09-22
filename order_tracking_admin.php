<?php
// order_tracking_admin.php
session_start();
require 'dbconnection.php';

// Admin check
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}

$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    die("Order ID is required!");
}

// Get order + tracking details
$stmt = $conn->prepare("
    SELECT 
        o.*,
        ot.current_location,
        ot.estimated_ready_time,
        u.name as customer_name,
        u.phone as customer_phone,
        dp.name as delivery_person_name,
        dp.phone as delivery_person_phone
    FROM orders o
    LEFT JOIN order_tracking ot ON o.order_id = ot.order_id
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN order_delivery od ON o.order_id = od.order_id
    LEFT JOIN delivery_personnel dp ON od.delivery_person_id = dp.id
    WHERE o.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

// Get status history
$history = $conn->query("
    SELECT * FROM order_status 
    WHERE order_id = $order_id 
    ORDER BY status_time DESC
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?= $order_id ?> Tracking | Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #8b7259;
            --light: #f8f9fa;
            --dark: #343a40;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --danger: #dc3545;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 900px;
            margin: 30px auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: var(--primary);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .btn {
            display: inline-block;
            padding: 8px 16px;
            background: var(--secondary);
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn:hover {
            background: #6b5a48;
            transform: translateY(-2px);
        }
        
        .btn i {
            margin-right: 5px;
        }
        
        .card {
            padding: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .card:last-child {
            border-bottom: none;
        }
        
        .card h2 {
            margin-top: 0;
            color: var(--primary);
            font-size: 1.3rem;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-preparing { background: #cce5ff; color: #004085; }
        .status-ready { background: #d4edda; color: #155724; }
        .status-delivered { background: #e2e3e5; color: #383d41; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .info-item {
            background: #f9f9f9;
            padding: 12px;
            border-radius: 5px;
        }
        
        .info-item strong {
            display: block;
            color: var(--secondary);
            margin-bottom: 5px;
            font-size: 0.9rem;
        }
        
        .history-item {
            display: flex;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px dashed #eee;
        }
        
        .history-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .history-time {
            min-width: 120px;
            color: #666;
            font-size: 0.85rem;
        }
        
        .history-content {
            flex-grow: 1;
            position: relative;
            padding-left: 20px;
        }
        
        .history-content:before {
            content: "";
            position: absolute;
            left: 0;
            top: 5px;
            width: 10px;
            height: 10px;
            background: var(--secondary);
            border-radius: 50%;
        }
        
        .history-status {
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .history-notes {
            font-style: italic;
            color: #666;
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .history-item {
                flex-direction: column;
            }
            
            .history-time {
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-truck"></i> Order #<?= $order_id ?> Tracking
                <span class="status-badge status-<?= strtolower($order['status']) ?>">
                    <?= ucfirst($order['status']) ?>
                </span>
            </h1>
            <a href="admin_orders.php" class="btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
        
        <div class="card">
            <h2><i class="fas fa-info-circle"></i> Order Details</h2>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Customer</strong>
                    <?= $order['customer_name'] ?><br>
                    <?= $order['customer_phone'] ?>
                </div>
                
                <div class="info-item">
                    <strong>Delivery Person</strong>
                    <?= $order['delivery_person_name'] ?? 'Not assigned' ?><br>
                    <?= $order['delivery_person_phone'] ?? '' ?>
                </div>
                
                <div class="info-item">
                    <strong>Current Location</strong>
                    <?= $order['current_location'] ?? 'Unknown' ?>
                </div>
                
                <div class="info-item">
                    <strong>Last Update</strong>
                    <?= $history[0]['status_time'] ?? 'N/A' ?>
                </div>
            </div>
        </div>

        <div class="card">
            <h2><i class="fas fa-history"></i> Status History</h2>
            <?php foreach ($history as $entry): ?>
                <div class="history-item">
                    <div class="history-time"><?= $entry['status_time'] ?></div>
                    <div class="history-content">
                        <div class="history-status"><?= ucfirst($entry['status']) ?></div>
                        <?php if ($entry['notes']): ?>
                            <div class="history-notes"><?= $entry['notes'] ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Real-time updates (uses your API) -->
    <script>
        function refreshStatus() {
            fetch(`order_tracking_api.php?order_id=<?= $order_id ?>`)
                .then(response => response.json())
                .then(data => {
                    if (data.updated) {
                        document.querySelector('.status-badge').className = 
                            `status-badge status-${data.status.toLowerCase()}`;
                        document.querySelector('.status-badge').textContent = 
                            data.status.charAt(0).toUpperCase() + data.status.slice(1);
                        // Update other fields as needed
                    }
                });
        }
        // Refresh every 30 seconds
        setInterval(refreshStatus, 30000);
    </script>
</body>
</html>