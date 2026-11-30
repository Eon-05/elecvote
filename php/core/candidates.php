<?php
// positions and candidates of a draft election (FR-24, BR-10)
// the page checks the election with election_draft_check() first, then calls these. Ids from the request are always
// matched against the election, so a position or candidate of another election can never be changed

require_once __DIR__ . '/elections.php';

const CANDIDATE_TEXT_MAX = 2000;

// only a Draft can be changed. Returns an error message or null
function election_draft_check(int $org_id, int $election_id): ?string
{
    $election = election_find($org_id, $election_id);
    return ($election === null || $election['status'] !== 'draft') ? 'Only a draft election can be changed.' : null;
}

// positions in order, each with a 'candidates' list
function election_positions(int $election_id): array
{
    $positions = db_all('SELECT id, name, sort_order FROM positions WHERE election_id = ? ORDER BY sort_order, id', [$election_id]);
    if ($positions === []) {
        return [];
    }
    $ids = array_map(static fn($p) => (int) $p['id'], $positions);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $by_position = [];
    foreach (db_all("SELECT id, position_id, name, biography, photo FROM candidates WHERE position_id IN ($marks) ORDER BY id", $ids) as $row) {
        $by_position[(int) $row['position_id']][] = $row;
    }
    foreach ($positions as &$position) {
        $position['candidates'] = $by_position[(int) $position['id']] ?? [];
    }
    unset($position);
    return $positions;
}

function position_find(int $election_id, int $position_id): ?array
{
    return db_one('SELECT id, name FROM positions WHERE id = ? AND election_id = ?', [$position_id, $election_id]);
}

function position_name_error(int $election_id, string $name, int $except_id = 0): ?string
{
    if ($name === '') {
        return 'Position name is required.';
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        return 'Position name must be 2 to 100 characters.';
    }
    if (!preg_match('/\p{L}/u', $name)) {
        return 'Position name must have at least one letter.';
    }
    $same = db_one('SELECT id FROM positions WHERE election_id = ? AND name = ? AND id <> ?', [$election_id, $name, $except_id]);
    return $same !== null ? 'This election already has a position with that name.' : null;
}

function position_add(int $election_id, string $name): ?string
{
    $error = position_name_error($election_id, $name);
    if ($error !== null) {
        return $error;
    }
    $next = (int) (db_one('SELECT COALESCE(MAX(sort_order), 0) + 1 AS n FROM positions WHERE election_id = ?', [$election_id])['n'] ?? 1);
    db_query('INSERT INTO positions (election_id, name, sort_order) VALUES (?, ?, ?)', [$election_id, $name, $next]);
    return null;
}

function position_rename(int $election_id, int $position_id, string $name): ?string
{
    if (position_find($election_id, $position_id) === null) {
        return 'That position was not found.';
    }
    $error = position_name_error($election_id, $name, $position_id);
    if ($error !== null) {
        return $error;
    }
    db_query('UPDATE positions SET name = ? WHERE id = ? AND election_id = ?', [$name, $position_id, $election_id]);
    return null;
}

// removes the position, its candidates (foreign key), and their photos
function position_remove(int $election_id, int $position_id): ?string
{
    if (position_find($election_id, $position_id) === null) {
        return 'That position was not found.';
    }
    $photos = db_all('SELECT photo FROM candidates WHERE position_id = ? AND photo IS NOT NULL', [$position_id]);
    db_query('DELETE FROM positions WHERE id = ? AND election_id = ?', [$position_id, $election_id]);
    foreach ($photos as $row) {
        upload_delete($row['photo']);
    }
    return null;
}

function candidate_find(int $election_id, int $candidate_id): ?array
{
    return db_one(
        'SELECT c.id, c.position_id, c.name, c.biography, c.platform, c.achievements, c.photo
         FROM candidates c JOIN positions p ON p.id = c.position_id
         WHERE c.id = ? AND p.election_id = ?',
        [$candidate_id, $election_id]
    );
}

// $in: name, biography, platform, achievements. $photo: the entry of $_FILES or null. Errors are keyed like the form fields
function candidate_validate(array $in, ?array $photo): array
{
    $errors = [];
    if ($in['name'] === '') {
        $errors['cand_name'] = 'Candidate name is required.';
    } elseif (mb_strlen($in['name']) < 2 || mb_strlen($in['name']) > 100) {
        $errors['cand_name'] = 'Candidate name must be 2 to 100 characters.';
    } elseif (!preg_match('/\p{L}/u', $in['name'])) {
        $errors['cand_name'] = 'Candidate name must have at least one letter.';
    }
    $labels = ['biography' => 'Biography', 'platform' => 'Platform and advocacy', 'achievements' => 'Achievements or qualifications'];
    foreach ($labels as $key => $label) {
        if (mb_strlen($in[$key]) > CANDIDATE_TEXT_MAX) {
            $errors['cand_' . $key] = $label . ' can have at most ' . CANDIDATE_TEXT_MAX . ' characters.';
        }
    }
    if ($photo !== null && upload_was_sent($photo)) {
        $check = upload_check($photo, 'image', 'Photo');
        if ($check['error'] !== null) {
            $errors['cand_photo'] = $check['error'];
        }
    }
    return $errors;
}

// adds a candidate ($candidate_id 0) or edits one. An edited candidate keeps its position.
// the photo is saved first and removed again if the database fails. Returns an error message or null
function candidate_save(int $election_id, int $position_id, int $candidate_id, array $in, ?array $photo): ?string
{
    $existing = null;
    if ($candidate_id > 0) {
        $existing = candidate_find($election_id, $candidate_id);
        if ($existing === null) {
            return 'That candidate was not found.';
        }
        $position_id = (int) $existing['position_id'];
    } elseif (position_find($election_id, $position_id) === null) {
        return 'That position was not found.';
    }

    $new_photo = null;
    if ($photo !== null && upload_was_sent($photo)) {
        $up = upload_save($photo, 'candidates', 'image', 'Photo');
        if ($up['error'] !== null) {
            return $up['error'];
        }
        $new_photo = $up['path'];
    }

    $text = static fn(string $value): ?string => $value === '' ? null : $value;
    try {
        if ($existing === null) {
            db_query(
                'INSERT INTO candidates (position_id, name, photo, biography, platform, achievements) VALUES (?, ?, ?, ?, ?, ?)',
                [$position_id, $in['name'], $new_photo, $text($in['biography']), $text($in['platform']), $text($in['achievements'])]
            );
        } else {
            db_query(
                'UPDATE candidates SET name = ?, photo = ?, biography = ?, platform = ?, achievements = ? WHERE id = ? AND position_id = ?',
                [$in['name'], $new_photo ?? $existing['photo'], $text($in['biography']), $text($in['platform']), $text($in['achievements']), $candidate_id, $position_id]
            );
        }
    } catch (Throwable $e) {
        upload_delete($new_photo);
        log_error('Saving a candidate failed: ' . $e->getMessage());
        return 'The candidate could not be saved. Please try again.';
    }
    if ($existing !== null && $new_photo !== null) {
        upload_delete($existing['photo']);
    }
    return null;
}

function candidate_remove(int $election_id, int $candidate_id): ?string
{
    $existing = candidate_find($election_id, $candidate_id);
    if ($existing === null) {
        return 'That candidate was not found.';
    }
    db_query('DELETE FROM candidates WHERE id = ?', [$candidate_id]);
    upload_delete($existing['photo']);
    return null;
}
