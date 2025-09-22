<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: admin_dashboard.php');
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
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

// Base query
$query = "
    SELECT o.order_id, o.order_date, o.status, o.total_amount, 
           u.name as customer_name, u.email as customer_email,
           COUNT(oi.item_id) as item_count
    FROM orders o
    JOIN users u ON o.user_id = u.id
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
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

if (!empty($date_filter)) {
    $conditions[] = "DATE(o.order_date) = ?";
    $params[] = $date_filter;
    $types .= 's';
}

if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

// Group by for item count
$query .= " GROUP BY o.order_id";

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
    <title>Order Management | CoRe Coffee Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            color: #333;
        }

        .admin-header {
            background: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .admin-header .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .admin-header .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .admin-container {
            max-width: 1200px;
            margin: 20px auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        h1 {
            font-family: 'Playfair Display', serif;
            color: #5D4037;
            margin-top: 0;
        }

        .filter-section {
            background: #F5F1E9;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .filter-group {
            margin-bottom: 15px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #5D4037;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #C4B19E;
            border-radius: 4px;
            background: white;
        }

        .filter-actions {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #5D4037;
            color: white;
            border: none;
        }

        .btn-primary:hover {
            background: #3E2723;
        }

        .btn-secondary {
            background: #C4B19E;
            color: white;
            border: none;
        }

        .btn-secondary:hover {
            background: #8B7259;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th {
            background: #F5F1E9;
            color: #5D4037;
            text-align: left;
            padding: 12px 15px;
            font-weight: 600;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid #F5F1E9;
        }

        tr:hover {
            background-color: #F5F1E9;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 500;
        }

        .status-pending {
            background-color: #FEF3C7;
            color: #92400E;
        }

        .status-preparing {
            background-color: #DBEAFE;
            color: #1E40AF;
        }

        .status-ready {
            background-color: #D1FAE5;
            color: #065F46;
        }

        .status-delivered {
            background-color: #E9D5FF;
            color: #6B21A8;
        }

        .status-cancelled {
            background-color: #FEE2E2;
            color: #991B1B;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .action-btn {
            padding: 5px 10px;
            border-radius: 4px;
            color: white;
            text-decoration: none;
            font-size: 0.9em;
        }

        .action-btn-edit {
            background: #5D4037;
        }

        .action-btn-edit:hover {
            background: #3E2723;
        }

        .action-btn-track {
            background: #8B7259;
        }

        .action-btn-track:hover {
            background: #5D4037;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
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

        .empty-state {
            text-align: center;
            padding: 40px 0;
        }

        .empty-state i {
            font-size: 3em;
            color: #C4B19E;
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .admin-container {
                padding: 15px;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <h1>Order Management</h1>
        <div class="user-info">
            <span><?= htmlspecialchars($adminName) ?></span>
            <img src="<?= htmlspecialchars($avatar) ?>" class="user-avatar" alt="Admin Avatar">
        </div>
    </div>

    <div class="admin-container">
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="admin_orders.php">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label for="search">Search Orders</label>
                        <input type="text" id="search" name="search" value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Order ID, Customer Name or Email">
                    </div>
                    
                    <div class="filter-group">
                        <label for="status">Order Status</label>
                        <select id="status" name="status">
                            <option value="all" <?= $status_filter === 'all' || empty($status_filter) ? 'selected' : '' ?>>All Statuses</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="preparing" <?= $status_filter === 'preparing' ? 'selected' : '' ?>>Preparing</option>
                            <option value="ready" <?= $status_filter === 'ready' ? 'selected' : '' ?>>Ready</option>
                            <option value="delivered" <?= $status_filter === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="date">Order Date</label>
                        <input type="date" id="date" name="date" value="<?= htmlspecialchars($date_filter) ?>">
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <a href="admin_orders.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Orders Table -->
        <?php if (!empty($orders)): ?>
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Items</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?= $order['order_id'] ?></td>
                        <td>
                            <div><?= htmlspecialchars($order['customer_name']) ?></div>
                            <div style="font-size: 0.8em; color: #8B7259;"><?= htmlspecialchars($order['customer_email']) ?></div>
                        </td>
                        <td><?= date('M j, g:i a', strtotime($order['order_date'])) ?></td>
                        <td><?= $order['item_count'] ?></td>
                        <td>
                            <span class="status-badge status-<?= strtolower($order['status']) ?>">
                                <?= ucfirst($order['status']) ?>
                            </span>
                        </td>
                        <td>$<?= number_format($order['total_amount'], 2) ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="admin_order_control.php?order_id=<?= $order['order_id'] ?>" 
                                   class="action-btn action-btn-edit"
                                   title="Manage Order">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="order_tracking_admin.php?order_id=<?= $order['order_id'] ?>" 
                                   class="action-btn action-btn-track"
                                   title="Track Order">
                                    <i class="fas fa-truck"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-clipboard-list"></i>
            <h3>No orders found</h3>
            <p>Try adjusting your search filters</p>
        </div>
        <?php endif; ?>
        
        <!-- Quick Links -->
        <div style="margin-top: 30px;">
            <a href="admin_dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <script>
        // Auto-submit when status changes
        document.getElementById('status').addEventListener('change', function() {
            if (this.value !== 'all') {
                this.form.submit();
            }
        });
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Escape key returns to dashboard
            if (e.key === 'Escape') {
                window.location.href = 'admin_dashboard.php';
            }
            // Focus search on Ctrl+F
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.getElementById('search').focus();
            }
        });

        // Auto-refresh delivery status every 30 seconds
setInterval(() => {
    if (document.querySelector('.delivery-assignment')) {
        fetch(`get_delivery_status.php?order_id=<?= $order_id ?>`)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'delivered') {
                    window.location.reload();
                }
            });
    }
}, 30000);
    </script>
</body>
</html>