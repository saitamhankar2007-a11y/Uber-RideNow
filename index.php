<?php
require_once __DIR__ . '/api/config.php';

if (isLoggedIn() && getCurrentUser()) {
    header('Location: home.php');
    exit;
}

$pageTitle = 'Go Anywhere in Pune';
$activePage = 'welcome';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main class="rn-landing-hero">
    <section>
        <div class="rn-badge rn-badge-green" style="margin-bottom: 14px;">
            <span class="rn-dot-green"></span>
            Available across Pune
        </div>
        <h1 class="rn-hero-title">Get there reliably with RideNow.</h1>
        <p class="rn-hero-desc">
            Request a cab in seconds across Deccan, Shivajinagar, Koregaon Park, Hinjawadi, Pune Airport, and more. Transparent fares, verified drivers, and instant pickup estimates.
        </p>

        <div style="display: flex; flex-wrap: wrap; gap: 12px;">
            <a href="login.php" class="rn-btn rn-btn-primary rn-btn-lg">Book a Ride</a>
            <a href="register.php" class="rn-btn rn-btn-secondary rn-btn-lg">Create Account</a>
        </div>

        <div class="rn-hero-features">
            <div class="rn-hero-feat">
                <strong>Upfront INR Fares</strong>
                <span>₹50 base fare + ₹14/km with clear breakdown before you ride.</span>
            </div>
            <div class="rn-hero-feat">
                <strong>Verified Pune Cabs</strong>
                <span>Choose recommended fastest pickup or pick your preferred driver.</span>
            </div>
            <div class="rn-hero-feat">
                <strong>Easy Payments</strong>
                <span>Flexible demo online payment or cash with instant digital receipts.</span>
            </div>
        </div>
    </section>

    <section class="rn-auth-card" style="margin: 0 auto;">
        <div class="rn-auth-logo">
            <span class="rn-brand-mark">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 17h14v-5l-2.5-5h-9L5 12v5z"></path>
                    <circle cx="7.5" cy="17.5" r="1.5" fill="currentColor"></circle>
                    <circle cx="16.5" cy="17.5" r="1.5" fill="currentColor"></circle>
                </svg>
            </span>
            <strong style="font-size: 1.15rem;">Sign in to RideNow</strong>
        </div>

        <div id="welcomeAuthAlert" class="rn-alert rn-alert-error hidden"></div>

        <form id="welcomeLoginForm" novalidate>
            <div class="rn-form-group">
                <label class="rn-label" for="welcomeMobile">Mobile Number</label>
                <div class="rn-input-wrap">
                    <span class="rn-input-prefix">+91</span>
                    <input type="tel" id="welcomeMobile" name="mobile" class="rn-input has-prefix" maxlength="10" inputmode="numeric" placeholder="9876543210" required>
                </div>
            </div>

            <div class="rn-form-group">
                <label class="rn-label" for="welcomePassword">Password</label>
                <div class="rn-input-wrap">
                    <input type="password" id="welcomePassword" name="password" class="rn-input" placeholder="Enter your password" required>
                    <button type="button" class="rn-input-suffix-btn" data-toggle-pw="welcomePassword">Show</button>
                </div>
            </div>

            <button type="submit" id="welcomeLoginBtn" class="rn-btn rn-btn-primary rn-btn-block rn-btn-lg">Log in</button>
        </form>

        <div class="rn-auth-footer">
            New to RideNow? <a href="register.php">Create an account</a>
        </div>
    </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toggle-pw]').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePw);
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.textContent = isHidden ? 'Hide' : 'Show';
        });
    });

    const form = document.getElementById('welcomeLoginForm');
    const alertBox = document.getElementById('welcomeAuthAlert');
    const submitBtn = document.getElementById('welcomeLoginBtn');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.classList.add('hidden');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Signing in...';

        try {
            const data = await RideNow.apiRequest('api/auth.php', {
                method: 'POST',
                body: {
                    action: 'login',
                    mobile: document.getElementById('welcomeMobile').value.trim(),
                    password: document.getElementById('welcomePassword').value
                }
            });
            window.location.href = data.redirect || 'home.php';
        } catch (err) {
            alertBox.textContent = err.message;
            alertBox.classList.remove('hidden');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Log in';
        }
    });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
