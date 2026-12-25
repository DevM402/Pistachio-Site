<?php
/**
 * admin/messages.php — پیام‌های فرم تماس (جستجو، تب‌ها، علامت خوانده‌شده، حذف)
 * Contact messages management with search, tabs and read toggle.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/guard.php';
admin_require();

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_verify()) {
    $mode = $_POST['mode'] ?? '';
    if ($mode === 'read' || $mode === 'unread') {
        q('UPDATE `' . T('contact_messages') . '` SET `is_read` = ? WHERE `id` = ?', [$mode === 'read' ? 1 : 0, req_int($_POST, 'id', 0)]);
        $flash = ['ok', $mode === 'read' ? 'پیام به‌عنوان خوانده‌شده علامت خورد.' : 'پیام به حالت جدید برگشت.'];
    } elseif ($mode === 'delete') {
        q('DELETE FROM `' . T('contact_messages') . '` WHERE `id` = ?', [req_int($_POST, 'id', 0)]);
        $flash = ['ok', 'پیام حذف شد.'];
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['err', 'توکن امنیتی نامعتبر است.'];
}

$unreadCount = (int)q_val('SELECT COUNT(*) FROM `' . T('contact_messages') . '` WHERE `is_read` = 0', [], 0);
$readCount = (int)q_val('SELECT COUNT(*) FROM `' . T('contact_messages') . '` WHERE `is_read` = 1', [], 0);

$viewId = req_int($_GET, 'view', 0);
$view = $viewId ? q_one('SELECT * FROM `' . T('contact_messages') . '` WHERE `id` = ?', [$viewId]) : null;
if ($view && (int)$view['is_read'] === 0) {
    q('UPDATE `' . T('contact_messages') . '` SET `is_read` = 1 WHERE `id` = ?', [$viewId]);
    $view['is_read'] = 1;
}

// تب و جستجو / tab & search
$stFilter = (string)($_GET['st'] ?? '');
$qSearch = req_str($_GET, 'q', 80);
$where = [];
$params = [];
if ($stFilter === 'unread') {
    $where[] = '`is_read` = 0';
} elseif ($stFilter === 'read') {
    $where[] = '`is_read` = 1';
}
if ($qSearch !== '') {
    $where[] = '(`name` LIKE ? OR `phone` LIKE ? OR `subject` LIKE ? OR `message` LIKE ?)';
    $like = '%' . $qSearch . '%';
    array_push($params, $like, $like, $like, $like);
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$rows = q_all('SELECT * FROM `' . T('contact_messages') . '` ' . $whereSql . ' ORDER BY `created_at` DESC LIMIT 150', $params);

$adminTitle = 'پیام‌های تماس';
$adminActive = 'messages';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>

<?php if ($view): ?>
<div class="a-card">
  <h3>پیام از <?php echo e($view['name']); ?></h3>
  <table class="a-table">
    <tbody>
      <tr><th>تلفن</th><td class="cell-ltr"><?php echo e($view['phone']); ?></td></tr>
      <tr><th>موضوع</th><td><?php echo e($view['subject']); ?></td></tr>
      <tr><th>تاریخ</th><td><?php echo e(jalali_date_long(substr((string)$view['created_at'], 0, 10))); ?></td></tr>
      <tr><th>IP</th><td class="cell-ltr"><?php echo e($view['ip'] ?? '—'); ?></td></tr>
      <tr><th>متن</th><td style="line-height:2"><?php echo e($view['message']); ?></td></tr>
    </tbody>
  </table>
  <div class="a-actions no-print">
    <a class="btn btn-dark" href="mailto:<?php echo e(s('contact_email', 'info@example.com')); ?>?subject=<?php echo rawurlencode('پاسخ: ' . $view['subject']); ?>">پاسخ با ایمیل فروشگاه</a>
    <a class="btn btn-outline" href="messages.php">بازگشت به لیست</a>
  </div>
</div>
<?php else: ?>

<div class="a-card">
  <h3>پیام‌ها</h3>
  <div class="a-tabs">
    <a href="messages.php"<?php echo $stFilter === '' ? ' class="on"' : ''; ?>>همه <span class="t-count"><?php echo fa_num($unreadCount + $readCount); ?></span></a>
    <a href="messages.php?st=unread"<?php echo $stFilter === 'unread' ? ' class="on"' : ''; ?>>جدید <span class="t-count"><?php echo fa_num($unreadCount); ?></span></a>
    <a href="messages.php?st=read"<?php echo $stFilter === 'read' ? ' class="on"' : ''; ?>>خوانده‌شده <span class="t-count"><?php echo fa_num($readCount); ?></span></a>
  </div>
  <form method="get" action="messages.php" class="a-toolbar">
    <?php if ($stFilter !== ''): ?><input type="hidden" name="st" value="<?php echo e($stFilter); ?>"><?php endif; ?>
    <div class="a-search">
      <svg class="ic" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5 L21 21"/></svg>
      <input type="text" name="q" placeholder="جستجو در نام، تلفن، موضوع و متن..." value="<?php echo e($qSearch); ?>">
    </div>
    <button class="btn btn-outline" type="submit">جستجو</button>
    <?php if ($qSearch !== ''): ?><a class="btn btn-outline" href="messages.php<?php echo $stFilter ? '?st=' . e($stFilter) : ''; ?>">حذف جستجو</a><?php endif; ?>
  </form>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>نام</th><th>تلفن</th><th>موضوع</th><th>وضعیت</th><th>تاریخ</th><th>عملیات</th></tr></thead>
    <tbody>
    <?php if ($rows): foreach ($rows as $m): ?>
      <tr>
        <td><?php echo e($m['name']); ?></td>
        <td class="cell-ltr"><?php echo e($m['phone']); ?></td>
        <td><?php echo e(excerpt((string)$m['subject'], 36)); ?></td>
        <td><?php echo (int)$m['is_read'] === 0 ? '<span class="a-badge warn">جدید</span>' : '<span class="a-badge gray">خوانده شده</span>'; ?></td>
        <td><?php echo e(jalali_date_slash(substr((string)$m['created_at'], 0, 10))); ?></td>
        <td style="white-space:nowrap">
          <a href="messages.php?view=<?php echo (int)$m['id']; ?>">مشاهده</a> ·
          <form method="post" style="display:inline"><?php echo admin_csrf_field(); ?>
            <input type="hidden" name="mode" value="<?php echo (int)$m['is_read'] === 0 ? 'read' : 'unread'; ?>">
            <input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>">
            <button type="submit" class="act-link warn"><?php echo (int)$m['is_read'] === 0 ? 'خواندم' : 'جدید کن'; ?></button>
          </form> ·
          <form method="post" style="display:inline" class="js-confirm" data-confirm="این پیام حذف شود؟"><?php echo admin_csrf_field(); ?>
            <input type="hidden" name="mode" value="delete">
            <input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>">
            <button type="submit" class="act-link danger">حذف</button>
          </form>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="6">پیامی وجود ندارد.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
