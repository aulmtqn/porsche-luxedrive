<?php
// proses-clear-favorites.php — Remove ALL favorites for the logged-in customer
session_start();
require_once 'config.php';

if (empty($_SESSION['customer_id'])) {
    header('Location: Login/login.php');
    exit;
}

$customer_id = $_SESSION['customer_id'];

$stmt = $conn->prepare("DELETE FROM favorites WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();

header('Location: favorites.php');
exit;
?>