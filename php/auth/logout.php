<?php
// logout: destroys the session (SR-6). Only a POST with a valid CSRF token gets here to act

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect(current_home_path());
}

$user = current_user();
log_event('LOGOUT', null, $user['id_number'] ?? null, null);

// end_session opens a clean session, so the message below still shows
end_session();
flash_set('success', 'You have been logged out.');
redirect('/login');
