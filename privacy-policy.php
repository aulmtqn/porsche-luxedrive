<?php session_start(); require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy — Porsche Luxe Drive</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&family=Oswald:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="stylecss.css">
    <style>
        * { box-sizing: border-box; }
        body { background: #000; color: #ccc; }

        /* ══════════ HERO ══════════ */
        .pp-hero {
            position: relative;
            min-height: 280px;
            background: #050505;
            display: flex;
            align-items: flex-end;
            padding: 0 6% 48px;
            overflow: hidden;
            border-bottom: 1px solid #141414;
        }

        .pp-hero-bg {
            position: absolute; inset: 0;
            background:
                radial-gradient(ellipse 60% 90% at 100% 50%, rgba(255,183,0,0.06) 0%, transparent 65%),
                radial-gradient(ellipse 40% 60% at 0% 80%,   rgba(255,80,0,0.03)  0%, transparent 60%);
        }

        .pp-hero-grid {
            position: absolute; inset: 0;
            background-image:
                repeating-linear-gradient(90deg, transparent, transparent 80px, rgba(255,183,0,0.015) 80px, rgba(255,183,0,0.015) 81px),
                repeating-linear-gradient(0deg,  transparent, transparent 80px, rgba(255,183,0,0.008) 80px, rgba(255,183,0,0.008) 81px);
        }

        .pp-breadcrumb {
            position: absolute; top: 32px; left: 6%; z-index: 2;
            display: flex; align-items: center; gap: 8px;
            font-size: .68rem; color: #3a3a3a; letter-spacing: 1.5px; text-transform: uppercase;
        }
        .pp-breadcrumb a { color: #3a3a3a; text-decoration: none; transition: color .2s; }
        .pp-breadcrumb a:hover { color: #ffb700; }
        .pp-breadcrumb .sep { color: #ffb700; }

        .pp-hero-content { position: relative; z-index: 2; width: 100%; }

        .pp-hero h1 {
            font-family: 'Oswald', sans-serif;
            font-size: 3rem; font-weight: 700;
            color: #fff; letter-spacing: 4px; line-height: 1;
            margin-bottom: 10px;
        }
        .pp-hero h1 span { color: #ffb700; }
        .pp-hero-meta {
            display: flex; align-items: center; gap: 24px;
            margin-top: 14px;
        }
        .pp-hero-meta span {
            font-size: .68rem; color: #3a3a3a; letter-spacing: 1px;
        }
        .pp-hero-meta span strong { color: #555; }

        /* ══════════ LAYOUT ══════════ */
        .pp-wrapper {
            display: grid;
            grid-template-columns: 240px 1fr;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 0 80px;
        }

        /* ── TOC Sidebar ── */
        .pp-toc {
            padding: 40px 0 40px 5%;
            position: sticky;
            top: 0;
            height: fit-content;
        }

        .pp-toc-title {
            font-size: .58rem; color: #333; letter-spacing: 2.5px;
            text-transform: uppercase; margin-bottom: 16px;
            padding-bottom: 10px; border-bottom: 1px solid #0e0e0e;
        }

        .pp-toc-item {
            display: block; padding: 9px 0 9px 12px;
            color: #333; text-decoration: none;
            font-size: .72rem; font-weight: 600; letter-spacing: .3px;
            border-left: 2px solid transparent;
            transition: all .2s; line-height: 1.4;
        }
        .pp-toc-item:hover { color: #777; border-left-color: #333; }
        .pp-toc-item.active { color: #ffb700; border-left-color: #ffb700; }

        .pp-toc-num {
            font-size: .58rem; color: #2a2a2a; margin-right: 6px;
            font-family: 'Oswald', sans-serif; letter-spacing: 1px;
        }

        /* ── Content ── */
        .pp-content {
            padding: 40px 6% 0 4%;
        }

        .pp-intro {
            background: #060606;
            border: 1px solid #111;
            border-left: 3px solid #ffb700;
            padding: 20px 24px;
            margin-bottom: 48px;
        }
        .pp-intro p {
            font-size: .82rem; color: #555; line-height: 1.8; margin: 0;
        }
        .pp-intro strong { color: #888; }

        /* Section */
        .pp-section {
            margin-bottom: 52px;
            scroll-margin-top: 24px;
        }

        .pp-section-header {
            display: flex; align-items: flex-start; gap: 16px;
            margin-bottom: 20px; padding-bottom: 14px;
            border-bottom: 1px solid #0e0e0e;
        }

        .pp-section-num {
            font-family: 'Oswald', sans-serif; font-size: 1.8rem;
            font-weight: 700; color: #1a1200; line-height: 1;
            flex-shrink: 0; margin-top: 2px;
            letter-spacing: 1px;
        }

        .pp-section-title {
            font-family: 'Oswald', sans-serif; font-size: 1.15rem;
            font-weight: 700; color: #fff; letter-spacing: 2px;
            line-height: 1.2; margin-bottom: 4px;
        }
        .pp-section-title span { color: #ffb700; }

        .pp-section-sub {
            font-size: .65rem; color: #333; letter-spacing: 1.5px; text-transform: uppercase;
        }

        .pp-body p {
            font-size: .83rem; color: #888; line-height: 1.9;
            margin-bottom: 14px;
        }
        .pp-body p:last-child { margin-bottom: 0; }

        .pp-body ul {
            margin: 0 0 16px 0; padding: 0; list-style: none;
        }
        .pp-body ul li {
            font-size: .82rem; color: #888; line-height: 1.8;
            padding: 5px 0 5px 18px; position: relative;
        }
        .pp-body ul li::before {
            content: ''; position: absolute; left: 0; top: 14px;
            width: 5px; height: 1px; background: #ffb700;
        }

        .pp-body strong { color: #888; font-weight: 700; }

        .pp-highlight-box {
            background: #060606; border: 1px solid #111;
            padding: 18px 20px; margin: 16px 0;
        }
        .pp-highlight-box p {
            margin: 0; font-size: .8rem; color: #777;
        }
        .pp-highlight-box strong { color: #666; }

        /* Contact card */
        .pp-contact-card {
            background: #060606; border: 1px solid #111;
            padding: 28px 28px; margin-top: 24px;
            display: flex; align-items: flex-start; gap: 20px;
        }
        .pp-contact-card svg {
            width: 28px; height: 28px; flex-shrink: 0;
            stroke: #ffb700; stroke-width: 1.5; fill: none;
            stroke-linecap: round; stroke-linejoin: round;
            margin-top: 2px;
        }
        .pp-contact-title {
            font-family: 'Oswald', sans-serif; font-size: .9rem;
            color: #fff; letter-spacing: 2px; margin-bottom: 8px;
        }
        .pp-contact-detail {
            font-size: .78rem; color: #777; line-height: 1.8;
        }
        .pp-contact-detail a { color: #ffb700; text-decoration: none; }
        .pp-contact-detail a:hover { text-decoration: underline; }

        /* ══════════ RESPONSIVE ══════════ */
        @media (max-width: 900px) {
            .pp-wrapper { grid-template-columns: 1fr; }
            .pp-toc { position: static; padding: 24px 5%; display: flex; flex-wrap: wrap; gap: 4px; }
            .pp-toc-title { width: 100%; }
            .pp-toc-item { border: 1px solid #111; border-left: 2px solid transparent; padding: 6px 12px; font-size: .68rem; }
            .pp-hero h1 { font-size: 2.2rem; }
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
        <a href="faq.php" class="nav-item">FAQ</a>
        <?php if (!empty($_SESSION['customer_id'])): ?>
            <a href="profile.php" class="nav-item">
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
<header class="pp-hero">
    <div class="pp-hero-bg"></div>
    <div class="pp-hero-grid"></div>
    <div class="pp-breadcrumb">
        <a href="index.php">Home</a><span class="sep">›</span>
        <span style="color:#ffb700">Privacy Policy</span>
    </div>
    <div class="pp-hero-content">
        <h1>PRIVACY <span>POLICY</span></h1>
        <div class="pp-hero-meta">
            <span>Last updated: <strong>June 2025</strong></span>
            <span>|</span>
            <span>Effective: <strong>June 1, 2025</strong></span>
        </div>
    </div>
</header>

<!-- MAIN -->
<div class="pp-wrapper">

    <!-- TOC -->
    <aside class="pp-toc">
        <div class="pp-toc-title">Contents</div>
        <a href="#s1"  class="pp-toc-item"><span class="pp-toc-num">01</span> Information We Collect</a>
        <a href="#s2"  class="pp-toc-item"><span class="pp-toc-num">02</span> How We Use Your Data</a>
        <a href="#s3"  class="pp-toc-item"><span class="pp-toc-num">03</span> Data Sharing</a>
        <a href="#s4"  class="pp-toc-item"><span class="pp-toc-num">04</span> Cookies</a>
        <a href="#s5"  class="pp-toc-item"><span class="pp-toc-num">05</span> Data Security</a>
        <a href="#s6"  class="pp-toc-item"><span class="pp-toc-num">06</span> Data Retention</a>
        <a href="#s7"  class="pp-toc-item"><span class="pp-toc-num">07</span> Your Rights</a>
        <a href="#s8"  class="pp-toc-item"><span class="pp-toc-num">08</span> Third-Party Links</a>
        <a href="#s9"  class="pp-toc-item"><span class="pp-toc-num">09</span> Children's Privacy</a>
        <a href="#s10" class="pp-toc-item"><span class="pp-toc-num">10</span> Policy Changes</a>
        <a href="#s11" class="pp-toc-item"><span class="pp-toc-num">11</span> Contact Us</a>
    </aside>

    <!-- CONTENT -->
    <div class="pp-content">

        <div class="pp-intro">
            <p>
                Porsche Luxe Drive (<strong>"we," "our," or "us"</strong>) is committed to protecting your personal information.
                This Privacy Policy explains how we collect, use, disclose, and safeguard your data when you use our website or services.
                By accessing or using Porsche Luxe Drive, you agree to the terms of this policy.
            </p>
        </div>

        <!-- 01 -->
        <div class="pp-section" id="s1">
            <div class="pp-section-header">
                <div class="pp-section-num">01</div>
                <div>
                    <div class="pp-section-title">Information We <span>Collect</span></div>
                    <div class="pp-section-sub">What data we gather from you</div>
                </div>
            </div>
            <div class="pp-body">
                <p>We collect information you provide directly when you register, make a booking, or contact us, as well as information gathered automatically when you use our platform.</p>
                <p><strong>Personal information you provide:</strong></p>
                <ul>
                    <li>Full name, email address, phone number, and home address</li>
                    <li>Government-issued ID (KTP or passport) submitted during booking verification</li>
                    <li>Driving licence number and validity period</li>
                    <li>Payment information (processed securely — we do not store full card details)</li>
                    <li>Booking history, preferences, and communications with our support team</li>
                </ul>
                <p><strong>Information collected automatically:</strong></p>
                <ul>
                    <li>IP address, browser type, and device information</li>
                    <li>Pages visited, time spent on the site, and clickstream data</li>
                    <li>Cookies and similar tracking technologies (see Section 4)</li>
                </ul>
            </div>
        </div>

        <!-- 02 -->
        <div class="pp-section" id="s2">
            <div class="pp-section-header">
                <div class="pp-section-num">02</div>
                <div>
                    <div class="pp-section-title">How We Use <span>Your Data</span></div>
                    <div class="pp-section-sub">Purposes for processing your information</div>
                </div>
            </div>
            <div class="pp-body">
                <p>We use your personal data only for legitimate purposes directly related to delivering and improving our services:</p>
                <ul>
                    <li>To process and manage your vehicle bookings and reservations</li>
                    <li>To verify your identity and driving eligibility before rental</li>
                    <li>To communicate with you about your bookings, including confirmations and updates</li>
                    <li>To process payments and manage your membership account</li>
                    <li>To calculate and update your membership rank (Bronze, Silver, Gold, Platinum)</li>
                    <li>To respond to support inquiries and resolve complaints</li>
                    <li>To improve our website, fleet offerings, and overall user experience</li>
                    <li>To comply with applicable laws, regulations, and legal obligations</li>
                </ul>
                <div class="pp-highlight-box">
                    <p><strong>We do not sell your personal data</strong> to third parties for marketing purposes, and we do not use your data for automated profiling that produces legal or significant effects on you.</p>
                </div>
            </div>
        </div>

        <!-- 03 -->
        <div class="pp-section" id="s3">
            <div class="pp-section-header">
                <div class="pp-section-num">03</div>
                <div>
                    <div class="pp-section-title">Data <span>Sharing</span></div>
                    <div class="pp-section-sub">Who may access your information</div>
                </div>
            </div>
            <div class="pp-body">
                <p>We do not share your personal information with third parties except in the following circumstances:</p>
                <ul>
                    <li><strong>Service providers:</strong> Trusted vendors who assist us in operating our platform (e.g. payment processors, email services) and who are contractually bound to handle your data securely</li>
                    <li><strong>Insurance partners:</strong> Your basic information may be shared with our insurance provider solely for the purpose of covering your rental period</li>
                    <li><strong>Legal obligations:</strong> We may disclose data when required to comply with a court order, law enforcement request, or applicable regulation</li>
                    <li><strong>Business transfers:</strong> In the event of a merger or acquisition, your data may be transferred to the successor entity under equivalent privacy protections</li>
                </ul>
                <p>All third parties we engage are required to maintain strict data confidentiality and may only use your data for the specific purpose for which it was shared.</p>
            </div>
        </div>

        <!-- 04 -->
        <div class="pp-section" id="s4">
            <div class="pp-section-header">
                <div class="pp-section-num">04</div>
                <div>
                    <div class="pp-section-title">Cookies & <span>Tracking</span></div>
                    <div class="pp-section-sub">How we use cookies on this site</div>
                </div>
            </div>
            <div class="pp-body">
                <p>Our website uses cookies — small text files stored on your device — to ensure the site functions correctly and to understand how visitors use it.</p>
                <ul>
                    <li><strong>Essential cookies:</strong> Required for core functionality such as maintaining your login session and processing bookings. These cannot be disabled.</li>
                    <li><strong>Analytical cookies:</strong> Help us understand how users navigate the site so we can improve performance and usability. Data collected is anonymised.</li>
                    <li><strong>Preference cookies:</strong> Remember your settings and choices to personalise your experience on return visits.</li>
                </ul>
                <p>You can control or disable non-essential cookies through your browser settings at any time. Note that disabling certain cookies may affect the functionality of some parts of the site.</p>
            </div>
        </div>

        <!-- 05 -->
        <div class="pp-section" id="s5">
            <div class="pp-section-header">
                <div class="pp-section-num">05</div>
                <div>
                    <div class="pp-section-title">Data <span>Security</span></div>
                    <div class="pp-section-sub">How we protect your information</div>
                </div>
            </div>
            <div class="pp-body">
                <p>We take the security of your personal data seriously and implement appropriate technical and organisational measures to protect it from unauthorised access, disclosure, alteration, or destruction.</p>
                <ul>
                    <li>All data transmissions are encrypted using SSL/TLS protocols</li>
                    <li>Payment information is processed through certified, PCI-compliant payment gateways — we never store raw card numbers on our servers</li>
                    <li>Access to personal data is restricted to authorised personnel only, on a strict need-to-know basis</li>
                    <li>Our systems are regularly reviewed for vulnerabilities and updated accordingly</li>
                </ul>
                <div class="pp-highlight-box">
                    <p>While we take all reasonable precautions, no method of transmission over the internet is 100% secure. If you suspect any unauthorised access to your account, please contact us immediately.</p>
                </div>
            </div>
        </div>

        <!-- 06 -->
        <div class="pp-section" id="s6">
            <div class="pp-section-header">
                <div class="pp-section-num">06</div>
                <div>
                    <div class="pp-section-title">Data <span>Retention</span></div>
                    <div class="pp-section-sub">How long we keep your data</div>
                </div>
            </div>
            <div class="pp-body">
                <p>We retain your personal data only for as long as necessary to fulfil the purposes outlined in this policy, or as required by law.</p>
                <ul>
                    <li><strong>Active account data:</strong> Retained for the duration of your account with us</li>
                    <li><strong>Booking records:</strong> Retained for a minimum of 5 years for accounting, tax, and legal compliance purposes</li>
                    <li><strong>Identity verification documents:</strong> Deleted within 90 days of your last completed rental, unless required for an ongoing dispute</li>
                    <li><strong>Analytical data:</strong> Aggregated and anonymised; not linked to individual accounts after 12 months</li>
                </ul>
                <p>When your data is no longer required, it is securely deleted or anonymised so it can no longer be associated with you.</p>
            </div>
        </div>

        <!-- 07 -->
        <div class="pp-section" id="s7">
            <div class="pp-section-header">
                <div class="pp-section-num">07</div>
                <div>
                    <div class="pp-section-title">Your <span>Rights</span></div>
                    <div class="pp-section-sub">Control over your personal data</div>
                </div>
            </div>
            <div class="pp-body">
                <p>You have the following rights with respect to your personal data held by Porsche Luxe Drive:</p>
                <ul>
                    <li><strong>Right to access:</strong> Request a copy of the personal data we hold about you</li>
                    <li><strong>Right to rectification:</strong> Ask us to correct inaccurate or incomplete information</li>
                    <li><strong>Right to erasure:</strong> Request deletion of your personal data, subject to legal retention requirements</li>
                    <li><strong>Right to restriction:</strong> Ask us to limit the processing of your data in certain circumstances</li>
                    <li><strong>Right to data portability:</strong> Receive your data in a structured, commonly used format</li>
                    <li><strong>Right to withdraw consent:</strong> Where processing is based on your consent, you may withdraw it at any time</li>
                </ul>
                <p>To exercise any of these rights, contact us using the details in Section 11. We will respond to your request within 14 working days.</p>
            </div>
        </div>

        <!-- 08 -->
        <div class="pp-section" id="s8">
            <div class="pp-section-header">
                <div class="pp-section-num">08</div>
                <div>
                    <div class="pp-section-title">Third-Party <span>Links</span></div>
                    <div class="pp-section-sub">External sites we are not responsible for</div>
                </div>
            </div>
            <div class="pp-body">
                <p>Our website may contain links to third-party websites, including our social media profiles (Instagram, WhatsApp, LinkedIn, Facebook). These sites operate independently and have their own privacy policies.</p>
                <p>We are not responsible for the content or privacy practices of any external sites. We encourage you to review the privacy policy of any third-party site you visit through links on our platform.</p>
            </div>
        </div>

        <!-- 09 -->
        <div class="pp-section" id="s9">
            <div class="pp-section-header">
                <div class="pp-section-num">09</div>
                <div>
                    <div class="pp-section-title">Children's <span>Privacy</span></div>
                    <div class="pp-section-sub">Our services are not for minors</div>
                </div>
            </div>
            <div class="pp-body">
                <p>Our services are intended solely for individuals aged 21 and above, in line with our rental eligibility requirements. We do not knowingly collect personal data from anyone under the age of 18.</p>
                <p>If we become aware that we have inadvertently collected data from a minor, we will delete it promptly. If you believe a minor has submitted data to us, please contact us immediately.</p>
            </div>
        </div>

        <!-- 10 -->
        <div class="pp-section" id="s10">
            <div class="pp-section-header">
                <div class="pp-section-num">10</div>
                <div>
                    <div class="pp-section-title">Policy <span>Changes</span></div>
                    <div class="pp-section-sub">How we notify you of updates</div>
                </div>
            </div>
            <div class="pp-body">
                <p>We may update this Privacy Policy from time to time to reflect changes in our practices, legal requirements, or the services we offer. When we make material changes, we will:</p>
                <ul>
                    <li>Update the "Last updated" date at the top of this page</li>
                    <li>Notify registered users via email where the changes are significant</li>
                    <li>Display a notice on our website for a reasonable period following the update</li>
                </ul>
                <p>Your continued use of our services after any changes take effect constitutes your acceptance of the revised policy. We encourage you to review this page periodically.</p>
            </div>
        </div>

        <!-- 11 -->
        <div class="pp-section" id="s11">
            <div class="pp-section-header">
                <div class="pp-section-num">11</div>
                <div>
                    <div class="pp-section-title">Contact <span>Us</span></div>
                    <div class="pp-section-sub">Reach our privacy team</div>
                </div>
            </div>
            <div class="pp-body">
                <p>If you have any questions, concerns, or requests regarding this Privacy Policy or the handling of your personal data, please get in touch with us:</p>
                <div class="pp-contact-card">
                    <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    <div>
                        <div class="pp-contact-title">PORSCHE LUXE DRIVE — PRIVACY TEAM</div>
                        <div class="pp-contact-detail">
                            Support Form: <a href="Login/login.php?next=contact#contact-support">Contact Support</a><br>
                            Email: info@porscheluxedrive.com<br>
                            WhatsApp: +62 878 6922 2283<br>
                            Address: Jl. Sudirman No. 123, Jakarta 10220, Indonesia<br>
                            Hours: Monday – Sunday, 08:00 – 22:00 WIB
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /pp-content -->
</div><!-- /pp-wrapper -->

<?php include 'footer.php'; ?>

<script>
    // Highlight active TOC item on scroll
    const sections = document.querySelectorAll('.pp-section');
    const tocItems = document.querySelectorAll('.pp-toc-item');

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                tocItems.forEach(t => t.classList.remove('active'));
                const active = document.querySelector(`.pp-toc-item[href="#${entry.target.id}"]`);
                if (active) active.classList.add('active');
            }
        });
    }, { rootMargin: '-20% 0px -70% 0px' });

    sections.forEach(s => observer.observe(s));
</script>
</body>
</html>