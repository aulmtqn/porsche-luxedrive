<?php
// proses-login.php — Login untuk admin DAN customer
session_start();
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$email    = trim($_POST['email']    ?? '');
$password = trim($_POST['password'] ?? '');
$redirect = trim($_POST['redirect'] ?? '');

function safe_login_redirect_target($redirect) {
    $redirect = trim((string)$redirect);
    if ($redirect === '' || $redirect === 'contact') {
        return '';
    }
    if (preg_match('/^(https?:)?\/\//i', $redirect)) {
        return '';
    }
    return $redirect;
}

if (empty($email) || empty($password)) {
    $emptyTarget = ($redirect === 'contact') ? 'login.php?next=contact&error=empty#contact-support' : 'login.php?error=empty';
    header('Location: ' . $emptyTarget);
    exit;
}

// ── 1. Cek tabel admin dulu ──────────────────────────────
$stmt = $conn->prepare("SELECT id, nama, email, password FROM admin WHERE email = ?");
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $admin = $result->fetch_assoc();
    $valid = ($password === $admin['password']) ||
             password_verify($password, $admin['password']);

    if ($valid) {
        $_SESSION['admin_id']    = $admin['id'];
        $_SESSION['admin_nama']  = $admin['nama'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['logged_in']   = true;

        $target = ($redirect === 'contact') ? 'login.php?contact=ready#contact-support' : '../Admin/admin-fleet.php';
        header('Location: ' . $target);
        exit;
    }
}

// ── 2. Cek tabel customer ────────────────────────────────
$stmt2 = $conn->prepare("SELECT id, nama, email, password FROM customer WHERE email = ? AND status = 'active'");
$stmt2->bind_param('s', $email);
$stmt2->execute();
$result2 = $stmt2->get_result();

if ($result2->num_rows === 1) {
    $customer = $result2->fetch_assoc();

    if (password_verify($password, $customer['password'])) {
        $_SESSION['customer_id']    = $customer['id'];
        $_SESSION['customer_nama']  = $customer['nama'];
        $_SESSION['customer_email'] = $customer['email'];
        $_SESSION['logged_in_customer'] = true;

        $safeRedirect = safe_login_redirect_target($redirect);
        $target = ($redirect === 'contact') ? 'login.php?contact=ready#contact-support' : ($safeRedirect !== '' ? $safeRedirect : '../Fleet/fleet.php');
        header('Location: ' . $target);
        exit;
    }
}

// ── Tidak ada yang cocok ─────────────────────────────────
$invalidTarget = ($redirect === 'contact') ? 'login.php?next=contact&error=invalid#contact-support' : 'login.php?error=invalid';
header('Location: ' . $invalidTarget);
exit;