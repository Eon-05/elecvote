<?php
// landing page: the shared header with section links, then its own larger footer

require_once ROOT_PATH . '/php/templates/icons.php';

$page_title      = 'Home';
$theme_class     = 'theme-public';
$stylesheets     = ['public'];
$show_header     = true;
$header_variant  = 'dark';
$show_footer     = false;
$body_class      = 'page-landing';
$header_sections = [['#top', 'Home'], ['#about', 'About'], ['#how-it-works', 'How It Works'], ['#contact', 'Contact']];

$owner = (string) config('owner_name', 'ElecVote');
$support_email = (string) config('support_email', config('smtp.from_email', config('smtp.user', '')));

$trust_cards = [
    ['shield', 'Verified Voter Access', 'Email verification and OTP authentication help ensure that voting access is tied to verified accounts.'],
    ['lock', 'Protected Accounts', 'CAPTCHA, account lockout, and security safeguards help protect accounts against unauthorized access.'],
    ['ballot', 'Confidential Ballots', 'Individual voting choices remain secret, protecting voter privacy throughout the election process.'],
    ['key', 'Secure Account Recovery', 'Security questions and email verification help users securely recover access to their accounts.'],
];

$steps = [
    ['mail', 'Create Your Account', 'Register and verify your email address to establish your voter account.'],
    ['building', 'Join an Organization', 'Browse organizations, submit membership applications, and wait for approval.'],
    ['ballot', 'Participate in Elections', 'Access eligible elections, review candidates, and submit your ballot securely.'],
    ['chart', 'View Published Results', 'View election turnout and access results once elections have closed and results have been published.'],
];

require ROOT_PATH . '/php/templates/header.php';
?>
<main>
    <section class="lp-hero">
        <div class="lp-hero-inner">
            <div class="lp-hero-copy">
                <h1><span class="lp-line">Every Vote Matters.</span> <span class="lp-line">Every <span class="lp-accent">Voice Counts.</span></span></h1>
                <span class="lp-rule" aria-hidden="true"></span>
                <p class="lp-hero-sub">A Smarter Way to Organize Elections.</p>
                <p class="lp-hero-text">ElecVote is a secure election management platform designed to help organizations manage their members, organize elections, and provide a reliable voting experience through verified voter access and confidential ballots.</p>
            </div>
            <div class="lp-art-wrap">
                <svg class="lp-art" viewBox="0 0 520 400" role="img" aria-label="A ballot with a selected candidate, a security shield, and a results chart">
                    <defs>
                        <linearGradient id="lpAvatar" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#60A5FA"/>
                            <stop offset="1" stop-color="#2563EB"/>
                        </linearGradient>
                        <linearGradient id="lpBar" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#3B82F6"/>
                            <stop offset="1" stop-color="#1E40AF"/>
                        </linearGradient>
                        <filter id="lpShadow" x="-20%" y="-20%" width="140%" height="150%">
                            <feDropShadow dx="0" dy="12" stdDeviation="14" flood-color="#06142F" flood-opacity="0.35"/>
                        </filter>
                    </defs>
                    <rect x="150" y="34" width="290" height="300" rx="22" fill="#FFFFFF" fill-opacity="0.14" transform="rotate(5 295 184)"/>
                    <g transform="rotate(-3 240 180)">
                        <rect x="90" y="20" width="300" height="320" rx="22" fill="#FFFFFF" filter="url(#lpShadow)"/>
                        <rect x="110" y="42" width="40" height="40" rx="10" fill="#2563EB"/>
                        <polyline points="121,62 128,69 140,55" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="164" y="48" width="130" height="9" rx="4.5" fill="#17366B"/>
                        <rect x="164" y="65" width="76" height="7" rx="3.5" fill="#C7D2E5"/>
                        <line x1="108" y1="96" x2="372" y2="96" stroke="#E2E8F0" stroke-width="1.5"/>
                        <rect x="108" y="108" width="264" height="62" rx="12" fill="#FFFFFF" stroke="#DCE4F0" stroke-width="1.5"/>
                        <circle cx="140" cy="139" r="16" fill="url(#lpAvatar)"/>
                        <rect x="168" y="126" width="110" height="8" rx="4" fill="#C7D2E5"/>
                        <rect x="168" y="142" width="70" height="6" rx="3" fill="#E2E8F0"/>
                        <circle cx="348" cy="139" r="9" fill="none" stroke="#CBD5E1" stroke-width="2"/>
                        <rect x="108" y="182" width="264" height="62" rx="12" fill="#EAF1FF" stroke="#2563EB" stroke-width="1.5"/>
                        <circle cx="140" cy="213" r="16" fill="url(#lpAvatar)"/>
                        <rect x="168" y="200" width="110" height="8" rx="4" fill="#9DB4E0"/>
                        <rect x="168" y="216" width="70" height="6" rx="3" fill="#C7D2E5"/>
                        <circle cx="348" cy="213" r="10" fill="#2563EB"/>
                        <polyline points="343,213 347,217 354,209" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="108" y="256" width="264" height="62" rx="12" fill="#FFFFFF" stroke="#DCE4F0" stroke-width="1.5"/>
                        <circle cx="140" cy="287" r="16" fill="url(#lpAvatar)"/>
                        <rect x="168" y="274" width="110" height="8" rx="4" fill="#C7D2E5"/>
                        <rect x="168" y="290" width="70" height="6" rx="3" fill="#E2E8F0"/>
                        <circle cx="348" cy="287" r="9" fill="none" stroke="#CBD5E1" stroke-width="2"/>
                        <rect x="108" y="312" width="264" height="14" rx="7" fill="#2563EB"/>
                    </g>
                    <rect x="424" y="8" width="76" height="76" rx="20" fill="#FFFFFF" fill-opacity="0.16" stroke="#FFFFFF" stroke-opacity="0.3"/>
                    <rect x="447" y="34" width="30" height="24" rx="5" fill="none" stroke="#FFFFFF" stroke-width="2.5"/>
                    <polyline points="454,46 459,51 470,40" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <rect x="36" y="268" width="88" height="88" rx="22" fill="#FFFFFF" filter="url(#lpShadow)"/>
                    <path d="M80 290l-20 8v14c0 12 9 19 20 24 11-5 20-12 20-24v-14z" fill="none" stroke="#17366B" stroke-width="3.5" stroke-linejoin="round"/>
                    <polyline points="71,312 78,319 90,305" fill="none" stroke="#17366B" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="116" cy="276" r="12" fill="#16A34A"/>
                    <polyline points="110,276 115,281 123,271" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <rect x="376" y="232" width="134" height="104" rx="18" fill="#FFFFFF" filter="url(#lpShadow)"/>
                    <rect x="398" y="290" width="18" height="28" rx="3" fill="url(#lpBar)" fill-opacity="0.6"/>
                    <rect x="422" y="266" width="18" height="52" rx="3" fill="url(#lpBar)"/>
                    <rect x="446" y="280" width="18" height="38" rx="3" fill="url(#lpBar)" fill-opacity="0.6"/>
                    <rect x="470" y="250" width="18" height="68" rx="3" fill="url(#lpBar)"/>
                </svg>
            </div>
        </div>
        <svg class="lp-wave" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <path d="M0 30C300 70 760 -10 1440 34V60H0Z" fill="#F8FAFC"/>
        </svg>
    </section>

    <section class="lp-section lp-section-alt" id="about">
        <div class="lp-container">
            <h2 class="lp-title">Built on Trust. Protected by Security.</h2>
            <p class="lp-lead">We believe every election deserves a process that is organized, secure, and fair. ElecVote brings membership management, voter verification, and confidential voting together to support a trustworthy election experience.</p>
            <ul class="lp-grid">
