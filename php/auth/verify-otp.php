<?php
// step after registration: enter the emailed code (FR-3, VIII.4). Then a one-time success screen

// the session key only tells the page to show the success screen once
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

// the success screen sits next to the same design panel as Register
$panel_heading = 'Your Voice Begins Here.';
$panel_text    = 'Join ElecVote and become part of a more organized, secure, and accessible election experience.';
$panel_cards   = [
    ['shield', 'Verified Voter Access', 'Verify your email address to help protect your account and establish your voter access.'],
    ['lock', 'Secure Account Protection', 'Security measures help safeguard your personal information and account.'],
    ['users', 'Meaningful Participation', 'Connect with organizations and participate in elections for which you are eligible.'],
];

require ROOT_PATH . '/php/templates/header.php';
?>
<?php if ($done_id !== null): ?>
<main class="split">
<?php require ROOT_PATH . '/php/templates/split-panel.php'; ?>

    <section class="split-form">
        <div class="center-card success-card">
            <p class="success-mark" aria-hidden="true">&#10003;</p>
            <h1>Registration Successful!</h1>
            <p class="card-intro">Your account has been verified. You can now log in.</p>
            <a class="btn btn-primary btn-block" href="/login">Go to Log In</a>
        </div>
    </section>
</main>
<?php else: ?>
<main class="page-center">
    <section class="center-card">
        <?php
        $otp_path        = '/verify-otp';
        $otp_title       = 'Verify Your Email';
        $otp_email       = mask_email($user['email']);
        $otp_instruction = 'Enter the code below to complete your registration.';
        $otp_button      = 'Verify';
        require ROOT_PATH . '/php/templates/otp-card.php';
        ?>
    </section>
</main>
<?php endif; ?>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
