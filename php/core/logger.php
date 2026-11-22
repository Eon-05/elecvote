<?php
// logging: the activity log (database) and the error log (file)

// events allowed in the activity log (SR-32)
const LOG_EVENTS = [
    'REGISTERED', 'ACCOUNT_VERIFIED', 'LOGIN_SUCCESS', 'LOGIN_FAILED',
    'OTP_SENT', 'OTP_FAILED', 'LOCKOUT_TIER_1', 'LOCKOUT_TIER_2', 'LOCKOUT_TIER_3',
    'IP_BLOCKED', 'ALERT_EMAIL_SENT', 'RESET_REQUESTED', 'PASSWORD_CHANGED',
    'CAPTCHA_FAILED', 'CSRF_REJECTED', 'ADMIN_VIEWED_DASHBOARD', 'ADMIN_ACCESS_DENIED',
    'LOGOUT', 'ACCOUNT_STATUS_CHANGED', 'ORG_STATUS_CHANGED', 'ADMIN_ASSIGNED',
    'ADMIN_REMOVED', 'ELECTION_STARTED', 'ELECTION_CLOSED', 'ELECTION_DELETED',
    'ELECTION_PUBLISHED', 'VOTE_CAST',
];

// REMOTE_ADDR only, because headers like X-Forwarded-For can be faked
function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'cli';
}

function client_browser(): string
{
    return $_SERVER['HTTP_USER_AGENT'] ?? 'cli';
}

// cut text to fit its column
function limit_text(?string $text, int $max): ?string
{
    if ($text === null) {
        return null;
    }
    return mb_substr($text, 0, $max, 'UTF-8');
}

// add one row to activity_log. It only inserts, never updates or deletes (SR-21)
function log_event(string $event_type, ?string $username_typed = null, ?string $user_id = null, ?string $details = null): bool
{
    if (!in_array($event_type, LOG_EVENTS, true)) {
        log_error('Unknown event type: ' . $event_type);
        return false;
    }

    try {
        db_query(
            'INSERT INTO activity_log (event_type, username_typed, user_id, ip_address, user_agent, details)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $event_type,
                limit_text($username_typed, 100),
                $user_id,
                client_ip(),
                limit_text(client_browser(), 255),
                limit_text($details, 500),
            ]
        );
        return true;
    } catch (Throwable $e) {
        // a logging problem must not break the page
        log_error('Could not write to activity_log: ' . $e->getMessage());
        return false;
    }
}

// write a line to logs/error.log (outside the web root)
function log_error(string $message): void
{
    $folder = ROOT_PATH . '/logs';
    if (!is_dir($folder)) {
        @mkdir($folder, 0775, true);
    }
    $where = $_SERVER['REQUEST_URI'] ?? 'cli';
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . ' (' . $where . ')' . PHP_EOL;
    @error_log($line, 3, $folder . '/error.log');
}

// users never see PHP or SQL errors, they only go to the log (SR-10)
function register_error_handlers(): void
{
    error_reporting(E_ALL);
    ini_set('display_errors', '0');

    set_error_handler(function (int $number, string $text, string $file, int $line): bool {
        if (!(error_reporting() & $number)) {
            return false;
        }
        log_error('PHP error ' . $number . ': ' . $text . ' in ' . $file . ':' . $line);
        return true;
    });

    set_exception_handler(function (Throwable $e): void {
        log_error('Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        if (PHP_SAPI === 'cli') {
            echo 'Something went wrong. Check logs/error.log' . PHP_EOL;
            exit(1);
        }
        show_error_page(500, 'Something went wrong', 'The server had a problem. Please try again in a moment.');
    });

    // fatal errors skip the exception handler, so catch them here
    register_shutdown_function(function (): void {
        $last = error_get_last();
        $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
        if ($last !== null && in_array($last['type'], $fatal, true)) {
            log_error('Fatal error: ' . $last['message'] . ' in ' . $last['file'] . ':' . $last['line']);
            if (PHP_SAPI !== 'cli') {
                show_error_page(500, 'Something went wrong', 'The server had a problem. Please try again in a moment.');
            }
        }
    });
}
