<?php
// Super Admin Dashboard (FR-33): a welcome card and four count cards. js/dashboard.js loads the counts
// from /api/dashboard-stats, so each card can show loading, error (with Try again) and empty states
// the Open elections card is information only and has no link

$page_title  = 'Dashboard';
$theme_class = 'theme-super-admin';
$stylesheets = ['app', 'super-admin'];
$scripts     = ['dashboard'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'dashboard';

$cards = [
    ['organizations',  'Organizations',  '/super-admin/organizations', '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/>'],
    ['admins',         'Admins',         '/super-admin/admins',        '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>'],
    ['voters',         'Voters',         '/super-admin/voters',        '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
    ['open_elections', 'Open Elections', '',                           '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/><path d="m9.5 8 1.5 1.5L14.5 6"/>'],
];

require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main" id="dashboard-page">
        <section class="card welcome-card">
            <h1>Welcome back, <?= e(trim(current_user()['first_name'] . ' ' . current_user()['family_name'])) ?>!</h1>
            <p class="welcome-role">Super Administrator</p>
            <p>Oversee the ElecVote platform, manage organizations and administrators, monitor platform security, and ensure smooth and reliable election operations.</p>
        </section>

        <section class="sa-grid" aria-label="Summary">
<?php foreach ($cards as [$key, $label, $link, $icon]): ?>
            <div class="card sa-card is-loading" data-card="<?= e($key) ?>" data-label="<?= e($label) ?>" data-link="<?= e($link) ?>">
                <span class="sa-icon"><svg class="icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><?= $icon ?></svg></span>
                <div class="sa-body">
                    <p class="sa-label"><?= e($label) ?></p>
                    <span class="sa-skel sa-skel-value"></span>
                    <span class="sa-skel sa-skel-line"></span>
                </div>
            </div>
<?php endforeach; ?>
        </section>
        <noscript><p class="form-alert">JavaScript must be turned on to see the counts.</p></noscript>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
