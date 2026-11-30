<?php
// elections: reading, checking, saving, and the status changes (FR-23, FR-26, FR-27, BR-8 to BR-10)
// every function takes the organization id from admin_context(), never from the request

require_once __DIR__ . '/upload.php';

const ELECTION_STATUSES = ['draft' => 'Draft', 'open' => 'Open', 'closed' => 'Closed'];

function election_badge(string $status): string
{
    return ['draft' => 'badge-yellow', 'open' => 'badge-green', 'closed' => 'badge-red'][$status] ?? 'badge-gray';
}

// one election of this organization, or null
function election_find(int $org_id, int $id): ?array
{
    return db_one(
        'SELECT id, organization_id, name, description, start_at, end_at, status, results_published, limit_field_id, limit_value
         FROM elections WHERE id = ? AND organization_id = ?',
        [$id, $org_id]
    );
}

// "2026-12-01T08:00" (browser) or "2026-12-01 08:00" as a real date and time, else null
function election_parse_time(string $text): ?DateTime
{
    $text = trim($text);
    foreach (['Y-m-d\TH:i', 'Y-m-d H:i'] as $format) {
        $time = DateTime::createFromFormat('!' . $format, $text);
        $problems = DateTime::getLastErrors();
        $clean = $problems === false || ($problems['warning_count'] === 0 && $problems['error_count'] === 0);
        if ($time !== false && $clean) {
            return $time;
        }
    }
    return null;
}

// $in: name, description, start_at, end_at, limit_field_id, limit_value (all strings). $fields: org_fields_list()
// returns [errors keyed by field name, clean values to save]
function election_validate(array $in, array $fields): array
{
    $errors = [];

    if ($in['name'] === '') {
        $errors['name'] = 'Election name is required.';
    } elseif (mb_strlen($in['name']) < 2 || mb_strlen($in['name']) > 150) {
        $errors['name'] = 'Election name must be 2 to 150 characters.';
    } elseif (!preg_match('/\p{L}/u', $in['name'])) {
        $errors['name'] = 'Election name must have at least one letter.';
    }
    if (mb_strlen($in['description']) > 1000) {
        $errors['description'] = 'Description can have at most 1000 characters.';
    }

    $times = [];
    foreach (['start_at' => 'Start', 'end_at' => 'End'] as $key => $label) {
        if ($in[$key] === '') {
            $errors[$key] = $label . ' date and time is required.';
        } else {
            $time = election_parse_time($in[$key]);
            if ($time === null) {
                $errors[$key] = $label . ' date and time must be a real date and time, like 2026-12-01 08:00.';
            } else {
                $times[$key] = $time;
            }
        }
    }
    if (isset($times['start_at'], $times['end_at']) && $times['end_at'] <= $times['start_at']) {
        $errors['end_at'] = 'End date and time must be after the start.';
    }

    // the limit is optional. Only a field of this organization and one of its values are allowed (FR-25)
    $limit_field = null;
    $limit_value = null;
    $field_id = ctype_digit($in['limit_field_id']) ? (int) $in['limit_field_id'] : 0;
    if ($field_id > 0) {
        $found = null;
        foreach ($fields as $field) {
            if ((int) $field['id'] === $field_id) {
                $found = $field;
            }
        }
        if ($found === null) {
            $errors['limit_field_id'] = 'Choose a Member Field from the list.';
        } elseif ($in['limit_value'] === '') {
            $errors['limit_value'] = 'Choose a value for ' . $found['field_name'] . '.';
        } elseif (!in_array($in['limit_value'], $found['values'], true)) {
            $errors['limit_value'] = 'Choose a value for ' . $found['field_name'] . ' from the list.';
        } else {
            $limit_field = $field_id;
            $limit_value = $in['limit_value'];
        }
    }

    return [$errors, [
        'name'           => $in['name'],
        'description'    => $in['description'] === '' ? null : $in['description'],
        'start_at'       => isset($times['start_at']) ? $times['start_at']->format('Y-m-d H:i:s') : null,
        'end_at'         => isset($times['end_at']) ? $times['end_at']->format('Y-m-d H:i:s') : null,
        'limit_field_id' => $limit_field,
        'limit_value'    => $limit_value,
    ]];
}

