<?php
// top of every page: head, the header (only when the page asks for it) and flash messages
// pages set $page_title, $theme_class, $stylesheets, and optionally:
//   $show_header (true on the landing page), $header_variant ('dark' or 'light'), $body_class

$page_title     = $page_title ?? 'ElecVote';
$theme_class    = $theme_class ?? 'theme-public';
$stylesheets    = $stylesheets ?? ['public'];
$show_header    = $show_header ?? false;
$header_variant = $header_variant ?? 'light';
$body_class     = $body_class ?? '';

// a database problem must not stop the error page from showing
try {
    $header_user = current_user();
} catch (Throwable $e) {
    $header_user = null;
}
$home_path = current_home_path();
// role pages show messages as toasts, public pages keep the banners
$use_toasts = $header_user !== null && $show_header && $header_variant === 'light';
// the Super Admin header holds only the logo, the name and the profile (X.2)
$is_super_admin = $header_user !== null && $header_user['role'] === 'super_admin' && $header_variant === 'light';

// role pages (light header) also show the profile and a Home link
$show_profile = $show_profile ?? ($header_user !== null && $header_variant === 'light');
$settings_paths = [
    'super_admin' => '/super-admin/settings',
    'admin'       => '/admin/settings',
    'voter'       => '/voter/settings',
];
$initials = '';
if ($header_user !== null) {
    $initials = mb_strtoupper(
        mb_substr($header_user['first_name'], 0, 1, 'UTF-8') . mb_substr($header_user['family_name'], 0, 1, 'UTF-8'),
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($page_title) ?> | ElecVote</title>
    <link rel="icon" href="/images/favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="/images/logo.svg">
    <link rel="stylesheet" href="<?= e(asset('/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('/css/theme.css')) ?>">
<?php foreach ($stylesheets as $sheet): ?>
    <link rel="stylesheet" href="<?= e(asset('/css/' . $sheet . '.css')) ?>">
<?php endforeach; ?>
</head>
<body class="<?= e(trim($theme_class . ' ' . $body_class)) ?>">
<?php if ($show_header): ?>
<header class="site-header header-<?= e($header_variant) ?>">
    <div class="header-inner">
        <a class="header-brand" href="<?= e($home_path) ?>">
            <span class="logo-mark" aria-hidden="true"></span>
            <span class="brand-name">ElecVote</span>
        </a>
        <nav class="header-links" aria-label="Main">
<?php if ($header_user !== null): ?>
<?php if ($show_profile): ?>
            <?php // profile photo comes in Step 9, until then the initials are shown ?>
            <a class="header-profile" href="<?= e($settings_paths[$header_user['role']] ?? '/') ?>" title="My profile" aria-label="My profile"><?= e($initials) ?></a>
<?php if (!$is_super_admin): ?>
            <a class="nav-link" href="<?= e($home_path) ?>">Home</a>
<?php endif; ?>
<?php endif; ?>
<?php if (!$is_super_admin): ?>
            <form class="logout-form" method="post" action="/logout">
                <?= csrf_field() ?>
                <button class="btn-icon" type="submit" aria-label="Log-out" title="Log-out">
                    <svg class="icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                </button>
            </form>
<?php endif; ?>
<?php else: ?>
            <a class="btn btn-register btn-sm" href="/register">Register</a>
            <a class="btn btn-login btn-sm" href="/login">Log-in</a>
<?php endif; ?>
        </nav>
    </div>
</header>
<?php endif; ?>
<?php if ($use_toasts): ?>
<div class="toast-region" id="toast-region" aria-live="polite">
<?php foreach (flash_get() as $flash): ?>
    <div class="toast toast-<?= e($flash['type'] === 'success' ? 'success' : 'error') ?>" role="status"><?= e($flash['message']) ?></div>
<?php endforeach; ?>
</div>
<?php else: ?>
<?php foreach (flash_get() as $flash): ?>
<div class="flash flash-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endforeach; ?>
<?php endif; ?>
