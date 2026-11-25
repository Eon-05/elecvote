<?php
// JSON for the Security Monitor page, refreshed every 60 seconds (FR-35)
// the router already lets only the Super Admin reach this file

require_once ROOT_PATH . '/php/core/monitor.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo monitor_json(['error' => 'This address only answers GET requests.']);
    exit;
}

[$filters, $errors] = monitor_filters_from_input($_GET);
if ($errors) {
    http_response_code(422);
    echo monitor_json(['errors' => $errors]);
    exit;
}

echo monitor_json(monitor_snapshot($filters));
