<?php
// config.php — Koneksi database Porsche Luxe Drive
// Sesuaikan dengan settingan XAMPP kamu

define('DB_HOST',     'localhost');
define('DB_USER',     'root');       // default XAMPP
define('DB_PASS',     '');           // default XAMPP kosong
define('DB_NAME',     'porsche_luxe');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("<div style='font-family:monospace;color:#ff4444;background:#0a0000;padding:20px;'>
        ❌ Koneksi Database Gagal: " . $conn->connect_error . "
        <br><small>Pastikan XAMPP MySQL sudah running dan database sudah diimport.</small>
    </div>");
}

$conn->set_charset("utf8mb4");

// Konstanta path upload
define('UPLOAD_DIR',  __DIR__ . '/assets/cars/');
define('UPLOAD_URL',  'assets/cars/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
define('CARS_PER_PAGE', 8);               // Jumlah mobil per halaman


// Helper path URL agar tetap benar walaupun file PHP dipindah ke folder Admin/Booking/Fleet/Login.
if (!function_exists('app_base_prefix')) {
    function app_base_prefix() {
        $dir = basename(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')));
        $subdirs = ['Admin', 'Booking', 'Fleet', 'Login'];
        return in_array($dir, $subdirs, true) ? '../' : '';
    }
}

if (!function_exists('app_url')) {
    function app_url($path) {
        $path = (string)$path;
        if ($path === '' || preg_match('/^(https?:\/\/|\/\/|mailto:|tel:|#|data:|javascript:|\/)/i', $path)) {
            return $path;
        }
        return app_base_prefix() . ltrim($path, '/');
    }
}

if (!function_exists('app_asset')) {
    function app_asset($path) {
        return app_url($path);
    }
}

if (!function_exists('app_file_exists')) {
    function app_file_exists($path) {
        $path = (string)$path;
        if ($path === '' || preg_match('/^(https?:\/\/|\/\/|data:)/i', $path)) {
            return false;
        }
        return file_exists(__DIR__ . '/' . ltrim($path, '/'));
    }
}


// Global mobile hamburger menu. Only appears on phone via responsive.css.
if (!function_exists('render_mobile_menu')) {
    function render_mobile_menu($active = '') {
        $active = (string)$active;
        $is_customer = !empty($_SESSION['customer_id']);
        $is_admin = !empty($_SESSION['logged_in']) && !empty($_SESSION['admin_id']);

        $name = $is_customer
            ? ($_SESSION['customer_nama'] ?? 'Customer')
            : ($is_admin ? ($_SESSION['admin_nama'] ?? 'Admin') : 'Guest');
        $email = $is_customer
            ? ($_SESSION['customer_email'] ?? '')
            : ($is_admin ? ($_SESSION['admin_email'] ?? '') : 'Sign in to manage bookings');

        $home_url      = app_url('index.php');
        $fleet_url     = app_url('Fleet/fleet.php');
        $login_url     = app_url('Login/login.php');
        $logout_url    = app_url('Login/logout.php');
        $profile_url   = app_url('profile.php');
        $bookings_url  = app_url('profile.php?tab=bookings');
        $favorites_url = app_url('favorites.php');
        $settings_url  = app_url('profile.php?tab=settings');
        $admin_fleet   = app_url('Admin/admin-fleet.php');
        $admin_orders  = app_url('Admin/admin-orders.php');

        $cls = function($key) use ($active) {
            return $active === $key ? ' class="active"' : '';
        };
        ?>
        <button type="button" class="mobile-menu-toggle" onclick="toggleMobileMenu(true)" aria-label="Open navigation menu" aria-controls="mobileMenuDrawer" aria-expanded="false">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <div class="mobile-menu-overlay" id="mobileMenuOverlay" onclick="toggleMobileMenu(false)"></div>
        <aside class="mobile-menu-drawer" id="mobileMenuDrawer" aria-hidden="true">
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
                    <strong><?php echo htmlspecialchars($name); ?></strong>
                    <span><?php echo htmlspecialchars($email); ?></span>
                    <em><?php echo $is_customer ? 'CUSTOMER' : ($is_admin ? 'ADMIN' : 'GUEST'); ?></em>
                </div>
            </div>

            <nav class="mobile-drawer-nav">
                <a href="<?php echo htmlspecialchars($home_url); ?>"<?php echo $cls('home'); ?>>
                    <svg viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5V21H5v-7h14"/></svg>
                    Home
                </a>
                <a href="<?php echo htmlspecialchars($fleet_url); ?>"<?php echo $cls('fleet'); ?>>
                    <svg viewBox="0 0 24 24"><path d="M3 13l2-5h14l2 5"/><path d="M5 13h14v6H5z"/><circle cx="7.5" cy="18" r="1"/><circle cx="16.5" cy="18" r="1"/></svg>
                    Fleet
                </a>

                <div class="mobile-menu-divider"></div>

                <?php if ($is_admin): ?>
                    <a href="<?php echo htmlspecialchars($admin_fleet); ?>">
                        <svg viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
                        Admin Fleet
                    </a>
                    <a href="<?php echo htmlspecialchars($admin_orders); ?>">
                        <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="16" y1="2" x2="16" y2="6"/></svg>
                        Admin Orders
                    </a>
                    <a href="<?php echo htmlspecialchars($logout_url); ?>" class="logout-link">
                        <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16,17 21,12 16,7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        Logout
                    </a>
                <?php elseif ($is_customer): ?>
                    <a href="<?php echo htmlspecialchars($profile_url); ?>"<?php echo $cls('profile'); ?>>
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                        My Profile
                    </a>
                    <a href="<?php echo htmlspecialchars($bookings_url); ?>"<?php echo $cls('bookings'); ?>>
                        <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        My Bookings
                    </a>
                    <a href="<?php echo htmlspecialchars($favorites_url); ?>"<?php echo $cls('favorites'); ?>>
                        <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l7.78-7.78a5.5 5.5 0 0 0 1.06-8.84z"/></svg>
                        My Favorite
                    </a>
                    <a href="<?php echo htmlspecialchars($settings_url); ?>"<?php echo $cls('settings'); ?>>
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                        Settings
                    </a>
                    <a href="<?php echo htmlspecialchars($logout_url); ?>" class="logout-link">
                        <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16,17 21,12 16,7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        Logout
                    </a>
                <?php else: ?>
                    <a href="<?php echo htmlspecialchars($login_url); ?>">
                        <svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10,17 15,12 10,7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                        Sign In
                    </a>
                <?php endif; ?>
            </nav>
        </aside>

        <script>
            window.toggleMobileMenu = function(open) {
                document.body.classList.toggle('mobile-menu-open', !!open);
                var drawer = document.getElementById('mobileMenuDrawer') || document.getElementById('profileMobileDrawer');
                var toggle = document.querySelector('.mobile-menu-toggle');
                if (drawer) drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
                if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            };
            if (!window.__mobileMenuEscBound) {
                window.__mobileMenuEscBound = true;
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && window.toggleMobileMenu) window.toggleMobileMenu(false);
                });
            }
        </script>
        <?php
    }
}

?>
