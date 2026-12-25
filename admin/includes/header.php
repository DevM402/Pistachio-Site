<?php
/**
 * admin/includes/header.php — قالب مشترک پنل مدیریت (هم‌تم سایت)
 * Shared admin panel header using the site theme.
 *
 * متغیرهای موردنیاز: $adminTitle (عنوان صفحه), $adminActive (کد صفحه فعال)
 *
 * دسترسی: هر صفحه باید قبل از include کردن این فایل، admin_require() را
 * فراخوانی کرده باشد؛ این فایل فقط لایه دوم محافظت است.
 */
if (!admin_logged_in()) {
    header('Location: login.php');
    exit;
}
$adminUser = admin_user();

// نشان‌های تعداد در انتظار / pending counters for nav badges
try {
    $navPendingOrders  = (int)q_val('SELECT COUNT(*) FROM `' . T('orders') . '` WHERE `status` = \'pending\'', [], 0);
    $navUnreadMessages = (int)q_val('SELECT COUNT(*) FROM `' . T('contact_messages') . '` WHERE `is_read` = 0', [], 0);
    $navPendingReviews = (int)q_val('SELECT COUNT(*) FROM `' . T('product_reviews') . '` WHERE `status` = 0', [], 0)
                       + (int)q_val('SELECT COUNT(*) FROM `' . T('post_comments') . '` WHERE `status` = 0', [], 0);
} catch (Throwable $e) {
    $navPendingOrders = $navUnreadMessages = $navPendingReviews = 0;
}

/** آیتم منو با نشان تعداد / nav item with optional counter */
$navSections = [
    'فروشگاه' => [
        ['index',    'index.php',    'داشبورد',       'M3 11 L12 3 L21 11 M5.5 9.8 V20 H18.5 V9.8', 0],
        ['products', 'products.php', 'محصولات',       'M6 7 H18 L19.2 20 H4.8 Z M9 10 V7 a3 3 0 0 1 6 0 v3', 0],
        ['categories', 'categories.php', 'دسته‌بندی‌ها', 'M3 9.5 L12 3 L21 9.5 V21 H3 Z M8.5 21 V13 H15.5 V21', 0],
        ['orders',   'orders.php',   'سفارش‌ها',      'M1.5 7 H14 V16 H1.5 Z M14 10 H18.5 L22 13.5 V16 H14 Z', $navPendingOrders],
        ['coupons',  'coupons.php',  'کدهای تخفیف',   'M20.6 13.4 L13.4 20.6 a2 2 0 0 1-2.8 0 L3 13 V3 H13 L20.6 10.6 a2 2 0 0 1 0 2.8 Z M7.5 7.5 h.01', 0],
    ],
    'محتوا' => [
        ['posts',    'posts.php',    'مقالات',        'M6 3 H14 L19 8 V21 H6 Z M14 3 V8 H19 M9.5 13 H15.5 M9.5 17 H15.5', 0],
        ['post-categories', 'post-categories.php', 'دسته مقالات', 'M4 6 H20 M4 12 H20 M4 18 H14', 0],
        ['reviews',  'reviews.php',  'دیدگاه‌ها و نظرات', 'M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z', $navPendingReviews],
        ['testimonials', 'testimonials.php', 'نظرات نمایشی', 'M12 3 L14.2 8.4 L20 8.9 L15.6 12.7 L17 18.4 L12 15.3 L7 18.4 L8.4 12.7 L4 8.9 L9.8 8.4 Z', 0],
    ],
    'ارتباط با مشتری' => [
        ['messages', 'messages.php', 'پیام‌های تماس', 'M21 16.5 v3 a2 2 0 0 1-2.2 2 A19 19 0 0 1 2.5 4.7 2 2 0 0 1 4.5 2.5 h3 a2 2 0 0 1 2 1.7 c.13 1 .37 2 .7 2.9 a2 2 0 0 1-.45 2.1 L8.6 10.4 a16 16 0 0 0 5 5 l1.2-1.15 a2 2 0 0 1 2.1-.45 c.9.33 1.9.57 2.9.7 a2 2 0 0 1 1.7 2 Z', $navUnreadMessages],
        ['subscribers', 'subscribers.php', 'خبرنامه', 'M4 6 H20 V18 H4 Z M4 7 L12 13 L20 7', 0],
        ['chatbot',  'chatbot.php',  'دستیار هوشمند', 'M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z M8.5 11.5 h.01 M12 11.5 h.01 M15.5 11.5 h.01', 0],
    ],
    'کاربران و حساب‌ها' => [
        ['users',    'users.php',    'مشتریان',       'M12 8 a4 4 0 1 0 0 0 M4.5 20 C5.5 16.5 8.5 15 12 15 s6.5 1.5 7.5 5', 0],
        ['profile',  'profile.php',  'حساب من',       'M12 12 a4 4 0 1 0 0-8 a4 4 0 0 0 0 8 Z M4 21 C5 17 8 15.5 12 15.5 s7 1.5 8 5.5', 0],
    ],
];
if (admin_is_superadmin()) {
    $navSections['کاربران و حساب‌ها'][] = ['admins', 'admins.php', 'مدیریت مدیران', 'M16 12 a4 4 0 1 0 0-8 a4 4 0 0 0 0 8 Z M4 21 C5 17 8 15.5 12 15.5 s7 1.5 8 5.5 M3 10 H9 M6 7 V13', 0];
    $navSections['سیستم'] = [['settings', 'settings.php', 'تنظیمات سایت', 'M19.4 15 a1.7 1.7 0 0 0 .34 1.87 M12 8 a4 4 0 1 0 0 8 a4 4 0 1 0 0-8', 0]];
}
$roleLabels = ['superadmin' => 'مدیر سایت', 'admin' => 'ادمین'];
?><!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($adminTitle ?? 'پنل مدیریت'); ?> | پنل مدیریت فروشگاه</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css?v=12">
<link rel="stylesheet" href="../css/admin.css?v=12">
<link rel="stylesheet" href="../css/extra.css?v=12">
<meta name="robots" content="noindex, nofollow">
</head>
<body<?php echo (($_GET['print'] ?? '') === '1') ? ' class="print-mode"' : ''; ?>>

