<?php
/**
 * admin/admins.php — مدیریت حساب‌های مدیر (فقط مدیر سایت / superadmin)
 * Admin accounts management — restricted to the site manager (superadmin).
 *
 * امنیت:
 *  - دسترسی با admin_require('superadmin') کنترل می‌شود
 *  - آخرین سوپر ادمین و حساب خودش حذف‌پذیر نیستند
 *  - گذرواژه‌ها با Argon2id/bcrypt هش می‌شوند
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/guard.php';
admin_require('superadmin');

$flash = null;
$errors = [];
$me = admin_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_verify()) {
        $errors[] = 'توکن امنیتی نامعتبر است.';
    } else {
        $mode = $_POST['mode'] ?? '';
        if ($mode === 'delete') {
            $id = req_int($_POST, 'id', 0);
            if ($id === (int)$me['id']) {
                $errors[] = 'حساب خودتان قابل حذف نیست.';
            } else {
                $row = q_one('SELECT `role` FROM `' . T('admins') . '` WHERE `id` = ?', [$id]);
                if (!$row) {
                    $errors[] = 'حساب یافت نشد.';
                } else {
                    $superCount = (int)q_val('SELECT COUNT(*) FROM `' . T('admins') . '` WHERE `role` = \'superadmin\' AND `status` = 1', [], 0);
                    if ($row['role'] === 'superadmin' && $superCount <= 1) {
                        $errors[] = 'آخرین «مدیر سایت» قابل حذف نیست؛ ابتدا یک سوپر ادمین دیگر بسازید.';
                    } else {
                        q('DELETE FROM `' . T('admins') . '` WHERE `id` = ?', [$id]);
                        $flash = ['ok', 'حساب مدیر حذف شد.'];
                    }
                }
            }
        } elseif ($mode === 'toggle') {
            $id = req_int($_POST, 'id', 0);
            if ($id === (int)$me['id']) {
                $errors[] = 'حساب خودتان قابل غیرفعال‌سازی نیست.';
            } else {
                $row = q_one('SELECT `role`, `status` FROM `' . T('admins') . '` WHERE `id` = ?', [$id]);
                if ($row) {
                    $superCount = (int)q_val('SELECT COUNT(*) FROM `' . T('admins') . '` WHERE `role` = \'superadmin\' AND `status` = 1', [], 0);
                    if ($row['role'] === 'superadmin' && $superCount <= 1 && (int)$row['status'] === 1) {
                        $errors[] = 'آخرین «مدیر سایت» فعال قابل غیرفعال‌سازی نیست.';
                    } else {
                        q('UPDATE `' . T('admins') . '` SET `status` = ? WHERE `id` = ?', [(int)$row['status'] === 1 ? 0 : 1, $id]);
                        $flash = ['ok', 'وضعیت حساب تغییر کرد.'];
                    }
                }
            }
        } elseif ($mode === 'save') {
            $id = req_int($_POST, 'id', 0);
            $username = trim(mb_strtolower(req_str($_POST, 'username', 50)));
            $email = trim(mb_strtolower(req_str($_POST, 'email', 150)));
            $name = req_str($_POST, 'name', 100);
            $role = (string)($_POST['role'] ?? 'admin') === 'superadmin' ? 'superadmin' : 'admin';
            $password = (string)($_POST['password'] ?? '');
            $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

            if (!preg_match('/^[a-z0-9_.]{3,50}$/', $username)) {
                $errors[] = 'نام کاربری باید ۳ تا ۵۰ کاراکتر لاتین، عدد، نقطه یا زیرخط باشد.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'ایمیل معتبر نیست.';
            }
            $dupe = q_one('SELECT `id` FROM `' . T('admins') . '` WHERE (`username` = ? OR `email` = ?) AND `id` <> ? LIMIT 1',
                [$username, $email, $id]);
            if ($dupe) {
                $errors[] = 'این نام کاربری یا ایمیل قبلاً ثبت شده است.';
            }
            // محافظت از آخرین سوپر ادمین هنگام تغییر نقش
            if ($id) {
                $row = q_one('SELECT `role` FROM `' . T('admins') . '` WHERE `id` = ?', [$id]);
                if ($row && $row['role'] === 'superadmin' && $role !== 'superadmin') {
                    $superCount = (int)q_val('SELECT COUNT(*) FROM `' . T('admins') . '` WHERE `role` = \'superadmin\' AND `status` = 1', [], 0);
                    if ($superCount <= 1) {
                        $errors[] = 'حداقل یک «مدیر سایت» باید وجود داشته باشد؛ نقش این حساب قابل تغییر نیست.';
                    }
                }
            }
            if ($password !== '' && !password_is_strong($password)) {
                $errors[] = 'گذرواژه باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.';
            }
            if ($password !== '' && $password !== $passwordConfirm) {
                $errors[] = 'تکرار گذرواژه مطابقت ندارد.';
            }
            if ($id === (int)$me['id'] && $role !== 'superadmin') {
                $errors[] = 'نقش حساب خودتان قابل تغییر نیست.';
            }

            if (!$errors) {
                if ($id) {
                    q('UPDATE `' . T('admins') . '` SET `username` = ?, `email` = ?, `name` = ?, `role` = ? WHERE `id` = ?',
                        [$username, $email, $name, $role, $id]);
                    if ($password !== '') {
                        q('UPDATE `' . T('admins') . '` SET `password_hash` = ? WHERE `id` = ?',
                            [password_hash_secure($password), $id]);
                    }
                    $flash = ['ok', 'حساب مدیر ویرایش شد.'];
                } else {
                    if ($password === '') {
                        $errors[] = 'برای حساب جدید، گذرواژه الزامی است.';
                    } else {
                        q('INSERT INTO `' . T('admins') . '` (`username`, `email`, `name`, `password_hash`, `role`, `status`, `created_at`)
                           VALUES (?, ?, ?, ?, ?, 1, ?)',
                            [$username, $email, $name, password_hash_secure($password), $role, date('Y-m-d H:i:s')]);
                        $flash = ['ok', 'حساب مدیر جدید ساخته شد.'];
                    }
                }
            }
        }
    }
}

$editing = null;
$editId = req_int($_GET, 'edit', 0);
if ($editId) {
    $editing = q_one('SELECT * FROM `' . T('admins') . '` WHERE `id` = ?', [$editId]);
}
$rows = q_all('SELECT `id`, `username`, `email`, `name`, `role`, `status`, `created_at`, `last_login` FROM `' . T('admins') . '` ORDER BY `role` DESC, `id`');

$roleLabels = ['superadmin' => 'مدیر سایت', 'admin' => 'ادمین'];
$adminTitle = 'مدیریت مدیران';
$adminActive = 'admins';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="a-alert err"><?php echo e($er); ?></div><?php endforeach; ?>

<div class="a-card">
  <h3><?php echo $editing ? 'ویرایش حساب مدیر' : 'افزودن حساب مدیر'; ?></h3>
  <div class="a-help" style="margin-bottom:14px">
    <b>مدیر سایت (سوپر ادمین):</b> دسترسی کامل شامل مدیریت مدیران و تنظیمات سایت.
    <b>ادمین:</b> مدیریت فروشگاه و محتوا، بدون دسترسی به مدیریت مدیران و تنظیمات.
  </div>
  <form method="post" action="admins.php<?php echo $editing ? '?edit=' . (int)$editing['id'] : ''; ?>">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="save">
    <input type="hidden" name="id" value="<?php echo (int)($editing['id'] ?? 0); ?>">
    <div class="a-form">
      <div><label class="a-label">نام کاربری *</label><input class="a-input" type="text" name="username" required maxlength="50" dir="ltr" value="<?php echo e($editing['username'] ?? ''); ?>"></div>
      <div><label class="a-label">ایمیل *</label><input class="a-input" type="email" name="email" required maxlength="150" dir="ltr" value="<?php echo e($editing['email'] ?? ''); ?>"></div>
      <div><label class="a-label">نام نمایشی</label><input class="a-input" type="text" name="name" maxlength="100" value="<?php echo e($editing['name'] ?? ''); ?>"></div>
      <div><label class="a-label">نقش *</label>
        <select class="a-select" name="role">
          <option value="superadmin"<?php echo ($editing['role'] ?? '') === 'superadmin' ? ' selected' : ''; ?>>مدیر سایت (دسترسی کامل)</option>
          <option value="admin"<?php echo ($editing['role'] ?? 'admin') === 'admin' ? ' selected' : ''; ?>>ادمین (بدون مدیریت مدیران/تنظیمات)</option>
        </select></div>
      <div><label class="a-label">گذرواژه<?php echo $editing ? ' (برای تغییر پر کنید)' : ' *'; ?></label>
        <input class="a-input" type="password" name="password" maxlength="100" dir="ltr" autocomplete="new-password" <?php echo $editing ? '' : 'required'; ?>></div>
      <div><label class="a-label">تکرار گذرواژه</label>
        <input class="a-input" type="password" name="password_confirm" maxlength="100" dir="ltr" autocomplete="new-password"></div>
    </div>
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">ذخیره</button>
      <?php if ($editing): ?><a class="btn btn-outline" href="admins.php">انصراف</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="a-card">
  <h3>حساب‌های مدیر (<?php echo fa_num(count($rows)); ?>)</h3>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>نام کاربری</th><th>نام</th><th>ایمیل</th><th>نقش</th><th>وضعیت</th><th>آخرین ورود</th><th>عملیات</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $isMe = (int)$r['id'] === (int)$me['id']; ?>
      <tr>
        <td><?php echo e($r['username']); ?> <?php echo $isMe ? '<span class="a-badge blue">شما</span>' : ''; ?></td>
        <td><?php echo e($r['name'] ?: '—'); ?></td>
        <td class="cell-ltr"><?php echo e($r['email']); ?></td>
        <td><span class="a-badge <?php echo $r['role'] === 'superadmin' ? '' : 'gray'; ?>"><?php echo e($roleLabels[$r['role']] ?? $r['role']); ?></span></td>
        <td>
          <?php if (!$isMe): ?>
          <form method="post" style="display:inline"><?php echo admin_csrf_field(); ?>
            <input type="hidden" name="mode" value="toggle">
            <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
            <button type="submit" class="act-link">
              <?php echo (int)$r['status'] === 1 ? '<span class="a-badge">فعال</span>' : '<span class="a-badge err">غیرفعال</span>'; ?>
            </button>
          </form>
          <?php else: ?>
          <?php echo (int)$r['status'] === 1 ? '<span class="a-badge">فعال</span>' : '<span class="a-badge err">غیرفعال</span>'; ?>
          <?php endif; ?>
        </td>
        <td><?php echo $r['last_login'] ? e(jalali_date_slash(substr((string)$r['last_login'], 0, 10))) : '—'; ?></td>
        <td style="white-space:nowrap">
          <a href="admins.php?edit=<?php echo (int)$r['id']; ?>">ویرایش</a>
          <?php if (!$isMe): ?>
          · <a href="admins.php?delete=<?php echo (int)$r['id']; ?>" class="act-link danger js-confirm" data-confirm="حساب این مدیر حذف شود؟">حذف</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="a-help" style="margin-top:10px">حساب‌های غیرفعال هنگام ورود پیام «دسترسی غیرفعال» می‌گیرند و به هیچ بخشی از پنل دسترسی ندارند.</p>
</div>

<?php if (req_int($_GET, 'delete', 0) && !($errors)): ?>
<div class="a-card">
  <h3>حذف حساب مدیر</h3>
  <p style="margin-bottom:14px">آیا از حذف این حساب مطمئن هستید؟</p>
  <form method="post" action="admins.php">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="delete">
    <input type="hidden" name="id" value="<?php echo req_int($_GET, 'delete', 0); ?>">
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">بله، حذف شود</button>
      <a class="btn btn-outline" href="admins.php">انصراف</a>
    </div>
  </form>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
