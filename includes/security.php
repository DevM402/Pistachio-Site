<?php
/**
 * security.php — CSRF، خروجی امن، محدودسازی نرخ، کوکی «مرا به خاطر بسپار»
 * CSRF tokens, safe output, rate limiting, remember-me cookie tokens.
 */

declare(strict_types=1);

/** خروجی امن HTML / escape for HTML output */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** خروجی امن برای attribute جاوااسکریپت / escape for JS context */
function ejs(?string $value): string
{
    return json_encode((string)$value, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

// ------------------- CSRF -------------------

/** توکن CSRF فرم فعلی / CSRF token for current session */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** فیلد مخفی CSRF / hidden input for forms */
function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

/** اعتبارسنجی CSRF روی همه POSTها / validate CSRF on POST requests */
function csrf_verify(): bool
{
    $sent = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $known = $_SESSION['csrf'] ?? '';
    return is_string($sent) && $known !== ''
        && strlen($sent) === 64
        && hash_equals($known, $sent);
}

/** توقف درخواست بدون CSRF / abort when CSRF invalid */
function csrf_require(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify()) {
        http_response_code(419);
        exit('درخواست نامعتبر است. / Invalid CSRF token.');
    }
}

// ------------------- Rate limiting (DB) -------------------

/**
 * ثبت تلاش و بررسی سقف مجاز / register attempt & check throttle
 * بازگشت: true یعنی مجاز است / true = allowed
 */
function rate_limit(string $key, int $maxAttempts, int $decaySeconds): bool
{
    try {
        $pdo = db();
        $now = time();
        $windowStart = date('Y-m-d H:i:s', $now - $decaySeconds);

        $st = $pdo->prepare('SELECT COUNT(*) AS c FROM `' . T('login_attempts') . '`
            WHERE `attempt_key` = ? AND `attempted_at` > ?');
        $st->execute([$key, $windowStart]);
        $count = (int)($st->fetch()['c'] ?? 0);

        if ($count >= $maxAttempts) {
            return false;
        }
        $st = $pdo->prepare('INSERT INTO `' . T('login_attempts') . '` (`attempt_key`, `ip`, `attempted_at`) VALUES (?, ?, ?)');
        $st->execute([$key, $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', date('Y-m-d H:i:s', $now)]);
        return true;
    } catch (Throwable $e) {
        error_log('rate_limit: ' . $e->getMessage());
        return true; // در خطای دیتابیس بسته‌تر از حد رفتار نکنیم
    }
}

/** پاک‌سازی تلاش‌های قدیمی / prune old attempts */
function rate_limit_clear(string $key): void
{
    try {
        db()->prepare('DELETE FROM `' . T('login_attempts') . '` WHERE `attempt_key` = ?')
            ->execute([$key]);
    } catch (Throwable $e) {
        error_log('rate_limit_clear: ' . $e->getMessage());
    }
}

/** کلید نرخ بر اساس IP / rate key based on IP */
function rate_key(string $action): string
{
    return $action . '|' . ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

// ------------------- Remember-me cookie -------------------

function remember_cookie_name(): string
{
    return 'psr_remember';
}

/** صدور کوکی remember-me با الگوی selector:validator / issue remember-me cookie */
function remember_issue(int $userId, int $days = 30): void
{
    $selector = bin2hex(random_bytes(9));
    $validator = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + $days * 86400);

    db()->prepare('UPDATE `' . T('users') . '` SET `remember_selector` = ?, `remember_validator` = ?, `remember_expires` = ? WHERE `id` = ?')
        ->execute([$selector, hash('sha256', $validator), $expires, $userId]);

    setcookie(remember_cookie_name(), $selector . ':' . $validator, [
        'expires'  => time() + $days * 86400,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}

/** حذف کوکی و رکورد / clear remember-me */
function remember_forget(int $userId): void
{
    db()->prepare('UPDATE `' . T('users') . '` SET `remember_selector` = NULL, `remember_validator` = NULL, `remember_expires` = NULL WHERE `id` = ?')
        ->execute([$userId]);
    setcookie(remember_cookie_name(), '', ['expires' => time() - 3600, 'path' => '/']);
}

/** تلاش ورود خودکار با کوکی / auto-login attempt via cookie */
function remember_login(): ?array
{
    $raw = $_COOKIE[remember_cookie_name()] ?? '';
    if (!is_string($raw) || substr_count($raw, ':') !== 1) {
        return null;
    }
    [$selector, $validator] = explode(':', $raw);
    if (!ctype_xdigit($selector) || !ctype_xdigit($validator) || strlen($validator) !== 64) {
        return null;
    }
    $st = db()->prepare('SELECT * FROM `' . T('users') . '` WHERE `remember_selector` = ? AND `status` = 1 LIMIT 1');
    $st->execute([$selector]);
    $user = $st->fetch();
    if (!$user || !$user['remember_validator']) {
        return null;
    }
    if (strtotime((string)$user['remember_expires']) < time()
        || !hash_equals((string)$user['remember_validator'], hash('sha256', $validator))) {
        return null;
    }
    return $user;
}

// ------------------- هش گذرواژه / password hashing -------------------

function password_hash_secure(string $plain): string
{
    if (defined('PASSWORD_ARGON2ID')) {
        return password_hash($plain, PASSWORD_ARGON2ID);
    }
    return password_hash($plain, PASSWORD_BCRYPT);
}

/** قدرت گذرواژه / password strength check */
function password_is_strong(string $plain): bool
{
    return strlen($plain) >= 8
        && preg_match('/[A-Za-z]/u', $plain)
        && preg_match('/\d/u', $plain);
}

// ------------------- آپلود امن / secure upload -------------------

/**
 * ذخیره امن تصویر محصول/مقاله / secure image upload
 * بازگشت نام فایل یا null / returns filename or null
 */
function image_store(array $file, string $subDir = 'products', int $maxBytes = 4194304): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($file['size'] ?? 0) > $maxBytes || ($file['size'] ?? 0) <= 0) {
        return null;
    }
    $tmp = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmp)) {
        return null;
    }
    // بررسی نوع واقعی فایل / real MIME check
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp) ?: '';
    if (!isset($allowed[$mime])) {
        return null;
    }
    // بررسی فایل واقعاً تصویر است / real image check
    if (@getimagesize($tmp) === false) {
        return null;
    }
    $dir = BASE_PATH . '/uploads/' . $subDir;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($tmp, $dir . '/' . $name)) {
        return null;
    }
    @chmod($dir . '/' . $name, 0644);
    return $name;
}

