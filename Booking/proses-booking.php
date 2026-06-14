<?php
// proses-booking.php — Process booking form submission
session_start();
require_once __DIR__ . '/../config.php';

// Check if user is logged in
if (empty($_SESSION['customer_id'])) {
    header('Location: ../Login/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../Fleet/fleet.php');
    exit;
}

$customer_id = $_SESSION['customer_id'];
$fleet_id = isset($_POST['fleet_id']) ? (int)$_POST['fleet_id'] : null;
$pickup_date = trim($_POST['pickup_date'] ?? '');
$pickup_time = trim($_POST['pickup_time'] ?? '');
$return_date = trim($_POST['return_date'] ?? '');
$return_time = trim($_POST['return_time'] ?? '');
$pickup_location = trim($_POST['pickup_location'] ?? '');
$return_location = trim($_POST['return_location'] ?? '');
$license_number = trim($_POST['license_number'] ?? '');
$country = trim($_POST['country'] ?? '');
$addons = isset($_POST['addons']) ? $_POST['addons'] : [];

// Validation
if (!$fleet_id || empty($pickup_date) || empty($return_date) || empty($license_number) || empty($country)) {
    header('Location: booking.php?car_id=' . $fleet_id . '&error=empty');
    exit;
}

// Validate dates
$pickup = new DateTime($pickup_date);
$return = new DateTime($return_date);

if ($return <= $pickup) {
    header('Location: booking.php?car_id=' . $fleet_id . '&error=invalid_date');
    exit;
}

// Calculate number of days
$interval = $return->diff($pickup);
$days = $interval->days;

// Get car details
$stmt = $conn->prepare("SELECT harga_hari FROM fleet WHERE id = ?");
$stmt->bind_param("i", $fleet_id);
$stmt->execute();
$car_result = $stmt->get_result();

if ($car_result->num_rows === 0) {
    header('Location: ../Fleet/fleet.php');
    exit;
}

$car = $car_result->fetch_assoc();
$harga_per_hari = $car['harga_hari'];

// Calculate add-ons total
$addons_total = 0;
$addons_list = [];
$valid_addons = ['additional_driver' => 200000, 'premium_insurance' => 500000, 'gps_navigation' => 150000];

foreach ($addons as $addon_key) {
    if (isset($valid_addons[$addon_key])) {
        $addons_total += $valid_addons[$addon_key];
        $addons_list[] = $addon_key;
    }
}

// Calculate total price
$total_harga = ($harga_per_hari * $days) + $addons_total;

// Insert into customer_orders
$stmt = $conn->prepare("INSERT INTO customer_orders 
    (customer_id, fleet_id, tanggal_mulai, tanggal_selesai, jumlah_hari, 
     harga_per_hari, total_harga, status_pembayaran, status_order, catatan, 
     pickup_location, return_location, pickup_time, return_time, license_number, country, addons_selected) 
    VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', ?, ?, ?, ?, ?, ?, ?, ?)");

$addons_json = json_encode($addons_list);
$notes = 'License: ' . $license_number . ' | Location: ' . $pickup_location . ' to ' . $return_location;

$stmt->bind_param(
    "iissiiissssssss",
    $customer_id, $fleet_id, $pickup_date, $return_date, $days,
    $harga_per_hari, $total_harga, $notes,
    $pickup_location, $return_location, $pickup_time, $return_time, $license_number, $country, $addons_json
);

if ($stmt->execute()) {
    $order_id = $stmt->insert_id;
    header('Location: booking-confirmation.php?order_id=' . $order_id);
    exit;
} else {
    header('Location: booking.php?car_id=' . $fleet_id . '&error=db');
    exit;
}
