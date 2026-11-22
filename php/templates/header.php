<?php
// top of every page: head, header (logo, system name, links) and flash messages
// pages set $page_title, $theme_class and $stylesheets before including this file

$page_title  = $page_title ?? 'ElecVote';
$theme_class = $theme_class ?? 'theme-public';
$stylesheets = $stylesheets ?? ['public'];

// a database problem must not stop the error page from showing
try {
    $header_user = current_user();
} catch (Throwable $e) {
    $header_user = null;
}
$header_path = request_path();
$home_path   = current_home_path();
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
    <link rel="stylesheet" href="/css/base.css">
<?php foreach ($stylesheets as $sheet): ?>
    <link rel="stylesheet" href="/css/<?= e($sheet) ?>.css">
<?php endforeach; ?>
</head>
<body class="<?= e($theme_class) ?>">
<header class="site-header">
    <div class="header-inner">
        <a class="header-brand" href="<?= e($home_path) ?>">
            <img src="/images/logo.svg" alt="" width="33" height="40">
            <span class="brand-name">ElecVote</span>
        </a>
        <nav class="header-links" aria-label="Main">
            <a class="nav-link" href="<?= e($home_path) ?>"<?= $header_path === $home_path ? ' aria-current="page"' : '' ?>>Home</a>
<?php if ($header_user !== null): ?>
            <form class="logout-form" method="post" action="/logout">
                <?= csrf_field() ?>
                <button class="btn btn-outline btn-sm" type="submit">Log-out</button>
            </form>
<?php else: ?>
<?php if ($header_path !== '/register'): ?>
            <a class="btn btn-outline btn-sm" href="/register">Register</a>
<?php endif; ?>
<?php if ($header_path !== '/login'): ?>
            <a class="btn btn-primary btn-sm" href="/login">Log-in</a>
<?php endif; ?>
<?php endif; ?>
        </nav>
    </div>
</header>
<?php foreach (flash_get() as $flash): ?>
<div class="flash flash-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endforeach; ?>
