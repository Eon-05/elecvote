<?php
// config loader and the database connection (PDO, prepared statements only)

// read a value from config.php, for example config('db.host')
function config(?string $key = null, $default = null)
{
    static $config = null;

    if ($config === null) {
        $file = ROOT_PATH . '/config.php';
        if (!is_file($file)) {
            throw new RuntimeException('config.php is missing');
        }
        $config = require $file;
    }

    if ($key === null) {
        return $config;
    }

    $value = $config;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

// one connection per request
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $c = config('db');
        $dsn = 'mysql:host=' . $c['host'] . ';dbname=' . $c['name'] . ';charset=' . $c['charset'];
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        // same time zone as PHP, so NOW() and created_at match Philippine time
        $zone = new DateTimeZone(config('timezone', 'Asia/Manila'));
        $offset = (new DateTime('now', $zone))->format('P');
        $pdo->exec("SET time_zone = '" . $offset . "'");
    }

    return $pdo;
}

// run a query with ? placeholders
function db_query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

// first row, or null when nothing matches
function db_one(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function db_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll();
}
