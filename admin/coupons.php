<?php
/**
 * admin/coupons.php — ساخت و مدیریت کدهای تخفیف (درصدی یا ارسال رایگان)
 * Coupons CRUD: custom code, percent off or free shipping, limits & expiry.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/guard.php';
admin_require();
coupons_migrate();

$flash = null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_verify()) {
        $errors[] = 'توکن امنیتی نامعتبر است.';
    } else {
        $mode = $_POST['mode'] ?? '';
        if ($mode === 'delete') {
            $id = req_int($_POST, 'id', 0);
            q('DELETE FROM `' . T('coupons') . '` WHERE `id` = ?', [$id]);
            $flash = ['ok', 'کد تخفیف حذف شد.'];
        } elseif ($mode === 'toggle') {
            $id = req_int($_POST, 'id', 0);
            $c = q_one('SELECT `status` FROM `' . T('coupons') . '` WHERE `id` = ?', [$id]);
            if ($c) {
                q('UPDATE `' . T('coupons') . '` SET `status` = ? WHERE `id` = ?',
                    [(int)$c['status'] === 1 ? 0 : 1, $id]);
                $flash = ['ok', 'وضعیت کد تخفیف تغییر کرد.'];
            }
        } elseif ($mode === 'save') {
            $id = req_int($_POST, 'id', 0);
            $code = coupon_normalize(req_str($_POST, 'code', 40));
            $type = (string)($_POST['type'] ?? 'percent') === 'free_shipping' ? 'free_shipping' : 'percent';
            $value = req_int($_POST, 'value', 0);
            $minOrder = req_int($_POST, 'min_order', 0);
            $maxUses = req_int($_POST, 'max_uses', 0);
            $expiresRaw = latin_num(trim((string)($_POST['expires_at'] ?? '')));
            $status = (string)($_POST['status'] ?? '1') === '0' ? 0 : 1;

            if (!preg_match('/^[A-Z0-9_-]{3,40}$/', $code)) {
                $errors[] = 'کد تخفیف باید ۳ تا ۴۰ کاراکتر و شامل حروف انگلیسی، عدد، خط تیره یا زیرخط باشد.';
            }
            if ($type === 'percent' && ($value < 1 || $value > 90)) {
                $errors[] = 'درصد تخفیف باید عددی بین ۱ تا ۹۰ باشد.';
            }
            if ($minOrder < 0 || $maxUses < 0) {
                $errors[] = 'مقادیر حداقل سبد و سقف استفاده نمی‌توانند منفی باشند.';
            }
            if ($expiresRaw !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiresRaw)) {
                $errors[] = 'تاریخ انقضا معتبر نیست.';
            }
            if (!$errors) {
                // یکتا بودن کد / unique code (except self)
                $dupe = q_one('SELECT `id` FROM `' . T('coupons') . '` WHERE `code` = ? AND `id` <> ? LIMIT 1', [$code, $id]);
                if ($dupe) {
                    $errors[] = 'این کد تخفیف قبلاً ثبت شده است؛ کد دیگری انتخاب کنید.';
                }
            }
            if (!$errors) {
                $expires = $expiresRaw !== '' ? $expiresRaw . ' 23:59:59' : null;
                if ($id) {
                    q('UPDATE `' . T('coupons') . '` SET
                        `code` = ?, `type` = ?, `value` = ?, `min_order` = ?, `max_uses` = ?,
                        `expires_at` = ?, `status` = ?
                       WHERE `id` = ?',
                        [$code, $type, $type === 'percent' ? $value : 0, $minOrder, $maxUses, $expires, $status, $id]);
                    $flash = ['ok', 'کد تخفیف ویرایش شد.'];
                } else {
                    q('INSERT INTO `' . T('coupons') . '`
                        (`code`, `type`, `value`, `min_order`, `max_uses`, `expires_at`, `status`, `created_at`)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                        [$code, $type, $type === 'percent' ? $value : 0, $minOrder, $maxUses,
                         $expires, $status, date('Y-m-d H:i:s')]);
                    $flash = ['ok', 'کد تخفیف جدید ساخته شد.'];
                }
            }
        }
    }
}

$action = $_GET['action'] ?? 'list';
$editId = req_int($_GET, 'edit', 0);
$deleteId = req_int($_GET, 'delete', 0);
$qSearch = coupon_normalize(req_str($_GET, 'q', 40));
$fStatus = (string)($_GET['st'] ?? '');

$where = [];
$params = [];
if ($qSearch !== '') {
    $where[] = '`code` LIKE ?';
    $params[] = '%' . $qSearch . '%';
}
if ($fStatus === '1' || $fStatus === '0') {
    $where[] = '`status` = ?';
    $params[] = (int)$fStatus;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$editing = $editId ? q_one('SELECT * FROM `' . T('coupons') . '` WHERE `id` = ?', [$editId]) : null;
$total = (int)q_val('SELECT COUNT(*) FROM `' . T('coupons') . '` ' . $whereSql, $params, 0);
$page = max(1, req_int($_GET, 'page', 1));
$perPage = 12;
$pages = max(1, ceil($total / $perPage));
$page = min($page, $pages);
$rows = q_all('SELECT * FROM `' . T('coupons') . '` ' . $whereSql . '
    ORDER BY `id` DESC
    LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);

$now = date('Y-m-d H:i:s');
$pagerQ = http_build_query(array_filter(['q' => $qSearch, 'st' => $fStatus !== '' ? $fStatus : null]));
$pagerBase = 'coupons.php' . ($pagerQ ? '?' . $pagerQ . '&amp;' : '?');

$adminTitle = 'کدهای تخفیف';
$adminActive = 'coupons';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="a-alert err"><?php echo e($er); ?></div><?php endforeach; ?>

<?php if ($action === 'edit' || $action === 'add'): ?>
<div class="a-card">
  <h3><?php echo $editing ? 'ویرایش کد تخفیف' : 'ساخت کد تخفیف جدید'; ?></h3>
  <form method="post" action="coupons.php?action=<?php echo $editing ? 'edit&amp;edit=' . (int)$editing['id'] : 'add'; ?>">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="save">
    <input type="hidden" name="id" value="<?php echo (int)($editing['id'] ?? 0); ?>">
    <div class="a-form">
      <div><label class="a-label">کد تخفیف *</label><input class="a-input" type="text" name="code" required maxlength="40" dir="ltr" placeholder="مثال: NOWRUZ1404" value="<?php echo e($editing['code'] ?? ''); ?>"><div class="a-help">همان نامی که مشتری در صفحه پرداخت وارد می‌کند. حروف انگلیسی، عدد، خط تیره و زیرخط مجاز است (خودکار به حروف بزرگ تبدیل می‌شود).</div></div>
      <div><label class="a-label">نوع تخفیف *</label>
        <select class="a-select" name="type" id="couponType">
          <option value="percent"<?php echo ($editing['type'] ?? 'percent') === 'percent' ? ' selected' : ''; ?>>درصدی (کم کردن از مبلغ اقلام)</option>
          <option value="free_shipping"<?php echo ($editing['type'] ?? '') === 'free_shipping' ? ' selected' : ''; ?>>ارسال رایگان</option>
        </select></div>
      <div id="couponValueRow"><label class="a-label">درصد تخفیف *</label><input class="a-input" type="number" name="value" min="1" max="90" value="<?php echo (int)($editing['value'] ?? 20); ?>"><div class="a-help">مثلاً ۲۰ یعنی ۲۰٪ از جمع اقلام کم می‌شود (حداکثر ۹۰٪).</div></div>
      <div><label class="a-label">حداقل مبلغ سبد (تومان)</label><input class="a-input" type="number" name="min_order" min="0" value="<?php echo (int)($editing['min_order'] ?? 0); ?>"><div class="a-help">صفر یعنی بدون حداقل مبلغ.</div></div>
      <div><label class="a-label">سقف استفاده</label><input class="a-input" type="number" name="max_uses" min="0" value="<?php echo (int)($editing['max_uses'] ?? 0); ?>"><div class="a-help">تعداد کل دفعاتی که این کد می‌تواند استفاده شود؛ صفر = نامحدود.</div></div>
      <div><label class="a-label">تاریخ انقضا</label><input class="a-input" type="date" name="expires_at" dir="ltr" value="<?php echo e($editing['expires_at'] ? substr((string)$editing['expires_at'], 0, 10) : ''); ?>"><div class="a-help">خالی = بدون انقضا. کد تا پایان روز انتخابی معتبر است.</div></div>
      <div><label class="a-label">وضعیت</label>
        <select class="a-select" name="status">
          <option value="1"<?php echo (int)($editing['status'] ?? 1) === 1 ? ' selected' : ''; ?>>فعال (قابل استفاده در پرداخت)</option>
          <option value="0"<?php echo (int)($editing['status'] ?? 1) === 0 ? ' selected' : ''; ?>>غیرفعال</option>
        </select></div>
    </div>
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">ذخیره</button>
      <a class="btn btn-outline" href="coupons.php">انصراف</a>
    </div>
  </form>
</div>
<script>
// نمایش/پنهان‌سازی فیلد درصد بر اساس نوع کد / toggle percent field by type
(function () {
  var t = document.getElementById('couponType');
  if (!t) return;
  var row = document.getElementById('couponValueRow');
  function sync() { row.style.display = t.value === 'percent' ? '' : 'none'; }
  t.addEventListener('change', sync);
  sync();
})();
</script>
<?php else: ?>

<?php if ($deleteId): ?>
<div class="a-card">
  <h3>حذف کد تخفیف #<?php echo fa_num($deleteId); ?></h3>
  <p style="margin-bottom:14px">آیا از حذف این کد تخفیف مطمئن هستید؟ سفارش‌هایی که قبلاً با این کد ثبت شده‌اند بدون تغییر باقی می‌مانند.</p>
  <form method="post" action="coupons.php">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="delete">
    <input type="hidden" name="id" value="<?php echo $deleteId; ?>">
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">بله، حذف شود</button>
      <a class="btn btn-outline" href="coupons.php">انصراف</a>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="a-card">
  <div class="admin-topbar" style="margin-bottom:12px">
    <h3 style="margin:0">کدهای تخفیف (<?php echo fa_num($total); ?>)</h3>
    <a class="btn btn-dark" href="coupons.php?action=add">ساخت کد تخفیف</a>
  </div>
  <form method="get" action="coupons.php" class="a-toolbar">
    <div class="a-search">
      <svg class="ic" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5 L21 21"/></svg>
      <input type="text" name="q" placeholder="جستجوی کد..." value="<?php echo e($qSearch); ?>">
    </div>
    <select class="a-select" name="st">
      <option value="">همه وضعیت‌ها</option>
      <option value="1"<?php echo $fStatus === '1' ? ' selected' : ''; ?>>فعال</option>
      <option value="0"<?php echo $fStatus === '0' ? ' selected' : ''; ?>>غیرفعال</option>
    </select>
    <button class="btn btn-outline" type="submit">اعمال فیلتر</button>
    <?php if ($qSearch !== '' || $fStatus !== ''): ?><a class="btn btn-outline" href="coupons.php">حذف فیلترها</a><?php endif; ?>
  </form>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>کد</th><th>نوع تخفیف</th><th>حداقل سبد</th><th>سقف/استفاده</th><th>انقضا</th><th>وضعیت</th><th>عملیات</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <?php
        $expired = $r['expires_at'] && strtotime((string)$r['expires_at']) < time();
        $exhausted = (int)$r['max_uses'] > 0 && (int)$r['used_count'] >= (int)$r['max_uses'];
      ?>
      <tr>
        <td><b dir="ltr"><?php echo e($r['code']); ?></b></td>
        <td><?php echo e(coupon_type_label((string)$r['type'], (int)$r['value'])); ?></td>
        <td><?php echo (int)$r['min_order'] > 0 ? e(fa_price((int)$r['min_order'])) . ' <small>تومان</small>' : '—'; ?></td>
        <td><?php echo (int)$r['max_uses'] > 0 ? fa_num((int)$r['used_count']) . ' از ' . fa_num((int)$r['max_uses']) : fa_num((int)$r['used_count']) . ' استفاده'; ?></td>
        <td><?php echo $r['expires_at'] ? e(jalali_date_slash(substr((string)$r['expires_at'], 0, 10))) . ($expired ? ' <span class="a-badge err">منقضی</span>' : '') : '—'; ?></td>
        <td>
          <?php if ((int)$r['status'] !== 1): ?>
            <span class="a-badge err">غیرفعال</span>
          <?php elseif ($expired || $exhausted): ?>
            <span class="a-badge warn">تمام/منقضی</span>
          <?php else: ?>
            <span class="a-badge">فعال</span>
          <?php endif; ?>
        </td>
        <td style="white-space:nowrap">
          <form method="post" style="display:inline">
            <?php echo admin_csrf_field(); ?>
            <input type="hidden" name="mode" value="toggle">
            <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
            <button type="submit" class="act-link" title="فعال/غیرفعال"><?php echo (int)$r['status'] === 1 ? 'غیرفعال‌سازی' : 'فعال‌سازی'; ?></button>
          </form>
          ·
          <a href="coupons.php?action=edit&amp;edit=<?php echo (int)$r['id']; ?>">ویرایش</a> ·
          <a href="coupons.php?delete=<?php echo (int)$r['id']; ?>" class="act-link danger">حذف</a>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">هنوز کد تخفیفی ساخته نشده است. با دکمه «ساخت کد تخفیف» اولین کد را بسازید.</td></tr><?php endif; ?>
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
