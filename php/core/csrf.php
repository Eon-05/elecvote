<?php
// CSRF token: one secret per session, checked on every POST

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// new token, used after log-in
function csrf_reset(): void
{
    unset($_SESSION['csrf_token']);
}

// hidden input for forms
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_is_valid($sent): bool
{
    $real = $_SESSION['csrf_token'] ?? '';
    return $real !== '' && is_string($sent) && hash_equals($real, $sent);
}

// stops the request when the token is missing or wrong (SR-3).
// The token comes from the form, or from a header for fetch() calls.
function csrf_require(): void
{
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if (!csrf_is_valid($sent)) {
        log_event('CSRF_REJECTED', null, $_SESSION['user_id'] ?? null, 'path: ' . request_path());
        show_error_page(403, 'Request rejected', 'Your session expired or the form was not valid. Go back, refresh the page, and try again.');
    }
}
