<?php
/**
 * admin/categories.php — مدیریت دسته‌بندی محصولات (تصویر، وضعیت، ترتیب)
 * Categories CRUD with image upload and status.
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
            q('DELETE FROM `' . T('categories') . '` WHERE `id` = ?', [req_int($_POST, 'id', 0)]);
            $flash = ['ok', 'دسته‌بندی حذف شد.'];
        } elseif ($mode === 'save') {
            $id = req_int($_POST, 'id', 0);
            $nameFa = req_str($_POST, 'name_fa', 120);
            $nameEn = req_str($_POST, 'name_en', 120);
            $slug = slugify(req_str($_POST, 'slug', 60) ?: $nameEn);
            $sort = req_int($_POST, 'sort_order', 0);
            $footer = req_str($_POST, 'footer_order', 5);
            $footerOrder = $footer !== '' ? (int)$footer : null;
            $status = (string)($_POST['status'] ?? '1') === '0' ? 0 : 1;
            if (mb_strlen($nameFa) < 2 || mb_strlen($nameEn) < 2) {
                $errors[] = 'نام فارسی و انگلیسی الزامی است.';
            }
            $image = null;
            if (!empty($_FILES['image']['name'])) {
                $image = image_store($_FILES['image'], 'categories');
                if (!$image) $errors[] = 'تصویر نامعتبر است (فقط jpg/png/webp تا ۴ مگابایت).';
            }
            if (!$errors) {
                if ($id) {
                    $sets = '`slug` = ?, `name_fa` = ?, `name_en` = ?, `sort_order` = ?, `footer_order` = ?, `status` = ?';
                    $params = [$slug, $nameFa, $nameEn, $sort, $footerOrder, $status];
                    if ($image) {
                        $sets .= ', `image` = ?';
                        $params[] = $image;
                    }
                    $params[] = $id;
                    q("UPDATE `" . T('categories') . "` SET $sets WHERE `id` = ?", $params);
                    $flash = ['ok', 'دسته‌بندی ویرایش شد.'];
                } else {
                    q('INSERT INTO `' . T('categories') . '` (`slug`, `name_fa`, `name_en`, `image`, `sort_order`, `footer_order`, `status`)
                       VALUES (?, ?, ?, ?, ?, ?, ?)', [$slug, $nameFa, $nameEn, $image, $sort, $footerOrder, $status]);
                    $flash = ['ok', 'دسته‌بندی جدید اضافه شد.'];
                }
            }
        }
    }
}

$editing = null;
$editId = req_int($_GET, 'edit', 0);
if ($editId) {
    $editing = q_one('SELECT * FROM `' . T('categories') . '` WHERE `id` = ?', [$editId]);
}
$rows = q_all('SELECT c.*, (SELECT COUNT(*) FROM `' . T('products') . '` p WHERE p.`category_id` = c.`id`) AS products_count
    FROM `' . T('categories') . '` c ORDER BY c.`sort_order`');

$adminTitle = 'دسته‌بندی‌ها';
$adminActive = 'categories';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="a-alert err"><?php echo e($er); ?></div><?php endforeach; ?>

<div class="a-card">
  <h3><?php echo $editing ? 'ویرایش دسته‌بندی' : 'افزودن دسته‌بندی'; ?></h3>
  <form method="post" action="categories.php<?php echo $editing ? '?edit=' . (int)$editing['id'] : ''; ?>" enctype="multipart/form-data">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="save">
    <input type="hidden" name="id" value="<?php echo (int)($editing['id'] ?? 0); ?>">
    <div class="a-form">
      <div><label class="a-label">نام فارسی *</label><input class="a-input" type="text" name="name_fa" required maxlength="120" value="<?php echo e($editing['name_fa'] ?? ''); ?>"></div>
      <div><label class="a-label">نام انگلیسی *</label><input class="a-input" type="text" name="name_en" required maxlength="120" value="<?php echo e($editing['name_en'] ?? ''); ?>"></div>
      <div><label class="a-label">اسلاگ</label><input class="a-input" type="text" name="slug" maxlength="60" dir="ltr" value="<?php echo e($editing['slug'] ?? ''); ?>"></div>
      <div><label class="a-label">ترتیب نمایش</label><input class="a-input" type="number" name="sort_order" value="<?php echo (int)($editing['sort_order'] ?? 0); ?>"></div>
      <div><label class="a-label">ترتیب در فوتر (خالی = نمایش نشود)</label><input class="a-input" type="text" name="footer_order" value="<?php echo isset($editing['footer_order']) && $editing['footer_order'] !== null ? (int)$editing['footer_order'] : ''; ?>"></div>
      <div><label class="a-label">وضعیت</label>
        <select class="a-select" name="status">
          <option value="1"<?php echo (int)($editing['status'] ?? 1) === 1 ? ' selected' : ''; ?>>فعال</option>
          <option value="0"<?php echo (int)($editing['status'] ?? 1) === 0 ? ' selected' : ''; ?>>غیرفعال</option>
        </select></div>
      <div class="full"><label class="a-label">تصویر دسته<?php echo $editing && $editing['image'] ? ' — فعلی: ' . e($editing['image']) : ''; ?></label>
        <input class="a-input" type="file" name="image" accept="image/jpeg,image/png,image/webp">
        <div class="a-help">فرمت‌های مجاز: jpg، png، webp — حداکثر ۴ مگابایت</div></div>
    </div>
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">ذخیره</button>
      <?php if ($editing): ?><a class="btn btn-outline" href="categories.php">انصراف</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="a-card">
  <h3>لیست دسته‌بندی‌ها</h3>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>تصویر</th><th>نام فارسی</th><th>نام انگلیسی</th><th>اسلاگ</th><th>محصولات</th><th>ترتیب</th><th>وضعیت</th><th>عملیات</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?php if ($r['image']): ?><img class="a-thumb sm" src="../images/<?php echo e($r['image']); ?>" alt=""><?php else: ?>—<?php endif; ?></td>
        <td><?php echo e($r['name_fa']); ?></td>
        <td><?php echo e($r['name_en']); ?></td>
        <td class="cell-ltr"><?php echo e($r['slug']); ?></td>
        <td><?php echo fa_num((int)$r['products_count']); ?></td>
        <td><?php echo fa_num((int)$r['sort_order']); ?></td>
        <td><?php echo (int)$r['status'] === 1 ? '<span class="a-badge">فعال</span>' : '<span class="a-badge err">غیرفعال</span>'; ?></td>
        <td style="white-space:nowrap"><a href="categories.php?edit=<?php echo (int)$r['id']; ?>">ویرایش</a> ·
            <a href="categories.php?delete=<?php echo (int)$r['id']; ?>" class="act-link danger">حذف</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8">دسته‌بندی‌ای ثبت نشده است.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php if (req_int($_GET, 'delete', 0)): ?>
<div class="a-card">
  <h3>حذف دسته‌بندی</h3>
  <p style="margin-bottom:14px">محصولات این دسته بدون دسته می‌شوند. مطمئن هستید؟</p>
  <form method="post" action="categories.php">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="delete">
    <input type="hidden" name="id" value="<?php echo req_int($_GET, 'delete', 0); ?>">
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">بله، حذف شود</button>
      <a class="btn btn-outline" href="categories.php">انصراف</a>
    </div>
  </form>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
