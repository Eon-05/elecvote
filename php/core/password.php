<?php
// shared password code: rules, history, saving, the reset flow state and the "password changed" email
// used by Forgot Password now, and by the logged-in password change later (FR-11, FR-12, FR-22, SR-7, SR-33)

require_once ROOT_PATH . '/php/core/lockout.php';

const PASSWORD_HISTORY_KEEP = 3;     // the last 3 passwords cannot be used again
const RESET_FLOW_SECONDS    = 900;   // a reset must be finished within 15 minutes

// reset flow state. It lives in the session, so the later pages cannot be opened by URL (FR-11)
// stage: questions -> otp -> change

function reset_state(): ?array
{
    $state = $_SESSION['reset'] ?? null;
    if (!is_array($state)) {
        return null;
    }
    if (time() - (int) ($state['started'] ?? 0) > RESET_FLOW_SECONDS) {
        reset_clear();
        return null;
    }
    return $state;
}

function reset_save(array $state): void
{
    $_SESSION['reset'] = $state;
}

function reset_clear(): void
{
    unset($_SESSION['reset'], $_SESSION['reset_otp_resent']);
}

// "Use a different username" button, on every page of the flow after step 1
function render_reset_restart_form(): void
{
    echo '<form class="restart-form" method="post" action="/forgot-password">' . csrf_field()
        . '<input type="hidden" name="action" value="restart">'
        . '<button class="link-button" type="submit">Use a different username</button></form>';
}

// security questions

// a username that does not exist still gets 3 questions. They come from the name itself, so the
// same fake name always gets the same ones, and the secret key keeps them from being guessed (FR-13)
function reset_fake_questions(string $key): array
{
    $secret = (string) config('encryption_key', '');
    $scores = [];
    foreach (array_keys(security_questions()) as $no) {
        $scores[$no] = hash_hmac('sha256', $key . '|' . $no, $secret);
    }
    asort($scores);
    $picked = array_slice(array_keys($scores), 0, 3);
    sort($picked);
    return $picked;
}

// the question numbers and answer hashes a real user picked
function reset_answer_rows(string $id_number): array
{
    return db_query(
        'SELECT question_no, answer_hash FROM user_answers WHERE id_number = ? ORDER BY question_no',
        [$id_number]
    )->fetchAll(PDO::FETCH_ASSOC);
}

// true only when all three answers are right. All three are always checked, and a missing user
// is checked against a dummy hash, so the time does not show if the username exists (SR-4)
function reset_answers_ok(?array $user, array $questions, array $answers): bool
{
    $hashes = [];
    if ($user !== null) {
        foreach (reset_answer_rows($user['id_number']) as $row) {
            $hashes[(int) $row['question_no']] = $row['answer_hash'];
        }
    }

    $ok = $user !== null;
    foreach ($questions as $i => $no) {
        $hash = $hashes[$no] ?? LOGIN_DUMMY_HASH;
        if (!password_verify(normalize_answer((string) ($answers[$i] ?? '')), $hash)) {
            $ok = false;
        }
    }
    return $ok;
}

// password rules

// true when the password matches the current one or one of the last 3 (SR-7)
function password_was_used(string $id_number, string $password): bool
{
    $hashes = db_query(
        'SELECT password_hash FROM password_history WHERE id_number = ? ORDER BY id DESC LIMIT ' . PASSWORD_HISTORY_KEEP,
        [$id_number]
    )->fetchAll(PDO::FETCH_COLUMN);

    $current = db_one('SELECT password_hash FROM users WHERE id_number = ?', [$id_number]);
    if ($current !== null) {
        $hashes[] = $current['password_hash'];
    }

    foreach ($hashes as $hash) {
        if (password_verify($password, $hash)) {
            return true;
        }
    }
    return false;
}

// errors for a new password and its re-entry, keyed by field (password, password2)
function password_check_new(string $new, string $again, string $username, string $id_number): array
{
    $errors = [];

    $problem = validate_password($new, $username);
    if ($problem !== null) {
        $errors['password'] = $problem;
    }

    if ($again === '') {
        $errors['password2'] = 'Re-enter your new password.';
    } elseif ($new !== $again) {
        $errors['password2'] = 'The two passwords do not match.';
    }

    if (!isset($errors['password']) && password_was_used($id_number, $new)) {
        $errors['password'] = 'You cannot reuse one of your last 3 passwords. Choose a new one.';
    }
    return $errors;
}

// save the new hash, add it to the history, and keep only the last 3. One transaction, so the history never misses a password
function password_save(string $id_number, string $password): void
{
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $pdo = db();

    $pdo->beginTransaction();
    try {
        db_query('UPDATE users SET password_hash = ? WHERE id_number = ?', [$hash, $id_number]);
        db_query('INSERT INTO password_history (id_number, password_hash) VALUES (?, ?)', [$id_number, $hash]);
        // the extra select is needed because MySQL does not allow LIMIT directly inside IN
        db_query(
            'DELETE FROM password_history WHERE id_number = ? AND id NOT IN (
                SELECT id FROM (
                    SELECT id FROM password_history WHERE id_number = ? ORDER BY id DESC LIMIT ' . PASSWORD_HISTORY_KEEP . '
                ) AS newest)',
            [$id_number, $id_number]
        );
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

// SR-33, SR-34: tell the owner the password changed. The email never holds a password
function send_password_changed_alert(array $user): bool
{
    $body = "ElecVote security alert\n\n"
        . "Your password was changed.\n\n"
        . 'Date and time: ' . date('F j, Y, g:i A') . " (Philippine time)\n"
        . 'IP address: ' . client_ip() . "\n"
        . 'Browser: ' . client_browser() . "\n\n"
        . "If this was not you, reset your password now:\n"
        . app_url() . "/forgot-password\n";

    $sent = send_mail($user['email'], 'ElecVote security alert: your password was changed', $body);
    log_event('ALERT_EMAIL_SENT', null, $user['id_number'], 'password changed' . ($sent ? '' : ' (email failed)'));
    return $sent;
}
