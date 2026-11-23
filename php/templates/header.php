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
<?php foreach ($stylesheets as $sheet): ?>
    <link rel="stylesheet" href="<?= e(asset('/css/' . $sheet . '.css')) ?>">
<?php endforeach; ?>
</head>
<body class="<?= e(trim($theme_class . ' ' . $body_class)) ?>">
<?php if ($show_header): ?>
<header class="site-header header-<?= e($header_variant) ?>">
    <div class="header-inner">
        <a class="header-brand" href="<?= e($home_path) ?>">
            <img src="/images/logo.svg" alt="" width="33" height="40">
            <span class="brand-name">ElecVote</span>
        </a>
        <nav class="header-links" aria-label="Main">
<?php if ($header_user !== null): ?>
            <form class="logout-form" method="post" action="/logout">
                <?= csrf_field() ?>
                <button class="btn btn-register btn-sm" type="submit">Log-out</button>
            </form>
<?php else: ?>
            <a class="btn btn-register btn-sm" href="/register">Register</a>
            <a class="btn btn-login btn-sm" href="/login">Log-in</a>
<?php endif; ?>
        </nav>
    </div>
</header>
<?php endif; ?>
<?php foreach (flash_get() as $flash): ?>
<div class="flash flash-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endforeach; ?>
