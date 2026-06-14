<?php session_start(); require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ — Porsche Luxe Drive</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&family=Oswald:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="stylecss.css">
    <style>
        * { box-sizing: border-box; }
        body { background: #000; color: #ccc; }

        /* ══════════ HERO ══════════ */
        .faq-hero {
            position: relative;
            min-height: 320px;
            background: #050505;
            display: flex;
            align-items: flex-end;
            padding: 0 6% 52px;
            overflow: hidden;
            border-bottom: 1px solid #141414;
        }

        .faq-hero-bg {
            position: absolute; inset: 0;
            background:
                radial-gradient(ellipse 70% 100% at 100% 50%, rgba(255,183,0,0.07) 0%, transparent 65%),
                radial-gradient(ellipse 40% 60% at 0% 80%,   rgba(255,80,0,0.04)  0%, transparent 60%);
        }

        .faq-hero-grid {
            position: absolute; inset: 0;
            background-image:
                repeating-linear-gradient(90deg, transparent, transparent 80px, rgba(255,183,0,0.018) 80px, rgba(255,183,0,0.018) 81px),
                repeating-linear-gradient(0deg,  transparent, transparent 80px, rgba(255,183,0,0.010) 80px, rgba(255,183,0,0.010) 81px);
        }

        .faq-hero-content { position: relative; z-index: 2; width: 100%; }

        .faq-breadcrumb {
            position: absolute; top: 32px; left: 6%; z-index: 2;
            display: flex; align-items: center; gap: 8px;
            font-size: .68rem; color: #3a3a3a; letter-spacing: 1.5px; text-transform: uppercase;
        }
        .faq-breadcrumb a { color: #3a3a3a; text-decoration: none; transition: color .2s; }
        .faq-breadcrumb a:hover { color: #ffb700; }
        .faq-breadcrumb .sep { color: #ffb700; }

        .faq-hero h1 {
            font-family: 'Oswald', sans-serif;
            font-size: 3.2rem; font-weight: 700;
            color: #fff; letter-spacing: 4px; line-height: 1;
            margin-bottom: 10px;
        }
        .faq-hero h1 span { color: #ffb700; }
        .faq-hero p { font-size: .82rem; color: #555; letter-spacing: .5px; max-width: 480px; }

        /* ══════════ CATEGORY TABS ══════════ */
        .faq-tabs-bar {
            background: #030303;
            border-bottom: 1px solid #141414;
            padding: 0 6%;
            display: flex;
            gap: 0;
            overflow-x: auto;
        }

        .faq-tab {
            padding: 18px 24px;
            font-size: .7rem; font-weight: 700; letter-spacing: 1.5px;
            text-transform: uppercase; color: #3a3a3a;
            cursor: pointer; border: none; background: none;
            border-bottom: 2px solid transparent;
            white-space: nowrap; transition: all .2s;
            font-family: 'Montserrat', sans-serif;
        }
        .faq-tab:hover { color: #888; }
        .faq-tab.active { color: #ffb700; border-bottom-color: #ffb700; }

        /* ══════════ MAIN LAYOUT ══════════ */
        .faq-wrapper {
            display: grid;
            grid-template-columns: 260px 1fr;
            min-height: calc(100vh - 400px);
        }

        /* ── Sidebar ── */
        .faq-sidebar {
            background: #030303;
            border-right: 1px solid #0e0e0e;
            padding: 36px 0;
            position: sticky;
            top: 0;
            height: fit-content;
        }

        .faq-sidebar-title {
            font-size: .6rem; color: #333; letter-spacing: 2.5px;
            text-transform: uppercase; padding: 0 24px 14px;
            border-bottom: 1px solid #0e0e0e; margin-bottom: 10px;
        }

        .faq-sidebar-item {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 24px; color: #3a3a3a; cursor: pointer;
            font-size: .75rem; font-weight: 600; letter-spacing: .5px;
            border-left: 2px solid transparent; transition: all .2s;
            user-select: none;
        }
        .faq-sidebar-item:hover { color: #888; background: #060606; }
        .faq-sidebar-item.active { color: #ffb700; border-left-color: #ffb700; background: #080800; }
        .faq-sidebar-item svg { width: 15px; height: 15px; stroke: currentColor; stroke-width: 1.8; fill: none; stroke-linecap: round; stroke-linejoin: round; flex-shrink: 0; }
        .faq-sidebar-count {
            margin-left: auto; font-size: .6rem; color: #2a2a2a;
            background: #0a0a0a; padding: 2px 7px; border: 1px solid #181818;
        }
        .faq-sidebar-item.active .faq-sidebar-count { color: #664400; border-color: #3a2500; background: #1a0e00; }

        /* ── Content ── */
        .faq-content {
            padding: 40px 5%;
        }

        .faq-section { display: none; }
        .faq-section.active { display: block; }

        .faq-section-header {
            margin-bottom: 28px;
        }
        .faq-section-eyebrow {
            font-size: .62rem; color: #444; letter-spacing: 3px;
            text-transform: uppercase; margin-bottom: 8px;
        }
        .faq-section-title {
            font-family: 'Oswald', sans-serif; font-size: 1.5rem;
            font-weight: 700; color: #fff; letter-spacing: 2px;
        }
        .faq-section-title span { color: #ffb700; }
        .faq-section-line { width: 40px; height: 2px; background: #ffb700; margin-top: 12px; }

        /* ── Accordion ── */
        .faq-list { display: flex; flex-direction: column; gap: 1px; }

        .faq-item {
            background: #060606;
            border: 1px solid #111;
            overflow: hidden;
            transition: border-color .2s;
        }
        .faq-item.open { border-color: #1e1600; }
        .faq-item:hover { border-color: #1a1a1a; }

        .faq-question {
            display: flex; align-items: center; justify-content: space-between;
            padding: 20px 24px; cursor: pointer; gap: 16px;
            user-select: none;
        }

        .faq-q-left { display: flex; align-items: center; gap: 16px; }

        .faq-q-num {
            font-family: 'Oswald', sans-serif; font-size: .75rem;
            color: #222; letter-spacing: 1px; flex-shrink: 0;
            transition: color .3s;
        }
        .faq-item.open .faq-q-num { color: #ffb700; }

        .faq-q-text {
            font-size: .88rem; font-weight: 700; color: #bbb;
            letter-spacing: .3px; line-height: 1.4;
            transition: color .2s;
        }
        .faq-item.open .faq-q-text,
        .faq-item:hover .faq-q-text { color: #fff; }

        .faq-toggle {
            width: 28px; height: 28px; flex-shrink: 0;
            border: 1px solid #1a1a1a; background: #0a0a0a;
            display: flex; align-items: center; justify-content: center;
            transition: all .3s;
        }
        .faq-toggle svg {
            width: 12px; height: 12px;
            stroke: #333; stroke-width: 2.5; fill: none;
            stroke-linecap: round; stroke-linejoin: round;
            transition: transform .3s, stroke .3s;
        }
        .faq-item.open .faq-toggle { border-color: #3a2500; background: #1a0e00; }
        .faq-item.open .faq-toggle svg { stroke: #ffb700; transform: rotate(45deg); }

        .faq-answer {
            max-height: 0; overflow: hidden;
            transition: max-height .4s ease, padding .3s ease;
            padding: 0 24px 0 56px;
        }
        .faq-item.open .faq-answer {
            max-height: 400px;
            padding: 0 24px 22px 56px;
        }

        .faq-answer p {
            font-size: .83rem; color: #555; line-height: 1.8;
            border-left: 2px solid #1a1200;
            padding-left: 16px;
        }

        .faq-answer ul {
            margin: 10px 0 0 0; padding: 0;
            list-style: none;
        }
        .faq-answer ul li {
            font-size: .8rem; color: #555; padding: 4px 0;
            display: flex; align-items: flex-start; gap: 8px;
        }
        .faq-answer ul li::before {
            content: '—'; color: #ffb700; flex-shrink: 0; margin-top: 1px;
        }

        /* ── Contact CTA ── */
        .faq-cta {
            margin-top: 48px;
            background: #060606;
            border: 1px solid #111;
            padding: 32px 36px;
            display: flex; align-items: center; justify-content: space-between; gap: 24px;
        }

        .faq-cta-left svg {
            width: 32px; height: 32px;
            stroke: #ffb700; stroke-width: 1.5; fill: none;
            stroke-linecap: round; stroke-linejoin: round;
            margin-bottom: 12px;
        }
        .faq-cta-title {
            font-family: 'Oswald', sans-serif; font-size: 1.1rem;
            color: #fff; letter-spacing: 2px; margin-bottom: 6px;
        }
        .faq-cta-sub { font-size: .78rem; color: #444; }

        .faq-cta-btns { display: flex; gap: 12px; flex-shrink: 0; }

        .btn-faq-wa {
            display: inline-flex; align-items: center; gap: 8px;
            background: #ffb700; color: #000; border: none;
            padding: 12px 22px; font-size: .72rem; font-weight: 800;
            letter-spacing: 1.5px; text-transform: uppercase;
            cursor: pointer; font-family: 'Montserrat', sans-serif;
            text-decoration: none; transition: background .2s;
        }
        .btn-faq-wa:hover { background: #e6a500; }
        .btn-faq-wa svg { width: 15px; height: 15px; stroke: currentColor; stroke-width: 2; fill: none; stroke-linecap: round; stroke-linejoin: round; }

        .btn-faq-fleet {
            display: inline-flex; align-items: center; gap: 8px;
            background: transparent; color: #555; border: 1px solid #1c1c1c;
            padding: 12px 22px; font-size: .72rem; font-weight: 700;
            letter-spacing: 1.5px; text-transform: uppercase;
            cursor: pointer; font-family: 'Montserrat', sans-serif;
            text-decoration: none; transition: all .2s;
        }
        .btn-faq-fleet:hover { border-color: #333; color: #888; }

        /* ── Search bar top ── */
        .faq-search-wrap {
            padding: 28px 5% 0;
            display: flex; justify-content: flex-end;
        }
        .faq-search-inner {
            position: relative; width: 320px;
        }
        .faq-search-inner svg {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            width: 15px; height: 15px; stroke: #333; stroke-width: 2; fill: none;
            stroke-linecap: round; stroke-linejoin: round; pointer-events: none;
        }
        .faq-search-input {
            width: 100%; background: #060606; border: 1px solid #141414;
            color: #bbb; padding: 11px 16px 11px 38px;
            font-size: .78rem; font-family: 'Montserrat', sans-serif;
            outline: none; transition: border-color .2s;
        }
        .faq-search-input:focus { border-color: #252500; }
        .faq-search-input::placeholder { color: #2a2a2a; }

        /* ══════════ RESPONSIVE ══════════ */
        @media (max-width: 900px) {
            .faq-wrapper { grid-template-columns: 1fr; }
            .faq-sidebar { position: static; display: flex; flex-wrap: wrap; padding: 16px; gap: 4px; border-right: none; border-bottom: 1px solid #0e0e0e; }
            .faq-sidebar-title { display: none; }
            .faq-sidebar-item { border: 1px solid #111; border-left: 2px solid transparent; padding: 8px 14px; font-size: .7rem; }
            .faq-sidebar-count { display: none; }
            .faq-cta { flex-direction: column; }
            .faq-cta-btns { flex-direction: column; width: 100%; }
        }
        @media (max-width: 600px) {
            .faq-hero h1 { font-size: 2.2rem; }
            .faq-search-wrap { padding: 20px 5% 0; }
            .faq-search-inner { width: 100%; }
        }
    </style>
    <link rel="stylesheet" href="responsive.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
        <?php render_mobile_menu(''); ?>
    <div class="logo-container">
        <a href="index.php">
            <img src="assets/webLogo.png" alt="Porsche Luxe Drive" class="logo-img">
        </a>
    </div>
    <div class="nav-menu">
        <a href="index.php" class="nav-item">HOME</a>
        <a href="Fleet/fleet.php" class="nav-item">FLEET</a>
        <a href="faq.php" class="nav-item" style="color:#ffb700">FAQ</a>
        <?php if (!empty($_SESSION['customer_id'])): ?>
            <a href="profile.php" class="nav-item nav-profile">
                <span style="display:inline-flex;align-items:center;gap:7px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <?php echo htmlspecialchars(strtoupper($_SESSION['customer_nama'] ?? 'PROFILE')); ?>
                </span>
            </a>
        <?php else: ?>
            <a href="Login/login.php" class="nav-item">SIGN IN</a>
        <?php endif; ?>
    </div>
</nav>

<!-- HERO -->
<header class="faq-hero">
    <div class="faq-hero-bg"></div>
    <div class="faq-hero-grid"></div>
    <div class="faq-breadcrumb">
        <a href="index.php">Home</a><span class="sep">›</span>
        <span style="color:#ffb700">FAQ</span>
    </div>
    <div class="faq-hero-content">
        <h1>FREQUENTLY ASKED <span>QUESTIONS</span></h1>
        <p>Everything you need to know about booking, payments, and driving with Porsche Luxe Drive.</p>
    </div>
</header>

<!-- SEARCH -->
<div class="faq-search-wrap">
    <div class="faq-search-inner">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" class="faq-search-input" id="faqSearch" placeholder="Search questions..." oninput="searchFAQ(this.value)">
    </div>
</div>

<!-- MAIN -->
<div class="faq-wrapper">

    <!-- SIDEBAR -->
    <aside class="faq-sidebar">
        <div class="faq-sidebar-title">Categories</div>

        <div class="faq-sidebar-item active" onclick="showCategory('booking')">
            <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            Booking & Reservations
            <span class="faq-sidebar-count">6</span>
        </div>
        <div class="faq-sidebar-item" onclick="showCategory('payment')">
            <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            Payment & Pricing
            <span class="faq-sidebar-count">5</span>
        </div>
        <div class="faq-sidebar-item" onclick="showCategory('vehicle')">
            <svg viewBox="0 0 24 24"><path d="M5 17H3a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v9a2 2 0 0 1-2 2h-2"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>
            Vehicle & Fleet
            <span class="faq-sidebar-count">5</span>
        </div>
        <div class="faq-sidebar-item" onclick="showCategory('requirements')">
            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14,2 14,8 20,8"/><line x1="9" y1="13" x2="15" y2="13"/><line x1="9" y1="17" x2="13" y2="17"/></svg>
            Requirements & Policy
            <span class="faq-sidebar-count">5</span>
        </div>
        <div class="faq-sidebar-item" onclick="showCategory('insurance')">
            <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            Insurance & Safety
            <span class="faq-sidebar-count">4</span>
        </div>
        <div class="faq-sidebar-item" onclick="showCategory('account')">
            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Account & Membership
            <span class="faq-sidebar-count">4</span>
        </div>
    </aside>

    <!-- CONTENT -->
    <div class="faq-content">

        <!-- ── BOOKING ── -->
        <div class="faq-section active" id="section-booking">
            <div class="faq-section-header">
                <div class="faq-section-eyebrow">Category 01</div>
                <div class="faq-section-title">Booking & <span>Reservations</span></div>
                <div class="faq-section-line"></div>
            </div>
            <div class="faq-list">
                <?php $booking_faqs = [
                    ["How do I make a booking?", "Browse our fleet, choose your vehicle, select your rental dates, and click Book Now. You'll fill in your personal details, pick-up preferences, and complete the payment. You'll receive a confirmation email once your booking is confirmed."],
                    ["Can I modify my booking after it's confirmed?", "Yes, you can request changes up to 24 hours before your scheduled pick-up date. Log in to your account, go to My Bookings, and select the booking you'd like to modify. Changes are subject to vehicle availability."],
                    ["How far in advance should I book?", "We recommend booking at least 3–5 days in advance to guarantee your preferred vehicle. During peak periods (holidays, weekends), we suggest booking 1–2 weeks ahead as our fleet is limited to maintain exclusivity."],
                    ["What happens if the vehicle I booked becomes unavailable?", "In the rare event a vehicle becomes unavailable, our team will contact you immediately to offer a suitable alternative from the same category or higher. If no alternative is accepted, you will receive a full refund."],
                    ["Can I book for someone else?", "Yes, you can book on behalf of another person. However, the primary driver must be present at pick-up with their own valid driving license and must meet all eligibility requirements."],
                    ["Is there a minimum rental period?", "Our minimum rental period is 1 day (24 hours). For certain high-demand vehicles such as the 911 GT3 RS, a minimum of 2 days may apply."],
                ]; ?>
                <?php foreach ($booking_faqs as $i => $faq): ?>
                <div class="faq-item" onclick="toggleFAQ(this)">
                    <div class="faq-question">
                        <div class="faq-q-left">
                            <span class="faq-q-num"><?php echo str_pad($i+1, 2, '0', STR_PAD_LEFT); ?></span>
                            <span class="faq-q-text"><?php echo $faq[0]; ?></span>
                        </div>
                        <div class="faq-toggle"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
                    </div>
                    <div class="faq-answer"><p><?php echo $faq[1]; ?></p></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── PAYMENT ── -->
        <div class="faq-section" id="section-payment">
            <div class="faq-section-header">
                <div class="faq-section-eyebrow">Category 02</div>
                <div class="faq-section-title">Payment & <span>Pricing</span></div>
                <div class="faq-section-line"></div>
            </div>
            <div class="faq-list">
                <?php $payment_faqs = [
                    ["What payment methods are accepted?", "We accept bank transfers and major debit/credit cards. Full payment is required at the time of booking to confirm your reservation. All transactions are secured and encrypted."],
                    ["Are there any hidden fees I should know about?", "No hidden fees. The price displayed on the booking page is the total cost for the rental period. Additional charges only apply if the vehicle is returned late, damaged, or with a fuel level below what was agreed."],
                    ["How is the daily rate calculated?", "Our daily rate is calculated per 24-hour period from the time of pick-up. Rates vary by vehicle model and are displayed clearly on each car's detail page. Longer rentals may qualify for a reduced rate."],
                    ["What is the refund policy for cancellations?", "Cancellations made 48 hours or more before pick-up receive a full refund. Cancellations within 24–48 hours receive a 50% refund. Cancellations within 24 hours are non-refundable. Refunds are processed within 5–7 business days."],
                    ["Is a deposit required?", "A security deposit equivalent to 1 day's rental rate may be required for select high-value vehicles. This deposit is fully refundable upon return of the vehicle in its original condition."],
                ]; ?>
                <?php foreach ($payment_faqs as $i => $faq): ?>
                <div class="faq-item" onclick="toggleFAQ(this)">
                    <div class="faq-question">
                        <div class="faq-q-left">
                            <span class="faq-q-num"><?php echo str_pad($i+1, 2, '0', STR_PAD_LEFT); ?></span>
                            <span class="faq-q-text"><?php echo $faq[0]; ?></span>
                        </div>
                        <div class="faq-toggle"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
                    </div>
                    <div class="faq-answer"><p><?php echo $faq[1]; ?></p></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── VEHICLE ── -->
        <div class="faq-section" id="section-vehicle">
            <div class="faq-section-header">
                <div class="faq-section-eyebrow">Category 03</div>
                <div class="faq-section-title">Vehicle & <span>Fleet</span></div>
                <div class="faq-section-line"></div>
            </div>
            <div class="faq-list">
                <?php $vehicle_faqs = [
                    ["What types of vehicles are available?", "Our fleet consists exclusively of Porsche models across four categories: Sports Cars (911 series, Cayman), SUVs (Cayenne, Macan), Electric vehicles (Taycan), and Classic models. All vehicles are 2022 or newer and maintained to the highest standards."],
                    ["Are the vehicles maintained regularly?", "Yes. Every vehicle undergoes a full inspection and professional detailing before and after each rental. Engine checks, tyre pressure, fluid levels, and safety systems are verified before the vehicle is handed over to you."],
                    ["Can I take the vehicle outside the city?", "Yes, inter-city travel within Indonesia is permitted. International travel or crossing into other countries is not permitted without prior written approval from our team."],
                    ["What happens if the vehicle breaks down during my rental?", "In the event of a breakdown, contact our 24/7 support line immediately. We will arrange roadside assistance or a vehicle replacement at no additional charge if the issue is not due to driver negligence."],
                    ["Can I request a specific vehicle colour or spec?", "Vehicle availability is displayed on our fleet page in real-time. We cannot guarantee a specific colour as we assign the available unit of your chosen model. If you have a specific preference, contact us before booking and we'll do our best to accommodate."],
                ]; ?>
                <?php foreach ($vehicle_faqs as $i => $faq): ?>
                <div class="faq-item" onclick="toggleFAQ(this)">
                    <div class="faq-question">
                        <div class="faq-q-left">
                            <span class="faq-q-num"><?php echo str_pad($i+1, 2, '0', STR_PAD_LEFT); ?></span>
                            <span class="faq-q-text"><?php echo $faq[0]; ?></span>
                        </div>
                        <div class="faq-toggle"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
                    </div>
                    <div class="faq-answer"><p><?php echo $faq[1]; ?></p></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── REQUIREMENTS ── -->
        <div class="faq-section" id="section-requirements">
            <div class="faq-section-header">
                <div class="faq-section-eyebrow">Category 04</div>
                <div class="faq-section-title">Requirements & <span>Policy</span></div>
                <div class="faq-section-line"></div>
            </div>
            <div class="faq-list">
                <?php $req_faqs = [
                    ["What documents do I need to rent a vehicle?", "You will need a valid Indonesian driving licence (SIM A), a national ID card (KTP) or passport for international guests, and the payment card used at booking. All documents must be original — photocopies are not accepted."],
                    ["Is there a minimum age requirement?", "The minimum age to rent is 21 years old. Drivers between 21–25 may be subject to a young driver surcharge for certain high-performance models. Drivers must have held a valid licence for at least 2 years."],
                    ["What is the fuel policy?", "All vehicles are provided with a full tank of fuel. You are required to return the vehicle with a full tank. If returned with less fuel, a refuelling fee will be charged based on the missing amount plus a service charge."],
                    ["Are there mileage limits?", "Standard rentals include a daily limit of 300 km. Excess mileage is charged at IDR 5,000 per km. Unlimited mileage packages are available for rentals of 5 days or more — ask our team when booking."],
                    ["Can I add an additional driver?", "Yes. Additional drivers can be added to the rental at no extra charge. Each additional driver must be present at pick-up and must meet the same age and licence requirements as the primary driver."],
                ]; ?>
                <?php foreach ($req_faqs as $i => $faq): ?>
                <div class="faq-item" onclick="toggleFAQ(this)">
                    <div class="faq-question">
                        <div class="faq-q-left">
                            <span class="faq-q-num"><?php echo str_pad($i+1, 2, '0', STR_PAD_LEFT); ?></span>
                            <span class="faq-q-text"><?php echo $faq[0]; ?></span>
                        </div>
                        <div class="faq-toggle"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
                    </div>
                    <div class="faq-answer"><p><?php echo $faq[1]; ?></p></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── INSURANCE ── -->
        <div class="faq-section" id="section-insurance">
            <div class="faq-section-header">
                <div class="faq-section-eyebrow">Category 05</div>
                <div class="faq-section-title">Insurance & <span>Safety</span></div>
                <div class="faq-section-line"></div>
            </div>
            <div class="faq-list">
                <?php $ins_faqs = [
                    ["Is insurance included in the rental price?", "Yes. Basic comprehensive insurance is included in all rentals at no extra cost. This covers third-party liability and accidental damage, subject to an excess/deductible amount. You can upgrade to zero-excess cover for an additional daily fee."],
                    ["What should I do if I'm involved in an accident?", "Stop the vehicle safely, ensure all parties are unharmed, and call the police if required. Then contact our 24/7 support line immediately. Do not admit liability or make any agreements with third parties. We will guide you through the process."],
                    ["What damages are not covered by insurance?", "Insurance does not cover: damage caused by driving under the influence of alcohol or drugs, deliberate damage, damage caused by off-road driving, tyre and rim damage from kerb impact, and losses due to personal negligence."],
                    ["Are personal belongings inside the vehicle covered?", "Personal belongings left inside the vehicle are not covered by our insurance. We recommend not leaving valuables in the car. Porsche Luxe Drive is not liable for theft of or damage to personal items."],
                ]; ?>
                <?php foreach ($ins_faqs as $i => $faq): ?>
                <div class="faq-item" onclick="toggleFAQ(this)">
                    <div class="faq-question">
                        <div class="faq-q-left">
                            <span class="faq-q-num"><?php echo str_pad($i+1, 2, '0', STR_PAD_LEFT); ?></span>
                            <span class="faq-q-text"><?php echo $faq[0]; ?></span>
                        </div>
                        <div class="faq-toggle"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
                    </div>
                    <div class="faq-answer"><p><?php echo $faq[1]; ?></p></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── ACCOUNT ── -->
        <div class="faq-section" id="section-account">
            <div class="faq-section-header">
                <div class="faq-section-eyebrow">Category 06</div>
                <div class="faq-section-title">Account & <span>Membership</span></div>
                <div class="faq-section-line"></div>
            </div>
            <div class="faq-list">
                <?php $acc_faqs = [
                    ["Do I need an account to book?", "Yes, an account is required to make a booking. Registration is free and takes under a minute. Having an account lets you track your bookings, save favourites, and build your membership rank over time."],
                    ["What are the membership ranks?", "We have four membership tiers based on your cumulative spend: Bronze (starting rank), Silver (IDR 1M+), Gold (IDR 5M+), and Platinum (IDR 15M+). Higher ranks unlock priority booking and exclusive benefits."],
                    ["How do I reset my password?", "On the login page, click 'Forgot Password' and enter your registered email address. You'll receive a reset link valid for 24 hours. If you don't receive the email, check your spam folder or contact our support team."],
                    ["How do I delete my account?", "To request account deletion, contact us via WhatsApp or email with your registered email address. Account deletion is permanent and will remove all booking history and membership points. Please note that any active bookings must be completed or cancelled first."],
                ]; ?>
                <?php foreach ($acc_faqs as $i => $faq): ?>
                <div class="faq-item" onclick="toggleFAQ(this)">
                    <div class="faq-question">
                        <div class="faq-q-left">
                            <span class="faq-q-num"><?php echo str_pad($i+1, 2, '0', STR_PAD_LEFT); ?></span>
                            <span class="faq-q-text"><?php echo $faq[0]; ?></span>
                        </div>
                        <div class="faq-toggle"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
                    </div>
                    <div class="faq-answer"><p><?php echo $faq[1]; ?></p></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── CTA ── -->
        <div class="faq-cta">
            <div class="faq-cta-left">
                <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <div class="faq-cta-title">STILL HAVE QUESTIONS?</div>
                <div class="faq-cta-sub">Our team is available 7 days a week, 08:00 – 22:00 WIB.</div>
            </div>
            <div class="faq-cta-btns">
                <a href="Login/login.php?next=contact#contact-support" class="btn-faq-wa">
                    <img src="assets/whatsapp logo.png" alt="WhatsApp" style="width:16px;height:16px;object-fit:contain;">
                    Contact Support
                </a>
                <a href="Fleet/fleet.php" class="btn-faq-fleet">Browse Fleet →</a>
            </div>
        </div>

    </div><!-- /faq-content -->
</div><!-- /faq-wrapper -->

<?php include 'footer.php'; ?>

<script>
    // ── Category switching ──
    function showCategory(cat) {
        document.querySelectorAll('.faq-section').forEach(s => s.classList.remove('active'));
        document.querySelectorAll('.faq-sidebar-item').forEach(i => i.classList.remove('active'));
        document.getElementById('section-' + cat).classList.add('active');
        event.currentTarget.classList.add('active');
        // Close all open items
        document.querySelectorAll('.faq-item.open').forEach(i => i.classList.remove('open'));
    }

    // ── Accordion toggle ──
    function toggleFAQ(el) {
        const wasOpen = el.classList.contains('open');
        // Close siblings
        el.closest('.faq-list').querySelectorAll('.faq-item').forEach(i => i.classList.remove('open'));
        if (!wasOpen) el.classList.add('open');
    }

    // ── Search ──
    function searchFAQ(query) {
        query = query.trim().toLowerCase();
        if (!query) {
            // Restore normal view
            document.querySelectorAll('.faq-item').forEach(item => {
                item.style.display = '';
            });
            return;
        }

        // Show all sections temporarily to search across them
        let firstMatch = null;
        document.querySelectorAll('.faq-section').forEach(section => {
            let hasVisible = false;
            section.querySelectorAll('.faq-item').forEach(item => {
                const qText = item.querySelector('.faq-q-text').textContent.toLowerCase();
                const aText = item.querySelector('.faq-answer p').textContent.toLowerCase();
                const match = qText.includes(query) || aText.includes(query);
                item.style.display = match ? '' : 'none';
                if (match) {
                    hasVisible = true;
                    if (!firstMatch) firstMatch = section.id.replace('section-', '');
                }
            });
            section.style.display = hasVisible ? '' : 'none';
        });

        // Activate first matching category in sidebar
        if (firstMatch) {
            document.querySelectorAll('.faq-section').forEach(s => s.classList.remove('active'));
            document.querySelectorAll('.faq-sidebar-item').forEach(i => i.classList.remove('active'));
            const targetSection = document.getElementById('section-' + firstMatch);
            if (targetSection) targetSection.classList.add('active');
        }
    }
</script>
</body>
</html>