<?php
// counts for the Super Admin Dashboard (FR-33). GET only. The router lets only the Super Admin in
// each card has its own try/catch, so one failing count shows an error on that card only

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

function dashboard_count(callable $query): array
{
    try {
        return $query();
    } catch (Throwable $e) {
        log_error('Dashboard count failed: ' . $e->getMessage());
        return ['error' => true];
    }
}

$dashboard_data = [
    'organizations' => dashboard_count(static function (): array {
        $row = db_one("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'active'), 0) AS active FROM organizations");
        return ['total' => (int) $row['total'], 'active' => (int) $row['active']];
    }),
    // Admin accounts (BR-2: an assigned Admin always has the Admin role)
    'admins' => dashboard_count(static function (): array {
        $row = db_one("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'active'), 0) AS active FROM users WHERE role = 'admin' AND email_verified = 1");
        $assigned = db_one('SELECT COUNT(DISTINCT user_id) AS assigned FROM organization_admins');
        return ['total' => (int) $row['total'], 'active' => (int) $row['active'], 'assigned' => (int) $assigned['assigned']];
    }),
    'voters' => dashboard_count(static function (): array {
        $row = db_one("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'active'), 0) AS active FROM users WHERE role = 'voter' AND email_verified = 1");
        return ['total' => (int) $row['total'], 'active' => (int) $row['active']];
    }),
    // open elections, and how many are inside their start and end dates (BR-11)
    'open_elections' => dashboard_count(static function (): array {
        $row = db_one("SELECT COUNT(*) AS total, COALESCE(SUM(start_at <= NOW() AND end_at >= NOW()), 0) AS in_period FROM elections WHERE status = 'open'");
        return ['total' => (int) $row['total'], 'in_period' => (int) $row['in_period']];
    }),
];

echo json_encode($dashboard_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
