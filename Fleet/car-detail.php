<?php
session_start();
require_once __DIR__ . '/../config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { header("Location: fleet.php"); exit; }

$stmt = $conn->prepare("SELECT * FROM fleet WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$car = $stmt->get_result()->fetch_assoc();
if (!$car) { header("Location: fleet.php"); exit; }

// Ambil foto detail dari DB
$ph_stmt = $conn->prepare("SELECT * FROM fleet_photos WHERE fleet_id = ? ORDER BY urutan ASC");
$ph_stmt->bind_param("i", $id);
$ph_stmt->execute();
$detail_photos = $ph_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$kategori_label = ['sportscar'=>'SPORTS CAR','suv'=>'SUV','electric'=>'ELECTRIC','classic'=>'CLASSIC'];
$status_map = [
    'available'   => ['label'=>'Available',   'color'=>'#4caf50'],
    'booked'      => ['label'=>'On Booking',  'color'=>'#ff6b6b'],
    'maintenance' => ['label'=>'Maintenance', 'color'=>'#ffb700'],
];
$st  = $status_map[$car['status']] ?? $status_map['available'];
$kat = $kategori_label[$car['kategori']] ?? strtoupper($car['kategori']);
$tag_color = match($car['kategori']) {
    'electric' => ['border'=>'#00b4ff44','color'=>'#00b4ff'],
    'classic'  => ['border'=>'#c8a83044','color'=>'#c8a830'],
    default    => ['border'=>'#ffb70044','color'=>'#ffb700'],
};
$has_img = !empty($car['gambar']) && app_file_exists($car['gambar']);

$drive = match($car['kategori']) { 'electric'=>'AWD', 'suv'=>'AWD', default=>'RWD' };
$fuel  = ($car['kategori'] === 'electric') ? 'Electric' : 'Petrol';
$transmission = ($car['kategori'] === 'electric') ? '1-Speed Auto' : '7-Speed PDK';
$top_speed = $torque = $weight = $fuel_tank = '—';

$overrides = [
    '911 Carrera S'    =>['trans'=>'8-Speed PDK','drive'=>'RWD','top'=>'308 km/h','torque'=>'530 Nm','weight'=>'1,450 kg','tank'=>'64L'],
    '911 GT3 RS'       =>['trans'=>'7-Speed PDK','drive'=>'RWD','top'=>'296 km/h','torque'=>'465 Nm','weight'=>'1,450 kg','tank'=>'64L'],
    'Taycan Turbo S'   =>['trans'=>'2-Speed Auto','drive'=>'AWD','top'=>'260 km/h','torque'=>'1,050 Nm','weight'=>'2,295 kg','tank'=>'—'],
    'Cayenne Turbo GT' =>['trans'=>'8-Speed Tiptronic','drive'=>'AWD','top'=>'300 km/h','torque'=>'850 Nm','weight'=>'2,155 kg','tank'=>'90L'],
    '718 Cayman GT4'   =>['trans'=>'6-Speed Manual','drive'=>'RWD','top'=>'304 km/h','torque'=>'420 Nm','weight'=>'1,415 kg','tank'=>'54L'],
    '964 Carrera RS'   =>['trans'=>'5-Speed Manual','drive'=>'RWD','top'=>'262 km/h','torque'=>'325 Nm','weight'=>'1,220 kg','tank'=>'77L'],
    'Panamera Turbo S' =>['trans'=>'8-Speed PDK','drive'=>'AWD','top'=>'315 km/h','torque'=>'870 Nm','weight'=>'2,090 kg','tank'=>'75L'],
    'Macan Turbo Electric'=>['trans'=>'1-Speed Auto','drive'=>'AWD','top'=>'260 km/h','torque'=>'1,130 Nm','weight'=>'2,195 kg','tank'=>'—'],
    '911 Targa 4S'     =>['trans'=>'8-Speed PDK','drive'=>'AWD','top'=>'308 km/h','torque'=>'530 Nm','weight'=>'1,545 kg','tank'=>'64L'],
    '356 Speedster'    =>['trans'=>'4-Speed Manual','drive'=>'RWD','top'=>'160 km/h','torque'=>'100 Nm','weight'=>'720 kg','tank'=>'52L'],
    '911 GT2 RS'       =>['trans'=>'7-Speed PDK','drive'=>'RWD','top'=>'340 km/h','torque'=>'750 Nm','weight'=>'1,470 kg','tank'=>'64L'],
    'Taycan Cross Turismo'=>['trans'=>'2-Speed Auto','drive'=>'AWD','top'=>'250 km/h','torque'=>'710 Nm','weight'=>'2,295 kg','tank'=>'—'],
];
foreach ($overrides as $key => $vals) {
    if (str_contains($car['nama'], $key)) {
        $transmission=$vals['trans']; $drive=$vals['drive'];
        $top_speed=$vals['top']; $torque=$vals['torque'];
        $weight=$vals['weight']; $fuel_tank=$vals['tank'];
        break;
    }
}
$features_map = [
    'sportscar'=>['Sport Chrono Package','PCCB Ceramic Brakes','Active Aerodynamics','Track-tuned Suspension','Launch Control','Rear-Wheel Steering'],
    'suv'      =>['Air Suspension','Off-road Mode','Panoramic Sunroof','Adaptive Cruise Control','360° Camera','Massage Seats'],
    'electric' =>['800V Fast Charging','Regenerative Braking','Over-the-air Updates','Digital Cockpit','Heat Pump','Porsche Active Ride'],
    'classic'  =>['Original Chassis','Air-cooled Engine','Period-correct Interior','Numbers Matching','Heritage Certificate','Concours Condition'],
];
$features = $features_map[$car['kategori']] ?? $features_map['sportscar'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($car['nama']); ?> — Porsche Luxe Drive</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&family=Oswald:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../stylecss.css">
    <style>
    /* ====== 2-column layout: center (wide) + right (sidebar) ====== */
    .detail-wrap {
        display: grid;
        grid-template-columns: 1fr 320px;
        gap: 0;
        align-items: start;
        max-width: 1300px;
        margin: 0 auto;
        padding: 0 5% 60px;
    }
    .left-panel  { display: none !important; }  
    .center-panel { padding-right: 32px; }
    .right-panel  { padding-top: 24px; }

    /* ── Car info block in right panel ── */
    .right-car-info {
        padding-bottom: 24px;
        border-bottom: 1px solid #151515;
        margin-bottom: 20px;
    }
    .right-car-info .car-title {
        font-family: 'Oswald', sans-serif;
        font-size: 1.7rem;
        font-weight: 700;
        font-style: italic;
        color: #fff;
        letter-spacing: 0.5px;
        line-height: 1.1;
        margin: 4px 0 8px;
    }
    .right-car-info .car-desc {
        font-size: 0.72rem;
        color: #666;
        line-height: 1.7;
        margin: 10px 0 16px;
    }
    .right-car-info .quick-specs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0;
        border: 1px solid #151515;
        margin-bottom: 16px;
    }
    .right-car-info .qs-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        border-right: 1px solid #111;
        border-bottom: 1px solid #111;
    }
    .right-car-info .qs-item:nth-child(2n) { border-right: none; }
    .right-car-info .qs-item:nth-child(3),
    .right-car-info .qs-item:nth-child(4) { border-bottom: none; }
    .right-car-info .qs-icon { color: #ffb700; flex-shrink: 0; }
    .right-car-info .qs-val {
        display: block;
        font-size: 0.75rem;
        font-weight: 800;
        color: #fff;
        letter-spacing: 0.5px;
    }
    .right-car-info .qs-label {
        display: block;
        font-size: 0.56rem;
        color: #444;
        letter-spacing: 1.5px;
        margin-top: 2px;
    }
    .right-car-info .price-section { margin-top: 4px; }
    .right-car-info .price-from-label {
        font-size: 0.6rem;
        color: #444;
        letter-spacing: 2px;
        display: block;
        margin-bottom: 4px;
    }
    .right-car-info .price-big {
        font-family: 'Oswald', sans-serif;
        font-size: 1.6rem;
        font-weight: 700;
        color: #ffb700;
        letter-spacing: 0.5px;
    }
    .right-car-info .price-big span {
        font-size: 0.75rem;
        color: #555;
        font-family: 'Montserrat', sans-serif;
        font-weight: 400;
    }

    /* = Horizontal thumb strip below main image = */
    .thumb-strip-bottom {
        display: flex;
        flex-direction: row;
        gap: 8px;
        overflow-x: auto;
        padding: 10px 0 4px;
        scrollbar-width: thin;
        scrollbar-color: #222 transparent;
    }
    .thumb-strip-bottom::-webkit-scrollbar { height: 4px; }
    .thumb-strip-bottom::-webkit-scrollbar-track { background: transparent; }
    .thumb-strip-bottom::-webkit-scrollbar-thumb { background: #222; border-radius: 2px; }

    .thumb-strip-bottom .thumb {
        flex: 0 0 90px;
        width: 90px;
        height: 60px;
        overflow: hidden;
        border: 1px solid #1e1e1e;
        cursor: pointer;
        transition: border-color 0.2s;
        position: relative;
    }
    .thumb-strip-bottom .thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.3s;
    }
    .thumb-strip-bottom .thumb:hover { border-color: #555; }
    .thumb-strip-bottom .thumb:hover img { transform: scale(1.08); }
    .thumb-strip-bottom .thumb.active-thumb { border-color: #ffb700; }
    .thumb-strip-bottom .thumb.active-thumb::after {
        content: '';
        position: absolute;
        inset: 0;
        border: 2px solid #ffb700;
        pointer-events: none;
    }

    /* ====== hide old vertical thumb-strip ====== */
    .thumb-strip { display: none !important; }

    /* ====== LIGHTBOX ====== */
    .lightbox {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.95);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        cursor: zoom-out;
        animation: lbFadeIn 0.2s ease;
    }
    .lightbox.open { display: flex; }
    @keyframes lbFadeIn {
        from { opacity: 0; }
        to   { opacity: 1; }
    }
    .lightbox-img {
        max-width: 92vw;
        max-height: 88vh;
        object-fit: contain;
        display: block;
        box-shadow: 0 0 80px rgba(0,0,0,0.8);
        cursor: default;
        animation: lbZoomIn 0.25s ease;
    }
    @keyframes lbZoomIn {
        from { transform: scale(0.94); opacity: 0; }
        to   { transform: scale(1);    opacity: 1; }
    }
    .lightbox-close {
        position: fixed;
        top: 20px;
        right: 24px;
        color: #888;
        font-size: 1.6rem;
        font-weight: 800;
        cursor: pointer;
        line-height: 1;
        transition: color 0.2s;
        z-index: 10000;
        font-family: 'Montserrat', sans-serif;
        background: none;
        border: none;
        padding: 8px;
    }
    .lightbox-close:hover { color: #fff; }
    .lightbox-arrow {
        position: fixed;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(255,255,255,0.05);
        border: 1px solid #222;
        color: #888;
        font-size: 1.2rem;
        padding: 16px 18px;
        cursor: pointer;
        transition: all 0.2s;
        z-index: 10000;
        line-height: 1;
    }
    .lightbox-arrow:hover { background: rgba(255,183,0,0.1); border-color: #ffb700; color: #ffb700; }
    .lightbox-prev { left: 20px; }
    .lightbox-next { right: 20px; }
    .lightbox-counter {
        position: fixed;
        bottom: 24px;
        left: 50%;
        transform: translateX(-50%);
        font-size: 0.65rem;
        letter-spacing: 2px;
        color: #444;
        font-weight: 700;
        font-family: 'Montserrat', sans-serif;
    }
    .main-img-wrap { cursor: zoom-in; }
    .main-img-wrap img { cursor: zoom-in; }

    /* = Responsive = */
    @media (max-width: 900px) {
        .detail-wrap {
            grid-template-columns: 1fr;
        }
        .center-panel { padding-right: 0; }
    }
    </style>
    <link rel="stylesheet" href="../responsive.css">
</head>
<body>

<nav class="navbar">
        <?php render_mobile_menu('fleet'); ?>
    <div class="logo-container">
        <a href="../index.php">
        <img src="../assets/webLogo.png" alt="Logo" class="logo-img">
        </a>
    </div>
    <div class="nav-menu">
        <a href="../index.php" class="nav-item">HOME</a>
        <a href="fleet.php" class="nav-item nav-active">FLEET</a>
        <?php if (!empty($_SESSION['customer_id'])): ?>
            <a href="../profile.php" class="nav-item nav-profile">
                <span style="display:inline-flex;align-items:center;gap:7px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <?php echo htmlspecialchars(strtoupper($_SESSION['customer_nama'] ?? 'PROFILE')); ?>
                </span>
            </a>
        <?php else: ?>
            <a href="../Login/login.php" class="nav-item">SIGN IN</a>
            <button class="btn-signup" onclick="openSignup()">SIGN UP</button>
        <?php endif; ?>
    </div>
</nav>

<a href="fleet.php" class="back-link">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
    BACK TO FLEET
</a>

<div class="detail-wrap">

    <!-- ====== CENTER (was center, now left column) ====== -->
    <div class="center-panel">
        <div class="main-img-wrap">
            <?php if ($has_img): ?>
                <img src="<?php echo htmlspecialchars(app_asset($car['gambar'])); ?>" alt="<?php echo htmlspecialchars($car['nama']); ?>" id="mainImg">
            <?php elseif (!empty($detail_photos)): ?>
                <img src="<?php echo htmlspecialchars(app_asset($detail_photos[0]['foto_url'])); ?>" alt="<?php echo htmlspecialchars($car['nama']); ?>" id="mainImg">
            <?php else: ?>
                <div class="no-img-center">IMAGE COMING SOON</div>
            <?php endif; ?>
            <div class="status-overlay"><?php echo strtoupper($st['label']); ?></div>
        </div>

    <!-- ====== THUMBNAIL STRIP — di bawah main image ====== -->
        <?php
        // Bangun array semua foto: gambar utama + fleet_photos
        $all_photos = [];
        if ($has_img) {
            $all_photos[] = ['url' => $car['gambar'], 'caption' => $car['nama']];
        }
        foreach ($detail_photos as $ph) {
            $all_photos[] = ['url' => $ph['foto_url'], 'caption' => $ph['caption'] ?? ''];
        }
        ?>
        <?php if (!empty($all_photos)): ?>
        <div class="thumb-strip-bottom">
            <?php foreach ($all_photos as $idx => $ph): ?>
            <?php $thumb_url = app_asset($ph['url']); ?>
            <div class="thumb <?php echo $idx === 0 ? 'active-thumb' : ''; ?>"
                 onclick="setMainImg(<?php echo htmlspecialchars(json_encode($thumb_url, JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>, this)">
                <img src="<?php echo htmlspecialchars(app_asset($ph['url'])); ?>"
                     alt="<?php echo htmlspecialchars($ph['caption']); ?>">
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    <!-- ====== INFO BAR ====== -->
        <div class="info-bar">
            <div class="info-bar-item">
                <span class="ib-label">AVAILABILITY</span>
                <span class="ib-val" style="color:<?php echo $st['color']; ?>"><?php echo $st['label']; ?></span>
            </div>
            <div class="info-bar-item">
                <span class="ib-label">LOCATION</span>
                <span class="ib-val"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>Jakarta, Indonesia</span>
            </div>
            <div class="info-bar-item">
                <span class="ib-label">MILEAGE</span>
                <span class="ib-val">2,350 KM</span>
            </div>
            <div class="info-bar-item">
                <span class="ib-label">TRANSMISSION</span>
                <span class="ib-val"><?php echo $transmission; ?></span>
            </div>
            <div class="info-bar-item">
                <span class="ib-label">FUEL TYPE</span>
                <span class="ib-val"><?php echo $fuel; ?></span>
            </div>
        </div>

    <!-- ====== TABS SECTION ====== -->
        <div class="tabs-section">
            <div class="tabs-nav">
                <button class="tab-btn active" onclick="switchTab(this,'overview')">OVERVIEW</button>
                <button class="tab-btn" onclick="switchTab(this,'specs')">SPECIFICATIONS</button>
                <button class="tab-btn" onclick="switchTab(this,'features')">FEATURES</button>
                <button class="tab-btn" onclick="switchTab(this,'requirements')">REQUIREMENTS</button>
            </div>
            <div id="tab-overview" class="tab-content active">
                <div class="overview-grid">
                    <p class="overview-desc"><?php echo nl2br(htmlspecialchars($car['deskripsi']??'')); ?></p>
                    <ul class="feature-list"><?php foreach($features as $f): ?><li><?php echo $f; ?></li><?php endforeach; ?></ul>
                </div>
            </div>
            <div id="tab-specs" class="tab-content">
                <table class="specs-table">
                    <tr><td>Engine</td><td><?php echo htmlspecialchars($car['mesin']??'—'); ?></td></tr>
                    <tr><td>Power</td><td><?php echo htmlspecialchars($car['tenaga']??'—'); ?></td></tr>
                    <tr><td>Torque</td><td><?php echo $torque; ?></td></tr>
                    <tr><td>0–100 km/h</td><td><?php echo htmlspecialchars($car['akselerasi']??'—'); ?></td></tr>
                    <tr><td>Top Speed</td><td><?php echo $top_speed; ?></td></tr>
                    <tr><td>Transmission</td><td><?php echo $transmission; ?></td></tr>
                    <tr><td>Drive Type</td><td><?php echo $drive; ?></td></tr>
                    <tr><td>Weight</td><td><?php echo $weight; ?></td></tr>
                    <tr><td>Fuel Type</td><td><?php echo $fuel; ?></td></tr>
                    <tr><td>Fuel Tank</td><td><?php echo $fuel_tank; ?></td></tr>
                    <tr><td>Year</td><td><?php echo $car['tahun']; ?></td></tr>
                    <tr><td>Category</td><td><?php echo $kat; ?></td></tr>
                </table>
            </div>
            <div id="tab-features" class="tab-content">
                <ul class="feature-list"><?php foreach($features as $f): ?><li><?php echo $f; ?></li><?php endforeach; ?></ul>
            </div>
            <div id="tab-requirements" class="tab-content">
                <ul class="feature-list">
                    <li>Valid Driver's License (min. 2 years)</li>
                    <li>Minimum age: 21 years old</li>
                    <li>Security deposit: IDR 5,000,000</li>
                    <li>Valid ID / Passport</li>
                    <li>Credit card for authorization</li>
                    <li>Clean driving record</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ====== RIGHT — car info + booking ====== -->
    <div class="right-panel">

        <!-- CAR INFO (moved from left-panel) -->
        <div class="right-car-info">
            <span class="car-year-label"><?php echo $car['tahun']; ?></span>
            <h1 class="car-title"><?php echo strtoupper(htmlspecialchars($car['nama'])); ?></h1>
            <span class="cat-tag"><?php echo $kat; ?></span>
            <p class="car-desc"><?php echo htmlspecialchars($car['deskripsi'] ?? ''); ?></p>

            <div class="quick-specs">
                <div class="qs-item">
                    <span class="qs-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg></span>
                    <div><span class="qs-val"><?php echo htmlspecialchars($car['tenaga']??'—'); ?></span><span class="qs-label">POWER</span></div>
                </div>
                <div class="qs-item">
                    <span class="qs-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg></span>
                    <div><span class="qs-val"><?php echo htmlspecialchars($car['akselerasi']??'—'); ?></span><span class="qs-label">0–100 KM/H</span></div>
                </div>
                <div class="qs-item">
                    <span class="qs-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="3"/><path d="M12 1v4M12 19v4M4.22 4.22l2.83 2.83M16.95 16.95l2.83 2.83M1 12h4M19 12h4M4.22 19.78l2.83-2.83M16.95 7.05l2.83-2.83"/></svg></span>
                    <div><span class="qs-val"><?php echo htmlspecialchars($car['mesin']??'—'); ?></span><span class="qs-label">ENGINE</span></div>
                </div>
                <div class="qs-item">
                    <span class="qs-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span>
                    <div><span class="qs-val"><?php echo $drive; ?></span><span class="qs-label">DRIVE</span></div>
                </div>
            </div>

            <div class="price-section">
                <span class="price-from-label">STARTING FROM</span>
                <div class="price-big">IDR <?php echo number_format($car['harga_hari']/1000000,1); ?>M <span>/ DAY</span></div>
            </div>
        </div>

    <!-- ====== BOOKING BOX ====== -->
        <div class="booking-box">
            <div class="booking-title">BOOK THIS CAR</div>
            <div class="price-day-row">
                <span class="price-day-label">PRICE PER DAY</span>
                <div class="price-day-amt">
                    IDR <?php echo number_format($car['harga_hari']/1000000,1); ?>M
                    <span>/ DAY</span>
                </div>
            </div>
            <?php if ($car['status'] === 'available'): ?>
                <a href="../Booking/booking.php?car_id=<?php echo $car['id']; ?>" class="btn-book-main">BOOK NOW →</a>
            <?php else: ?>
                <button class="btn-book-main unavailable"><?php echo strtoupper($car['status']); ?></button>
            <?php endif; ?>
            <?php
$is_favorite = false;
if (isset($_SESSION['customer_id'])) {
    $customer_id_now = $_SESSION['customer_id'];
    $fleet_id_now = $car['id'];
    $check_fav = mysqli_query($conn, "SELECT id FROM favorites WHERE customer_id = '$customer_id_now' AND fleet_id = '$fleet_id_now'");
    if (mysqli_num_rows($check_fav) > 0) { $is_favorite = true; }
}
?>
<form action="../proses-favorite.php" method="POST" style="display: inline-block;">
    <input type="hidden" name="fleet_id" value="<?php echo $car['id']; ?>">
    <button type="submit" class="btn-fav" style="cursor: pointer;">
        <?php if ($is_favorite): ?>
            <svg width="13" height="13" viewBox="0 0 24 24" fill="red" stroke="red" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            REMOVE FAVORITE
        <?php else: ?>
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            ADD TO FAVORITES
        <?php endif; ?>
    </button>
</form>
        </div>
    </div>
</div>

<!-- ====== TRUST BAR ====== -->
<div class="trust-bar">
    <div class="trust-item">
        <span class="trust-icon"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></span>
        <div><span class="trust-title">24/7 SUPPORT</span><span class="trust-sub">We're here to help you anytime</span></div>
    </div>
    <div class="trust-item">
        <span class="trust-icon"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span>
        <div><span class="trust-title">FULL INSURANCE</span><span class="trust-sub">Comprehensive coverage included</span></div>
    </div>
    <div class="trust-item">
        <span class="trust-icon"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>
        <div><span class="trust-title">FLEXIBLE BOOKING</span><span class="trust-sub">Easy changes & cancellations</span></div>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>

<!-- LIGHTBOX -->
<div class="lightbox" id="lightbox" onclick="lbClose(event)">
    <button class="lightbox-close" onclick="closeLightbox()">&times;</button>
    <button class="lightbox-arrow lightbox-prev" onclick="lbNav(-1, event)">&#8592;</button>
    <img class="lightbox-img" id="lbImg" src="" alt="">
    <button class="lightbox-arrow lightbox-next" onclick="lbNav(1, event)">&#8594;</button>
    <div class="lightbox-counter" id="lbCounter"></div>
</div>

<script>
const lbPhotos = <?php
    $lightbox_photos = array_map(function($ph) {
        return app_asset($ph['url']);
    }, $all_photos);
    echo json_encode($lightbox_photos, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>;
let lbCurrent = 0;

function openLightbox(idx) {
    if (!lbPhotos.length) return;
    lbCurrent = idx ?? 0;
    lbRender();
    document.getElementById('lightbox').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeLightbox() {
    document.getElementById('lightbox').classList.remove('open');
    document.body.style.overflow = '';
}
function lbClose(e) {
    if (e.target === document.getElementById('lightbox')) closeLightbox();
}
function lbNav(dir, e) {
    e.stopPropagation();
    lbCurrent = (lbCurrent + dir + lbPhotos.length) % lbPhotos.length;
    lbRender();
}
function lbRender() {
    const img = document.getElementById('lbImg');
    img.style.opacity = '0';
    img.style.transition = 'opacity 0.18s';
    window.setTimeout(() => {
        img.src = lbPhotos[lbCurrent];
        img.style.opacity = '1';
    }, 80);
    document.getElementById('lbCounter').textContent = (lbCurrent + 1) + ' / ' + lbPhotos.length;
    // sync thumbnail active state
    document.querySelectorAll('.thumb').forEach((t, i) => {
        t.classList.toggle('active-thumb', i === lbCurrent);
    });
    // sync main image
    const mainImg = document.getElementById('mainImg');
    if (mainImg) mainImg.src = lbPhotos[lbCurrent];
}

// keyboard navigation
document.addEventListener('keydown', e => {
    if (!document.getElementById('lightbox').classList.contains('open')) return;
    if (e.key === 'ArrowRight') lbNav(1, { stopPropagation: ()=>{} });
    if (e.key === 'ArrowLeft')  lbNav(-1, { stopPropagation: ()=>{} });
    if (e.key === 'Escape')     closeLightbox();
});

// click main image to open lightbox
document.addEventListener('DOMContentLoaded', () => {
    const wrap = document.querySelector('.main-img-wrap');
    const mainImg = document.getElementById('mainImg');
    if (wrap && mainImg) {
        wrap.addEventListener('click', () => openLightbox(lbCurrent));
        mainImg.setAttribute('title', 'Klik untuk memperbesar foto');
    }
});

function setMainImg(src, thumbEl) {
    const mainImg = document.getElementById('mainImg');
    const idx = lbPhotos.indexOf(src);
    lbCurrent = idx >= 0 ? idx : 0;
    if (mainImg) {
        mainImg.style.opacity = '0';
        mainImg.style.transition = 'opacity 0.18s';
        window.setTimeout(() => {
            mainImg.src = src;
            mainImg.style.opacity = '1';
        }, 120);
    }
    document.querySelectorAll('.thumb').forEach(t => t.classList.remove('active-thumb'));
    if (thumbEl) thumbEl.classList.add('active-thumb');
}
function switchTab(el, id) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('tab-'+id).classList.add('active');
}
</script>

<?php include __DIR__ . '/../Login/signup-modal.php'; ?>
</body>
</html>