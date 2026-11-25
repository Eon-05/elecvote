<?php
// security monitoring: the data for the Security Monitor page and the scan for scripts/monitor.php
// needs database.php and logger.php (LOG_EVENTS) to be loaded first

const MONITOR_IP_FAILURES    = 10;   // pattern 1: failures from one IP in 24 hours
const MONITOR_TARGET_IPS     = 3;    // pattern 2: different IPs failing on one username
const MONITOR_OTP_FAILURES   = 5;    // pattern 3: wrong codes for one account
const MONITOR_OTP_WINDOW     = 600;  // pattern 3: within 10 minutes
const MONITOR_OFF_HOURS_END  = 5;    // pattern 4: log-ins before 5:00 AM
const MONITOR_EVENT_LIMIT    = 50;

// name shown on the page for each pattern key stored in security_flags
function monitor_pattern_labels(): array
{
    return [
        'ip_over_threshold' => 'IP over threshold',
        'account_targeted'  => 'Account targeted',
        'otp_guessing'      => 'OTP guessing',
        'off_hours_login'   => 'Off-hours log-in',
    ];
}

// put ! in front of % and _ so they are searched as plain text
function monitor_like_escape(string $text): string
{
    return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text);
}

// is this a real date written as YYYY-MM-DD
function monitor_valid_date(string $value): bool
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

// read and check the filters of the events list. Returns [filters, errors]
function monitor_filters_from_input(array $input): array
{
    $filters = ['from' => '', 'to' => '', 'event' => '', 'username' => '', 'ip' => ''];
    $errors = [];

    foreach (['from', 'to', 'event', 'username', 'ip'] as $key) {
        $value = $input[$key] ?? '';
        $filters[$key] = is_string($value) ? trim($value) : '';
    }

    if ($filters['from'] !== '' && !monitor_valid_date($filters['from'])) {
        $errors['from'] = 'Start date must be a real date, like 2026-11-25.';
    }
    if ($filters['to'] !== '' && !monitor_valid_date($filters['to'])) {
        $errors['to'] = 'End date must be a real date, like 2026-11-25.';
    }
    if (!isset($errors['from']) && !isset($errors['to'])
        && $filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
        $errors['to'] = 'End date cannot be earlier than the start date.';
    }
    if ($filters['event'] !== '' && !in_array($filters['event'], LOG_EVENTS, true)) {
        $errors['event'] = 'Choose an event type from the list.';
    }
    if (mb_strlen($filters['username'], 'UTF-8') > 100) {
        $errors['username'] = 'Username can have at most 100 characters.';
    }
    if ($filters['ip'] !== '' && (strlen($filters['ip']) > 45 || !preg_match('/^[0-9a-fA-F:.]+$/', $filters['ip']))) {
        $errors['ip'] = 'IP address can only have digits, letters A to F, dots, and colons.';
    }

    return [$filters, $errors];
}

// the six cards: counts since midnight, plus what is locked right now
function monitor_summary(): array
{
    $row = db_one(
        "SELECT
            COALESCE(SUM(event_type = 'LOGIN_SUCCESS'), 0)    AS login_success,
            COALESCE(SUM(event_type = 'LOGIN_FAILED'), 0)     AS login_failed,
            COALESCE(SUM(event_type = 'OTP_SENT'), 0)         AS otp_sent,
            COALESCE(SUM(event_type = 'OTP_FAILED'), 0)       AS otp_failed,
            COALESCE(SUM(event_type = 'ALERT_EMAIL_SENT'), 0) AS alert_emails
         FROM activity_log
         WHERE created_at >= CURDATE()"
    );
    $locked = db_one('SELECT COUNT(*) AS n FROM login_attempts WHERE locked_until IS NOT NULL AND locked_until > NOW()');
    $blocked = db_one('SELECT COUNT(DISTINCT ip_address) AS n FROM ip_blocks WHERE blocked_until > NOW()');

    return [
        'login_success'   => (int) $row['login_success'],
        'login_failed'    => (int) $row['login_failed'],
        'locked_accounts' => (int) $locked['n'],
        'blocked_ips'     => (int) $blocked['n'],
        'otp_sent'        => (int) $row['otp_sent'],
        'otp_failed'      => (int) $row['otp_failed'],
        'alert_emails'    => (int) $row['alert_emails'],
    ];
}

