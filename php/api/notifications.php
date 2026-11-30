<?php
// notifications of the logged-in Admin or Voter (FR-20, BR-24)
//   GET                      the latest 10 and the unread count
//   POST action=read&id=N    marks one of the user's own notifications as read
//   POST action=read_all     marks all of them as read
// every answer is the same snapshot, so the page can redraw from it. The router already checked the role and the CSRF token

function notifications_json(array $data): string
{
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

function notifications_fail(int $code, string $message): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo notifications_json(['error' => $message]);
    exit;
}

$notif_user = current_user();
if ($notif_user === null) {
    notifications_fail(401, 'Please log in to continue.');
}
$notif_id = $notif_user['id_number'];
$notif_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($notif_method === 'POST') {
    $notif_action = post_text('action');
    if ($notif_action === 'read_all') {
        db_query('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$notif_id]);
    } elseif ($notif_action === 'read') {
        $one = post_text('id');
        if (!ctype_digit($one)) {
            notifications_fail(422, 'Notification not found.');
        }
        db_query('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [(int) $one, $notif_id]);
    } else {
        notifications_fail(422, 'That action is not available.');
    }
} elseif ($notif_method !== 'GET') {
    notifications_fail(405, 'Method not allowed.');
}

$notif_unread = (int) (db_one('SELECT COUNT(*) AS n FROM notifications WHERE user_id = ? AND is_read = 0', [$notif_id])['n'] ?? 0);
$notif_items = [];
foreach (db_all(
    'SELECT id, message, link, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 10',
    [$notif_id]
) as $row) {
    // only links inside the site are passed on
    $link = (string) $row['link'];
    $safe = ($link !== '' && $link[0] === '/' && !str_starts_with($link, '//')) ? $link : null;
    $notif_items[] = [
        'id'      => (int) $row['id'],
        'message' => $row['message'],
        'link'    => $safe,
        'is_read' => (int) $row['is_read'] === 1,
        'time'    => date('M j, g:i A', strtotime($row['created_at'])),
    ];
}

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
echo notifications_json(['unread' => $notif_unread, 'items' => $notif_items]);
exit;
