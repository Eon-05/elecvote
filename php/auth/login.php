<?php
// log-in step 1: username, password and CAPTCHA (FR-5, FR-7 to FR-9)

require_once ROOT_PATH . '/php/templates/form-fields.php';
require_once ROOT_PATH . '/php/templates/icons.php';

$values = ['username' => ''];
$errors = [];
$alert = '';
$key = '';
$user_wait = 0;
$ip = client_ip();
$session_failures = (int) ($_SESSION['login_failures'] ?? 0);
$ip_wait = ip_block_seconds($ip);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $username = post_text('username');
    $password = post_raw('password');
    $captcha = post_text('captcha');
    $values['username'] = $username;
    $key = login_key($username);

    if ($ip_wait === 0 && $key !== '') {
        $user_wait = login_lock_seconds($key);
    }

    // a blocked IP or a locked username is stopped before anything else is checked
    if ($ip_wait === 0 && $user_wait === 0) {
        if ($username === '') {
            $errors['username'] = 'Enter your username.';
        }
        if ($password === '') {
            $errors['password'] = 'Enter your password.';
        }

        // the CAPTCHA code is used up on every try. A wrong one is not a failed log-in (SR-15)
        $captcha_ok = captcha_verify($captcha);
        if ($captcha === '') {
            $errors['captcha'] = 'Enter the CAPTCHA text.';
        } elseif (!$captcha_ok) {
            log_event('CAPTCHA_FAILED', $username, null, 'log-in');
            $errors['captcha'] = 'The CAPTCHA text is not correct. Try the new image.';
        }

        if (!$errors) {
            $user = db_one(
                'SELECT id_number, email, username, password_hash, status, email_verified
                 FROM users WHERE username = ?',
                [$username]
            );

            // a fake username is checked against a dummy hash, so it takes the same time
            $password_ok = password_verify($password, $user['password_hash'] ?? LOGIN_DUMMY_HASH);
            $usable = $user !== null && $user['status'] === 'active' && (int) $user['email_verified'] === 1;

            if ($user !== null && $password_ok && $usable) {
                // step 2 opens only for this session. There is no log-in session yet (FR-5)
                $_SESSION['login_pending'] = $user['id_number'];
                if (!otp_send($user, 'login')) {
                    flash_set('error', 'The email could not be sent. Click Resend code to try again.');
                }
                redirect('/login-otp');
            }

            // a wrong username, a wrong password and an inactive account all look the same (FR-7)
            $why = ($user !== null && $password_ok && !$usable) ? 'account is not active or not verified' : '';
            $user_wait = login_handle_failure($username, $key, $user, $why);
            $session_failures++;
            $_SESSION['login_failures'] = $session_failures;
            $alert = 'Invalid username or password.';
        }
    }
}

// the IP may have been blocked by the failure above
$ip_wait = ip_block_seconds($ip);

$lock_seconds = 0;
$lock_text = '';
if ($ip_wait > 0) {
    $lock_seconds = $ip_wait;
    $lock_text = 'Too many failed attempts from your network. Try again in';
} elseif ($user_wait > 0) {
    $lock_seconds = $user_wait;
    $lock_text = 'Too many failed attempts. Try again in';
}
if ($lock_seconds > 0) {
    $alert = '';
}

// FR-9: the reset link shows after 2 failed log-ins
$show_forgot = $session_failures >= FORGOT_AFTER_FAILURES
    || ($key !== '' && login_failed_count($key) >= FORGOT_AFTER_FAILURES);

$page_title  = 'Log In';
$theme_class = 'theme-public';
$stylesheets = ['public'];
$scripts     = ['login'];

$captcha_html = '<div class="captcha-row">'
    . '<img class="captcha-image" id="captcha-image" src="/captcha" alt="CAPTCHA image" width="220" height="68">'
    . '<button class="btn-refresh" type="button" id="captcha-refresh" title="New image" aria-label="New image">'
    . ui_icon('refresh', 18) . '</button></div>';

$panel_heading = 'Your Organization. Your Elections. Your Voice.';
$panel_text    = 'Stay connected with your organization and access your election activities through ElecVote.';
$panel_cards   = [
    ['users', 'Stay Connected', 'Access your organization and membership information.'],
    ['shield', 'Participate with Confidence', 'Take part in elections for which you are eligible.'],
    ['chart', 'Stay Informed', 'Keep track of your election activities and published results.'],
];

require ROOT_PATH . '/php/templates/header.php';
?>
<main class="split">
<?php require ROOT_PATH . '/php/templates/split-panel.php'; ?>

    <section class="split-form">
        <div class="form-card login-card">
            <div class="form-head">
                <h1>Welcome Back.</h1>
            </div>
            <p class="form-intro">Log in to your ElecVote account to continue.</p>

            <form id="login-form" method="post" action="/login" data-lock-seconds="<?= (int) $lock_seconds ?>" novalidate>
                <?= csrf_field() ?>

<?php if ($lock_seconds > 0): ?>
                <div class="form-alert" id="lock-alert" role="alert"><?= e($lock_text) ?> <strong id="lock-time"><?= e(format_wait($lock_seconds)) ?></strong>.</div>
<?php elseif ($alert !== ''): ?>
                <div class="form-alert" role="alert"><?= e($alert) ?></div>
<?php endif; ?>

                <?php render_input('username', 'Username', $values, $errors, ['maxlength' => 20, 'autocomplete' => 'username']); ?>
                <div class="field">
                    <label for="password">Password <span class="required" aria-hidden="true">*</span></label>
                    <div class="pw-wrap">
                        <input class="input<?= isset($errors['password']) ? ' is-invalid' : '' ?>" type="password" id="password" name="password" maxlength="64" autocomplete="current-password" aria-describedby="error-password">
                        <label class="pw-toggle" for="show-password" title="Show password">
                            <input type="checkbox" id="show-password" aria-label="Show password">
                            <?= ui_icon('eye', 18, 'icon-eye') ?>
                            <?= ui_icon('eye-off', 18, 'icon-eye-off') ?>
                        </label>
                    </div>
                    <p class="field-error" id="error-password"><?= e($errors['password'] ?? '') ?></p>
                </div>
                <?php render_input('captcha', 'Type the letters in the image', $values, $errors, ['maxlength' => 5, 'autocomplete' => 'off', 'before' => $captcha_html]); ?>

<?php if ($show_forgot): ?>
                <p class="form-forgot"><a href="/forgot-password">Forgot Password? Reset Here</a></p>
<?php endif; ?>
                <button class="btn btn-primary btn-block" type="submit" id="login-submit"<?= $lock_seconds > 0 ? ' disabled' : '' ?>>Log In</button>
                <p class="form-switch">Don’t have an account? <a href="/register">Register</a></p>
            </form>
        </div>
    </section>
</main>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
