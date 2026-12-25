<?php
/**
 * admin/orders.php — مدیریت سفارش‌ها (جستجو، تب‌های وضعیت، تغییر وضعیت، فاکتور چاپی)
 * Orders management: search, status tabs, quick status change, printable invoice.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/guard.php';
admin_require();
coupons_migrate(); // ستون‌های coupon_code/discount برای نصب‌های قبلی

$flash = null;
$errors = [];
$allowed = ['pending', 'processing', 'shipped', 'delivered', 'canceled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_verify()) {
        $errors[] = 'توکن امنیتی نامعتبر است.';
    } elseif (($_POST['mode'] ?? '') === 'status') {
        $id = req_int($_POST, 'id', 0);
        $status = (string)($_POST['status'] ?? '');
        if (in_array($status, $allowed, true)) {
            q('UPDATE `' . T('orders') . '` SET `status` = ? WHERE `id` = ?', [$status, $id]);
            $flash = ['ok', 'وضعیت سفارش به‌روزرسانی شد.'];
        } else {
            $errors[] = 'وضعیت نامعتبر است.';
        }
    }
}

$statusCounts = [];
foreach (q_all('SELECT `status`, COUNT(*) AS c FROM `' . T('orders') . '` GROUP BY `status`') as $r) {
    $statusCounts[(string)$r['status']] = (int)$r['c'];
}
$totalAll = array_sum($statusCounts);

$viewId = req_int($_GET, 'view', 0);
$page = max(1, req_int($_GET, 'page', 1));
$perPage = 15;
$filter = (string)($_GET['status'] ?? '');
$qSearch = req_str($_GET, 'q', 80);

$where = [];
$params = [];
if (in_array($filter, $allowed, true)) {
    $where[] = '`status` = ?';
    $params[] = $filter;
}
if ($qSearch !== '') {
    $where[] = '(`code` LIKE ? OR `name` LIKE ? OR `phone` LIKE ?)';
    $like = '%' . $qSearch . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int)q_val("SELECT COUNT(*) FROM `" . T('orders') . "` $whereSql", $params, 0);
$pages = max(1, ceil($total / $perPage));
$page = min($page, $pages);
$rows = q_all("SELECT * FROM `" . T('orders') . "` $whereSql ORDER BY `created_at` DESC
    LIMIT $perPage OFFSET " . (($page - 1) * $perPage), $params);

$view = $viewId ? q_one('SELECT * FROM `' . T('orders') . '` WHERE `id` = ?', [$viewId]) : null;
$items = $view ? q_all('SELECT * FROM `' . T('order_items') . '` WHERE `order_id` = ?', [(int)$view['id']]) : [];

$pagerQ = http_build_query(array_filter(['status' => in_array($filter, $allowed, true) ? $filter : null, 'q' => $qSearch]));
$pagerBase = 'orders.php' . ($pagerQ ? '?' . $pagerQ . '&amp;' : '?');

$adminTitle = 'سفارش‌ها';
$adminActive = 'orders';
$adminPrint = ($view && ($_GET['print'] ?? '') === '1');
require __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="a-alert err"><?php echo e($er); ?></div><?php endforeach; ?>

<?php if ($view): ?>
<div class="a-card">
  <div class="invoice-head">
    <h3>فاکتور سفارش <span dir="ltr"><?php echo e($view['code']); ?></span></h3>
  </div>
  <table class="a-table">
    <tbody>
      <tr><th>نام مشتری</th><td><?php echo e($view['name']); ?></td></tr>
      <tr><th>تلفن</th><td class="cell-ltr"><?php echo e($view['phone']); ?></td></tr>
      <tr><th>ایمیل</th><td class="cell-ltr"><?php echo e($view['email'] ?? '—'); ?></td></tr>
      <tr><th>آدرس</th><td><?php echo e($view['city'] . ' — ' . $view['address']); ?> <?php echo $view['postal_code'] ? '(کد پستی: ' . e($view['postal_code']) . ')' : ''; ?></td></tr>
      <tr><th>توضیحات</th><td><?php echo e($view['note'] ?? '—'); ?></td></tr>
      <tr><th>تاریخ ثبت</th><td><?php echo e(jalali_date_long(substr((string)$view['created_at'], 0, 10))); ?></td></tr>
      <?php if (!empty($view['coupon_code'])): ?>
      <tr><th>کد تخفیف</th><td class="cell-ltr"><?php echo e($view['coupon_code']); ?></td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  <h3 style="margin-top:18px">اقلام سفارش</h3>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>محصول</th><th>قیمت واحد</th><th>تعداد</th><th>جمع</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr>
        <td><?php echo e($it['title_fa']); ?></td>
        <td><?php echo e(fa_price((int)$it['price'])); ?> <small>تومان</small></td>
        <td><?php echo fa_num((int)$it['qty']); ?></td>
        <td><?php echo e(fa_price((int)$it['price'] * (int)$it['qty'])); ?> <small>تومان</small></td>
      </tr>
    <?php endforeach; ?>
      <tr><th>جمع اقلام</th><td colspan="3"><?php echo e(fa_price((int)$view['subtotal'])); ?> <small>تومان</small></td></tr>
      <tr><th>ارسال</th><td colspan="3"><?php echo (int)$view['shipping'] === 0 ? 'رایگان' : (e(fa_price((int)$view['shipping'])) . ' تومان'); ?></td></tr>
      <?php if ((int)($view['discount'] ?? 0) > 0): ?>
      <tr><th>تخفیف<?php echo !empty($view['coupon_code']) ? ' (کد ' . e($view['coupon_code']) . ')' : ''; ?></th><td colspan="3">− <?php echo e(fa_price((int)$view['discount'])); ?> تومان</td></tr>
      <?php endif; ?>
      <tr><th>مبلغ نهایی</th><td colspan="3"><b><?php echo e(fa_price((int)$view['total'])); ?> تومان</b></td></tr>
    </tbody>
  </table>
  </div>

  <form method="post" action="orders.php?view=<?php echo (int)$view['id']; ?>" class="no-print" style="margin-top:16px">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="status">
    <input type="hidden" name="id" value="<?php echo (int)$view['id']; ?>">
    <label class="a-label">تغییر وضعیت</label>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <select class="a-select" name="status" style="max-width:220px">
        <?php foreach (['pending' => 'در انتظار بررسی', 'processing' => 'در حال پردازش', 'shipped' => 'ارسال شده', 'delivered' => 'تحویل شده', 'canceled' => 'لغو شده'] as $k => $lbl): ?>
        <option value="<?php echo e($k); ?>"<?php echo $view['status'] === $k ? ' selected' : ''; ?>><?php echo e($lbl); ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-dark" type="submit">ذخیره وضعیت</button>
      <button class="btn btn-outline print-btn" type="button" onclick="window.print()">چاپ فاکتور</button>
      <a class="btn btn-outline" href="orders.php">بازگشت</a>
    </div>
  </form>
</div>
<?php else: ?>

<div class="a-card">
  <h3>لیست سفارش‌ها (<?php echo fa_num($totalAll); ?>)</h3>
  <div class="a-tabs">
    <a href="orders.php"<?php echo $filter === '' ? ' class="on"' : ''; ?>>همه <span class="t-count"><?php echo fa_num($totalAll); ?></span></a>
    <?php
    $tabs = ['pending' => 'در انتظار', 'processing' => 'در پردازش', 'shipped' => 'ارسال شده', 'delivered' => 'تحویل شده', 'canceled' => 'لغو شده'];
    foreach ($tabs as $k => $lbl): ?>
    <a href="orders.php?status=<?php echo e($k); ?>"<?php echo $filter === $k ? ' class="on"' : ''; ?>><?php echo e($lbl); ?> <span class="t-count"><?php echo fa_num($statusCounts[$k] ?? 0); ?></span></a>
    <?php endforeach; ?>
  </div>
  <form method="get" action="orders.php" class="a-toolbar">
    <?php if (in_array($filter, $allowed, true)): ?><input type="hidden" name="status" value="<?php echo e($filter); ?>"><?php endif; ?>
    <div class="a-search">
      <svg class="ic" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5 L21 21"/></svg>
      <input type="text" name="q" placeholder="جستجوی کد سفارش، نام یا تلفن..." value="<?php echo e($qSearch); ?>">
    </div>
    <button class="btn btn-outline" type="submit">جستجو</button>
    <?php if ($qSearch !== ''): ?><a class="btn btn-outline" href="orders.php<?php echo $filter ? '?status=' . e($filter) : ''; ?>">حذف جستجو</a><?php endif; ?>
  </form>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>کد</th><th>مشتری</th><th>تلفن</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ</th><th>تغییر سریع</th><th></th></tr></thead>
    <tbody>
    <?php if ($rows): foreach ($rows as $o): ?>
      <tr>
        <td class="cell-ltr"><?php echo e($o['code']); ?></td>
        <td><?php echo e($o['name']); ?></td>
        <td class="cell-ltr"><?php echo e($o['phone']); ?></td>
        <td><?php echo e(fa_price((int)$o['total'])); ?> <small>تومان</small></td>
        <td><span class="a-badge <?php echo ['pending' => 'warn', 'processing' => 'blue', 'shipped' => 'gold', 'delivered' => '', 'canceled' => 'err'][(string)$o['status']] ?? 'gray'; ?>">
            <?php echo e(order_status_label((string)$o['status'])); ?></span></td>
        <td><?php echo e(jalali_date_slash(substr((string)$o['created_at'], 0, 10))); ?></td>
        <td class="no-print">
          <form method="post" style="display:flex;gap:6px;align-items:center">
            <?php echo admin_csrf_field(); ?>
            <input type="hidden" name="mode" value="status">
            <input type="hidden" name="id" value="<?php echo (int)$o['id']; ?>">
            <select class="a-select" name="status" style="min-width:110px;padding:5px 8px;font-size:12px">
              <?php foreach ($tabs as $k => $lbl): ?>
              <option value="<?php echo e($k); ?>"<?php echo $o['status'] === $k ? ' selected' : ''; ?>><?php echo e($lbl); ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="act-link">ثبت</button>
          </form>
        </td>
        <td style="white-space:nowrap"><a href="orders.php?view=<?php echo (int)$o['id']; ?>">مشاهده</a></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="8">سفارشی یافت نشد.</td></tr>
    <?php endif; ?>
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
