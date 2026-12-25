<?php
/**
 * admin/index.php — داشبورد مدیریت (آمار کلی + نمودار فروش + هشدارها)
 * Admin dashboard: stats, 14-day sales chart, top products, low-stock alerts.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/guard.php';
admin_require();

$adminFlash = isset($_SESSION['admin_flash']) ? $_SESSION['admin_flash'] : null;
unset($_SESSION['admin_flash']);

try {
    $totalProducts = (int)q_val('SELECT COUNT(*) FROM `' . T('products') . '`', [], 0);
    $activeProducts = (int)q_val('SELECT COUNT(*) FROM `' . T('products') . '` WHERE `status` = 1', [], 0);
    $totalOrders = (int)q_val('SELECT COUNT(*) FROM `' . T('orders') . '`', [], 0);
    $pendingOrders = (int)q_val('SELECT COUNT(*) FROM `' . T('orders') . '` WHERE `status` = \'pending\'', [], 0);
    $revenue = (int)q_val('SELECT COALESCE(SUM(`total`), 0) FROM `' . T('orders') . '` WHERE `status` <> \'canceled\'', [], 0);
    $unreadMsgs = (int)q_val('SELECT COUNT(*) FROM `' . T('contact_messages') . '` WHERE `is_read` = 0', [], 0);
    $pendingComments = (int)q_val('SELECT COUNT(*) FROM `' . T('post_comments') . '` WHERE `status` = 0', [], 0);
    $pendingReviews = (int)q_val('SELECT COUNT(*) FROM `' . T('product_reviews') . '` WHERE `status` = 0', [], 0);
    $totalUsers = (int)q_val('SELECT COUNT(*) FROM `' . T('users') . '`', [], 0);
    $subsCount = (int)q_val('SELECT COUNT(*) FROM `' . T('subscribers') . '`', [], 0);

    $latestOrders = q_all('SELECT `id`, `code`, `name`, `total`, `status`, `created_at` FROM `' . T('orders') . '`
        ORDER BY `created_at` DESC LIMIT 8');
    $latestMsgs = q_all('SELECT `id`, `name`, `subject`, `is_read`, `created_at` FROM `' . T('contact_messages') . '`
        ORDER BY `created_at` DESC LIMIT 6');

    // توزیع وضعیت سفارش‌ها / order status distribution
    $statusRows = q_all('SELECT `status`, COUNT(*) AS c FROM `' . T('orders') . '` GROUP BY `status`');
    $statusDist = [];
    foreach ($statusRows as $r) {
        $statusDist[(string)$r['status']] = (int)$r['c'];
    }

    // فروش ۱۴ روز اخیر (تجمیع در PHP برای سازگاری کامل دیتابیس‌ها) / last 14 days revenue
    $days = [];
    for ($i = 13; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i day"));
        $days[$d] = ['total' => 0, 'count' => 0];
    }
    $from = array_key_first($days);
    $revRows = q_all('SELECT `total`, `created_at` FROM `' . T('orders') . '` WHERE `status` <> \'canceled\' AND `created_at` >= ?', [$from . ' 00:00:00']);
    foreach ($revRows as $r) {
        $d = substr((string)$r['created_at'], 0, 10);
        if (isset($days[$d])) {
            $days[$d]['total'] += (int)$r['total'];
            $days[$d]['count']++;
        }
    }
    $chartMax = max(1, max(array_column($days, 'total')));
    $chartSum = array_sum(array_column($days, 'total'));

    // پرمخاطب‌ترین محصولات / most viewed products
    $topProducts = q_all('SELECT `id`, `title_fa`, `views`, `price`, `image` FROM `' . T('products') . '` WHERE `status` = 1 ORDER BY `views` DESC LIMIT 6');

    // هشدار موجودی کم / low stock alert
    $lowStock = q_all('SELECT `id`, `title_fa`, `stock` FROM `' . T('products') . '` WHERE `status` = 1 AND `stock` <= 5 ORDER BY `stock` ASC, `id` DESC LIMIT 8');

    // آخرین نظرات در انتظار / latest pending reviews
    $pendingLatest = q_all('SELECT r.`id`, r.`name`, r.`body`, r.`rating`, p.`title_fa` AS product_title FROM `' . T('product_reviews') . '` r
        LEFT JOIN `' . T('products') . '` p ON p.`id` = r.`product_id`
        WHERE r.`status` = 0 ORDER BY r.`created_at` DESC LIMIT 4');

    $dbVersion = db()->getAttribute(PDO::ATTR_SERVER_VERSION);
    $uploadsBytes = 0;
    foreach (['products', 'posts', 'testimonials'] as $sub) {
        $dir = BASE_PATH . '/uploads/' . $sub;
        if (is_dir($dir)) {
            foreach (scandir($dir) ?: [] as $f) {
                if ($f !== '.' && $f !== '..') {
                    $uploadsBytes += (int)@filesize($dir . '/' . $f);
                }
            }
        }
    }
} catch (Throwable $e) {
    error_log('dashboard: ' . $e->getMessage());
    $totalProducts = $activeProducts = $totalOrders = $pendingOrders = $revenue = 0;
    $unreadMsgs = $pendingComments = $pendingReviews = $totalUsers = $subsCount = 0;
    $latestOrders = $latestMsgs = $statusDist = $topProducts = $lowStock = $pendingLatest = [];
    $days = [];
    $dbVersion = '';
}

$statusLabels = [
    'pending'    => ['در انتظار بررسی', 'warn'],
    'processing' => ['در حال پردازش', 'blue'],
    'shipped'    => ['ارسال شده', 'gold'],
    'delivered'  => ['تحویل شده', ''],
    'canceled'   => ['لغو شده', 'err'],
];

$adminTitle = 'داشبورد';
$adminActive = 'index';
require __DIR__ . '/includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-card tone-green">
    <span class="ic-stat"><svg class="ic" viewBox="0 0 24 24"><path d="M6 7 H18 L19.2 20 H4.8 Z M9 10 V7 a3 3 0 0 1 6 0 v3"/></svg></span>
    <div class="num"><?php echo fa_num($activeProducts); ?><small> / <?php echo fa_num($totalProducts); ?></small></div>
    <div class="lbl">محصول فعال</div>
  </div>
  <div class="stat-card tone-blue">
    <span class="ic-stat"><svg class="ic" viewBox="0 0 24 24"><path d="M1.5 7 H14 V16 H1.5 Z M14 10 H18.5 L22 13.5 V16 H14 Z"/></svg></span>
    <div class="num"><?php echo fa_num($totalOrders); ?></div>
    <div class="lbl">کل سفارش‌ها</div>
  </div>
  <div class="stat-card tone-orange">
    <span class="ic-stat"><svg class="ic" viewBox="0 0 24 24"><path d="M12 8 V12 L15 14"/><circle cx="12" cy="12" r="8.5"/></svg></span>
    <div class="num"><?php echo fa_num($pendingOrders); ?></div>
    <div class="lbl">سفارش در انتظار بررسی</div>
  </div>
  <div class="stat-card tone-gold">
    <span class="ic-stat"><svg class="ic" viewBox="0 0 24 24"><path d="M12 3 L14.2 8.4 L20 8.9 L15.6 12.7 L17 18.4 L12 15.3 L7 18.4 L8.4 12.7 L4 8.9 L9.8 8.4 Z"/></svg></span>
    <div class="num"><?php echo e(fa_price($revenue)); ?> <small>تومان</small></div>
    <div class="lbl">فروش کل (بدون لغوشده)</div>
  </div>
  <div class="stat-card tone-red">
    <span class="ic-stat"><svg class="ic" viewBox="0 0 24 24"><path d="M21 16.5 v3 a2 2 0 0 1-2.2 2 A19 19 0 0 1 2.5 4.7 2 2 0 0 1 4.5 2.5 h3 a2 2 0 0 1 2 1.7 c.13 1 .37 2 .7 2.9 a2 2 0 0 1-.45 2.1 L8.6 10.4 a16 16 0 0 0 5 5 l1.2-1.15 a2 2 0 0 1 2.1-.45 c.9.33 1.9.57 2.9.7 a2 2 0 0 1 1.7 2 Z"/></svg></span>
    <div class="num"><?php echo fa_num($unreadMsgs); ?></div>
    <div class="lbl">پیام خوانده‌نشده</div>
  </div>
  <div class="stat-card tone-teal">
    <span class="ic-stat"><svg class="ic" viewBox="0 0 24 24"><path d="M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z"/></svg></span>
    <div class="num"><?php echo fa_num($pendingReviews + $pendingComments); ?></div>
    <div class="lbl">دیدگاه در انتظار تأیید</div>
  </div>
  <div class="stat-card tone-green">
    <span class="ic-stat"><svg class="ic" viewBox="0 0 24 24"><path d="M12 8 a4 4 0 1 0 0 0 M4.5 20 C5.5 16.5 8.5 15 12 15 s6.5 1.5 7.5 5"/></svg></span>
    <div class="num"><?php echo fa_num($totalUsers); ?></div>
    <div class="lbl">مشتری ثبت‌نام‌شده</div>
  </div>
  <div class="stat-card tone-blue">
    <span class="ic-stat"><svg class="ic" viewBox="0 0 24 24"><path d="M4 6 H20 V18 H4 Z M4 7 L12 13 L20 7"/></svg></span>
    <div class="num"><?php echo fa_num($subsCount); ?></div>
    <div class="lbl">عضو خبرنامه</div>
  </div>
</div>

<div class="a-card chart-card">
  <h3>فروش ۱۴ روز اخیر</h3>
  <div class="chart-legend">
    <span>مجموع: <b><?php echo e(fa_price($chartSum)); ?> تومان</b></span>
    <span>سفارش غیرلغوشده در هر روز</span>
  </div>
  <div class="bar-chart">
    <?php foreach ($days as $d => $info): ?>
    <div class="bar-col<?php echo $info['total'] === 0 ? ' zero' : ''; ?>">
      <span class="bar-val"><?php echo $info['total'] > 0 ? e(fa_price($info['total'])) : '—'; ?></span>
      <div class="bar" style="height: <?php echo max(2, (int)round($info['total'] / $chartMax * 100)); ?>%"></div>
      <span class="bar-x" title="<?php echo e(jalali_date_long($d)); ?>"><?php echo fa_num(substr($d, 8, 2)); ?>/<?php echo fa_num(substr($d, 5, 2)); ?></span>
    </div>
    <?php endforeach; ?>
  </div>
  <p class="chart-note">ارتفاع هر ستون نسبت به پرمفروش‌ترین روز محاسبه می‌شود (سقف: <?php echo e(fa_price($chartMax)); ?> تومان).</p>
</div>

<div class="dash-grid">
  <div class="a-card">
    <h3>آخرین سفارش‌ها</h3>
    <div class="table-wrap">
    <table class="a-table">
      <thead><tr><th>کد</th><th>نام مشتری</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
      <tbody>
      <?php if ($latestOrders): foreach ($latestOrders as $o): $sd = $statusLabels[(string)$o['status']] ?? [(string)$o['status'], 'gray']; ?>
        <tr>
          <td class="cell-ltr"><?php echo e($o['code']); ?></td>
          <td><?php echo e($o['name']); ?></td>
          <td><?php echo e(fa_price((int)$o['total'])); ?> <small>تومان</small></td>
          <td><span class="a-badge <?php echo $sd[1]; ?>"><?php echo e($sd[0]); ?></span></td>
          <td><?php echo e(jalali_date_slash(substr((string)$o['created_at'], 0, 10))); ?></td>
          <td><a href="orders.php?view=<?php echo (int)$o['id']; ?>">مشاهده</a></td>
        </tr>
      <?php endforeach; else: ?>
        <tr><td colspan="6">هنوز سفارشی ثبت نشده است.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>

  <div class="a-card">
    <h3>توزیع وضعیت سفارش‌ها</h3>
    <table class="a-table">
      <tbody>
      <?php
      $distTotal = max(1, array_sum($statusDist));
      foreach ($statusLabels as $k => [$lbl, $tone]):
          $cnt = $statusDist[$k] ?? 0; $pct = (int)round($cnt / $distTotal * 100); ?>
        <tr>
          <td style="width:38%"><span class="a-badge <?php echo $tone; ?>"><?php echo e($lbl); ?></span></td>
          <td style="width:26%"><?php echo fa_num($cnt); ?> سفارش</td>
          <td><div class="a-progress"><span style="width:<?php echo $pct; ?>%"></span></div></td>
          <td style="width:14%;text-align:left"><?php echo fa_num($pct); ?>٪</td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$statusDist): ?><tr><td>هنوز سفارشی ثبت نشده است.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="a-card">
    <h3>آخرین پیام‌های تماس</h3>
    <div class="table-wrap">
    <table class="a-table">
      <thead><tr><th>نام</th><th>موضوع</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
      <tbody>
      <?php if ($latestMsgs): foreach ($latestMsgs as $m): ?>
        <tr>
          <td><?php echo e($m['name']); ?></td>
          <td><?php echo e(excerpt((string)$m['subject'], 40)); ?></td>
          <td><?php echo (int)$m['is_read'] === 0 ? '<span class="a-badge warn">جدید</span>' : '<span class="a-badge gray">خوانده شده</span>'; ?></td>
          <td><?php echo e(jalali_date_slash(substr((string)$m['created_at'], 0, 10))); ?></td>
          <td><a href="messages.php?view=<?php echo (int)$m['id']; ?>">مشاهده</a></td>
        </tr>
      <?php endforeach; else: ?>
        <tr><td colspan="5">پیامی وجود ندارد.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>

  <div class="a-card">
    <h3>پرمخاطب‌ترین محصولات</h3>
    <div class="table-wrap">
    <table class="a-table">
      <thead><tr><th>محصول</th><th>بازدید</th><th>قیمت</th></tr></thead>
      <tbody>
      <?php if ($topProducts): foreach ($topProducts as $p): ?>
        <tr>
          <td style="display:flex;align-items:center;gap:10px">
            <img class="a-thumb sm" src="../images/<?php echo e($p['image']); ?>" alt="">
            <a href="products.php?action=edit&amp;edit=<?php echo (int)$p['id']; ?>"><?php echo e(excerpt((string)$p['title_fa'], 30)); ?></a>
          </td>
          <td><?php echo fa_num((int)$p['views']); ?></td>
          <td><?php echo e(fa_price((int)$p['price'])); ?></td>
        </tr>
      <?php endforeach; else: ?>
        <tr><td colspan="3">محصولی ثبت نشده است.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>

  <div class="a-card">
    <h3>هشدار موجودی کم</h3>
    <?php if ($lowStock): ?>
    <div class="table-wrap">
    <table class="a-table">
      <thead><tr><th>محصول</th><th>موجودی</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($lowStock as $p): ?>
        <tr>
          <td><?php echo e(excerpt((string)$p['title_fa'], 34)); ?></td>
          <td><span class="num-low"><?php echo fa_num((int)$p['stock']); ?></span></td>
          <td><a href="products.php?action=edit&amp;edit=<?php echo (int)$p['id']; ?>">اصلاح موجودی</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php else: ?>
    <p class="a-help">همه محصولات موجودی کافی دارند (بیش از ۵ عدد). ✔</p>
    <?php endif; ?>
  </div>

  <div class="a-card">
    <h3>نظرات در انتظار تأیید</h3>
    <?php if ($pendingLatest): ?>
    <div class="table-wrap">
    <table class="a-table">
      <thead><tr><th>محصول</th><th>نویسنده</th><th>متن</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($pendingLatest as $r): ?>
        <tr>
          <td><?php echo e(excerpt((string)$r['product_title'], 22)); ?></td>
          <td><?php echo e($r['name']); ?></td>
          <td style="max-width:180px"><?php echo e(excerpt((string)$r['body'], 60)); ?></td>
          <td><a href="reviews.php?st=pending">بررسی</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php else: ?>
    <p class="a-help">در حال حاضر نظری در صف تأیید نیست. ✔</p>
    <?php endif; ?>
  </div>
</div>

<div class="a-card">
  <h3>دسترسی سریع</h3>
  <div class="quick-grid">
    <a class="quick-link" href="products.php?action=add"><svg class="ic" viewBox="0 0 24 24"><path d="M12 5 V19 M5 12 H19"/></svg>افزودن محصول</a>
    <a class="quick-link" href="posts.php?add=1"><svg class="ic" viewBox="0 0 24 24"><path d="M6 3 H14 L19 8 V21 H6 Z"/></svg>نوشتن مقاله</a>
    <a class="quick-link" href="orders.php?st=pending"><svg class="ic" viewBox="0 0 24 24"><path d="M12 8 V12 L15 14"/><circle cx="12" cy="12" r="8.5"/></svg>سفارش‌های در انتظار</a>
    <a class="quick-link" href="messages.php?st=unread"><svg class="ic" viewBox="0 0 24 24"><path d="M4 6 H20 V18 H4 Z"/></svg>پیام‌های جدید</a>
    <a class="quick-link" href="chatbot.php"><svg class="ic" viewBox="0 0 24 24"><path d="M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z"/></svg>مدیریت دستیار</a>
    <?php if (admin_is_superadmin()): ?>
    <a class="quick-link" href="admins.php"><svg class="ic" viewBox="0 0 24 24"><path d="M16 12 a4 4 0 1 0 0-8 a4 4 0 0 0 0 8 Z M4 21 C5 17 8 15.5 12 15.5 s7 1.5 8 5.5"/></svg>مدیریت مدیران</a>
    <a class="quick-link" href="settings.php"><svg class="ic" viewBox="0 0 24 24"><path d="M12 8 a4 4 0 1 0 0 8 a4 4 0 1 0 0-8"/></svg>تنظیمات سایت</a>
    <?php endif; ?>
  </div>
</div>

<div class="a-card">
  <h3>اطلاعات سیستم</h3>
  <div class="sys-list">
    <div><span>نسخه PHP</span><b dir="ltr"><?php echo e(PHP_VERSION); ?></b></div>
    <div><span>نسخه دیتابیس</span><b dir="ltr"><?php echo e((string)$dbVersion); ?></b></div>
    <div><span>محیط اجرا</span><b><?php echo APP_ENV === 'development' ? 'توسعه (development)' : 'عملیات (production)'; ?></b></div>
    <div><span>حجم تصاویر آپلودی</span><b><?php echo e(fa_price(round($uploadsBytes / 1024))); ?> کیلوبایت</b></div>
    <div><span>آخرین ورود شما</span><b><?php $ll = admin_user()['last_login'] ?? ''; echo $ll ? e(jalali_date_slash(substr((string)$ll, 0, 10))) : '—'; ?></b></div>
    <div><span>زمان سرور</span><b><?php echo e(fa_num(date('Y/m/d H:i'))); ?></b></div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
