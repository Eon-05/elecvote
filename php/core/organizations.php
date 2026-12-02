<?php
// organization and Admin helpers shared by the Super Admin pages (FR-14, FR-15, BR-2, BR-18)
// needs database.php and logger.php loaded first (index.php does that)

function org_find(int $id): ?array
{
    return db_one('SELECT id, name, description, logo, status FROM organizations WHERE id = ?', [$id]);
}

// "ON" style letters for a logo that has no image
function org_initials(string $name): string
{
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $letters = '';
    foreach (array_slice($words, 0, 2) as $word) {
        $letters .= mb_substr($word, 0, 1, 'UTF-8');
    }
    return mb_strtoupper($letters, 'UTF-8');
}

// returns errors keyed by field name. $except_id is the organization being edited (0 for a new one)
function org_validate(string $name, string $description, int $except_id = 0): array
{
    $errors = [];
    $length = mb_strlen($name, 'UTF-8');

    if ($name === '') {
        $errors['name'] = 'Organization name is required.';
    } elseif ($length < 2 || $length > 100) {
        $errors['name'] = 'Organization name must be 2 to 100 characters.';
    } elseif (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} .,\'&()\/-]*$/u', $name)) {
        $errors['name'] = 'Organization name must start with a letter or number and can only have letters, numbers, spaces, and . , \' & ( ) / -';
    } elseif (!preg_match('/\p{L}/u', $name)) {
        $errors['name'] = 'Organization name must have at least one letter.';
    } elseif (db_one('SELECT id FROM organizations WHERE name = ? AND id <> ?', [$name, $except_id]) !== null) {
        $errors['name'] = 'An organization with this name already exists.';
    }

    if (mb_strlen($description, 'UTF-8') > 1000) {
        $errors['description'] = 'Description can have at most 1000 characters.';
    }
    return $errors;
}

// Activate or deactivate. Only the status changes, nothing is deleted (BR-18). Returns the new status
function org_set_status(string $actor, array $org): string
{
    $new = $org['status'] === 'active' ? 'inactive' : 'active';
    db_query('UPDATE organizations SET status = ? WHERE id = ?', [$new, $org['id']]);
    log_event('ORG_STATUS_CHANGED', null, $actor, 'organization: ' . $org['id'] . ' now ' . $new);
    return $new;
}

// Assign a verified, active user as Admin of an organization (BR-2). Returns an error message, or null when done
function org_admin_assign(string $actor, int $org_id, string $user_id): ?string
{
    if (org_find($org_id) === null) {
        return 'Organization not found.';
    }
    $user = db_one('SELECT id_number, role, status, email_verified FROM users WHERE id_number = ?', [$user_id]);
    if ($user === null || (int) $user['email_verified'] !== 1 || $user['role'] === 'super_admin') {
        return 'That ID Number is not a verified user.';
    }
    if ($user['status'] !== 'active') {
        return 'That account is not active.';
    }
    if (db_one('SELECT id FROM organization_admins WHERE organization_id = ? AND user_id = ?', [$org_id, $user_id]) !== null) {
        return 'That user is already an Admin of this organization.';
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        db_query('INSERT INTO organization_admins (organization_id, user_id) VALUES (?, ?)', [$org_id, $user_id]);
        // a voter becomes an Admin. An Admin of another organization stays an Admin
        db_query("UPDATE users SET role = 'admin' WHERE id_number = ? AND role = 'voter'", [$user_id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        log_error('Admin assign failed: ' . $e->getMessage());
        return 'The Admin could not be assigned. Please try again.';
    }
    log_event('ADMIN_ASSIGNED', null, $actor, 'user: ' . $user_id . ', organization: ' . $org_id);
    return null;
}

// Remove an Admin from one organization. With no organization left the user becomes a Voter again (BR-2)
function org_admin_remove(string $actor, int $org_id, string $user_id): ?string
{
    if (db_one('SELECT id FROM organization_admins WHERE organization_id = ? AND user_id = ?', [$org_id, $user_id]) === null) {
        return 'That user is not an Admin of this organization.';
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        db_query('DELETE FROM organization_admins WHERE organization_id = ? AND user_id = ?', [$org_id, $user_id]);
        $left = db_one('SELECT COUNT(*) AS total FROM organization_admins WHERE user_id = ?', [$user_id]);
        if ((int) $left['total'] === 0) {
            db_query("UPDATE users SET role = 'voter' WHERE id_number = ? AND role = 'admin'", [$user_id]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        log_error('Admin remove failed: ' . $e->getMessage());
        return 'The Admin could not be removed. Please try again.';
    }
    log_event('ADMIN_REMOVED', null, $actor, 'user: ' . $user_id . ', organization: ' . $org_id);
    return null;
}

// round picture for the Super Admin lists: the photo when there is one, else a person icon
function person_avatar(?string $id_number, ?string $photo): string
{
    if ($photo !== null && $photo !== '' && $id_number !== null) {
        return '<span class="person-avatar"><img src="/api/file?type=photo&amp;id=' . e($id_number) . '&amp;v=' . e(substr(md5($photo), 0, 8)) . '" alt="" loading="lazy"></span>';
    }
    return '<span class="person-avatar"><svg class="icon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4" fill="currentColor" stroke="none"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7z" fill="currentColor" stroke="none"/></svg></span>';
}
