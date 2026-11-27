<?php
// temporary Admin Dashboard: a welcome card, so the sidebar (with Log-out) is there. Step 8B-3 builds the real page

$page_title  = 'Dashboard';
$theme_class = 'theme-admin';
$stylesheets = ['app'];
$show_header = true;
$body_class  = 'has-sidebar';
$active_menu = 'dashboard';
$me = current_user();

require ROOT_PATH . '/php/templates/header.php';
?>
<div class="shell">
<?php require ROOT_PATH . '/php/templates/sidebar.php'; ?>
    <main class="shell-main">
        <section class="card welcome-card">
            <h1>Welcome back, <?= e($me['first_name']) ?></h1>
            <p>Review applications, run your elections, and follow turnout.</p>
        </section>
    </main>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
