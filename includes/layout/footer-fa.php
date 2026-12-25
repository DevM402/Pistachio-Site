<div class="footer-wave"><svg viewBox="0 0 1440 54" preserveAspectRatio="none" aria-hidden="true">
<path d="M0 54 L0 34 Q300 2 720 8 Q1140 2 1440 34 L1440 54 Z" fill="#7ed03c"/></svg></div>
<footer class="site-footer"><div class="container">
  <div class="footer-inner">
    <div class="f-about">
      <div class="f-brand">
        <span class="logo"><svg viewBox="0 0 48 48" aria-hidden="true">
  <path d="M14.5 7.5 C8.5 16 8.5 30 14.5 40.5 C20.5 36.5 22.6 29 22.6 24 C22.6 19 20.5 11.5 14.5 7.5 Z" fill="#e2c088"/>
  <path d="M33.5 7.5 C39.5 16 39.5 30 33.5 40.5 C27.5 36.5 25.4 29 25.4 24 C25.4 19 27.5 11.5 33.5 7.5 Z" fill="#d0ab6b"/>
  <ellipse cx="24" cy="25" rx="4.6" ry="11.5" fill="#7cb342"/>
  <ellipse cx="24" cy="22.5" rx="2" ry="5.5" fill="#9ccc65" opacity="0.8"/>
</svg></span>
        <span class="f-brand-text"><strong>فروشگاه پسته ایرانی</strong><span>با بهترین کیفیت پسته ایرانی</span></span>
      </div>
      <p>ما با سال‌ها تجربه در زمینه تهیه و عرضه انواع پسته ایرانی، محصولات تازه و باکیفیت را با قیمتی مناسب به سراسر کشور ارسال می‌کنیم و رضایت مشتریان، اولویت اول ماست.</p>
    </div>
    <div class="f-col"><h4><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12.5 L9.5 18 L20 6"/></svg><span>دسترسی سریع</span></h4><ul><a href="<?php echo home_url(); ?>"><svg class="leaf" viewBox="0 0 32 24" aria-hidden="true">
  <path d="M16 22 C16 14 10 8 2 8 c0 8 6 14 14 14 Z" fill="currentColor"/>
  <path d="M16 22 C16 14 22 8 30 8 c0 8-6 14-14 14 Z" fill="currentColor" opacity="0.55"/>
  <path d="M16 22 V9" stroke="currentColor" stroke-width="1.6" fill="none"/>
</svg><span>صفحه اصلی</span></a><a href="shop.php"><svg class="leaf" viewBox="0 0 32 24" aria-hidden="true">
  <path d="M16 22 C16 14 10 8 2 8 c0 8 6 14 14 14 Z" fill="currentColor"/>
  <path d="M16 22 C16 14 22 8 30 8 c0 8-6 14-14 14 Z" fill="currentColor" opacity="0.55"/>
  <path d="M16 22 V9" stroke="currentColor" stroke-width="1.6" fill="none"/>
</svg><span>فروشگاه</span></a><a href="about.php"><svg class="leaf" viewBox="0 0 32 24" aria-hidden="true">
  <path d="M16 22 C16 14 10 8 2 8 c0 8 6 14 14 14 Z" fill="currentColor"/>
  <path d="M16 22 C16 14 22 8 30 8 c0 8-6 14-14 14 Z" fill="currentColor" opacity="0.55"/>
  <path d="M16 22 V9" stroke="currentColor" stroke-width="1.6" fill="none"/>
</svg><span>درباره ما</span></a><a href="contact.php"><svg class="leaf" viewBox="0 0 32 24" aria-hidden="true">
  <path d="M16 22 C16 14 10 8 2 8 c0 8 6 14 14 14 Z" fill="currentColor"/>
  <path d="M16 22 C16 14 22 8 30 8 c0 8-6 14-14 14 Z" fill="currentColor" opacity="0.55"/>
  <path d="M16 22 V9" stroke="currentColor" stroke-width="1.6" fill="none"/>
