<?php
// log-in step 2: enter the emailed code. Only now is the session created (FR-6, VIII.4)

// no password step in this session: the page cannot be opened by typing the URL (SR-30)
$pending_id = $_SESSION['login_pending'] ?? null;
if ($pending_id === null) {
    redirect('/login');
}

$user = db_one(
    'SELECT id_number, email, username, role, status, email_verified FROM users WHERE id_number = ?',
    [$pending_id]
);
if ($user === null || $user['status'] !== 'active' || (int) $user['email_verified'] !== 1) {
    unset($_SESSION['login_pending']);
    flash_set('error', 'Please log in again.');
    redirect('/login');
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
            $check = otp_verify($user['id_number'], 'login', $code);

            if ($check['result'] === 'ok') {
                unset($_SESSION['login_pending'], $_SESSION['login_failures']);
                login_clear_failures(login_key($user['username']));
                log_event('LOGIN_SUCCESS', $user['username'], $user['id_number'], null);

                // new session ID and a new CSRF token, then on to the page for the role
                start_user_session($user['id_number']);
                redirect(home_path_for_role($user['role']));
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
        $status = otp_resend_status($user['id_number'], 'login');

        if ($status['limit_reached']) {
            flash_set('error', 'You have used all 3 resends. Try again in 15 minutes.');
        } elseif ($status['wait'] > 0) {
            flash_set('error', 'Please wait ' . $status['wait'] . ' seconds before asking for another code.');
        } elseif (otp_send($user, 'login')) {
            // the card tells the user, so no banner
            $_SESSION['login_otp_resent'] = true;
        } else {
            flash_set('error', 'The email could not be sent. Please try again in a moment.');
        }
        redirect('/login-otp');
    }
}

$resend = otp_resend_status($user['id_number'], 'login');

if (!empty($_SESSION['login_otp_resent'])) {
    $code_word = 'a new';
    unset($_SESSION['login_otp_resent']);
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
        $otp_path    = '/login-otp';
        $otp_title   = 'Verify Your Identity';
        $otp_email   = mask_email($user['email']);
        $otp_instruction = 'Enter the code below to complete your login.';
        $otp_button  = 'Verify and Log In';
        require ROOT_PATH . '/php/templates/otp-card.php';
        ?>
        <p class="form-switch"><a href="/login">Use a different account</a></p>
    </section>
</main>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
