<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit;
}

require 'dbconnection.php';

// Pagination variables
$limit = 15;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Search and filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Base query
$query = "
    SELECT o.order_id, o.order_date, o.status, o.total_amount, 
           u.name as customer_name, u.email as customer_email
    FROM orders o
    JOIN users u ON o.user_id = u.id
";

// Add conditions based on search and filter
$conditions = [];
$params = [];
$types = '';

if (!empty($search)) {
    $conditions[] = "(o.order_id = ? OR u.name LIKE ? OR u.email LIKE ?)";
    $params[] = $search;
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'iss';
}

if (!empty($status_filter) && $status_filter !== 'all') {
    $conditions[] = "o.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

// Count total orders for pagination
$count_query = "SELECT COUNT(*) as total FROM ($query) as counted";
$stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$total_orders = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_orders / $limit);

// Add sorting and pagination to main query
$query .= " ORDER BY o.order_date DESC LIMIT ? OFFSET ?";
$types .= 'ii';
$params[] = $limit;
$params[] = $offset;

// Get orders
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$adminName = $_SESSION['user']['name'];
$avatar = $_SESSION['user']['profile_photo'] ?? 'img/default-avatar.png';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Orders | CoRe Coffee Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .status-badge {
            @apply px-2 py-1 rounded-full text-xs font-medium;
        }
        .status-pending {
            @apply bg-yellow-100 text-yellow-800;
        }
        .status-preparing {
            @apply bg-blue-100 text-blue-800;
        }
        .status-ready {
            @apply bg-green-100 text-green-800;
        }
        .status-delivered {
            @apply bg-purple-100 text-purple-800;
        }
        .status-cancelled {
            @apply bg-red-100 text-red-800;
        }
        .sidebar-link {
            @apply block px-4 py-2 rounded hover:bg-brown/80 transition-colors;
        }
        .sidebar-link.active {
            @apply bg-brown/80;
        }
    </style>
