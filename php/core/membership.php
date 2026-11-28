<?php
// membership: the Admin's chosen organization, Member Fields, applications, and notifications

require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/organizations.php';

const MEMBER_FIELD_MAX = 3;
const MEMBER_DOCS_MAX = 3;

// ---------- Admin: which organization is being managed (FR-37, BR-28) ----------

// the organizations this Admin is assigned to, read fresh on every request
function admin_orgs(string $user_id): array
{
    return db_all(
        'SELECT o.id, o.name, o.logo, o.status
         FROM organization_admins oa
         JOIN organizations o ON o.id = oa.organization_id
         WHERE oa.user_id = ?
         ORDER BY o.name',
        [$user_id]
    );
}

// every Admin page calls this first. It handles the switch form, then returns the current organization
function admin_context(array $user): array
{
    $orgs = admin_orgs($user['id_number']);
    if ($orgs === []) {
        show_error_page(403, 'No organization', 'You are not assigned to an organization yet.');
    }
    $ids = array_map(static fn($org) => (int) $org['id'], $orgs);

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && post_text('action') === 'switch_org') {
        $wanted = (int) post_text('organization_id');
        if (in_array($wanted, $ids, true)) {
            $_SESSION['admin_org_id'] = $wanted;
        } else {
            log_event('ADMIN_ACCESS_DENIED', null, $user['id_number'], 'switch organization: ' . $wanted);
            flash_set('error', 'You are not assigned to that organization.');
        }
        redirect(request_path());
    }

    $current = (int) ($_SESSION['admin_org_id'] ?? 0);
    $position = array_search($current, $ids, true);
    if ($position === false) {
        $position = 0;
        $_SESSION['admin_org_id'] = $ids[0];
    }
    return ['org' => $orgs[$position], 'orgs' => $orgs];
}

// ---------- Member Fields (FR-16, BR-26, BR-27) ----------

function field_values_split(string $text): array
{
    $values = [];
    foreach (preg_split('/\R/', $text) ?: [] as $line) {
        $line = trim($line);
        if ($line !== '') {
            $values[] = $line;
        }
    }
    return $values;
}

// the fields of an organization in their order, each with a 'values' list
function org_fields_list(int $org_id): array
{
    $rows = db_all(
        'SELECT id, field_name, field_values, sort_order
         FROM organization_fields WHERE organization_id = ? ORDER BY sort_order',
        [$org_id]
    );
    foreach ($rows as &$row) {
        $row['values'] = field_values_split((string) $row['field_values']);
    }
    unset($row);
    return $rows;
}

// field id => limit values used by a draft or open election (these cannot be removed, BR-27)
function org_field_locks(int $org_id): array
{
    $rows = db_all(
        "SELECT limit_field_id, limit_value FROM elections
         WHERE organization_id = ? AND limit_field_id IS NOT NULL AND status IN ('draft', 'open')",
        [$org_id]
    );
    $locks = [];
    foreach ($rows as $row) {
        $locks[(int) $row['limit_field_id']][] = (string) ($row['limit_value'] ?? '');
    }
    return $locks;
}

// the three field slots of the settings form, as posted
function org_form_slots(): array
{
    $ids = is_array($_POST['field_id'] ?? null) ? $_POST['field_id'] : [];
    $names = is_array($_POST['field_name'] ?? null) ? $_POST['field_name'] : [];
    $texts = is_array($_POST['field_values'] ?? null) ? $_POST['field_values'] : [];

    $slots = [];
    for ($i = 0; $i < MEMBER_FIELD_MAX; $i++) {
        $name = isset($names[$i]) && is_string($names[$i]) ? trim($names[$i]) : '';
        $text = isset($texts[$i]) && is_string($texts[$i]) ? trim(str_replace("\r", '', $texts[$i])) : '';
        $slots[] = [
            'index' => $i,
            'id'    => isset($ids[$i]) && is_scalar($ids[$i]) ? (int) $ids[$i] : 0,
            'name'  => preg_replace('/\s+/u', ' ', $name) ?? $name,
            'text'  => $text,
        ];
    }
    return $slots;
}