// failed log-ins for each of the last 24 hours, the current hour last
function monitor_hourly_failures(): array
{
    $start = db_one("SELECT DATE_FORMAT(NOW() - INTERVAL 23 HOUR, '%Y-%m-%d %H:00:00') AS s")['s'];
    $rows = db_all(
        "SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:00:00') AS hr, COUNT(*) AS n
         FROM activity_log
         WHERE event_type = 'LOGIN_FAILED' AND created_at >= ?
         GROUP BY hr",
        [$start]
    );
    $by_hour = [];
    foreach ($rows as $row) {
        $by_hour[$row['hr']] = (int) $row['n'];
    }

    $labels = [];
    $counts = [];
    $total = 0;
    $first = strtotime($start);
    for ($i = 0; $i < 24; $i++) {
        $time = $first + $i * 3600;
        $count = $by_hour[date('Y-m-d H:00:00', $time)] ?? 0;
        $labels[] = date('g A', $time);
        $counts[] = $count;
        $total += $count;
    }
    return ['labels' => $labels, 'counts' => $counts, 'total' => $total];
}

// the IPs with the most failed log-ins in the last 24 hours
function monitor_top_ips(int $limit = 5): array
{
    $rows = db_all(
        'SELECT ip_address, failures, is_blocked FROM v_failed_ips_24h
         ORDER BY failures DESC, ip_address LIMIT ' . (int) $limit
    );
    $list = [];
    foreach ($rows as $row) {
        $list[] = [
            'ip'       => $row['ip_address'],
            'failures' => (int) $row['failures'],
            'blocked'  => (int) $row['is_blocked'] === 1,
        ];
    }
    return $list;
}

// flags written by scripts/monitor.php in the last 7 days
function monitor_recent_flags(int $limit = 10): array
{
    $labels = monitor_pattern_labels();
    $rows = db_all(
        "SELECT pattern, target, severity, details, flag_date FROM security_flags
         WHERE flag_date >= CURDATE() - INTERVAL 6 DAY
         ORDER BY flag_date DESC, FIELD(severity, 'high', 'medium'), id DESC
         LIMIT " . (int) $limit
    );
    $list = [];
    foreach ($rows as $row) {
        $note = $row['flag_date'] . ($row['details'] !== null && $row['details'] !== '' ? ' - ' . $row['details'] : '');
        $list[] = [
            'severity' => $row['severity'],
            'pattern'  => $labels[$row['pattern']] ?? $row['pattern'],
            'target'   => $row['target'],
            'note'     => $note,
        ];
    }
    return $list;
}

// the latest events, narrowed by the filters
function monitor_recent_events(array $filters, int $limit = MONITOR_EVENT_LIMIT): array
{
    $where = [];
    $params = [];

    if ($filters['from'] !== '') {
        $where[] = 'created_at >= ?';
        $params[] = $filters['from'] . ' 00:00:00';
    }
    if ($filters['to'] !== '') {
        // up to the end of the chosen day
        $next = DateTime::createFromFormat('!Y-m-d', $filters['to'])->modify('+1 day');
        $where[] = 'created_at < ?';
        $params[] = $next->format('Y-m-d') . ' 00:00:00';
    }
    if ($filters['event'] !== '') {
        $where[] = 'event_type = ?';
        $params[] = $filters['event'];
    }
    if ($filters['username'] !== '') {
        $where[] = "username_typed LIKE ? ESCAPE '!'";
        $params[] = '%' . monitor_like_escape($filters['username']) . '%';
    }
    if ($filters['ip'] !== '') {
        $where[] = "ip_address LIKE ? ESCAPE '!'";
        $params[] = monitor_like_escape($filters['ip']) . '%';
    }

    $sql = 'SELECT event_type, username_typed, ip_address, created_at FROM activity_log'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit;

    $list = [];
    foreach (db_all($sql, $params) as $row) {
        $list[] = [
            'time'     => date('Y-m-d g:i:s A', strtotime($row['created_at'])),
            'event'    => $row['event_type'],
            'username' => $row['username_typed'] ?? '',
            'ip'       => $row['ip_address'],
        ];
    }
    return $list;
}

// everything the page needs, in one array
function monitor_snapshot(array $filters): array
{
    return [
        'generated_at' => date('g:i:s A'),
        'summary'      => monitor_summary(),
        'hourly'       => monitor_hourly_failures(),
        'top_ips'      => monitor_top_ips(5),
        'flags'        => monitor_recent_flags(10),
        'events'       => monitor_recent_events($filters),
    ];
}

// JSON with the tag and ampersand characters escaped, because log data can hold anything a visitor typed (SR-2)
function monitor_json(array $data): string
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
    return $json === false ? '{}' : $json;
}

// ---------------------------------------------------------
// the scan used by scripts/monitor.php (SR-36)
// ---------------------------------------------------------