</svg><span>تماس با ما</span></a><a href="blog.php"><svg class="leaf" viewBox="0 0 32 24" aria-hidden="true">
  <path d="M16 22 C16 14 10 8 2 8 c0 8 6 14 14 14 Z" fill="currentColor"/>
  <path d="M16 22 C16 14 22 8 30 8 c0 8-6 14-14 14 Z" fill="currentColor" opacity="0.55"/>
  <path d="M16 22 V9" stroke="currentColor" stroke-width="1.6" fill="none"/>
</svg><span>وبلاگ</span></a><a href="account.php"><svg class="leaf" viewBox="0 0 32 24" aria-hidden="true">
  <path d="M16 22 C16 14 10 8 2 8 c0 8 6 14 14 14 Z" fill="currentColor"/>
  <path d="M16 22 C16 14 22 8 30 8 c0 8-6 14-14 14 Z" fill="currentColor" opacity="0.55"/>
  <path d="M16 22 V9" stroke="currentColor" stroke-width="1.6" fill="none"/>
</svg><span>حساب کاربری</span></a></ul></div><div class="f-col"><h4><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12.5 L9.5 18 L20 6"/></svg><span>دسته بندی محصولات</span></h4><ul><?php foreach ($footer_cats as $fc): ?><a href="<?php echo shop_url($LANG, ['cat' => $fc['slug']]); ?>"><svg class="leaf" viewBox="0 0 32 24" aria-hidden="true">
  <path d="M16 22 C16 14 10 8 2 8 c0 8 6 14 14 14 Z" fill="currentColor"/>
  <path d="M16 22 C16 14 22 8 30 8 c0 8-6 14-14 14 Z" fill="currentColor" opacity="0.55"/>
  <path d="M16 22 V9" stroke="currentColor" stroke-width="1.6" fill="none"/>
</svg><span><?php echo e($fc['name']); ?></span></a><?php endforeach; ?></ul></div><div class="f-col"><h4><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12.5 L9.5 18 L20 6"/></svg><span>خدمات ما</span></h4><ul><a href="#"><svg class="leaf" viewBox="0 0 32 24" aria-hidden="true">
  <path d="M16 22 C16 14 10 8 2 8 c0 8 6 14 14 14 Z" fill="currentColor"/>
  <path d="M16 22 C16 14 22 8 30 8 c0 8-6 14-14 14 Z" fill="currentColor" opacity="0.55"/>
  <path d="M16 22 V9" stroke="currentColor" stroke-width="1.6" fill="none"/>
</svg><span>مرکز پشتیبانی</span></a><a href="#"><svg class="leaf" viewBox="0 0 32 24" aria-hidden="true">
  <path d="M16 22 C16 14 10 8 2 8 c0 8 6 14 14 14 Z" fill="currentColor"/>
  <path d="M16 22 C16 14 22 8 30 8 c0 8-6 14-14 14 Z" fill="currentColor" opacity="0.55"/>
  <path d="M16 22 V9" stroke="currentColor" stroke-width="1.6" fill="none"/>
</svg><span>قوانین و مقررات</span></a><a href="#"><svg class="leaf" viewBox="0 0 32 24" aria-hidden="true">
  <path d="M16 22 C16 14 10 8 2 8 c0 8 6 14 14 14 Z" fill="currentColor"/>
  <path d="M16 22 C16 14 22 8 30 8 c0 8-6 14-14 14 Z" fill="currentColor" opacity="0.55"/>
  <path d="M16 22 V9" stroke="currentColor" stroke-width="1.6" fill="none"/>
</svg><span>حریم خصوصی</span></a><a href="#"><svg class="leaf" viewBox="0 0 32 24" aria-hidden="true">
  <path d="M16 22 C16 14 10 8 2 8 c0 8 6 14 14 14 Z" fill="currentColor"/>
  <path d="M16 22 C16 14 22 8 30 8 c0 8-6 14-14 14 Z" fill="currentColor" opacity="0.55"/>
  <path d="M16 22 V9" stroke="currentColor" stroke-width="1.6" fill="none"/>
