<?php
// favorites.php — My Favorites page
session_start();
require_once 'config.php';

if (empty($_SESSION['customer_id'])) {
    header('Location: Login/login.php');
    exit;
}

$customer_id = $_SESSION['customer_id'];

// Fetch customer info
$stmt = $conn->prepare("SELECT * FROM customer WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

// Calculate rank (same logic as profile.php)
$stmt2 = $conn->prepare("SELECT COALESCE(SUM(total_harga),0) as total_spend FROM customer_orders WHERE customer_id = ? AND status_order != 'cancelled'");
$stmt2->bind_param("i", $customer_id);
$stmt2->execute();
$spend_row = $stmt2->get_result()->fetch_assoc();
$total_spend = (int)$spend_row['total_spend'];

$ranks = [
    ['name' => 'Bronze',   'min' => 0,        'color' => '#cd7f32', 'bg' => '#1a0e06', 'icon' => '🥉'],
    ['name' => 'Silver',   'min' => 1000000,  'color' => '#c0c0c0', 'bg' => '#111111', 'icon' => '🥈'],
    ['name' => 'Gold',     'min' => 5000000,  'color' => '#ffb700', 'bg' => '#1a1200', 'icon' => '🥇'],
    ['name' => 'Platinum', 'min' => 15000000, 'color' => '#e5e4e2', 'bg' => '#0a0a12', 'icon' => '💎'],
];
$current_rank_idx = 0;
foreach ($ranks as $i => $r) {
    if ($total_spend >= $r['min']) $current_rank_idx = $i;
}
$current_rank = $ranks[$current_rank_idx];

// Fetch favorites with fleet info + booking status
$fav_stmt = $conn->prepare("
    SELECT 
        f.id AS fleet_id,
        f.nama, f.tahun, f.kategori, f.mesin, f.tenaga, f.akselerasi,
        f.harga_hari, f.status, f.gambar,
        fav.id AS fav_id
    FROM favorites fav
    JOIN fleet f ON fav.fleet_id = f.id
    WHERE fav.customer_id = ?
    ORDER BY fav.id DESC
");
$fav_stmt->bind_param("i", $customer_id);
$fav_stmt->execute();
$fav_result = $fav_stmt->get_result();
$favorites = [];
while ($row = $fav_result->fetch_assoc()) {
    $favorites[] = $row;
}

$total_fav     = count($favorites);
$total_avail   = count(array_filter($favorites, fn($f) => $f['status'] === 'available'));
$total_booked  = count(array_filter($favorites, fn($f) => $f['status'] === 'booked'));

// Search filter
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $favorites = array_filter($favorites, fn($f) =>
        stripos($f['nama'], $search) !== false ||
        stripos($f['kategori'], $search) !== false
    );
}

function kategori_label($k) {
    return match($k) {
        'sportscar' => 'SPORTS CAR',
        'suv'       => 'SUV',
        'electric'  => 'ELECTRIC',
        'classic'   => 'CLASSIC',
        default     => strtoupper($k),
    };
}

function kategori_color($k) {
    return match($k) {
        'sportscar' => '#ff6b00',
        'suv'       => '#888',
        'electric'  => '#00c6ff',
        'classic'   => '#c0c0c0',
        default     => '#888',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorites — Porsche Luxe Drive</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&family=Oswald:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="stylecss.css">
    <style>
        * { box-sizing: border-box; }
        body { background: #000; min-height: 100vh; }

        /* ══════════ LAYOUT ══════════ */
        .profile-wrapper {
            display: grid;
            grid-template-columns: 220px 1fr;
            min-height: 100vh;
        }

        /* ══════════ SIDEBAR ══════════ */
        .profile-sidebar {
            background: #050505;
            border-right: 1px solid #181818;
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-top {
            padding: 36px 24px 28px;
            border-bottom: 1px solid #181818;
            text-align: center;
        }

        .sidebar-avatar {
            width: 72px; height: 72px;
            background: linear-gradient(135deg,#1a1200 0%,#2a1e00 100%);
            border: 2px solid #ffb70040;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 14px;
            position: relative;
        }

        .sidebar-avatar svg {
            width: 36px; height: 36px;
            stroke: #ffb700; stroke-width: 1.5; fill: none;
            stroke-linecap: round; stroke-linejoin: round;
        }

        .sidebar-rank-badge {
            position: absolute; bottom: -4px; right: -4px;
            width: 24px; height: 24px;
            border-radius: 50%; border: 2px solid #050505;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.7rem;
        }

        .sidebar-name  { font-size: .9rem; font-weight: 700; color: #fff; margin-bottom: 3px; letter-spacing: .5px; }
        .sidebar-email { font-size: .7rem; color: #555; margin-bottom: 14px; }

        .sidebar-rank-label {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: .68rem; font-weight: 800; letter-spacing: 1.5px;
            text-transform: uppercase; padding: 4px 10px; border: 1px solid;
        }

        .rank-bronze  { color: #cd7f32; border-color: #5a3710; background: #100900; }
        .rank-silver  { color: #c0c0c0; border-color: #333;    background: #0d0d0d; }
        .rank-gold    { color: #ffb700; border-color: #3a2e00; background: #1a1200; }
        .rank-platinum{ color: #e5e4e2; border-color: #2a2a3a; background: #0a0a12; }

        .sidebar-nav { flex: 1; padding: 16px 0; }

        .sidebar-item {
            display: flex; align-items: center; gap: 12px;
            padding: 13px 24px; color: #555; text-decoration: none;
            font-size: .8rem; font-weight: 600; letter-spacing: .5px;
            border-left: 3px solid transparent; transition: all .2s;
        }
        .sidebar-item:hover  { color: #ccc; background: #080808; }
        .sidebar-item.active { color: #ffb700; border-left-color: #ffb700; background: #0a0900; }
        .sidebar-item.logout { color: #442222; margin-top: 4px; }
        .sidebar-item.logout:hover { color: #ff6b6b; background: #0d0000; }
        .sidebar-item svg { width: 16px; height: 16px; flex-shrink: 0; opacity: .8; }
        .sidebar-item.active svg { opacity: 1; }

        /* ══════════ MAIN ══════════ */
        .profile-main { display: flex; flex-direction: column; min-height: 100vh; }

        /* ── Hero ── */
        .profile-hero {
            position: relative; height: 200px;
            background: #050505; overflow: hidden;
            border-bottom: 1px solid #181818;
        }

        .profile-hero-bg {
            position: absolute; inset: 0;
            background:
                radial-gradient(ellipse 60% 80% at 85% 50%,rgba(255,183,0,.07) 0%,transparent 70%),
                radial-gradient(ellipse 40% 60% at 15% 50%,rgba(255,100,0,.04) 0%,transparent 60%);
        }

        .profile-hero-lines {
            position: absolute; inset: 0;
            background-image: repeating-linear-gradient(
                90deg,transparent,transparent 80px,
                rgba(255,183,0,.02) 80px,rgba(255,183,0,.02) 81px
            );
        }

        .profile-hero-content {
            position: relative; z-index: 2; height: 100%;
            padding: 0 5%; display: flex;
            align-items: flex-end; justify-content: space-between;
            padding-bottom: 32px;
        }

        .breadcrumb {
            position: absolute; top: 28px; left: 5%;
            display: flex; align-items: center; gap: 8px;
            font-size: .7rem; color: #444; letter-spacing: 1px; text-transform: uppercase;
        }
        .breadcrumb a { color: #444; text-decoration: none; }
        .breadcrumb a:hover { color: #ffb700; }
        .breadcrumb span { color: #ffb700; }

        .profile-hero h1 {
            font-family: 'Oswald', sans-serif;
            font-size: 2.8rem; font-weight: 700; color: #fff;
            letter-spacing: 3px; line-height: 1; margin-bottom: 6px;
        }
        .profile-hero h1 span { color: #ffb700; }
        .profile-hero p { color: #555; font-size: .8rem; letter-spacing: .5px; }

        /* ── Clear All btn ── */
        .btn-clear-all {
            background: transparent; border: 1px solid #2a0000;
            color: #663333; padding: 10px 20px;
            font-size: .72rem; font-weight: 700; letter-spacing: 1.5px;
            cursor: pointer; text-transform: uppercase; transition: all .2s;
            font-family: 'Montserrat',sans-serif; text-decoration: none;
            display: flex; align-items: center; gap: 6px;
        }
        .btn-clear-all:hover { border-color: #ff6b6b; color: #ff6b6b; }

        /* ══════════ CONTENT ══════════ */
        .profile-content { padding: 40px 5%; flex: 1; }

        /* ── Stat Cards ── */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr) auto;
            gap: 12px;
            margin-bottom: 36px;
            align-items: center;
        }

        .stat-card {
            background: #080808;
            border: 1px solid #181818;
            padding: 20px 24px;
            display: flex; align-items: center; gap: 16px;
            transition: border-color .2s;
        }
        .stat-card:hover { border-color: #242424; }

        .stat-icon {
            width: 40px; height: 40px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
        }
        .stat-icon svg {
            width: 26px; height: 26px;
            stroke-width: 1.5; fill: none;
            stroke-linecap: round; stroke-linejoin: round;
        }

        .stat-number {
            font-family: 'Oswald',sans-serif; font-size: 1.8rem;
            font-weight: 700; line-height: 1; margin-bottom: 2px;
        }
        .stat-label { font-size: .65rem; color: #444; letter-spacing: 1.5px; text-transform: uppercase; }

        .stat-dot {
            width: 8px; height: 8px; border-radius: 50%;
            display: inline-block; margin-right: 6px; flex-shrink: 0;
        }

        /* ── Search bar ── */
        .search-wrap {
            position: relative;
            align-self: center;
        }
        .search-wrap svg {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            width: 16px; height: 16px;
            stroke: #444; stroke-width: 2; fill: none;
            stroke-linecap: round; stroke-linejoin: round;
            pointer-events: none;
        }
        .search-input {
            background: #080808; border: 1px solid #1c1c1c;
            color: #ccc; padding: 12px 16px 12px 40px;
            font-size: .8rem; font-family: 'Montserrat',sans-serif;
            outline: none; width: 240px; transition: border-color .2s;
        }
        .search-input:focus { border-color: #333; }
        .search-input::placeholder { color: #333; }

        /* ── Section header ── */
        .section-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 20px; padding-bottom: 12px;
            border-bottom: 1px solid #141414;
        }
        .section-title {
            font-family: 'Oswald',sans-serif; font-size: .85rem;
            font-weight: 700; color: #ffb700; letter-spacing: 3px; text-transform: uppercase;
        }
        .section-count { font-size: .7rem; color: #444; letter-spacing: 1px; }

        /* ── Car Grid ── */
        .fav-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .fav-card {
            background: #080808;
            border: 1px solid #181818;
            overflow: hidden;
            transition: border-color .3s, transform .3s;
            position: relative;
        }
        .fav-card:hover { border-color: #2a2a2a; transform: translateY(-2px); }

        /* Card image area */
        .fav-card-img {
            position: relative; height: 190px; overflow: hidden;
            background: #040404;
        }
        .fav-card-img img {
            width: 100%; height: 100%; object-fit: cover;
            transition: transform .4s;
        }
        .fav-card:hover .fav-card-img img { transform: scale(1.04); }

        .fav-card-img-placeholder {
            width: 100%; height: 100%;
            display: flex; align-items: center; justify-content: center;
            color: #1a1a1a; font-size: .65rem; letter-spacing: 2px;
        }

        /* Status badge on image */
        .fav-status-badge {
            position: absolute; top: 12px; left: 12px;
            font-size: .6rem; font-weight: 800; letter-spacing: 1.5px;
            padding: 4px 10px; text-transform: uppercase;
        }
        .fav-status-available  { background: #0a2a0a; color: #3eda3e; border: 1px solid #1a4a1a; }
        .fav-status-booked     { background: #2a0a0a; color: #ff6b6b; border: 1px solid #4a1a1a; }
        .fav-status-maintenance{ background: #1a1a00; color: #ffb700; border: 1px solid #3a3a00; }

        /* Heart button */
        .fav-heart-btn {
            position: absolute; top: 10px; right: 10px;
            width: 36px; height: 36px; border-radius: 50%;
            background: rgba(0,0,0,.6); border: none; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: background .2s;
        }
        .fav-heart-btn:hover { background: rgba(0,0,0,.85); }
        .fav-heart-btn svg {
            width: 16px; height: 16px; fill: #ff4444; stroke: #ff4444;
            stroke-width: 1.5; stroke-linecap: round; stroke-linejoin: round;
        }

        /* Card body */
        .fav-card-body { padding: 18px 18px 16px; }

        .fav-car-meta { font-size: .65rem; color: #444; letter-spacing: 1px; margin-bottom: 5px; }

        .fav-car-name-row {
            display: flex; align-items: flex-start;
            justify-content: space-between; gap: 8px;
            margin-bottom: 12px;
        }

        .fav-car-name {
            font-size: 1rem; font-weight: 800; color: #e8e8e8;
            font-family: 'Montserrat',sans-serif; line-height: 1.2;
            letter-spacing: .3px;
        }

        .fav-cat-badge {
            font-size: .55rem; font-weight: 800; letter-spacing: 1px;
            padding: 3px 8px; border: 1px solid; flex-shrink: 0;
            margin-top: 2px; text-transform: uppercase;
        }

        /* Specs row */
        .fav-specs {
            display: grid; grid-template-columns: repeat(3,1fr);
            gap: 0; border: 1px solid #111; margin-bottom: 16px;
        }
        .fav-spec {
            padding: 10px 12px;
            border-right: 1px solid #111;
        }
        .fav-spec:last-child { border-right: none; }
        .fav-spec-label { font-size: .55rem; color: #444; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 3px; }
        .fav-spec-val   { font-size: .8rem; color: #aaa; font-weight: 600; }

        /* Price + actions */
        .fav-card-footer {
            display: flex; align-items: center; justify-content: space-between;
            padding-top: 12px; border-top: 1px solid #101010;
        }

        .fav-price-from { font-size: .55rem; color: #444; letter-spacing: 1px; margin-bottom: 2px; }
        .fav-price      { font-family: 'Oswald',sans-serif; font-size: 1.1rem; font-weight: 700; color: #ffb700; }
        .fav-price span { font-size: .65rem; color: #555; font-family: 'Montserrat',sans-serif; }

        .btn-book-now {
            background: #ffb700; color: #000; border: none;
            padding: 9px 18px; font-size: .68rem; font-weight: 800;
            letter-spacing: 1.5px; text-transform: uppercase;
            cursor: pointer; font-family: 'Montserrat',sans-serif;
            text-decoration: none; transition: background .2s;
            display: inline-flex; align-items: center; gap: 5px;
        }
        .btn-book-now:hover { background: #e6a500; }
        .btn-book-now.disabled {
            background: #1c1c1c; color: #444; cursor: not-allowed;
            pointer-events: none;
        }

        .btn-remove-fav {
            background: transparent; border: none;
            color: #333; font-size: .65rem; letter-spacing: .5px;
            cursor: pointer; font-family: 'Montserrat',sans-serif;
            padding: 6px 0; transition: color .2s;
            display: flex; align-items: center; gap: 5px;
            text-decoration: none;
        }
        .btn-remove-fav:hover { color: #ff6b6b; }
        .btn-remove-fav svg {
            width: 12px; height: 12px;
            stroke: currentColor; fill: none;
            stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
        }

        /* ── Empty state ── */
        .empty-state {
            padding: 80px 20px; text-align: center;
            color: #333; background: #050505; border: 1px solid #141414;
            grid-column: 1/-1;
        }
        .empty-state svg {
            width: 48px; height: 48px;
            stroke: #1a1a1a; stroke-width: 1.5; fill: none;
            stroke-linecap: round; stroke-linejoin: round;
            margin-bottom: 20px;
        }
        .empty-state h3 {
            font-family: 'Oswald',sans-serif; font-size: 1.2rem;
            color: #2a2a2a; letter-spacing: 2px; margin-bottom: 10px;
        }
        .empty-state p { font-size: .82rem; margin-bottom: 24px; }
        .btn-browse {
            display: inline-block; background: #ffb700; color: #000;
            padding: 11px 28px; font-weight: 800; font-size: .72rem;
            letter-spacing: 1.5px; text-decoration: none; text-transform: uppercase;
            transition: background .2s;
        }
        .btn-browse:hover { background: #e6a500; }

        /* ══════════ CONFIRM MODAL ══════════ */
        .modal-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,.85); z-index: 999;
            align-items: center; justify-content: center;
        }
        .modal-overlay.open { display: flex; }
        .modal-box {
            background: #0a0a0a; border: 1px solid #222;
            padding: 40px 36px; max-width: 400px; width: 90%;
            text-align: center;
        }
        .modal-icon { font-size: 2rem; margin-bottom: 16px; }
        .modal-title {
            font-family: 'Oswald',sans-serif; font-size: 1.3rem;
            color: #fff; letter-spacing: 2px; margin-bottom: 10px;
        }
        .modal-text { font-size: .82rem; color: #555; margin-bottom: 28px; line-height: 1.6; }
        .modal-car-name { color: #ffb700; font-weight: 700; }
        .modal-btns { display: flex; gap: 12px; justify-content: center; }
        .modal-confirm {
            background: #3a0000; border: 1px solid #5a0000; color: #ff6b6b;
            padding: 11px 24px; font-weight: 800; font-size: .72rem;
            letter-spacing: 1.5px; cursor: pointer; font-family: 'Montserrat',sans-serif;
            text-transform: uppercase; transition: background .2s;
        }
        .modal-confirm:hover { background: #5a0000; }
        .modal-cancel {
            background: transparent; border: 1px solid #1c1c1c; color: #555;
            padding: 11px 24px; font-weight: 700; font-size: .72rem;
            letter-spacing: 1.5px; cursor: pointer; font-family: 'Montserrat',sans-serif;
            text-transform: uppercase; transition: all .2s;
        }
        .modal-cancel:hover { border-color: #333; color: #888; }

        /* ══════════ RESPONSIVE ══════════ */
        @media (max-width: 1200px) {
            .fav-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 1100px) {
            .profile-wrapper { grid-template-columns: 1fr; }
            .profile-sidebar { position: static; height: auto; flex-direction: row; flex-wrap: wrap; padding: 20px; border-right: none; border-bottom: 1px solid #181818; }
            .sidebar-top { border-bottom: none; border-right: 1px solid #181818; padding: 0 20px 0 0; flex: 0 0 auto; }
            .sidebar-nav { display: flex; flex-direction: row; flex-wrap: wrap; padding: 0; gap: 0; flex: 1; }
            .stats-row { grid-template-columns: 1fr 1fr 1fr; }
            .search-wrap { grid-column: 1/-1; }
            .search-input { width: 100%; }
        }
        @media (max-width: 700px) {
            .fav-grid { grid-template-columns: 1fr; }
            .stats-row { grid-template-columns: 1fr 1fr; }
        }

        /* nav icon */
        .nav-profile-icon { display: inline-flex; align-items: center; gap: 7px; }
        .nav-profile-icon svg { width: 16px; height: 16px; stroke: currentColor; stroke-width: 2; fill: none; stroke-linecap: round; stroke-linejoin: round; vertical-align: middle; }
    </style>
    <link rel="stylesheet" href="responsive.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
        <?php render_mobile_menu('favorites'); ?>
    <div class="logo-container">
        <a href="index.php">
            <img src="assets/webLogo.png" alt="Logo" class="logo-img">
        </a>
    </div>
    <div class="nav-menu">
        <a href="index.php" class="nav-item">HOME</a>
        <a href="Fleet/fleet.php" class="nav-item">FLEET</a>
        <a href="profile.php" class="nav-item" style="color:#ffb700">
            <span class="nav-profile-icon">
                <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <?php echo htmlspecialchars(strtoupper($_SESSION['customer_nama'] ?? 'PROFILE')); ?>
            </span>
        </a>
        <a href="Login/logout.php" class="nav-item">LOGOUT</a>
    </div>
</nav>

<div class="profile-wrapper">

    <!-- SIDEBAR -->
    <aside class="profile-sidebar">
        <div class="sidebar-top">
            <div class="sidebar-avatar">
                <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <div class="sidebar-rank-badge" style="background:<?php echo $current_rank['bg']; ?>;border-color:<?php echo $current_rank['color']; ?>20;">
                    <?php echo $current_rank['icon']; ?>
                </div>
            </div>
            <div class="sidebar-name"><?php echo htmlspecialchars($customer['nama']); ?></div>
            <div class="sidebar-email"><?php echo htmlspecialchars($customer['email']); ?></div>
            <div class="sidebar-rank-label rank-<?php echo strtolower($current_rank['name']); ?>">
                <?php echo $current_rank['icon']; ?> <?php echo $current_rank['name']; ?>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="profile.php" class="sidebar-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                My Profile
            </a>
            <a href="profile.php?tab=bookings" class="sidebar-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                My Bookings
            </a>
            <a href="favorites.php" class="sidebar-item active">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                My Favorites
            </a>
            <a href="profile.php?tab=settings" class="sidebar-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                Settings
            </a>
            <a href="Login/logout.php" class="sidebar-item logout">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16,17 21,12 16,7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Log Out
            </a>
        </nav>
    </aside>

    <!-- MAIN -->
    <main class="profile-main">

        <!-- HERO -->
        <div class="profile-hero">
            <div class="profile-hero-bg"></div>
            <div class="profile-hero-lines"></div>
            <div class="breadcrumb">
                <a href="index.php">Home</a><span>›</span>
                <a href="profile.php">Profile</a><span>›</span>
                <span>My Favorites</span>
            </div>
            <div class="profile-hero-content">
                <div>
                    <h1>MY <span>FAVORITES</span></h1>
                    <p>Your saved Porsche collection.<br>Browse and book your favorite vehicles anytime.</p>
                </div>
                <?php if ($total_fav > 0): ?>
                <a href="#" class="btn-clear-all" onclick="openClearAll(event)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3,6 5,6 21,6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></polyline></svg>
                    CLEAR ALL FAVORITES
                </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="profile-content">

            <!-- STATS ROW -->
            <div class="stats-row">
                <!-- Saved Cars -->
                <div class="stat-card">
                    <div class="stat-icon">
                        <svg viewBox="0 0 24 24" stroke="#ffb700">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="stat-number" style="color:#fff"><?php echo $total_fav; ?></div>
                        <div class="stat-label">Saved Cars in your collection</div>
                    </div>
                </div>

                <!-- Available -->
                <div class="stat-card">
                    <div class="stat-icon">
                        <span class="stat-dot" style="background:#3eda3e;width:10px;height:10px;border-radius:50%;display:block;"></span>
                    </div>
                    <div>
                        <div class="stat-number" style="color:#fff"><?php echo $total_avail; ?></div>
                        <div class="stat-label">Available — Ready to book</div>
                    </div>
                </div>

                <!-- On Booking -->
                <div class="stat-card">
                    <div class="stat-icon">
                        <span class="stat-dot" style="background:#ff6b6b;width:10px;height:10px;border-radius:50%;display:block;"></span>
                    </div>
                    <div>
                        <div class="stat-number" style="color:#fff"><?php echo $total_booked; ?></div>
                        <div class="stat-label">On Booking — Currently booked</div>
                    </div>
                </div>

                <!-- Search -->
                <div class="search-wrap">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <form method="GET" style="display:contents">
                        <input
                            type="text" name="search" class="search-input"
                            placeholder="Search your favorite cars..."
                            value="<?php echo htmlspecialchars($search); ?>"
                            onchange="this.form.submit()"
                        >
                    </form>
                </div>
            </div>

            <!-- FAVORITES GRID -->
            <div class="section-header">
                <div class="section-title"><?php echo $total_fav; ?> Favorite Cars</div>
                <?php if ($search): ?>
                    <a href="favorites.php" style="font-size:.7rem;color:#444;text-decoration:none;letter-spacing:1px;">✕ Clear search</a>
                <?php endif; ?>
            </div>

            <div class="fav-grid">
                <?php if (empty($favorites)): ?>
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                        <?php if ($search): ?>
                            <h3>NO RESULTS FOUND</h3>
                            <p>No favorites match "<strong><?php echo htmlspecialchars($search); ?></strong>"</p>
                            <a href="favorites.php" class="btn-browse">Clear Search</a>
                        <?php else: ?>
                            <h3>NO FAVORITES YET</h3>
                            <p>You haven't saved any cars. Browse our exclusive fleet and tap the heart icon to save your favorites.</p>
                            <a href="Fleet/fleet.php" class="btn-browse">BROWSE FLEET →</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($favorites as $car):
                        $status_class = 'fav-status-' . $car['status'];
                        $status_label = match($car['status']) {
                            'available'   => 'AVAILABLE',
                            'booked'      => 'ON BOOKING',
                            'maintenance' => 'MAINTENANCE',
                            default       => strtoupper($car['status']),
                        };
                        $cat_color = kategori_color($car['kategori']);
                        $cat_label = kategori_label($car['kategori']);
                        $price_m   = number_format($car['harga_hari'] / 1000000, 1);
                        $can_book  = ($car['status'] === 'available');
                    ?>
                    <div class="fav-card" id="card-<?php echo $car['fleet_id']; ?>">

                        <!-- Image -->
                        <div class="fav-card-img">
                            <?php if (!empty($car['gambar']) && file_exists(__DIR__ . '/' . $car['gambar'])): ?>
                                <img src="<?php echo htmlspecialchars($car['gambar']); ?>" alt="<?php echo htmlspecialchars($car['nama']); ?>">
                            <?php else: ?>
                                <div class="fav-card-img-placeholder">NO IMAGE</div>
                            <?php endif; ?>

                            <div class="fav-status-badge <?php echo $status_class; ?>"><?php echo $status_label; ?></div>

                            <!-- Remove heart btn -->
                            <button class="fav-heart-btn" onclick="openRemoveModal(<?php echo $car['fleet_id']; ?>, '<?php echo htmlspecialchars(addslashes($car['nama'])); ?>')" title="Remove from favorites">
                                <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="fav-card-body">
                            <div class="fav-car-meta"><?php echo $car['tahun']; ?></div>
                            <div class="fav-car-name-row">
                                <div class="fav-car-name"><?php echo htmlspecialchars($car['nama']); ?></div>
                                <div class="fav-cat-badge" style="color:<?php echo $cat_color; ?>;border-color:<?php echo $cat_color; ?>40;background:<?php echo $cat_color; ?>12;">
                                    <?php echo $cat_label; ?>
                                </div>
                            </div>

                            <div class="fav-specs">
                                <div class="fav-spec">
                                    <div class="fav-spec-label">Engine</div>
                                    <div class="fav-spec-val"><?php echo htmlspecialchars($car['mesin'] ?? '—'); ?></div>
                                </div>
                                <div class="fav-spec">
                                    <div class="fav-spec-label">Power</div>
                                    <div class="fav-spec-val"><?php echo htmlspecialchars($car['tenaga'] ?? '—'); ?></div>
                                </div>
                                <div class="fav-spec">
                                    <div class="fav-spec-label">0-100</div>
                                    <div class="fav-spec-val"><?php echo htmlspecialchars($car['akselerasi'] ?? '—'); ?></div>
                                </div>
                            </div>

                            <div class="fav-card-footer">
                                <div>
                                    <div class="fav-price-from">FROM</div>
                                    <div class="fav-price">IDR <?php echo $price_m; ?>M <span>/DAY</span></div>
                                </div>

                                <?php if ($can_book): ?>
                                    <a href="Booking/booking.php?car_id=<?php echo $car['fleet_id']; ?>" class="btn-book-now">
                                        BOOK NOW &rarr;
                                    </a>
                                <?php else: ?>
                                    <button class="btn-book-now disabled">BOOKED</button>
                                <?php endif; ?>
                            </div>

                            <div style="margin-top:12px;">
                                <a href="#" class="btn-remove-fav" onclick="openRemoveModal(<?php echo $car['fleet_id']; ?>, '<?php echo htmlspecialchars(addslashes($car['nama'])); ?>'); return false;">
                                    <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                                    Remove from Favorites
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div><!-- /fav-grid -->

        </div><!-- /profile-content -->
    </main>
</div>

<?php include 'footer.php'; ?>

<!-- REMOVE MODAL -->
<div class="modal-overlay" id="removeModal">
    <div class="modal-box">
        <div class="modal-icon">🗑️</div>
        <div class="modal-title">REMOVE FAVORITE</div>
        <div class="modal-text">
            Remove <span class="modal-car-name" id="modalCarName"></span> from your favorites?<br>
            You can always add it back from the fleet page.
        </div>
        <div class="modal-btns">
            <form method="POST" action="proses-favorite.php" id="removeForm">
                <input type="hidden" name="fleet_id" id="removeFleetId">
                <button type="submit" class="modal-confirm">Yes, Remove</button>
            </form>
            <button type="button" class="modal-cancel" onclick="closeModal()">Cancel</button>
        </div>
    </div>
</div>

<!-- CLEAR ALL MODAL -->
<div class="modal-overlay" id="clearAllModal">
    <div class="modal-box">
        <div class="modal-icon">💔</div>
        <div class="modal-title">CLEAR ALL FAVORITES</div>
        <div class="modal-text">
            This will remove all <strong style="color:#fff"><?php echo $total_fav; ?> cars</strong> from your favorites list.<br>
            This action cannot be undone.
        </div>
        <div class="modal-btns">
            <a href="proses-clear-favorites.php" class="modal-confirm" style="display:inline-block;padding:11px 24px;text-decoration:none;">Yes, Clear All</a>
            <button type="button" class="modal-cancel" onclick="closeClearAll()">Cancel</button>
        </div>
    </div>
</div>

<script>
    function openRemoveModal(fleetId, carName) {
        document.getElementById('removeFleetId').value = fleetId;
        document.getElementById('modalCarName').textContent = carName;
        document.getElementById('removeModal').classList.add('open');
    }
    function closeModal() {
        document.getElementById('removeModal').classList.remove('open');
    }
    function openClearAll(e) {
        e.preventDefault();
        document.getElementById('clearAllModal').classList.add('open');
    }
    function closeClearAll() {
        document.getElementById('clearAllModal').classList.remove('open');
    }
    // Close on backdrop click
    document.querySelectorAll('.modal-overlay').forEach(m => {
        m.addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('open');
        });
    });
</script>
</body>
</html>