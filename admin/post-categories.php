<?php
/**
 * admin/post-categories.php — مدیریت دسته‌های مقالات وبلاگ
 * Blog post categories CRUD.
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
            q('DELETE FROM `' . T('post_categories') . '` WHERE `id` = ?', [req_int($_POST, 'id', 0)]);
            $flash = ['ok', 'دسته مقاله حذف شد.'];
        } elseif ($mode === 'save') {
            $id = req_int($_POST, 'id', 0);
            $nameFa = req_str($_POST, 'name_fa', 120);
            $nameEn = req_str($_POST, 'name_en', 120);
            $slug = slugify(req_str($_POST, 'slug', 60) ?: $nameEn);
            $sort = req_int($_POST, 'sort_order', 0);
            $status = (string)($_POST['status'] ?? '1') === '0' ? 0 : 1;
            if (mb_strlen($nameFa) < 2 || mb_strlen($nameEn) < 2) {
                $errors[] = 'نام فارسی و انگلیسی الزامی است.';
            }
            $image = null;
            if (!empty($_FILES['image']['name'])) {
                $image = image_store($_FILES['image'], 'posts');
                if (!$image) $errors[] = 'تصویر نامعتبر است (فقط jpg/png/webp تا ۴ مگابایت).';
            }
            if (!$errors) {
                $dupe = q_one('SELECT `id` FROM `' . T('post_categories') . '` WHERE `slug` = ? AND `id` <> ? LIMIT 1', [$slug, $id]);
                if ($dupe) $slug = $slug . '-' . bin2hex(random_bytes(2));
                if ($id) {
                    $sets = '`slug` = ?, `name_fa` = ?, `name_en` = ?, `sort_order` = ?, `status` = ?';
                    $params = [$slug, $nameFa, $nameEn, $sort, $status];
                    if ($image) {
                        $sets .= ', `image` = ?';
                        $params[] = $image;
                    }
                    $params[] = $id;
                    q("UPDATE `" . T('post_categories') . "` SET $sets WHERE `id` = ?", $params);
                    $flash = ['ok', 'دسته مقاله ویرایش شد.'];
                } else {
                    q('INSERT INTO `' . T('post_categories') . '` (`slug`, `name_fa`, `name_en`, `image`, `sort_order`, `status`)
                       VALUES (?, ?, ?, ?, ?, ?)', [$slug, $nameFa, $nameEn, $image, $sort, $status]);
                    $flash = ['ok', 'دسته مقاله جدید اضافه شد.'];
                }
            }
        }
    }
}

$editing = null;
$editId = req_int($_GET, 'edit', 0);
if ($editId) {
    $editing = q_one('SELECT * FROM `' . T('post_categories') . '` WHERE `id` = ?', [$editId]);
}
$rows = q_all('SELECT c.*, (SELECT COUNT(*) FROM `' . T('posts') . '` p WHERE p.`cat_id` = c.`id`) AS posts_count
    FROM `' . T('post_categories') . '` c ORDER BY c.`sort_order`, c.`id`');

$adminTitle = 'دسته مقالات';
$adminActive = 'post-categories';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="a-alert err"><?php echo e($er); ?></div><?php endforeach; ?>

<div class="a-card">
  <h3><?php echo $editing ? 'ویرایش دسته مقاله' : 'افزودن دسته مقاله'; ?></h3>
  <form method="post" action="post-categories.php<?php echo $editing ? '?edit=' . (int)$editing['id'] : ''; ?>" enctype="multipart/form-data">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="save">
    <input type="hidden" name="id" value="<?php echo (int)($editing['id'] ?? 0); ?>">
    <div class="a-form">
      <div><label class="a-label">نام فارسی *</label><input class="a-input" type="text" name="name_fa" required maxlength="120" value="<?php echo e($editing['name_fa'] ?? ''); ?>"></div>
      <div><label class="a-label">نام انگلیسی *</label><input class="a-input" type="text" name="name_en" required maxlength="120" value="<?php echo e($editing['name_en'] ?? ''); ?>"></div>
      <div><label class="a-label">اسلاگ</label><input class="a-input" type="text" name="slug" maxlength="60" dir="ltr" value="<?php echo e($editing['slug'] ?? ''); ?>"></div>
      <div><label class="a-label">ترتیب نمایش</label><input class="a-input" type="number" name="sort_order" value="<?php echo (int)($editing['sort_order'] ?? 0); ?>"></div>
      <div><label class="a-label">وضعیت</label>
        <select class="a-select" name="status">
          <option value="1"<?php echo (int)($editing['status'] ?? 1) === 1 ? ' selected' : ''; ?>>فعال</option>
          <option value="0"<?php echo (int)($editing['status'] ?? 1) === 0 ? ' selected' : ''; ?>>غیرفعال</option>
        </select></div>
      <div class="full"><label class="a-label">تصویر<?php echo $editing && $editing['image'] ? ' — فعلی: ' . e($editing['image']) : ''; ?></label>
        <input class="a-input" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
    </div>
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">ذخیره</button>
      <?php if ($editing): ?><a class="btn btn-outline" href="post-categories.php">انصراف</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="a-card">
  <h3>لیست دسته مقالات</h3>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>نام فارسی</th><th>نام انگلیسی</th><th>اسلاگ</th><th>مقالات</th><th>ترتیب</th><th>وضعیت</th><th>عملیات</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?php echo e($r['name_fa']); ?></td>
        <td><?php echo e($r['name_en']); ?></td>
        <td class="cell-ltr"><?php echo e($r['slug']); ?></td>
        <td><?php echo fa_num((int)$r['posts_count']); ?></td>
        <td><?php echo fa_num((int)$r['sort_order']); ?></td>
        <td><?php echo (int)$r['status'] === 1 ? '<span class="a-badge">فعال</span>' : '<span class="a-badge err">غیرفعال</span>'; ?></td>
        <td style="white-space:nowrap"><a href="post-categories.php?edit=<?php echo (int)$r['id']; ?>">ویرایش</a> ·
            <a href="post-categories.php?delete=<?php echo (int)$r['id']; ?>" class="act-link danger">حذف</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">دسته‌ای ثبت نشده است.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php if (req_int($_GET, 'delete', 0)): ?>
<div class="a-card">
  <h3>حذف دسته مقاله</h3>
  <p style="margin-bottom:14px">مقالات این دسته «بدون دسته» می‌شوند. مطمئن هستید؟</p>
  <form method="post" action="post-categories.php">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="delete">
    <input type="hidden" name="id" value="<?php echo req_int($_GET, 'delete', 0); ?>">
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">بله، حذف شود</button>
      <a class="btn btn-outline" href="post-categories.php">انصراف</a>
    </div>
  </form>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