// ------------------- نشست ادمین / admin session -------------------

/** جدا کردن فضای نشست ادمین / separate admin session namespace */
function admin_session_start(): void
{
    if (empty($_SESSION['admin_ns'])) {
        $_SESSION['admin_ns'] = ['user' => null, 'csrf' => bin2hex(random_bytes(32))];
    }
}

function admin_csrf_token(): string
{
    admin_session_start();
    return $_SESSION['admin_ns']['csrf'];
}

function admin_csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(admin_csrf_token()) . '">';
}

function admin_csrf_verify(): bool
{
    admin_session_start();
    $sent = $_POST['_token'] ?? '';
    $known = $_SESSION['admin_ns']['csrf'];
    return is_string($sent) && hash_equals($known, $sent);
}

function admin_logged_in(): bool
{
    admin_session_start();
    return !empty($_SESSION['admin_ns']['user']['id']);
}

function admin_user(): ?array
{
    admin_session_start();
    return $_SESSION['admin_ns']['user'] ?? null;
}

/** نقش مدیر جاری: superadmin (مدیر سایت) یا admin (ادمین) / current admin role */
function admin_role(): string
{
    $u = admin_user();
    return (string)($u['role'] ?? 'admin') === 'superadmin' ? 'superadmin' : 'admin';
}

function admin_is_superadmin(): bool
{
    return admin_role() === 'superadmin';
}

/**
 * مهاجرت امن جدول مدیران: ستون‌های role و status در صورت نبود اضافه می‌شوند
 * Safe migration for the admins table (adds role & status columns when missing).
 */
