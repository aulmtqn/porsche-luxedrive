<?php
// booking.php — Booking page untuk satu mobil
session_start();
require_once __DIR__ . '/../config.php';

// Cek apakah user sudah login
if (empty($_SESSION['customer_id'])) {
    header("Location: ../Login/login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Ambil fleet_id dari URL
$fleet_id = isset($_GET['car_id']) ? (int)$_GET['car_id'] : null;
if (!$fleet_id) {
    header("Location: ../Fleet/fleet.php");
    exit;
}

// Ambil data mobil
$stmt = $conn->prepare("SELECT * FROM fleet WHERE id = ?");
$stmt->bind_param("i", $fleet_id);
$stmt->execute();
$car_result = $stmt->get_result();

if ($car_result->num_rows === 0) {
    header("Location: ../Fleet/fleet.php");
    exit;
}

$car = $car_result->fetch_assoc();
$customer_id = $_SESSION['customer_id'];

// Ambil data customer untuk pre-fill form
$stmt = $conn->prepare("SELECT nama, email, no_hp FROM customer WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer_result = $stmt->get_result();
$customer = $customer_result->fetch_assoc();

// Add-ons pricing
$addons = [
    'additional_driver' => 200000,
    'premium_insurance' => 500000,
    'gps_navigation' => 150000,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book <?php echo htmlspecialchars($car['nama']); ?> — Porsche Luxe Drive</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&family=Oswald:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../stylecss.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/themes/dark.min.css">
    <style>
        /* ── Flatpickr dark theme override ── */
        .flatpickr-calendar {
            background: #0a0a0a !important;
            border: 1px solid #1c1c1c !important;
            box-shadow: 0 8px 40px rgba(0,0,0,0.8) !important;
            border-radius: 0 !important;
            font-family: 'Montserrat', sans-serif !important;
        }
        .flatpickr-months { background: #050505 !important; border-bottom: 1px solid #1c1c1c !important; }
        .flatpickr-month { color: #fff !important; }
        .flatpickr-current-month { color: #fff !important; font-weight: 700 !important; letter-spacing: 1px; }
        .flatpickr-current-month .flatpickr-monthDropdown-months { background: #050505 !important; }
        .flatpickr-weekday { color: #444 !important; font-weight: 700 !important; font-size: 0.65rem !important; letter-spacing: 1px !important; }
        .flatpickr-day { color: #888 !important; border-radius: 0 !important; }
        .flatpickr-day:hover { background: #1a1a1a !important; color: #fff !important; border-color: transparent !important; }
        .flatpickr-day.selected,
        .flatpickr-day.startRange,
        .flatpickr-day.endRange { background: #ffb700 !important; color: #000 !important; border-color: #ffb700 !important; font-weight: 700 !important; }
        .flatpickr-day.inRange { background: #1a1200 !important; color: #ffb700 !important; border-color: transparent !important; box-shadow: none !important; }
        .flatpickr-day.today { border-color: #333 !important; color: #ffb700 !important; }
        .flatpickr-day.today:hover { background: #1a1200 !important; }
        .flatpickr-day.disabled,
        .flatpickr-day.flatpickr-disabled { color: #222 !important; cursor: not-allowed !important; }
        .flatpickr-prev-month,
        .flatpickr-next-month { color: #666 !important; fill: #666 !important; }
        .flatpickr-prev-month:hover,
        .flatpickr-next-month:hover { color: #ffb700 !important; fill: #ffb700 !important; }
        .numInputWrapper:hover { background: transparent !important; }
        .cur-year { color: #fff !important; }
        .arrowUp:after { border-bottom-color: #666 !important; }
        .arrowDown:after { border-top-color: #666 !important; }

        /* Custom date input wrapper */
        .date-input-wrapper {
            position: relative;
        }
        .date-input-wrapper input {
            cursor: pointer;
            padding-right: 40px !important;
        }
        .date-input-icon {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #444;
            pointer-events: none;
            font-size: 0.9rem;
        }
        .date-input-wrapper input:focus ~ .date-input-icon { color: #ffb700; }
    </style>
    <style>
        /* ════ BOOKING PAGE STYLES ════ */
        .booking-container {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 40px;
            padding: 60px 5%;
            background-color: #000;
            min-height: 100vh;
        }

        .booking-form-section h1 {
            font-family: 'Oswald', sans-serif;
            font-size: 2.2rem;
            font-weight: 700;
            font-style: italic;
            color: #fff;
            margin-bottom: 8px;
            letter-spacing: 1px;
        }

        .booking-form-section .subtitle {
            color: #666;
            font-size: 0.85rem;
            margin-bottom: 40px;
        }

        .booking-form {
            display: flex;
            flex-direction: column;
            gap: 32px;
        }

        .form-section h3 {
            font-family: 'Oswald', sans-serif;
            font-size: 0.95rem;
            font-weight: 700;
            color: #ffb700;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 16px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .form-row.full {
            grid-template-columns: 1fr;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #aaa;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .form-group input,
        .form-group select {
            background: #080808;
            border: 1px solid #1c1c1c;
            color: #fff;
            padding: 12px 14px;
            font-size: 0.9rem;
            font-family: 'Montserrat', sans-serif;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #ffb700;
        }

        .form-group input::placeholder {
            color: #444;
        }

        .addon-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: #080808;
            border: 1px solid #1c1c1c;
            border-radius: 3px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .addon-item:hover {
            border-color: #ffb700;
            background: #0a0a0a;
        }

        .addon-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #ffb700;
        }

        .addon-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex: 1;
        }

        .addon-name {
            font-size: 0.9rem;
            color: #fff;
            font-weight: 600;
        }

        .addon-desc {
            font-size: 0.75rem;
            color: #666;
        }

        .addon-price {
            font-size: 0.85rem;
            color: #ffb700;
            font-weight: 700;
        }

        .btn-submit {
            background: #ffb700;
            color: #000;
            border: none;
            padding: 16px 24px;
            font-size: 0.85rem;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 20px;
            width: 100%;
        }

        .btn-submit:hover {
            background: #e6a500;
        }

        /* ════ BOOKING SUMMARY (SIDEBAR) ════ */
        .booking-summary {
            position: sticky;
            top: 80px;
            background: #050505;
            border: 1px solid #1c1c1c;
            padding: 24px;
            height: fit-content;
        }

        .summary-title {
            font-family: 'Oswald', sans-serif;
            font-size: 0.95rem;
            font-weight: 700;
            color: #ffb700;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .summary-car {
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #1c1c1c;
        }

        .summary-car-img {
            width: 100%;
            aspect-ratio: 5/6;
            object-fit: cover;
            margin-bottom: 12px;
            display: block;
        }

        .summary-car-name {
            font-size: 0.95rem;
            color: #fff;
            font-weight: 700;
            font-family: 'Oswald', sans-serif;
            margin-bottom: 4px;
        }

        .summary-car-year {
            font-size: 0.75rem;
            color: #666;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85rem;
            padding: 8px 0;
            color: #aaa;
        }

        .summary-row.total {
            border-top: 1px solid #1c1c1c;
            padding-top: 12px;
            margin-top: 12px;
            font-weight: 700;
            color: #fff;
        }

        .summary-value {
            color: #ffb700;
            font-weight: 700;
        }

        .summary-value.total {
            font-size: 1.2rem;
            color: #ffb700;
        }

        @media (max-width: 1024px) {
            .booking-container {
                grid-template-columns: 1fr;
            }
            
            .booking-summary {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .booking-form-section h1 {
                font-size: 1.5rem;
            }
        }
    </style>
    <link rel="stylesheet" href="../responsive.css">
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar">
        <?php render_mobile_menu('bookings'); ?>
        <div class="logo-container">
            <a href="../index.php">
                <img src="../assets/webLogo.png" alt="Logo" class="logo-img">
            </a>
        </div>
        <div class="nav-menu">
            <a href="../index.php" class="nav-item">HOME</a>
            <a href="../Fleet/fleet.php" class="nav-item">FLEET</a>
            <a href="../profile.php" class="nav-item">
                <span style="display:inline-flex;align-items:center;gap:7px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <?php echo htmlspecialchars(strtoupper($_SESSION['customer_nama'] ?? 'MY PROFILE')); ?>
                </span>
            </a>
            <a href="../Login/logout.php" class="nav-item">LOGOUT</a>
        </div>
    </nav>

    <div class="booking-container">
        <div class="booking-form-section">
            <h1>BOOK YOUR DRIVE</h1>
            <p class="subtitle">Fill in your details and choose your preferred date</p>

            <form action="proses-booking.php" method="POST" class="booking-form" id="bookingForm">
                <input type="hidden" name="fleet_id" value="<?php echo $fleet_id; ?>">

                <!-- SECTION 1: PICK-UP & RETURN -->
                <div class="form-section">
                    <h3>1. PICK-UP & RETURN</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>PICK-UP LOCATION</label>
                            <select name="pickup_location" required>
                                <option value="">Select pick-up location</option>
                                <option value="jakarta">Jakarta (Senayan)</option>
                                <option value="bandung">Bandung (Dago)</option>
                                <option value="surabaya">Surabaya (Tunjungan)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>RETURN LOCATION</label>
                            <select name="return_location" required>
                                <option value="same as pick-up">Same as pick-up</option>
                                <option value="jakarta">Jakarta (Senayan)</option>
                                <option value="bandung">Bandung (Dago)</option>
                                <option value="surabaya">Surabaya (Tunjungan)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>PICK-UP DATE</label>
                            <div class="date-input-wrapper">
                                <input type="text" name="pickup_date" id="pickupDate" placeholder="dd/mm/yyyy" autocomplete="off" readonly required>
                                <span class="date-input-icon"></span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>PICK-UP TIME</label>
                            <input type="time" name="pickup_time" value="09:00" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>RETURN DATE</label>
                            <div class="date-input-wrapper">
                                <input type="text" name="return_date" id="returnDate" placeholder="dd/mm/yyyy" autocomplete="off" readonly required>
                                <span class="date-input-icon"></span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>RETURN TIME</label>
                            <input type="time" name="return_time" value="18:00" required>
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: DRIVER INFORMATION -->
                <div class="form-section">
                    <h3>2. DRIVER INFORMATION</h3>
                    
                    <div class="form-row full">
                        <div class="form-group">
                            <label>FULL NAME</label>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($customer['nama']); ?>" readonly>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>EMAIL ADDRESS</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($customer['email']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label>PHONE NUMBER</label>
                            <input type="tel" name="phone_number" value="<?php echo htmlspecialchars($customer['no_hp']); ?>" readonly>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>DRIVER'S LICENSE NUMBER</label>
                            <input type="text" name="license_number" placeholder="Enter your license number" required>
                        </div>
                        <div class="form-group">
                            <label>COUNTRY OF RESIDENCE</label>
                            <select name="country" required>
                                <option value="">Select country</option>
                                <option value="Indonesia">Indonesia</option>
                                <option value="Singapore">Singapore</option>
                                <option value="Malaysia">Malaysia</option>
                                <option value="Thailand">Thailand</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: ADD-ONS (OPTIONAL) -->
                <div class="form-section">
                    <h3>3. ADD-ONS (OPTIONAL)</h3>
                    
                    <?php foreach ($addons as $key => $price): ?>
                    <?php 
                        $labels = [
                            'additional_driver' => ['name' => 'Additional Driver', 'desc' => 'Add a professional chauffeur'],
                            'premium_insurance' => ['name' => 'Premium Insurance', 'desc' => 'Full coverage peace of mind'],
                            'gps_navigation' => ['name' => 'GPS Navigation', 'desc' => 'High-quality GPS system'],
                        ];
                        $label = $labels[$key] ?? ['name' => $key, 'desc' => ''];
                    ?>
                    <label class="addon-item">
                        <input type="checkbox" name="addons[]" value="<?php echo $key; ?>" data-price="<?php echo $price; ?>">
                        <div class="addon-info">
                            <div>
                                <div class="addon-name"><?php echo $label['name']; ?></div>
                                <div class="addon-desc"><?php echo $label['desc']; ?></div>
                            </div>
                            <div class="addon-price">+ IDR <?php echo number_format($price / 1000000, 1); ?>M</div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>

                <button type="submit" class="btn-submit">CONFIRM BOOKING →</button>
            </form>
        </div>

        <!-- BOOKING SUMMARY SIDEBAR -->
        <div class="booking-summary">
            <div class="summary-title">BOOKING SUMMARY</div>

            <div class="summary-car">
                <?php if (!empty($car['gambar']) && app_file_exists($car['gambar'])): ?>
                    <img src="<?php echo htmlspecialchars(app_asset($car['gambar'])); ?>" alt="<?php echo htmlspecialchars($car['nama']); ?>" class="summary-car-img">
                <?php else: ?>
                    <div style="width: 100%; aspect-ratio: 5/6; background: #080808; border: 1px solid #1c1c1c; display: flex; align-items: center; justify-content: center; color: #333; font-size: 0.7rem;">IMAGE COMING SOON</div>
                <?php endif; ?>
                <div class="summary-car-name"><?php echo htmlspecialchars($car['nama']); ?></div>
                <div class="summary-car-year"><?php echo $car['tahun']; ?> • <?php echo strtoupper($car['kategori']); ?></div>
            </div>

            <div class="summary-row">
                <span>PICK-UP</span>
                <span id="summaryPickup" class="summary-value">—</span>
            </div>
            <div class="summary-row">
                <span>RETURN</span>
                <span id="summaryReturn" class="summary-value">—</span>
            </div>
            <div class="summary-row">
                <span>DURATION</span>
                <span id="summaryDuration" class="summary-value">— days</span>
            </div>

            <div class="summary-row" style="border-top: 1px solid #1c1c1c; padding-top: 12px; margin-top: 12px;">
                <span>BASE PRICE</span>
                <span id="summaryBase" class="summary-value">IDR 0M</span>
            </div>

            <div id="addonsContainer"></div>

            <div class="summary-row total">
                <span>TOTAL ESTIMATED</span>
                <span id="summaryTotal" class="summary-value total">IDR 0M</span>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
    <script>
        const carPrice = <?php echo $car['harga_hari']; ?>;
        const addonsData = <?php echo json_encode($addons); ?>;

        // Internal date values in YYYY-MM-DD for calculation
        let pickupDateVal = null;
        let returnDateVal = null;

        const today = new Date();
        today.setHours(0,0,0,0);

        const pickupPicker = flatpickr('#pickupDate', {
            dateFormat: 'd/m/Y',
            minDate: 'today',
            disableMobile: true,
            onChange: function(selectedDates, dateStr) {
                if (selectedDates.length) {
                    pickupDateVal = selectedDates[0];
                    const nextDay = new Date(selectedDates[0]);
                    nextDay.setDate(nextDay.getDate() + 1);
                    returnPicker.set('minDate', nextDay);
                    if (returnDateVal && returnDateVal <= selectedDates[0]) {
                        returnPicker.clear();
                        returnDateVal = null;
                    }
                    updateSummary();
                }
            }
        });

        const returnPicker = flatpickr('#returnDate', {
            dateFormat: 'd/m/Y',
            minDate: new Date(today.getTime() + 86400000),
            disableMobile: true,
            onChange: function(selectedDates, dateStr) {
                if (selectedDates.length) {
                    returnDateVal = selectedDates[0];
                    updateSummary();
                }
            }
        });

        function updateSummary() {
            if (!pickupDateVal || !returnDateVal) return;

            const days = Math.ceil((returnDateVal - pickupDateVal) / (1000 * 60 * 60 * 24)) || 1;

            document.getElementById('summaryPickup').textContent = pickupDateVal.toLocaleDateString('id-ID', { month: 'short', day: 'numeric' });
            document.getElementById('summaryReturn').textContent = returnDateVal.toLocaleDateString('id-ID', { month: 'short', day: 'numeric' });
            document.getElementById('summaryDuration').textContent = days + ' day' + (days !== 1 ? 's' : '');

            const basePrice = carPrice * days;
            document.getElementById('summaryBase').textContent = 'IDR ' + (basePrice / 1000000).toFixed(1) + 'M';

            let addonsTotal = 0;
            let addonsHtml = '';
            const checkboxes = document.querySelectorAll('input[name="addons[]"]:checked');

            checkboxes.forEach(cb => {
                const price = parseInt(cb.dataset.price);
                addonsTotal += price;
                const addonName = cb.value.replace(/_/g, ' ').toUpperCase();
                addonsHtml += `<div class="summary-row"><span>${addonName}</span><span class="summary-value">+ IDR ${(price / 1000000).toFixed(1)}M</span></div>`;
            });

            document.getElementById('addonsContainer').innerHTML = addonsHtml;

            const totalPrice = basePrice + addonsTotal;
            document.getElementById('summaryTotal').textContent = 'IDR ' + (totalPrice / 1000000).toFixed(1) + 'M';
        }

        document.querySelectorAll('input[name="addons[]"]').forEach(cb => {
            cb.addEventListener('change', updateSummary);
        });

        // Override form hidden values before submit
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            if (!pickupDateVal || !returnDateVal) {
                e.preventDefault();
                alert('Please select both pick-up and return dates.');
                return;
            }
            // Format as YYYY-MM-DD for server
            const fmt = d => d.toISOString().split('T')[0];
            document.querySelector('input[name="pickup_date"]').value = fmt(pickupDateVal);
            document.querySelector('input[name="return_date"]').value = fmt(returnDateVal);
        });
    </script>

    <?php include __DIR__ . '/../footer.php'; ?>

</body>
</html>