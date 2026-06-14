<?php
session_start();
require_once __DIR__ . '/../config.php';

$is_admin_logged_in    = !empty($_SESSION['logged_in']) && !empty($_SESSION['admin_id']);
$is_customer_logged_in = !empty($_SESSION['logged_in_customer']) && !empty($_SESSION['customer_id']);
$is_any_logged_in      = $is_admin_logged_in || $is_customer_logged_in;

$contact_status     = $_GET['contact'] ?? '';
$is_support_request = (($_GET['next'] ?? '') === 'contact') || $contact_status !== '';

// Kalau admin sudah login dan tidak sedang membuka support, langsung ke admin panel.
if ($is_admin_logged_in && !$is_support_request) {
    header("Location: ../Admin/admin-fleet.php");
    exit;
}

$error      = $_GET["error"]      ?? "";
$registered = $_GET["registered"] ?? "";
$reg_email  = htmlspecialchars($_GET["email"] ?? "", ENT_QUOTES, 'UTF-8');

$login_redirect_to_contact = (($_GET['next'] ?? '') === 'contact') || $contact_status === 'login_required';
$redirect_param = trim($_GET['redirect'] ?? '');
if ($redirect_param !== '' && preg_match('/^(https?:)?\/\//i', $redirect_param)) {
    $redirect_param = '';
}

$logged_name = '';
$logged_email = '';

// Ambil nama dan email langsung dari akun yang sedang login.
// Field Contact Support hanya tampilan, data yang disimpan tetap dari akun login.
if ($is_customer_logged_in) {
    $customer_id = (int) $_SESSION['customer_id'];
    $stmtAccount = $conn->prepare("SELECT nama, email FROM customer WHERE id = ? AND status = 'active' LIMIT 1");
    if ($stmtAccount) {
        $stmtAccount->bind_param('i', $customer_id);
        $stmtAccount->execute();
        $accountResult = $stmtAccount->get_result();
        if ($accountResult && $accountResult->num_rows === 1) {
            $account = $accountResult->fetch_assoc();
            $logged_name  = $account['nama'] ?? '';
            $logged_email = $account['email'] ?? '';
            $_SESSION['customer_nama']  = $logged_name;
            $_SESSION['customer_email'] = $logged_email;
        }
        $stmtAccount->close();
    }
} elseif ($is_admin_logged_in) {
    $admin_id = (int) $_SESSION['admin_id'];
    $stmtAccount = $conn->prepare("SELECT nama, email FROM admin WHERE id = ? LIMIT 1");
    if ($stmtAccount) {
        $stmtAccount->bind_param('i', $admin_id);
        $stmtAccount->execute();
        $accountResult = $stmtAccount->get_result();
        if ($accountResult && $accountResult->num_rows === 1) {
            $account = $accountResult->fetch_assoc();
            $logged_name  = $account['nama'] ?? '';
            $logged_email = $account['email'] ?? '';
            $_SESSION['admin_nama']  = $logged_name;
            $_SESSION['admin_email'] = $logged_email;
        }
        $stmtAccount->close();
    }
}

// Fallback jika query gagal, tetap pakai session login.
if ($logged_name === '') {
    $logged_name = $is_customer_logged_in ? ($_SESSION['customer_nama'] ?? '') : ($_SESSION['admin_nama'] ?? '');
}
if ($logged_email === '') {
    $logged_email = $is_customer_logged_in ? ($_SESSION['customer_email'] ?? '') : ($_SESSION['admin_email'] ?? '');
}

