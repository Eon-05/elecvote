<?php
// forgot password: step 1 username and CAPTCHA, step 2 the three security questions (FR-10, FR-13)

require_once ROOT_PATH . '/php/core/password.php';
require_once ROOT_PATH . '/php/templates/form-fields.php';
require_once ROOT_PATH . '/php/templates/icons.php';

$is_post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$action = $is_post ? post_text('action') : '';
$ip = client_ip();

// "Use a different username" starts the flow again
if ($action === 'restart') {
    reset_clear();
    redirect('/forgot-password');
}

$state = reset_state();
if ($state !== null && $state['stage'] === 'otp') {
    redirect('/reset-otp');
}
if ($state !== null && $state['stage'] === 'change') {
    redirect('/change-password');
}

$errors = [];
$values = [];
$alert = '';
$ip_wait = ip_block_seconds($ip);
$user_wait = $state !== null ? login_lock_seconds($state['key']) : 0;

// step 1: username and CAPTCHA
if ($is_post && $action === 'username' && $state === null && $ip_wait === 0) {
    $username = post_text('username');
    $captcha = post_text('captcha');
    $values['username'] = $username;

    if ($username === '') {
        $errors['username'] = 'Enter your username.';
    }

    // the code is used up on every try. A wrong one is not a failed log-in (SR-15)
    $captcha_ok = captcha_verify($captcha);
    if ($captcha === '') {
        $errors['captcha'] = 'Enter the CAPTCHA text.';
    } elseif (!$captcha_ok) {
        log_event('CAPTCHA_FAILED', $username, null, 'forgot password');
        $errors['captcha'] = 'The CAPTCHA text is not correct. Try the new image.';
    }

    if (!$errors) {
        $key = login_key($username);
        $user = db_one(
            'SELECT id_number, email, username, status, email_verified FROM users WHERE username = ?',
            [$username]
        );

        // an unknown, inactive or unverified account is treated the same way (FR-13)
        $questions = [];
        if ($user !== null && $user['status'] === 'active' && (int) $user['email_verified'] === 1) {
            $questions = array_map('intval', array_column(reset_answer_rows($user['id_number']), 'question_no'));
        }
        $real = count($questions) === 3;
        if (!$real) {
            $questions = reset_fake_questions($key);
        }

        reset_save([
            'stage'     => 'questions',
            'username'  => $username,
            'key'       => $key,
            'user_id'   => $real ? $user['id_number'] : null,
            'questions' => $questions,
            'started'   => time(),
        ]);
        log_event('RESET_REQUESTED', $username, $real ? $user['id_number'] : null, null);
        redirect('/forgot-password');
    }
}

