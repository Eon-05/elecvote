<?php
// temporary placeholder so log-in has a page to land on. Step 8 replaces this file

$user = current_user();

$page_title  = 'Voter Home';
$theme_class = 'theme-voter';
$stylesheets = ['public'];
$show_header = true;

require ROOT_PATH . '/php/templates/header.php';
?>
<main class="page-center">
    <section class="center-card">
        <h1>Welcome, <?= e($user['first_name']) ?></h1>
        <p class="card-intro">You are logged in as a voter. This page is a placeholder until Step 8.</p>
    </section>
</main>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
