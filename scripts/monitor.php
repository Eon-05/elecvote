<?php
// monitoring script (SR-36 to SR-38). Run from the command line:
//   C:\xampp\php\php.exe scripts\monitor.php
// it scans the last 24 hours, saves new flags and prints a summary

// never from the browser
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}
require_once ROOT_PATH . '/php/core/database.php';
require_once ROOT_PATH . '/php/core/logger.php';
require_once ROOT_PATH . '/php/core/monitor.php';

register_error_handlers();
date_default_timezone_set(config('timezone', 'Asia/Manila'));

$findings = monitor_save_flags(monitor_detect());
$labels = monitor_pattern_labels();

$count = [];
$new = 0;
foreach ($findings as $item) {
    $count[$item['pattern']] = ($count[$item['pattern']] ?? 0) + 1;
    if ($item['is_new']) {
        $new++;
    }
}

echo 'ElecVote security scan, ' . date('Y-m-d g:i A') . ' (Philippine time)' . PHP_EOL;
echo 'Scanned the last 24 hours.' . PHP_EOL . PHP_EOL;

foreach ($labels as $key => $label) {
    echo str_pad($label, 20) . ($count[$key] ?? 0) . ' found' . PHP_EOL;
}

echo PHP_EOL . 'New flags saved: ' . $new . PHP_EOL;
echo 'Already flagged today: ' . (count($findings) - $new) . PHP_EOL;

foreach ($findings as $item) {
    echo '  ' . ($item['is_new'] ? '[NEW]   ' : '[known] ')
        . strtoupper($item['severity']) . ' ' . $labels[$item['pattern']]
        . ': ' . $item['target'] . ' (' . $item['details'] . ')' . PHP_EOL;
}
if (!$findings) {
    echo 'Nothing suspicious found.' . PHP_EOL;
}
