<?php
/**
 * admin/profile.php — حساب من (ویرایش نام نمایشی و تغییر گذرواژه)
 * My account: display name + password change (requires current password).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/guard.php';
admin_require();

$flash = null;
$errors = [];
$me = admin_user();
$meRow = q_one('SELECT * FROM `' . T('admins') . '` WHERE `id` = ?', [(int)$me['id']]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_verify()) {
    $mode = $_POST['mode'] ?? '';
    if ($mode === 'profile') {
        $name = req_str($_POST, 'name', 100);
        q('UPDATE `' . T('admins') . '` SET `name` = ? WHERE `id` = ?', [$name, (int)$me['id']]);
        $_SESSION['admin_ns']['user']['name'] = $name;
        $flash = ['ok', 'نام نمایشی به‌روزرسانی شد.'];
        $meRow = q_one('SELECT * FROM `' . T('admins') . '` WHERE `id` = ?', [(int)$me['id']]);
    } elseif ($mode === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if (!password_verify($current, (string)$meRow['password_hash'])) {
            $errors[] = 'گذرواژه فعلی نادرست است.';
        }
        if (!password_is_strong($new)) {
            $errors[] = 'گذرواژه جدید باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.';
        }
        if ($new !== $confirm) {
            $errors[] = 'تکرار گذرواژه جدید مطابقت ندارد.';
        }
        if ($new !== '' && password_verify($new, (string)$meRow['password_hash'])) {
            $errors[] = 'گذرواژه جدید نباید با گذرواژه فعلی یکسان باشد.';
        }
        if (!$errors) {
            q('UPDATE `' . T('admins') . '` SET `password_hash` = ? WHERE `id` = ?',
                [password_hash_secure($new), (int)$me['id']]);
            $flash = ['ok', 'گذرواژه با موفقیت تغییر کرد.'];
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors[] = 'توکن امنیتی نامعتبر است.';
}

$roleLabels = ['superadmin' => 'مدیر سایت', 'admin' => 'ادمین'];
$adminTitle = 'حساب من';
$adminActive = 'profile';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="a-alert err"><?php echo e($er); ?></div><?php endforeach; ?>

<div class="dash-grid">
  <div class="a-card">
    <h3>اطلاعات حساب</h3>
    <table class="a-table">
      <tbody>
        <tr><th>نام کاربری</th><td><?php echo e($meRow['username'] ?? ''); ?></td></tr>
        <tr><th>ایمیل</th><td class="cell-ltr"><?php echo e($meRow['email'] ?? ''); ?></td></tr>
        <tr><th>نقش</th><td><span class="a-badge"><?php echo e($roleLabels[$meRow['role'] ?? 'admin'] ?? 'ادمین'); ?></span></td></tr>
        <tr><th>تاریخ ساخت حساب</th><td><?php echo e(jalali_date_long(substr((string)($meRow['created_at'] ?? ''), 0, 10))); ?></td></tr>
        <tr><th>آخرین ورود</th><td><?php echo $meRow['last_login'] ? e(jalali_date_slash(substr((string)$meRow['last_login'], 0, 10))) : '—'; ?></td></tr>
      </tbody>
    </table>
    <h3 style="margin-top:18px">نام نمایشی</h3>
    <form method="post" action="profile.php">
      <?php echo admin_csrf_field(); ?>
      <input type="hidden" name="mode" value="profile">
      <div class="a-form">
        <div class="full"><label class="a-label">نام نمایشی (در نوار بالای پنل دیده می‌شود)</label>
          <input class="a-input" type="text" name="name" maxlength="100" value="<?php echo e($meRow['name'] ?? ''); ?>"></div>
      </div>
      <div class="a-actions"><button class="btn btn-dark" type="submit">ذخیره نام</button></div>
    </form>
  </div>

  <div class="a-card">
    <h3>تغییر گذرواژه</h3>
    <form method="post" action="profile.php">
      <?php echo admin_csrf_field(); ?>
      <input type="hidden" name="mode" value="password">
      <div class="a-form" style="grid-template-columns:1fr">
        <div><label class="a-label">گذرواژه فعلی *</label>
          <input class="a-input" type="password" name="current_password" required dir="ltr" autocomplete="current-password"></div>
        <div><label class="a-label">گذرواژه جدید *</label>
          <input class="a-input" type="password" name="new_password" required dir="ltr" autocomplete="new-password">
          <div class="a-help">حداقل ۸ کاراکتر، شامل حرف و عدد.</div></div>
        <div><label class="a-label">تکرار گذرواژه جدید *</label>
          <input class="a-input" type="password" name="confirm_password" required dir="ltr" autocomplete="new-password"></div>
      </div>
      <div class="a-actions"><button class="btn btn-dark" type="submit">تغییر گذرواژه</button></div>
    </form>
    <p class="a-help" style="margin-top:14px">گذرواژه‌ها با الگوریتم امن هش می‌شوند و در هیچ بخشی قابل مشاهده نیستند.</p>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
