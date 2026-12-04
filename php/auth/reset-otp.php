<?php
// password recovery step 3: enter the emailed code. Only the right code opens Change Password (FR-11, VIII.4)

require_once ROOT_PATH . '/php/core/password.php';

// the questions were not answered in this session: the page cannot be opened by typing the URL (SR-30)
$state = reset_state();
if ($state === null || $state['stage'] !== 'otp' || empty($state['user_id'])) {
    redirect($state !== null && $state['stage'] === 'change' ? '/change-password' : '/forgot-password');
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

$otp_error = '';
$code_word = 'a';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = post_text('action');

    if ($action === 'verify') {
        $code = preg_replace('/\D/', '', post_raw('otp'));

        if (strlen($code) !== 6) {
            $otp_error = 'Enter the 6-digit code from your email.';
        } else {
            $check = otp_verify($user['id_number'], 'reset', $code);

            if ($check['result'] === 'ok') {
                // the code is used up. Change Password opens only for this session
                $state['stage'] = 'change';
                reset_save($state);
                redirect('/change-password');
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
        $status = otp_resend_status($user['id_number'], 'reset');

        if ($status['limit_reached']) {
            flash_set('error', 'You have used all 3 resends. Try again in 15 minutes.');
        } elseif ($status['wait'] > 0) {
            flash_set('error', 'Please wait ' . $status['wait'] . ' seconds before asking for another code.');
        } elseif (otp_send($user, 'reset')) {
            // the card tells the user, so no banner
            $_SESSION['reset_otp_resent'] = true;
        } else {
            flash_set('error', 'The email could not be sent. Please try again in a moment.');
        }
        redirect('/reset-otp');
    }
}

$resend = otp_resend_status($user['id_number'], 'reset');

if (!empty($_SESSION['reset_otp_resent'])) {
    $code_word = 'a new';
    unset($_SESSION['reset_otp_resent']);
}

$page_title  = 'Enter your code';
$theme_class = 'theme-public';
$stylesheets = ['public'];
$scripts     = ['otp'];

require ROOT_PATH . '/php/templates/header.php';
?>
<main class="page-center">
    <section class="center-card">
        <?php
        $otp_path    = '/reset-otp';
        $otp_title   = 'Verify Your Identity';
        $otp_email   = mask_email($user['email']);
        $otp_instruction = 'Enter the code below to reset your password.';
        $otp_button  = 'Verify';
        require ROOT_PATH . '/php/templates/otp-card.php';
        ?>
        <?php render_reset_restart_form(); ?>
    </section>
</main>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