function org_field_name_error(string $name): ?string
{
    if ($name === '') {
        return 'Member Field name is required.';
    }
    $length = mb_strlen($name);
    if ($length < 2 || $length > 50) {
        return 'Member Field name must be 2 to 50 characters.';
    }
    if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} .,&()\/\'-]*$/u', $name)) {
        return "Member Field name must start with a letter or number and can only have letters, numbers, spaces, and . , ' & ( ) / -";
    }
    if (!preg_match('/\p{L}/u', $name)) {
        return 'Member Field name must have at least one letter.';
    }
    return null;
}

function org_field_values_error(array $values): ?string
{
    if (count($values) < 2 || count($values) > 20) {
        return 'Add 2 to 20 values, one per line.';
    }
    $seen = [];
    foreach ($values as $value) {
        if (mb_strlen($value) > 100) {
            return 'Each value can have at most 100 characters.';
        }
        $key = mb_strtolower($value);
        if (isset($seen[$key])) {
            return 'Each value must be different. "' . $value . '" is repeated.';
        }
        $seen[$key] = true;
    }
    return null;
}

// returns [errors, fields to save, ids of fields to remove]
function org_form_validate(string $instructions, array $slots, array $existing, array $locks): array
{
    $errors = [];
    if (mb_strlen($instructions) > 1000) {
        $errors['instructions'] = 'Instructions can have at most 1000 characters.';
    }

    $by_id = [];
    foreach ($existing as $field) {
        $by_id[(int) $field['id']] = $field;
    }

    $clean = [];
    $kept = [];
    $names = [];
    foreach ($slots as $slot) {
        if ($slot['name'] === '' && $slot['text'] === '') {
            continue;
        }
        $i = $slot['index'];
        $id = $slot['id'];

        if ($id !== 0 && (!isset($by_id[$id]) || isset($kept[$id]))) {
            $errors['form'] = 'A Member Field could not be found. Reload the page and try again.';
            continue;
        }
        if ($id !== 0) {
            $kept[$id] = true;
        }

        $name_error = org_field_name_error($slot['name']);
        if ($name_error !== null) {
            $errors['field_name_' . $i] = $name_error;
        } elseif (isset($names[mb_strtolower($slot['name'])])) {
            $errors['field_name_' . $i] = 'Each Member Field needs a different name.';
        } else {
            $names[mb_strtolower($slot['name'])] = true;
        }

        $values = field_values_split($slot['text']);
        $values_error = org_field_values_error($values);
        if ($values_error === null && $id !== 0) {
            foreach ($locks[$id] ?? [] as $locked) {
                if ($locked !== '' && !in_array($locked, $values, true)) {
                    $values_error = 'The value "' . $locked . '" is used by an election, so it cannot be removed until that election is closed.';
                    break;
                }
            }
        }
        if ($values_error !== null) {
            $errors['field_values_' . $i] = $values_error;
        }

        $clean[] = ['id' => $id, 'name' => $slot['name'], 'values' => $values];
    }

    $removed = [];
    foreach ($by_id as $id => $field) {
        if (isset($kept[$id])) {
            continue;
        }
        if (isset($locks[$id])) {
            $errors['form'] = '"' . $field['field_name'] . '" is used by an election and cannot be removed until that election is closed.';
            continue;
        }
        $removed[] = $id;
    }
    return [$errors, $clean, $removed];
}

