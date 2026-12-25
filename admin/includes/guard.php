<?php
/**
 * guard.php — گارد دسترسی پنل مدیریت (کلید «فقط ادمین‌ها»)
 * Admin access guard — the single entry gate for every admin page.
 *
 * مهم: این فایل باید بلافاصله بعد از bootstrap.php و «قبل از هر منطق POST»
 * در همه صفحات پوشه admin فراخوانی شود تا هیچ اکشنی بدون ورود پردازش نشود.
 *
 * استفاده:
 *   require_once __DIR__ . '/../includes/bootstrap.php';
 *   require_once __DIR__ . '/includes/guard.php';
 *   admin_require();                    // هر مدیر واردشده
 *   admin_require('superadmin');        // فقط مدیر سایت
 */

declare(strict_types=1);

if (!defined('BASE_PATH')) {
    // اگر bootstrap فراخوانی نشده باشد، دستی لود می‌کنیم
    require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
}

/**
 * اعمال دسترسی صفحه / enforce page access
 * @param string|null $role null = هر مدیر واردشده؛ 'superadmin' = فقط مدیر سایت
 */
function admin_require(?string $role = null): void
{
    admin_session_start();
    admin_migrate();

    // ۱) باید وارد شده باشد / must be authenticated
    if (!admin_logged_in()) {
        // نشانی مقصد برای بازگشت پس از ورود / remember destination
        $here = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
        $qs = $_SERVER['QUERY_STRING'] ?? '';
        $_SESSION['admin_return'] = $here . ($qs !== '' ? '?' . $qs : '');

        header('Location: login.php');
        exit;
    }

    // ۲) حساب باید فعال باشد / account must be active
    $u = admin_user();
    $row = null;
    try {
        $row = q_one('SELECT `status`, `role` FROM `' . T('admins') . '` WHERE `id` = ? LIMIT 1', [(int)$u['id']]);
    } catch (Throwable $e) {
        error_log('guard: ' . $e->getMessage());
    }
    if ($row === null || (int)$row['status'] !== 1) {
        // حساب حذف یا غیرفعال شده → خروج اجباری
        $_SESSION['admin_ns']['user'] = null;
        $_SESSION['admin_flash'] = ['err', 'دسترسی شما به پنل مدیریت غیرفعال شده است.'];
        header('Location: login.php');
        exit;
    }

    // ۳) همگام‌سازی نقش از دیتابیس (تغییر نقش بلافاصله اعمال شود) / sync role
    $_SESSION['admin_ns']['user']['role'] = (string)$row['role'];

    // ۴) بررسی نقش لازم / required role check
    if ($role !== null && admin_role() !== $role) {
        http_response_code(403);
        $_SESSION['admin_flash'] = ['err', 'این بخش فقط برای مدیر سایت (سوپر ادمین) قابل دسترسی است.'];
        // صفحه خطای دسترسی قالب‌دار
        global $adminTitle, $adminActive, $adminFlash;
        $adminTitle = 'دسترسی غیرمجاز';
        $adminActive = '';
        $adminFlash = ['err', 'شما اجازه دسترسی به این بخش را ندارید. این صفحه فقط برای «مدیر سایت» فعال است.'];
        require __DIR__ . '/header.php';
        echo '<div class="a-card a-empty"><svg class="ic" viewBox="0 0 24 24"><path d="M12 3 L22 20 H2 Z"/><path d="M12 9.5 V14 M12 16.5 V17.5"/></svg>'
           . '<h3>دسترسی غیرمجاز (۴۰۳)</h3><p>برای مشاهده این بخش باید با حساب «مدیر سایت» وارد شوید.</p>'
           . '<div class="a-actions"><a class="btn btn-dark" href="index.php">بازگشت به داشبورد</a></div></div>';
        require __DIR__ . '/footer.php';
        exit;
    }
}

/** بازگشت به مسیر ذخیره‌شده پس از ورود / post-login redirect target */
function admin_return_to(): string
{
    $r = (string)($_SESSION['admin_return'] ?? '');
    unset($_SESSION['admin_return']);
    // فقط فایل‌های معروف پنل — جلوگیری از open redirect
    if ($r !== '' && preg_match('/^[a-z\-]+\.php(\?[a-zA-Z0-9_=&%\-]*)?$/', $r)) {
        return $r;
    }
    return 'index.php';
}
