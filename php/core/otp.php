<?php
// one-time codes for register, login and reset (VIII.4)

const OTP_LIFETIME_SECONDS = 300;   // 5 minutes
const OTP_MAX_ATTEMPTS     = 3;
const OTP_RESEND_COOLDOWN  = 60;    // seconds between two codes
const OTP_RESEND_MAX       = 3;     // resends allowed in one window
const OTP_RESEND_WINDOW    = 900;   // 15 minutes

const OTP_PURPOSES = [
    'register' => 'verify your new ElecVote account',
    'login'    => 'log in to ElecVote',
    'reset'    => 'reset your ElecVote password',
];

// make a new code. The old active code is cancelled (SR-28). Only the hash is stored (SR-25)
function otp_create(string $id_number, string $purpose): string
{
    db_query(
        "UPDATE otps SET status = 'cancelled' WHERE id_number = ? AND purpose = ? AND status = 'active'",
        [$id_number, $purpose]
    );

    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    db_query(
        'INSERT INTO otps (id_number, purpose, otp_hash, expires_at, created_at) VALUES (?, ?, ?, ?, ?)',
        [
            $id_number,
            $purpose,
            password_hash($code, PASSWORD_BCRYPT, ['cost' => 10]),
            date('Y-m-d H:i:s', time() + OTP_LIFETIME_SECONDS),
            date('Y-m-d H:i:s'),
        ]
    );
    return $code;
}

// make a code and email it. $user needs id_number and email. Returns false if the email failed
function otp_send(array $user, string $purpose): bool
{
    $code = otp_create($user['id_number'], $purpose);
    $expires = date('g:i A', time() + OTP_LIFETIME_SECONDS);

    // SR-31: system, purpose, code and expiry. No password and no link
    $body = "ElecVote\n\n"
        . 'Use this code to ' . OTP_PURPOSES[$purpose] . ":\n\n"
        . '    ' . $code . "\n\n"
        . 'The code expires at ' . $expires . " (Philippine time), 5 minutes after it was sent.\n\n"
        . "If you did not request this code, ignore this email and consider changing your password.\n";

    $sent = send_mail($user['email'], 'ElecVote code to ' . OTP_PURPOSES[$purpose], $body);
    log_event('OTP_SENT', null, $user['id_number'], 'purpose: ' . $purpose . ($sent ? '' : ' (email failed)'));
    return $sent;
}

// check a code. result is: ok, wrong, cancelled (3 wrong entries), expired, or none
function otp_verify(string $id_number, string $purpose, string $code): array
{
    $row = db_one(
        "SELECT id, otp_hash, expires_at, attempts FROM otps
         WHERE id_number = ? AND purpose = ? AND status = 'active'
         ORDER BY id DESC LIMIT 1",
        [$id_number, $purpose]
    );
    if ($row === null) {
        return ['result' => 'none', 'attempts_left' => 0];
    }

    if (strtotime($row['expires_at']) < time()) {
        db_query("UPDATE otps SET status = 'cancelled' WHERE id = ?", [$row['id']]);
        return ['result' => 'expired', 'attempts_left' => 0];
    }

    // count the try first, so parallel requests cannot get more than 3 guesses
    $counted = db_query(
        "UPDATE otps SET attempts = attempts + 1 WHERE id = ? AND status = 'active' AND attempts < ?",
        [$row['id'], OTP_MAX_ATTEMPTS]
    );
    if ($counted->rowCount() === 0) {
        return ['result' => 'none', 'attempts_left' => 0];
    }

    if (password_verify($code, $row['otp_hash'])) {
        // used once only (SR-28)
        $used = db_query("UPDATE otps SET status = 'used' WHERE id = ? AND status = 'active'", [$row['id']]);
        if ($used->rowCount() === 1) {
            return ['result' => 'ok', 'attempts_left' => 0];
        }
        return ['result' => 'none', 'attempts_left' => 0];
    }

    log_event('OTP_FAILED', null, $id_number, 'purpose: ' . $purpose);

    $attempts = (int) $row['attempts'] + 1;
    if ($attempts >= OTP_MAX_ATTEMPTS) {
        // three wrong entries cancel the code, even the right one fails after that (SR-27)
        db_query("UPDATE otps SET status = 'cancelled' WHERE id = ?", [$row['id']]);
        return ['result' => 'cancelled', 'attempts_left' => 0];
    }
    return ['result' => 'wrong', 'attempts_left' => OTP_MAX_ATTEMPTS - $attempts];
}

// can another code be sent? wait is the seconds left of the 60-second cooldown (SR-29)
function otp_resend_status(string $id_number, string $purpose): array
{
    $since = date('Y-m-d H:i:s', time() - OTP_RESEND_WINDOW);
    $count = (int) db_one(
        'SELECT COUNT(*) AS n FROM otps WHERE id_number = ? AND purpose = ? AND created_at >= ?',
        [$id_number, $purpose, $since]
    )['n'];

    $last = db_one(
        'SELECT created_at FROM otps WHERE id_number = ? AND purpose = ? ORDER BY id DESC LIMIT 1',
        [$id_number, $purpose]
    );
    $wait = 0;
    if ($last !== null) {
        $wait = max(0, OTP_RESEND_COOLDOWN - (time() - strtotime($last['created_at'])));
    }

    // the first code is not a resend, so 1 + 3 codes fit in the window
    return ['wait' => $wait, 'limit_reached' => $count >= 1 + OTP_RESEND_MAX];
}

// j***@example.com
function mask_email(string $email): string
{
    $parts = explode('@', $email, 2);
    if (count($parts) < 2) {
        return $email;
    }
    $name = $parts[0];
    return mb_substr($name, 0, 1, 'UTF-8') . str_repeat('*', max(2, mb_strlen($name, 'UTF-8') - 1)) . '@' . $parts[1];
}