</head>
<body class="min-h-screen bg-[#f5f1e9] font-sans flex">
    <!-- Sidebar -->
    <aside id="sidebar" class="w-64 bg-[#8B7259] text-[#F5F1E9] hidden md:block overflow-y-auto transition-all duration-300">
        <div class="p-4 text-center text-xl font-serif font-semibold border-b border-[#F5F1E9]/20">
            <i class="fas fa-coffee mr-2"></i> Admin Panel
        </div>
        <nav class="flex flex-col p-4 space-y-2">
            <a href="admin_dashboard.php" class="sidebar-link">
                <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
            </a>
            <a href="admin_list.php" class="sidebar-link">
                <i class="fas fa-user-shield mr-2"></i> Admin List
            </a>
            <a href="user_list.php" class="sidebar-link">
                <i class="fas fa-users mr-2"></i> User List
            </a>
            <a href="admin_orders.php" class="sidebar-link active">
                <i class="fas fa-clipboard-list mr-2"></i> Order Management
            </a>
            <a href="order_tracking_admin.php?admin_view=1" class="sidebar-link">
                <i class="fas fa-truck mr-2"></i> Live Tracking
            </a>
            <a href="item_list.php" class="sidebar-link">
                <i class="fas fa-utensils mr-2"></i> Menu Items
            </a>
            <a href="logout.php" class="sidebar-link mt-8 text-[#C4B19E] hover:text-[#F5F1E9]">
                <i class="fas fa-sign-out-alt mr-2"></i> Logout
            </a>
        </nav>
    </aside>

    <!-- Mobile sidebar toggle -->
    <button id="sidebarToggle" class="fixed bottom-4 right-4 p-3 bg-[#8B7259] text-[#F5F1E9] rounded-full shadow-md md:hidden z-50">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col bg-[#faf7f2] min-h-screen overflow-hidden">
        <header class="bg-white shadow h-16 flex items-center justify-between px-6 sticky top-0 z-10">
            <div class="flex items-center">
                <img src="<?= htmlspecialchars($avatar) ?>" class="w-10 h-10 rounded-full object-cover mr-3" alt="Admin Avatar">
                <span class="font-medium text-[#5D4037]">Welcome, <?= htmlspecialchars($adminName) ?>!</span>
            </div>
            <a href="coffee_home.php" class="text-[#5D4037] hover:text-[#3E2723] flex items-center">
                <i class="fas fa-external-link-alt mr-2"></i> View Site
            </a>
        </header>

        <!-- Main Content Area -->
        <div class="p-6 flex-1">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-[#5D4037]">
                    <i class="fas fa-clipboard-list mr-2"></i> Order Management
                </h1>
                <div class="flex items-center space-x-2">
                    <a href="admin_dashboard.php" class="px-4 py-2 bg-[#5D4037] text-white rounded hover:bg-[#3E2723] transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
                    </a>
                </div>
            </div>

            <!-- Search and Filter Bar -->
            <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
                <form method="GET" action="admin_orders.php" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="md:col-span-2">
                        <label for="search" class="block text-sm font-medium text-[#5D4037] mb-1">Search Orders</label>
                        <div class="relative">
                            <input type="text" id="search" name="search" value="<?= htmlspecialchars($search) ?>" 
                                   class="w-full px-4 py-2 border border-[#C4B19E] rounded focus:ring-[#5D4037] focus:border-[#5D4037]" 
                                   placeholder="Order ID, Customer Name or Email">
                            <button type="submit" class="absolute right-2 top-2 text-[#5D4037] hover:text-[#3E2723]">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label for="status" class="block text-sm font-medium text-[#5D4037] mb-1">Filter by Status</label>
                        <select id="status" name="status" class="w-full px-4 py-2 border border-[#C4B19E] rounded focus:ring-[#5D4037] focus:border-[#5D4037]">
                            <option value="all" <?= $status_filter === 'all' || empty($status_filter) ? 'selected' : '' ?>>All Statuses</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="preparing" <?= $status_filter === 'preparing' ? 'selected' : '' ?>>Preparing</option>
                            <option value="ready" <?= $status_filter === 'ready' ? 'selected' : '' ?>>Ready</option>
                            <option value="delivered" <?= $status_filter === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full px-4 py-2 bg-[#5D4037] text-white rounded hover:bg-[#3E2723] transition-colors">
                            <i class="fas fa-filter mr-2"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>

            <!-- Orders Table -->
            <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#C4B19E]/20">
                        <thead class="bg-[#F5F1E9]">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-[#5D4037] uppercase tracking-wider">
                                    Order ID
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-[#5D4037] uppercase tracking-wider">
                                    Customer
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-[#5D4037] uppercase tracking-wider">
                                    Date & Time
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-[#5D4037] uppercase tracking-wider">
                                    Status
                                </th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-[#5D4037] uppercase tracking-wider">
                                    Amount
                                </th>
                                
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-[#C4B19E]/20">
                            <?php if (empty($orders)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center text-sm text-[#5D4037]">
                                        No orders found matching your criteria.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($orders as $order): ?>
                                <tr class="hover:bg-[#F5F1E9]/50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-[#5D4037]">
                                        #<?= $order['order_id'] ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-[#5D4037]">
                                        <div class="font-medium"><?= htmlspecialchars($order['customer_name']) ?></div>
                                        <div class="text-[#8B7259]"><?= htmlspecialchars($order['customer_email']) ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-[#5D4037]">
                                        <?= date('M j, Y g:i A', strtotime($order['order_date'])) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-[#5D4037]">
                                        <?php
                                        $status_classes = [
                                            'pending' => 'status-pending',
                                            'preparing' => 'status-preparing',
                                            'ready' => 'status-ready',
                                            'delivered' => 'status-delivered',
                                            'cancelled' => 'status-cancelled'
                                        ];
                                        $status_class = $status_classes[strtolower($order['status'])] ?? 'status-pending';
                                        ?>
                                        <span class="status-badge <?= $status_class ?>">
                                            <?= ucfirst($order['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-[#5D4037] text-right">
                                        $<?= number_format($order['total_amount'], 2) ?>
                                    </td>
                               
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="bg-[#F5F1E9] px-6 py-3 flex items-center justify-between border-t border-[#C4B19E]/20">
                    <div class="text-sm text-[#5D4037]">
                        Showing <span class="font-medium"><?= $offset + 1 ?></span> to <span class="font-medium"><?= min($offset + $limit, $total_orders) ?></span> of <span class="font-medium"><?= $total_orders ?></span> orders
                    </div>
                    <div class="flex space-x-2">
                        <?php if ($page > 1): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" 
                               class="px-3 py-1 bg-white border border-[#C4B19E] rounded text-[#5D4037] hover:bg-[#F5F1E9]">
                                Previous
                            </a>
                        <?php endif; ?>
                        
                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        if ($start_page > 1) {
                            echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => 1])) . '" class="px-3 py-1 bg-white border border-[#C4B19E] rounded text-[#5D4037] hover:bg-[#F5F1E9]">1</a>';
                            if ($start_page > 2) {
                                echo '<span class="px-3 py-1">...</span>';
                            }
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++) {
                            $active = $i == $page ? 'bg-[#5D4037] text-white' : 'bg-white text-[#5D4037] hover:bg-[#F5F1E9]';
                            echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => $i])) . '" class="px-3 py-1 border border-[#C4B19E] rounded ' . $active . '">' . $i . '</a>';
                        }
                        
                        if ($end_page < $total_pages) {
                            if ($end_page < $total_pages - 1) {
                                echo '<span class="px-3 py-1">...</span>';
                            }
                            echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => $total_pages])) . '" class="px-3 py-1 bg-white border border-[#C4B19E] rounded text-[#5D4037] hover:bg-[#F5F1E9]">' . $total_pages . '</a>';
                        }
                        ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" 
                               class="px-3 py-1 bg-white border border-[#C4B19E] rounded text-[#5D4037] hover:bg-[#F5F1E9]">
                                Next
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        // Mobile sidebar toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('hidden');
            document.getElementById('sidebar').classList.toggle('block');
        });

        // Auto-submit status filter when changed
        document.getElementById('status').addEventListener('change', function() {
            this.form.submit();
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('sidebarToggle');
            
            if (window.innerWidth < 768 && 
                !sidebar.contains(event.target) && 
                !toggleBtn.contains(event.target) &&
                sidebar.classList.contains('block')) {
                sidebar.classList.remove('block');
                sidebar.classList.add('hidden');
            }
        });
    </script>
</body>
</html>