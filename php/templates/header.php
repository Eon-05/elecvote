<?php
// top of every page: head, the header (only when the page asks for it) and flash messages
// pages set $page_title, $theme_class, $stylesheets, and optionally:
//   $show_header (true on the landing page), $header_variant ('dark' or 'light'), $body_class, $header_sections

$page_title     = $page_title ?? 'ElecVote';
$theme_class    = $theme_class ?? 'theme-public';
$stylesheets    = $stylesheets ?? ['public'];
$show_header    = $show_header ?? false;
$header_variant = $header_variant ?? 'light';
$body_class     = $body_class ?? '';
// links to sections of the same page, shown between the brand and the buttons (landing page)
$header_sections = $header_sections ?? [];

// a database problem must not stop the error page from showing
try {
    $header_user = current_user();
} catch (Throwable $e) {
    $header_user = null;
}
$home_path = current_home_path();
// every page shows messages as toasts. Public pages add a close button (js/toast.js), role pages use js/ui.js
$role_toasts = $header_user !== null && $show_header && $header_variant === 'light';

// role pages (light header) show the profile. Home and Log-out are not in the header (Log-out is in the sidebar)
$show_profile = $show_profile ?? ($header_user !== null && $header_variant === 'light');
$settings_paths = [
    'super_admin' => '/super-admin/settings',
    'admin'       => '/admin/settings',
    'voter'       => '/voter/settings',
];
// the bell is for Admin and Voter pages only (X.2)
$show_bell = $show_profile && $header_user !== null && in_array($header_user['role'], ['admin', 'voter'], true);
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
<?php if ($show_bell): ?>
    <script defer src="<?= e(asset('/js/notifications.js')) ?>"></script>
<?php endif; ?>
</head>
<body class="<?= e(trim($theme_class . ' ' . $body_class)) ?>">
<?php if ($show_header): ?>
<header class="site-header header-<?= e($header_variant) ?><?= $header_sections ? ' header-has-sections' : '' ?>">
    <div class="header-inner">
        <a class="header-brand" href="<?= e($home_path) ?>">
            <span class="logo-mark" aria-hidden="true"></span>
            <span class="brand-name">ElecVote</span>
        </a>
<?php if ($header_sections): ?>
        <nav class="header-sections" aria-label="Page sections">
<?php foreach ($header_sections as [$section_href, $section_label]): ?>
            <a href="<?= e($section_href) ?>" <?= $section_label === 'Home' && $section_href === '#top' ? 'onclick="event.preventDefault(); window.scrollTo({ top: 0, behavior: \'smooth\' });"' : '' ?>><?= e($section_label) ?></a>
<?php endforeach; ?>
        </nav>
<?php endif; ?>
        <nav class="header-links" aria-label="Main">
<?php if ($header_user !== null): ?>
<?php if ($show_profile): ?>
<?php if ($show_bell): ?>
            <div class="notif" data-notifications>
                <button class="btn-icon notif-button" type="button" id="notif-button" aria-label="Notifications" title="Notifications" aria-haspopup="true" aria-expanded="false" aria-controls="notif-panel">
                    <svg class="icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                    <span class="notif-badge" id="notif-badge" hidden>0</span>
                </button>
                <div class="notif-panel" id="notif-panel" hidden>
                    <div class="notif-head">
                        <strong>Notifications</strong>
                        <button class="link-button" type="button" id="notif-markall" hidden>Mark all as read</button>
                    </div>
                    <ul class="notif-list" id="notif-list"></ul>
                    <p class="notif-empty" id="notif-empty" hidden>No notifications yet.</p>
                </div>
            </div>
<?php endif; ?>
            <a class="header-profile" href="<?= e($settings_paths[$header_user['role']] ?? '/') ?>" title="My profile" aria-label="My profile">
<?php if (!empty($header_user['photo'])): ?>
                <img src="/api/file?type=photo&amp;id=<?= e($header_user['id_number']) ?>&amp;v=<?= e(substr(md5($header_user['photo']), 0, 8)) ?>" alt="">
<?php else: ?>
                <?= e($initials) ?>
<?php endif; ?>
            </a>
<?php else: ?>
            <form class="logout-form" method="post" action="/logout">
                <?= csrf_field() ?>
                <button class="btn-icon" type="submit" aria-label="Log-out" title="Log-out">
                    <svg class="icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                </button>
            </form>
<?php endif; ?>
<?php else: ?>
            <a class="btn btn-login btn-sm" href="/login">Log In</a>
            <a class="btn btn-register btn-sm" href="/register">Register</a>
<?php endif; ?>
        </nav>
    </div>
</header>
<?php endif; ?>
<div class="toast-region" id="toast-region" aria-live="polite">
<?php foreach (flash_get() as $flash): ?>
<?php $toast_type = $flash['type'] === 'success' ? 'success' : 'error'; ?>
<?php if ($role_toasts): ?>
    <div class="toast toast-<?= e($toast_type) ?>" role="status"><?= e($flash['message']) ?></div>
<?php else: ?>
    <div class="toast toast-<?= e($toast_type) ?>" role="status">
        <span class="toast-text"><?= e($flash['message']) ?></span>
        <button class="toast-close" type="button" aria-label="Close message">&times;</button>
    </div>
<?php endif; ?>
<?php endforeach; ?>
</div>
