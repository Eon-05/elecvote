<?php
// log-in step 1: username, password and CAPTCHA (FR-5, FR-7 to FR-9)

require_once ROOT_PATH . '/php/templates/form-fields.php';

// counts a failed log-in, starts a lockout when it is due, and checks the IP block.
// Returns the seconds this username is locked (0 when it is not)
function login_handle_failure(string $username, string $key, ?array $user, string $why): int
{
    $user_id = $user['id_number'] ?? null;

    // the username is logged exactly as typed (SR-32)
    log_event('LOGIN_FAILED', $username, $user_id, $why !== '' ? $why : null);
    $fail = login_add_failure($key);

    if ($fail['tier'] > 0) {
        log_event('LOCKOUT_TIER_' . $fail['tier'], $username, $user_id, 'failed attempts: ' . $fail['count']);
        if ($fail['new_tier']) {
            login_alert_owner($user, $fail['count'], $fail['wait']);
        }
    }

    ip_check_and_block(client_ip());
    return $fail['wait'];
}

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

$page_title  = 'Log-in';
$theme_class = 'theme-public';
$stylesheets = ['public'];
$scripts     = ['login'];
$body_class  = 'page-fixed';

$password_html = '<label class="check show-password" for="show-password">'
    . '<input type="checkbox" id="show-password"><span>Show password</span></label>';

$captcha_html = '<div class="captcha-row">'
    . '<img class="captcha-image" id="captcha-image" src="/captcha" alt="CAPTCHA image" width="220" height="68">'
    . '<button class="btn btn-outline btn-sm" type="button" id="captcha-refresh">New image</button></div>';

require ROOT_PATH . '/php/templates/header.php';
?>
<main class="split">
    <aside class="split-panel">
        <img class="panel-watermark" src="/images/logo.svg" alt="" width="360" height="442" aria-hidden="true">
        <div class="panel-logo">
            <img src="/images/logo.svg" alt="" width="56" height="69">
        </div>
        <p class="panel-name">ElecVote</p>
        <h2>Welcome back.</h2>
        <ul class="panel-points">
            <li>A one-time code is emailed on every log-in</li>
            <li>CAPTCHA and account lockout protect your account</li>
            <li>Your ballot stays secret, always</li>
        </ul>
    </aside>

    <section class="split-form">
        <div class="form-card login-card">
            <div class="form-head">
                <h1>Log-in</h1>
            </div>
            <p class="form-intro">Enter your username and password. We then email you a code.</p>

            <form id="login-form" method="post" action="/login" data-lock-seconds="<?= (int) $lock_seconds ?>" novalidate>
                <?= csrf_field() ?>

<?php if ($lock_seconds > 0): ?>
                <div class="form-alert" id="lock-alert" role="alert"><?= e($lock_text) ?> <strong id="lock-time"><?= e(format_wait($lock_seconds)) ?></strong>.</div>
<?php elseif ($alert !== ''): ?>
                <div class="form-alert" role="alert"><?= e($alert) ?></div>
<?php endif; ?>

                <?php render_input('username', 'Username', $values, $errors, ['maxlength' => 20, 'autocomplete' => 'username']); ?>
                <?php render_input('password', 'Password', $values, $errors, ['type' => 'password', 'maxlength' => 64, 'autocomplete' => 'current-password', 'after' => $password_html]); ?>
                <?php render_input('captcha', 'Type the letters in the image', $values, $errors, ['maxlength' => 5, 'autocomplete' => 'off', 'before' => $captcha_html]); ?>

                <button class="btn btn-primary btn-block" type="submit" id="login-submit"<?= $lock_seconds > 0 ? ' disabled' : '' ?>>Log-in</button>
<?php if ($show_forgot): ?>
                <p class="form-switch"><a href="/forgot-password">Forgot Password? Reset Here</a></p>
<?php endif; ?>
                <p class="form-switch">No account yet? <a href="/register">Register</a></p>
            </form>
        </div>
    </section>
</main>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
