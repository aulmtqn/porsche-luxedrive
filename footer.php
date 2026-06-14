<?php
if (!function_exists('app_base_prefix')) {
    function app_base_prefix() {
        $dir = basename(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')));
        return in_array($dir, ['Admin', 'Booking', 'Fleet', 'Login'], true) ? '../' : '';
    }
}
$footer_base = app_base_prefix();
?>
<!-- Main Footer -->
    <footer class="main-footer">
        <div class="footer-container">
            <!-- Column 1: Logo & Socials -->
            <div class="footer-col brand-col">
                <div class="footer-logo">
                    <span class="footer-porsche-word">PORSCHE</span>
                    <span class="luxe-drive">LUXE DRIVE</span>
                </div>
                <p>Premium car rental experience featuring the world's most exceptional vehicles. Drive luxury. Live the legend.</p>
                <div class="social-icons">
                    <a href="https://instagram.com/auliaa_mtqn" target="_blank" rel="noopener noreferrer" aria-label="Open Instagram profile">
                        <img src="<?php echo $footer_base; ?>assets/Instagram Logo.png" alt="Instagram">
                    </a>
                    <a href="https://wa.me/087869222283" target="_blank" rel="noopener noreferrer" aria-label="Open WhatsApp chat">
                        <img src="<?php echo $footer_base; ?>assets/whatsapp logo.png" alt="WhatsApp">
                    </a>
                    <a href="https://www.linkedin.com/in/aulia-muttaqin-85aa73381/" target="_blank" rel="noopener noreferrer" aria-label="Open LinkedIn profile">
                        <img src="<?php echo $footer_base; ?>assets/Linkedin Logo.png" alt="LinkedIn">
                    </a>
                    <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" aria-label="Open Facebook page">
                        <img src="<?php echo $footer_base; ?>assets/facebook Logo.png" alt="Facebook">
                    </a>
                </div>
            </div>

            <!-- Column 2: Quick Links -->
            <div class="footer-col links-col">
                <h4 class="footer-heading">QUICK LINKS</h4>
                <div class="heading-line"></div>
                <ul>
                    <li><a href="<?php echo $footer_base; ?>index.php">Home</a></li>
                    <li><a href="<?php echo $footer_base; ?>Fleet/fleet.php">Fleet</a></li>
                    <li><a href="#">About Us</a></li>
                    <li><a href="<?php echo $footer_base; ?>Login/login.php?next=contact#contact-support">Contact Us</a></li>
                    <li><a href="<?php echo $footer_base; ?>faq.php">FAQ</a></li>
                </ul>
            </div>

            <!-- Column 3: Contact Info -->
            <div class="footer-col contact-col">
                <h4 class="footer-heading">CONTACT INFO</h4>
                <div class="heading-line"></div>
                <div class="contact-info">
                    <div class="info-item">
                        <svg class="footer-svg-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 21s7-5.2 7-11a7 7 0 1 0-14 0c0 5.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        <p>Jl. Sudirman No. 123<br>Jakarta 10220, Indonesia</p>
                    </div>
                    <div class="info-item">
                        <svg class="footer-svg-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.3 1.7.6 2.5a2 2 0 0 1-.5 2.1L8 9.5a16 16 0 0 0 6.5 6.5l1.2-1.2a2 2 0 0 1 2.1-.5c.8.3 1.6.5 2.5.6a2 2 0 0 1 1.7 2Z"/></svg>
                        <p>+62 878 6922 2283</p>
                    </div>
                    <div class="info-item">
                        <svg class="footer-svg-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                        <p>info@porscheluxedrive.com</p>
                    </div>
                    <div class="info-item">
                        <svg class="footer-svg-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        <p>Mon - Sun 08:00 - 22:00</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Middle Footer: Feature Icons -->
        <div class="footer-middle">
            <div class="footer-container">
                <div class="feature-item">
                    <svg class="footer-svg-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
                    <div>
                        <h5>PREMIUM INSURANCE</h5>
                        <p>Comprehensive coverage for your peace of mind</p>
                    </div>
                </div>
                <div class="feature-separator"></div>
                <div class="feature-item">
                    <svg class="footer-svg-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M8 2v4M16 2v4M3 10h18M9 16l2 2 4-5"/></svg>
                    <div>
                        <h5>FLEXIBLE BOOKING</h5>
                        <p>Easy changes & cancellations up to 24 hours</p>
                    </div>
                </div>
                <div class="feature-separator"></div>
                <div class="feature-item">
                    <svg class="footer-svg-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 13a8 8 0 0 1 16 0"/><path d="M4 13v4a2 2 0 0 0 2 2h2v-8H6a2 2 0 0 0-2 2ZM20 13v4a2 2 0 0 1-2 2h-2v-8h2a2 2 0 0 1 2 2ZM16 19c0 2-2 3-4 3"/></svg>
                    <div>
                        <h5>24/7 SUPPORT</h5>
                        <p>Our team is always ready to assist you</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Footer: Copyright & Legal -->
        <div class="footer-bottom">
            <div class="footer-container">
                <p>&copy; <?php echo date('Y'); ?> Porsche Luxe Drive. All rights reserved.</p>
                <div class="legal-links">
                    <a href="<?php echo $footer_base; ?>terms.php">Terms & Conditions</a>
                    <span class="legal-separator">|</span>
                    <a href="<?php echo $footer_base; ?>terms.php#privacy">Privacy Policy</a>
                    <span class="legal-separator">|</span>
                    <a href="<?php echo $footer_base; ?>terms.php#cookies">Cookies Policy</a>
                </div>
            </div>
        </div>
    </footer>
    <!-- End Footer -->

<script src="<?php echo $footer_base; ?>assets/uiux-pro-max.js" defer></script>