// returns a list of [pattern, target, severity, details]
function monitor_detect(): array
{
    $found = [];

    // 1. one IP with many failed log-ins, any usernames
    $rows = db_all(
        "SELECT ip_address, COUNT(*) AS n, COUNT(DISTINCT username_typed) AS names
         FROM activity_log
         WHERE event_type = 'LOGIN_FAILED' AND created_at >= NOW() - INTERVAL 24 HOUR
         GROUP BY ip_address
         HAVING COUNT(*) >= ?",
        [MONITOR_IP_FAILURES]
    );
    foreach ($rows as $row) {
        $found[] = [
            'pattern'  => 'ip_over_threshold',
            'target'   => $row['ip_address'],
            'severity' => 'high',
            'details'  => $row['n'] . ' failed log-ins across ' . $row['names'] . ' username(s) in 24 hours',
        ];
    }

    // 2. one username failing from several different IPs
    $rows = db_all(
        "SELECT LOWER(username_typed) AS target, COUNT(DISTINCT ip_address) AS ips, COUNT(*) AS n
         FROM activity_log
         WHERE event_type = 'LOGIN_FAILED' AND created_at >= NOW() - INTERVAL 24 HOUR
           AND username_typed IS NOT NULL AND username_typed <> ''
         GROUP BY LOWER(username_typed)
         HAVING COUNT(DISTINCT ip_address) >= ?",
        [MONITOR_TARGET_IPS]
    );
    foreach ($rows as $row) {
        $found[] = [
            'pattern'  => 'account_targeted',
            'target'   => $row['target'],
            'severity' => 'high',
            'details'  => $row['n'] . ' failed log-ins from ' . $row['ips'] . ' different IPs in 24 hours',
        ];
    }

    // 3. many wrong codes for one account inside 10 minutes (sliding window)
    $rows = db_all(
        "SELECT user_id, UNIX_TIMESTAMP(created_at) AS ts
         FROM activity_log
         WHERE event_type = 'OTP_FAILED' AND user_id IS NOT NULL AND created_at >= NOW() - INTERVAL 24 HOUR
         ORDER BY user_id, created_at"
    );
    $times = [];
    foreach ($rows as $row) {
        $times[$row['user_id']][] = (int) $row['ts'];
    }
    foreach ($times as $user_id => $list) {
        $best = 0;
        $start = 0;
        foreach ($list as $i => $ts) {
            while ($ts - $list[$start] > MONITOR_OTP_WINDOW) {
                $start++;
            }
            $best = max($best, $i - $start + 1);
        }
        if ($best >= MONITOR_OTP_FAILURES) {
            $found[] = [
                'pattern'  => 'otp_guessing',
                'target'   => (string) $user_id,
                'severity' => 'medium',
                'details'  => $best . ' wrong codes within 10 minutes',
            ];
        }
    }

    // 4. a log-in between 12:00 AM and 5:00 AM
    $rows = db_all(
        "SELECT COALESCE(user_id, username_typed, 'unknown') AS target, COUNT(*) AS n, MIN(created_at) AS first_at
         FROM activity_log
         WHERE event_type = 'LOGIN_SUCCESS' AND created_at >= NOW() - INTERVAL 24 HOUR
           AND HOUR(created_at) < " . (int) MONITOR_OFF_HOURS_END . "
         GROUP BY target"
    );
    foreach ($rows as $row) {
        $at = date('g:i A', strtotime($row['first_at']));
        $found[] = [
            'pattern'  => 'off_hours_login',
            'target'   => $row['target'],
            'severity' => 'medium',
            'details'  => $row['n'] > 1
                ? $row['n'] . ' log-ins between 12:00 AM and 5:00 AM, first at ' . $at
                : 'log-in at ' . $at . ' (Philippine time)',
        ];
    }

    return $found;
}

// write the flags. One row per pattern, target and day, so a second run the same day adds nothing (SR-37)
// returns the same list with 'is_new' added to each item
function monitor_save_flags(array $findings): array
{
    foreach ($findings as $i => $item) {
        $saved = db_query(
            'INSERT INTO security_flags (pattern, target, severity, details, flag_date)
             VALUES (?, ?, ?, ?, CURDATE())
             ON DUPLICATE KEY UPDATE id = id',
            [
                $item['pattern'],
                limit_text($item['target'], 100),
                $item['severity'],
                limit_text($item['details'], 255),
            ]
        );
        $findings[$i]['is_new'] = $saved->rowCount() === 1;
    }
    return $findings;
}
