<?php
/**
 * admin/login.php — ورود مدیر (محدودسازی نرخ + CSRF + هش امن + عیب‌یابی شفاف)
 * Admin login with rate limiting, CSRF and clear diagnostics.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/guard.php';
admin_migrate();

$errors = [];
$flash = isset($_SESSION['admin_flash']) ? $_SESSION['admin_flash'] : null;
unset($_SESSION['admin_flash']);

// اگر نصب کامل نشده باشد، کاربر مستقیماً به نصاب هدایت می‌شود (با مسیر صحیح)
if (!SITE_INSTALLED) {
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (substr($dir, -6) === '/admin') {
        $dir = substr($dir, 0, -6);
    }
    header('Location: ' . rtrim($dir, '/') . '/install/index.php');
    exit;
}

if (admin_logged_in()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_session_start();
    if (!admin_csrf_verify()) {
        $errors[] = 'توکن امنیتی نامعتبر است؛ صفحه را دوباره باز کنید.';
    } elseif (!rate_limit(rate_key('admin-login'), 6, 900)) {
        $errors[] = 'به دلیل تلاش‌های زیاد، ورود موقتاً قفل شده است؛ ۱۵ دقیقه دیگر دوباره تلاش کنید.';
    } else {
        $login = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        try {
            // عیب‌یابی: آیا اصلاً حساب مدیری ثبت شده است؟
            $adminCount = (int)q_val('SELECT COUNT(*) FROM `' . T('admins') . '`', [], 0);
            if ($adminCount === 0) {
                $errors[] = 'هیچ حساب مدیری در دیتابیس ثبت نشده است؛ ویزارد نصب را کامل کنید و سپس وارد شوید.';
            } else {
                $admin = q_one('SELECT * FROM `' . T('admins') . '` WHERE (`username` = ? OR `email` = ?) AND `status` = 1 LIMIT 1',
                    [mb_strtolower($login), mb_strtolower($login)]);
                if (!$admin) {
                    $errors[] = 'نام کاربری یا گذرواژه نادرست است یا حساب غیرفعال شده است.';
                } elseif (!password_verify($password, (string)$admin['password_hash'])) {
                    $errors[] = 'نام کاربری یا گذرواژه نادرست است.';
                } else {
                    if (password_needs_rehash((string)$admin['password_hash'],
                        defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT)) {
                        q('UPDATE `' . T('admins') . '` SET `password_hash` = ? WHERE `id` = ?',
                            [password_hash_secure($password), (int)$admin['id']]);
                    }
                    rate_limit_clear(rate_key('admin-login'));
                    session_regenerate_secure();
                    $_SESSION['admin_ns']['user'] = [
                        'id' => (int)$admin['id'],
                        'username' => $admin['username'],
                        'name' => (string)($admin['name'] ?? ''),
                        'role' => (string)($admin['role'] ?? 'superadmin'),
                        'last_login' => (string)($admin['last_login'] ?? ''),
                    ];
                    q('UPDATE `' . T('admins') . '` SET `last_login` = ? WHERE `id` = ?', [date('Y-m-d H:i:s'), (int)$admin['id']]);
                    header('Location: ' . admin_return_to());
                    exit;
                }
            }
        } catch (Throwable $ex) {
            error_log('admin login: ' . $ex->getMessage());
            $errors[] = 'ارتباط با دیتابیس برقرار نشد یا جدول‌ها ساخته نشده‌اند؛ ویزارد نصب را دوباره اجرا کنید.';
        }
    }
}
?><!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ورود مدیر | پنل مدیریت</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css?v=12">
<link rel="stylesheet" href="../css/admin.css?v=12">
<link rel="stylesheet" href="../css/extra.css?v=12">
<meta name="robots" content="noindex, nofollow">
</head>
<body>
<div class="container">
  <div class="auth-wrap" style="padding:40px 0">
    <div class="auth-col">
      <div class="auth-head">ورود به پنل مدیریت</div>
      <div class="auth-card">
        <?php if ($flash): ?><p class="form-note <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></p><?php endif; ?>
        <?php foreach ($errors as $er): ?><p class="form-note err"><?php echo e($er); ?></p><?php endforeach; ?>
        <form method="post" action="login.php">
          <?php echo admin_csrf_field(); ?>
          <div class="f-field"><label class="f-label">نام کاربری یا ایمیل <span class="req">*</span></label>
            <input class="f-input" type="text" name="username" required maxlength="150" autofocus></div>
          <div class="f-field"><label class="f-label">گذرواژه <span class="req">*</span></label>
            <div class="f-pass"><input class="f-input" type="password" name="password" required>
              <button type="button" class="f-eye" aria-label="show password"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.6 12 C5.4 6.9 8.6 4.9 12 4.9 c3.4 0 6.6 2 9.4 7.1 c-2.8 5.1-6 7.1-9.4 7.1 c-3.4 0-6.6-2-9.4-7.1 Z"/><circle cx="12" cy="12" r="2.7"/></svg></button></div>
          </div>
          <div class="f-end"><button class="btn btn-dark" type="submit">ورود</button></div>
        </form>
        <a class="f-link" href="../index.php">بازگشت به سایت</a>
      </div>
    </div>
  </div>
</div>
<script src="../js/main.js?v=12" defer></script>
</body>
</html>
