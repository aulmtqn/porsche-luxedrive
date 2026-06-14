<?php
// proses-signup.php — Register customer baru ke database
session_start();
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$nama             = trim($_POST['nama']             ?? '');
$email            = trim($_POST['email']            ?? '');
$no_hp            = trim($_POST['no_hp']            ?? '');
$password         = $_POST['password']         ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';

// ── Validasi field wajib ──
if (empty($nama) || empty($email) || empty($password)) {
    $qs = http_build_query([
        'signup_error' => 'empty',
        'v_nama'       => $nama,
        'v_email'      => $email,
        'v_no_hp'      => $no_hp,
    ]);
    header("Location: ../index.php?$qs#home");
    exit;
}

// ── Validasi password cocok ──
if ($password !== $password_confirm) {
    $qs = http_build_query([
        'signup_error' => 'password_mismatch',
        'v_nama'       => $nama,
        'v_email'      => $email,
        'v_no_hp'      => $no_hp,
    ]);
    header("Location: ../index.php?$qs#home");
    exit;
}

// ── Cek email sudah terdaftar ──
$check = $conn->prepare("SELECT id FROM customer WHERE email = ?");
$check->bind_param('s', $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    $qs = http_build_query([
        'signup_error' => 'email_taken',
        'v_nama'       => $nama,
        'v_email'      => $email,
        'v_no_hp'      => $no_hp,
    ]);
    header("Location: ../index.php?$qs#home");
    exit;
}
$check->close();

// ── Hash password & insert ──
$hashed = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "INSERT INTO customer (nama, email, password, no_hp, status) VALUES (?, ?, ?, ?, 'active')"
);
$stmt->bind_param('ssss', $nama, $email, $hashed, $no_hp);

if ($stmt->execute()) {
    // Registrasi berhasil → arahkan ke halaman login dengan pesan sukses
    header("Location: login.php?registered=1&email=" . urlencode($email));
    exit;
} else {
    $qs = http_build_query([
        'signup_error' => 'db',
        'v_nama'       => $nama,
        'v_email'      => $email,
        'v_no_hp'      => $no_hp,
    ]);
    header("Location: ../index.php?$qs#home");
    exit;
}