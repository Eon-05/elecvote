<?php
// front controller: every request comes through here

define('ROOT_PATH', dirname(__DIR__));

// buffer the output so an error page can replace a half-built page
ob_start();

require ROOT_PATH . '/php/core/logger.php';
require ROOT_PATH . '/php/core/database.php';
require ROOT_PATH . '/php/core/security-headers.php';
require ROOT_PATH . '/php/core/session.php';
require ROOT_PATH . '/php/core/csrf.php';
require ROOT_PATH . '/php/core/router.php';
require ROOT_PATH . '/php/core/validation.php';
require ROOT_PATH . '/php/core/crypto.php';
require ROOT_PATH . '/php/core/mailer.php';
require ROOT_PATH . '/php/core/otp.php';
require ROOT_PATH . '/php/core/lockout.php';

register_error_handlers();
date_default_timezone_set(config('timezone', 'Asia/Manila'));
send_security_headers();
start_secure_session();
dispatch();
