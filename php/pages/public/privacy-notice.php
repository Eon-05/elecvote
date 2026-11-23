<?php
// Privacy Notice page under the Data Privacy Act of 2012 (RA 10173)

$page_title  = 'Privacy Notice';
$theme_class = 'theme-public';
$stylesheets = ['public'];

require ROOT_PATH . '/php/templates/header.php';
?>
<main class="page-center">
    <article class="center-card privacy-card">
        <?php require ROOT_PATH . '/php/templates/card-brand.php'; ?>
        <h1>Privacy Notice</h1>
        <?php require ROOT_PATH . '/php/templates/privacy-text.php'; ?>
    </article>
</main>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
