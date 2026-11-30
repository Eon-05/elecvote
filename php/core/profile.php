<?php
// profile and logged-in password change, shared by the three Settings pages (FR-21, FR-22)
// a Settings page calls profile_handle_post() first, then includes templates/settings-cards.php

require_once ROOT_PATH . '/php/core/password.php';
require_once ROOT_PATH . '/php/core/upload.php';

// the user's own details. password_hash is only for the password check, it is never printed
function profile_load(string $id_number): ?array
{
    return db_one(
        'SELECT id_number, first_name, middle_name, family_name, name_extension, email, username, password_hash, contact_number_enc, photo
         FROM users WHERE id_number = ?',
        [$id_number]
    );
}

function profile_full_name(array $row): string
{
    $parts = array_filter([$row['first_name'], $row['middle_name'], $row['family_name'], $row['name_extension']], static fn($v) => $v !== null && $v !== '');
    return implode(' ', $parts);
}

// the decrypted Contact Number, shown only to its owner (SR-13). Empty when there is none
function profile_contact(array $row): string
{
    try {
        $plain = decrypt_text($row['contact_number_enc']);
    } catch (Throwable $e) {
        log_error('Contact number could not be decrypted: ' . $e->getMessage());
        return '';
    }
    if ($plain === null || !preg_match('/^\d{11}$/', $plain)) {
        return (string) $plain;
    }
    return substr($plain, 0, 4) . ' ' . substr($plain, 4, 3) . ' ' . substr($plain, 7);
}

// saves a new profile photo. The old file is removed after the database is updated. Returns an error message or null
function profile_photo_save(string $id_number, array $file): ?string
{
    $up = upload_save($file, 'photos', 'image', 'Photo');
    if ($up['error'] !== null) {
        return $up['error'];
    }
    $old = db_one('SELECT photo FROM users WHERE id_number = ?', [$id_number]);
    try {
        db_query('UPDATE users SET photo = ? WHERE id_number = ?', [$up['path'], $id_number]);
    } catch (Throwable $e) {
        upload_delete($up['path']);
        log_error('Saving a profile photo failed: ' . $e->getMessage());
        return 'The photo could not be saved. Please try again.';
    }
    upload_delete($old['photo'] ?? null);
    return null;
}

// FR-22: current password, then the same rules as a reset. Returns errors keyed current_password, password, password2
// an empty list means the password was changed, the history updated, and the email sent
function profile_password_change(array $row, string $current, string $new, string $again): array
{
    $errors = [];
    if ($current === '') {
        $errors['current_password'] = 'Enter your current password.';
    } elseif (!password_verify($current, $row['password_hash'])) {
        $errors['current_password'] = 'Your current password is not correct.';
    }
    $errors += password_check_new($new, $again, $row['username'], $row['id_number']);
    if ($errors !== []) {
        return $errors;
    }

    password_save($row['id_number'], $new);
    login_clear_failures(login_key($row['username']));
    log_event('PASSWORD_CHANGED', $row['username'], $row['id_number'], 'password change');
    send_password_changed_alert(['id_number' => $row['id_number'], 'email' => $row['email']]);
    return [];
}

// handles the two Settings forms (action upload_photo and change_password). Success redirects back to the page
// returns ['photo_error' => text, 'pw_errors' => list] for a page that must show the form again
function profile_handle_post(array $user): array
{
    $state = ['photo_error' => '', 'pw_errors' => []];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return $state;
    }
    $action = post_text('action');

    if ($action === 'upload_photo') {
        $file = $_FILES['photo'] ?? null;
        if (!is_array($file) || !upload_was_sent($file)) {
            $state['photo_error'] = 'Choose a photo first.';
        } else {
            $problem = profile_photo_save($user['id_number'], $file);
            if ($problem === null) {
                flash_set('success', 'Photo saved.');
                redirect(request_path());
            }
            $state['photo_error'] = $problem;
        }
    } elseif ($action === 'change_password') {
        $row = profile_load($user['id_number']);
        if ($row !== null) {
            $errors = profile_password_change($row, post_raw('current_password'), post_raw('password'), post_raw('password2'));
            if ($errors === []) {
                flash_set('success', 'Your password was changed.');
                redirect(request_path());
            }
            $state['pw_errors'] = $errors;
        }
    }
    return $state;
}
