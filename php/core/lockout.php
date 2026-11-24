<?php
// log-in lockout, IP blocking and the security alert email (VIII.3, SR-5, SR-33 to SR-35)

const LOCKOUT_SECONDS       = [1 => 15, 2 => 30, 3 => 60];  // tier 1, 2, 3
const LOCKOUT_EVERY         = 3;      // a tier starts after every 3 failures
const FORGOT_AFTER_FAILURES = 2;      // "Forgot Password?" shows after this many failures
const IP_BLOCK_FAILURES     = 10;     // failures from one IP...
const IP_BLOCK_WINDOW       = 600;    // ...within 10 minutes...
const IP_BLOCK_SECONDS      = 600;    // ...block that IP for 10 minutes

// a real bcrypt hash that matches nothing. It is checked when the username does not exist,
// so a fake username takes as long as a real one (SR-4)
const LOGIN_DUMMY_HASH = '$2y$10$kP1.1xc0rhOx7X7v38ctbeZa1zF8guIwiIoDCE4VFLaqsZ1en4.PO';

// the lockout is kept by the username as typed, lowercase, so fake names behave like real ones
function login_key(string $username): string
{
    return mb_substr(mb_strtolower(trim($username), 'UTF-8'), 0, 100, 'UTF-8');
}

// seconds left on the lockout of this username, 0 when it is free
function login_lock_seconds(string $key): int
{
    $row = db_one('SELECT locked_until FROM login_attempts WHERE username_key = ?', [$key]);
    if ($row === null || $row['locked_until'] === null) {
        return 0;
    }
    return max(0, strtotime($row['locked_until']) - time());
}

function login_failed_count(string $key): int
{
    $row = db_one('SELECT failed_count FROM login_attempts WHERE username_key = ?', [$key]);
    return $row === null ? 0 : (int) $row['failed_count'];
}

// counts one failed log-in and starts a lockout when the count reaches 3, 6 or 9.
// From the 9th failure on, every failure locks for 60 seconds.
// returns: count, tier (0 = no lockout this time), wait (seconds), new_tier (true at 3, 6 and 9 only)
function login_add_failure(string $key): array
{
    db_query(
        'INSERT INTO login_attempts (username_key, failed_count) VALUES (?, 1)
         ON DUPLICATE KEY UPDATE failed_count = failed_count + 1',
        [$key]
    );
    $count = login_failed_count($key);

    $tier = 0;
    if ($count >= LOCKOUT_EVERY * 3) {
        $tier = 3;
    } elseif ($count % LOCKOUT_EVERY === 0) {
        $tier = intdiv($count, LOCKOUT_EVERY);
    }

    $wait = $tier > 0 ? LOCKOUT_SECONDS[$tier] : 0;
    if ($wait > 0) {
        db_query(
            'UPDATE login_attempts SET locked_until = ? WHERE username_key = ?',
            [date('Y-m-d H:i:s', time() + $wait), $key]
        );
    }

    return [
        'count'    => $count,
        'tier'     => $tier,
        'wait'     => $wait,
        'new_tier' => in_array($count, [3, 6, 9], true),
    ];
}

// after a correct log-in (or a finished password reset) the count starts again
function login_clear_failures(string $key): void
{
    db_query('DELETE FROM login_attempts WHERE username_key = ?', [$key]);
}

// seconds left on the block of this IP, 0 when it is free
function ip_block_seconds(string $ip): int
{
    $row = db_one(
        'SELECT MAX(blocked_until) AS last_block FROM ip_blocks WHERE ip_address = ? AND blocked_until > ?',
        [$ip, date('Y-m-d H:i:s')]
    );
    if ($row === null || $row['last_block'] === null) {
        return 0;
    }
    return max(0, strtotime($row['last_block']) - time());
}

// SR-5: 10 failed log-ins from one IP in 10 minutes, on any accounts, block it for 10 minutes.
// returns true when the IP was blocked just now
function ip_check_and_block(string $ip): bool
{
    $since = date('Y-m-d H:i:s', time() - IP_BLOCK_WINDOW);
    $row = db_one(
        "SELECT COUNT(*) AS n FROM activity_log
         WHERE event_type = 'LOGIN_FAILED' AND ip_address = ? AND created_at >= ?",
        [$ip, $since]
    );
    $failures = (int) $row['n'];

    if ($failures < IP_BLOCK_FAILURES || ip_block_seconds($ip) > 0) {
        return false;
    }

    db_query(
        'INSERT INTO ip_blocks (ip_address, blocked_until) VALUES (?, ?)',
        [$ip, date('Y-m-d H:i:s', time() + IP_BLOCK_SECONDS)]
    );
    log_event('IP_BLOCKED', null, null, 'failed log-ins in 10 minutes: ' . $failures);
    return true;
}

// seconds as 45s or 2m 05s, the same format js/login.js uses for the countdown
function format_wait(int $seconds): string
{
    if ($seconds < 60) {
        return $seconds . 's';
    }
    return intdiv($seconds, 60) . 'm ' . str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT) . 's';
}

// the link in the alert email comes from config, not from the Host header, which anyone can fake
function app_url(): string
{
    return rtrim((string) config('app_url', 'http://elecvote.local'), '/');
}

// SR-33, SR-34: tell the owner about the failed attempts. The email never holds a password
function send_lockout_alert(array $user, int $count, int $wait): bool
{
    $body = "ElecVote security alert\n\n"
        . 'There were ' . $count . " failed log-in attempts on your account.\n"
        . 'Log-in is paused for ' . $wait . " seconds.\n\n"
        . 'Date and time: ' . date('F j, Y, g:i A') . " (Philippine time)\n"
        . 'IP address: ' . client_ip() . "\n"
        . 'Browser: ' . client_browser() . "\n\n"
        . "If this was not you, reset your password now:\n"
        . app_url() . "/forgot-password\n";

    $sent = send_mail($user['email'], 'ElecVote security alert: failed log-in attempts', $body);
    log_event('ALERT_EMAIL_SENT', null, $user['id_number'], 'lockout alert, failed attempts: ' . $count . ($sent ? '' : ' (email failed)'));
    return $sent;
}

// one alert per tier, only for a real account. A fake username waits a little instead, so the
// response time does not show which usernames exist (SR-35)
function login_alert_owner(?array $user, int $count, int $wait): void
{
    if ($user !== null && (int) $user['email_verified'] === 1) {
        send_lockout_alert($user, $count, $wait);
        return;
    }
    usleep(random_int(800000, 2000000));
}

// counts a failed log-in (a wrong password, or a wrong security answer in Forgot Password),
// starts a lockout when it is due, and checks the IP block.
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
