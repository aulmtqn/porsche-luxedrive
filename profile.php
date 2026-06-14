<?php
// profile.php — Customer profile page
session_start();
require_once 'config.php';

if (empty($_SESSION['customer_id'])) {
    header('Location: Login/login.php');
    exit;
}

$customer_id = $_SESSION['customer_id'];
$active_menu = $_GET['tab'] ?? 'profile';
$allowed_tabs = ['profile', 'bookings', 'settings'];
if (!in_array($active_menu, $allowed_tabs, true)) {
    $active_menu = 'profile';
}

$stmt = $conn->prepare("SELECT * FROM customer WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'update_profile' || $action === 'update_settings_info') {
        $nama = trim($_POST['nama'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? ($customer['alamat'] ?? ''));

        if ($nama === '') {
            $message = '✕ Full name cannot be empty.';
            $message_type = 'error';
        } else {
            $stmt = $conn->prepare("UPDATE customer SET nama = ?, no_hp = ?, alamat = ? WHERE id = ?");
            $stmt->bind_param("sssi", $nama, $no_hp, $alamat, $customer_id);
            if ($stmt->execute()) {
                $_SESSION['customer_nama'] = $nama;
                $customer['nama'] = $nama;
                $customer['no_hp'] = $no_hp;
                $customer['alamat'] = $alamat;
                $message = '✓ Account information updated successfully!';
                $message_type = 'success';
            } else {
                $message = '✕ Failed to update account information.';
                $message_type = 'error';
            }
        }
    }

    if ($action === 'update_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $password_ok = password_verify($current_password, $customer['password']);
        if (!$password_ok && hash_equals((string)$customer['password'], (string)$current_password)) {
            // Fallback untuk data lama yang mungkin masih tersimpan plain-text.
            $password_ok = true;
        }

        if ($current_password === '' || $new_password === '' || $confirm_password === '') {
            $message = '✕ Please fill in all password fields.';
            $message_type = 'error';
        } elseif (!$password_ok) {
            $message = '✕ Current password is incorrect.';
            $message_type = 'error';
        } elseif (strlen($new_password) < 6) {
            $message = '✕ New password must be at least 6 characters.';
            $message_type = 'error';
        } elseif ($new_password !== $confirm_password) {
            $message = '✕ New password confirmation does not match.';
            $message_type = 'error';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE customer SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $customer_id);
            if ($stmt->execute()) {
                $customer['password'] = $hashed_password;
                $message = '✓ Password updated successfully!';
                $message_type = 'success';
            } else {
                $message = '✕ Failed to update password.';
                $message_type = 'error';
            }
        }
    }
}

