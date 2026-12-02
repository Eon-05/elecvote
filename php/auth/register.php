<?php
// registration page and form handler (FR-1 to FR-4)

require_once ROOT_PATH . '/php/templates/form-fields.php';
require_once ROOT_PATH . '/php/templates/icons.php';

// BR-22: an unverified registration older than one hour is removed, which frees its ID, username and email
function remove_stale_registrations(): void
{
    $limit = date('Y-m-d H:i:s', time() - 3600);
    db_query("DELETE FROM users WHERE email_verified = 0 AND role = 'voter' AND created_at < ?", [$limit]);
}

function register_collect_values(): array
{
    $keys = [
        'first_name', 'middle_name', 'family_name', 'name_extension', 'birthdate',
        'address_street', 'address_barangay', 'address_municipality', 'address_province',
        'address_country', 'address_zip', 'email', 'username', 'sex', 'civil_status',
        'occupation', 'contact_number', 'question_1', 'question_2', 'question_3',
        'answer_1', 'answer_2', 'answer_3', 'privacy_consent',
    ];
    $values = [];
    foreach ($keys as $key) {
        $values[$key] = post_text($key);
    }
    $values['email'] = strtolower($values['email']);
    return $values;
}

// returns the errors, with the field name as the key
function register_validate(array $v, string $password, string $password_confirm, string $captcha): array
{
    $errors = [];
    $set = function (string $field, ?string $message) use (&$errors): void {
        if ($message !== null && !isset($errors[$field])) {
            $errors[$field] = $message;
        }
    };

    $set('first_name', validate_name($v['first_name'], 'First name'));
    $set('middle_name', validate_name($v['middle_name'], 'Middle name', false, 1));
    $set('family_name', validate_name($v['family_name'], 'Family name'));
    $set('name_extension', validate_extension($v['name_extension']));
    $set('birthdate', validate_birthdate($v['birthdate']));

    $set('address_street', validate_street($v['address_street']));
    $set('address_barangay', validate_barangay($v['address_barangay']));
    $set('address_municipality', validate_place($v['address_municipality'], 'City or municipality'));
    $set('address_province', validate_place($v['address_province'], 'Province'));
    $set('address_country', validate_place($v['address_country'], 'Country'));
    $set('address_zip', validate_zip($v['address_zip']));

    $set('email', validate_email_format($v['email']));
    if (!isset($errors['email']) && db_one('SELECT 1 AS found FROM users WHERE email = ?', [$v['email']]) !== null) {
        $set('email', 'This email is already registered.');
    }

    $set('username', validate_username_format($v['username']));
    if (!isset($errors['username']) && db_one('SELECT 1 AS found FROM users WHERE username = ?', [$v['username']]) !== null) {
        $set('username', 'This username is already taken.');
    }

    $set('password', validate_password($password, $v['username']));
    if ($password_confirm === '') {
        $set('password_confirm', 'Please re-enter your password.');
    } elseif ($password !== $password_confirm) {
        $set('password_confirm', 'Passwords do not match.');
    }

    $set('sex', validate_sex($v['sex']));
    $set('civil_status', validate_civil_status($v['civil_status']));
    $set('occupation', validate_occupation($v['occupation']));
    $set('contact_number', validate_contact($v['contact_number']));

    // three different questions, each with a valid answer (SR-22, SR-24)
    $bank = security_questions();
    $chosen = [];
    for ($i = 1; $i <= 3; $i++) {
        $question = $v['question_' . $i];
        if (ctype_digit($question) && isset($bank[(int) $question])) {
            $chosen[] = (int) $question;
        } else {
            $set('question_' . $i, 'Please choose a security question.');
        }
        $set('answer_' . $i, validate_answer($v['answer_' . $i]));
    }
    if (count($chosen) === 3 && count(array_unique($chosen)) < 3) {
        $set('questions', 'Please choose three different security questions.');
    }

    // each answer must be different from the others
    $seen = [];
    for ($i = 1; $i <= 3; $i++) {
        $plain = normalize_answer($v['answer_' . $i]);
        if ($plain !== '' && in_array($plain, $seen, true)) {
            $set('answer_' . $i, 'Each answer must be different.');
        }
        $seen[] = $plain;
    }

    // the CAPTCHA code is used up on every try, so it is always checked
    $captcha_ok = captcha_verify($captcha);
    if ($captcha === '') {
        $set('captcha', 'Enter the CAPTCHA text.');
    } elseif (!$captcha_ok) {
        log_event('CAPTCHA_FAILED', $v['username'], null, 'registration');
        $set('captcha', 'The CAPTCHA text is not correct. Try the new image.');
    }

    if ($v['privacy_consent'] !== '1') {
        $set('privacy_consent', 'You must accept the Privacy Notice to register.');
    }

    return $errors;
}

