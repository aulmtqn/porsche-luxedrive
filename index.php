<?php
session_start();
require_once 'config.php';

// Featured models diambil langsung dari database, tetapi hanya menampilkan mobil yang benar-benar punya foto.
// 964 Carrera RS, 911 GT2 RS, dan Speedster tidak dimunculkan karena fotonya belum tersedia.
$featured_models = [];
$featured_sql = "
    SELECT
        f.id,
        f.nama,
        f.tahun,
        f.kategori,
        f.mesin,
        f.tenaga,
        f.akselerasi,
        f.harga_hari,
        f.status,
        COALESCE(NULLIF(f.gambar, ''), fp.foto_url) AS display_gambar
    FROM fleet f
    LEFT JOIN (
        SELECT fleet_id, MIN(id) AS first_photo_id
        FROM fleet_photos
        GROUP BY fleet_id
    ) first_photo ON first_photo.fleet_id = f.id
    LEFT JOIN fleet_photos fp ON fp.id = first_photo.first_photo_id
    WHERE f.id NOT IN (6, 10, 11)
      AND (NULLIF(f.gambar, '') IS NOT NULL OR fp.foto_url IS NOT NULL)
    ORDER BY FIELD(f.id, 2, 3, 4, 1, 5, 7, 8, 9, 12), f.urutan ASC, f.id ASC
    LIMIT 12
";
$featured_result = $conn->query($featured_sql);
if ($featured_result) {
    while ($row = $featured_result->fetch_assoc()) {
        $model_image = $row['display_gambar'] ?? '';

        if (!empty($model_image) && app_file_exists($model_image)) {
            $featured_models[] = $row;
        }

        if (count($featured_models) >= 6) {
            break;
        }
    }
}

$kategori_label = [
    'sportscar' => 'SPORTS CAR',
    'suv'       => 'SUV',
    'electric'  => 'ELECTRIC',
    'classic'   => 'CLASSIC',
];

$status_badge = [
    'available'   => ['label' => 'AVAILABLE',   'class' => 'badge-available'],
    'booked'      => ['label' => 'BOOKED',      'class' => 'badge-booked'],
    'maintenance' => ['label' => 'MAINTENANCE', 'class' => 'badge-maintenance'],
];

$is_customer_logged_in = !empty($_SESSION['logged_in_customer']) && !empty($_SESSION['customer_id']);
$is_admin_logged_in    = !empty($_SESSION['logged_in']) && !empty($_SESSION['admin_id']);
$is_any_logged_in      = $is_customer_logged_in || $is_admin_logged_in;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Porsche Luxe Drive</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&family=Oswald:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="stylecss.css">
    
    <link rel="stylesheet" href="responsive.css">
