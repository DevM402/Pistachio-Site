<?php
/**
 * admin/subscribers.php — خبرنامه سایت (لیست اعضا، خروجی CSV، حذف)
 * Newsletter subscribers: list, CSV export, delete.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/guard.php';
admin_require();

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_verify()) {
    if (($_POST['mode'] ?? '') === 'delete') {
        q('DELETE FROM `' . T('subscribers') . '` WHERE `id` = ?', [req_int($_POST, 'id', 0)]);
        $flash = ['ok', 'عضو از خبرنامه حذف شد.'];
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['err', 'توکن امنیتی نامعتبر است.'];
}

// خروجی CSV / CSV export
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="newsletter-subscribers-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    // BOM برای نمایش صحیح فارسی در اکسل
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['email', 'ip', 'created_at']);
    foreach (q_all('SELECT `email`, `ip`, `created_at` FROM `' . T('subscribers') . '` ORDER BY `created_at` DESC') as $r) {
        // جلوگیری از تزریق فرمول اکسل / prevent CSV formula injection
        $email = (string)$r['email'];
        if ($email !== '' && in_array($email[0], ['=', '+', '-', '@'], true)) {
            $email = "'" . $email;
        }
        fputcsv($out, [$email, (string)$r['ip'], (string)$r['created_at']]);
    }
    fclose($out);
    exit;
}

$page = max(1, req_int($_GET, 'page', 1));
$perPage = 30;
$qSearch = req_str($_GET, 'q', 100);
$where = '';
$params = [];
if ($qSearch !== '') {
    $where = 'WHERE `email` LIKE ?';
    $params = ['%' . $qSearch . '%'];
}
$total = (int)q_val('SELECT COUNT(*) FROM `' . T('subscribers') . '` ' . $where, $params, 0);
$pages = max(1, ceil($total / $perPage));
$page = min($page, $pages);
$rows = q_all('SELECT * FROM `' . T('subscribers') . '` ' . $where . '
    ORDER BY `created_at` DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);

$adminTitle = 'خبرنامه';
$adminActive = 'subscribers';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>

<div class="a-card">
  <div class="admin-topbar" style="margin-bottom:12px">
    <h3 style="margin:0">اعضای خبرنامه (<?php echo fa_num($total); ?>)</h3>
    <a class="btn btn-dark" href="subscribers.php?export=csv">خروجی CSV</a>
  </div>
  <form method="get" action="subscribers.php" class="a-toolbar">
    <div class="a-search">
      <svg class="ic" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5 L21 21"/></svg>
      <input type="text" name="q" placeholder="جستجوی ایمیل..." value="<?php echo e($qSearch); ?>">
    </div>
    <button class="btn btn-outline" type="submit">جستجو</button>
    <?php if ($qSearch !== ''): ?><a class="btn btn-outline" href="subscribers.php">حذف جستجو</a><?php endif; ?>
  </form>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>ایمیل</th><th>IP</th><th>تاریخ عضویت</th><th>عملیات</th></tr></thead>
    <tbody>
    <?php if ($rows): foreach ($rows as $s): ?>
      <tr>
        <td class="cell-ltr"><?php echo e($s['email']); ?></td>
        <td class="cell-ltr"><?php echo e($s['ip'] ?? '—'); ?></td>
        <td><?php echo e(jalali_date_slash(substr((string)$s['created_at'], 0, 10))); ?></td>
        <td>
          <form method="post" style="display:inline" class="js-confirm" data-confirm="این عضو حذف شود؟"><?php echo admin_csrf_field(); ?>
            <input type="hidden" name="mode" value="delete">
            <input type="hidden" name="id" value="<?php echo (int)$s['id']; ?>">
            <button type="submit" class="act-link danger">حذف</button>
          </form>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="4">هنوز کسی در خبرنامه عضو نشده است.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
  <?php if ($pages > 1): ?>
  <div class="a-pager">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a href="subscribers.php?page=<?php echo $i; ?><?php echo $qSearch !== '' ? '&amp;q=' . e($qSearch) : ''; ?>" class="<?php echo $i === $page ? 'on' : ''; ?>"><?php echo fa_num($i); ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
  <p class="a-help" style="margin-top:10px">ایمیل‌ها از فرم خبرنامه فوتر سایت جمع‌آوری می‌شوند؛ خروجی CSV برای ایمیل‌مارکتینگ قابل استفاده است.</p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