<div class="container">
  <div class="admin-layout">
    <aside class="admin-side" id="adminSide">
      <div class="brand-mini">
        <span class="logo"><svg viewBox="0 0 48 48" aria-hidden="true">
  <path d="M14.5 7.5 C8.5 16 8.5 30 14.5 40.5 C20.5 36.5 22.6 29 22.6 24 C22.6 19 20.5 11.5 14.5 7.5 Z" fill="#e2c088"/>
  <path d="M33.5 7.5 C39.5 16 39.5 30 33.5 40.5 C27.5 36.5 25.4 29 25.4 24 C25.4 19 27.5 11.5 33.5 7.5 Z" fill="#d0ab6b"/>
  <ellipse cx="24" cy="25" rx="4.6" ry="11.5" fill="#7cb342"/>
  <ellipse cx="24" cy="22.5" rx="2" ry="5.5" fill="#9ccc65" opacity="0.8"/>
</svg></span>
        <span><b><?php echo e(s('site_title', 'فروشگاه پسته ایرانی')); ?></b><span>پنل مدیریت</span></span>
      </div>
      <nav class="admin-nav">
        <?php foreach ($navSections as $sectionLabel => $navItems): ?>
        <h3><?php echo e($sectionLabel); ?></h3>
        <?php foreach ($navItems as [$navCode, $navUrl, $navLabel, $navPath, $navCount]): ?>
        <a href="<?php echo e($navUrl); ?>" class="<?php echo ($adminActive ?? '') === $navCode ? 'on' : ''; ?>">
          <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="<?php echo $navPath; ?>"/></svg>
          <span><?php echo e($navLabel); ?></span>
          <?php if ((int)$navCount > 0): ?><b class="nav-count"><?php echo fa_num((int)$navCount); ?></b><?php endif; ?>
        </a>
        <?php endforeach; ?>
        <?php endforeach; ?>
        <h3>پیوندها</h3>
        <a href="../index.php" target="_blank" rel="noopener">
          <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4 H20 V10"/><path d="M20 4 L11 13"/><path d="M19 14 V20 H4 V5 H10"/></svg>
          <span>مشاهده سایت</span>
        </a>
        <a href="logout.php" class="nav-exit js-confirm" data-confirm="از پنل مدیریت خارج می‌شوید؟">
          <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 4 H19 V20 H15"/><path d="M10 8 L6 12 L10 16"/><path d="M6 12 H15"/></svg>
          <span>خروج از پنل</span>
        </a>
      </nav>
    </aside>
    <div class="admin-overlay" id="adminOverlay"></div>
    <main class="admin-main">
      <div class="admin-topbar">
        <div class="topbar-left">
          <button class="side-toggle" id="sideToggle" type="button" aria-label="نمایش منو">
            <svg class="ic" viewBox="0 0 24 24"><path d="M4 7 H20 M4 12 H20 M4 17 H20"/></svg>
          </button>
          <h1><?php echo e($adminTitle ?? 'داشبورد'); ?></h1>
        </div>
        <div class="topbar-user">
          <span class="a-badge role-badge role-<?php echo e(admin_role()); ?>"><?php echo e($roleLabels[admin_role()] ?? 'ادمین'); ?></span>
          <span class="a-username"><?php echo e($adminUser['name'] ?: $adminUser['username']); ?></span>
          <a class="btn btn-outline btn-sm" href="profile.php">حساب من</a>
        </div>
      </div>
      <?php if (!empty($adminFlash)): ?>
      <div class="a-alert <?php echo e($adminFlash[0]); ?>"><?php echo e($adminFlash[1]); ?></div>
      <?php endif; ?>