</head>
<body>
    <!-- ══════════════ NAVBAR ══════════════ -->
    <nav class="navbar">
        <?php render_mobile_menu('home'); ?>
        <div class="logo-container">
            <a href="index.php">
                <img src="assets/webLogo.png" alt="Porsche Luxe Drive" class="logo-img">
            </a>
        </div>
        <div class="nav-menu">
            <a href="#home" class="nav-item">HOME</a>
            <a href="Fleet/fleet.php" class="nav-item">FLEET</a>
            <?php if (!empty($_SESSION['customer_id'])): ?>
                <a href="profile.php" class="nav-item nav-profile">
                    <span style="display:inline-flex;align-items:center;gap:7px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <?php echo htmlspecialchars(strtoupper($_SESSION['customer_nama'] ?? 'PROFILE')); ?>
                    </span>
                </a>
            <?php else: ?>
                <a href="Login/login.php" class="nav-item">SIGN IN</a>
                <button type="button" class="btn-signup" onclick="openSignup()">SIGN UP</button>
            <?php endif; ?>
        </div>
    </nav>

    <!-- ══════════════ HERO =================================== -->
    <header class="hero" id="home">
        <!-- Video Background -->
        <video class="hero-video-bg" autoplay muted loop playsinline role="button" tabindex="0" aria-label="View Porsche 911 Carrera S details"
               onclick="window.location.href='Fleet/car-detail.php?id=1'" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();window.location.href='Fleet/car-detail.php?id=1';}">
            <source src="assets/carrera S clip.mp4" type="video/mp4">
        </video>
        <!-- Overlay -->
        <div class="hero-video-overlay"></div>

        <div class="hero-content">
            <h1 class="hero-title">PEAK OF <br><span class="highlight">PERFORMANCE</span></h1>
            <p class="hero-desc">
                Rent or purchase from our carefully curated stable of high-performance Porsche engineering.
                <br>
                Unmatched dynamics, timeless curves, and pristine luxury tailored for enthusiasts.
            </p>
            <div class="hero-btns">
                <button type="button" class="btn-explore" onclick="window.location.href='Fleet/fleet.php';">EXPLORE FLEET →</button>
                <button type="button" class="btn-acquire" onclick="openSignup()">JOIN THE STABLE</button>
            </div>
        </div>

        <div class="hero-stats">
            <h4 class="stats-title">THE 911 Carrera S</h4>
            <div class="stat-row">
                <span class="stat-label">PEAK POWER</span>
                <span class="stat-value">450 HP</span>
            </div>
            <div class="stat-row">
                <span class="stat-label">0–100 KM/H</span>
                <span class="stat-value">3.5 SEC</span>
            </div>
            <div class="stat-row">
                <span class="stat-label">ENGINE</span>
                <span class="stat-value">Flat 6 Twin Turbo</span>
            </div>
            <div class="stat-row">
                <span class="stat-label">TOP SPEED</span>
                <span class="stat-value">308 KM/H</span>
            </div>
        </div>
    </header>


    
    <!-- =================================== WHY US =================================== -->
    <section class="why-section">
        <div class="why-header">
            <div>
                <h2 class="why-heading">ENGINEERED<br>FOR <span class="gold">DISCERNMENT</span></h2>
            </div>
            <p class="why-subtext">
                Every vehicle in our stable is maintained to factory specification.
                We don't rent cars, we curate experiences.
            </p>
        </div>
        <div class="why-grid why-grid-bg">
            <div class="why-card">
                <div class="why-card-num">01</div>
                <h3 class="why-card-title">Curated Stable</h3>
                <p class="why-card-desc">Every model is hand-selected and maintained to Porsche factory specification. Only vehicles that meet our standards enter the stable.</p>
            </div>
            <div class="why-card">
                <div class="why-card-num">02</div>
                <h3 class="why-card-title">Concierge Delivery</h3>
                <p class="why-card-desc">Your chosen Porsche arrives at your location, full tank, detailed, and prepared. No queues, no counter conversations.</p>
            </div>
            <div class="why-card">
                <div class="why-card-num">03</div>
                <h3 class="why-card-title">Track Access</h3>
                <p class="why-card-desc">Select models are available with reserved track time at partner circuits. Drive the GT3 RS the way it was engineered to be driven.</p>
            </div>
            <div class="why-card">
                <div class="why-card-num">04</div>
                <h3 class="why-card-title">Heritage Pieces</h3>
                <p class="why-card-desc">Rare access to air-cooled 911s and classic 356 Speedsters. Drive history before it becomes inaccessible.</p>
            </div>
            <div class="why-card">
                <div class="why-card-num">05</div>
                <h3 class="why-card-title">Discretion Guaranteed</h3>
                <p class="why-card-desc">No public records, no social sharing without consent. Your rental is your business, handled with professional confidentiality.</p>
            </div>
            <div class="why-card">
                <div class="why-card-num">06</div>
                <h3 class="why-card-title">24 / 7 Stable Support</h3>
                <p class="why-card-desc">A dedicated line staffed by Porsche-trained technicians. Roadside or otherwise, support is one call away at any hour.</p>
            </div>
        </div>
    </section>

    <!-- =================================== FEATURED MODELS =================================== -->
    <section class="models-section">
        <div class="models-header">
            <div>
                <h2 class="models-heading">FEATURED<span class="gold"> MODELS</span></h2>
            </div>
            <a href="Fleet/fleet.php" class="models-cta-link">VIEW FULL FLEET →</a>
        </div>

        <?php if (!empty($featured_models)): ?>
        <div class="models-strip featured-fleet-grid">
            <?php foreach ($featured_models as $i => $model):
                $model_image = $model['display_gambar'] ?? '';
                $has_image = !empty($model_image) && app_file_exists($model_image);
                $category_text = $kategori_label[$model['kategori']] ?? strtoupper($model['kategori']);
                $short_name = trim(str_ireplace('Porsche ', '', $model['nama']));
                $detail_url = 'Fleet/car-detail.php?id=' . (int)$model['id'];
            ?>
            <a href="<?php echo htmlspecialchars($detail_url); ?>"
               class="model-card featured-fleet-card model-card-<?php echo htmlspecialchars($model['kategori']); ?>"
               style="animation-delay:<?php echo $i * 0.05; ?>s;"
               aria-label="View detail <?php echo htmlspecialchars($model['nama']); ?>">
                <div class="model-card-media <?php echo !$has_image ? 'model-card-no-media' : ''; ?>">
                    <span class="model-card-category-badge"><?php echo htmlspecialchars($category_text); ?></span>
                    <span class="model-card-id-badge">#<?php echo str_pad((string)(int)$model['id'], 2, '0', STR_PAD_LEFT); ?></span>

                    <?php if ($has_image): ?>
                        <img src="<?php echo htmlspecialchars(app_asset($model_image)); ?>"
                             alt="<?php echo htmlspecialchars($model['nama']); ?>"
                             class="model-card-img <?php echo $model['status'] === 'booked' ? 'model-card-dimmed' : ''; ?>">
                    <?php else: ?>
                        <div class="model-card-placeholder">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.8">
                                <rect x="3" y="3" width="18" height="18" rx="2"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <path d="M21 15l-5-5L5 21"/>
                            </svg>
                            <span>IMAGE COMING SOON</span>
                        </div>
                    <?php endif; ?>

                    <div class="model-card-overlay">
                        <?php echo htmlspecialchars(strtoupper($short_name)); ?>
                    </div>
                </div>

                <div class="model-card-body">
                    <span class="model-card-year"><?php echo htmlspecialchars($model['tahun']); ?></span>
                    <h3 class="model-card-name"><?php echo htmlspecialchars($short_name); ?></h3>

                    <p class="model-card-engine">
                        Engine: <strong><?php echo htmlspecialchars($model['mesin'] ?? '—'); ?></strong>
                        <?php if (!empty($model['tenaga'])): ?>
                            <span>•</span>
                            <strong><?php echo htmlspecialchars($model['tenaga']); ?></strong>
                        <?php endif; ?>
                    </p>

                    <div class="model-card-footer">
                        <p class="model-card-price">
                            Rp <?php echo number_format((float)$model['harga_hari'], 0, ',', '.'); ?>
                            <small>/ day</small>
                        </p>
                        <span class="featured-card-detail">DETAIL →</span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="models-empty-state">
            Featured models belum tersedia. Tambahkan data mobil dan foto dari admin fleet dulu.
        </div>
        <?php endif; ?>
    </section>

    <!-- =================================== CTA BANNER =================================== -->
    <?php if (!$is_any_logged_in): ?>
    <section class="cta-banner">
        <div class="cta-banner-text">
            <h2 class="cta-banner-heading">YOUR GARAGE<br>AWAITS <span class="gold">YOU</span></h2>
            <p class="cta-banner-sub">
                Create your account in under two minutes. Access the full stable, reserve your model,
                and have it delivered all from your dashboard.
            </p>
        </div>
        <div class="cta-banner-actions">
            <a href="#" class="btn-cta-primary" onclick="openSignup(); return false;">CREATE AN ACCOUNT</a>
            <a href="Fleet/fleet.php" class="btn-cta-secondary">BROWSE THE FLEET</a>
        </div>
    </section>
    <?php endif; ?>

    <!-- =================================== FOOTER =================================== -->

    <?php include 'footer.php'; ?>


    <!-- =================================== SIGN UP MODAL =================================== -->
    <div class="modal-overlay" id="signupModal" onclick="handleOverlayClick(event)">
        <div class="modal-box">
            <button type="button" class="modal-close" onclick="closeSignup()" aria-label="Close signup modal">
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </button>
            <p class="modal-eyebrow">JOIN THE STABLE</p>
            <h2 class="modal-title">CREATE YOUR<br><span class="gold">ACCOUNT</span></h2>

            <?php
            $su_error   = $_GET['signup_error']   ?? '';
            $su_success = $_GET['signup_success'] ?? '';
            if ($su_error === 'email_taken'): ?>
                <div class="modal-alert error">Email already registered. <a href="Login/login.php" class="modal-inline-link">Sign in instead.</a></div>
            <?php elseif ($su_error === 'empty'): ?>
                <div class="modal-alert error">Please fill in all required fields.</div>
            <?php elseif ($su_error === 'password_mismatch'): ?>
                <div class="modal-alert error">Passwords do not match.</div>
            <?php elseif ($su_error === 'db'): ?>
                <div class="modal-alert error">Registration failed. Please try again.</div>
            <?php endif; ?>

            <form action="Login/proses-signup.php" method="POST" class="signup-form">
                <input type="text"     name="nama"             placeholder="Full Name"        required autocomplete="name"
                       value="<?php echo htmlspecialchars($_GET['v_nama'] ?? ''); ?>">
                <input type="email"    name="email"            placeholder="Email Address"    required autocomplete="email"
                       value="<?php echo htmlspecialchars($_GET['v_email'] ?? ''); ?>">
                <input type="text"     name="no_hp"            placeholder="Phone Number" autocomplete="tel"
                       value="<?php echo htmlspecialchars($_GET['v_no_hp'] ?? ''); ?>">
                <input type="password" name="password"         placeholder="Password" autocomplete="new-password">
                <input type="password" name="password_confirm" placeholder="Confirm Password" autocomplete="new-password">
                <button type="submit" class="btn-register">CREATE ACCOUNT →</button>
            </form>
            <p class="modal-signin-link">Already have an account? <a href="Login/login.php">Sign in here.</a></p>
        </div>
    </div>

    <script>
        function openSignup() {
            document.getElementById('signupModal').classList.add('active');
        }
        function closeSignup() {
            document.getElementById('signupModal').classList.remove('active');
        }
        function handleOverlayClick(e) {
            if (e.target === document.getElementById('signupModal')) closeSignup();
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeSignup();
        });

        // Auto-open modal on redirect back with signup error/success
        <?php if (!empty($su_error)): ?>
        window.addEventListener('DOMContentLoaded', openSignup);
        <?php endif; ?>
    </script>
</body>
</html>