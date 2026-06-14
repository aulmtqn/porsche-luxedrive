<?php
// proses-pesan.php — Simpan pesan kontak ke database
session_start();
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php?next=contact#contact-support');
    exit;
}

$is_customer = !empty($_SESSION['logged_in_customer']) && !empty($_SESSION['customer_id']);
$is_admin    = !empty($_SESSION['logged_in']) && !empty($_SESSION['admin_id']);

// Fitur kirim pesan hanya boleh dipakai setelah login.
if (!$is_customer && !$is_admin) {
    header('Location: login.php?next=contact&contact=login_required#contact-support');
    exit;
}

// Nama dan email sengaja TIDAK diambil dari POST.
// Jadi walaupun input HTML dimanipulasi, data yang masuk database tetap dari akun yang login.
$name  = '';
$email = '';

if ($is_customer) {
    $customer_id = (int) $_SESSION['customer_id'];
    $stmtAccount = $conn->prepare("SELECT nama, email FROM customer WHERE id = ? AND status = 'active' LIMIT 1");
    if ($stmtAccount) {
        $stmtAccount->bind_param('i', $customer_id);
        $stmtAccount->execute();
        $accountResult = $stmtAccount->get_result();
        if ($accountResult && $accountResult->num_rows === 1) {
            $account = $accountResult->fetch_assoc();
            $name  = trim($account['nama'] ?? '');
            $email = trim($account['email'] ?? '');
            $_SESSION['customer_nama']  = $name;
            $_SESSION['customer_email'] = $email;
        }
        $stmtAccount->close();
    }
} elseif ($is_admin) {
    $admin_id = (int) $_SESSION['admin_id'];
    $stmtAccount = $conn->prepare("SELECT nama, email FROM admin WHERE id = ? LIMIT 1");
    if ($stmtAccount) {
        $stmtAccount->bind_param('i', $admin_id);
        $stmtAccount->execute();
        $accountResult = $stmtAccount->get_result();
        if ($accountResult && $accountResult->num_rows === 1) {
            $account = $accountResult->fetch_assoc();
            $name  = trim($account['nama'] ?? '');
            $email = trim($account['email'] ?? '');
            $_SESSION['admin_nama']  = $name;
            $_SESSION['admin_email'] = $email;
        }
        $stmtAccount->close();
    }
}

// Fallback aman jika query akun gagal.
if ($name === '') {
    $name = trim($is_customer ? ($_SESSION['customer_nama'] ?? '') : ($_SESSION['admin_nama'] ?? ''));
}
if ($email === '') {
    $email = trim($is_customer ? ($_SESSION['customer_email'] ?? '') : ($_SESSION['admin_email'] ?? ''));
}

$pesan_user = trim($_POST['pesan'] ?? '');

if ($pesan_user === '') {
    header('Location: login.php?contact=empty#contact-support');
    exit;
}

if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: login.php?contact=account_invalid#contact-support');
    exit;
}

$stmt = $conn->prepare("INSERT INTO pesan (nama, email, pesan) VALUES (?, ?, ?)");
if (!$stmt) {
    header('Location: login.php?contact=failed#contact-support');
    exit;
}

$stmt->bind_param('sss', $name, $email, $pesan_user);

if ($stmt->execute()) {
    header('Location: login.php?contact=sent#contact-support');
    exit;
}

header('Location: login.php?contact=failed#contact-support');
exit;
?>
