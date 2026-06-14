<?php
session_start();
require_once __DIR__ . '/../config.php';

// ============ Parameter filter, search & pagination 
$filter  = $_GET['kategori'] ?? 'all';
$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * CARS_PER_PAGE;

$allowed_filter = ['all','sportscar','suv','electric','classic'];
if (!in_array($filter, $allowed_filter)) $filter = 'all';

$search_like = '%' . $search . '%';

// ============ Query: hitung total (mendukung search) 
if (!empty($search) && $filter === 'all') {
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM fleet WHERE nama LIKE ?");
    $stmt->bind_param("s", $search_like);
    $stmt->execute();
    $total_res = $stmt->get_result();
} elseif (!empty($search) && $filter !== 'all') {
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM fleet WHERE kategori = ? AND nama LIKE ?");
    $stmt->bind_param("ss", $filter, $search_like);
    $stmt->execute();
    $total_res = $stmt->get_result();
} elseif ($filter !== 'all') {
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM fleet WHERE kategori = ?");
    $stmt->bind_param("s", $filter);
    $stmt->execute();
    $total_res = $stmt->get_result();
} else {
    $total_res = $conn->query("SELECT COUNT(*) AS total FROM fleet");
}
$total_cars  = $total_res->fetch_assoc()['total'];
$total_pages = ceil($total_cars / CARS_PER_PAGE);

// ============ Query: ambil data halaman ini (mendukung search) ──────
$limit = CARS_PER_PAGE;

if (!empty($search) && $filter === 'all') {
    $stmt = $conn->prepare(
        "SELECT * FROM fleet WHERE nama LIKE ? ORDER BY urutan ASC, id ASC LIMIT ? OFFSET ?"
    );
    $stmt->bind_param("sii", $search_like, $limit, $offset);
} elseif (!empty($search) && $filter !== 'all') {
    $stmt = $conn->prepare(
        "SELECT * FROM fleet WHERE kategori = ? AND nama LIKE ? ORDER BY urutan ASC, id ASC LIMIT ? OFFSET ?"
    );
    $stmt->bind_param("ssii", $filter, $search_like, $limit, $offset);
} elseif ($filter !== 'all') {
    $stmt = $conn->prepare(
        "SELECT * FROM fleet WHERE kategori = ? ORDER BY urutan ASC, id ASC LIMIT ? OFFSET ?"
    );
    $stmt->bind_param("sii", $filter, $limit, $offset);
} else {
    $stmt = $conn->prepare(
        "SELECT * FROM fleet ORDER BY urutan ASC, id ASC LIMIT ? OFFSET ?"
    );
    $stmt->bind_param("ii", $limit, $offset);
}

$stmt->execute();
$result = $stmt->get_result();

$cars = [];
while ($row = $result->fetch_assoc()) {
    $cars[] = $row;
}

// ============ Jumlah per kategori untuk label filter 
$counts = ['all' => $total_cars];
foreach (['sportscar','suv','electric','classic'] as $kat) {
    $r = $conn->prepare("SELECT COUNT(*) AS n FROM fleet WHERE kategori = ?");
    $r->bind_param("s", $kat);
    $r->execute();
    $counts[$kat] = $r->get_result()->fetch_assoc()['n'];
}

// ============ Fleet overview stats 
$stat_avail = $conn->query("SELECT COUNT(*) AS n FROM fleet WHERE status='available'")->fetch_assoc()['n'];
$stat_min   = $conn->query("SELECT MIN(harga_hari) AS n FROM fleet")->fetch_assoc()['n'];

