<?php
// live check under the Username field (FR-4). Answers {"valid": true, "available": true}

header('Content-Type: application/json');
send_no_cache_headers();

$username = isset($_GET['username']) && is_string($_GET['username']) ? trim($_GET['username']) : '';

// names that break the format rules are not looked up
if (validate_username_format($username) !== null) {
    echo json_encode(['valid' => false, 'available' => false]);
    exit;
}

$taken = db_one('SELECT 1 AS found FROM users WHERE username = ?', [$username]);
echo json_encode(['valid' => true, 'available' => $taken === null]);
exit;
