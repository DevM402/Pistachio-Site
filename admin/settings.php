<?php
/**
 * admin/settings.php — تنظیمات سایت (عمومی، تماس، شبکه‌های اجتماعی، سئو)
 * Site settings management.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/guard.php';
admin_require('superadmin');

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_verify()) {
    $keys = [
        'site_title', 'site_title_en', 'site_tagline', 'site_url',
        'phone_fa', 'address_fa', 'contact_email',
        'telegram', 'instagram', 'whatsapp_fa',
        'telegram_url', 'whatsapp_url', 'instagram_url',
        'author_name', 'author_name_en',
        'shipping_cost', 'shipping_free_over',
        'seo_title_home_fa', 'seo_title_home_en', 'seo_desc_home_fa', 'seo_desc_home_en',
        'seo_title_shop_fa', 'seo_title_shop_en', 'seo_desc_shop_fa', 'seo_desc_shop_en',
        'seo_title_blog_fa', 'seo_title_blog_en', 'seo_desc_blog_fa', 'seo_desc_blog_en',
        'seo_title_about_fa', 'seo_title_about_en', 'seo_desc_about_fa', 'seo_desc_about_en',
    ];
    foreach ($keys as $k) {
        if (isset($_POST[$k])) {
            settings_set($k, req_str($_POST, $k, 500));
        }
    }
    // آمار درباره ما
    $stats = [];
    for ($i = 0; $i < 3; $i++) {
        $lf = req_str($_POST, 'stat' . $i . '_fa', 100);
        $le = req_str($_POST, 'stat' . $i . '_en', 100);
        $pc = min(100, max(0, req_int($_POST, 'stat' . $i . '_pct', 0)));
        if ($lf !== '') {
            $stats[] = ['label_fa' => $lf, 'label_en' => $le ?: $lf, 'pct' => $pc];
        }
    }
    if ($stats) {
        settings_set('about_stats', json_encode($stats, JSON_UNESCAPED_UNICODE));
    }
    $flash = ['ok', 'تنظیمات با موفقیت ذخیره شد.'];
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['err', 'توکن امنیتی نامعتبر است.'];
}

$cur = settings_all();
$stats = json_decode((string)s('about_stats', '[]'), true) ?: [];

$adminTitle = 'تنظیمات';
$adminActive = 'settings';
require __DIR__ . '/includes/header.php';

function sv(string $key, string $default = ''): string
{
    global $cur;
    return e((string)($cur[$key] ?? $default));
}
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>

<form method="post" action="settings.php">
  <?php echo admin_csrf_field(); ?>

  <div class="a-card">
    <h3>عمومی</h3>
    <div class="a-form">
      <div><label class="a-label">عنوان سایت (فارسی)</label><input class="a-input" type="text" name="site_title" value="<?php echo sv('site_title'); ?>"></div>
      <div><label class="a-label">عنوان سایت (انگلیسی)</label><input class="a-input" type="text" name="site_title_en" value="<?php echo sv('site_title_en'); ?>"></div>
      <div><label class="a-label">شعار سایت</label><input class="a-input" type="text" name="site_tagline" value="<?php echo sv('site_tagline'); ?>"></div>
      <div><label class="a-label">آدرس کامل سایت (برای سئو و نقشه سایت)</label><input class="a-input" type="url" name="site_url" dir="ltr" placeholder="https://example.com" value="<?php echo sv('site_url'); ?>"></div>
    </div>
  </div>

  <div class="a-card">
    <h3>اطلاعات تماس و شبکه‌های اجتماعی</h3>
    <div class="a-form">
      <div><label class="a-label">تلفن</label><input class="a-input" type="text" name="phone_fa" value="<?php echo sv('phone_fa'); ?>"></div>
      <div><label class="a-label">ایمیل</label><input class="a-input" type="email" name="contact_email" dir="ltr" value="<?php echo sv('contact_email'); ?>"></div>
      <div class="full"><label class="a-label">آدرس</label><input class="a-input" type="text" name="address_fa" value="<?php echo sv('address_fa'); ?>"></div>
      <div><label class="a-label">آیدی تلگرام</label><input class="a-input" type="text" name="telegram" value="<?php echo sv('telegram'); ?>"></div>
      <div><label class="a-label">آیدی اینستاگرام</label><input class="a-input" type="text" name="instagram" value="<?php echo sv('instagram'); ?>"></div>
      <div><label class="a-label">شماره واتساپ</label><input class="a-input" type="text" name="whatsapp_fa" value="<?php echo sv('whatsapp_fa'); ?>"></div>
      <div><label class="a-label">لینک تلگرام</label><input class="a-input" type="url" name="telegram_url" dir="ltr" value="<?php echo sv('telegram_url', '#'); ?>"></div>
      <div><label class="a-label">لینک اینستاگرام</label><input class="a-input" type="url" name="instagram_url" dir="ltr" value="<?php echo sv('instagram_url', '#'); ?>"></div>
      <div><label class="a-label">لینک واتساپ</label><input class="a-input" type="url" name="whatsapp_url" dir="ltr" value="<?php echo sv('whatsapp_url', '#'); ?>"></div>
    </div>
  </div>

  <div class="a-card">
    <h3>فروشگاه</h3>
    <div class="a-form">
      <div><label class="a-label">هزینه ارسال (تومان)</label><input class="a-input" type="number" name="shipping_cost" value="<?php echo sv('shipping_cost', '40000'); ?>"></div>
      <div><label class="a-label">ارسال رایگان بالای (تومان)</label><input class="a-input" type="number" name="shipping_free_over" value="<?php echo sv('shipping_free_over', '500000'); ?>"></div>
      <div><label class="a-label">نام نویسنده (فارسی)</label><input class="a-input" type="text" name="author_name" value="<?php echo sv('author_name', 'مدیر سایت'); ?>"></div>
      <div><label class="a-label">نام نویسنده (انگلیسی)</label><input class="a-input" type="text" name="author_name_en" value="<?php echo sv('author_name_en', 'Admin'); ?>"></div>
    </div>
  </div>

  <div class="a-card">
    <h3>سئو (عنوان و توضیحات صفحات)</h3>
    <div class="a-form">
      <div><label class="a-label">عنوان صفحه اصلی (fa)</label><input class="a-input" type="text" name="seo_title_home_fa" value="<?php echo sv('seo_title_home_fa'); ?>"></div>
      <div><label class="a-label">عنوان صفحه اصلی (en)</label><input class="a-input" type="text" name="seo_title_home_en" value="<?php echo sv('seo_title_home_en'); ?>"></div>
      <div class="full"><label class="a-label">توضیحات صفحه اصلی (fa)</label><textarea class="a-textarea" name="seo_desc_home_fa" style="min-height:70px"><?php echo sv('seo_desc_home_fa'); ?></textarea></div>
      <div class="full"><label class="a-label">توضیحات صفحه اصلی (en)</label><textarea class="a-textarea" name="seo_desc_home_en" style="min-height:70px"><?php echo sv('seo_desc_home_en'); ?></textarea></div>
      <div><label class="a-label">عنوان فروشگاه (fa)</label><input class="a-input" type="text" name="seo_title_shop_fa" value="<?php echo sv('seo_title_shop_fa'); ?>"></div>
      <div><label class="a-label">عنوان فروشگاه (en)</label><input class="a-input" type="text" name="seo_title_shop_en" value="<?php echo sv('seo_title_shop_en'); ?>"></div>
      <div class="full"><label class="a-label">توضیحات فروشگاه (fa)</label><textarea class="a-textarea" name="seo_desc_shop_fa" style="min-height:70px"><?php echo sv('seo_desc_shop_fa'); ?></textarea></div>
      <div class="full"><label class="a-label">توضیحات فروشگاه (en)</label><textarea class="a-textarea" name="seo_desc_shop_en" style="min-height:70px"><?php echo sv('seo_desc_shop_en'); ?></textarea></div>
      <div><label class="a-label">عنوان وبلاگ (fa)</label><input class="a-input" type="text" name="seo_title_blog_fa" value="<?php echo sv('seo_title_blog_fa'); ?>"></div>
      <div><label class="a-label">عنوان وبلاگ (en)</label><input class="a-input" type="text" name="seo_title_blog_en" value="<?php echo sv('seo_title_blog_en'); ?>"></div>
      <div class="full"><label class="a-label">توضیحات وبلاگ (fa)</label><textarea class="a-textarea" name="seo_desc_blog_fa" style="min-height:70px"><?php echo sv('seo_desc_blog_fa'); ?></textarea></div>
      <div class="full"><label class="a-label">توضیحات وبلاگ (en)</label><textarea class="a-textarea" name="seo_desc_blog_en" style="min-height:70px"><?php echo sv('seo_desc_blog_en'); ?></textarea></div>
      <div><label class="a-label">عنوان درباره ما (fa)</label><input class="a-input" type="text" name="seo_title_about_fa" value="<?php echo sv('seo_title_about_fa'); ?>"></div>
      <div><label class="a-label">عنوان درباره ما (en)</label><input class="a-input" type="text" name="seo_title_about_en" value="<?php echo sv('seo_title_about_en'); ?>"></div>
      <div class="full"><label class="a-label">توضیحات درباره ما (fa)</label><textarea class="a-textarea" name="seo_desc_about_fa" style="min-height:70px"><?php echo sv('seo_desc_about_fa'); ?></textarea></div>
      <div class="full"><label class="a-label">توضیحات درباره ما (en)</label><textarea class="a-textarea" name="seo_desc_about_en" style="min-height:70px"><?php echo sv('seo_desc_about_en'); ?></textarea></div>
    </div>
  </div>

  <div class="a-card">
    <h3>نوارهای آمار صفحه درباره ما</h3>
    <?php for ($i = 0; $i < 3; $i++):
        $st = $stats[$i] ?? ['label_fa' => '', 'label_en' => '', 'pct' => 0]; ?>
    <div class="a-form" style="margin-bottom:12px">
      <div><label class="a-label">برچسب فارسی <?php echo fa_num($i + 1); ?></label><input class="a-input" type="text" name="stat<?php echo $i; ?>_fa" value="<?php echo e($st['label_fa']); ?>"></div>
      <div><label class="a-label">برچسب انگلیسی <?php echo fa_num($i + 1); ?></label><input class="a-input" type="text" name="stat<?php echo $i; ?>_en" value="<?php echo e($st['label_en']); ?>"></div>
      <div><label class="a-label">درصد</label><input class="a-input" type="number" name="stat<?php echo $i; ?>_pct" min="0" max="100" value="<?php echo (int)$st['pct']; ?>"></div>
    </div>
    <?php endfor; ?>
  </div>

  <div class="a-card">
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">ذخیره همه تنظیمات</button>
    </div>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