// step 2: the three answers
if ($is_post && $action === 'answers' && $state !== null && $ip_wait === 0 && $user_wait === 0) {
    $answers = [];
    foreach ($state['questions'] as $i => $no) {
        $n = $i + 1;
        $answers[$i] = post_text('answer_' . $n);
        $again = post_text('answer_' . $n . '_again');
        $values['answer_' . $n] = $answers[$i];
        $values['answer_' . $n . '_again'] = $again;

        // these checks do not count as a failed attempt, no real answer can fail them
        $problem = validate_answer($answers[$i]);
        if ($problem !== null) {
            $errors['answer_' . $n] = $problem;
        } elseif ($again === '') {
            $errors['answer_' . $n . '_again'] = 'Re-enter your answer.';
        } elseif (normalize_answer($again) !== normalize_answer($answers[$i])) {
            $errors['answer_' . $n . '_again'] = 'The two answers do not match.';
        }
    }

    if (!$errors) {
        $user = null;
        if ($state['user_id'] !== null) {
            $user = db_one(
                'SELECT id_number, email, username, status, email_verified FROM users WHERE id_number = ?',
                [$state['user_id']]
            );
            if ($user !== null && ($user['status'] !== 'active' || (int) $user['email_verified'] !== 1)) {
                $user = null;
            }
        }

        if (reset_answers_ok($user, $state['questions'], $answers)) {
            if (!otp_send($user, 'reset')) {
                flash_set('error', 'The email could not be sent. Click Resend code to try again.');
            }
            $state['stage'] = 'otp';
            reset_save($state);
            redirect('/reset-otp');
        }

        // a wrong answer counts toward the same lockout as log-in (FR-10)
        $user_wait = login_handle_failure($state['username'], $state['key'], $user, 'security answer');
        $values = [];
        $alert = 'One or more answers are not correct.';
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

$question_text = security_questions();

$page_title  = 'Forgot password';
$theme_class = 'theme-public';
$stylesheets = ['public'];
$scripts     = ['forgot-password'];

$captcha_html = '<div class="captcha-row">'
    . '<img class="captcha-image" id="captcha-image" src="/captcha" alt="CAPTCHA image" width="220" height="68">'
    . '<button class="btn-refresh" type="button" id="captcha-refresh" title="New image" aria-label="New image">'
    . ui_icon('refresh', 18) . '</button></div>';

require ROOT_PATH . '/php/templates/header.php';
?>
<main class="page-center">
    <section class="center-card reset-card">
        <?php require ROOT_PATH . '/php/templates/card-brand.php'; ?>
        <span class="card-icon"><?= ui_icon('key', 22) ?></span>
<?php if ($state === null): ?>
        <h1>Forgot password</h1>
        <p class="card-intro">Enter your username. You will answer your security questions, then we email you a code.</p>

        <form id="forgot-form" method="post" action="/forgot-password" data-lock-seconds="<?= (int) $lock_seconds ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="username">

<?php if ($lock_seconds > 0): ?>
            <div class="form-alert" id="lock-alert" role="alert"><?= e($lock_text) ?> <strong id="lock-time"><?= e(format_wait($lock_seconds)) ?></strong>.</div>
<?php endif; ?>

            <?php render_input('username', 'Username', $values, $errors, ['maxlength' => 20, 'autocomplete' => 'username']); ?>
            <?php render_input('captcha', 'Type the letters in the image', $values, $errors, ['maxlength' => 5, 'autocomplete' => 'off', 'before' => $captcha_html]); ?>

            <button class="btn btn-primary btn-block" type="submit" id="forgot-submit"<?= $lock_seconds > 0 ? ' disabled' : '' ?>>Continue</button>
            <p class="form-switch"><a href="/login">Back to Log-in</a></p>
        </form>
<?php else: ?>
        <h1>Security questions</h1>
        <p class="card-intro">Answer all three questions. Use letters and spaces only, and spell out numbers (for example, Purok Five).</p>

        <form id="answers-form" method="post" action="/forgot-password" data-lock-seconds="<?= (int) $lock_seconds ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="answers">

<?php if ($lock_seconds > 0): ?>
            <div class="form-alert" id="lock-alert" role="alert"><?= e($lock_text) ?> <strong id="lock-time"><?= e(format_wait($lock_seconds)) ?></strong>.</div>
<?php elseif ($alert !== ''): ?>
            <div class="form-alert" role="alert"><?= e($alert) ?></div>
<?php endif; ?>

<?php foreach ($state['questions'] as $i => $no): $n = $i + 1; ?>
            <fieldset class="qa-group">
                <legend class="qa-question"><?= e($n . '. ' . ($question_text[$no] ?? '')) ?></legend>
                <?php render_input('answer_' . $n, 'Your Answer', $values, $errors, ['maxlength' => 50, 'autocomplete' => 'off']); ?>
                <?php render_input('answer_' . $n . '_again', 'Re-enter Answer', $values, $errors, ['maxlength' => 50, 'autocomplete' => 'off']); ?>
            </fieldset>
<?php endforeach; ?>

            <button class="btn btn-primary btn-block" type="submit" id="forgot-submit"<?= $lock_seconds > 0 ? ' disabled' : '' ?>>Check my answers</button>
        </form>
        <?php render_reset_restart_form(); ?>
<?php endif; ?>
    </section>
</main>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