// Get orders + total spend
$stmt = $conn->prepare("SELECT 
    o.id, o.tanggal_mulai, o.tanggal_selesai, o.jumlah_hari,
    o.total_harga, o.status_order, o.status_pembayaran, o.created_at,
    f.nama as car_name, f.tahun, f.kategori, f.gambar
FROM customer_orders o
LEFT JOIN fleet f ON o.fleet_id = f.id
WHERE o.customer_id = ?
ORDER BY o.created_at DESC");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$orders_result = $stmt->get_result();
$orders = [];
while ($row = $orders_result->fetch_assoc()) {
    $orders[] = $row;
}

// Calculate total spend for rank
$stmt2 = $conn->prepare("SELECT COALESCE(SUM(total_harga),0) as total_spend FROM customer_orders WHERE customer_id = ? AND status_order != 'cancelled'");
$stmt2->bind_param("i", $customer_id);
$stmt2->execute();
$spend_row = $stmt2->get_result()->fetch_assoc();
$total_spend = (int)$spend_row['total_spend'];

// Rank logic
// Image source uses the web-relative path from the project root.
// In XAMPP it maps to: C:\xampp\htdocs\TesPPW11\assets\*.png
$ranks = [
    ['name' => 'Bronze',   'min' => 0,        'max' => 1000000,  'image' => 'assets/bronze.png',   'color' => '#cd7f32', 'bg' => '#1a0e06'],
    ['name' => 'Silver',   'min' => 1000000,  'max' => 15000000, 'image' => 'assets/silver.png',   'color' => '#c0c0c0', 'bg' => '#111111'],
    ['name' => 'Platinum', 'min' => 15000000, 'max' => 50000000, 'image' => 'assets/platinum.png', 'color' => '#e5e4e2', 'bg' => '#0a0a12'],
    ['name' => 'Diamond',  'min' => 50000000, 'max' => 50000000, 'image' => 'assets/diamond.png',  'color' => '#7ddcff', 'bg' => '#061217'],
];

function render_rank_image(array $rank, string $class = 'rank-image'): string {
    $src = htmlspecialchars($rank['image'] ?? '', ENT_QUOTES, 'UTF-8');
    $name = htmlspecialchars($rank['name'] ?? 'Rank', ENT_QUOTES, 'UTF-8');
    $class = htmlspecialchars($class, ENT_QUOTES, 'UTF-8');
    return '<img src="' . $src . '" alt="' . $name . ' rank" class="' . $class . '">';
}

$current_rank_idx = 0;
foreach ($ranks as $i => $r) {
    if ($total_spend >= $r['min']) $current_rank_idx = $i;
}
$current_rank = $ranks[$current_rank_idx];
$next_rank = $ranks[min($current_rank_idx + 1, count($ranks) - 1)];
$is_max_rank = ($current_rank_idx === count($ranks) - 1);

if (!$is_max_rank) {
    $progress_pct = min(100, round(($total_spend - $current_rank['min']) / ($next_rank['min'] - $current_rank['min']) * 100));
    $spend_to_next = $next_rank['min'] - $total_spend;
} else {
    $progress_pct = 100;
    $spend_to_next = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — Porsche Luxe Drive</title>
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
            padding: 0;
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
            width: 72px;
            height: 72px;
            background: linear-gradient(135deg, #1a1200 0%, #2a1e00 100%);
            border: 2px solid #ffb70040;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
            position: relative;
        }

        .sidebar-avatar svg {
            width: 36px;
            height: 36px;
            stroke: #ffb700;
            stroke-width: 1.5;
            fill: none;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .sidebar-rank-badge {
            position: absolute;
            bottom: -4px;
            right: -4px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            border: 2px solid #050505;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
        }

        .sidebar-name {
            font-size: 0.9rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 3px;
            letter-spacing: 0.5px;
        }

        .sidebar-email {
            font-size: 0.7rem;
            color: #555;
            margin-bottom: 14px;
        }

        .sidebar-rank-label {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 4px 10px;
            border: 1px solid;
        }

        /* ──── rank colors ──── */
        .rank-bronze { color: #cd7f32; border-color: #5a3710; background: #100900; }
        .rank-silver { color: #c0c0c0; border-color: #333; background: #0d0d0d; }
        .rank-diamond { color: #7ddcff; border-color: #113744; background: #061217; }
        .rank-platinum { color: #e5e4e2; border-color: #2a2a3a; background: #0a0a12; }

        .rank-image-inline,
        .rank-image-badge,
        .rank-image-milestone {
            display: inline-block;
            object-fit: contain;
            vertical-align: middle;
        }

        .rank-image-inline {
            width: 16px;
            height: 16px;
            margin-right: 3px;
        }

        .rank-image-badge {
            width: 18px;
            height: 18px;
        }


        .sidebar-nav {
            flex: 1;
            padding: 16px 0;
        }

        .sidebar-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 24px;
            color: #555;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            border-left: 3px solid transparent;
            transition: all 0.2s;
        }

        .sidebar-item:hover { color: #ccc; background: #080808; }
        .sidebar-item.active { color: #ffb700; border-left-color: #ffb700; background: #0a0900; }
        .sidebar-item.logout { color: #442222; margin-top: 4px; }
        .sidebar-item.logout:hover { color: #ff6b6b; background: #0d0000; }

        .sidebar-item svg { width: 16px; height: 16px; flex-shrink: 0; opacity: 0.8; }
        .sidebar-item.active svg { opacity: 1; }

        /* ══════════ MAIN ══════════ */
        .profile-main {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* ── Hero Header ── */
        .profile-hero {
            position: relative;
            height: 200px;
            background: #050505;
            overflow: hidden;
            border-bottom: 1px solid #181818;
        }

        .profile-hero-bg {
            position: absolute;
            inset: 0;
            background: 
                radial-gradient(ellipse 60% 80% at 85% 50%, rgba(255,183,0,0.07) 0%, transparent 70%),
                radial-gradient(ellipse 40% 60% at 15% 50%, rgba(255,100,0,0.04) 0%, transparent 60%);
        }

        .profile-hero-lines {
            position: absolute;
            inset: 0;
            background-image: repeating-linear-gradient(
                90deg,
                transparent,
                transparent 80px,
                rgba(255,183,0,0.02) 80px,
                rgba(255,183,0,0.02) 81px
            );
        }

        .profile-hero-content {
            position: relative;
            z-index: 2;
            height: 100%;
            padding: 0 5%;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            padding-bottom: 32px;
        }

        .profile-hero h1 {
            font-family: 'Oswald', sans-serif;
            font-size: 2.8rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: 3px;
            line-height: 1;
            margin-bottom: 6px;
        }

        .profile-hero h1 span {
            color: #ffb700;
        }

        .profile-hero p {
            color: #555;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
        }

        .breadcrumb {
            position: absolute;
            top: 28px;
            left: 5%;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.7rem;
            color: #444;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .breadcrumb a { color: #444; text-decoration: none; }
        .breadcrumb a:hover { color: #ffb700; }
        .breadcrumb span { color: #ffb700; }

        .btn-edit-profile {
            background: transparent;
            border: 1px solid #2a2a2a;
            color: #888;
            padding: 10px 20px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 1.5px;
            cursor: pointer;
            text-transform: uppercase;
            transition: all 0.2s;
            font-family: 'Montserrat', sans-serif;
        }

        .btn-edit-profile:hover {
            border-color: #ffb700;
            color: #ffb700;
        }

        /* ── Content area ── */
        .profile-content {
            padding: 40px 5%;
            flex: 1;
        }

        .content-section {
            margin-bottom: 48px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #141414;
        }

        .section-title {
            font-family: 'Oswald', sans-serif;
            font-size: 0.85rem;
            font-weight: 700;
            color: #ffb700;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .view-all-link {
            font-size: 0.7rem;
            color: #444;
            text-decoration: none;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: color 0.2s;
        }

        .view-all-link:hover { color: #ffb700; }

        /* ── Personal Info ── */
        .info-grid {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .info-cell {
            background: #0a0a0a;
            border: 1px solid #1e1e1e;
            border-radius: 10px;
            padding: 22px 24px;
            display: flex;
            align-items: center;
            gap: 20px;
            transition: border-color 0.2s;
        }

        .info-cell:hover { border-color: #2e2e2e; }

        .info-cell-icon {
            width: 52px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .info-cell-icon svg {
            width: 34px;
            height: 34px;
            stroke: #ffb700;
            stroke-width: 1.5;
            fill: none;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .info-label {
            font-size: 0.65rem;
            color: #555;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 1rem;
            color: #ddd;
            font-weight: 600;
        }

        /* ── Rank Progress ── */
        .rank-card {
            background: #050505;
            border: 1px solid #181818;
            padding: 32px;
        }

        .rank-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
        }

        .rank-current-info {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .rank-icon-big {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid;
        }

        .rank-icon-big .rank-image-badge {
            width: 42px;
            height: 42px;
        }

        .rank-current-name {
            font-family: 'Oswald', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            letter-spacing: 2px;
            line-height: 1;
        }

        .rank-current-sub {
            font-size: 0.72rem;
            color: #555;
            letter-spacing: 1px;
            margin-top: 4px;
        }

        .rank-total-spend {
            text-align: right;
        }

        .rank-spend-label {
            font-size: 0.65rem;
            color: #444;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .rank-spend-amount {
            font-size: 1.3rem;
            font-weight: 700;
            color: #ffb700;
            font-family: 'Oswald', sans-serif;
        }

        /* Progress bar */
        .rank-progress-area { margin-bottom: 28px; }

        .rank-progress-labels {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .rank-progress-label {
            font-size: 0.68rem;
            color: #555;
            letter-spacing: 1px;
        }

        .rank-progress-label.current { color: #888; }

        .rank-progress-bar-track {
            height: 6px;
            background: #111;
            border-radius: 3px;
            overflow: hidden;
            position: relative;
        }

        .rank-progress-bar-fill {
            height: 100%;
            border-radius: 3px;
            transition: width 1s ease;
            position: relative;
        }

        .rank-progress-bar-fill::after {
            content: '';
            position: absolute;
            top: 0; right: 0;
            width: 4px;
            height: 100%;
            background: rgba(255,255,255,0.4);
            border-radius: 0 3px 3px 0;
        }

        .rank-progress-note {
            font-size: 0.72rem;
            color: #555;
            margin-top: 10px;
        }

        .rank-progress-note strong { color: #aaa; }

        /* Rank milestones */
        .rank-milestones {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1px;
            background: #141414;
            border: 1px solid #141414;
        }

        .milestone-item {
            background: #050505;
            padding: 16px;
            text-align: center;
            position: relative;
        }

        .milestone-item.achieved {
            background: #080800;
        }

        .milestone-item.current-level {
            background: #0a0900;
        }

        .milestone-check {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 0.65rem;
            color: #3a3a3a;
        }

        .milestone-check.done { color: #4caf50; }

        .milestone-icon {
            height: 36px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .rank-image-milestone {
            width: 32px;
            height: 32px;
        }
        .milestone-name {
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .milestone-threshold {
            font-size: 0.65rem;
            color: #444;
        }

        /* ── Bookings Table ── */
        .bookings-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #141414;
        }

        .bookings-table thead {
            background: #080808;
        }

        .bookings-table th {
            padding: 14px 18px;
            text-align: left;
            font-size: 0.65rem;
            color: #444;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            border-bottom: 1px solid #141414;
        }

        .bookings-table td {
            padding: 16px 18px;
            border-bottom: 1px solid #0d0d0d;
            font-size: 0.85rem;
            color: #888;
            vertical-align: middle;
        }

        .bookings-table tr:last-child td { border-bottom: none; }
        .bookings-table tr:hover td { background: #060606; }

        .booking-car-col {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .booking-car-thumb {
            width: 56px;
            height: 42px;
            object-fit: cover;
            border: 1px solid #1c1c1c;
            flex-shrink: 0;
        }

        .booking-car-name {
            color: #ddd;
            font-weight: 600;
            font-size: 0.88rem;
        }

        .booking-car-sub { font-size: 0.7rem; color: #444; margin-top: 2px; }

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            font-size: 0.65rem;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
            border: 1px solid;
        }

        .status-completed { border-color: #0a3030; color: #0dd5aa; background: #010e0e; }
        .status-ongoing   { border-color: #2a1a4a; color: #bb86fc; background: #06010d; }
        .status-cancelled { border-color: #3e0000; color: #ff6b6b; background: #0d0000; }
        .status-pending   { border-color: #3a2e00; color: #ffb700; background: #0a0900; }

        .price-col { color: #ffb700; font-weight: 700; font-family: 'Oswald', sans-serif; font-size: 0.95rem; }

        .empty-state {
            padding: 50px 20px;
            text-align: center;
            color: #333;
            background: #050505;
            border: 1px solid #141414;
        }

        .empty-state p { margin-bottom: 16px; font-size: 0.85rem; }

        /* ── Edit Form ── */
        .edit-section { display: none; }
        .edit-section.active { display: block; }
        .view-section.hidden { display: none; }

        .edit-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 0.65rem;
            font-weight: 700;
            color: #444;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .form-group input {
            width: 100%;
            background: #080808;
            border: 1px solid #1c1c1c;
            color: #fff;
            padding: 12px 14px;
            font-size: 0.88rem;
            font-family: 'Montserrat', sans-serif;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-group input:focus { border-color: #ffb700; }

        .form-buttons {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }

        .btn-save {
            background: #ffb700;
            color: #000;
            border: none;
            padding: 12px 28px;
            font-weight: 800;
            font-size: 0.75rem;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            cursor: pointer;
            transition: background 0.2s;
            font-family: 'Montserrat', sans-serif;
        }

        .btn-save:hover { background: #e6a500; }

        .btn-cancel-edit {
            background: transparent;
            color: #555;
            border: 1px solid #1c1c1c;
            padding: 12px 28px;
            font-weight: 700;
            font-size: 0.75rem;
            letter-spacing: 1.5px;
            cursor: pointer;
            font-family: 'Montserrat', sans-serif;
            transition: all 0.2s;
        }

        .btn-cancel-edit:hover { border-color: #333; color: #888; }

        /* ── Alerts ── */
        .alert {
            padding: 12px 16px;
            margin-bottom: 24px;
            font-size: 0.85rem;
            border-left: 3px solid;
        }

        .alert.success { background: #010e06; border-color: #2d7a4a; color: #4caf50; }
        .alert.error   { background: #0d0000; border-color: #7a2d2d; color: #ff6b6b; }

        /* ══════════ RESPONSIVE ══════════ */
        @media (max-width: 1100px) {
            .profile-wrapper { grid-template-columns: 1fr; }
            .profile-sidebar { position: static; height: auto; flex-direction: row; flex-wrap: wrap; padding: 20px; border-right: none; border-bottom: 1px solid #181818; }
            .sidebar-top { border-bottom: none; border-right: 1px solid #181818; padding: 0 20px 0 0; flex: 0 0 auto; }
            .sidebar-nav { display: flex; flex-direction: row; flex-wrap: wrap; padding: 0; gap: 0; flex: 1; }
            .rank-milestones { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 768px) {
            .edit-form-grid { grid-template-columns: 1fr; }
        }

        /* ── Nav profile icon ── */
        .nav-profile-icon {
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .nav-profile-icon svg {
            width: 16px;
            height: 16px;
            stroke: currentColor;
            stroke-width: 2;
            fill: none;
            stroke-linecap: round;
            stroke-linejoin: round;
            vertical-align: middle;
        }


        /* ══════════ SETTINGS PAGE ══════════ */
        .settings-kicker {
            font-family: 'Oswald', sans-serif;
            color: #ffb700;
            font-size: 0.86rem;
            font-weight: 700;
            letter-spacing: 2.8px;
            text-transform: uppercase;
            margin: 0 0 6px;
        }

        .settings-note {
            color: #6f6f6f;
            font-size: 0.78rem;
            line-height: 1.6;
            margin: 0 0 22px;
        }

        .settings-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.035), rgba(255,255,255,0.012));
            border: 1px solid #232323;
            border-radius: 10px;
            padding: 26px;
            margin-bottom: 12px;
            box-shadow: 0 18px 40px rgba(0,0,0,0.24);
        }

        .settings-card + .settings-card { margin-top: 12px; }

        .settings-card-title {
            font-family: 'Oswald', sans-serif;
            color: #ffb700;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 2.4px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .settings-card-subtitle {
            color: #6b7280;
            font-size: 0.74rem;
            margin-bottom: 18px;
        }

        .settings-field-row {
            display: grid;
            grid-template-columns: 42px 1fr;
            align-items: center;
            gap: 18px;
            background: rgba(255,255,255,0.035);
            border: 1px solid #181818;
            border-radius: 8px;
            padding: 14px 18px;
            margin-bottom: 10px;
            transition: border-color .2s, background .2s;
        }

        .settings-field-row:focus-within,
        .settings-field-row:hover {
            border-color: #2c2c2c;
            background: rgba(255,255,255,0.045);
        }

        .settings-field-icon {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffb700;
        }

        .settings-field-icon svg {
            width: 22px;
            height: 22px;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .settings-field-body {
            min-width: 0;
        }

        .settings-field-label {
            font-size: .68rem;
            color: #8a8a8a;
            letter-spacing: .8px;
            margin-bottom: 5px;
        }

        .settings-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .settings-input,
        .settings-password-input {
            width: 100%;
            background: transparent;
            border: 0;
            color: #fff;
            font-size: .88rem;
            font-weight: 600;
            font-family: 'Montserrat', sans-serif;
            outline: none;
            padding: 2px 42px 2px 0;
        }

        .settings-input::placeholder,
        .settings-password-input::placeholder { color: #565656; font-weight: 500; }

        .settings-readonly {
            color: #7f7f7f;
            cursor: not-allowed;
        }

        .settings-row-action {
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: 1px solid #3a2e00;
            color: #ffb700;
            border-radius: 6px;
            padding: 6px 10px;
            font-size: .66rem;
            font-weight: 800;
            cursor: pointer;
            letter-spacing: .4px;
            transition: all .2s;
        }

        .settings-row-action:hover {
            background: #ffb700;
            color: #000;
            border-color: #ffb700;
        }

        .settings-row-action.eye-toggle {
            border-color: transparent;
            padding: 4px;
            color: #ddd;
        }

        .settings-row-action.eye-toggle:hover {
            background: transparent;
            color: #ffb700;
        }

        .settings-row-action.eye-toggle svg {
            width: 18px;
            height: 18px;
            display: block;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .settings-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 6px;
        }

        .settings-save-btn {
            background: #ffb700;
            color: #000;
            border: 0;
            border-radius: 7px;
            padding: 11px 22px;
            font-family: 'Montserrat', sans-serif;
            font-size: .76rem;
            font-weight: 900;
            letter-spacing: .4px;
            cursor: pointer;
            transition: transform .18s, background .18s;
        }

        .settings-save-btn:hover {
            background: #ffd15c;
            transform: translateY(-1px);
        }

        .settings-danger-btn {
            background: transparent;
            color: #ff4b3e;
            border: 1px solid #7a1e18;
            border-radius: 7px;
            padding: 10px 18px;
            text-decoration: none;
            font-size: .75rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all .2s;
        }

        .settings-danger-btn:hover {
            background: #1a0300;
            border-color: #ff4b3e;
        }

        @media (max-width: 640px) {
            .settings-card { padding: 18px; }
            .settings-field-row { grid-template-columns: 34px 1fr; gap: 12px; padding: 13px; }
            .settings-actions { justify-content: stretch; }
            .settings-save-btn, .settings-danger-btn { width: 100%; justify-content: center; }
        }

    </style>
    <link rel="stylesheet" href="responsive.css">
</head>
<body class="profile-page">
    <!-- NAVBAR -->
    <nav class="navbar">
        <button type="button" class="mobile-menu-toggle" onclick="toggleMobileMenu(true)" aria-label="Open navigation menu" aria-controls="profileMobileDrawer" aria-expanded="false">
            <span></span>
            <span></span>
            <span></span>
        </button>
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

    <div class="mobile-menu-overlay" id="profileMobileOverlay" onclick="toggleMobileMenu(false)"></div>
    <aside class="mobile-menu-drawer" id="profileMobileDrawer" aria-hidden="true">
        <div class="mobile-menu-head">
            <div>
                <span class="mobile-menu-label">Navigation</span>
                <strong>Menu</strong>
            </div>
            <button type="button" class="mobile-menu-close" onclick="toggleMobileMenu(false)" aria-label="Close navigation menu">×</button>
        </div>

        <div class="mobile-menu-user">
            <div class="mobile-menu-avatar">
                <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </div>
            <div class="mobile-menu-user-text">
                <strong><?php echo htmlspecialchars($customer['nama']); ?></strong>
                <span><?php echo htmlspecialchars($customer['email']); ?></span>
                <em><?php echo render_rank_image($current_rank, 'rank-image-inline'); ?> <?php echo htmlspecialchars($current_rank['name']); ?></em>
            </div>
        </div>

        <nav class="mobile-drawer-nav">
            <a href="index.php">
                <svg viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5V21H5v-7h14"/></svg>
                Home
            </a>
            <a href="Fleet/fleet.php">
                <svg viewBox="0 0 24 24"><path d="M3 13l2-5h14l2 5"/><path d="M5 13h14v6H5z"/><circle cx="7.5" cy="18" r="1"/><circle cx="16.5" cy="18" r="1"/></svg>
                Fleet
            </a>
            <div class="mobile-menu-divider"></div>
            <a href="profile.php" class="<?php echo $active_menu === 'profile' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                My Profile
            </a>
            <a href="profile.php?tab=bookings" class="<?php echo $active_menu === 'bookings' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                My Bookings
            </a>
            <a href="favorites.php">
                <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l7.78-7.78a5.5 5.5 0 0 0 1.06-8.84z"/></svg>
                My Favorite
            </a>
            <a href="profile.php?tab=settings" class="<?php echo $active_menu === 'settings' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                Settings
            </a>
            <a href="Login/logout.php" class="logout-link">
                <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16,17 21,12 16,7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Logout
            </a>
        </nav>
    </aside>

    <div class="profile-wrapper">
        <!-- SIDEBAR -->
        <aside class="profile-sidebar">
            <div class="sidebar-top">
                <div class="sidebar-avatar">
                    <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <div class="sidebar-rank-badge" style="background:<?php echo $current_rank['bg']; ?>; border-color: <?php echo $current_rank['color']; ?>20;">
                        <?php echo render_rank_image($current_rank, 'rank-image-badge'); ?>
                    </div>
                </div>
                <div class="sidebar-name"><?php echo htmlspecialchars($customer['nama']); ?></div>
                <div class="sidebar-email"><?php echo htmlspecialchars($customer['email']); ?></div>
                <div class="sidebar-rank-label rank-<?php echo strtolower($current_rank['name']); ?>">
                    <?php echo render_rank_image($current_rank, 'rank-image-badge'); ?> <?php echo $current_rank['name']; ?>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="profile.php" class="sidebar-item <?php echo $active_menu === 'profile' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                    My Profile
                </a>
                <a href="?tab=bookings" class="sidebar-item <?php echo $active_menu === 'bookings' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    My Bookings
                </a>
                <a href="favorites.php" class="sidebar-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    My Favorites
                </a>
                <a href="?tab=settings" class="sidebar-item <?php echo $active_menu === 'settings' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    Settings
                </a>
                <a href="Login/logout.php" class="sidebar-item logout">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16,17 21,12 16,7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Log Out
                </a>
            </nav>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="profile-main">
            <!-- HERO -->
            <div class="profile-hero">
                <div class="profile-hero-bg"></div>
                <div class="profile-hero-lines"></div>
                <div class="breadcrumb">
                    <a href="index.php">Home</a>
                    <span>›</span>
                    <span><?php echo $active_menu === 'settings' ? 'Settings' : ($active_menu === 'bookings' ? 'Bookings' : 'Profile'); ?></span>
                </div>
                <div class="profile-hero-content">
                    <div>
                        <?php if ($active_menu === 'settings'): ?>
                            <h1>SET<span>TINGS</span></h1>
                            <p>Manage your account settings and security preferences.</p>
                        <?php elseif ($active_menu === 'bookings'): ?>
                            <h1>MY <span>BOOKINGS</span></h1>
                            <p>Track your Porsche reservations and rental history.</p>
                        <?php else: ?>
                            <h1>MY <span>PROFILE</span></h1>
                            <p>Manage your personal information and account preferences.</p>
                        <?php endif; ?>
                    </div>
                    <?php if ($active_menu === 'profile'): ?>
                        <button class="btn-edit-profile" onclick="toggleEditMode()">✎ &nbsp;EDIT PROFILE</button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="profile-content">
                <?php if (!empty($message)): ?>
                    <div class="alert <?php echo $message_type; ?>"><?php echo $message; ?></div>
                <?php endif; ?>

                <?php if ($active_menu === 'settings'): ?>
                <!-- ── SETTINGS PAGE ── -->
                <div class="content-section">
                    <p class="settings-kicker">Account Settings</p>
                    <p class="settings-note">Manage your personal information and account security. Changes are saved directly to your database account.</p>

                    <div class="settings-card">
                        <div class="settings-card-title">Personal Information</div>
                        <div class="settings-card-subtitle">Update your full name and phone number.</div>

                        <form method="POST" action="profile.php?tab=settings">
                            <input type="hidden" name="action" value="update_settings_info">

                            <div class="settings-field-row">
                                <div class="settings-field-icon">
                                    <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                </div>
                                <div class="settings-field-body">
                                    <div class="settings-field-label">Full Name</div>
                                    <div class="settings-input-wrap">
                                        <input class="settings-input" id="settingsFullName" type="text" name="nama" value="<?php echo htmlspecialchars($customer['nama']); ?>" required>
                                        <button class="settings-row-action" type="button" onclick="focusSettingsInput('settingsFullName')">Edit</button>
                                    </div>
                                </div>
                            </div>

                            <div class="settings-field-row">
                                <div class="settings-field-icon">
                                    <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 1.27h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L7.91 8.91a16 16 0 0 0 6 6l.91-.91a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                </div>
                                <div class="settings-field-body">
                                    <div class="settings-field-label">Phone Number</div>
                                    <div class="settings-input-wrap">
                                        <input class="settings-input" id="settingsPhone" type="tel" name="no_hp" value="<?php echo htmlspecialchars($customer['no_hp'] ?? ''); ?>" placeholder="Enter phone number">
                                        <button class="settings-row-action" type="button" onclick="focusSettingsInput('settingsPhone')">Edit</button>
                                    </div>
                                </div>
                            </div>

                            <div class="settings-field-row">
                                <div class="settings-field-icon">
                                    <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                                </div>
                                <div class="settings-field-body">
                                    <div class="settings-field-label">Email Address</div>
                                    <div class="settings-input-wrap">
                                        <input class="settings-input settings-readonly" type="email" value="<?php echo htmlspecialchars($customer['email']); ?>" readonly disabled>
                                    </div>
                                </div>
                            </div>

                            <div class="settings-actions">
                                <button type="submit" class="settings-save-btn">Save Information</button>
                            </div>
                        </form>
                    </div>

                    <div class="settings-card">
                        <div class="settings-card-title">Change Password</div>
                        <div class="settings-card-subtitle">Update your password to keep your account secure.</div>

                        <form method="POST" action="profile.php?tab=settings">
                            <input type="hidden" name="action" value="update_password">

                            <div class="settings-field-row">
                                <div class="settings-field-icon">
                                    <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                </div>
                                <div class="settings-field-body">
                                    <div class="settings-field-label">Current Password</div>
                                    <div class="settings-input-wrap">
                                        <input class="settings-password-input" type="password" name="current_password" id="currentPassword" placeholder="Enter your current password" autocomplete="current-password" required>
                                        <button class="settings-row-action eye-toggle" type="button" onclick="togglePasswordField('currentPassword')" aria-label="Show password">
                                            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="settings-field-row">
                                <div class="settings-field-icon">
                                    <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                </div>
                                <div class="settings-field-body">
                                    <div class="settings-field-label">New Password</div>
                                    <div class="settings-input-wrap">
                                        <input class="settings-password-input" type="password" name="new_password" id="newPassword" placeholder="Enter your new password" autocomplete="new-password" required>
                                        <button class="settings-row-action eye-toggle" type="button" onclick="togglePasswordField('newPassword')" aria-label="Show password">
                                            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="settings-field-row">
                                <div class="settings-field-icon">
                                    <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                </div>
                                <div class="settings-field-body">
                                    <div class="settings-field-label">Confirm New Password</div>
                                    <div class="settings-input-wrap">
                                        <input class="settings-password-input" type="password" name="confirm_password" id="confirmPassword" placeholder="Confirm your new password" autocomplete="new-password" required>
                                        <button class="settings-row-action eye-toggle" type="button" onclick="togglePasswordField('confirmPassword')" aria-label="Show password">
                                            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="settings-actions">
                                <button type="submit" class="settings-save-btn">Update Password</button>
                            </div>
                        </form>
                    </div>

                    <div class="settings-card">
                        <div class="settings-card-title">Account Security</div>
                        <div class="settings-card-subtitle">Manage your account security and session.</div>
                        <div class="settings-field-row">
                            <div class="settings-field-icon">
                                <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            </div>
                            <div class="settings-field-body">
                                <div class="settings-field-label">Log Out Session</div>
                                <div class="settings-input-wrap">
                                    <span class="settings-input settings-readonly">Sign out from your current account session.</span>
                                    <a href="Login/logout.php" class="settings-danger-btn">Log Out</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php elseif ($active_menu === 'bookings'): ?>

                <!-- ── BOOKINGS ONLY ── -->
                <div class="content-section">
                    <div class="section-header">
                        <div class="section-title">Booking History</div>
                        <a href="Fleet/fleet.php" class="view-all-link">Book Another →</a>
                    </div>

                    <?php if (empty($orders)): ?>
                        <div class="empty-state">
                            <p>No bookings yet. Start with our exclusive fleet.</p>
                            <a href="Fleet/fleet.php" style="color:#ffb700;font-size:0.8rem;font-weight:700;text-decoration:none;letter-spacing:1px;">BROWSE FLEET →</a>
                        </div>
                    <?php else: ?>
                        <table class="bookings-table">
                            <thead>
                                <tr>
                                    <th>Vehicle</th>
                                    <th>Pick-up</th>
                                    <th>Return</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order):
                                    $pickup = new DateTime($order['tanggal_mulai']);
                                    $return_d = new DateTime($order['tanggal_selesai']);
                                ?>
                                <tr>
                                    <td>
                                        <div class="booking-car-col">
                                            <?php if (!empty($order['gambar']) && file_exists(__DIR__ . '/' . $order['gambar'])): ?>
                                                <img src="<?php echo htmlspecialchars($order['gambar']); ?>" alt="Car" class="booking-car-thumb">
                                            <?php else: ?>
                                                <div class="booking-car-thumb" style="background:#080808;display:flex;align-items:center;justify-content:center;color:#222;font-size:0.6rem;">NO IMG</div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="booking-car-name"><?php echo htmlspecialchars($order['car_name']); ?></div>
                                                <div class="booking-car-sub"><?php echo $order['tahun']; ?> · <?php echo strtoupper($order['kategori']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $pickup->format('d M Y'); ?></td>
                                    <td><?php echo $return_d->format('d M Y'); ?></td>
                                    <td><span class="price-col">IDR <?php echo number_format($order['total_harga'] / 1000000, 1); ?>M</span></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($order['status_order']); ?>">
                                            <?php echo strtoupper($order['status_order']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <?php else: ?>

                <!-- ── PERSONAL INFORMATION ── -->
                <div class="content-section">
                    <div class="section-header">
                        <div class="section-title">Personal Information</div>
                    </div>

                    <!-- VIEW MODE -->
                    <div class="view-section">
                        <div class="info-grid">
                            <div class="info-cell">
                                <div class="info-cell-icon">
                                    <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                </div>
                                <div>
                                    <div class="info-label">Full Name</div>
                                    <div class="info-value"><?php echo htmlspecialchars($customer['nama']); ?></div>
                                </div>
                            </div>
                            <div class="info-cell">
                                <div class="info-cell-icon">
                                    <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                                </div>
                                <div>
                                    <div class="info-label">Email Address</div>
                                    <div class="info-value"><?php echo htmlspecialchars($customer['email']); ?></div>
                                </div>
                            </div>
                            <div class="info-cell">
                                <div class="info-cell-icon">
                                    <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 1.27h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L7.91 8.91a16 16 0 0 0 6 6l.91-.91a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                </div>
                                <div>
                                    <div class="info-label">Phone Number</div>
                                    <div class="info-value"><?php echo !empty($customer['no_hp']) ? htmlspecialchars($customer['no_hp']) : '—'; ?></div>
                                </div>
                            </div>
                            <div class="info-cell">
                                <div class="info-cell-icon">
                                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><polyline points="9,16 11,18 15,14"/></svg>
                                </div>
                                <div>
                                    <div class="info-label">Member Since</div>
                                    <div class="info-value"><?php echo (new DateTime($customer['created_at']))->format('d F Y'); ?></div>
                                </div>
                            </div>
                            <div class="info-cell">
                                <div class="info-cell-icon">
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                                </div>
                                <div>
                                    <div class="info-label">Country</div>
                                    <div class="info-value">Indonesia</div>
                                </div>
                            </div>
                            <div class="info-cell">
                                <div class="info-cell-icon">
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M12 14c-4 0-7 1.5-7 3.5V19h14v-1.5c0-2-3-3.5-7-3.5z"/><path d="M15.5 20.5l1.5 1.5 3-3" stroke-width="1.8"/></svg>
                                </div>
                                <div>
                                    <div class="info-label">Address</div>
                                    <div class="info-value"><?php echo !empty($customer['alamat']) ? htmlspecialchars($customer['alamat']) : 'Indonesia'; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- EDIT MODE -->
                    <div class="edit-section">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_profile">
                            <div class="edit-form-grid">
                                <div class="form-group">
                                    <label>Full Name</label>
                                    <input type="text" name="nama" value="<?php echo htmlspecialchars($customer['nama']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Phone Number</label>
                                    <input type="tel" name="no_hp" value="<?php echo htmlspecialchars($customer['no_hp'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Address</label>
                                <input type="text" name="alamat" value="<?php echo htmlspecialchars($customer['alamat'] ?? ''); ?>">
                            </div>
                            <div class="form-buttons">
                                <button type="submit" class="btn-save">Save Changes</button>
                                <button type="button" class="btn-cancel-edit" onclick="toggleEditMode()">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- ── MEMBERSHIP RANK ── -->
                <div class="content-section">
                    <div class="section-header">
                        <div class="section-title">Membership Rank</div>
                        <?php if (!$is_max_rank): ?>
                            <span style="font-size:0.7rem;color:#444;letter-spacing:1px;">SPEND MORE · UNLOCK MORE</span>
                        <?php endif; ?>
                    </div>

                    <div class="rank-card">
                        <div class="rank-card-top">
                            <div class="rank-current-info">
                                <div class="rank-icon-big" style="background:<?php echo $current_rank['bg']; ?>;border-color:<?php echo $current_rank['color']; ?>40;">
                                    <?php echo render_rank_image($current_rank, 'rank-image-badge'); ?>
                                </div>
                                <div>
                                    <div class="rank-current-name" style="color:<?php echo $current_rank['color']; ?>">
                                        <?php echo strtoupper($current_rank['name']); ?>
                                    </div>
                                    <div class="rank-current-sub">
                                        <?php if ($is_max_rank): ?>
                                            Highest rank — you've reached the top
                                        <?php else: ?>
                                            Next level: <strong style="color:#888"><?php echo $next_rank['name']; ?></strong>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="rank-total-spend">
                                <div class="rank-spend-label">Total Spend</div>
                                <div class="rank-spend-amount">IDR <?php echo number_format($total_spend / 1000000, 1); ?>M</div>
                            </div>
                        </div>

                        <?php if (!$is_max_rank): ?>
                        <div class="rank-progress-area">
                            <div class="rank-progress-labels">
                                <span class="rank-progress-label current"><?php echo $current_rank['name']; ?> (current)</span>
                                <span class="rank-progress-label"><?php echo $progress_pct; ?>%</span>
                                <span class="rank-progress-label"><?php echo $next_rank['name']; ?></span>
                            </div>
                            <div class="rank-progress-bar-track">
                                <div class="rank-progress-bar-fill" style="width:<?php echo $progress_pct; ?>%;background:linear-gradient(90deg,<?php echo $current_rank['color']; ?>80,<?php echo $current_rank['color']; ?>);"></div>
                            </div>
                            <div class="rank-progress-note">
                                Spend <strong>IDR <?php echo number_format($spend_to_next / 1000000, 1); ?>M</strong> more to reach <?php echo $next_rank['name']; ?> rank
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="rank-progress-area">
                            <div class="rank-progress-bar-track">
                                <div class="rank-progress-bar-fill" style="width:100%;background:linear-gradient(90deg,<?php echo $current_rank['color']; ?>80,<?php echo $current_rank['color']; ?>);"></div>
                            </div>
                            <div class="rank-progress-note">
                                <strong style="color:<?php echo $current_rank['color']; ?>"><?php echo htmlspecialchars($current_rank['name']); ?> achieved.</strong> You're in the elite tier.
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="rank-milestones">
                            <?php foreach ($ranks as $i => $r): 
                                $achieved = ($total_spend >= $r['min']);
                                $is_current = ($i === $current_rank_idx);
                            ?>
                            <div class="milestone-item <?php echo $achieved ? 'achieved' : ''; ?> <?php echo $is_current ? 'current-level' : ''; ?>">
                                <div class="milestone-check <?php echo $achieved ? 'done' : ''; ?>">
                                    <?php echo $achieved ? '✓' : '○'; ?>
                                </div>
                                <div class="milestone-icon"><?php echo render_rank_image($r, 'rank-image-milestone'); ?></div>
                                <div class="milestone-name" style="color:<?php echo $achieved ? $r['color'] : '#333'; ?>">
                                    <?php echo $r['name']; ?>
                                </div>
                                <div class="milestone-threshold">
                                    <?php echo $r['min'] === 0 ? 'Starting rank' : 'IDR ' . number_format($r['min']/1000000, 0) . 'M spend'; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- ── RECENT BOOKINGS ── -->
                <div class="content-section">
                    <div class="section-header">
                        <div class="section-title">Recent Bookings</div>
                        <?php if (count($orders) > 5): ?>
                            <a href="?tab=bookings" class="view-all-link">View All →</a>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($orders)): ?>
                        <div class="empty-state">
                            <p>No bookings yet. Start with our exclusive fleet.</p>
                            <a href="Fleet/fleet.php" style="color:#ffb700;font-size:0.8rem;font-weight:700;text-decoration:none;letter-spacing:1px;">BROWSE FLEET →</a>
                        </div>
                    <?php else: ?>
                        <table class="bookings-table">
                            <thead>
                                <tr>
                                    <th>Vehicle</th>
                                    <th>Pick-up</th>
                                    <th>Return</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($orders, 0, 5) as $order):
                                    $pickup = new DateTime($order['tanggal_mulai']);
                                    $return_d = new DateTime($order['tanggal_selesai']);
                                ?>
                                <tr>
                                    <td>
                                        <div class="booking-car-col">
                                            <?php if (!empty($order['gambar']) && file_exists(__DIR__ . '/' . $order['gambar'])): ?>
                                                <img src="<?php echo htmlspecialchars($order['gambar']); ?>" alt="Car" class="booking-car-thumb">
                                            <?php else: ?>
                                                <div class="booking-car-thumb" style="background:#080808;display:flex;align-items:center;justify-content:center;color:#222;font-size:0.6rem;">NO IMG</div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="booking-car-name"><?php echo htmlspecialchars($order['car_name']); ?></div>
                                                <div class="booking-car-sub"><?php echo $order['tahun']; ?> · <?php echo strtoupper($order['kategori']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $pickup->format('d M Y'); ?></td>
                                    <td><?php echo $return_d->format('d M Y'); ?></td>
                                    <td><span class="price-col">IDR <?php echo number_format($order['total_harga'] / 1000000, 1); ?>M</span></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($order['status_order']); ?>">
                                            <?php echo strtoupper($order['status_order']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <?php endif; ?>
            </div><!-- /profile-content -->
        </main>
    </div>

    <script>
        function toggleEditMode() {
            const viewSection = document.querySelector('.view-section');
            const editSection = document.querySelector('.edit-section');
            if (!viewSection || !editSection) return;
            viewSection.classList.toggle('hidden');
            editSection.classList.toggle('active');
        }

        function focusSettingsInput(id) {
            const input = document.getElementById(id);
            if (!input) return;
            input.focus();
            if (typeof input.select === 'function') input.select();
        }

        function togglePasswordField(id) {
            const input = document.getElementById(id);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            input.focus();
        }

        function toggleMobileMenu(open) {
            document.body.classList.toggle('mobile-menu-open', open);
            const drawer = document.getElementById('profileMobileDrawer');
            const toggle = document.querySelector('.mobile-menu-toggle');
            if (drawer) drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
            if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') toggleMobileMenu(false);
        });
    </script>

    <?php include 'footer.php'; ?>
</body>
</html>
