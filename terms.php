<?php
session_start();
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms &amp; Conditions — Porsche Luxe Drive</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&family=Oswald:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="stylecss.css">
    <style>
    /* ════ TERMS PAGE ════ */
    .terms-hero {
        background: #000;
        border-bottom: 1px solid #111;
        padding: 80px 5% 60px;
    }
    .terms-eyebrow {
        font-size: 0.62rem;
        font-weight: 800;
        letter-spacing: 3px;
        color: #ffb700;
        display: block;
        margin-bottom: 14px;
    }
    .terms-title {
        font-family: 'Oswald', sans-serif;
        font-size: clamp(2.2rem, 5vw, 3.8rem);
        font-weight: 700;
        font-style: italic;
        color: #fff;
        text-transform: uppercase;
        line-height: 0.95;
        margin: 0 0 20px;
    }
    .terms-meta {
        font-size: 0.65rem;
        color: #333;
        letter-spacing: 1.5px;
    }

    /* ════ CONTENT LAYOUT ════ */
    .terms-wrap {
        max-width: 820px;
        margin: 0 auto;
        padding: 70px 5% 80px;
    }

    /* ── Section anchors ── */
    .terms-section {
        margin-bottom: 52px;
        scroll-margin-top: 30px;
    }
    .terms-section-num {
        font-size: 0.58rem;
        font-weight: 800;
        letter-spacing: 2.5px;
        color: #ffb700;
        display: block;
        margin-bottom: 8px;
    }
    .terms-section-title {
        font-family: 'Oswald', sans-serif;
        font-size: 1.3rem;
        font-weight: 700;
        font-style: italic;
        color: #fff;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin: 0 0 18px;
        padding-bottom: 12px;
        border-bottom: 1px solid #111;
    }
    .terms-section p {
        font-size: 0.78rem;
        color: #666;
        line-height: 1.9;
        margin: 0 0 14px;
    }
    .terms-section ul {
        padding-left: 0;
        list-style: none;
        margin: 0 0 14px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .terms-section ul li {
        font-size: 0.78rem;
        color: #666;
        line-height: 1.7;
        padding-left: 18px;
        position: relative;
    }
    .terms-section ul li::before {
        content: '—';
        position: absolute;
        left: 0;
        color: #ffb700;
        font-size: 0.65rem;
    }

    /* ── Table of Contents ── */
    .toc {
        background: #050505;
        border: 1px solid #111;
        padding: 28px 32px;
        margin-bottom: 56px;
    }
    .toc-title {
        font-size: 0.62rem;
        font-weight: 800;
        letter-spacing: 2px;
        color: #444;
        margin-bottom: 16px;
        display: block;
    }
    .toc-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .toc-list li a {
        font-size: 0.72rem;
        color: #555;
        text-decoration: none;
        letter-spacing: 0.5px;
        transition: color 0.2s;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .toc-list li a:hover { color: #ffb700; }
    .toc-num {
        font-size: 0.58rem;
        color: #2a2a2a;
        font-weight: 800;
        letter-spacing: 1px;
        min-width: 24px;
    }

    /* ── Highlight box ── */
    .terms-note {
        background: #080800;
        border-left: 2px solid #ffb700;
        padding: 16px 20px;
        margin: 16px 0;
        font-size: 0.74rem;
        color: #666;
        line-height: 1.8;
    }
    .terms-note strong { color: #ffb700; font-weight: 700; }

    /* ── Contact block ── */
    .terms-contact {
        background: #050505;
        border: 1px solid #111;
        padding: 32px;
        text-align: center;
        margin-top: 60px;
    }
    .terms-contact p { font-size: 0.72rem; color: #555; margin: 0 0 16px; }
    .terms-contact a {
        display: inline-block;
        background: #ffb700;
        color: #000;
        font-size: 0.68rem;
        font-weight: 800;
        letter-spacing: 1.5px;
        padding: 12px 28px;
        text-decoration: none;
        transition: background 0.2s;
    }
    .terms-contact a:hover { background: #e6a500; }
    </style>
    <link rel="stylesheet" href="responsive.css">
</head>
<body>

<!-- NAV -->
<nav class="navbar">
        <?php render_mobile_menu(''); ?>
    <div class="logo-container">
        <a href="index.php">
            <img src="assets/webLogo.png" alt="Logo" class="logo-img">
        </a>
    </div>
    <div class="nav-menu">
        <a href="index.php" class="nav-item">HOME</a>
        <a href="Fleet/fleet.php" class="nav-item">FLEET</a>
        <?php if (!empty($_SESSION['customer_id'])): ?>
            <a href="profile.php" class="nav-item nav-profile">
                <span style="display:inline-flex;align-items:center;gap:7px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <?php echo htmlspecialchars(strtoupper($_SESSION['customer_nama'] ?? 'PROFILE')); ?>
                </span>
            </a>
        <?php else: ?>
            <a href="Login/login.php" class="nav-item">SIGN IN</a>
            <button class="btn-signup" onclick="openSignup()">SIGN UP</button>
        <?php endif; ?>
    </div>
</nav>

<!-- HERO -->
<div class="terms-hero">
    <span class="terms-eyebrow">LEGAL DOCUMENTS</span>
    <h1 class="terms-title">Terms &amp;<br>Conditions</h1>
    <span class="terms-meta">LAST UPDATED: <?php echo strtoupper(date('F j, Y')); ?></span>
</div>

<!-- CONTENT -->
<div class="terms-wrap">

    <div class="terms-note">
        <strong>Please read carefully.</strong> By accessing our website or renting any vehicle from Porsche Luxe Drive, you agree to be bound by these Terms and Conditions. If you do not agree, please refrain from using our services.
    </div>

    <!-- TABLE OF CONTENTS -->
    <div class="toc">
        <span class="toc-title">TABLE OF CONTENTS</span>
        <ul class="toc-list">
            <li><a href="#general"><span class="toc-num">01</span> General Terms</a></li>
            <li><a href="#rental"><span class="toc-num">02</span> Rental Policy</a></li>
            <li><a href="#payment"><span class="toc-num">03</span> Payment &amp; Pricing</a></li>
            <li><a href="#refund"><span class="toc-num">04</span> Cancellation &amp; Refund Policy</a></li>
            <li><a href="#liability"><span class="toc-num">05</span> Liability &amp; Insurance</a></li>
            <li><a href="#privacy"><span class="toc-num">06</span> Privacy Policy</a></li>
            <li><a href="#cookies"><span class="toc-num">07</span> Cookies Policy</a></li>
            <li><a href="#contact"><span class="toc-num">08</span> Contact</a></li>
        </ul>
    </div>

    <!-- 01 GENERAL -->
    <div class="terms-section" id="general">
        <span class="terms-section-num">01 — GENERAL TERMS</span>
        <h2 class="terms-section-title">General Terms of Use</h2>
        <p>Porsche Luxe Drive ("we", "our", or "the Company") provides premium vehicle rental services in Indonesia. These Terms and Conditions govern your use of our website and rental services.</p>
        <p>By completing a booking, you confirm that you have read, understood, and agreed to these terms in full. These terms may be updated periodically; continued use of our services constitutes acceptance of any revisions.</p>
        <ul>
            <li>You must be at least 21 years of age to rent a vehicle.</li>
            <li>You must hold a valid driver's license with a minimum of 2 years of driving experience.</li>
            <li>All information provided during registration and booking must be accurate and truthful.</li>
            <li>We reserve the right to refuse service to anyone at our discretion.</li>
        </ul>
    </div>

    <!-- 02 RENTAL -->
    <div class="terms-section" id="rental">
        <span class="terms-section-num">02 — RENTAL POLICY</span>
        <h2 class="terms-section-title">Rental Policy</h2>
        <p>All rentals are subject to vehicle availability. A booking is only confirmed once payment has been processed and a confirmation is issued by us.</p>
        <ul>
            <li>A valid government-issued ID or passport is required at the time of pickup.</li>
            <li>A security deposit of IDR 5,000,000 is required for all rentals and will be returned upon vehicle inspection after return.</li>
            <li>Vehicles must be returned in the same condition as received, with a full fuel tank (for non-electric vehicles).</li>
            <li>Late returns are charged at 1.5× the standard daily rate per additional day.</li>
            <li>Vehicles may not be used for racing, off-road driving, or any illegal activities.</li>
            <li>Smoking is strictly prohibited inside any rental vehicle. A cleaning fee of IDR 500,000 applies for violations.</li>
            <li>The renter is responsible for all traffic fines incurred during the rental period.</li>
        </ul>
        <div class="terms-note">
            <strong>Note:</strong> Vehicles may only be operated within Indonesian territory unless a prior written agreement has been made with Porsche Luxe Drive.
        </div>
    </div>

    <!-- 03 PAYMENT -->
    <div class="terms-section" id="payment">
        <span class="terms-section-num">03 — PAYMENT & PRICING</span>
        <h2 class="terms-section-title">Payment &amp; Pricing</h2>
        <p>All prices are listed in Indonesian Rupiah (IDR) and are inclusive of applicable taxes unless stated otherwise. Prices are per calendar day and may change without prior notice.</p>
        <ul>
            <li>Full payment is required to confirm a booking.</li>
            <li>We accept bank transfer, credit card, and other payment methods listed at checkout.</li>
            <li>Credit card authorization holds may be placed for the security deposit amount.</li>
            <li>Any additional charges (damage, late return, cleaning, etc.) will be billed separately.</li>
        </ul>
    </div>

    <!-- 04 REFUND -->
    <div class="terms-section" id="refund">
        <span class="terms-section-num">04 — CANCELLATION & REFUND</span>
        <h2 class="terms-section-title">Cancellation &amp; Refund Policy</h2>
        <p>We understand that plans change. Our cancellation policy is as follows:</p>
        <ul>
            <li><strong style="color:#ccc;">More than 72 hours before pickup</strong> — Full refund, minus a 5% processing fee.</li>
            <li><strong style="color:#ccc;">24–72 hours before pickup</strong> — 50% refund of the total booking amount.</li>
            <li><strong style="color:#ccc;">Less than 24 hours before pickup</strong> — No refund.</li>
            <li><strong style="color:#ccc;">No-show</strong> — No refund. The booking is considered forfeited.</li>
        </ul>
        <div class="terms-note">
            <strong>Refund timeline:</strong> Approved refunds are processed within 7–14 business days, depending on your payment method and bank.
        </div>
    </div>

    <!-- 05 LIABILITY -->
    <div class="terms-section" id="liability">
        <span class="terms-section-num">05 — LIABILITY & INSURANCE</span>
        <h2 class="terms-section-title">Liability &amp; Insurance</h2>
        <p>All vehicles come with comprehensive insurance coverage. However, certain situations are excluded from coverage:</p>
        <ul>
            <li>Damage caused by reckless or negligent driving.</li>
            <li>Damage incurred while driving under the influence of alcohol or drugs.</li>
            <li>Damage from use of the vehicle outside agreed terms (racing, off-road, etc.).</li>
            <li>Personal belongings left inside the vehicle — we are not responsible for loss or theft.</li>
        </ul>
        <p>In the event of an accident, the renter must immediately contact local authorities and notify Porsche Luxe Drive within 2 hours of the incident. Failure to report may void insurance coverage.</p>
        <p>Porsche Luxe Drive shall not be liable for any indirect, incidental, or consequential damages arising from the use of our rental vehicles.</p>
    </div>

    <!-- 06 PRIVACY -->
    <div class="terms-section" id="privacy">
        <span class="terms-section-num">06 — PRIVACY POLICY</span>
        <h2 class="terms-section-title">Privacy Policy</h2>
        <p>Your privacy matters to us. We collect personal information solely to process your bookings and improve our services.</p>
        <ul>
            <li>We collect: name, email address, phone number, ID/passport details, and payment information.</li>
            <li>Your data is never sold or shared with third parties for marketing purposes.</li>
            <li>We use industry-standard security measures to protect your information.</li>
            <li>You may request deletion of your account and personal data at any time by contacting us.</li>
        </ul>
        <p>By using our services, you consent to the collection and use of your information as described in this policy.</p>
    </div>

    <!-- 07 COOKIES -->
    <div class="terms-section" id="cookies">
        <span class="terms-section-num">07 — COOKIES POLICY</span>
        <h2 class="terms-section-title">Cookies Policy</h2>
        <p>We use cookies and similar tracking technologies to improve your experience on our website. Cookies are small text files stored on your device.</p>
        <ul>
            <li><strong style="color:#ccc;">Essential cookies</strong> — Required for the website to function properly (login sessions, booking state).</li>
            <li><strong style="color:#ccc;">Preference cookies</strong> — Remember your settings and preferences across visits.</li>
            <li><strong style="color:#ccc;">Analytics cookies</strong> — Help us understand how visitors interact with our site so we can improve it.</li>
        </ul>
        <p>You may disable cookies at any time through your browser settings. Note that disabling essential cookies may affect website functionality such as staying logged in.</p>
        <div class="terms-note">
            <strong>Note:</strong> We do not use cookies for advertising or sell any cookie data to third parties.
        </div>
    </div>

    <!-- 08 CONTACT -->
    <div class="terms-section" id="contact">
        <span class="terms-section-num">08 — CONTACT</span>
        <h2 class="terms-section-title">Questions &amp; Contact</h2>
        <p>If you have any questions regarding these Terms and Conditions, please don't hesitate to reach out to our team.</p>
        <ul>
            <li>Email: info@porscheluxedrive.com</li>
            <li>Phone: +62 878 6922 2283</li>
            <li>Address: Jl. Sudirman No. 123, Jakarta 10220, Indonesia</li>
            <li>Hours: Monday – Sunday, 08:00 – 22:00 WIB</li>
        </ul>
    </div>

    <div class="terms-contact">
        <p>Our team is available 24/7 to assist you with any questions or concerns.</p>
        <a href="Login/login.php?next=contact#contact-support">CONTACT SUPPORT →</a>
    </div>

</div>

<?php include 'footer.php'; ?>
<?php include __DIR__ . '/Login/signup-modal.php'; ?>
</body>
</html>