<?php foreach ($trust_cards as [$icon, $title, $text]): ?>
                <li class="lp-card">
                    <span class="lp-icon"><?= ui_icon($icon, 18) ?></span>
                    <h3><?= e($title) ?></h3>
                    <p><?= e($text) ?></p>
                </li>
<?php endforeach; ?>
            </ul>
        </div>
    </section>

    <section class="lp-section" id="how-it-works">
        <div class="lp-container">
            <h2 class="lp-title">From Membership to Results. One Connected Experience.</h2>
            <p class="lp-lead">From joining an organization to participating in an election, ElecVote provides an organized process that makes election participation easier to understand and manage.</p>
            <ol class="lp-grid">
<?php foreach ($steps as $index => [$icon, $title, $text]): ?>
                <li class="lp-card">
                    <span class="lp-step-no" aria-hidden="true"><?= $index + 1 ?></span>
                    <span class="lp-icon"><?= ui_icon($icon, 18) ?></span>
                    <h3><?= e($title) ?></h3>
                    <p><?= e($text) ?></p>
                </li>
<?php endforeach; ?>
            </ol>
        </div>
    </section>

</main>

<div class="lp-last" id="contact">
    <div class="lp-cta-wrap">
        <div class="lp-cta">
            <h2>Make Every Election Count.</h2>
            <p>Be part of a more organized, secure, and accessible election experience with ElecVote.</p>
        </div>
    </div>

<footer class="lp-footer">
    <div class="lp-footer-grid">
        <div>
            <a class="lp-brand" href="/">
                <img src="/images/logo.svg" alt="" width="21" height="34">
                <span>ElecVote</span>
            </a>
            <p>Your trusted platform for organized elections and confidential voting.</p>
        </div>
        <div>
            <h3>Contact Us</h3>
            <p>Have questions or need assistance with ElecVote? Get in touch with our support team.</p>
<?php if ($support_email !== ''): ?>
            <p><strong>Email:</strong> <a href="mailto:<?= e($support_email) ?>"><?= e($support_email) ?></a></p>
<?php endif; ?>
            <p><strong>Support:</strong> Account, membership, and election assistance.</p>
        </div>
        <div>
            <h3>Quick Links</h3>
            <ul>
                <li><a href="#top">Home</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="#how-it-works">How It Works</a></li>
                <li><a href="#contact">Contact</a></li>
                <li><a href="/privacy-notice">Privacy Notice</a></li>
            </ul>
        </div>
    </div>
    <p class="lp-footer-bottom">&copy; <?= date('Y') ?> <?= e($owner) ?>. All rights reserved.</p>
</footer>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
