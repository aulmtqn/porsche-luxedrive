<?php
// booking-confirmation.php — Show booking confirmation
session_start();
require_once __DIR__ . '/../config.php';

if (empty($_SESSION['customer_id'])) {
    header('Location: ../Login/login.php');
    exit;
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : null;

if (!$order_id) {
    header('Location: ../Fleet/fleet.php');
    exit;
}

// Get order details
$stmt = $conn->prepare("SELECT 
    o.*, 
    f.nama as car_name, f.tahun, f.gambar, f.kategori,
    c.nama as customer_name, c.email
FROM customer_orders o
LEFT JOIN fleet f ON o.fleet_id = f.id
LEFT JOIN customer c ON o.customer_id = c.id
WHERE o.id = ? AND o.customer_id = ?");

$stmt->bind_param("ii", $order_id, $_SESSION['customer_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: ../Fleet/fleet.php');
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
    <title>Booking Confirmed — Porsche Luxe Drive</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&family=Oswald:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../stylecss.css">
    <style>
        .confirmation-container {
            background: #000;
            min-height: 100vh;
            padding: 60px 5%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .confirmation-box {
            background: #050505;
            border: 1px solid #1c1c1c;
            max-width: 600px;
            width: 100%;
            padding: 50px;
            text-align: center;
        }

        .confirmation-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #ffb700;
        }

        .confirmation-title {
            font-family: 'Oswald', sans-serif;
            font-size: 2rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 12px;
            letter-spacing: 1px;
        }

        .confirmation-subtitle {
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 40px;
        }

        .confirmation-details {
            background: #080808;
            border: 1px solid #1c1c1c;
            padding: 30px;
            margin-bottom: 30px;
            text-align: left;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #111;
            font-size: 0.9rem;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: #666;
        }

        .detail-value {
            color: #fff;
            font-weight: 600;
        }

        .detail-value.gold {
            color: #ffb700;
        }

        .order-id {
            background: #0a0a0a;
            border: 1px solid #1a1a1a;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 3px;
        }

        .order-id-label {
            font-size: 0.75rem;
            color: #666;
            letter-spacing: 1px;
        }

        .order-id-value {
            font-size: 1.4rem;
            color: #ffb700;
            font-family: 'Courier New', monospace;
            font-weight: 700;
            margin-top: 6px;
        }

        .action-buttons {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 14px 20px;
            font-size: 0.85rem;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-block;
        }

        .btn-primary {
            background: #ffb700;
            color: #000;
        }

        .btn-primary:hover {
            background: #e6a500;
        }

        .btn-secondary {
            background: transparent;
            color: #ffb700;
            border: 1px solid #ffb700;
        }

        .btn-secondary:hover {
            background: #ffb700;
            color: #000;
        }

        .next-steps {
            background: #0a0a0a;
            border: 1px solid #1c1c1c;
            padding: 20px;
            margin-top: 30px;
            text-align: left;
            font-size: 0.85rem;
            color: #aaa;
            line-height: 1.6;
        }

        .next-steps h4 {
            color: #ffb700;
            margin-bottom: 12px;
            font-size: 0.9rem;
        }

        .next-steps ol {
            margin: 0;
            padding-left: 20px;
        }

        .next-steps li {
            margin-bottom: 8px;
        }
    </style>
    <link rel="stylesheet" href="../responsive.css">
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <?php render_mobile_menu('bookings'); ?>
        <div class="logo-container">
            <a href="../index.php">
                <img src="../assets/webLogo.png" alt="Logo" class="logo-img">
            </a>
        </div>
        <div class="nav-menu">
            <a href="../index.php" class="nav-item">HOME</a>
            <a href="../Fleet/fleet.php" class="nav-item">FLEET</a>
            <a href="../profile.php" class="nav-item">
                <span style="display:inline-flex;align-items:center;gap:7px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <?php echo htmlspecialchars(strtoupper($_SESSION['customer_nama'] ?? 'MY PROFILE')); ?>
                </span>
            </a>
            <a href="../Login/logout.php" class="nav-item">LOGOUT</a>
        </div>
    </nav>

    <div class="confirmation-container">
        <div class="confirmation-box">
            <div class="confirmation-icon">✓</div>
            <h1 class="confirmation-title">BOOKING CONFIRMED</h1>
            <p class="confirmation-subtitle">Your reservation has been successfully created. We'll contact you shortly with payment details.</p>

            <div class="order-id">
                <div class="order-id-label">ORDER ID</div>
                <div class="order-id-value">#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></div>
            </div>

            <div class="confirmation-details">
                <div class="detail-row">
                    <span class="detail-label">Vehicle</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['car_name']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Pick-up Date</span>
                    <span class="detail-value"><?php echo $pickup->format('d M Y, H:i'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Return Date</span>
                    <span class="detail-value"><?php echo $return->format('d M Y, H:i'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Duration</span>
                    <span class="detail-value"><?php echo $order['jumlah_hari']; ?> day<?php echo $order['jumlah_hari'] !== 1 ? 's' : ''; ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Pick-up Location</span>
                    <span class="detail-value"><?php echo htmlspecialchars(ucfirst($order['pickup_location'])); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Base Price</span>
                    <span class="detail-value">IDR <?php echo number_format($order['harga_per_hari'] * $order['jumlah_hari'] / 1000000, 1); ?>M</span>
                </div>
                <?php if (!empty($addons)): ?>
                    <div class="detail-row">
                        <span class="detail-label">Add-ons</span>
                        <span class="detail-value"><?php echo implode(', ', array_map(function($a) { return ucfirst(str_replace('_', ' ', $a)); }, $addons)); ?></span>
                    </div>
                <?php endif; ?>
                <div class="detail-row" style="border-top: 1px solid #1a1a1a; margin-top: 12px; padding-top: 12px;">
                    <span class="detail-label" style="font-weight: 700;">Total Amount</span>
                    <span class="detail-value gold">IDR <?php echo number_format($order['total_harga'] / 1000000, 1); ?>M</span>
                </div>
            </div>

            <div class="next-steps">
                <h4>WHAT'S NEXT?</h4>
                <ol>
                    <li>We'll send you a confirmation email with booking details</li>
                    <li>Complete payment to secure your reservation</li>
                    <li>Receive your vehicle at the selected pick-up location</li>
                    <li>Enjoy your drive with Porsche Luxe Drive!</li>
                </ol>
            </div>

            <div class="action-buttons">
                <a href="../Fleet/fleet.php" class="btn btn-secondary">← BACK TO FLEET</a>
                <a href="../profile.php" class="btn btn-primary">VIEW BOOKINGS →</a>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../footer.php'; ?>
</body>
</html>