// creates a draft ($id is 0) or updates one. Returns an error message or null. $new_id gets the id of a new draft
function election_save(int $org_id, string $actor, int $id, array $clean, ?int &$new_id = null): ?string
{
    try {
        if ($id === 0) {
            db_query(
                'INSERT INTO elections (organization_id, name, description, start_at, end_at, limit_field_id, limit_value, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$org_id, $clean['name'], $clean['description'], $clean['start_at'], $clean['end_at'], $clean['limit_field_id'], $clean['limit_value'], $actor]
            );
            $new_id = (int) db()->lastInsertId();
            return null;
        }
        // rowCount is not used here, MySQL reports 0 when nothing changed
        db_query(
            "UPDATE elections SET name = ?, description = ?, start_at = ?, end_at = ?, limit_field_id = ?, limit_value = ?
             WHERE id = ? AND organization_id = ? AND status = 'draft'",
            [$clean['name'], $clean['description'], $clean['start_at'], $clean['end_at'], $clean['limit_field_id'], $clean['limit_value'], $id, $org_id]
        );
        return null;
    } catch (Throwable $e) {
        log_error('Saving an election failed: ' . $e->getMessage());
        return 'The election could not be saved. Please try again.';
    }
}

// Draft to Open. BR-10: at least one position, and every position needs a candidate
function election_start(string $actor, int $org_id, int $id): ?string
{
    $election = election_find($org_id, $id);
    if ($election === null || $election['status'] !== 'draft') {
        return 'Only a draft election can be started.';
    }
    $org = db_one('SELECT status FROM organizations WHERE id = ?', [$org_id]);
    if ($org === null || $org['status'] !== 'active') {
        return 'This organization is inactive, so the election cannot be started.';
    }
    if (strtotime($election['end_at']) <= time()) {
        return 'The end date has already passed. Edit the election and set a new end date before starting it.';
    }
    $positions = (int) (db_one('SELECT COUNT(*) AS n FROM positions WHERE election_id = ?', [$id])['n'] ?? 0);
    if ($positions === 0) {
        return 'Add at least one position before starting the election.';
    }
    $empty = (int) (db_one(
        'SELECT COUNT(*) AS n FROM positions p
         WHERE p.election_id = ? AND NOT EXISTS (SELECT 1 FROM candidates c WHERE c.position_id = p.id)',
        [$id]
    )['n'] ?? 0);
    if ($empty > 0) {
        return 'Every position needs at least one candidate before the election can start.';
    }

    $stmt = db_query("UPDATE elections SET status = 'open' WHERE id = ? AND organization_id = ? AND status = 'draft'", [$id, $org_id]);
    if ($stmt->rowCount() !== 1) {
        return 'Only a draft election can be started.';
    }
    log_event('ELECTION_STARTED', null, $actor, 'election: ' . $id);
    return null;
}

// Open to Closed
function election_close(string $actor, int $org_id, int $id): ?string
{
    $stmt = db_query("UPDATE elections SET status = 'closed' WHERE id = ? AND organization_id = ? AND status = 'open'", [$id, $org_id]);
    if ($stmt->rowCount() !== 1) {
        return 'Only an open election can be closed.';
    }
    log_event('ELECTION_CLOSED', null, $actor, 'election: ' . $id);
    return null;
}

// Closed to published results
function election_publish(string $actor, int $org_id, int $id): ?string
{
    $stmt = db_query(
        "UPDATE elections SET results_published = 1 WHERE id = ? AND organization_id = ? AND status = 'closed' AND results_published = 0",
        [$id, $org_id]
    );
    if ($stmt->rowCount() !== 1) {
        return 'Only a closed election with hidden results can be published.';
    }
    log_event('ELECTION_PUBLISHED', null, $actor, 'election: ' . $id);
    return null;
}

// only a Draft with no votes. Positions and candidates go with it (foreign keys), and so do the candidate photos
function election_delete(string $actor, int $org_id, int $id): ?string
{
    $election = election_find($org_id, $id);
    if ($election === null || $election['status'] !== 'draft') {
        return 'Only a draft election can be deleted.';
    }
    if ((int) (db_one('SELECT COUNT(*) AS n FROM votes WHERE election_id = ?', [$id])['n'] ?? 0) > 0) {
        return 'This election already has votes, so it cannot be deleted.';
    }
    $photos = db_all(
        'SELECT c.photo FROM candidates c JOIN positions p ON p.id = c.position_id WHERE p.election_id = ? AND c.photo IS NOT NULL',
        [$id]
    );
    $stmt = db_query("DELETE FROM elections WHERE id = ? AND organization_id = ? AND status = 'draft'", [$id, $org_id]);
    if ($stmt->rowCount() !== 1) {
        return 'Only a draft election can be deleted.';
    }
    foreach ($photos as $row) {
        upload_delete($row['photo']);
    }
    log_event('ELECTION_DELETED', null, $actor, 'election: ' . $id);
    return null;
}