// saves the registration form in one transaction. Returns an error message or null
function org_form_save(int $org_id, string $instructions, bool $require_docs, array $clean, array $removed): ?string
{
    try {
        $pdo = db();
        $pdo->beginTransaction();

        db_query(
            'UPDATE organizations SET registration_instructions = ?, require_documents = ? WHERE id = ?',
            [$instructions === '' ? null : $instructions, $require_docs ? 1 : 0, $org_id]
        );

        foreach ($removed as $id) {
            // answers already given for this field go with it
            db_query('DELETE FROM membership_values WHERE field_id = ?', [$id]);
            db_query('DELETE FROM organization_fields WHERE id = ? AND organization_id = ?', [$id, $org_id]);
        }

        // kept fields keep their sort_order, new ones take the lowest free one
        $taken = [];
        foreach (db_all('SELECT sort_order FROM organization_fields WHERE organization_id = ?', [$org_id]) as $row) {
            $taken[(int) $row['sort_order']] = true;
        }

        foreach ($clean as $field) {
            $text = implode("\n", $field['values']);
            if ($field['id'] > 0) {
                db_query(
                    'UPDATE organization_fields SET field_name = ?, field_values = ? WHERE id = ? AND organization_id = ?',
                    [$field['name'], $text, $field['id'], $org_id]
                );
                continue;
            }
            $order = 0;
            for ($n = 1; $n <= MEMBER_FIELD_MAX; $n++) {
                if (!isset($taken[$n])) {
                    $order = $n;
                    break;
                }
            }
            if ($order === 0) {
                throw new RuntimeException('no free Member Field slot');
            }
            $taken[$order] = true;
            db_query(
                'INSERT INTO organization_fields (organization_id, field_name, field_values, sort_order) VALUES (?, ?, ?, ?)',
                [$org_id, $field['name'], $text, $order]
            );
        }

        $pdo->commit();
        return null;
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        log_error('Saving the registration form failed: ' . $e->getMessage());
        return 'The form could not be saved. Check that the Member Field names are different, then try again.';
    }
}

// ---------- Voter: applying (FR-17, BR-25) ----------

// an organization with what the application form needs, or null
function member_apply_org(int $org_id): ?array
{
    $org = db_one(
        'SELECT id, name, logo, status, registration_instructions, require_documents FROM organizations WHERE id = ?',
        [$org_id]
    );
    if ($org === null) {
        return null;
    }
    $org['fields'] = org_fields_list($org_id);
    return $org;
}

function member_id_error(string $value): ?string
{
    if ($value === '') {
        return 'Member ID is required.';
    }
    $length = mb_strlen($value);
    if ($length < 2 || $length > 30) {
        return 'Member ID must be 2 to 30 characters.';
    }
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9 .\/-]*$/', $value)) {
        return 'Member ID must start with a letter or number and can only have letters, numbers, spaces, and . / -';
    }
    return null;
}