$kategori_label = [
    'sportscar' => 'SPORTS CAR',
    'suv'       => 'SUV',
    'electric'  => 'ELECTRIC',
    'classic'   => 'CLASSIC',
];
$status_badge = [
    'available'   => ['label'=>'AVAILABLE',   'class'=>'badge-available'],
    'booked'      => ['label'=>'ON BOOKING',  'class'=>'badge-booked'],
    'maintenance' => ['label'=>'MAINTENANCE', 'class'=>'badge-maintenance'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Fleet — Porsche Luxe Drive</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&family=Oswald:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../stylecss.css?v=20260614-fleetfix">
    <link rel="stylesheet" href="fleet-style.css?v=20260614-fleetfix">
    <link rel="stylesheet" href="../responsive.css?v=20260614-fleetfix">
</head>
<body>

    <!-- ====== NAVBAR ====== -->
    <nav class="navbar">
        <?php render_mobile_menu('fleet'); ?>
        <div class="logo-container">
            <a href="../index.php">
            <img src="../assets/webLogo.png" alt="Logo" class="logo-img">
            </a>
        </div>
        <div class="nav-menu">
            <a href="../index.php" class="nav-item">HOME</a>
            <a href="fleet.php" class="nav-item nav-active">FLEET</a>
            <?php if (!empty($_SESSION['customer_id'])): ?>
                <a href="../profile.php" class="nav-item nav-profile">
                    <span style="display:inline-flex;align-items:center;gap:7px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <?php echo htmlspecialchars(strtoupper($_SESSION['customer_nama'] ?? 'PROFILE')); ?>
                    </span>
                </a>
            <?php else: ?>
                <a href="../Login/login.php" class="nav-item">SIGN IN</a>
                <button class="btn-signup" onclick="openSignup()">SIGN UP</button>
            <?php endif; ?>
        </div>
    </nav>

    <!-- ======FLEET HERO ====== -->
    <header class="fleet-hero" id="fleet">
        <div class="fleet-hero-content">
            <h1 class="hero-title">OUR <br><span class="highlight-gold">FLEET</span></h1>
            <p class="hero-desc">
                Handpicked from Stuttgart's finest. Every machine in our stable represents the pinnacle
                of Porsche engineering available for your drive, your event, or your permanent collection.
            </p>
        </div>
        <div class="fleet-hero-stats">
            <h4 class="stats-title">FLEET OVERVIEW</h4>
            <div class="stat-row">
                <span class="stat-label">TOTAL UNITS</span>
                <span class="stat-value"><?php echo $counts['all']; ?> CARS</span>
            </div>
            <div class="stat-row">
                <span class="stat-label">AVAILABILITY</span>
                <span class="stat-value"><?php echo $stat_avail; ?> READY</span>
            </div>
            <div class="stat-row">
                <span class="stat-label">STARTING FROM</span>
                <span class="stat-value gold-value">IDR <?php echo number_format($stat_min/1000000,1); ?>M/DAY</span>
            </div>
        </div>
    </header>


    <!-- ====== FILTER BAR ====== -->
    <section class="filter-bar" id="fleet-grid">
        <div class="filter-inner">
            <span class="filter-label">FILTER BY:</span>
            <div class="filter-btns">
                <?php
                $filter_items = [
                    'all'       => 'ALL MODELS',
                    'sportscar' => 'SPORTS CAR',
                    'suv'       => 'SUV',
                    'electric'  => 'ELECTRIC',
                    'classic'   => 'CLASSIC',
                ];
                foreach ($filter_items as $key => $label):
                    $active = ($filter === $key) ? 'active' : '';
                    $url    = '?kategori=' . $key . '&q=' . urlencode($search) . '&page=1#fleet-grid';
                ?>
                <a href="<?php echo $url; ?>" class="filter-btn <?php echo $active; ?>">
                    <?php echo $label; ?>
                    <span class="filter-count">(<?php echo $counts[$key]; ?>)</span>
                </a>
                <?php endforeach; ?>
            </div>


    <!-- ====== SEARCH BAR ====== -->
            <form method="GET" action="fleet.php#fleet-grid" class="search-form">
                <input type="hidden" name="kategori" value="<?php echo htmlspecialchars($filter); ?>">
                <input type="hidden" name="page" value="1">
                <div class="search-wrap">
                    <svg class="search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                    </svg>
                    <input type="text" name="q" class="search-input"
                           placeholder="SEARCH MODEL..."
                           value="<?php echo htmlspecialchars($search); ?>">
                    <?php if (!empty($search)): ?>
                    <a href="?kategori=<?php echo $filter; ?>#fleet-grid" class="search-clear" title="Clear search">✕</a>
                    <?php endif; ?>
                </div>
            </form>

            <span class="fleet-count-label">
                SHOWING <span id="car-count"><?php echo count($cars); ?></span>
                OF <strong style="color:#fff"><?php echo $total_cars; ?></strong> MODELS
            </span>
        </div>

        <?php if (!empty($search)): ?>
        <div class="search-result-banner">
            <span class="search-result-label">
                ■ RESULTS FOR: <span class="search-keyword">"<?php echo htmlspecialchars($search); ?>"</span>
                — <?php echo $total_cars; ?> MODEL<?php echo $total_cars !== 1 ? 'S' : ''; ?> FOUND
            </span>
            <a href="?kategori=<?php echo $filter; ?>#fleet-grid" class="search-clear-full">CLEAR SEARCH ✕</a>
        </div>
        <?php endif; ?>
    </section>


    <!-- ====== FLEET GRID ====== -->
    <section class="fleet-section">
        <?php if (empty($cars)): ?>
        <div class="empty-state">
            <?php if (!empty($search)): ?>
            <p>Tidak ada mobil yang cocok dengan "<strong><?php echo htmlspecialchars($search); ?></strong>".</p>
            <a href="fleet.php" class="btn-load-more" style="display:inline-block;text-decoration:none;margin-top:20px;">VIEW ALL MODELS →</a>
            <?php else: ?>
            <p>Tidak ada kendaraan dalam kategori ini.</p>
            <a href="fleet.php" class="btn-load-more" style="display:inline-block;text-decoration:none;margin-top:20px;">VIEW ALL MODELS →</a>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="fleet-grid">
            <?php foreach ($cars as $i => $car):
                $badge = $status_badge[$car['status']] ?? $status_badge['available'];
                $kat_label = $kategori_label[$car['kategori']] ?? strtoupper($car['kategori']);
                $has_img = !empty($car['gambar']) && app_file_exists($car['gambar']);

                // Tag class sesuai kategori. Sports car dibuat netral agar semua card seragam.
                $tag_class = '';
                if ($car['kategori'] === 'electric') $tag_class = 'tag-blue';
                elseif ($car['kategori'] === 'classic') $tag_class = 'tag-classic';


                $is_featured = false;
            ?>
            <a href="car-detail.php?id=<?php echo $car['id']; ?>" style="text-decoration:none;display:block;">
            <article class="car-card <?php echo $is_featured ? 'featured-card' : ''; ?>"
                     style="animation-delay:<?php echo $i * 0.05; ?>s;cursor:pointer;">

                <div class="card-badge <?php echo $badge['class']; ?>"><?php echo $badge['label']; ?></div>

    <!-- ====== IMAGE AREA ====== -->
                <div class="car-visual <?php echo !$has_img ? 'no-img-bg' : ''; ?>">
                    <?php if ($has_img): ?>
                        <img src="<?php echo htmlspecialchars(app_asset($car['gambar'])); ?>"
                             alt="<?php echo htmlspecialchars($car['nama']); ?>"
                             class="car-img <?php echo $car['status'] === 'booked' ? 'car-dimmed' : ''; ?>">
                    <?php else: ?>
                        <div class="no-image-placeholder">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.8" opacity="0.2">
                                <rect x="3" y="3" width="18" height="18" rx="2"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <path d="M21 15l-5-5L5 21"/>
                            </svg>
                            <span>IMAGE COMING SOON</span>
                        </div>
                    <?php endif; ?>
                    <div class="car-model-overlay <?php echo $is_featured ? 'gold-overlay' : ($car['kategori']==='electric' ? 'blue-overlay' : ($car['kategori']==='classic' ? 'brown-overlay' : '')); ?>">
                        <?php
                        echo strtoupper(str_replace('Porsche ', '', $car['nama']));
                        ?>
                    </div>
                </div>

    <!-- ====== CARD INFO ====== -->
                <div class="card-info">
                    <div class="card-header">
                        <div>
                            <span class="car-year"><?php echo $car['tahun']; ?></span>
                            <h3 class="car-name"><?php echo htmlspecialchars($car['nama']); ?></h3>
                        </div>
                        <span class="car-category-tag <?php echo $tag_class; ?>"><?php echo $kat_label; ?></span>
                    </div>

                    <div class="card-specs">
                        <div class="spec-item">
                            <span class="spec-label">ENGINE</span>
                            <span class="spec-val"><?php echo htmlspecialchars($car['mesin'] ?? '—'); ?></span>
                        </div>
                        <div class="spec-item">
                            <span class="spec-label">POWER</span>
                            <span class="spec-val"><?php echo htmlspecialchars($car['tenaga'] ?? '—'); ?></span>
                        </div>
                        <div class="spec-item">
                            <span class="spec-label">0–100</span>
                            <span class="spec-val"><?php echo htmlspecialchars($car['akselerasi'] ?? '—'); ?></span>
                        </div>
                    </div>

                    <div class="card-footer">
                        <div class="price-block">
                            <span class="price-from">FROM</span>
                            <span class="price-amount <?php echo $is_featured ? 'gold-price' : ($car['status']==='booked' ? 'dim-price' : ''); ?>">
                                IDR <?php echo number_format($car['harga_hari']/1000000,1); ?>M
                                <span class="price-per">/DAY</span>
                            </span>
                        </div>
                        <?php if ($car['status'] === 'available'): ?>
                        <button class="btn-book <?php echo $is_featured ? 'btn-book-gold' : ''; ?>" onclick="event.preventDefault();event.stopPropagation();window.location='../Booking/booking.php?car_id=<?php echo $car['id']; ?>'">BOOK NOW →</button>
                        <?php else: ?>
                        <button class="btn-book btn-unavailable" disabled>
                            <?php echo strtoupper($car['status']); ?>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- ====== PAGINATION ====== -->
        <?php if ($total_pages > 1): ?>
        <nav class="pagination" aria-label="Fleet pagination">
            <div class="pagination-inner">

                <!-- Previous -->
                <?php if ($page > 1): ?>
                <a href="?kategori=<?php echo $filter; ?>&q=<?php echo urlencode($search); ?>&page=<?php echo $page-1; ?>#fleet-grid"
                   class="pg-btn pg-prev">← PREV</a>
                <?php else: ?>
                <span class="pg-btn pg-disabled">← PREV</span>
                <?php endif; ?>

                <!-- Pages -->
                <div class="pg-numbers">
                    <?php
                    $range = 2; // tampilkan 2 nomor di kiri & kanan halaman aktif
                    for ($p = 1; $p <= $total_pages; $p++):
                        if ($p === 1 || $p === $total_pages ||
                            ($p >= $page - $range && $p <= $page + $range)):
                            if ($p === $page):
                    ?>
                            <span class="pg-num pg-active"><?php echo $p; ?></span>
                    <?php   else: ?>
                            <a href="?kategori=<?php echo $filter; ?>&q=<?php echo urlencode($search); ?>&page=<?php echo $p; ?>#fleet-grid"
                               class="pg-num"><?php echo $p; ?></a>
                    <?php   endif;
                        elseif ($p === $page - $range - 1 || $p === $page + $range + 1):
                    ?>
                            <span class="pg-ellipsis">···</span>
                    <?php   endif;
                    endfor; ?>
                </div>

                <!-- Next -->
                <?php if ($page < $total_pages): ?>
                <a href="?kategori=<?php echo $filter; ?>&q=<?php echo urlencode($search); ?>&page=<?php echo $page+1; ?>#fleet-grid"
                   class="pg-btn pg-next">NEXT →</a>
                <?php else: ?>
                <span class="pg-btn pg-disabled">NEXT →</span>
                <?php endif; ?>

            </div>
            <span class="pg-info">PAGE <?php echo $page; ?> OF <?php echo $total_pages; ?></span>
        </nav>
        <?php endif; ?>
        <?php endif; ?>

        <!-- ====== LOAD MORE / VIEW ALL kalau hanya 1 halaman ====== -->
        <?php if ($total_pages <= 1 && $filter !== 'all' && $total_cars < $counts['all']): ?>
        <div class="load-more-row">
            <a href="fleet.php" class="btn-load-more">VIEW ALL <?php echo $counts['all']; ?> MODELS →</a>
        </div>
        <?php endif; ?>
    </section>

    <!-- CTA STRIP -->
    <section class="cta-strip">
        <div class="cta-inner">
            <div class="cta-text">
                <h2 class="cta-title">CAN'T FIND YOUR<br><span class="highlight-gold">PERFECT MATCH?</span></h2>
                <p class="hero-desc" style="max-width:400px;margin-bottom:0;">
                    Our concierge team sources any Porsche model on request. Contact us for bespoke fleet arrangements and long-term lease solutions.
                </p>
            </div>

            <div class="cta-action">
                <a href="https://wa.me/6287869222283" class="btn-wa-contact" target="_blank" rel="noopener noreferrer" aria-label="Contact us on WhatsApp">
                    <img src="../assets/whatsapp logo.png" alt="WhatsApp" class="wa-contact-icon">
                    <span>CONTACT US</span>
                </a>
            </div>

        </div>
    </section>

    <!-- FOOTER -->
   
    <?php include __DIR__ . '/../footer.php'; ?>

    <!-- ====== SIGNUP MODAL ====== -->
    <?php include __DIR__ . '/../Login/signup-modal.php'; ?>

    <script>
        function bookNow(carId) {
            // Check if customer is logged in via PHP session
            const isLoggedIn = <?php echo !empty($_SESSION['customer_id']) ? 'true' : 'false'; ?>;
            
            if (!isLoggedIn) {
                // Redirect to login with return URL
                window.location.href = '../Login/login.php?redirect=' + encodeURIComponent('../Booking/booking.php?car_id=' + carId);
            } else {
                // Redirect to booking page
                window.location.href = '../Booking/booking.php?car_id=' + carId;
            }
        }
    </script>

</body>
</html>