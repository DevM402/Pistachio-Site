<?php
/**
 * admin/users.php — مدیریت مشتریان (جستجو، فعال/غیرفعال، جزئیات و سفارش‌های هر مشتری)
 * Customers management: search, enable/disable, details with their orders.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/guard.php';
admin_require();

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_verify()) {
    $mode = $_POST['mode'] ?? '';
    if ($mode === 'toggle') {
        $id = req_int($_POST, 'id', 0);
        // مدیر نباید خودش را غیرفعال کند (حساب ادمین جدول admins است؛ محافظت از آخرین راه ورود)
        $u = q_one('SELECT `status` FROM `' . T('users') . '` WHERE `id` = ?', [$id]);
        if ($u) {
            q('UPDATE `' . T('users') . '` SET `status` = ? WHERE `id` = ?', [(int)$u['status'] === 1 ? 0 : 1, $id]);
            $flash = ['ok', 'وضعیت حساب مشتری تغییر کرد.'];
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['err', 'توکن امنیتی نامعتبر است.'];
}

$viewId = req_int($_GET, 'view', 0);
$page = max(1, req_int($_GET, 'page', 1));
$perPage = 20;
$qSearch = req_str($_GET, 'q', 80);

$where = '';
$params = [];
if ($qSearch !== '') {
    $where = 'WHERE u.`username` LIKE ? OR u.`email` LIKE ?';
    $like = '%' . $qSearch . '%';
    $params = [$like, $like];
}

$view = $viewId ? q_one('SELECT * FROM `' . T('users') . '` WHERE `id` = ?', [$viewId]) : null;
$viewOrders = $view ? q_all('SELECT `id`, `code`, `total`, `status`, `created_at` FROM `' . T('orders') . '`
    WHERE `user_id` = ? ORDER BY `created_at` DESC LIMIT 30', [$viewId]) : [];
$viewReviews = $view ? q_all('SELECT r.`id`, r.`rating`, r.`body`, r.`status`, p.`title_fa` FROM `' . T('product_reviews') . '` r
    LEFT JOIN `' . T('products') . '` p ON p.`id` = r.`product_id`
    WHERE r.`user_id` = ? ORDER BY r.`created_at` DESC LIMIT 10', [$viewId]) : [];

$total = (int)q_val('SELECT COUNT(*) FROM `' . T('users') . '` u ' . $where, $params, 0);
$pages = max(1, ceil($total / $perPage));
$page = min($page, $pages);
$rows = q_all('SELECT u.*, (SELECT COUNT(*) FROM `' . T('orders') . '` o WHERE o.`user_id` = u.`id`) AS `orders_count`,
    (SELECT COALESCE(SUM(o.`total`), 0) FROM `' . T('orders') . '` o WHERE o.`user_id` = u.`id` AND o.`status` <> \'canceled\') AS `spent`
    FROM `' . T('users') . '` u ' . $where . '
    ORDER BY u.`created_at` DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);

$adminTitle = 'مشتریان';
$adminActive = 'users';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>

<?php if ($view): ?>
<div class="a-card">
  <h3>مشتری: <?php echo e($view['username']); ?></h3>
  <table class="a-table">
    <tbody>
      <tr><th>نام کاربری</th><td><?php echo e($view['username']); ?></td></tr>
      <tr><th>ایمیل</th><td class="cell-ltr"><?php echo e($view['email']); ?></td></tr>
      <tr><th>وضعیت حساب</th><td><?php echo (int)$view['status'] === 1 ? '<span class="a-badge">فعال</span>' : '<span class="a-badge err">غیرفعال</span>'; ?></td></tr>
      <tr><th>تاریخ عضویت</th><td><?php echo e(jalali_date_long(substr((string)$view['created_at'], 0, 10))); ?></td></tr>
      <tr><th>تعداد سفارش‌ها</th><td><?php echo fa_num(count($viewOrders)); ?></td></tr>
    </tbody>
  </table>
  <div class="a-actions">
    <a class="btn btn-outline" href="users.php">بازگشت به لیست</a>
  </div>
</div>

<div class="a-card">
  <h3>سفارش‌های این مشتری</h3>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>کد</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
    <tbody>
    <?php if ($viewOrders): foreach ($viewOrders as $o): ?>
      <tr>
        <td class="cell-ltr"><?php echo e($o['code']); ?></td>
        <td><?php echo e(fa_price((int)$o['total'])); ?> <small>تومان</small></td>
        <td><span class="a-badge"><?php echo e(order_status_label((string)$o['status'])); ?></span></td>
        <td><?php echo e(jalali_date_slash(substr((string)$o['created_at'], 0, 10))); ?></td>
        <td><a href="orders.php?view=<?php echo (int)$o['id']; ?>">مشاهده</a></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="5">این مشتری هنوز سفارشی ثبت نکرده است.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php if ($viewReviews): ?>
<div class="a-card">
  <h3>نظرات ثبت‌شده این مشتری</h3>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>محصول</th><th>امتیاز</th><th>متن</th><th>وضعیت</th></tr></thead>
    <tbody>
    <?php foreach ($viewReviews as $r): ?>
      <tr>
        <td><?php echo e(excerpt((string)$r['title_fa'], 30)); ?></td>
        <td><?php echo fa_num((int)$r['rating']); ?> ★</td>
        <td style="max-width:260px"><?php echo e(excerpt((string)$r['body'], 80)); ?></td>
        <td><?php echo (int)$r['status'] === 1 ? '<span class="a-badge">تأیید شده</span>' : '<span class="a-badge warn">در انتظار</span>'; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<?php endif; ?>

<?php else: ?>

<div class="a-card">
  <h3>مشتریان (<?php echo fa_num($total); ?>)</h3>
  <form method="get" action="users.php" class="a-toolbar">
    <div class="a-search">
      <svg class="ic" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5 L21 21"/></svg>
      <input type="text" name="q" placeholder="جستجوی نام کاربری یا ایمیل..." value="<?php echo e($qSearch); ?>">
    </div>
    <button class="btn btn-outline" type="submit">جستجو</button>
    <?php if ($qSearch !== ''): ?><a class="btn btn-outline" href="users.php">حذف جستجو</a><?php endif; ?>
  </form>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>نام کاربری</th><th>ایمیل</th><th>سفارش‌ها</th><th>مجموع خرید</th><th>وضعیت</th><th>تاریخ عضویت</th><th>عملیات</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $u): ?>
      <tr>
        <td><?php echo e($u['username']); ?></td>
        <td class="cell-ltr"><?php echo e($u['email']); ?></td>
        <td><?php echo fa_num((int)$u['orders_count']); ?></td>
        <td><?php echo e(fa_price((int)$u['spent'])); ?> <small>تومان</small></td>
        <td>
          <form method="post" style="display:inline"><?php echo admin_csrf_field(); ?>
            <input type="hidden" name="mode" value="toggle">
            <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
            <button type="submit" class="act-link">
              <?php echo (int)$u['status'] === 1 ? '<span class="a-badge">فعال</span>' : '<span class="a-badge err">غیرفعال</span>'; ?>
            </button>
          </form>
        </td>
        <td><?php echo e(jalali_date_slash(substr((string)$u['created_at'], 0, 10))); ?></td>
        <td><a href="users.php?view=<?php echo (int)$u['id']; ?>">جزئیات</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">مشتری‌ای یافت نشد.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?php if ($pages > 1): ?>
  <div class="a-pager">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a href="users.php?page=<?php echo $i; ?><?php echo $qSearch !== '' ? '&amp;q=' . e($qSearch) : ''; ?>" class="<?php echo $i === $page ? 'on' : ''; ?>"><?php echo fa_num($i); ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
  <p class="a-help" style="margin-top:10px">غیرفعال‌کردن حساب فقط ورود مشتری را مسدود می‌کند؛ گذرواژه‌ها به‌صورت هش (Argon2id/bcrypt) ذخیره می‌شوند و قابل مشاهده نیستند.</p>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
