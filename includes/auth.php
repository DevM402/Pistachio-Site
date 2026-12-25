<?php
/**
 * auth.php — احراز هویت مشتریان (ثبت‌نام، ورود، خروج، بازیابی گذرواژه)
 * Customer authentication: register, login, logout, password reset.
 */

declare(strict_types=1);

/** کاربر جاری (فقط در همان درخواست کش می‌شود) / current customer */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    if (!empty($_SESSION['user_id'])) {
        $user = q_one('SELECT * FROM `' . T('users') . '` WHERE `id` = ? AND `status` = 1 LIMIT 1', [(int)$_SESSION['user_id']]);
        if (!$user) {
            unset($_SESSION['user_id']);
        }
        return $user ?: null;
    }
    // تلاش ورود با کوکی remember-me
    if (SITE_INSTALLED && isset($_COOKIE['psr_remember']) && empty($_GET['noremember'])) {
        $u = remember_login();
        if ($u) {
            session_regenerate_secure();
            $_SESSION['user_id'] = (int)$u['id'];
            $user = $u;
            return $user;
        }
    }
    $user = null;
    return null;
}

function user_logged_in(): bool
{
    return current_user() !== null;
}

/** ثبت‌نام / register — بازگشت [ok, error] */
function auth_register(string $username, string $email, string $password, string $passwordConfirm): array
{
    $username = trim($username);
    $email = trim(mb_strtolower($email));

    if ($username === '' || !preg_match('/^[\p{L}\p{Nd}_.]{3,50}$/u', $username)) {
        return [false, 'نام کاربری باید ۳ تا ۵۰ کاراکتر و شامل حروف، عدد، نقطه یا زیرخط باشد.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [false, 'آدرس ایمیل معتبر نیست.'];
    }
    if (!password_is_strong($password)) {
        return [false, 'گذرواژه باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.'];
    }
    if ($password !== $passwordConfirm) {
        return [false, 'تکرار گذرواژه مطابقت ندارد.'];
    }
    $exists = q_one(
        'SELECT `id` FROM `' . T('users') . '` WHERE `username` = ? OR `email` = ? LIMIT 1',
        [$username, $email]
    );
    if ($exists) {
        return [false, 'این نام کاربری یا ایمیل قبلاً ثبت شده است.'];
    }
    q('INSERT INTO `' . T('users') . '` (`username`, `email`, `password_hash`, `created_at`)
       VALUES (?, ?, ?, ?)', [$username, $email, password_hash_secure($password), date('Y-m-d H:i:s')]);
    return [true, null];
}

/** ورود با نام کاربری یا ایمیل / login — بازگشت [ok, error] */
function auth_login(string $login, string $password, bool $remember): array
{
    $login = trim($login);
    if ($login === '' || $password === '') {
        return [false, 'نام کاربری و گذرواژه را وارد کنید.'];
    }
    // محدودسازی نرخ تلاش: ۱۰ تلاش در ۱۰ دقیقه برای هر IP
    $key = rate_key('login');
    if (!rate_limit($key, 10, 600)) {
        return [false, 'تلاش‌های ناموفق زیاد است؛ لطفاً ۱۰ دقیقه دیگر دوباره امتحان کنید.'];
    }
    $user = q_one(
        'SELECT * FROM `' . T('users') . '` WHERE (`username` = ? OR `email` = ?) AND `status` = 1 LIMIT 1',
        [mb_strtolower($login), mb_strtolower($login)]
    );
    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        // پاسخ یکسان برای نام کاربری اشتباه و گذرواژه اشتباه (جلوگیری از شمارش حساب)
        return [false, 'نام کاربری یا گذرواژه نادرست است.'];
    }
    // بازهش در صورت نیاز / rehash if needed
    if (password_needs_rehash((string)$user['password_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT)) {
        q('UPDATE `' . T('users') . '` SET `password_hash` = ? WHERE `id` = ?',
            [password_hash_secure($password), (int)$user['id']]);
    }
    rate_limit_clear($key);
    session_regenerate_secure();
    $_SESSION['user_id'] = (int)$user['id'];
    if ($remember) {
        remember_issue((int)$user['id']);
    }
    return [true, null];
}

function auth_logout(): void
{
    $u = current_user();
    if ($u) {
        remember_forget((int)$u['id']);
    }
    unset($_SESSION['user_id']);
    session_regenerate_secure();
}

/** درخواست بازیابی گذرواژه / request password reset — بازگشت [ok, error, token] */
function auth_forgot(string $email): array
{
    $email = trim(mb_strtolower($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [false, 'آدرس ایمیل معتبر نیست.', null];
    }
    $key = rate_key('forgot');
    if (!rate_limit($key, 5, 900)) {
        return [false, 'تلاش‌های زیاد؛ کمی بعد دوباره امتحان کنید.', null];
    }
    $user = q_one('SELECT `id`, `username` FROM `' . T('users') . '` WHERE `email` = ? AND `status` = 1 LIMIT 1', [$email]);
    // پیام یکسان در هر دو حالت (افشای وجود حساب رخ نمی‌دهد)
    $msg = 'اگر این ایمیل در سایت ثبت شده باشد، لینک بازیابی برای شما ارسال می‌شود.';
    if (!$user) {
        return [true, $msg, null];
    }
    $token = bin2hex(random_bytes(32));
    q('INSERT INTO `' . T('password_resets') . '` (`user_id`, `token_hash`, `expires_at`)
       VALUES (?, ?, ?)', [(int)$user['id'], hash('sha256', $token), date('Y-m-d H:i:s', time() + 1800)]);
    return [true, $msg, $token];
}

/** تنظیم گذرواژه جدید با توکن / reset password with token */
function auth_reset(string $token, string $password, string $confirm): array
{
    if (!ctype_xdigit($token) || strlen($token) !== 64) {
        return [false, 'لینک بازیابی نامعتبر است.'];
    }
    if (!password_is_strong($password)) {
        return [false, 'گذرواژه باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.'];
    }
    if ($password !== $confirm) {
        return [false, 'تکرار گذرواژه مطابقت ندارد.'];
    }
    $row = q_one(
        'SELECT * FROM `' . T('password_resets') . '` WHERE `token_hash` = ? AND `used` = 0 AND `expires_at` > ? LIMIT 1',
        [hash('sha256', $token), date('Y-m-d H:i:s')]
    );
    if (!$row) {
        return [false, 'لینک بازیابی منقضی یا استفاده شده است.'];
    }
    q('UPDATE `' . T('users') . '` SET `password_hash` = ? WHERE `id` = ?',
        [password_hash_secure($password), (int)$row['user_id']]);
    q('UPDATE `' . T('password_resets') . '` SET `used` = 1 WHERE `id` = ?', [(int)$row['id']]);
    return [true, 'گذرواژه با موفقیت تغییر کرد؛ اکنون می‌توانید وارد شوید.'];
}

/** آدرس صفحه حساب بر اساس وضعیت ورود / account URL */
function account_url(): string
{
    global $LANG;
    if (user_logged_in()) {
        return 'dashboard.php' . ($LANG === 'en' ? '?lang=en' : '');
    }
    return $LANG === 'en' ? 'account-en.php' : 'account.php';
}

/** آدرس صفحه اصلی بر اساس زبان / home URL */
function home_url(): string
{
    global $LANG;
    return $LANG === 'en' ? 'index-en.php' : 'index.php';
}

/** آدرس معادل زبان دیگر برای صفحه فعلی / language switch target */
function lang_switch_url(string $targetLang): string
{
    global $LANG_SWITCH;
    return $LANG_SWITCH[$targetLang] ?? ($targetLang === 'en' ? 'index-en.php' : 'index.php');
}
