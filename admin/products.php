<?php
/**
 * admin/products.php — مدیریت محصولات (جستجو، فیلتر، پرچم‌ها، CRUD، آپلود امن تصویر)
 * Products CRUD with search, filters, badges and secure image upload.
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
            q('DELETE FROM `' . T('products') . '` WHERE `id` = ?', [$id]);
            $flash = ['ok', 'محصول حذف شد.'];
        } elseif ($mode === 'toggle') {
            // تغییر سریع وضعیت فعال/غیرفعال از لیست
            $id = req_int($_POST, 'id', 0);
            $p = q_one('SELECT `status` FROM `' . T('products') . '` WHERE `id` = ?', [$id]);
            if ($p) {
                q('UPDATE `' . T('products') . '` SET `status` = ?, `updated_at` = ? WHERE `id` = ?',
                    [(int)$p['status'] === 1 ? 0 : 1, date('Y-m-d H:i:s'), $id]);
                $flash = ['ok', 'وضعیت نمایش محصول تغییر کرد.'];
            }
        } elseif ($mode === 'save') {
            $id = req_int($_POST, 'id', 0);
            $titleFa = req_str($_POST, 'title_fa', 190);
            $titleEn = req_str($_POST, 'title_en', 190);
            $slug = slugify(req_str($_POST, 'slug', 190) ?: ($titleFa ?: $titleEn));
            $price = req_int($_POST, 'price', 0);
            $priceUsd = req_int($_POST, 'price_usd', 0);
            $categoryId = req_int($_POST, 'category_id', 0);
            $stock = req_int($_POST, 'stock', 0);
            $shortFa = req_str($_POST, 'short_fa', 400);
            $shortEn = req_str($_POST, 'short_en', 400);
            $descFa = req_str($_POST, 'desc_fa', 8000);
            $descEn = req_str($_POST, 'desc_en', 8000);
            $brandFa = req_str($_POST, 'brand_fa', 80);
            $brandEn = req_str($_POST, 'brand_en', 80);
            $varietyFa = req_str($_POST, 'variety_fa', 80);
            $varietyEn = req_str($_POST, 'variety_en', 80);
            $weight = req_int($_POST, 'weight_g', 0);
            $status = (string)($_POST['status'] ?? '1') === '0' ? 0 : 1;
            $flags = [
                'is_new'        => (int)isset($_POST['is_new']),
                'is_sale'       => (int)isset($_POST['is_sale']),
                'is_hot'        => (int)isset($_POST['is_hot']),
                'is_special'    => (int)isset($_POST['is_special']),
                'is_bestseller' => (int)isset($_POST['is_bestseller']),
            ];

            if (mb_strlen($titleFa) < 2 || mb_strlen($titleEn) < 2) $errors[] = 'عنوان فارسی و انگلیسی الزامی است.';
            if ($price <= 0) $errors[] = 'قیمت تومان باید بزرگ‌تر از صفر باشد.';
            if (!$categoryId) $errors[] = 'دسته‌بندی را انتخاب کنید.';
            // اسلاگ یکتا
            if (!$errors) {
                $dupe = q_one('SELECT `id` FROM `' . T('products') . '` WHERE `slug` = ? AND `id` <> ? LIMIT 1', [$slug, $id]);
                if ($dupe) $slug = $slug . '-' . bin2hex(random_bytes(2));
            }
            // آپلود تصویر
            $image = null;
            if (!empty($_FILES['image']['name'])) {
                $image = image_store($_FILES['image'], 'products');
                if (!$image) $errors[] = 'تصویر نامعتبر است (فقط jpg/png/webp تا ۴ مگابایت).';
            }

            if (!$errors) {
                if ($id) {
                    $sets = '`slug` = ?, `title_fa` = ?, `title_en` = ?, `short_fa` = ?, `short_en` = ?,
                        `desc_fa` = ?, `desc_en` = ?, `price` = ?, `price_usd` = ?, `category_id` = ?,
                        `brand_fa` = ?, `brand_en` = ?, `variety_fa` = ?, `variety_en` = ?,
                        `weight_g` = ?, `stock` = ?, `status` = ?, `is_new` = ?, `is_sale` = ?,
                        `is_hot` = ?, `is_special` = ?, `is_bestseller` = ?, `updated_at` = ?';
                    $params = [$slug, $titleFa, $titleEn, $shortFa, $shortEn, $descFa, $descEn,
                        $price, $priceUsd, $categoryId, $brandFa, $brandEn, $varietyFa, $varietyEn,
                        $weight, $stock, $status, $flags['is_new'], $flags['is_sale'],
                        $flags['is_hot'], $flags['is_special'], $flags['is_bestseller'], date('Y-m-d H:i:s')];
                    if ($image) {
                        $sets .= ', `image` = ?';
                        $params[] = $image;
                    }
                    $params[] = $id;
                    q("UPDATE `" . T('products') . "` SET $sets WHERE `id` = ?", $params);
                    $flash = ['ok', 'محصول با موفقیت ویرایش شد.'];
                } else {
                    q('INSERT INTO `' . T('products') . '`
                        (`slug`, `title_fa`, `title_en`, `short_fa`, `short_en`, `desc_fa`, `desc_en`,
                         `price`, `price_usd`, `image`, `category_id`, `brand_fa`, `brand_en`, `variety_fa`, `variety_en`,
                         `weight_g`, `stock`, `status`, `is_new`, `is_sale`, `is_hot`, `is_special`, `is_bestseller`, `created_at`)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        [$slug, $titleFa, $titleEn, $shortFa, $shortEn, $descFa, $descEn,
                         $price, $priceUsd, $image ?: 'pistachio-pack.jpg', $categoryId, $brandFa, $brandEn,
                         $varietyFa, $varietyEn, $weight, $stock, $status,
                         $flags['is_new'], $flags['is_sale'], $flags['is_hot'], $flags['is_special'],
                         $flags['is_bestseller'], date('Y-m-d H:i:s')]);
                    $flash = ['ok', 'محصول جدید اضافه شد.'];
                }
            }
        }
    }
}

$action = $_GET['action'] ?? 'list';
$editId = req_int($_GET, 'edit', 0);
$deleteId = req_int($_GET, 'delete', 0);
$cats = q_all('SELECT `id`, `name_fa` FROM `' . T('categories') . '` WHERE `status` = 1 ORDER BY `sort_order`');

// جستجو و فیلترها / search & filters
$qSearch = req_str($_GET, 'q', 80);
$fCat = req_int($_GET, 'cat', 0);
$fStatus = (string)($_GET['st'] ?? '');

$where = [];
$params = [];
if ($qSearch !== '') {
    $where[] = '(p.`title_fa` LIKE ? OR p.`title_en` LIKE ? OR p.`slug` LIKE ?)';
    $like = '%' . $qSearch . '%';
    array_push($params, $like, $like, $like);
}
if ($fCat > 0) {
    $where[] = 'p.`category_id` = ?';
    $params[] = $fCat;
}
if ($fStatus === '1' || $fStatus === '0') {
    $where[] = 'p.`status` = ?';
    $params[] = (int)$fStatus;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$editing = $editId ? q_one('SELECT * FROM `' . T('products') . '` WHERE `id` = ?', [$editId]) : null;
$total = (int)q_val('SELECT COUNT(*) FROM `' . T('products') . '` p ' . $whereSql, $params, 0);
$page = max(1, req_int($_GET, 'page', 1));
$perPage = 12;
$pages = max(1, ceil($total / $perPage));
$page = min($page, $pages);
$rows = q_all('SELECT p.*, c.`name_fa` AS `cat_name` FROM `' . T('products') . '` p
    LEFT JOIN `' . T('categories') . '` c ON c.`id` = p.`category_id`
    ' . $whereSql . '
    ORDER BY p.`shop_order` IS NULL, p.`shop_order`, p.`id` DESC
    LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);

// نگه‌داشتن فیلترها در صفحه‌بندی / keep filters in pager links
$pagerQ = http_build_query(array_filter(['q' => $qSearch, 'cat' => $fCat ?: null, 'st' => $fStatus !== '' ? $fStatus : null]));
$pagerBase = 'products.php' . ($pagerQ ? '?' . $pagerQ . '&amp;' : '?');

$adminTitle = 'مدیریت محصولات';
$adminActive = 'products';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="a-alert err"><?php echo e($er); ?></div><?php endforeach; ?>

<?php if ($action === 'edit' || $action === 'add'): ?>
<div class="a-card">
  <h3><?php echo $editing ? 'ویرایش محصول' : 'افزودن محصول جدید'; ?></h3>
  <form method="post" action="products.php?action=<?php echo $editing ? 'edit&amp;edit=' . (int)$editing['id'] : 'add'; ?>" enctype="multipart/form-data">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="save">
    <input type="hidden" name="id" value="<?php echo (int)($editing['id'] ?? 0); ?>">
    <div class="a-form">
      <div><label class="a-label">عنوان فارسی *</label><input class="a-input" type="text" name="title_fa" required maxlength="190" value="<?php echo e($editing['title_fa'] ?? ''); ?>"></div>
      <div><label class="a-label">عنوان انگلیسی *</label><input class="a-input" type="text" name="title_en" required maxlength="190" value="<?php echo e($editing['title_en'] ?? ''); ?>"></div>
      <div><label class="a-label">اسلاگ (URL)</label><input class="a-input" type="text" name="slug" maxlength="190" dir="ltr" value="<?php echo e($editing['slug'] ?? ''); ?>"><div class="a-help">خالی بگذارید تا از عنوان ساخته شود.</div></div>
      <div><label class="a-label">دسته‌بندی *</label>
        <select class="a-select" name="category_id" required>
          <option value="">— انتخاب کنید —</option>
          <?php foreach ($cats as $c): ?>
          <option value="<?php echo (int)$c['id']; ?>"<?php echo (int)($editing['category_id'] ?? 0) === (int)$c['id'] ? ' selected' : ''; ?>><?php echo e($c['name_fa']); ?></option>
          <?php endforeach; ?>
        </select></div>
      <div><label class="a-label">قیمت تومان *</label><input class="a-input" type="number" name="price" required min="0" value="<?php echo (int)($editing['price'] ?? 0); ?>"></div>
      <div><label class="a-label">قیمت دلار</label><input class="a-input" type="number" name="price_usd" min="0" value="<?php echo (int)($editing['price_usd'] ?? 0); ?>"></div>
      <div><label class="a-label">موجودی</label><input class="a-input" type="number" name="stock" min="0" value="<?php echo (int)($editing['stock'] ?? 0); ?>"></div>
      <div><label class="a-label">وزن (گرم)</label><input class="a-input" type="number" name="weight_g" min="0" value="<?php echo (int)($editing['weight_g'] ?? 0); ?>"></div>
      <div><label class="a-label">برند فارسی</label><input class="a-input" type="text" name="brand_fa" maxlength="80" value="<?php echo e($editing['brand_fa'] ?? ''); ?>"></div>
      <div><label class="a-label">برند انگلیسی</label><input class="a-input" type="text" name="brand_en" maxlength="80" value="<?php echo e($editing['brand_en'] ?? ''); ?>"></div>
      <div><label class="a-label">نوع/رقم فارسی</label><input class="a-input" type="text" name="variety_fa" maxlength="80" value="<?php echo e($editing['variety_fa'] ?? ''); ?>"></div>
      <div><label class="a-label">نوع/رقم انگلیسی</label><input class="a-input" type="text" name="variety_en" maxlength="80" value="<?php echo e($editing['variety_en'] ?? ''); ?>"></div>
      <div><label class="a-label">وضعیت نمایش</label>
        <select class="a-select" name="status">
          <option value="1"<?php echo (int)($editing['status'] ?? 1) === 1 ? ' selected' : ''; ?>>فعال (نمایش در سایت)</option>
          <option value="0"<?php echo (int)($editing['status'] ?? 1) === 0 ? ' selected' : ''; ?>>غیرفعال (پنهان)</option>
        </select></div>
      <div class="full">
        <label class="a-label">پرچم‌های ویترین فروشگاه</label>
        <div class="a-checks">
          <label class="a-check"><input type="checkbox" name="is_new"<?php echo !empty($editing['is_new']) ? ' checked' : ''; ?>> <span>جدید</span></label>
          <label class="a-check"><input type="checkbox" name="is_sale"<?php echo !empty($editing['is_sale']) ? ' checked' : ''; ?>> <span>حراج</span></label>
          <label class="a-check"><input type="checkbox" name="is_hot"<?php echo !empty($editing['is_hot']) ? ' checked' : ''; ?>> <span>پرفروش روز</span></label>
          <label class="a-check"><input type="checkbox" name="is_special"<?php echo !empty($editing['is_special']) ? ' checked' : ''; ?>> <span>شگفت‌انگیز</span></label>
          <label class="a-check"><input type="checkbox" name="is_bestseller"<?php echo !empty($editing['is_bestseller']) ? ' checked' : ''; ?>> <span>پرفروش</span></label>
        </div>
        <div class="a-help">این پرچم‌ها روی کارت محصول در صفحه فروشگاه و صفحه اصلی نمایش داده می‌شوند.</div>
      </div>
      <div class="full"><label class="a-label">توضیح کوتاه فارسی</label><input class="a-input" type="text" name="short_fa" maxlength="400" value="<?php echo e($editing['short_fa'] ?? ''); ?>"></div>
      <div class="full"><label class="a-label">توضیح کوتاه انگلیسی</label><input class="a-input" type="text" name="short_en" maxlength="400" value="<?php echo e($editing['short_en'] ?? ''); ?>"></div>
      <div class="full"><label class="a-label">توضیحات کامل فارسی</label><textarea class="a-textarea" name="desc_fa" maxlength="8000"><?php echo e($editing['desc_fa'] ?? ''); ?></textarea></div>
      <div class="full"><label class="a-label">توضیحات کامل انگلیسی</label><textarea class="a-textarea" name="desc_en" maxlength="8000"><?php echo e($editing['desc_en'] ?? ''); ?></textarea></div>
      <div class="full"><label class="a-label">تصویر محصول<?php echo $editing ? ' (برای تغییر) — ' . e($editing['image'] ?? '') : ''; ?></label>
        <input class="a-input" type="file" name="image" accept="image/jpeg,image/png,image/webp">
        <div class="a-help">فرمت‌های مجاز: jpg، png، webp — حداکثر ۴ مگابایت</div></div>
    </div>
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">ذخیره</button>
      <a class="btn btn-outline" href="products.php">انصراف</a>
    </div>
  </form>
</div>
<?php else: ?>

<?php if ($deleteId): ?>
<div class="a-card">
  <h3>حذف محصول #<?php echo fa_num($deleteId); ?></h3>
  <p style="margin-bottom:14px">آیا از حذف این محصول مطمئن هستید؟ این عمل بازگشت‌پذیر نیست.</p>
  <form method="post" action="products.php">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="delete">
    <input type="hidden" name="id" value="<?php echo $deleteId; ?>">
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">بله، حذف شود</button>
      <a class="btn btn-outline" href="products.php">انصراف</a>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="a-card">
  <div class="admin-topbar" style="margin-bottom:12px">
    <h3 style="margin:0">لیست محصولات (<?php echo fa_num($total); ?>)</h3>
    <a class="btn btn-dark" href="products.php?action=add">افزودن محصول</a>
  </div>
  <form method="get" action="products.php" class="a-toolbar">
    <div class="a-search">
      <svg class="ic" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5 L21 21"/></svg>
      <input type="text" name="q" placeholder="جستجوی عنوان یا اسلاگ..." value="<?php echo e($qSearch); ?>">
    </div>
    <select class="a-select" name="cat">
      <option value="0">همه دسته‌ها</option>
      <?php foreach ($cats as $c): ?>
      <option value="<?php echo (int)$c['id']; ?>"<?php echo $fCat === (int)$c['id'] ? ' selected' : ''; ?>><?php echo e($c['name_fa']); ?></option>
      <?php endforeach; ?>
    </select>
    <select class="a-select" name="st">
      <option value="">همه وضعیت‌ها</option>
      <option value="1"<?php echo $fStatus === '1' ? ' selected' : ''; ?>>فعال</option>
      <option value="0"<?php echo $fStatus === '0' ? ' selected' : ''; ?>>غیرفعال</option>
    </select>
    <button class="btn btn-outline" type="submit">اعمال فیلتر</button>
    <?php if ($qSearch !== '' || $fCat || $fStatus !== ''): ?><a class="btn btn-outline" href="products.php">حذف فیلترها</a><?php endif; ?>
  </form>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>تصویر</th><th>عنوان</th><th>دسته</th><th>قیمت تومان</th><th>موجودی</th><th>ویژگی‌ها</th><th>وضعیت</th><th>عملیات</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><img class="a-thumb" src="../images/<?php echo e($r['image']); ?>" alt=""></td>
        <td>
          <b><?php echo e(excerpt((string)$r['title_fa'], 36)); ?></b><br>
          <small dir="ltr"><?php echo e(excerpt((string)$r['slug'], 34)); ?></small>
        </td>
        <td><?php echo e($r['cat_name'] ?? '—'); ?></td>
        <td><?php echo e(fa_price((int)$r['price'])); ?></td>
        <td><?php echo (int)$r['stock'] <= 5 ? '<span class="num-low">' . fa_num((int)$r['stock']) . '</span>' : fa_num((int)$r['stock']); ?></td>
        <td>
          <div class="flag-row">
            <?php if (!empty($r['is_new'])): ?><span class="flag new">جدید</span><?php endif; ?>
            <?php if (!empty($r['is_sale'])): ?><span class="flag sale">حراج</span><?php endif; ?>
            <?php if (!empty($r['is_hot'])): ?><span class="flag hot">پرفروش روز</span><?php endif; ?>
            <?php if (!empty($r['is_special'])): ?><span class="flag special">شگفت‌انگیز</span><?php endif; ?>
            <?php if (!empty($r['is_bestseller'])): ?><span class="flag">پرفروش</span><?php endif; ?>
            <?php if (!$r['is_new'] && !$r['is_sale'] && !$r['is_hot'] && !$r['is_special'] && !$r['is_bestseller']): ?>—<?php endif; ?>
          </div>
        </td>
        <td>
          <form method="post" style="display:inline">
            <?php echo admin_csrf_field(); ?>
            <input type="hidden" name="mode" value="toggle">
            <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
            <button type="submit" class="act-link <?php echo (int)$r['status'] === 1 ? '' : 'warn'; ?>" title="تغییر وضعیت">
              <?php echo (int)$r['status'] === 1 ? '<span class="a-badge">فعال</span>' : '<span class="a-badge err">غیرفعال</span>'; ?>
            </button>
          </form>
        </td>
        <td style="white-space:nowrap">
          <a href="products.php?action=edit&amp;edit=<?php echo (int)$r['id']; ?>">ویرایش</a> ·
          <a href="products.php?delete=<?php echo (int)$r['id']; ?>" class="act-link danger">حذف</a>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8">محصولی با این فیلترها پیدا نشد.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?php if ($pages > 1): ?>
  <div class="a-pager">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a href="<?php echo $pagerBase; ?>page=<?php echo $i; ?>" class="<?php echo $i === $page ? 'on' : ''; ?>"><?php echo fa_num($i); ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