function admin_migrate(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        $cols = q_all('SHOW COLUMNS FROM `' . T('admins') . '`');
        $names = array_column($cols, 'Field');
        if (!in_array('role', $names, true)) {
            q('ALTER TABLE `' . T('admins') . '` ADD COLUMN `role` VARCHAR(20) NOT NULL DEFAULT \'superadmin\'');
        }
        if (!in_array('status', $names, true)) {
            q('ALTER TABLE `' . T('admins') . '` ADD COLUMN `status` TINYINT NOT NULL DEFAULT 1');
        }
    } catch (Throwable $e) {
        error_log('admin_migrate: ' . $e->getMessage());
    }
}

/**
 * تلاش ورود مدیر از فرم عمومی حساب (account.php) / attempt admin login from the public account form
 *
 * منطق: اگر «نام کاربری/ایمیل» با یک حساب فعالِ مدیر مطابقت داشت، ورود ادمین انجام می‌شود؛
 * در غیر این صورت [false, null] برمی‌گردد تا مسیر عادی ورود مشتری ادامه یابد.
 * نکته: مشتری‌های عادی هیچ تلاشی از سهمیه «admin-login» مصرف نمی‌کنند.
 *
 * بازگشت / returns:
 *   [true,  null]   → ورود موفق؛ نشست ادمین ساخته شد → مقصد: admin/index.php
 *   [false, string] → خطای قابل نمایش (مثلاً قفل موقت) → نمایش پیام
 *   [false, null]   → این مشخصات مدیر نیستند یا گذرواژه مدیر اشتباه است → ادامه با ورود مشتری
 */
function admin_auth_login(string $login, string $password): array
{
    $login = trim($login);
    if ($login === '' || $password === '') {
        return [false, null];
    }
    // اطمینان از وجود ستون‌های role و status در نصب‌های قدیمی‌تر
    admin_migrate();

    try {
        $admin = q_one(
            'SELECT * FROM `' . T('admins') . '` WHERE (`username` = ? OR `email` = ?) AND `status` = 1 LIMIT 1',
            [mb_strtolower($login), mb_strtolower($login)]
        );
    } catch (Throwable $ex) {
        error_log('admin_auth_login: ' . $ex->getMessage());
        return [false, null];
    }

    // هیچ مدیری با این نام کاربری/ایمیل ثبت نشده است → مسیر مشتری ادامه یابد
    if (!$admin) {
        return [false, null];
    }

    // از اینجا به بعد این یک «تلاش ورود مدیر» است → محدودسازی نرخ (۶ تلاش در ۱۵ دقیقه)
    $key = rate_key('admin-login');
    if (!rate_limit($key, 6, 900)) {
        return [false, 'به دلیل تلاش‌های زیاد، ورود مدیر موقتاً قفل شده است؛ ۱۵ دقیقه دیگر دوباره تلاش کنید.'];
    }

    // گذرواژه مدیر اشتباه است → شاید یک مشتری هم‌نام باشد؛ مسیر مشتری ادامه یابد
    if (!password_verify($password, (string)$admin['password_hash'])) {
        return [false, null];
    }

    // بازهش در صورت نیاز / rehash if needed
    if (password_needs_rehash((string)$admin['password_hash'],
        defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT)) {
        q('UPDATE `' . T('admins') . '` SET `password_hash` = ? WHERE `id` = ?',
            [password_hash_secure($password), (int)$admin['id']]);
    }

    rate_limit_clear($key);
    session_regenerate_secure();
    admin_session_start();
    $_SESSION['admin_ns']['user'] = [
        'id'         => (int)$admin['id'],
        'username'   => (string)$admin['username'],
        'name'       => (string)($admin['name'] ?? ''),
        'role'       => (string)($admin['role'] ?? 'superadmin'),
        'last_login' => (string)($admin['last_login'] ?? ''),
    ];
    // تازه‌سازی توکن CSRF پنل پس از ورود / rotate admin CSRF token after login
    $_SESSION['admin_ns']['csrf'] = bin2hex(random_bytes(32));
    q('UPDATE `' . T('admins') . '` SET `last_login` = ? WHERE `id` = ?',
        [date('Y-m-d H:i:s'), (int)$admin['id']]);
    return [true, null];
}

/** بازچرخانی شناسه سشن پس از ورود / rotate session id after login */
function session_regenerate_secure(): void
{
    session_regenerate_id(true);
}
