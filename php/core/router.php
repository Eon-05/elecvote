<?php
// router: finds the page for a path, checks who may open it, then loads it

// small helpers used by every page

// escape text for HTML output (SR-2)
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

// css and js links get the file time, so the browser never keeps an old copy
function asset(string $path): string
{
    $file = ROOT_PATH . '/public' . $path;
    return $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

// the path part of the URL, without query string or trailing slash
function request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (!is_string($path)) {
        return '/not-a-route';
    }
    $path = rawurldecode($path);
    return $path === '/' ? '/' : rtrim($path, '/');
}

// every valid route: path => [file inside php/, who may open it]
// access: 'public' (anyone), 'guest' (visitors only), 'auth' (any logged-in user),
// or a list of roles
function route_table(): array
{
    return [
        // public
        '/'                    => ['pages/public/landing.php', 'public'],
        '/privacy-notice'      => ['pages/public/privacy-notice.php', 'public'],
        '/captcha'             => ['auth/captcha.php', 'public'],
        '/api/username-check'  => ['api/username-check.php', 'public'],

        // visitors only
        '/register'            => ['auth/register.php', 'guest'],
        '/verify-otp'          => ['auth/verify-otp.php', 'guest'],
        '/login'               => ['auth/login.php', 'guest'],
        '/login-otp'           => ['auth/login-otp.php', 'guest'],
        '/forgot-password'     => ['auth/forgot-password.php', 'guest'],
        '/reset-otp'           => ['auth/reset-otp.php', 'guest'],
        '/change-password'     => ['auth/change-password.php', 'guest'],

        // any logged-in user
        '/logout'              => ['auth/logout.php', 'auth'],
        '/api/file'            => ['api/file.php', 'auth'],

        // Super Admin
        '/super-admin/dashboard'        => ['pages/super-admin/dashboard.php', ['super_admin']],
        '/super-admin/security-monitor' => ['pages/super-admin/security-monitor.php', ['super_admin']],
        '/super-admin/organizations'    => ['pages/super-admin/organizations.php', ['super_admin']],
        '/super-admin/admins'           => ['pages/super-admin/admins.php', ['super_admin']],
        '/super-admin/voters'           => ['pages/super-admin/voters.php', ['super_admin']],
        '/super-admin/settings'         => ['pages/super-admin/settings.php', ['super_admin']],
        '/api/monitor-data'             => ['api/monitor-data.php', ['super_admin']],
        '/api/dashboard-stats' => ['api/dashboard-stats.php', ['super_admin']],

        // Admin
        '/admin/dashboard'     => ['pages/admin/dashboard.php', ['admin']],
        '/admin/elections'     => ['pages/admin/elections.php', ['admin']],
        '/admin/voters'        => ['pages/admin/voters.php', ['admin']],
        '/admin/results'       => ['pages/admin/results.php', ['admin']],
        '/admin/settings'      => ['pages/admin/settings.php', ['admin']],

        // Voter
        '/voter/home'          => ['pages/voter/home.php', ['voter']],
        '/voter/organizations' => ['pages/voter/organizations.php', ['voter']],
        '/voter/elections'     => ['pages/voter/elections.php', ['voter']],
        '/voter/ballot'        => ['pages/voter/ballot.php', ['voter']],
        '/voter/results'       => ['pages/voter/results.php', ['voter']],
        '/voter/settings'      => ['pages/voter/settings.php', ['voter']],

        // Admin and Voter
        '/api/notifications'   => ['api/notifications.php', ['admin', 'voter']],
    ];
}

// show an error page (404, 403, 500) and stop
function show_error_page(int $code, string $title, string $message): never
{
    static $busy = false;

    // if the error page itself fails, fall back to plain text
    if ($busy) {
        echo 'Something went wrong.';
        exit;
    }
    $busy = true;

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);

    $error_code = $code;
    $error_title = $title;
    $error_message = $message;
    require ROOT_PATH . '/php/pages/public/not-found.php';
    exit;
}

// api paths answer with JSON, pages answer with a redirect or an error page
function deny_access(string $path, int $code, string $title, string $message): never
{
    if (str_starts_with($path, '/api/')) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode(['error' => $message]);
        exit;
    }
    if ($code === 401) {
        flash_set('error', 'Please log in to continue.');
        redirect('/login');
    }
    show_error_page($code, $title, $message);
}

function check_access(string $path, $access): void
{
    $user = current_user();

    if ($access === 'public') {
        return;
    }

    if ($access === 'guest') {
        // already logged in: go to your own home page
        if ($user !== null) {
            redirect(home_path_for_role($user['role']));
        }
        return;
    }

    if ($user === null) {
        deny_access($path, 401, 'Log-in required', 'You need to log in to see this.');
    }

    if (is_array($access) && !in_array($user['role'], $access, true)) {
        log_event('ADMIN_ACCESS_DENIED', null, $user['id_number'], 'path: ' . $path);
        deny_access($path, 403, 'Access denied', 'You do not have permission to open this page.');
    }

    send_no_cache_headers();
}

// run the page file in its own scope so its variables don't leak
function load_page(string $file): void
{
    require $file;
}

function dispatch(): void
{
    $path = request_path();
    $routes = route_table();

    if (!isset($routes[$path])) {
        show_error_page(404, 'Page Not Found', 'The page you are looking for does not exist.');
    }

    [$file, $access] = $routes[$path];

    check_access($path, $access);

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_require();
    }

    // a route whose page is not built yet is treated as not found
    $full_path = ROOT_PATH . '/php/' . $file;
    if (!is_file($full_path)) {
        show_error_page(404, 'Page Not Found', 'The page you are looking for does not exist.');
    }

    // background calls (api) must not keep the idle timer alive
    if (!str_starts_with($path, '/api/')) {
        touch_session_activity();
    }

    load_page($full_path);
}
