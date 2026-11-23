<?php
// one page for every error: 404, 403 and 500 (show_error_page() fills in the variables)

$error_code    = $error_code ?? 404;
$error_title   = $error_title ?? 'Page Not Found';
$error_message = $error_message ?? 'The page you are looking for does not exist.';

$page_title  = $error_title;
$theme_class = 'theme-public';
$stylesheets = ['public'];

require ROOT_PATH . '/php/templates/header.php';
?>
<main class="page-center">
    <section class="center-card error-card">
        <?php require ROOT_PATH . '/php/templates/card-brand.php'; ?>
        <p class="error-code"><?= e($error_code) ?></p>
        <h1><?= e($error_title) ?></h1>
        <p class="error-message"><?= e($error_message) ?></p>
    </section>
</main>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
