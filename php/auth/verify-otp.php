<?php
// step after registration: enter the emailed code (FR-3, VIII.4). Then a one-time success screen

// the success screen shows the ID Number once (FR-2)
$done_id = null;
if (isset($_SESSION['verified_id_number'])) {
    $done_id = $_SESSION['verified_id_number'];
    unset($_SESSION['verified_id_number']);
}

$user = null;
$otp_error = '';
$resend = ['wait' => 0, 'limit_reached' => false];
$code_word = 'a';

if ($done_id === null) {
    // no registration in this session: the page cannot be opened by typing the URL (SR-30)
    $pending_id = $_SESSION['register_pending'] ?? null;
    if ($pending_id === null) {
        redirect('/register');
    }

    $user = db_one('SELECT id_number, email, first_name, email_verified FROM users WHERE id_number = ?', [$pending_id]);
    if ($user === null || (int) $user['email_verified'] === 1) {
        unset($_SESSION['register_pending']);
        flash_set('error', 'Your registration expired. Please register again.');
        redirect('/register');
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $action = post_text('action');

        if ($action === 'verify') {
            $code = preg_replace('/\D/', '', post_raw('otp'));

            if (strlen($code) !== 6) {
                $otp_error = 'Enter the 6-digit code from your email.';
            } else {
                $check = otp_verify($user['id_number'], 'register', $code);

                if ($check['result'] === 'ok') {
                    db_query('UPDATE users SET email_verified = 1 WHERE id_number = ?', [$user['id_number']]);
                    log_event('ACCOUNT_VERIFIED', null, $user['id_number'], null);
                    unset($_SESSION['register_pending']);
                    $_SESSION['verified_id_number'] = $user['id_number'];
                    redirect('/verify-otp');
                }

                if ($check['result'] === 'wrong') {
                    $otp_error = 'That code is not correct. You have ' . $check['attempts_left']
                        . ($check['attempts_left'] === 1 ? ' try left.' : ' tries left.');
                } elseif ($check['result'] === 'cancelled') {
                    $otp_error = 'Three wrong tries. This code is cancelled. Click Resend code to get a new one.';
                } elseif ($check['result'] === 'expired') {
                    $otp_error = 'This code has expired. Click Resend code to get a new one.';
                } else {
                    $otp_error = 'There is no active code. Click Resend code to get a new one.';
                }
            }
        } elseif ($action === 'resend') {
            $status = otp_resend_status($user['id_number'], 'register');

            if ($status['limit_reached']) {
                flash_set('error', 'You have used all 3 resends. Try again in 15 minutes.');
            } elseif ($status['wait'] > 0) {
                flash_set('error', 'Please wait ' . $status['wait'] . ' seconds before asking for another code.');
            } elseif (otp_send($user, 'register')) {
                // the card tells the user, so no banner
                $_SESSION['otp_resent'] = true;
            } else {
                flash_set('error', 'The email could not be sent. Please try again in a moment.');
            }
            redirect('/verify-otp');
        }
    }

    $resend = otp_resend_status($user['id_number'], 'register');

    if (!empty($_SESSION['otp_resent'])) {
        $code_word = 'a new';
        unset($_SESSION['otp_resent']);
    }
}

$page_title  = $done_id !== null ? 'Registration successful' : 'Verify your email';
$theme_class = 'theme-public';
$stylesheets = ['public'];
$scripts     = ['otp'];

require ROOT_PATH . '/php/templates/header.php';
?>
<main class="page-center">
<?php if ($done_id !== null): ?>
    <section class="center-card success-card">
        <?php require ROOT_PATH . '/php/templates/card-brand.php'; ?>
        <p class="success-mark" aria-hidden="true">&#10003;</p>
        <h1>Registration successful</h1>
        <p>Your account is verified. Write down your ID Number and keep it safe. It is shown only once.</p>
        <div class="id-box">
            <span class="id-label">Your ID Number</span>
            <strong class="id-number"><?= e($done_id) ?></strong>
        </div>
        <a class="btn btn-primary btn-block" href="/login">Go to Log-in</a>
    </section>
<?php else: ?>
    <section class="center-card">
        <?php require ROOT_PATH . '/php/templates/card-brand.php'; ?>
        <h1>Verify your email</h1>
        <p class="card-intro">We sent <?= e($code_word) ?> 6-digit code to <strong><?= e(mask_email($user['email'])) ?></strong>. It expires in 5 minutes.</p>

        <form method="post" action="/verify-otp" id="otp-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="verify">
            <div class="field">
                <label for="otp">Verification code <span class="required" aria-hidden="true">*</span></label>
                <input class="input otp-input<?= $otp_error !== '' ? ' is-invalid' : '' ?>" type="text" id="otp" name="otp" maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" aria-describedby="error-otp">
                <p class="field-error" id="error-otp"><?= e($otp_error) ?></p>
            </div>
            <button class="btn btn-primary btn-block" type="submit" id="otp-submit">Verify</button>
        </form>

        <form method="post" action="/verify-otp" class="resend-form" id="resend-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="resend">
            <p class="field-hint">Did not get the code? Check your spam folder, then resend.</p>
            <button class="btn btn-outline btn-block" type="submit" id="resend-button" data-wait="<?= (int) $resend['wait'] ?>" data-locked="<?= $resend['limit_reached'] ? 'yes' : 'no' ?>"<?= $resend['limit_reached'] ? ' disabled' : '' ?>>Resend code</button>
            <?php if ($resend['limit_reached']): ?>
            <p class="field-hint">You have used all 3 resends. Try again in 15 minutes.</p>
            <?php endif; ?>
        </form>
    </section>
<?php endif; ?>
</main>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
