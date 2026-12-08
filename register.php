<?php
require_once __DIR__ . '/api/config.php';

if (isLoggedIn() && getCurrentUser()) {
    header('Location: home.php');
    exit;
}

$pageTitle = 'Create Account';
$activePage = 'register';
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

        <h1 class="rn-auth-title">Create your account</h1>
        <p class="rn-auth-sub">Sign up in seconds and start riding across Pune.</p>

        <div id="registerAlert" class="rn-alert rn-alert-error hidden"></div>

        <form id="registerForm" novalidate>
            <div class="rn-form-group">
                <label class="rn-label" for="regName">Full Name</label>
                <input type="text" id="regName" name="full_name" class="rn-input" placeholder="e.g. Aarav Kulkarni" autocomplete="name" required>
            </div>

            <div class="rn-form-group">
                <label class="rn-label" for="regMobile">Mobile Number</label>
                <div class="rn-input-wrap">
                    <span class="rn-input-prefix">+91</span>
                    <input type="tel" id="regMobile" name="mobile" class="rn-input has-prefix" maxlength="10" inputmode="numeric" placeholder="9876543210" autocomplete="tel" required>
                </div>
            </div>

            <div class="rn-form-group">
                <label class="rn-label" for="regEmail">Email <span style="font-weight:400; color:var(--text-muted);">(Optional)</span></label>
                <input type="email" id="regEmail" name="email" class="rn-input" placeholder="you@example.com" autocomplete="email">
            </div>

            <div class="rn-form-group">
                <label class="rn-label" for="regPassword">Password</label>
                <div class="rn-input-wrap">
                    <input type="password" id="regPassword" name="password" class="rn-input" placeholder="At least 6 characters" autocomplete="new-password" required>
                    <button type="button" class="rn-input-suffix-btn" data-toggle-pw="regPassword">Show</button>
                </div>
            </div>

            <div class="rn-form-group">
                <label class="rn-label" for="regConfirmPassword">Confirm Password</label>
                <input type="password" id="regConfirmPassword" name="confirm_password" class="rn-input" placeholder="Re-enter password" autocomplete="new-password" required>
            </div>

            <button type="submit" id="registerSubmitBtn" class="rn-btn rn-btn-primary rn-btn-block rn-btn-lg">Create Account</button>
        </form>

        <div class="rn-auth-footer">
            Already have an account? <a href="login.php">Log in</a>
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

    const form = document.getElementById('registerForm');
    const alertBox = document.getElementById('registerAlert');
    const btn = document.getElementById('registerSubmitBtn');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.classList.add('hidden');
        btn.disabled = true;
        btn.textContent = 'Creating account...';

        try {
            const data = await RideNow.apiRequest('api/auth.php', {
                method: 'POST',
                body: {
                    action: 'register',
                    full_name: document.getElementById('regName').value.trim(),
                    mobile: document.getElementById('regMobile').value.trim(),
                    email: document.getElementById('regEmail').value.trim(),
                    password: document.getElementById('regPassword').value,
                    confirm_password: document.getElementById('regConfirmPassword').value
                }
            });
            window.location.href = data.redirect || 'home.php';
        } catch (err) {
            alertBox.textContent = err.message;
            alertBox.classList.remove('hidden');
            btn.disabled = false;
            btn.textContent = 'Create Account';
        }
    });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
