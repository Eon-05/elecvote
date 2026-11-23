<?php
// copy this file to config.php and fill in the real values
return [
    'db' => [
        'host'    => 'localhost',
        'name'    => 'elecvote_db',
        'user'    => 'elecvote_app',
        'pass'    => 'your-db-password',
        'charset' => 'utf8mb4',
    ],
    'smtp' => [
        'host'       => 'smtp.gmail.com',
        'port'       => 587,
        'secure'     => 'tls',
        'user'       => 'your-email@gmail.com',
        'pass'       => 'your-16-char-app-password',
        'from_email' => 'your-email@gmail.com',
        'from_name'  => 'ElecVote',
    ],
    // 64 hex characters, used to encrypt the contact number
    'encryption_key' => 'put-64-hex-characters-here',
    'timezone'       => 'Asia/Manila',
    // used for links in emails, so they never depend on the browser's Host header
    'app_url'        => 'http://elecvote.local',
    'owner_name' => 'Leojnn Sabayle',
];