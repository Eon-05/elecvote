<?php
// temporary Super Admin Dashboard: the welcome card only, so the new sidebar (with Log-out) is there.
// Step 8a-2 adds the four summary cards (FR-33)

$page_title  = 'Dashboard';
$theme_class = 'theme-super-admin';
$stylesheets = ['app', 'super-admin'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'dashboard';

require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <section class="card welcome-card">
            <h1>Welcome back, Super Admin</h1>
            <p>Oversee organizations, administrators, and voter accounts across the ElecVote platform.</p>
        </section>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
