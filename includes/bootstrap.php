<?php
/**
 * bootstrap.php — نقطه شروع مشترک همه صفحه‌ها
 * Common bootstrap for every front/admin page.
 *
 * امنیت: هدرهای امنیتی، سشن سخت‌گیرانه، مدیریت خطاها
 * Security: security headers, hardened session, error handling
 */

declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// ---------- پیکربندی / Configuration ----------
if (!defined('APP_CONFIGURED')) {
    $configFile = BASE_PATH . '/config.php';
    if (is_file($configFile)) {
        $PS_CONFIG = require $configFile;
        define('APP_CONFIGURED', true);
    } else {
        // اگر نصب نشده باشد، کاربر به ویزارد هدایت می‌شود
        define('APP_CONFIGURED', false);
        $PS_CONFIG = require BASE_PATH . '/config.sample.php';
    }
}

define('APP_ENV',    (string)($PS_CONFIG['app']['env'] ?? 'production'));
define('APP_KEY',    (string)($PS_CONFIG['app']['key'] ?? ''));
define('DB_PREFIX',  (string)($PS_CONFIG['db']['prefix'] ?? 'ps_'));
define('SITE_INSTALLED', APP_CONFIGURED && APP_KEY !== '' && APP_KEY !== 'CHANGE-ME-random-64-hex');

// ---------- خطاها / Errors ----------
ini_set('display_errors', APP_ENV === 'development' ? '1' : '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
date_default_timezone_set((string)($PS_CONFIG['app']['timezone'] ?? 'Asia/Tehran'));

// ---------- سشن سخت‌گیرانه / Hardened session ----------
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == '443')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', $https ? '1' : '0');
    ini_set('session.gc_maxlifetime', '7200');

    session_name('psess');
    session_start();
}

// ---------- هدرهای امنیتی / Security headers ----------
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('X-XSS-Protection: 0'); // در مرورگرهای مدرن منسوخ؛ CSP وظیفه را بر عهده دارد
    header('Content-Security-Policy: '
        . "default-src 'self'; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com data:; "
        . "img-src 'self' data:; "
        . "script-src 'self'; "
        . "connect-src 'self'; "
        . "form-action 'self'; "
        . "frame-ancestors 'self'; "
        . "base-uri 'self'");
    header_remove('X-Powered-By');
    header_remove('Server');
}

// ---------- بارگذاری کلاس‌ها/توابع / Load helpers ----------
require_once BASE_PATH . '/includes/helpers.php';
require_once BASE_PATH . '/includes/security.php';
require_once BASE_PATH . '/includes/db.php';
require_once BASE_PATH . '/includes/settings.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/cartlib.php';
require_once BASE_PATH . '/includes/coupons.php';
require_once BASE_PATH . '/includes/seo.php';

// اگر سایت نصب نشده باشد همه مسیرها به نصاب می‌روند (به‌جز خود نصاب)
if (!SITE_INSTALLED) {
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $allowed = ['install.php', '404.php', 'robots.txt.php'];
    if (!in_array($script, $allowed, true) && strpos($script, 'install') !== 0) {
        // مسیر نسبی صحیح نسبت به ریشه سایت — حتی وقتی از پوشه admin فراخوانی شده است
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        if (substr($dir, -6) === '/admin') {
            $dir = substr($dir, 0, -6);
        }
        header('Location: ' . rtrim($dir, '/') . '/install/index.php');
        exit;
    }
}
