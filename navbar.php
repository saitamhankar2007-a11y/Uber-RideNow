<?php
$currentUser = getCurrentUser();
$activePage = $activePage ?? '';
?>
<header class="rn-topbar">
    <div class="rn-topbar-inner">
        <a href="<?= $currentUser ? 'home.php' : 'index.php' ?>" class="rn-brand" aria-label="RideNow Home">
            <span class="rn-brand-mark">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 17h14v-5l-2.5-5h-9L5 12v5z"></path>
                    <circle cx="7.5" cy="17.5" r="1.5" fill="currentColor"></circle>
                    <circle cx="16.5" cy="17.5" r="1.5" fill="currentColor"></circle>
                    <path d="M5 12h14"></path>
                </svg>
            </span>
            <span class="rn-brand-text">RIDE<span>NOW</span></span>
        </a>

        <?php if ($currentUser): ?>
        <nav class="rn-desktop-nav" aria-label="Primary Navigation">
            <a href="home.php" class="rn-nav-link <?= $activePage === 'home' ? 'active' : '' ?>">Book a Ride</a>
            <a href="ride_history.php" class="rn-nav-link <?= $activePage === 'history' ? 'active' : '' ?>">My Rides</a>
            <a href="profile.php" class="rn-nav-link <?= $activePage === 'profile' ? 'active' : '' ?>">Account</a>
        </nav>

        <div class="rn-topbar-actions">
            <a href="profile.php" class="rn-user-pill" title="Account Profile">
                <span class="rn-user-avatar"><?= e(mb_strtoupper(mb_substr($currentUser['full_name'], 0, 1))) ?></span>
                <span class="rn-user-name"><?= e(explode(' ', $currentUser['full_name'])[0]) ?></span>
            </a>
            <a href="logout.php" class="rn-btn rn-btn-ghost rn-btn-sm rn-desktop-only">Log out</a>
        </div>
        <?php else: ?>
        <div class="rn-topbar-actions">
            <a href="login.php" class="rn-btn rn-btn-ghost rn-btn-sm">Log in</a>
            <a href="register.php" class="rn-btn rn-btn-primary rn-btn-sm">Sign up</a>
        </div>
        <?php endif; ?>
    </div>
</header>

<?php if ($currentUser): ?>
<nav class="rn-bottom-nav" aria-label="Mobile Navigation">
    <a href="home.php" class="rn-bottom-item <?= $activePage === 'home' ? 'active' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            <polyline points="9 22 9 12 15 12 15 22"></polyline>
        </svg>
        <span>Ride</span>
    </a>
    <a href="ride_history.php" class="rn-bottom-item <?= $activePage === 'history' ? 'active' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"></circle>
            <polyline points="12 6 12 12 16 14"></polyline>
        </svg>
        <span>Activity</span>
    </a>
    <a href="profile.php" class="rn-bottom-item <?= $activePage === 'profile' ? 'active' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
        </svg>
        <span>Account</span>
    </a>
</nav>
<?php endif; ?>
