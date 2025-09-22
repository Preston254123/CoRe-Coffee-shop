<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: coffee_home.php');
    exit;
}

require 'dbconnection.php';

// Get counts
$totalAdmins = $conn->query("SELECT COUNT(*) FROM admin")->fetch_row()[0] ?? 0;
$totalUsers = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0] ?? 0;

// Get order statistics
$orderStats = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'preparing' THEN 1 ELSE 0 END) as preparing,
        SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) as ready,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered
    FROM orders
")->fetch_assoc();

// Get recent orders
$recentOrders = $conn->query("
    SELECT o.order_id, o.order_date, o.status, o.total_amount, 
           u.name as customer_name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.order_date DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$adminName = $_SESSION['user']['name'];
$avatar = $_SESSION['user']['profile_photo'] ?? 'img/default-avatar.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | CoRe Coffee</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin.css?">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { 
                        cream: '#F5F1E9', 
                        brown: '#8B7259', 
                        'dark-brown': '#5D4037',
                        'light-brown': '#C4B19E'
                    },
                    fontFamily: { 
                        serif: ['Playfair Display', 'serif'], 
                        sans: ['Inter', 'sans-serif'] 
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen bg-cream font-sans flex">
    <!-- Sidebar -->
    <aside id="sidebar" class="w-64 bg-brown text-cream hidden md:block overflow-y-auto transition-all duration-300">
        <div class="p-4 text-center text-xl font-serif font-semibold border-b border-cream/20">
            <i class="fas fa-coffee mr-2"></i> Admin Panel
        </div>
        <nav class="flex flex-col p-4 space-y-2">
            <a href="admin_dashboard.php" class="sidebar-link active">
                <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
            </a>
            <a href="admin_list.php" class="sidebar-link">
                <i class="fas fa-user-shield mr-2"></i> Admin List
            </a>
            <a href="user_list.php" class="sidebar-link">
                <i class="fas fa-users mr-2"></i> User List
            </a>
           
           
            <a href="item_list.php" class="sidebar-link">
                <i class="fas fa-utensils mr-2"></i> Menu Items
            </a>
            <a href="item_add.php" class="sidebar-link">
                <i class="fas fa-plus-circle mr-2"></i> Add Item
            </a>
            <a href="logout.php" class="sidebar-link mt-8 text-light-brown hover:text-cream">
                <i class="fas fa-sign-out-alt mr-2"></i> Logout
            </a>
        </nav>
    </aside>

    <!-- Mobile sidebar toggle -->
    <button id="sidebarToggle" class="fixed bottom-4 right-4 p-3 bg-brown text-cream rounded-full shadow-md md:hidden z-50">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col bg-[#faf7f2] min-h-screen overflow-hidden">
        <header class="bg-white shadow h-16 flex items-center justify-between px-6 sticky top-0 z-10">
            <div class="flex items-center">
                <img src="<?= htmlspecialchars($avatar) ?>" class="w-10 h-10 rounded-full object-cover mr-3" alt="Admin Avatar">
                <span class="font-medium text-brown">Welcome, <?= htmlspecialchars($adminName) ?>!</span>
            </div>
            <a href="coffee_home.php" class="text-brown hover:text-dark-brown flex items-center">
                <i class="fas fa-external-link-alt mr-2"></i> View Site
            </a>
        </header>

        <!-- KPI Cards -->
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 p-6">
            <div class="kpi-card">
                <div class="kpi-icon bg-blue-100 text-blue-600">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div>
                    <h3>Total Admins</h3>
                    <p><?= $totalAdmins ?></p>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon bg-green-100 text-green-600">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <h3>Total Users</h3>
                    <p><?= $totalUsers ?></p>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon bg-purple-100 text-purple-600">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div>
                    <h3>Total Orders</h3>
                    <p><?= $orderStats['total'] ?? 0 ?></p>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon bg-amber-100 text-amber-600">
                    <i class="fas fa-clock"></i>
                </div>
                <div>
                    <h3>Preparing</h3>
                    <p><?= $orderStats['preparing'] ?? 0 ?></p>
                </div>
            </div>
        </section>

<section class="quick-actions">
    <h2><i class="fas fa-bolt"></i> Quick Order Updates</h2>
    <form method="GET" action="admin_order_control.php" class="inline-form">
        <input type="number" name="order_id" placeholder="Order ID" required>
        <button type="submit">Manage Order</button>
    </form>
    
    <!-- Active Orders List -->
    <div class="active-orders">
        <h3>Active Orders</h3>
        <?php
        $active_orders = $conn->query("
            SELECT o.order_id, o.status, u.name 
            FROM orders o
            JOIN users u ON o.user_id = u.id
            WHERE o.status NOT IN ('delivered', 'cancelled')
            LIMIT 5
        ");
        
        while ($order = $active_orders->fetch_assoc()): 
        ?>
        <div class="order-card">
            <span>#<?= $order['order_id'] ?></span>
            <span><?= $order['name'] ?></span>
            <span class="status-<?= $order['status'] ?>"><?= $order['status'] ?></span>
            <a href="admin_order_control.php?order_id=<?= $order['order_id'] ?>">
                <i class="fas fa-edit"></i>
            </a>
        </div>
        <?php endwhile; ?>
    </div>
</section>

        <!-- Recent Orders and Quick Actions -->
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-6 px-6 pb-6">
            <!-- Recent Orders -->
            <div class="bg-white rounded-lg shadow-sm lg:col-span-2">
                <div class="p-4 border-b border-brown/10 flex justify-between items-center">
                    <h2 class="text-lg font-medium text-brown">
                        <i class="fas fa-history mr-2"></i> Recent Orders
                    </h2>
                    <a href="admin_order.php" class="text-sm text-brown hover:underline flex items-center">
                        View All <i class="fas fa-chevron-right ml-1"></i>
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="bg-cream/50 text-brown/80 text-left">
                                <th class="p-3">Order ID</th>
                                <th class="p-3">Customer</th>
                                <th class="p-3">Time</th>
                                <th class="p-3">Status</th>
                                <th class="p-3 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-brown/10">
                            <?php foreach ($recentOrders as $order): ?>
                            <tr class="hover:bg-cream/30 transition-colors">
                                <td class="p-3">
                                    <a href="order_tracking_admin.php?order_id=<?= $order['order_id'] ?>" 
                                       class="text-brown hover:text-dark-brown font-medium">
                                        #<?= $order['order_id'] ?>
                                    </a>
                                </td>
                                <td class="p-3"><?= htmlspecialchars($order['customer_name']) ?></td>
                                <td class="p-3"><?= date('g:i A', strtotime($order['order_date'])) ?></td>
                                <td class="p-3">
                                    <span class="status-badge status-<?= strtolower($order['status']) ?>">
                                        <?= ucfirst($order['status']) ?>
                                    </span>
                                </td>
                                <td class="p-3 text-right font-medium">
                                    $<?= number_format($order['total_amount'], 2) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow-sm">
                <div class="p-4 border-b border-brown/10">
                    <h2 class="text-lg font-medium text-brown">
                        <i class="fas fa-bolt mr-2"></i> Quick Actions
                    </h2>
                </div>
                <div class="p-4 space-y-3">
                    <a href="item_add.php" class="quick-action-btn bg-brown/10 text-brown hover:bg-brown hover:text-cream">
                        <i class="fas fa-plus-circle"></i> Add New Menu Item
                    </a>
                    <a href="admin_add.php" class="quick-action-btn bg-brown/10 text-brown hover:bg-brown hover:text-cream">
                        <i class="fas fa-user-plus"></i> Add New Admin
                    </a>
                    <a href="order_tracking_admin.php" class="quick-action-btn bg-brown/10 text-brown hover:bg-brown hover:text-cream">
                        <i class="fas fa-search"></i> Lookup Order
                    </a>
                    <a href="reports.php" class="quick-action-btn bg-brown/10 text-brown hover:bg-brown hover:text-cream">
                        <i class="fas fa-chart-bar"></i> Generate Reports
                    </a>
                </div>
            </div>
        </section>

        <!-- Order Status Distribution -->
        <section class="px-6 pb-6">
            <div class="bg-white rounded-lg shadow-sm p-4">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-medium text-brown">
                        <i class="fas fa-chart-pie mr-2"></i> Order Status Distribution
                    </h2>
                    <span class="text-sm text-brown/70">Updated just now</span>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="status-count-card status-placed">
                        <div class="text-2xl font-bold"><?= $orderStats['total'] ?? 0 ?></div>
                        <div>Total Orders</div>
                    </div>
                    <div class="status-count-card status-preparing">
                        <div class="text-2xl font-bold"><?= $orderStats['preparing'] ?? 0 ?></div>
                        <div>Preparing</div>
                    </div>
                    <div class="status-count-card status-ready">
                        <div class="text-2xl font-bold"><?= $orderStats['ready'] ?? 0 ?></div>
                        <div>Ready</div>
                    </div>
                    <div class="status-count-card status-delivered">
                        <div class="text-2xl font-bold"><?= $orderStats['delivered'] ?? 0 ?></div>
                        <div>Delivered</div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script src="admin.js"></script>
</body>
</html>