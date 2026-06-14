<?php
$modal_page_dir = basename(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')));
$modal_base = in_array($modal_page_dir, ['Admin', 'Booking', 'Fleet'], true) ? '../' : '';
$modal_login_base = ($modal_page_dir === 'Login') ? '' : $modal_base . 'Login/';
?>
<?php

$su_error = $_GET['signup_error'] ?? '';
?>

<div class="modal-overlay" id="signupModal" onclick="if(event.target===this)closeSignup()">
    <div class="modal-box">
        <button type="button" class="modal-close" onclick="closeSignup()" aria-label="Close signup modal">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </button>
        <p class="modal-eyebrow">JOIN THE STABLE</p>
        <h2 class="modal-title">CREATE YOUR<br><span class="gold">ACCOUNT</span></h2>

        <?php if ($su_error === 'email_taken'): ?>
            <div class="modal-alert error">Email already registered. <a href="<?php echo $modal_login_base; ?>login.php" class="modal-inline-link">Sign in instead.</a></div>
        <?php elseif ($su_error === 'empty'): ?>
            <div class="modal-alert error">Please fill in all required fields.</div>
        <?php elseif ($su_error === 'password_mismatch'): ?>
            <div class="modal-alert error">Passwords do not match.</div>
        <?php elseif ($su_error === 'db'): ?>
            <div class="modal-alert error">Registration failed. Please try again.</div>
        <?php endif; ?>

        <form action="<?php echo $modal_login_base; ?>proses-signup.php" method="POST" class="signup-form">
            <!-- simpan halaman asal agar proses-signup.php bisa redirect balik -->
            <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars(basename($_SERVER['PHP_SELF'])); ?>">
            <input type="text"     name="nama"             placeholder="Full Name"        required autocomplete="name"
                   value="<?php echo htmlspecialchars($_GET['v_nama']  ?? ''); ?>">
            <input type="email"    name="email"            placeholder="Email Address"    required autocomplete="email"
                   value="<?php echo htmlspecialchars($_GET['v_email'] ?? ''); ?>">
            <input type="text"     name="no_hp"            placeholder="Phone Number" autocomplete="tel"
                   value="<?php echo htmlspecialchars($_GET['v_no_hp'] ?? ''); ?>">
            <input type="password" name="password"         placeholder="Password"         required autocomplete="new-password">
            <input type="password" name="password_confirm" placeholder="Confirm Password" required autocomplete="new-password">
            <button type="submit" class="btn-register">CREATE ACCOUNT →</button>
        </form>
        <p class="modal-signin-link">Already have an account? <a href="<?php echo $modal_login_base; ?>login.php">Sign in here.</a></p>
    </div>
</div>

<style>
.modal-overlay {
    display: none; position: fixed; inset: 0;
    background: rgba(0,0,0,0.88); z-index: 9999;
    align-items: center; justify-content: center;
}
.modal-overlay.active { display: flex; }
.modal-box {
    background: var(--surface-raised); border: 1px solid var(--border-raised);
    padding: 50px 45px; width: 100%; max-width: 460px; position: relative;
}
.modal-close {
    position: absolute; top: 18px; right: 22px;
    background: none; border: none; color: var(--text-dim); font-size: 1.4rem; cursor: pointer;
}
.modal-close:hover { color: var(--text); }
.modal-eyebrow { font-size: 0.65rem; color: var(--text-dim); letter-spacing: 3px; text-transform: uppercase; margin-bottom: 8px; }
.modal-title {
    font-family: 'Oswald', sans-serif; font-size: 2rem; font-style: italic;
    font-weight: 700; color: var(--text); text-transform: uppercase; margin-bottom: 30px;
}
.modal-title .gold { color: var(--gold); }
.signup-form { display: flex; flex-direction: column; gap: 14px; }
.signup-form input {
    background: transparent; border: 1px solid var(--border-ui); color: var(--text);
    padding: 14px 16px; font-size: 0.85rem; font-family: 'Montserrat', sans-serif;
    outline: none; transition: transform var(--transition), opacity var(--transition); width: 100%;
}
.signup-form input:focus { border-color: var(--gold); }
.signup-form input::placeholder { color: var(--text-ghost); }
.btn-register {
    background: var(--gold); color: var(--black); border: none; padding: 16px;
    font-size: 0.8rem; font-weight: 800; letter-spacing: 1.5px; text-transform: uppercase;
    cursor: pointer; margin-top: 6px; transition: transform var(--transition), opacity var(--transition); width: 100%;
}
.btn-register:hover { background: var(--gold-hover); }
.modal-signin-link { text-align: center; font-size: 0.78rem; color: var(--text-ghost); margin-top: 18px; }
.modal-signin-link a { color: var(--gold); text-decoration: none; font-weight: 700; }
.modal-signin-link a:hover { text-decoration: underline; }
.modal-alert { padding: 12px 16px; font-size: 0.78rem; font-weight: 700; letter-spacing: 0.5px; margin-bottom: 16px; }
.modal-alert.error { background: var(--surface-red); border: 1px solid var(--border-danger); color: var(--danger); }
</style>

<script>
function openSignup()  { document.getElementById('signupModal').classList.add('active'); }
function closeSignup() { document.getElementById('signupModal').classList.remove('active'); }
document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeSignup(); });
<?php if (!empty($su_error)): ?>
document.addEventListener('DOMContentLoaded', openSignup);
<?php endif; ?>
</script>