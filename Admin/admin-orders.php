<?php
// admin-orders.php — Admin dashboard for viewing all customer orders
session_start();
require_once __DIR__ . '/../config.php';

// Check if admin is logged in
if (empty($_SESSION['admin_id'])) {
    header('Location: ../Login/login.php');
    exit;
}

// Get filter and pagination parameters
$filter = $_GET['status'] ?? 'all';
$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 15;
$offset = ($page - 1) * $per_page;

// Build query based on filter
$where_clause = '';
$search_term = '%' . $search . '%';

if ($filter === 'pending') {
    $where_clause = "WHERE o.status_order = 'pending'";
} elseif ($filter === 'confirmed') {
    $where_clause = "WHERE o.status_order = 'confirmed'";
} elseif ($filter === 'ongoing') {
    $where_clause = "WHERE o.status_order = 'ongoing'";
} elseif ($filter === 'completed') {
    $where_clause = "WHERE o.status_order = 'completed'";
}

// Add search condition
if (!empty($search)) {
    $search_condition = "(c.nama LIKE ? OR c.email LIKE ? OR f.nama LIKE ? OR o.id LIKE ?)";
    if (!empty($where_clause)) {
        $where_clause .= " AND " . $search_condition;
    } else {
        $where_clause = "WHERE " . $search_condition;
    }
}

// Get total count
$count_query = "SELECT COUNT(*) as total FROM customer_orders o 
                LEFT JOIN customer c ON o.customer_id = c.id 
                LEFT JOIN fleet f ON o.fleet_id = f.id " . $where_clause;

if (!empty($search)) {
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param("ssss", $search_term, $search_term, $search_term, $search_term);
    $count_stmt->execute();
} else {
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->execute();
}

$total_result = $count_stmt->get_result()->fetch_assoc();
$total_orders = $total_result['total'];
$total_pages = ceil($total_orders / $per_page);

// Get orders
$query = "SELECT 
    o.id, o.customer_id, o.fleet_id, o.tanggal_mulai, o.tanggal_selesai, 
    o.jumlah_hari, o.harga_per_hari, o.total_harga, 
    o.status_pembayaran, o.status_order, o.pickup_location, o.return_location,
    o.license_number, o.country, o.addons_selected, o.created_at,
    c.nama as customer_name, c.email as customer_email, c.no_hp,
    f.nama as car_name, f.tahun, f.kategori, f.gambar
FROM customer_orders o
LEFT JOIN customer c ON o.customer_id = c.id
LEFT JOIN fleet f ON o.fleet_id = f.id
" . $where_clause . "
ORDER BY o.created_at DESC
LIMIT ? OFFSET ?";

$stmt = $conn->prepare($query);

if (!empty($search)) {
    $stmt->bind_param("ssssii", $search_term, $search_term, $search_term, $search_term, $per_page, $offset);
} else {
    $stmt->bind_param("ii", $per_page, $offset);
}

$stmt->execute();
$orders_result = $stmt->get_result();
$orders = [];
while ($row = $orders_result->fetch_assoc()) {
    $orders[] = $row;
}

// Status stats
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status_order = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status_order = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
    SUM(CASE WHEN status_order = 'ongoing' THEN 1 ELSE 0 END) as ongoing,
    SUM(CASE WHEN status_order = 'completed' THEN 1 ELSE 0 END) as completed,
    SUM(total_harga) as revenue_total
FROM customer_orders";

