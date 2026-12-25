<?php
/**
 * admin/reviews.php — مدیریت دیدگاه‌ها (نظرات محصولات + دیدگاه‌های مقالات) با تب فیلتر
 * Reviews & comments moderation with filter tabs.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/guard.php';
admin_require();

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_verify()) {
    $mode = $_POST['mode'] ?? '';
    $id = req_int($_POST, 'id', 0);
    if ($mode === 'approve' || $mode === 'unapprove') {
        $newStatus = $mode === 'approve' ? 1 : 0;
        if (($_POST['type'] ?? '') === 'review') {
            q('UPDATE `' . T('product_reviews') . '` SET `status` = ? WHERE `id` = ?', [$newStatus, $id]);
            $flash = ['ok', $newStatus === 1 ? 'نظر محصول تأیید شد.' : 'نظر محصول به حالت در انتظار برگشت.'];
        } else {
            $c = q_one('SELECT `post_id` FROM `' . T('post_comments') . '` WHERE `id` = ?', [$id]);
            q('UPDATE `' . T('post_comments') . '` SET `status` = ? WHERE `id` = ?', [$newStatus, $id]);
            if ($c) {
                q('UPDATE `' . T('posts') . '` SET `comment_count` = (SELECT COUNT(*) FROM `' . T('post_comments') . '` WHERE `post_id` = ? AND `status` = 1) WHERE `id` = ?',
                    [(int)$c['post_id'], (int)$c['post_id']]);
            }
            $flash = ['ok', $newStatus === 1 ? 'دیدگاه مقاله تأیید شد.' : 'دیدگاه مقاله به حالت در انتظار برگشت.'];
        }
    } elseif ($mode === 'delete') {
        if (($_POST['type'] ?? '') === 'review') {
            q('DELETE FROM `' . T('product_reviews') . '` WHERE `id` = ?', [$id]);
        } else {
            $c = q_one('SELECT `post_id`, `status` FROM `' . T('post_comments') . '` WHERE `id` = ?', [$id]);
            q('DELETE FROM `' . T('post_comments') . '` WHERE `id` = ?', [$id]);
            if ($c && (int)$c['status'] === 1) {
                q('UPDATE `' . T('posts') . '` SET `comment_count` = (SELECT COUNT(*) FROM `' . T('post_comments') . '` WHERE `post_id` = ? AND `status` = 1) WHERE `id` = ?',
                    [(int)$c['post_id'], (int)$c['post_id']]);
            }
        }
        $flash = ['ok', 'حذف شد.'];
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['err', 'توکن امنیتی نامعتبر است.'];
}

$stFilter = (string)($_GET['st'] ?? ''); // '' همه | pending | approved
$counts = [
    'review_pending' => (int)q_val('SELECT COUNT(*) FROM `' . T('product_reviews') . '` WHERE `status` = 0', [], 0),
    'review_ok'      => (int)q_val('SELECT COUNT(*) FROM `' . T('product_reviews') . '` WHERE `status` = 1', [], 0),
    'comment_pending'=> (int)q_val('SELECT COUNT(*) FROM `' . T('post_comments') . '` WHERE `status` = 0', [], 0),
    'comment_ok'     => (int)q_val('SELECT COUNT(*) FROM `' . T('post_comments') . '` WHERE `status` = 1', [], 0),
];

$revWhere = $stFilter === 'pending' ? 'WHERE r.`status` = 0' : ($stFilter === 'approved' ? 'WHERE r.`status` = 1' : '');
$comWhere = $stFilter === 'pending' ? 'WHERE c.`status` = 0' : ($stFilter === 'approved' ? 'WHERE c.`status` = 1' : '');

$reviews = q_all('SELECT r.*, p.`title_fa` AS `product_title` FROM `' . T('product_reviews') . '` r
    LEFT JOIN `' . T('products') . '` p ON p.`id` = r.`product_id`
    ' . $revWhere . '
    ORDER BY r.`status` ASC, r.`created_at` DESC LIMIT 80');
$comments = q_all('SELECT c.*, p.`title_fa` AS `post_title` FROM `' . T('post_comments') . '` c
    LEFT JOIN `' . T('posts') . '` p ON p.`id` = c.`post_id`
    ' . $comWhere . '
    ORDER BY c.`status` ASC, c.`created_at` DESC LIMIT 80');

$adminTitle = 'دیدگاه‌ها و نظرات';
$adminActive = 'reviews';
require __DIR__ . '/includes/header.php';

function review_stars(int $rating): string
{
    $stars = max(1, min(5, $rating));
    return '<span class="a-badge gold">' . fa_num($stars) . ' ★</span>';
}
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>

<div class="a-tabs">
  <a href="reviews.php"<?php echo $stFilter === '' ? ' class="on"' : ''; ?>>همه</a>
  <a href="reviews.php?st=pending"<?php echo $stFilter === 'pending' ? ' class="on"' : ''; ?>>در انتظار تأیید <span class="t-count"><?php echo fa_num($counts['review_pending'] + $counts['comment_pending']); ?></span></a>
  <a href="reviews.php?st=approved"<?php echo $stFilter === 'approved' ? ' class="on"' : ''; ?>>تأیید شده <span class="t-count"><?php echo fa_num($counts['review_ok'] + $counts['comment_ok']); ?></span></a>
</div>

<div class="a-card">
  <h3>نظرات محصولات (<?php echo fa_num(count($reviews)); ?>)</h3>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>محصول</th><th>نویسنده</th><th>امتیاز</th><th>متن</th><th>تاریخ</th><th>وضعیت</th><th>عملیات</th></tr></thead>
    <tbody>
    <?php if ($reviews): foreach ($reviews as $r): ?>
      <tr>
        <td><?php echo e(excerpt((string)$r['product_title'], 28)); ?></td>
        <td><?php echo e($r['name']); ?></td>
        <td><?php echo review_stars((int)$r['rating']); ?></td>
        <td style="max-width:260px"><?php echo e(excerpt((string)$r['body'], 90)); ?></td>
        <td><?php echo e(jalali_date_slash(substr((string)$r['created_at'], 0, 10))); ?></td>
        <td><?php echo (int)$r['status'] === 1 ? '<span class="a-badge">تأیید شده</span>' : '<span class="a-badge warn">در انتظار</span>'; ?></td>
        <td style="white-space:nowrap">
          <form method="post" style="display:inline"><?php echo admin_csrf_field(); ?>
            <input type="hidden" name="type" value="review"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
            <?php if ((int)$r['status'] === 0): ?>
            <input type="hidden" name="mode" value="approve">
            <button type="submit" class="act-link">تأیید</button>
            <?php else: ?>
            <input type="hidden" name="mode" value="unapprove">
            <button type="submit" class="act-link warn">لغو تأیید</button>
            <?php endif; ?>
          </form> ·
          <form method="post" style="display:inline" class="js-confirm" data-confirm="این دیدگاه حذف شود؟"><?php echo admin_csrf_field(); ?>
            <input type="hidden" name="mode" value="delete"><input type="hidden" name="type" value="review"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
            <button type="submit" class="act-link danger">حذف</button></form>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="7">نظری وجود ندارد.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<div class="a-card">
  <h3>دیدگاه‌های مقالات (<?php echo fa_num(count($comments)); ?>)</h3>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>مقاله</th><th>نویسنده</th><th>متن</th><th>تاریخ</th><th>وضعیت</th><th>عملیات</th></tr></thead>
    <tbody>
    <?php if ($comments): foreach ($comments as $c): ?>
      <tr>
        <td><?php echo e(excerpt((string)$c['post_title'], 28)); ?></td>
        <td><?php echo e($c['name']); ?></td>
        <td style="max-width:260px"><?php echo e(excerpt((string)$c['body'], 90)); ?></td>
        <td><?php echo e(jalali_date_slash(substr((string)$c['created_at'], 0, 10))); ?></td>
        <td><?php echo (int)$c['status'] === 1 ? '<span class="a-badge">تأیید شده</span>' : '<span class="a-badge warn">در انتظار</span>'; ?></td>
        <td style="white-space:nowrap">
          <form method="post" style="display:inline"><?php echo admin_csrf_field(); ?>
            <input type="hidden" name="type" value="comment"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
            <?php if ((int)$c['status'] === 0): ?>
            <input type="hidden" name="mode" value="approve">
            <button type="submit" class="act-link">تأیید</button>
            <?php else: ?>
            <input type="hidden" name="mode" value="unapprove">
            <button type="submit" class="act-link warn">لغو تأیید</button>
            <?php endif; ?>
          </form> ·
          <form method="post" style="display:inline" class="js-confirm" data-confirm="این دیدگاه حذف شود؟"><?php echo admin_csrf_field(); ?>
            <input type="hidden" name="mode" value="delete"><input type="hidden" name="type" value="comment"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
            <button type="submit" class="act-link danger">حذف</button></form>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="6">دیدگاهی وجود ندارد.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
