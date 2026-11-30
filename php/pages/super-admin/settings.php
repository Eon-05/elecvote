<?php
// Super Admin settings: profile (photo and own details) and change password (FR-21, FR-22)
require_once ROOT_PATH . '/php/core/profile.php';

$user = current_user();
$profile_state = profile_handle_post($user);
$profile_row = profile_load($user['id_number']);

$page_title  = 'Settings';
$theme_class = 'theme-super-admin';
$stylesheets = ['app', 'super-admin'];
$scripts     = ['change-password'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'settings';
require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <h1 class="page-title">Settings</h1>
        <p class="page-note">Your profile and your password.</p>
        <div class="settings-stack">
<?php require ROOT_PATH . '/php/templates/settings-cards.php'; ?>
        </div>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
