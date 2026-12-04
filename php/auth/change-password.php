<?php
// password recovery step 4: choose a new password. Opens only after the reset code was accepted (FR-11, FR-12)

require_once ROOT_PATH . '/php/core/password.php';
require_once ROOT_PATH . '/php/templates/form-fields.php';
require_once ROOT_PATH . '/php/templates/icons.php';

// the code was not accepted in this session: the page cannot be opened by typing the URL
$state = reset_state();
if ($state === null || $state['stage'] !== 'change' || empty($state['user_id'])) {
    redirect($state !== null && $state['stage'] === 'otp' ? '/reset-otp' : '/forgot-password');
}

$user = db_one(
    'SELECT id_number, email, username, status, email_verified FROM users WHERE id_number = ?',
    [$state['user_id']]
);
if ($user === null || $user['status'] !== 'active' || (int) $user['email_verified'] !== 1) {
    reset_clear();
    flash_set('error', 'Please start again.');
    redirect('/forgot-password');
}

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && post_text('action') === 'change') {
    $errors = password_check_new(post_raw('password'), post_raw('password2'), $user['username'], $user['id_number']);

    if (!$errors) {
        password_save($user['id_number'], post_raw('password'));

        // a finished reset starts the failed log-in count again (VIII.3)
        login_clear_failures(login_key($user['username']));
        login_clear_failures($state['key']);
        log_event('PASSWORD_CHANGED', $user['username'], $user['id_number'], 'password reset');
        send_password_changed_alert($user);

        // the reset works once: the flow is gone
        reset_clear();
        unset($_SESSION['login_failures']);
        flash_set('success', 'Your password was changed. Log in with your new password.');
        redirect('/login');
    }
}

$page_title  = 'Change password';
$theme_class = 'theme-public';
$stylesheets = ['public'];
$scripts     = ['change-password'];

$strength_html = '<div class="strength" id="strength" data-level="">'
    . '<span class="strength-bar"><span class="strength-fill"></span></span>'
    . '<span class="strength-label" id="strength-label"></span></div>';

$show_html = '<label class="check show-password" for="show-password">'
    . '<input type="checkbox" id="show-password"><span>Show password</span></label>';

require ROOT_PATH . '/php/templates/header.php';
?>
<main class="page-center">
    <section class="center-card">
        <?php require ROOT_PATH . '/php/templates/card-brand.php'; ?>
        <span class="card-icon"><?= ui_icon('lock', 22) ?></span>
        <h1>Change password</h1>
        <p class="card-intro">Choose a new password. You cannot use one of your last 3 passwords.</p>

        <form id="change-form" method="post" action="/change-password" data-username="<?= e($user['username']) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change">

            <?php render_input('password', 'New password', [], $errors, [
                'type' => 'password', 'maxlength' => 64, 'autocomplete' => 'new-password',
                'hint' => '8 to 64 characters, with at least 3 of: lowercase letters, uppercase letters, numbers, and symbols.',
                'after' => $strength_html,
            ]); ?>
            <?php render_input('password2', 'Re-enter new password', [], $errors, ['type' => 'password', 'maxlength' => 64, 'autocomplete' => 'new-password', 'after' => $show_html]); ?>

            <button class="btn btn-primary btn-block" type="submit" id="change-submit">Change password</button>
        </form>
        <?php render_reset_restart_form(); ?>
    </section>
</main>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
