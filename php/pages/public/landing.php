<?php
// landing page: the shared header with section links, then its own larger footer

require_once ROOT_PATH . '/php/templates/icons.php';

$page_title  = 'Home';
$theme_class = 'theme-public';
$stylesheets = ['public'];
$show_header    = true;
$header_variant = 'dark';
$show_footer    = false;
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
    <section class="lp-hero" id="top">
        <h1>Every Vote Matters. Every Voice Counts.</h1>
        <p class="lp-hero-sub">A Smarter Way to Organize Elections.</p>
        <p class="lp-hero-text">ElecVote is a secure election management platform designed to help organizations manage their members, organize elections, and provide a reliable voting experience through verified voter access and confidential ballots.</p>
    </section>

    <section class="lp-section lp-section-alt" id="about">
        <div class="lp-container">
            <h2 class="lp-title">Built on Trust. Protected by Security.</h2>
            <p class="lp-lead">We believe every election deserves a process that is organized, secure, and fair. ElecVote brings membership management, voter verification, and confidential voting together to support a trustworthy election experience.</p>
            <ul class="lp-grid">
<?php foreach ($trust_cards as [$icon, $title, $text]): ?>
                <li class="lp-card">
                    <span class="lp-icon"><?= ui_icon($icon, 20) ?></span>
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
                    <span class="lp-icon"><?= ui_icon($icon, 20) ?></span>
                    <h3><?= e($title) ?></h3>
                    <p><?= e($text) ?></p>
                </li>
<?php endforeach; ?>
            </ol>
        </div>
    </section>

    <div class="lp-cta">
        <h2>Make Every Election Count.</h2>
        <p>Be part of a more organized, secure, and accessible election experience with ElecVote.</p>
    </div>
</main>

<footer class="lp-footer">
    <div class="lp-footer-grid">
        <div>
            <a class="lp-brand" href="/">
                <img src="/images/logo.svg" alt="" width="21" height="34">
                <span>ElecVote</span>
            </a>
            <p>Your trusted platform for organized elections and confidential voting.</p>
        </div>
        <div id="contact">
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
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