// the files chosen in a multiple file input, as a list of normal $_FILES entries
function member_files_from(string $key): array
{
    $input = $_FILES[$key] ?? null;
    if (!is_array($input) || !isset($input['name'])) {
        return [];
    }
    if (!is_array($input['name'])) {
        return upload_was_sent($input) ? [$input] : [];
    }
    $files = [];
    foreach ($input['name'] as $i => $name) {
        $file = [
            'name'     => $name,
            'type'     => $input['type'][$i] ?? '',
            'tmp_name' => $input['tmp_name'][$i] ?? '',
            'error'    => $input['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $input['size'][$i] ?? 0,
        ];
        if (upload_was_sent($file)) {
            $files[] = $file;
        }
    }
    return $files;
}

// errors keyed by field name. Empty array means the application can be saved
function member_apply_errors(array $org, string $member_id, array $values, ?array $id_file, array $docs): array
{
    $errors = [];

    $id_error = member_id_error($member_id);
    if ($id_error !== null) {
        $errors['member_id'] = $id_error;
    }

    foreach ($org['fields'] as $field) {
        $key = 'field_' . $field['id'];
        $chosen = $values[$key] ?? '';
        if ($chosen === '') {
            $errors[$key] = 'Choose a value for ' . $field['field_name'] . '.';
        } elseif (!in_array($chosen, $field['values'], true)) {
            $errors[$key] = 'Choose a value for ' . $field['field_name'] . ' from the list.';
        }
    }

    if (!upload_was_sent($id_file)) {
        $errors['identification_file'] = 'Choose your identification file.';
    } else {
        $check = upload_check($id_file, 'image_or_pdf', 'Identification file');
        if ($check['error'] !== null) {
            $errors['identification_file'] = $check['error'];
        }
    }

    if ((int) $org['require_documents'] === 1) {
        if ($docs === []) {
            $errors['documents'] = 'Choose at least one supporting document.';
        } elseif (count($docs) > MEMBER_DOCS_MAX) {
            $errors['documents'] = 'You can upload up to ' . MEMBER_DOCS_MAX . ' supporting documents.';
        } else {
            foreach ($docs as $file) {
                $check = upload_check($file, 'image_or_pdf', 'Supporting document');
                if ($check['error'] !== null) {
                    $errors['documents'] = $check['error'];
                    break;
                }
            }
        }
    }
    return $errors;
}

function member_original_name($name): string
{
    $name = basename(str_replace('\\', '/', (string) $name));
    $name = preg_replace('/[\x00-\x1F\x7F]/', '', $name) ?? '';
    $name = mb_substr($name, 0, 255);
    return $name === '' ? 'file' : $name;
}

// saves an application. A rejected, cancelled, left, or removed row is reused (IX.3). Returns an error or null
function member_apply(array $user, array $org, string $member_id, array $values, ?array $id_file, array $docs): ?string
{
    $saved = [];

    // files first, so a failed save never leaves a half application in the database
    $id_up = upload_save($id_file, 'documents', 'image_or_pdf', 'Identification file');
    if ($id_up['error'] !== null) {
        return $id_up['error'];
    }
    $saved[] = $id_up['path'];

    $doc_rows = [];
    if ((int) $org['require_documents'] === 1) {
        foreach ($docs as $file) {
            $up = upload_save($file, 'documents', 'image_or_pdf', 'Supporting document');
            if ($up['error'] !== null) {
                foreach ($saved as $path) {
                    upload_delete($path);
                }
                return $up['error'];
            }
            $saved[] = $up['path'];
            $doc_rows[] = [$up['path'], member_original_name($file['name'] ?? '')];
        }
    }

    $problem = null;
    $old_files = [];
    try {
        $pdo = db();
        $pdo->beginTransaction();

        $row = db_one(
            'SELECT id, status, identification_file FROM memberships WHERE user_id = ? AND organization_id = ? FOR UPDATE',
            [$user['id_number'], $org['id']]
        );

        if ($row !== null && in_array($row['status'], ['pending', 'approved'], true)) {
            $problem = $row['status'] === 'pending'
                ? 'You already have a pending application for this organization.'
                : 'You are already a member of this organization.';
            $pdo->rollBack();
        } else {
            if ($row === null) {
                db_query(
                    'INSERT INTO memberships (user_id, organization_id, member_id, identification_file) VALUES (?, ?, ?, ?)',
                    [$user['id_number'], $org['id'], $member_id, $id_up['path']]
                );
                $membership_id = (int) $pdo->lastInsertId();
            } else {
                $membership_id = (int) $row['id'];
                if ($row['identification_file'] !== null) {
                    $old_files[] = $row['identification_file'];
                }
                foreach (db_all('SELECT file_path FROM membership_documents WHERE membership_id = ?', [$membership_id]) as $old) {
                    $old_files[] = $old['file_path'];
                }
                db_query('DELETE FROM membership_values WHERE membership_id = ?', [$membership_id]);
                db_query('DELETE FROM membership_documents WHERE membership_id = ?', [$membership_id]);
                db_query(
                    "UPDATE memberships SET member_id = ?, identification_file = ?, status = 'pending',
                            applied_at = NOW(), decided_at = NULL, decided_by = NULL
                     WHERE id = ?",
                    [$member_id, $id_up['path'], $membership_id]
                );
            }

            foreach ($org['fields'] as $field) {
                db_query(
                    'INSERT INTO membership_values (membership_id, field_id, value) VALUES (?, ?, ?)',
                    [$membership_id, $field['id'], $values['field_' . $field['id']]]
                );
            }
            foreach ($doc_rows as [$path, $original]) {
                db_query(
                    'INSERT INTO membership_documents (membership_id, file_path, original_name) VALUES (?, ?, ?)',
                    [$membership_id, $path, $original]
                );
            }

            // tell every Admin of the organization (FR-20)
            $message = mb_substr($user['first_name'] . ' ' . $user['family_name'] . ' applied to ' . $org['name'] . '.', 0, 255);
            db_query(
                "INSERT INTO notifications (user_id, type, message, link)
                 SELECT user_id, 'new_application', ?, '/admin/voters' FROM organization_admins WHERE organization_id = ?",
                [$message, $org['id']]
            );

            $pdo->commit();
        }
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        log_error('Saving an application failed: ' . $e->getMessage());
        $problem = 'Your application could not be saved. Please try again.';
    }

    if ($problem !== null) {
        foreach ($saved as $path) {
            upload_delete($path);
        }
        return $problem;
    }
    foreach ($old_files as $path) {
        upload_delete($path);
    }
    return null;
}

// cancel (pending to cancelled) and leave (approved to left). True when a row changed
function member_set_status(string $user_id, int $org_id, string $from, string $to): bool
{
    $stmt = db_query(
        'UPDATE memberships SET status = ? WHERE user_id = ? AND organization_id = ? AND status = ?',
        [$to, $user_id, $org_id, $from]
    );
    return $stmt->rowCount() === 1;
}

// ---------- Admin: deciding (FR-19, FR-20) ----------

// $result is 'approved' or 'rejected'. Returns an error message or null
function member_decide(string $admin_id, int $org_id, int $membership_id, string $result): ?string
{
    if (!in_array($result, ['approved', 'rejected'], true)) {
        return 'That action is not available.';
    }
    $row = db_one(
        "SELECT m.user_id, o.name FROM memberships m
         JOIN organizations o ON o.id = m.organization_id
         WHERE m.id = ? AND m.organization_id = ? AND m.status = 'pending'",
        [$membership_id, $org_id]
    );
    if ($row === null) {
        return 'That application is not pending anymore.';
    }

    try {
        $pdo = db();
        $pdo->beginTransaction();
        $stmt = db_query(
            "UPDATE memberships SET status = ?, decided_at = NOW(), decided_by = ?
             WHERE id = ? AND organization_id = ? AND status = 'pending'",
            [$result, $admin_id, $membership_id, $org_id]
        );
        if ($stmt->rowCount() !== 1) {
            $pdo->rollBack();
            return 'That application is not pending anymore.';
        }
        $message = mb_substr('Your application to ' . $row['name'] . ' was ' . $result . '.', 0, 255);
        db_query(
            "INSERT INTO notifications (user_id, type, message, link) VALUES (?, 'application_result', ?, '/voter/organizations')",
            [$row['user_id'], $message]
        );
        $pdo->commit();
        return null;
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        log_error('Deciding an application failed: ' . $e->getMessage());
        return 'The decision could not be saved. Please try again.';
    }
}

// approved to removed. Past votes and receipts stay (BR-7)
function member_remove(string $admin_id, int $org_id, int $membership_id): ?string
{
    $stmt = db_query(
        "UPDATE memberships SET status = 'removed', decided_at = NOW(), decided_by = ?
         WHERE id = ? AND organization_id = ? AND status = 'approved'",
        [$admin_id, $membership_id, $org_id]
    );
    return $stmt->rowCount() === 1 ? null : 'That member is not approved anymore.';
}
