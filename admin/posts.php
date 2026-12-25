<?php
/**
 * admin/posts.php — مدیریت مقالات وبلاگ (وضعیت انتشار، تاریخ، جستجو)
 * Blog posts CRUD with publish status, date and search.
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
            $id = req_int($_POST, 'id', 0);
            q('DELETE FROM `' . T('posts') . '` WHERE `id` = ?', [$id]);
            $flash = ['ok', 'مقاله حذف شد.'];
        } elseif ($mode === 'toggle') {
            $id = req_int($_POST, 'id', 0);
            $p = q_one('SELECT `status` FROM `' . T('posts') . '` WHERE `id` = ?', [$id]);
            if ($p) {
                q('UPDATE `' . T('posts') . '` SET `status` = ? WHERE `id` = ?', [(int)$p['status'] === 1 ? 0 : 1, $id]);
                $flash = ['ok', 'وضعیت انتشار مقاله تغییر کرد.'];
            }
        } elseif ($mode === 'save') {
            $id = req_int($_POST, 'id', 0);
            $titleFa = req_str($_POST, 'title_fa', 190);
            $titleEn = req_str($_POST, 'title_en', 190);
            $slug = slugify(req_str($_POST, 'slug', 190) ?: $titleFa);
            $catId = req_int($_POST, 'cat_id', 0) ?: null;
            $excerptFa = req_str($_POST, 'excerpt_fa', 500);
            $excerptEn = req_str($_POST, 'excerpt_en', 500);
            $bodyFa = req_str($_POST, 'body_fa', 20000);
            $bodyEn = req_str($_POST, 'body_en', 20000);
            $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
            $status = isset($_POST['status']) ? 1 : 0;
            $publishedAt = req_str($_POST, 'published_at', 10);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $publishedAt)) {
                $publishedAt = date('Y-m-d');
            }
            $image = null;
            if (!empty($_FILES['image']['name'])) {
                $image = image_store($_FILES['image'], 'posts');
                if (!$image) $errors[] = 'تصویر نامعتبر است (فقط jpg/png/webp تا ۴ مگابایت).';
            }
            if (mb_strlen($titleFa) < 2 || mb_strlen($titleEn) < 2) {
                $errors[] = 'عنوان فارسی و انگلیسی الزامی است.';
            }
            if (!$errors) {
                // اسلاگ یکتا / unique slug
                $dupe = q_one('SELECT `id` FROM `' . T('posts') . '` WHERE `slug` = ? AND `id` <> ? LIMIT 1', [$slug, $id]);
                if ($dupe) $slug = $slug . '-' . bin2hex(random_bytes(2));

                if ($id) {
                    $sets = '`slug` = ?, `cat_id` = ?, `title_fa` = ?, `title_en` = ?,
                        `excerpt_fa` = ?, `excerpt_en` = ?, `body_fa` = ?, `body_en` = ?,
                        `is_featured` = ?, `status` = ?, `published_at` = ?, `updated_at` = ?';
                    $params = [$slug, $catId, $titleFa, $titleEn, $excerptFa, $excerptEn, $bodyFa, $bodyEn,
                        $isFeatured, $status, $publishedAt, date('Y-m-d H:i:s')];
                    if ($image) {
                        $sets .= ', `image` = ?';
                        $params[] = $image;
                    }
                    $params[] = $id;
                    q("UPDATE `" . T('posts') . "` SET $sets WHERE `id` = ?", $params);
                    $flash = ['ok', 'مقاله ویرایش شد.'];
                } else {
                    q('INSERT INTO `' . T('posts') . '`
                        (`slug`, `cat_id`, `title_fa`, `title_en`, `excerpt_fa`, `excerpt_en`, `body_fa`, `body_en`,
                         `image`, `is_featured`, `status`, `published_at`, `created_at`)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        [$slug, $catId, $titleFa, $titleEn, $excerptFa, $excerptEn, $bodyFa, $bodyEn,
                         $image ?: 'blog-bowl.jpg', $isFeatured, $status, $publishedAt, date('Y-m-d H:i:s')]);
                    $flash = ['ok', 'مقاله جدید ذخیره شد.'];
                }
            }
        }
    }
}

$editing = null;
$editId = req_int($_GET, 'edit', 0);
if ($editId) {
    $editing = q_one('SELECT * FROM `' . T('posts') . '` WHERE `id` = ?', [$editId]);
}
$isNewPost = req_int($_GET, 'add', 0) === 1;
$cats = q_all('SELECT `id`, `name_fa` FROM `' . T('post_categories') . '` WHERE `status` = 1 ORDER BY `sort_order`');

// جستجو / search
$qSearch = req_str($_GET, 'q', 80);
$where = '';
$params = [];
if ($qSearch !== '') {
    $where = 'WHERE p.`title_fa` LIKE ? OR p.`title_en` LIKE ?';
    $like = '%' . $qSearch . '%';
    $params = [$like, $like];
}
$rows = q_all('SELECT p.*, c.`name_fa` AS `cat_name` FROM `' . T('posts') . '` p
    LEFT JOIN `' . T('post_categories') . '` c ON c.`id` = p.`cat_id`
    ' . $where . '
    ORDER BY p.`published_at` DESC, p.`id` DESC LIMIT 80', $params);

$adminTitle = 'مقالات وبلاگ';
$adminActive = 'posts';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="a-alert err"><?php echo e($er); ?></div><?php endforeach; ?>

<?php if ($editing || $isNewPost): ?>
<div class="a-card">
  <h3><?php echo $editing ? 'ویرایش مقاله' : 'افزودن مقاله'; ?></h3>
  <form method="post" action="posts.php<?php echo $editing ? '?edit=' . (int)$editing['id'] : '?add=1'; ?>" enctype="multipart/form-data">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="save">
    <input type="hidden" name="id" value="<?php echo (int)($editing['id'] ?? 0); ?>">
    <div class="a-form">
      <div><label class="a-label">عنوان فارسی *</label><input class="a-input" type="text" name="title_fa" required maxlength="190" value="<?php echo e($editing['title_fa'] ?? ''); ?>"></div>
      <div><label class="a-label">عنوان انگلیسی *</label><input class="a-input" type="text" name="title_en" required maxlength="190" value="<?php echo e($editing['title_en'] ?? ''); ?>"></div>
      <div><label class="a-label">دسته مقاله</label>
        <select class="a-select" name="cat_id">
          <option value="">— بدون دسته —</option>
          <?php foreach ($cats as $c): ?>
          <option value="<?php echo (int)$c['id']; ?>"<?php echo (int)($editing['cat_id'] ?? 0) === (int)$c['id'] ? ' selected' : ''; ?>><?php echo e($c['name_fa']); ?></option>
          <?php endforeach; ?>
        </select></div>
      <div><label class="a-label">اسلاگ</label><input class="a-input" type="text" name="slug" maxlength="190" dir="ltr" value="<?php echo e($editing['slug'] ?? ''); ?>"></div>
      <div><label class="a-label">وضعیت انتشار</label>
        <select class="a-select" name="status_pub">
          <?php // مقدار با چک‌باکس پایین فرم ارسال می‌شود تا همگام با حالت قبلی بماند ?>
          <option value="">—</option>
        </select>
        <label class="a-check" style="margin-top:6px"><input type="checkbox" name="status"<?php echo (int)($editing['status'] ?? 1) === 1 ? ' checked' : ''; ?>> <span>منتشر شده (نمایش در سایت)</span></label></div>
      <div><label class="a-label">تاریخ انتشار</label><input class="a-input" type="date" name="published_at" dir="ltr" value="<?php echo e($editing['published_at'] ?? date('Y-m-d')); ?>"></div>
      <div class="full"><label class="a-check"><input type="checkbox" name="is_featured"<?php echo !empty($editing['is_featured']) ? ' checked' : ''; ?>> <span>نمایش در مقالات ویژه صفحه وبلاگ</span></label></div>
      <div class="full"><label class="a-label">خلاصه فارسی</label><textarea class="a-textarea" name="excerpt_fa" maxlength="500" style="min-height:80px"><?php echo e($editing['excerpt_fa'] ?? ''); ?></textarea></div>
      <div class="full"><label class="a-label">خلاصه انگلیسی</label><textarea class="a-textarea" name="excerpt_en" maxlength="500" style="min-height:80px"><?php echo e($editing['excerpt_en'] ?? ''); ?></textarea></div>
      <div class="full"><label class="a-label">متن فارسی (هر پاراگراف در یک خط)</label><textarea class="a-textarea" name="body_fa" style="min-height:180px"><?php echo e($editing['body_fa'] ?? ''); ?></textarea></div>
      <div class="full"><label class="a-label">متن انگلیسی</label><textarea class="a-textarea" name="body_en" style="min-height:180px"><?php echo e($editing['body_en'] ?? ''); ?></textarea></div>
      <div class="full"><label class="a-label">تصویر<?php echo $editing ? ' (برای تغییر) — ' . e($editing['image'] ?? '') : ''; ?></label><input class="a-input" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
    </div>
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">ذخیره</button>
      <a class="btn btn-outline" href="posts.php">انصراف</a>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="a-card">
  <div class="admin-topbar" style="margin-bottom:12px">
    <h3 style="margin:0">لیست مقالات</h3>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn btn-outline" href="post-categories.php">مدیریت دسته مقالات</a>
      <a class="btn btn-dark" href="posts.php?add=1">افزودن مقاله</a>
    </div>
  </div>
  <form method="get" action="posts.php" class="a-toolbar">
    <div class="a-search">
      <svg class="ic" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5 L21 21"/></svg>
      <input type="text" name="q" placeholder="جستجوی عنوان مقاله..." value="<?php echo e($qSearch); ?>">
    </div>
    <button class="btn btn-outline" type="submit">جستجو</button>
    <?php if ($qSearch !== ''): ?><a class="btn btn-outline" href="posts.php">حذف جستجو</a><?php endif; ?>
  </form>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>عنوان</th><th>دسته</th><th>تاریخ</th><th>دیدگاه‌ها</th><th>بازدید</th><th>وضعیت</th><th>عملیات</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td>
          <b><?php echo e(excerpt((string)$r['title_fa'], 40)); ?></b>
          <?php if (!empty($r['is_featured'])): ?> <span class="a-badge gold">ویژه</span><?php endif; ?>
        </td>
        <td><?php echo e($r['cat_name'] ?? '—'); ?></td>
        <td><?php echo e(jalali_date_slash((string)$r['published_at'])); ?></td>
        <td><?php echo fa_num((int)$r['comment_count']); ?></td>
        <td><?php echo fa_num((int)$r['views']); ?></td>
        <td>
          <form method="post" style="display:inline">
            <?php echo admin_csrf_field(); ?>
            <input type="hidden" name="mode" value="toggle">
            <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
            <button type="submit" class="act-link">
              <?php echo (int)$r['status'] === 1 ? '<span class="a-badge">منتشر شده</span>' : '<span class="a-badge warn">پیش‌نویس</span>'; ?>
            </button>
          </form>
        </td>
        <td style="white-space:nowrap">
          <a href="posts.php?edit=<?php echo (int)$r['id']; ?>">ویرایش</a> ·
          <a href="posts.php?delete=<?php echo (int)$r['id']; ?>" class="act-link danger">حذف</a>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">مقاله‌ای یافت نشد.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php if (req_int($_GET, 'delete', 0)): ?>
<div class="a-card">
  <h3>حذف مقاله</h3>
  <p style="margin-bottom:14px">آیا از حذف این مقاله مطمئن هستید؟ دیدگاه‌های آن نیز حذف می‌شود.</p>
  <form method="post" action="posts.php">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="delete">
    <input type="hidden" name="id" value="<?php echo req_int($_GET, 'delete', 0); ?>">
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">بله، حذف شود</button>
      <a class="btn btn-outline" href="posts.php">انصراف</a>
    </div>
  </form>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
