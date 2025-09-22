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

// Get user's order stats
$orderStats = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'preparing' THEN 1 ELSE 0 END) as preparing
    FROM orders 
    WHERE user_id = ?
");
$orderStats->bind_param('i', $userId);
$orderStats->execute();
$stats = $orderStats->get_result()->fetch_assoc();

// Get recent orders
$recentOrders = $conn->prepare("
    SELECT 
        order_id, 
        order_date, 
        status, 
        total_amount
    FROM orders 
    WHERE user_id = ?
    ORDER BY order_date DESC
    LIMIT 3
");
$recentOrders->bind_param('i', $userId);
$recentOrders->execute();
$orders = $recentOrders->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | CoRe Coffee</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="font-family: Arial, sans-serif; background-color: #F5F1E9; color: #5D4037; margin: 0; display: flex; min-height: 100vh;">

<!-- Sidebar -->
<div style="width: 250px; background-color: #5D4037; color: #F5F1E9; padding: 20px 15px; position: fixed; height: 100%;">
    <h1 style="font-size: 1.5rem; margin: 0 0 20px 0; padding-bottom: 15px; border-bottom: 1px solid rgba(245, 241, 233, 0.2);">
        <i class="fas fa-coffee" style="margin-right: 8px;"></i>CoRe Coffee
    </h1>
    
    <div style="margin: 20px 0;">
        <h2 style="font-size: 1.2rem; margin: 0 0 5px 0;"><?= htmlspecialchars($user['name']) ?></h2>
        <p style="font-size: 0.85rem; margin: 0; opacity: 0.8;">Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>
    </div>
    
    <ul style="list-style: none; margin: 30px 0 0 0; padding: 0;">
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(245, 241, 233, 0.1);">
            <a href="#profile" style="color: inherit; text-decoration: none; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-user" style="width: 20px;"></i> My Profile
            </a>
        </li>
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(245, 241, 233, 0.1);">
            <a href="#orders" style="color: inherit; text-decoration: none; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-receipt" style="width: 20px;"></i> My Orders
            </a>
        </li>
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(245, 241, 233, 0.1);">
            <a href="#rewards" style="color: inherit; text-decoration: none; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-gift" style="width: 20px;"></i> Rewards
            </a>
        </li>
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(245, 241, 233, 0.1);">
            <a href="coffee_home.php" style="color: inherit; text-decoration: none; display: flex; align-items: center; gap: 10px;">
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
<main style="margin-left: 250px; padding: 30px; flex-grow: 1;">
    <header style="margin-bottom: 30px;">
        <h1 style="font-size: 1.8rem; margin: 0;">Welcome back, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?>!</h1>
    </header>

    <!-- Quick Stats -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
        <div style="background: white; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 15px;">
            <div style="width: 50px; height: 50px; border-radius: 50%; background-color: #DBEAFE; display: flex; align-items: center; justify-content: center; color: #1E40AF;">
                <i class="fas fa-calendar-check" style="font-size: 1.25rem;"></i>
            </div>
            <div>
                <h3 style="font-size: 0.875rem; color: #8B7259; margin-bottom: 5px;">Member Since</h3>
                <p style="font-size: 1.25rem; font-weight: bold; margin: 0;"><?= date('F Y', strtotime($user['created_at'])) ?></p>
            </div>
        </div>
        
        <div style="background: white; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 15px;">
            <div style="width: 50px; height: 50px; border-radius: 50%; background-color: #E9D5FF; display: flex; align-items: center; justify-content: center; color: #6B21A8;">
                <i class="fas fa-shopping-bag" style="font-size: 1.25rem;"></i>
            </div>
            <div>
                <h3 style="font-size: 0.875rem; color: #8B7259; margin-bottom: 5px;">Total Orders</h3>
                <p style="font-size: 1.25rem; font-weight: bold; margin: 0;"><?= $stats['total'] ?? 0 ?></p>
            </div>
        </div>
        
        <div style="background: white; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 15px;">
            <div style="width: 50px; height: 50px; border-radius: 50%; background-color: #FEF3C7; display: flex; align-items: center; justify-content: center; color: #92400E;">
                <i class="fas fa-star" style="font-size: 1.25rem;"></i>
            </div>
            <div>
                <h3 style="font-size: 0.875rem; color: #8B7259; margin-bottom: 5px;">Reward Points</h3>
                <p style="font-size: 1.25rem; font-weight: bold; margin: 0;">0</p>
            </div>
        </div>
    </div>

    <!-- Profile Section -->
    <div id="profile" style="background: white; border-radius: 8px; padding: 25px; margin-bottom: 30px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="font-size: 1.3rem; margin: 0;">
                <i class="fas fa-user" style="color: #8B7259; margin-right: 10px;"></i> My Profile
            </h2>
            <a href="profile_edit.php" style="font-size: 0.875rem; color: #5D4037; text-decoration: none;">
                <i class="fas fa-pencil-alt" style="margin-right: 5px;"></i> Edit Profile
            </a>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <label style="display: block; font-size: 0.875rem; color: #8B7259; margin-bottom: 5px;">Full Name</label>
                <p style="font-size: 1rem; margin: 0 0 15px 0;"><?= htmlspecialchars($user['name']) ?></p>
            </div>
            <div>
                <label style="display: block; font-size: 0.875rem; color: #8B7259; margin-bottom: 5px;">Email</label>
                <p style="font-size: 1rem; margin: 0 0 15px 0;"><?= htmlspecialchars($user['email']) ?></p>
            </div>
            <div>
                <label style="display: block; font-size: 0.875rem; color: #8B7259; margin-bottom: 5px;">Phone</label>
                <p style="font-size: 1rem; margin: 0 0 15px 0;"><?= !empty($user['phone']) ? htmlspecialchars($user['phone']) : 'Not provided' ?></p>
            </div>
            <div>
                <label style="display: block; font-size: 0.875rem; color: #8B7259; margin-bottom: 5px;">Account Created</label>
                <p style="font-size: 1rem; margin: 0 0 15px 0;"><?= date('F j, Y', strtotime($user['created_at'])) ?></p>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div id="orders" style="background: white; border-radius: 8px; padding: 25px; margin-bottom: 30px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="font-size: 1.3rem; margin: 0;">
                <i class="fas fa-receipt" style="color: #8B7259; margin-right: 10px;"></i> Recent Orders
            </h2>
            <?php if (($stats['total'] ?? 0) > 0): ?>
            <a href="order_history.php" style="font-size: 0.875rem; color: #5D4037; text-decoration: none;">
                View All <i class="fas fa-chevron-right" style="margin-left: 5px;"></i>
            </a>
            <?php endif; ?>
        </div>

        <?php if (($stats['total'] ?? 0) > 0): ?>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background-color: #F5F1E9; color: #8B7259; text-align: left;">
                        <th style="padding: 12px 15px;">Order #</th>
                        <th style="padding: 12px 15px;">Date</th>
                        <th style="padding: 12px 15px;">Status</th>
                        <th style="padding: 12px 15px; text-align: right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr style="border-bottom: 1px solid #F5F1E9;">
                        <td style="padding: 12px 15px;">
                            <a href="order_tracking.php?order_id=<?= $order['order_id'] ?>" style="color: #5D4037; text-decoration: none; font-weight: bold;">
                                #<?= $order['order_id'] ?>
                            </a>
                        </td>
                        <td style="padding: 12px 15px;"><?= date('M j, g:i a', strtotime($order['order_date'])) ?></td>
                        <td style="padding: 12px 15px;">
                            <span style="display: inline-block; padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 500;
                                <?php 
                                switch(strtolower($order['status'])) {
                                    case 'completed': echo 'background-color: #E0E7FF; color: #3730A3;'; break;
                                    case 'preparing': echo 'background-color: #FEF3C7; color: #92400E;'; break;
                                    case 'ready': echo 'background-color: #D1FAE5; color: #065F46;'; break;
                                    default: echo 'background-color: #DBEAFE; color: #1E40AF;';
                                }
                                ?>
                            ">
                                <?= ucfirst($order['status']) ?>
                            </span>
                        </td>
                        <td style="padding: 12px 15px; text-align: right; font-weight: bold;">
                            $<?= number_format($order['total_amount'], 2) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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

    <!-- Rewards Section -->
    <div id="rewards" style="background: white; border-radius: 8px; padding: 25px;">
        <h2 style="font-size: 1.3rem; margin: 0 0 20px 0;">
            <i class="fas fa-gift" style="color: #8B7259; margin-right: 10px;"></i> My Rewards
        </h2>
        
        <div style="background-color: #F5F1E9; border-radius: 8px; padding: 30px; text-align: center;">
            <div style="width: 80px; height: 80px; margin: 0 auto 15px; background-color: rgba(93, 64, 55, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-trophy" style="font-size: 2rem; color: #5D4037;"></i>
            </div>
            <h3 style="font-size: 1.2rem; margin: 0 0 10px 0;">Join Our Rewards Program</h3>
            <p style="color: #8B7259; margin-bottom: 20px; max-width: 500px; margin-left: auto; margin-right: auto;">
                Earn 1 point for every $1 spent. Redeem points for free drinks and discounts!
            </p>
            <button style="background-color: #5D4037; color: white; border: none; padding: 10px 25px; border-radius: 20px; font-weight: bold; cursor: pointer;">
                Sign Up Now
            </button>
        </div>
    </div>
</main>

</body>
</html>