$stats = $conn->query($stats_query)->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Dashboard — Porsche Luxe Drive Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&family=Oswald:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../stylecss.css">
    <style>
        .admin-container { display: grid; grid-template-columns: 200px 1fr; min-height: 100vh; background: #000; }
        .admin-sidebar { background: #050505; border-right: 1px solid #1c1c1c; padding: 20px; }
        .admin-main { padding: 40px; overflow-y: auto; }
        
        .sidebar-title { font-size: 0.7rem; color: #444; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 20px; font-weight: 700; }
        .sidebar-menu { display: flex; flex-direction: column; gap: 8px; }
        .sidebar-item { padding: 10px 14px; border-radius: 3px; text-decoration: none; font-size: 0.85rem; color: #666; transition: all 0.2s; }
        .sidebar-item:hover { background: #0a0a0a; color: #fff; }
        .sidebar-item.active { background: #ffb700; color: #000; font-weight: 700; }
        
        .dashboard-header { margin-bottom: 40px; }
        .dashboard-title { font-family: 'Oswald', sans-serif; font-size: 2rem; font-weight: 700; color: #fff; margin-bottom: 20px; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 40px; }
        .stat-card { background: #050505; border: 1px solid #1c1c1c; padding: 20px; }
        .stat-label { font-size: 0.7rem; color: #666; letter-spacing: 1px; text-transform: uppercase; }
        .stat-value { font-size: 2rem; font-weight: 700; color: #ffb700; margin-top: 8px; font-family: 'Oswald', sans-serif; }
        
        .filters-bar { display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-btn { padding: 8px 14px; border: 1px solid #1c1c1c; background: transparent; color: #666; cursor: pointer; font-size: 0.8rem; transition: all 0.2s; }
        .filter-btn:hover { border-color: #ffb700; color: #ffb700; }
        .filter-btn.active { background: #ffb700; color: #000; border-color: #ffb700; }
        
        .search-box { margin-bottom: 20px; }
        .search-box input { background: #050505; border: 1px solid #1c1c1c; color: #fff; padding: 10px 14px; width: 100%; max-width: 300px; font-size: 0.9rem; }
        .search-box input:focus { outline: none; border-color: #ffb700; }
        
        .orders-table { width: 100%; background: #050505; border: 1px solid #1c1c1c; }
        .orders-table thead { background: #0a0a0a; }
        .orders-table th { padding: 14px; text-align: left; font-size: 0.75rem; color: #666; letter-spacing: 1px; text-transform: uppercase; font-weight: 700; border-bottom: 1px solid #1c1c1c; }
        .orders-table td { padding: 14px; border-bottom: 1px solid #0a0a0a; font-size: 0.85rem; color: #aaa; }
        .orders-table tr:hover { background: #0a0a0a; }
        
        .order-id { color: #ffb700; font-weight: 700; font-family: 'Courier New', monospace; }
        .status-badge { display: inline-block; padding: 4px 8px; border-radius: 3px; font-size: 0.7rem; font-weight: 700; letter-spacing: 0.5px; }
        .status-pending { background: #1a1000; color: #ffb700; }
        .status-confirmed { background: #001a0a; color: #4caf50; }
        .status-ongoing { background: #1a0a1a; color: #bb86fc; }
        .status-completed { background: #0a1a1a; color: #0dd5ff; }
        
        .action-btn { padding: 6px 10px; background: transparent; border: 1px solid #1c1c1c; color: #666; cursor: pointer; font-size: 0.75rem; transition: all 0.2s; }
        .action-btn:hover { border-color: #ffb700; color: #ffb700; }
        
        .empty-state { text-align: center; padding: 60px 20px; color: #666; }
        .empty-state-icon { font-size: 3rem; margin-bottom: 20px; opacity: 0.3; }
        
        @media (max-width: 1024px) {
            .admin-container { grid-template-columns: 1fr; }
            .admin-sidebar { display: none; }
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
    <link rel="stylesheet" href="../responsive.css">
</head>
<body>
    <div class="admin-container">
        <!-- SIDEBAR -->
        <div class="admin-sidebar">
            <div class="sidebar-title">Admin Menu</div>
            <div class="sidebar-menu">
                <a href="admin-fleet.php" class="sidebar-item">Fleet Management</a>
                <a href="admin-orders.php" class="sidebar-item active">Orders</a>
                <a href="../Login/logout.php" class="sidebar-item">Logout</a>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="admin-main">
            <div class="dashboard-header">
                <h1 class="dashboard-title">CUSTOMER ORDERS</h1>
            </div>

            <!-- STATS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Orders</div>
                    <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Pending</div>
                    <div class="stat-value"><?php echo (int)$stats['pending']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Revenue</div>
                    <div class="stat-value">IDR <?php echo number_format($stats['revenue_total'] / 1000000, 0); ?>M</div>
                </div>
            </div>

            <!-- FILTERS -->
            <div class="filters-bar">
                <a href="?status=all" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">All Orders</a>
                <a href="?status=pending" class="filter-btn <?php echo $filter === 'pending' ? 'active' : ''; ?>">Pending</a>
                <a href="?status=confirmed" class="filter-btn <?php echo $filter === 'confirmed' ? 'active' : ''; ?>">Confirmed</a>
                <a href="?status=ongoing" class="filter-btn <?php echo $filter === 'ongoing' ? 'active' : ''; ?>">Ongoing</a>
                <a href="?status=completed" class="filter-btn <?php echo $filter === 'completed' ? 'active' : ''; ?>">Completed</a>
            </div>

            <!-- SEARCH -->
            <div class="search-box">
                <form method="GET" style="display: flex; gap: 10px;">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($filter); ?>">
                    <input type="text" name="q" placeholder="Search by customer, email, or car..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="filter-btn" style="padding: 8px 20px;">Search</button>
                </form>
            </div>

            <!-- ORDERS TABLE -->
            <?php if (empty($orders)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <p>No orders found.</p>
            </div>
            <?php else: ?>
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Vehicle</th>
                        <th>Pick-up Date</th>
                        <th>Return Date</th>
                        <th>Duration</th>
                        <th>Total Price</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): 
                        $pickup = new DateTime($order['tanggal_mulai']);
                        $return = new DateTime($order['tanggal_selesai']);
                    ?>
                    <tr>
                        <td class="order-id">#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                        <td>
                            <div style="font-weight: 600; color: #fff;"><?php echo htmlspecialchars($order['customer_name']); ?></div>
                            <div style="font-size: 0.75rem; color: #555;"><?php echo htmlspecialchars($order['customer_email']); ?></div>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: #fff;"><?php echo htmlspecialchars($order['car_name']); ?></div>
                            <div style="font-size: 0.75rem; color: #555;"><?php echo $order['tahun']; ?></div>
                        </td>
                        <td><?php echo $pickup->format('d M Y, H:i'); ?></td>
                        <td><?php echo $return->format('d M Y, H:i'); ?></td>
                        <td><?php echo $order['jumlah_hari']; ?> days</td>
                        <td>IDR <?php echo number_format($order['total_harga'] / 1000000, 1); ?>M</td>
                        <td>
                            <span class="status-badge status-<?php echo $order['status_order']; ?>">
                                <?php echo strtoupper($order['status_order']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower($order['status_pembayaran']); ?>">
                                <?php echo ucfirst($order['status_pembayaran']); ?>
                            </span>
                        </td>
                        <td>
                            <a href="../Booking/order-detail.php?id=<?php echo $order['id']; ?>" class="action-btn">View Details</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- PAGINATION -->
            <?php if ($total_pages > 1): ?>
            <div style="margin-top: 30px; text-align: center;">
                <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                    <?php if ($p === $page): ?>
                        <span style="padding: 8px 12px; background: #ffb700; color: #000; margin: 0 4px; display: inline-block; border-radius: 3px;">
                            <?php echo $p; ?>
                        </span>
                    <?php else: ?>
                        <a href="?status=<?php echo $filter; ?>&q=<?php echo urlencode($search); ?>&page=<?php echo $p; ?>" 
                           style="padding: 8px 12px; border: 1px solid #1c1c1c; color: #666; margin: 0 4px; display: inline-block; text-decoration: none; transition: all 0.2s;">
                            <?php echo $p; ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
