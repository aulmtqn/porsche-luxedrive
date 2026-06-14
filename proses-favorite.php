<?php
session_start();
include 'config.php';

if (!isset($_SESSION['customer_id'])) {
    echo "<script>
            alert('Silakan login terlebih dahulu untuk menambahkan ke favorit!'); 
            window.location.href='Login/login.php';
          </script>";
    exit;
}

$customer_id = $_SESSION['customer_id'];
$fleet_id = $_POST['fleet_id'];

// Cek apakah mobil ini sudah difavoritkan sebelumnya
$check_query = "SELECT * FROM favorites WHERE customer_id = '$customer_id' AND fleet_id = '$fleet_id'";
$result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($result) > 0) {
    // Jika sudah ada, UNFAVORITE (hapus data)
    $delete_query = "DELETE FROM favorites WHERE customer_id = '$customer_id' AND fleet_id = '$fleet_id'";
    mysqli_query($conn, $delete_query);
} else {
    // Jika belum ada, tambahkan ke FAVORITE
    $insert_query = "INSERT INTO favorites (customer_id, fleet_id) VALUES ('$customer_id', '$fleet_id')";
    mysqli_query($conn, $insert_query);
}

// Redirect: kalau dari favorites page, balik ke sana
$referer = $_SERVER['HTTP_REFERER'] ?? 'Fleet/fleet.php';
if (strpos($referer, 'favorites.php') !== false) {
    header("Location: favorites.php");
} else {
    header("Location: " . $referer);
}
exit;
?>