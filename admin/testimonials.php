<?php
/**
 * admin/testimonials.php — مدیریت نظرات نمایشی صفحه «درباره ما»
 * Testimonials CRUD (customer quotes shown on the About page).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/guard.php';
admin_require();

$flash = null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_verify()) {
        $errors[] = 'توکن امنیتی نامعتبر است.';
    } else {
        $mode = $_POST['mode'] ?? '';
        if ($mode === 'delete') {
            q('DELETE FROM `' . T('testimonials') . '` WHERE `id` = ?', [req_int($_POST, 'id', 0)]);
            $flash = ['ok', 'نظر نمایشی حذف شد.'];
        } elseif ($mode === 'save') {
            $id = req_int($_POST, 'id', 0);
            $nameFa = req_str($_POST, 'name_fa', 100);
            $nameEn = req_str($_POST, 'name_en', 100);
            $roleFa = req_str($_POST, 'role_fa', 100);
            $roleEn = req_str($_POST, 'role_en', 100);
            $bodyFa = req_str($_POST, 'body_fa', 600);
            $bodyEn = req_str($_POST, 'body_en', 600);
            $stars = min(5, max(1, req_int($_POST, 'stars', 5)));
            $sort = req_int($_POST, 'sort_order', 0);
            $status = (string)($_POST['status'] ?? '1') === '0' ? 0 : 1;

            if (mb_strlen($nameFa) < 2 || mb_strlen($nameEn) < 2) $errors[] = 'نام فارسی و انگلیسی الزامی است.';
            if (mb_strlen($bodyFa) < 5 || mb_strlen($bodyEn) < 5) $errors[] = 'متن نظر فارسی و انگلیسی الزامی است.';
            $avatar = null;
            if (!empty($_FILES['avatar']['name'])) {
                $avatar = image_store($_FILES['avatar'], 'testimonials');
                if (!$avatar) $errors[] = 'تصویر چهره نامعتبر است (فقط jpg/png/webp تا ۴ مگابایت).';
            }
            if (!$errors) {
                if ($id) {
                    $sets = '`name_fa` = ?, `name_en` = ?, `role_fa` = ?, `role_en` = ?, `body_fa` = ?, `body_en` = ?, `stars` = ?, `sort_order` = ?, `status` = ?';
                    $params = [$nameFa, $nameEn, $roleFa, $roleEn, $bodyFa, $bodyEn, $stars, $sort, $status];
                    if ($avatar) {
                        $sets .= ', `avatar` = ?';
                        $params[] = $avatar;
                    }
                    $params[] = $id;
                    q("UPDATE `" . T('testimonials') . "` SET $sets WHERE `id` = ?", $params);
                    $flash = ['ok', 'نظر نمایشی ویرایش شد.'];
                } else {
                    q('INSERT INTO `' . T('testimonials') . '`
                        (`name_fa`, `name_en`, `role_fa`, `role_en`, `avatar`, `stars`, `body_fa`, `body_en`, `sort_order`, `status`)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        [$nameFa, $nameEn, $roleFa, $roleEn, $avatar, $stars, $bodyFa, $bodyEn, $sort, $status]);
                    $flash = ['ok', 'نظر نمایشی جدید اضافه شد.'];
                }
            }
        }
    }
}

$editing = null;
$editId = req_int($_GET, 'edit', 0);
if ($editId) {
    $editing = q_one('SELECT * FROM `' . T('testimonials') . '` WHERE `id` = ?', [$editId]);
}
$rows = q_all('SELECT * FROM `' . T('testimonials') . '` ORDER BY `sort_order`, `id`');

$adminTitle = 'نظرات نمایشی';
$adminActive = 'testimonials';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="a-alert err"><?php echo e($er); ?></div><?php endforeach; ?>

<div class="a-card">
  <h3><?php echo $editing ? 'ویرایش نظر نمایشی' : 'افزودن نظر نمایشی'; ?></h3>
  <p class="a-help" style="margin-bottom:14px">این نظرات در بخش «مشتریان درباره ما می‌گویند» صفحه درباره ما نمایش داده می‌شوند.</p>
  <form method="post" action="testimonials.php<?php echo $editing ? '?edit=' . (int)$editing['id'] : ''; ?>" enctype="multipart/form-data">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="save">
    <input type="hidden" name="id" value="<?php echo (int)($editing['id'] ?? 0); ?>">
    <div class="a-form">
      <div><label class="a-label">نام فارسی *</label><input class="a-input" type="text" name="name_fa" required maxlength="100" value="<?php echo e($editing['name_fa'] ?? ''); ?>"></div>
      <div><label class="a-label">نام انگلیسی *</label><input class="a-input" type="text" name="name_en" required maxlength="100" value="<?php echo e($editing['name_en'] ?? ''); ?>"></div>
      <div><label class="a-label">سمت/شهر (فارسی)</label><input class="a-input" type="text" name="role_fa" maxlength="100" value="<?php echo e($editing['role_fa'] ?? ''); ?>"></div>
      <div><label class="a-label">سمت/شهر (انگلیسی)</label><input class="a-input" type="text" name="role_en" maxlength="100" value="<?php echo e($editing['role_en'] ?? ''); ?>"></div>
      <div><label class="a-label">ستاره (۱ تا ۵)</label>
        <select class="a-select" name="stars">
          <?php for ($i = 5; $i >= 1; $i--): ?>
          <option value="<?php echo $i; ?>"<?php echo (int)($editing['stars'] ?? 5) === $i ? ' selected' : ''; ?>><?php echo fa_num($i); ?> ستاره</option>
          <?php endfor; ?>
        </select></div>
      <div><label class="a-label">ترتیب نمایش</label><input class="a-input" type="number" name="sort_order" value="<?php echo (int)($editing['sort_order'] ?? 0); ?>"></div>
      <div><label class="a-label">وضعیت</label>
        <select class="a-select" name="status">
          <option value="1"<?php echo (int)($editing['status'] ?? 1) === 1 ? ' selected' : ''; ?>>فعال (نمایش در سایت)</option>
          <option value="0"<?php echo (int)($editing['status'] ?? 1) === 0 ? ' selected' : ''; ?>>غیرفعال</option>
        </select></div>
      <div><label class="a-label">تصویر چهره<?php echo $editing && $editing['avatar'] ? ' — فعلی: ' . e($editing['avatar']) : ''; ?></label>
        <input class="a-input" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></div>
      <div class="full"><label class="a-label">متن نظر (فارسی) *</label><textarea class="a-textarea" name="body_fa" required maxlength="600" style="min-height:90px"><?php echo e($editing['body_fa'] ?? ''); ?></textarea></div>
      <div class="full"><label class="a-label">متن نظر (انگلیسی) *</label><textarea class="a-textarea" name="body_en" required maxlength="600" style="min-height:90px"><?php echo e($editing['body_en'] ?? ''); ?></textarea></div>
    </div>
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">ذخیره</button>
      <?php if ($editing): ?><a class="btn btn-outline" href="testimonials.php">انصراف</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="a-card">
  <h3>لیست نظرات نمایشی (<?php echo fa_num(count($rows)); ?>)</h3>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>چهره</th><th>نام</th><th>سمت</th><th>ستاره</th><th>متن</th><th>وضعیت</th><th>عملیات</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?php if ($r['avatar']): ?><img class="a-thumb sm" src="../images/<?php echo e($r['avatar']); ?>" alt=""><?php else: ?>—<?php endif; ?></td>
        <td><?php echo e($r['name_fa']); ?></td>
        <td><?php echo e($r['role_fa'] ?? '—'); ?></td>
        <td><?php echo fa_num((int)$r['stars']); ?> ★</td>
        <td style="max-width:240px"><?php echo e(excerpt((string)$r['body_fa'], 70)); ?></td>
        <td><?php echo (int)$r['status'] === 1 ? '<span class="a-badge">فعال</span>' : '<span class="a-badge err">غیرفعال</span>'; ?></td>
        <td style="white-space:nowrap"><a href="testimonials.php?edit=<?php echo (int)$r['id']; ?>">ویرایش</a> ·
            <a href="testimonials.php?delete=<?php echo (int)$r['id']; ?>" class="act-link danger">حذف</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">هنوز نظری ثبت نشده است.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php if (req_int($_GET, 'delete', 0)): ?>
<div class="a-card">
  <h3>حذف نظر نمایشی</h3>
  <p style="margin-bottom:14px">آیا از حذف این نظر مطمئن هستید؟</p>
  <form method="post" action="testimonials.php">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="delete">
    <input type="hidden" name="id" value="<?php echo req_int($_GET, 'delete', 0); ?>">
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">بله، حذف شود</button>
      <a class="btn btn-outline" href="testimonials.php">انصراف</a>
    </div>
  </form>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