</svg><span>سوالات متداول</span></a></ul></div>
    <div class="f-col"><h4><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12.5 L9.5 18 L20 6"/></svg><span>اطلاعات تماس</span></h4>
      <ul class="f-contact"><li><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 16.5 v3 a2 2 0 0 1-2.2 2 A19 19 0 0 1 2.5 4.7 2 2 0 0 1 4.5 2.5 h3 a2 2 0 0 1 2 1.7 c.13 1 .37 2 .7 2.9 a2 2 0 0 1-.45 2.1 L8.6 10.4 a16 16 0 0 0 5 5 l1.2-1.15 a2 2 0 0 1 2.1-.45 c.9.33 1.9.57 2.9.7 a2 2 0 0 1 1.7 2 Z"/></svg><span>تلفن: <bdi><?php echo e(s('phone_fa')); ?></bdi></span></li><li><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9.5 L12 3 L21 9.5 V21 H3 Z"/><path d="M8.5 21 V13 H15.5 V21"/></svg><span>آدرس: <?php echo e(s('address_fa')); ?></span></li><li><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7 L12 13 L21 7"/></svg><span>ایمیل: <bdi dir="ltr"><?php echo e(s('contact_email')); ?></bdi></span></li><li><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3 H14 L19 8 V21 H6 Z"/><path d="M14 3 V8 H19"/><path d="M9.5 13 H15.5 M9.5 17 H15.5"/></svg><span>فکس: <bdi><?php echo e(s('phone_fa')); ?></bdi></span></li></ul>
    </div>
  </div>
  <div class="footer-tools">
    <span class="follow-label">ما را دنبال کنید</span>
    <a class="pill" href="#"><svg class="ic ic--fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M21.5 3.5 L2.8 10.7 c-.8.3-.8 1.4 0 1.7 l4.6 1.5 1.8 5.5 c.25.75 1.2.9 1.7.3 l2.6-2.9 4.7 3.4 c.6.4 1.4.1 1.6-.6 L22.9 4.7 c.2-.8-.6-1.5-1.4-1.2 Z"/></svg><span><?php echo e(s('telegram')); ?></span></a><a class="pill" href="#"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7 L12 13 L21 7"/></svg><span><?php echo e(s('contact_email')); ?></span></a><a class="pill" href="#"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1.1"/></svg><span><?php echo e(s('instagram')); ?></span></a><a class="pill" href="#"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 a9 9 0 0 0-7.8 13.5 L3 21 l4.7-1.2 A9 9 0 1 0 12 3 Z"/><path d="M9 8.5 c.2 4 2.5 6.3 6.3 6.3 l.9-2.1 -2-1 -1 .9 c-1-.5-1.8-1.3-2.2-2.3 l.9-1 -1-2 Z" fill="currentColor" stroke-width="0"/></svg><span><?php echo e(s('whatsapp_fa')); ?></span></a>
    <div class="license-row"><span class="license-badge">مجوز</span><span class="license-badge">مجوز</span><span class="license-badge">مجوز</span></div>
  </div>
  <div class="copyright">تمامی حقوق این سایت متعلق به <?php echo e(s('site_title')); ?> می‌باشد.
    <div class="flags"><svg viewBox="0 0 20 14"><rect width="20" height="14" fill="#fff"/><rect width="20" height="4.7" fill="#239f40"/><rect y="9.3" width="20" height="4.7" fill="#da0000"/><circle cx="10" cy="7" r="1.5" fill="#da0000" opacity="0.85"/></svg><svg viewBox="0 0 20 14"><rect width="20" height="14" fill="#012169"/><path d="M0 0 L20 14 M20 0 L0 14" stroke="#fff" stroke-width="2.6"/><path d="M0 0 L20 14 M20 0 L0 14" stroke="#C8102E" stroke-width="1.2"/><rect x="8" width="4" height="14" fill="#fff"/><rect y="5" width="20" height="4" fill="#fff"/><rect x="8.9" width="2.2" height="14" fill="#C8102E"/><rect y="5.9" width="20" height="2.2" fill="#C8102E"/></svg><svg viewBox="0 0 20 14"><rect width="20" height="14" fill="#000"/><rect y="4.7" width="20" height="4.6" fill="#D00"/><rect y="9.3" width="20" height="4.7" fill="#FFCE00"/></svg></div>
  </div>
</div></footer>

<?php require __DIR__ . '/../chat-widget.php'; ?>
