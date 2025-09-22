<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    header('Location: coffee_home.php');
    exit;
}

require 'dbconnection.php';

$userId = $_SESSION['user']['id'];

// Get user details
$userQ = $conn->prepare("SELECT name, email, phone, profile_photo, created_at FROM users WHERE id = ? LIMIT 1");
$userQ->bind_param('i', $userId);
$userQ->execute();
$user = $userQ->get_result()->fetch_assoc();

// Pagination setup
$limit = 10; // Orders per page
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Get total order count
$countQ = $conn->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ?");
$countQ->bind_param('i', $userId);
$countQ->execute();
$totalOrders = $countQ->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalOrders / $limit);

// Get all orders with pagination
$ordersQ = $conn->prepare("
    SELECT 
        order_id, 
        order_date, 
        status, 
        total_amount,
        payment_method
    FROM orders 
    WHERE user_id = ?
    ORDER BY order_date DESC
    LIMIT ? OFFSET ?
");
$ordersQ->bind_param('iii', $userId, $limit, $offset);
$ordersQ->execute();
$orders = $ordersQ->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order History | CoRe Coffee</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #F5F1E9;
            color: #5D4037;
            margin: 0;
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar styles */
        .sidebar {
            width: 250px;
            background-color: #5D4037;
            color: #F5F1E9;
            padding: 20px 15px;
            position: fixed;
            height: 100%;
        }
        
        .sidebar-header {
            font-size: 1.5rem;
            margin: 0 0 20px 0;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(245, 241, 233, 0.2);
        }
        
        .sidebar-nav {
            list-style: none;
            margin: 30px 0 0 0;
            padding: 0;
        }
        
        .sidebar-nav li {
            padding: 10px 0;
            border-bottom: 1px solid rgba(245, 241, 233, 0.1);
        }
        
        .sidebar-nav a {
            color: inherit;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Main content styles */
        .main-content {
            margin-left: 250px;
            padding: 30px;
            flex-grow: 1;
        }
        
        .card {
            background: white;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            background-color: #F5F1E9;
            color: #8B7259;
            text-align: left;
            padding: 12px 15px;
        }
        
        .table td {
            padding: 12px 15px;
            border-bottom: 1px solid #F5F1E9;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            gap: 5px;
        }
        
        .pagination a, .pagination span {
            padding: 8px 12px;
            border: 1px solid #C4B19E;
            border-radius: 4px;
            color: #5D4037;
            text-decoration: none;
        }
        
        .pagination a:hover {
            background-color: #F5F1E9;
        }
        
        .pagination .current {
            background-color: #5D4037;
            color: white;
            border-color: #5D4037;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h1 class="sidebar-header">
        <i class="fas fa-coffee" style="margin-right: 8px;"></i>CoRe Coffee
    </h1>
    
    <div style="margin: 20px 0;">
        <h2 style="font-size: 1.2rem; margin: 0 0 5px 0;"><?= htmlspecialchars($user['name']) ?></h2>
        <p style="font-size: 0.85rem; margin: 0; opacity: 0.8;">Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>
    </div>
    
    <ul class="sidebar-nav">
        <li>
            <a href="user_dashboard.php#profile">
                <i class="fas fa-user" style="width: 20px;"></i> My Profile
            </a>
        </li>
        <li>
            <a href="order_history.php">
                <i class="fas fa-receipt" style="width: 20px;"></i> My Orders
            </a>
        </li>
        <li>
            <a href="user_dashboard.php#rewards">
                <i class="fas fa-gift" style="width: 20px;"></i> Rewards
            </a>
        </li>
        <li>
            <a href="coffee_home.php">
                <i class="fas fa-coffee" style="width: 20px;"></i> Back to Shop
            </a>
        </li>
    </ul>
    
    <div style="margin-top: 30px; padding-top: 15px; border-top: 1px solid rgba(245, 241, 233, 0.2);">
        <a href="logout.php" style="color: #F5F1E9; text-decoration: none; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-sign-out-alt" style="width: 20px;"></i> Logout
        </a>
    </div>
</div>

<!-- Main Content -->
<main class="main-content">
    <header style="margin-bottom: 30px;">
        <h1 style="font-size: 1.8rem; margin: 0;">Order History</h1>
        <p style="margin: 5px 0 0 0; color: #8B7259;">View all your past orders</p>
    </header>

    <div class="card">
        <?php if (!empty($orders)): ?>
        <div style="overflow-x: auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Payment Method</th>
                        <th>Status</th>
                        <th style="text-align: right;">Total</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>
                            <a href="order_tracking.php?order_id=<?= $order['order_id'] ?>" style="color: #5D4037; text-decoration: none; font-weight: bold;">
                                #<?= $order['order_id'] ?>
                            </a>
                        </td>
                        <td><?= date('M j, Y g:i a', strtotime($order['order_date'])) ?></td>
                        <td><?= ucfirst($order['payment_method']) ?></td>
                        <td>
                            <span class="status-badge" style="
                                <?php 
                                switch(strtolower($order['status'])) {
                                    case 'completed': echo 'background-color: #E0E7FF; color: #3730A3;'; break;
                                    case 'preparing': echo 'background-color: #FEF3C7; color: #92400E;'; break;
                                    case 'ready': echo 'background-color: #D1FAE5; color: #065F46;'; break;
                                    case 'cancelled': echo 'background-color: #FEE2E2; color: #991B1B;'; break;
                                    default: echo 'background-color: #DBEAFE; color: #1E40AF;';
                                }
                                ?>
                            ">
                                <?= ucfirst($order['status']) ?>
                            </span>
                        </td>
                        <td style="text-align: right; font-weight: bold;">
                            $<?= number_format($order['total_amount'], 2) ?>
                        </td>
                        <td style="text-align: right;">
                            <a href="order_tracking.php?order_id=<?= $order['order_id'] ?>" style="color: #5D4037; margin-left: 10px;">
                                <i class="fas fa-eye"></i> View
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>"><i class="fas fa-chevron-left"></i></a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?>"><i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 30px 0;">
            <div style="width: 60px; height: 60px; margin: 0 auto 15px; background-color: #F5F1E9; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-shopping-bag" style="font-size: 1.5rem; color: #8B7259;"></i>
            </div>
            <p style="font-size: 1.1rem; margin-bottom: 10px;">You haven't placed any orders yet</p>
            <a href="coffee_home.php#menu" style="color: #5D4037; text-decoration: underline;">Browse our menu to get started</a>
        </div>
        <?php endif; ?>
    </div>
</main>

</body>
</html>