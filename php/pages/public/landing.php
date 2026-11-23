<?php
// landing page: the only public page with a header, then a hero section and three trust cards

$page_title     = 'Home';
$theme_class    = 'theme-public';
$stylesheets    = ['public'];
$show_header    = true;
$header_variant = 'dark';

require ROOT_PATH . '/php/templates/header.php';
?>
<main class="hero">
    <div class="hero-inner">
        <p class="hero-kicker">Voter registration and election management</p>
        <h1>Secure, Verifiable Elections for Any Organization</h1>
        <p class="hero-text">Empower schools, companies, and associations to verify members and run fair, 100% secret-ballot elections with confidence.</p>

        <ul class="trust-grid">
            <li class="trust-card">
                <span class="trust-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                </span>
                <span class="trust-text">
                    <strong>Verified Voters</strong>
                    <span>Email OTP Authentication</span>
                </span>
            </li>
            <li class="trust-card">
                <span class="trust-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </span>
                <span class="trust-text">
                    <strong>Protected Access</strong>
                    <span>CAPTCHA &amp; Account Lockout</span>
                </span>
            </li>
            <li class="trust-card">
                <span class="trust-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </span>
                <span class="trust-text">
                    <strong>Secret Ballot</strong>
                    <span>Anonymous, Tamper-Proof Voting</span>
                </span>
            </li>
        </ul>
    </div>
</main>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