$logged_name_safe  = htmlspecialchars($logged_name, ENT_QUOTES, 'UTF-8');
$logged_email_safe = htmlspecialchars($logged_email, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Your Garage - Porsche Luxe Drive</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&family=Oswald:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../login-style.css">
    <style>
    .login-success {
        background: var(--surface-green);
        border: 1px solid var(--border-success);
        color: var(--success);
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.5px;
        padding: 12px 16px;
        margin-bottom: 20px;
    }
    .login-error {
        background: var(--surface-red);
        border: 1px solid var(--border-danger);
        color: var(--danger);
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.5px;
        padding: 12px 16px;
        margin-bottom: 20px;
    }
    .contact-alert {
        max-width: 760px;
        margin: 0 auto 22px;
        text-align: center;
    }
    .contact-login-note {
        max-width: 760px;
        margin: 0 auto;
        padding: 22px;
        border: 1px solid rgba(255, 183, 0, 0.35);
        background: rgba(0, 0, 0, 0.55);
        color: var(--text);
        text-align: center;
        font-family: 'Montserrat', sans-serif;
    }
    .contact-login-note p {
        margin: 0 0 16px;
        color: var(--text-soft-2);
        font-size: 0.9rem;
        line-height: 1.6;
    }
    .contact-login-note .btn-submit {
        display: inline-block;
        text-decoration: none;
    }
    .contact-user-note {
        max-width: 760px;
        margin: 0 auto 16px;
        color: var(--link-muted);
        font-family: 'Montserrat', sans-serif;
        font-size: 0.82rem;
        text-align: center;
    }
    .contact-form-improved input.account-locked-input,
    .contact-form-improved input.account-locked-input:disabled {
        background-color: rgba(255, 255, 255, 0.06);
        border-color: var(--border-muted);
        color: var(--input-disabled);
        cursor: not-allowed;
        opacity: 1;
        pointer-events: none;
        -webkit-text-fill-color: var(--input-disabled);
    }
    .contact-form-improved input.account-locked-input:focus {
        border-color: var(--border-muted);
    }
    </style>
    <link rel="stylesheet" href="../responsive.css">
</head>
<body>
    <nav class="navbar">
        <?php render_mobile_menu(''); ?>
        <div class="logo-container">
            <a href="../index.php">
            <img src="../assets/webLogo.png" alt="Logo" class="logo-img">
            </a>
        </div>
        <div class="nav-menu">
            <a href="../index.php" class="nav-item">BACK TO HOME</a>
        </div>
    </nav>

    <header class="hero hero-login" id="login-section">
        <div class="hero-content">
            <span class="hero-tag">THE ULTIMATE PORSCHE PRESTIGE</span>
            <h1 class="hero-title">ACCESS YOUR <br><span class="highlight">GARAGE</span></h1>
            <p class="hero-desc">
                Continue your journey into the world of curated high-performance engineering.
                Access your curated fleet and manage your stable.
            </p>
        </div>

        <div class="login-card">
            <h4 class="stats-title">ENTRY PORTAL</h4>

            <?php if ($registered === '1'): ?>
            <div class="login-success">Account created! Sign in to access your garage.</div>
            <?php elseif ($error === 'invalid'): ?>
            <div class="login-error">Email atau password salah.</div>
            <?php elseif ($error === 'empty'): ?>
            <div class="login-error">Harap isi semua field.</div>
            <?php endif; ?>

            <?php if ($is_any_logged_in): ?>
                <div class="login-success">Anda sudah login sebagai <?php echo $logged_name_safe ?: $logged_email_safe; ?>.</div>
                <div class="form-group action-group">
                    <a href="logout.php" class="forgot-pass">Logout</a>
                    <a href="#contact-support" class="btn-signin" style="text-decoration:none;display:inline-block;text-align:center;">CONTACT SUPPORT</a>
                </div>
            <?php else: ?>
                <form action="proses-login.php" method="POST" class="login-form">
                    <?php if ($login_redirect_to_contact): ?>
                    <input type="hidden" name="redirect" value="contact">
                    <?php elseif ($redirect_param !== ''): ?>
                    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect_param, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <input type="email" name="email" placeholder="Email Address" class="form-input" autocomplete="email"
                               value="<?php echo !empty($reg_email) ? $reg_email : htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="form-group">
                        <input type="password" name="password" placeholder="Password" class="form-input" autocomplete="current-password">
                    </div>
                    <div class="form-group action-group">
                        <a href="#" class="forgot-pass">Forgot Password?</a>
                        <button type="submit" class="btn-signin">SIGN IN</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <section class="contact-section" id="contact-support">
        <h2 class="section-title">HAVE A QUESTION? CONTACT US</h2>

        <?php if ($contact_status === 'sent'): ?>
            <div class="login-success contact-alert">Pesan berhasil dikirim ke database.</div>
        <?php elseif ($contact_status === 'ready'): ?>
            <div class="login-success contact-alert">Login berhasil. Sekarang Anda bisa mengirim pesan support.</div>
        <?php elseif ($contact_status === 'login_required'): ?>
            <div class="login-error contact-alert">Silakan login terlebih dahulu sebelum mengirim pesan.</div>
        <?php elseif ($contact_status === 'empty'): ?>
            <div class="login-error contact-alert">Pesan wajib diisi.</div>
        <?php elseif ($contact_status === 'account_invalid'): ?>
            <div class="login-error contact-alert">Data akun login tidak valid. Silakan logout lalu login ulang.</div>
        <?php elseif ($contact_status === 'failed'): ?>
            <div class="login-error contact-alert">Pesan gagal dikirim. Coba lagi.</div>
        <?php endif; ?>

        <?php if ($is_any_logged_in): ?>
            <form action="proses-pesan.php" method="POST" class="contact-form-improved">
                <input type="text" class="account-locked-input" placeholder="Full Name" value="<?php echo $logged_name_safe; ?>" disabled readonly aria-disabled="true" aria-readonly="true" tabindex="-1" autocomplete="off" title="Nama dikunci otomatis dari akun yang login">
                <input type="email" class="account-locked-input" placeholder="Email Address" value="<?php echo $logged_email_safe; ?>" disabled readonly aria-disabled="true" aria-readonly="true" tabindex="-1" autocomplete="off" title="Email dikunci otomatis dari akun yang login">
                <textarea name="pesan" placeholder="Your Message..." rows="5" required autocomplete="off"></textarea>
                <button type="submit" class="btn-submit">SEND MESSAGE</button>
            </form>
        <?php else: ?>
            <div class="contact-login-note">
                <p>Fitur kirim pesan hanya bisa digunakan setelah login agar setiap pesan support terhubung dengan akun customer.</p>
            </div>
        <?php endif; ?>
    </section>
    <script src="../assets/uiux-pro-max.js" defer></script>
</body>
</html>
