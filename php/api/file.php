<?php
// serves an uploaded file after a role and ownership check (SR-16). GET only.
//   /api/file?type=logo&id=3             organization logo: any logged-in user
//   /api/file?type=photo&id=2026-4821    profile photo: the owner, the Super Admin, or an Admin of an organization the person applied to
//   /api/file?type=candidate&id=7        candidate photo: Super Admin, Admin of the organization, approved member
//   /api/file?type=identification&id=5   identification file of a membership: the applicant or an Admin of that organization
//   /api/file?type=document&id=9         supporting document: the applicant or an Admin of that organization
// the router already made sure the user is logged in. Stored paths come from the database and are checked again in upload_full_path()

require_once ROOT_PATH . '/php/core/upload.php';

function file_api_fail(int $code, string $message): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['error' => $message]);
    exit;
}

function file_api_is_org_admin(string $user_id, int $organization_id): bool
{
    return db_one(
        'SELECT 1 AS found FROM organization_admins WHERE user_id = ? AND organization_id = ?',
        [$user_id, $organization_id]
    ) !== null;
}

function file_api_is_member(string $user_id, int $organization_id): bool
{
    return db_one(
        "SELECT 1 AS found FROM memberships WHERE user_id = ? AND organization_id = ? AND status = 'approved'",
        [$user_id, $organization_id]
    ) !== null;
}

// finds the stored path, and decides if this user may see it. Returns the stored path or null
function file_api_find(array $user, string $type, string $id): ?string
{
    $uid = $user['id_number'];
    $role = $user['role'];

    if ($type === 'logo') {
        $row = ctype_digit($id) ? db_one('SELECT logo FROM organizations WHERE id = ?', [(int) $id]) : null;
        return $row['logo'] ?? null;
    }

    if ($type === 'photo') {
        $row = db_one('SELECT photo FROM users WHERE id_number = ?', [$id]);
        if ($row === null) {
            return null;
        }
        $allowed = $id === $uid || $role === 'super_admin';
        if (!$allowed && $role === 'admin') {
            $allowed = db_one(
                'SELECT 1 AS found FROM memberships m
                 JOIN organization_admins oa ON oa.organization_id = m.organization_id
                 WHERE m.user_id = ? AND oa.user_id = ?
                 LIMIT 1',
                [$id, $uid]
            ) !== null;
        }
        return $allowed ? $row['photo'] : null;
    }

    if (!ctype_digit($id)) {
        return null;
    }

    if ($type === 'candidate') {
        $row = db_one(
            'SELECT c.photo, e.organization_id
             FROM candidates c
             JOIN positions p ON p.id = c.position_id
             JOIN elections e ON e.id = p.election_id
             WHERE c.id = ?',
            [(int) $id]
        );
        if ($row === null) {
            return null;
        }
        $org = (int) $row['organization_id'];
        $allowed = $role === 'super_admin'
            || ($role === 'admin' && file_api_is_org_admin($uid, $org))
            || ($role === 'voter' && file_api_is_member($uid, $org));
        return $allowed ? $row['photo'] : null;
    }

    if ($type === 'identification' || $type === 'document') {
        if ($type === 'identification') {
            $row = db_one(
                'SELECT identification_file AS stored, user_id, organization_id FROM memberships WHERE id = ?',
                [(int) $id]
            );
        } else {
            $row = db_one(
                'SELECT d.file_path AS stored, m.user_id, m.organization_id
                 FROM membership_documents d
                 JOIN memberships m ON m.id = d.membership_id
                 WHERE d.id = ?',
                [(int) $id]
            );
        }
        if ($row === null) {
            return null;
        }
        // only the applicant and the Admins of that organization (the Super Admin is not included)
        $allowed = $row['user_id'] === $uid
            || ($role === 'admin' && file_api_is_org_admin($uid, (int) $row['organization_id']));
        return $allowed ? $row['stored'] : null;
    }

    return null;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    file_api_fail(405, 'Method not allowed.');
}
$file_user = current_user();
if ($file_user === null) {
    file_api_fail(401, 'Please log in to continue.');
}

$file_type = $_GET['type'] ?? '';
$file_id = $_GET['id'] ?? '';
if (!is_string($file_type) || !is_string($file_id) || $file_id === '' || strlen($file_id) > 20) {
    file_api_fail(404, 'File not found.');
}

// the same answer for "not found" and "not allowed", so ids cannot be probed
$file_full = upload_full_path(file_api_find($file_user, $file_type, $file_id));
if ($file_full === null) {
    file_api_fail(404, 'File not found.');
}

$file_mime = (new finfo(FILEINFO_MIME_TYPE))->file($file_full);
if (!in_array($file_mime, ['image/png', 'image/jpeg', 'image/webp', 'application/pdf'], true)) {
    file_api_fail(404, 'File not found.');
}

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: ' . $file_mime);
header('Content-Length: ' . filesize($file_full));
header('Content-Disposition: inline; filename="' . basename($file_full) . '"');
header('Cache-Control: private, max-age=300');
header_remove('Pragma');
header_remove('Expires');
readfile($file_full);
exit;