// saves the user, the answers and the first password in one transaction. Returns the ID Number (FR-2)
function register_save(array $v, string $password): string
{
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $id_number = null;
        for ($try = 0; $try < 10; $try++) {
            $candidate = date('Y') . '-' . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            if (db_one('SELECT 1 AS found FROM users WHERE id_number = ?', [$candidate]) === null) {
                $id_number = $candidate;
                break;
            }
        }
        if ($id_number === null) {
            throw new RuntimeException('Could not find a free ID number');
        }

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

        db_query(
            'INSERT INTO users
               (id_number, first_name, middle_name, family_name, name_extension, birthdate,
                address_street, address_barangay, address_municipality, address_province, address_country, address_zip,
                email, username, password_hash, sex, civil_status, occupation, contact_number_enc,
                privacy_consent_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $id_number, $v['first_name'], $v['middle_name'] !== '' ? $v['middle_name'] : null,
                $v['family_name'], $v['name_extension'] !== '' ? $v['name_extension'] : null, $v['birthdate'],
                $v['address_street'], $v['address_barangay'], $v['address_municipality'],
                $v['address_province'], $v['address_country'], $v['address_zip'],
                $v['email'], $v['username'], $hash, $v['sex'], $v['civil_status'], $v['occupation'],
                encrypt_text(normalize_contact($v['contact_number'])),
                date('Y-m-d H:i:s'),
            ]
        );

        for ($i = 1; $i <= 3; $i++) {
            db_query(
                'INSERT INTO user_answers (id_number, question_no, answer_hash) VALUES (?, ?, ?)',
                [
                    $id_number,
                    (int) $v['question_' . $i],
                    password_hash(normalize_answer($v['answer_' . $i]), PASSWORD_BCRYPT, ['cost' => 10]),
                ]
            );
        }

        // the first password goes into the history too (SR-7)
        db_query('INSERT INTO password_history (id_number, password_hash) VALUES (?, ?)', [$id_number, $hash]);

        $pdo->commit();
        return $id_number;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

$values = ['address_country' => 'Philippines'];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    // a filled hidden field means a bot, so refuse without any message (SR-8)
    if (post_text('website') !== '') {
        redirect('/register');
    }

    remove_stale_registrations();

    $values = register_collect_values();
    $errors = register_validate($values, post_raw('password'), post_raw('password_confirm'), post_text('captcha'));

    if (!$errors) {
        try {
            $id_number = register_save($values, post_raw('password'));
        } catch (PDOException $e) {
            // someone took the email or username a moment ago
            if (($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }
            if (str_contains($e->getMessage(), 'uq_users_email')) {
                $errors['email'] = 'This email is already registered.';
            } elseif (str_contains($e->getMessage(), 'uq_users_username')) {
                $errors['username'] = 'This username is already taken.';
            } else {
                $errors['form'] = 'Something went wrong while saving. Please try again.';
            }
        }
    }

    if (!$errors) {
        log_event('REGISTERED', $values['username'], $id_number, null);

        $user = ['id_number' => $id_number, 'email' => $values['email'], 'first_name' => $values['first_name']];
        $sent = otp_send($user, 'register');

        // the OTP page only opens for this session (SR-30)
        $_SESSION['register_pending'] = $id_number;
        if (!$sent) {
            flash_set('error', 'Your registration was saved, but the email could not be sent. Click Resend code to try again.');
        }
        redirect('/verify-otp');
    }
}

$page_title  = 'Register';
$theme_class = 'theme-public';
$stylesheets = ['public'];
$scripts     = ['validation', 'register', 'privacy-modal'];
$questions   = security_questions();

// the wizard opens on the first step that has a server error
$step_of = [
    'first_name' => 1, 'middle_name' => 1, 'family_name' => 1, 'name_extension' => 1, 'birthdate' => 1,
    'sex' => 1, 'civil_status' => 1, 'occupation' => 1, 'contact_number' => 1,
    'address_street' => 2, 'address_barangay' => 2, 'address_municipality' => 2,
    'address_province' => 2, 'address_country' => 2, 'address_zip' => 2,
    'captcha' => 4, 'privacy_consent' => 4, 'form' => 4,
];
$start_step = 1;
if ($errors) {
    $start_step = 4;
    foreach (array_keys($errors) as $field) {
        $start_step = min($start_step, $step_of[$field] ?? 3);
    }
}

$steps = [1 => 'Personal Info', 2 => 'Address', 3 => 'Account & Security', 4 => 'Verification'];

$strength_html = '<div class="strength" id="strength" data-level="none" aria-live="polite">'
    . '<div class="strength-bar"><span class="strength-fill"></span></div>'
    . '<span class="strength-label" id="strength-label">Enter a password</span></div>';

$captcha_html = '<div class="captcha-row">'
    . '<img class="captcha-image" id="captcha-image" src="/captcha" alt="CAPTCHA image" width="220" height="68">'
    . '<button class="btn-refresh" type="button" id="captcha-refresh" title="New image" aria-label="New image">'
    . ui_icon('refresh', 18) . '</button></div>';

$username_html = '<p class="field-hint" id="username-status" aria-live="polite"></p>';

$panel_heading = 'Your Voice Begins Here.';
$panel_text    = 'Join ElecVote and become part of a more organized, secure, and accessible election experience.';
$panel_cards   = [
    ['shield', 'Verified Voter Access', 'Verify your email address to help protect your account and establish your voter access.'],
    ['lock', 'Secure Account Protection', 'Security measures help safeguard your personal information and account.'],
    ['users', 'Meaningful Participation', 'Connect with organizations and participate in elections for which you are eligible.'],
];

require ROOT_PATH . '/php/templates/header.php';
?>
<main class="split">
<?php require ROOT_PATH . '/php/templates/split-panel.php'; ?>

    <section class="split-form">
        <div class="form-card">
            <div class="form-head">
                <h1>Create Your Account</h1>
                <p class="form-intro">Register for ElecVote to connect with organizations and participate in elections.</p>
            </div>

            <ol class="stepper" id="stepper" aria-label="Registration steps">
<?php foreach ($steps as $number => $label): ?>
                <li class="step" data-step="<?= $number ?>">
                    <span class="step-num"><?= $number ?></span>
                    <span class="step-label"><?= e($label) ?></span>
                </li>
<?php endforeach; ?>
            </ol>
            <p class="sr-only" id="step-status" aria-live="polite"></p>

<?php if (isset($errors['form'])): ?>
            <div class="form-alert" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

            <form id="register-form" method="post" action="/register" data-start-step="<?= (int) $start_step ?>" novalidate>
                <?= csrf_field() ?>

                <div class="hp-field" aria-hidden="true">
                    <label for="website">Website</label>
                    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="wizard-body">
                <fieldset class="wizard-step" data-step="1">
                    <legend class="sr-only">Personal information</legend>
                    <h2 class="step-title">Step 1 &mdash; Personal Information</h2>
                    <div class="row-2">
                        <?php render_input('first_name', 'First name', $values, $errors, ['maxlength' => 50, 'autocomplete' => 'given-name']); ?>
                        <?php render_input('middle_name', 'Middle name', $values, $errors, ['optional' => true, 'maxlength' => 50, 'autocomplete' => 'additional-name']); ?>
                    </div>
                    <div class="row-2">
                        <?php render_input('family_name', 'Family name', $values, $errors, ['maxlength' => 50, 'autocomplete' => 'family-name']); ?>
                        <?php render_input('name_extension', 'Name extension', $values, $errors, ['optional' => true, 'maxlength' => 10, 'placeholder' => 'Jr., Sr., III']); ?>
                    </div>
                    <div class="row-2">
                        <?php render_input('birthdate', 'Birthdate', $values, $errors, ['type' => 'date', 'max' => date('Y-m-d'), 'autocomplete' => 'bday']); ?>
                        <?php render_input('age', 'Age', [], [], ['readonly' => true, 'no_marker' => true, 'placeholder' => 'Calculated']); ?>
                    </div>
                    <div class="row-2">
                        <?php render_select('sex', 'Sex', ['Male' => 'Male', 'Female' => 'Female'], $values, $errors); ?>
                        <?php render_select('civil_status', 'Civil status', ['Single' => 'Single', 'Married' => 'Married', 'Widowed' => 'Widowed', 'Separated' => 'Separated'], $values, $errors); ?>
                    </div>
                    <div class="row-2">
                        <?php render_input('occupation', 'Occupation', $values, $errors, ['maxlength' => 40]); ?>
                        <?php render_input('contact_number', 'Contact number', $values, $errors, ['type' => 'tel', 'maxlength' => 13, 'inputmode' => 'numeric', 'placeholder' => '0917 123 4567', 'autocomplete' => 'tel']); ?>
                    </div>
                </fieldset>

                <fieldset class="wizard-step" data-step="2">
                    <legend class="sr-only">Address</legend>
                    <h2 class="step-title">Step 2 &mdash; Address</h2>
                    <?php render_input('address_street', 'Street', $values, $errors, ['maxlength' => 100, 'autocomplete' => 'address-line1']); ?>
                    <div class="row-2">
                        <?php render_input('address_barangay', 'Barangay', $values, $errors, ['maxlength' => 50]); ?>
                        <?php render_input('address_municipality', 'City or municipality', $values, $errors, ['maxlength' => 50, 'autocomplete' => 'address-level2']); ?>
                    </div>
                    <div class="row-2">
                        <?php render_input('address_province', 'Province', $values, $errors, ['maxlength' => 50, 'autocomplete' => 'address-level1']); ?>
                        <?php render_input('address_country', 'Country', $values, $errors, ['maxlength' => 50, 'autocomplete' => 'country-name']); ?>
                    </div>
                    <div class="row-2">
                        <?php render_input('address_zip', 'ZIP code', $values, $errors, ['maxlength' => 4, 'inputmode' => 'numeric', 'autocomplete' => 'postal-code']); ?>
                    </div>
                </fieldset>

                <fieldset class="wizard-step" data-step="3">
                    <legend class="sr-only">Account &amp; security</legend>
                    <h2 class="step-title">Step 3 &mdash; Account &amp; Security</h2>
                    <h3 class="subhead">Account</h3>
                    <div class="row-2">
                        <?php render_input('email', 'Email', $values, $errors, ['type' => 'email', 'maxlength' => 100, 'autocomplete' => 'email', 'hint' => 'We send your verification code here.']); ?>
                        <?php render_input('username', 'Username', $values, $errors, ['maxlength' => 20, 'autocomplete' => 'username', 'hint' => '6 to 20 characters. Letters are enough; numbers and _ are optional.', 'after' => $username_html]); ?>
                    </div>
                    <div class="row-2">
                        <?php render_input('password', 'Password', $values, $errors, ['type' => 'password', 'maxlength' => 64, 'autocomplete' => 'new-password', 'after' => $strength_html]); ?>
                        <?php render_input('password_confirm', 'Re-enter password', $values, $errors, ['type' => 'password', 'maxlength' => 64, 'autocomplete' => 'new-password']); ?>
                    </div>
                    <h3 class="subhead">Security questions</h3>
                    <p class="field-hint">Choose three different questions. Use letters and spaces only, at least 4 letters. Spell out numbers (for example, Purok Five).</p>
                    <p class="field-error" id="error-questions"><?= e($errors['questions'] ?? '') ?></p>
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                    <div class="question-group">
                        <?php render_select('question_' . $i, 'Question ' . $i, $questions, $values, $errors, ['placeholder' => 'Choose a question']); ?>
                        <?php render_input('answer_' . $i, 'Your answer', $values, $errors, ['maxlength' => 50, 'autocomplete' => 'off']); ?>
                    </div>
                    <?php endfor; ?>
                </fieldset>

                <fieldset class="wizard-step" data-step="4">
                    <legend class="sr-only">Verification</legend>
                    <h2 class="step-title">Step 4 &mdash; Verification</h2>
                    <?php render_input('captcha', 'Type the letters in the image', $values, $errors, ['maxlength' => 5, 'autocomplete' => 'off', 'before' => $captcha_html]); ?>
                    <div class="field">
                        <label class="check">
                            <input type="checkbox" id="privacy_consent" name="privacy_consent" value="1"<?= ($values['privacy_consent'] ?? '') === '1' ? ' checked' : '' ?>>
                            <span>I have read and agree to the <a href="/privacy-notice" id="privacy-open">Privacy Notice</a>. <span class="required" aria-hidden="true">*</span></span>
                        </label>
                        <p class="field-error" id="error-privacy_consent"><?= e($errors['privacy_consent'] ?? '') ?></p>
                    </div>
                </fieldset>
                </div>

                <div class="wizard-actions">
                    <button class="btn btn-outline wizard-back" type="button" id="wizard-back">Back</button>
                    <button class="btn btn-primary wizard-next" type="button" id="wizard-next">Next</button>
                    <button class="btn btn-primary wizard-submit" type="submit" id="register-submit">Create account</button>
                </div>
                <p class="form-switch">Already have an account? <a href="/login">Log In</a></p>
            </form>
        </div>
    </section>
</main>

<div class="modal" id="privacy-modal" role="dialog" aria-modal="true" aria-labelledby="privacy-title" hidden>
    <div class="modal-backdrop" data-close="modal"></div>
    <div class="modal-dialog">
        <div class="modal-header">
            <div class="modal-title-wrap">
                <span class="modal-icon"><?= ui_icon('shield', 22) ?></span>
                <div>
                    <h2 id="privacy-title">Privacy Notice</h2>
                    <p class="modal-subtitle">Data Privacy Act of 2012 (Republic Act No. 10173)</p>
                </div>
            </div>
            <button class="modal-close" type="button" id="privacy-close" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body" id="privacy-body" tabindex="0">
            <?php require ROOT_PATH . '/php/templates/privacy-text.php'; ?>
        </div>
        <div class="modal-footer">
            <p class="modal-hint" id="privacy-hint" aria-live="polite">Scroll to the end of the notice to continue.</p>
            <div class="modal-actions">
                <label class="check" for="privacy-agree">
                    <input type="checkbox" id="privacy-agree" disabled>
                    <span>I have read and agree to the Privacy Notice</span>
                </label>
                <button class="btn btn-primary" type="button" id="privacy-accept" disabled>Accept</button>
            </div>
        </div>
    </div>
</div>
<?php require ROOT_PATH . '/php/templates/footer.php'; ?>
