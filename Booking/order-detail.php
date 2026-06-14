<?php
// order-detail.php — Detailed view and management of a single order
session_start();
require_once __DIR__ . '/../config.php';

// Check if admin is logged in
if (empty($_SESSION['admin_id'])) {
    header('Location: ../Login/login.php');
    exit;
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$order_id) {
    header('Location: ../Admin/admin-orders.php');
    exit;
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'update_status') {
        $new_status = $_POST['status'] ?? '';
        $payment_status = $_POST['payment_status'] ?? '';
        
        $valid_statuses = ['pending', 'confirmed', 'ongoing', 'completed', 'cancelled'];
        $valid_payments = ['pending', 'paid', 'failed', 'refunded'];
        
        if (in_array($new_status, $valid_statuses) && in_array($payment_status, $valid_payments)) {
            $stmt = $conn->prepare("UPDATE customer_orders SET status_order = ?, status_pembayaran = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("ssi", $new_status, $payment_status, $order_id);
            
            if ($stmt->execute()) {
                $success_msg = "Order status updated successfully!";
            } else {
                $error_msg = "Failed to update order status.";
            }
        }
    }
}

// Get order details
$stmt = $conn->prepare("SELECT 
    o.*, 
    f.nama as car_name, f.tahun, f.gambar, f.kategori, f.mesin, f.tenaga,
    c.nama as customer_name, c.email as customer_email, c.no_hp
FROM customer_orders o
LEFT JOIN fleet f ON o.fleet_id = f.id
LEFT JOIN customer c ON o.customer_id = c.id
WHERE o.id = ?");

$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: ../Admin/admin-orders.php');
    exit;
}

