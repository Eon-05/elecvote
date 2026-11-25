<?php
// session handling: safe cookie settings, idle timeout, who is logged in

// 15 minutes (VIII.3)
const SESSION_IDLE_SECONDS = 900;

function is_https(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_name('elecvote_sid');
    // Lax, not Strict, so a link from an email still keeps the user logged in
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // idle too long: log the user out
    if (isset($_SESSION['user_id'], $_SESSION['last_activity'])
        && time() - $_SESSION['last_activity'] >= SESSION_IDLE_SECONDS) {
        end_session();
        flash_set('error', 'You were logged out after 15 minutes of no activity. Please log in again.');
    }

    // account was deactivated or removed while the user was logged in (BR-19)
    if (!empty($_SESSION['user_id']) && current_user() === null) {
        end_session();
        flash_set('error', 'Your account is not active. Please contact the Super Admin.');
    }
}

// called after a correct log-in OTP
function start_user_session(string $id_number): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id_number;
    $_SESSION['last_activity'] = time();
    csrf_reset();
    current_user(true);
}

// destroy everything, then open a clean session so flash messages and the CSRF token still work
function end_session(): void
{
    $_SESSION = [];
    session_destroy();
    session_start();
    session_regenerate_id(true);
    current_user(true);
}

function touch_session_activity(): void
{
    if (!empty($_SESSION['user_id'])) {
        $_SESSION['last_activity'] = time();
    }
}

// the logged-in user, read from the database so role and status are always current
function current_user(bool $refresh = false): ?array
{
    static $user = false;

    if ($refresh) {
        $user = false;
    }

    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $row = db_one(
                'SELECT id_number, first_name, family_name, role, status, photo
                 FROM users WHERE id_number = ? AND email_verified = 1',
                [$_SESSION['user_id']]
            );
            if ($row !== null && $row['status'] === 'active') {
                $user = $row;
            }
        }
    }

    return $user;
}

function home_path_for_role(string $role): string
{
    $paths = [
        'super_admin' => '/super-admin/dashboard',
        'admin'       => '/admin/dashboard',
        'voter'       => '/voter/home',
    ];
    return $paths[$role] ?? '/';
}

// where the Home link goes. Error pages call this too, so a database problem must not break it
function current_home_path(): string
{
    try {
        $user = current_user();
    } catch (Throwable $e) {
        $user = null;
    }
    return $user === null ? '/' : home_path_for_role($user['role']);
}

// one-time messages, shown on the next page
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_get(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}
