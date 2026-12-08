<?php
require_once __DIR__ . '/api/config.php';

if (isLoggedIn() && getCurrentUser()) {
    header('Location: home.php');
    exit;
}

$pageTitle = 'Log in';
$activePage = 'login';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main class="rn-auth-shell">
    <div class="rn-auth-card">
        <div class="rn-auth-logo">
            <span class="rn-brand-mark">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 17h14v-5l-2.5-5h-9L5 12v5z"></path>
                    <circle cx="7.5" cy="17.5" r="1.5" fill="currentColor"></circle>
                    <circle cx="16.5" cy="17.5" r="1.5" fill="currentColor"></circle>
                </svg>
            </span>
            <span class="rn-brand-text">RIDE<span>NOW</span></span>
        </div>

        <h1 class="rn-auth-title">Welcome back</h1>
        <p class="rn-auth-sub">Enter your mobile number and password to book a ride.</p>

        <div id="loginAlert" class="rn-alert rn-alert-error hidden"></div>

        <form id="loginForm" novalidate>
            <div class="rn-form-group">
                <label class="rn-label" for="loginMobile">Mobile Number</label>
                <div class="rn-input-wrap">
                    <span class="rn-input-prefix">+91</span>
                    <input type="tel" id="loginMobile" name="mobile" class="rn-input has-prefix" maxlength="10" inputmode="numeric" placeholder="9876543210" autocomplete="tel" required>
                </div>
            </div>

            <div class="rn-form-group">
                <label class="rn-label" for="loginPassword">Password</label>
                <div class="rn-input-wrap">
                    <input type="password" id="loginPassword" name="password" class="rn-input" placeholder="Enter your password" autocomplete="current-password" required>
                    <button type="button" class="rn-input-suffix-btn" data-toggle-pw="loginPassword">Show</button>
                </div>
            </div>

            <button type="submit" id="loginSubmitBtn" class="rn-btn rn-btn-primary rn-btn-block rn-btn-lg">Log in</button>
        </form>

        <div class="rn-auth-footer">
            Don't have an account? <a href="register.php">Create new account</a>
        </div>
    </div>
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

    const form = document.getElementById('loginForm');
    const alertBox = document.getElementById('loginAlert');
    const btn = document.getElementById('loginSubmitBtn');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.classList.add('hidden');
        btn.disabled = true;
        btn.textContent = 'Logging in...';

        try {
            const data = await RideNow.apiRequest('api/auth.php', {
                method: 'POST',
                body: {
                    action: 'login',
                    mobile: document.getElementById('loginMobile').value.trim(),
                    password: document.getElementById('loginPassword').value
                }
            });
            window.location.href = data.redirect || 'home.php';
        } catch (err) {
            alertBox.textContent = err.message;
            alertBox.classList.remove('hidden');
            btn.disabled = false;
            btn.textContent = 'Log in';
        }
    });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