$order = $result->fetch_assoc();
$pickup = new DateTime($order['tanggal_mulai']);
$return = new DateTime($order['tanggal_selesai']);
$addons = $order['addons_selected'] ? json_decode($order['addons_selected'], true) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?> — Admin</title>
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
        
        .detail-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .detail-title { font-family: 'Oswald', sans-serif; font-size: 1.8rem; font-weight: 700; color: #fff; }
        .back-link { color: #666; text-decoration: none; transition: all 0.2s; }
        .back-link:hover { color: #ffb700; }
        
        .detail-grid { display: grid; grid-template-columns: 1fr 350px; gap: 30px; }
        
        .detail-section { background: #050505; border: 1px solid #1c1c1c; padding: 30px; margin-bottom: 20px; }
        .section-title { font-family: 'Oswald', sans-serif; font-size: 1.1rem; font-weight: 700; color: #ffb700; margin-bottom: 20px; letter-spacing: 1px; text-transform: uppercase; }
        
        .info-row { display: grid; grid-template-columns: 150px 1fr; gap: 20px; padding: 12px 0; border-bottom: 1px solid #0a0a0a; }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: #666; font-size: 0.85rem; font-weight: 600; }
        .info-value { color: #fff; font-size: 0.9rem; }
        .info-value.gold { color: #ffb700; font-weight: 700; }
        
        .car-preview { width: 100%; aspect-ratio: 5/6; object-fit: cover; margin-bottom: 20px; }
        .status-badge { display: inline-block; padding: 6px 12px; border-radius: 3px; font-size: 0.8rem; font-weight: 700; }
        .status-pending { background: #1a1000; color: #ffb700; }
        .status-confirmed { background: #001a0a; color: #4caf50; }
        .status-ongoing { background: #1a0a1a; color: #bb86fc; }
        .status-completed { background: #0a1a1a; color: #0dd5ff; }
        
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.8rem; color: #666; margin-bottom: 6px; font-weight: 600; }
        .form-group select { width: 100%; background: #080808; border: 1px solid #1c1c1c; color: #fff; padding: 10px 12px; font-size: 0.9rem; }
        .form-group select:focus { outline: none; border-color: #ffb700; }
        
        .btn-update { background: #ffb700; color: #000; border: none; padding: 12px 20px; font-weight: 700; letter-spacing: 1px; cursor: pointer; width: 100%; }
        .btn-update:hover { background: #e6a500; }
        
        .alert { padding: 14px; margin-bottom: 20px; border-radius: 3px; }
        .alert.success { background: #001a0a; border: 1px solid #003300; color: #4caf50; }
        .alert.error { background: #1a0000; border: 1px solid #3e0000; color: #ff6b6b; }
        
        .sidebar-box { background: #050505; border: 1px solid #1c1c1c; padding: 20px; margin-bottom: 20px; }
        .sidebar-box-title { font-size: 0.8rem; color: #666; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 12px; }
        
        @media (max-width: 1024px) {
            .admin-container { grid-template-columns: 1fr; }
            .admin-sidebar { display: none; }
            .detail-grid { grid-template-columns: 1fr; }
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
                <a href="../Admin/admin-fleet.php" class="sidebar-item">Fleet Management</a>
                <a href="../Admin/admin-orders.php" class="sidebar-item active">Orders</a>
                <a href="../Login/logout.php" class="sidebar-item">Logout</a>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="admin-main">
            <div class="detail-header">
                <h1 class="detail-title">ORDER #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></h1>
                <a href="../Admin/admin-orders.php" class="back-link">← Back to Orders</a>
            </div>

            <?php if (isset($success_msg)): ?>
                <div class="alert success">✓ <?php echo $success_msg; ?></div>
            <?php endif; ?>
            <?php if (isset($error_msg)): ?>
                <div class="alert error">✕ <?php echo $error_msg; ?></div>
            <?php endif; ?>

            <div class="detail-grid">
                <div>
                    <!-- CUSTOMER INFORMATION -->
                    <div class="detail-section">
                        <h3 class="section-title">Customer Information</h3>
                        <div class="info-row">
                            <span class="info-label">Name</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Email</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['customer_email']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Phone</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['no_hp']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">License #</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['license_number']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Country</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['country']); ?></span>
                        </div>
                    </div>

                    <!-- BOOKING DETAILS -->
                    <div class="detail-section">
                        <h3 class="section-title">Booking Details</h3>
                        <div class="info-row">
                            <span class="info-label">Vehicle</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['car_name']); ?> (<?php echo $order['tahun']; ?>)</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Category</span>
                            <span class="info-value" style="text-transform: uppercase;"><?php echo $order['kategori']; ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Pick-up</span>
                            <span class="info-value">
                                <?php echo $pickup->format('d M Y, H:i'); ?><br>
                                <small style="color: #666;"><?php echo htmlspecialchars(ucfirst($order['pickup_location'])); ?></small>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Return</span>
                            <span class="info-value">
                                <?php echo $return->format('d M Y, H:i'); ?><br>
                                <small style="color: #666;"><?php echo htmlspecialchars(ucfirst($order['return_location'])); ?></small>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Duration</span>
                            <span class="info-value"><?php echo $order['jumlah_hari']; ?> day<?php echo $order['jumlah_hari'] !== 1 ? 's' : ''; ?></span>
                        </div>
                    </div>

                    <!-- PRICING -->
                    <div class="detail-section">
                        <h3 class="section-title">Pricing Breakdown</h3>
                        <div class="info-row">
                            <span class="info-label">Daily Rate</span>
                            <span class="info-value">IDR <?php echo number_format($order['harga_per_hari'] / 1000000, 1); ?>M</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Days</span>
                            <span class="info-value">×<?php echo $order['jumlah_hari']; ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Base Price</span>
                            <span class="info-value">IDR <?php echo number_format(($order['harga_per_hari'] * $order['jumlah_hari']) / 1000000, 1); ?>M</span>
                        </div>
                        <?php if (!empty($addons)): ?>
                            <div class="info-row">
                                <span class="info-label">Add-ons</span>
                                <span class="info-value">
                                    <?php foreach ($addons as $addon): ?>
                                        <div><?php echo ucfirst(str_replace('_', ' ', $addon)); ?></div>
                                    <?php endforeach; ?>
                                </span>
                            </div>
                        <?php endif; ?>
                        <div class="info-row" style="border-top: 1px solid #1c1c1c; padding-top: 12px; margin-top: 12px;">
                            <span class="info-label" style="font-weight: 800;">TOTAL</span>
                            <span class="info-value gold">IDR <?php echo number_format($order['total_harga'] / 1000000, 1); ?>M</span>
                        </div>
                    </div>

                    <!-- CREATED INFO -->
                    <div class="detail-section">
                        <div class="info-row">
                            <span class="info-label">Ordered On</span>
                            <span class="info-value"><?php echo (new DateTime($order['created_at']))->format('d M Y, H:i'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- SIDEBAR: MANAGEMENT -->
                <div>
                    <!-- STATUS UPDATE FORM -->
                    <form method="POST" class="sidebar-box">
                        <div class="sidebar-box-title">ORDER MANAGEMENT</div>
                        
                        <div class="form-group">
                            <label>Order Status</label>
                            <select name="status" required>
                                <option value="pending" <?php echo $order['status_order'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="confirmed" <?php echo $order['status_order'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="ongoing" <?php echo $order['status_order'] === 'ongoing' ? 'selected' : ''; ?>>Ongoing</option>
                                <option value="completed" <?php echo $order['status_order'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $order['status_order'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Payment Status</label>
                            <select name="payment_status" required>
                                <option value="pending" <?php echo $order['status_pembayaran'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="paid" <?php echo $order['status_pembayaran'] === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                <option value="failed" <?php echo $order['status_pembayaran'] === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                <option value="refunded" <?php echo $order['status_pembayaran'] === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                            </select>
                        </div>

                        <input type="hidden" name="action" value="update_status">
                        <button type="submit" class="btn-update">UPDATE ORDER</button>
                    </form>

                    <!-- CURRENT STATUS -->
                    <div class="sidebar-box">
                        <div class="sidebar-box-title">CURRENT STATUS</div>
                        <div style="margin-bottom: 8px;">
                            <span class="status-badge status-<?php echo $order['status_order']; ?>">
                                <?php echo strtoupper($order['status_order']); ?>
                            </span>
                        </div>
                        <div>
                            <span class="status-badge status-<?php echo strtolower($order['status_pembayaran']); ?>">
                                <?php echo 'Payment: ' . ucfirst($order['status_pembayaran']); ?>
                            </span>
                        </div>
                    </div>

                    <!-- VEHICLE INFO -->
                    <div class="sidebar-box">
                        <div class="sidebar-box-title">VEHICLE</div>
                        <?php if (!empty($order['gambar']) && app_file_exists($order['gambar'])): ?>
                            <img src="<?php echo htmlspecialchars(app_asset($order['gambar'])); ?>" alt="Car" class="car-preview">
                        <?php else: ?>
                            <div style="width: 100%; aspect-ratio: 5/6; background: #080808; border: 1px solid #1c1c1c; display: flex; align-items: center; justify-content: center; color: #333; font-size: 0.7rem;">IMAGE COMING SOON</div>
                        <?php endif; ?>
                        <div style="font-size: 0.85rem; color: #aaa; line-height: 1.5;">
                            <strong><?php echo htmlspecialchars($order['car_name']); ?></strong><br>
                            <?php echo $order['tahun']; ?><br>
                            <?php echo htmlspecialchars($order['mesin']); ?><br>
                            <?php echo htmlspecialchars($order['tenaga']); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
