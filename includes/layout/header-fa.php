<header class="site-header"><nav class="navbar">
  <a class="brand" href="<?php echo home_url(); ?>">
    <span class="logo"><svg viewBox="0 0 48 48" aria-hidden="true">
  <path d="M14.5 7.5 C8.5 16 8.5 30 14.5 40.5 C20.5 36.5 22.6 29 22.6 24 C22.6 19 20.5 11.5 14.5 7.5 Z" fill="#e2c088"/>
  <path d="M33.5 7.5 C39.5 16 39.5 30 33.5 40.5 C27.5 36.5 25.4 29 25.4 24 C25.4 19 27.5 11.5 33.5 7.5 Z" fill="#d0ab6b"/>
  <ellipse cx="24" cy="25" rx="4.6" ry="11.5" fill="#7cb342"/>
  <ellipse cx="24" cy="22.5" rx="2" ry="5.5" fill="#9ccc65" opacity="0.8"/>
</svg></span>
    <span class="brand-text"><strong>فروشگاه پسته ایرانی</strong><span>با بهترین کیفیت پسته ایرانی</span></span>
  </a>
  <div class="main-menu"><a href="index.php"<?php echo nav_active('home'); ?>><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11 L12 3 L21 11"/><path d="M5.5 9.8 V20 H18.5 V9.8"/></svg><span>صفحه اصلی</span></a><a href="shop.php"<?php echo nav_active('shop'); ?>><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 7 H18 L19.2 20 H4.8 Z"/><path d="M9 10 V7 a3 3 0 0 1 6 0 v3"/></svg><span>فروشگاه</span></a><a href="blog.php"<?php echo nav_active('blog'); ?>><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3 H14 L19 8 V21 H6 Z"/><path d="M14 3 V8 H19"/><path d="M9.5 13 H15.5 M9.5 17 H15.5"/></svg><span>وبلاگ</span></a><a href="about.php"<?php echo nav_active('about'); ?>><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8 h.01"/><path d="M12 11.5 V16"/></svg><span>درباره ما</span></a><a href="contact.php"<?php echo nav_active('contact'); ?>><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 16.5 v3 a2 2 0 0 1-2.2 2 A19 19 0 0 1 2.5 4.7 2 2 0 0 1 4.5 2.5 h3 a2 2 0 0 1 2 1.7 c.13 1 .37 2 .7 2.9 a2 2 0 0 1-.45 2.1 L8.6 10.4 a16 16 0 0 0 5 5 l1.2-1.15 a2 2 0 0 1 2.1-.45 c.9.33 1.9.57 2.9.7 a2 2 0 0 1 1.7 2 Z"/></svg><span>تماس با ما</span></a></div>
  <div class="nav-tools">
    <div class="lang-flags"><a href="<?php echo lang_switch_url('fa'); ?>" title="فارسی"><svg viewBox="0 0 20 14"><rect width="20" height="14" fill="#fff"/><rect width="20" height="4.7" fill="#239f40"/><rect y="9.3" width="20" height="4.7" fill="#da0000"/><circle cx="10" cy="7" r="1.5" fill="#da0000" opacity="0.85"/></svg></a><a href="<?php echo lang_switch_url('en'); ?>" title="English"><svg viewBox="0 0 20 14"><rect width="20" height="14" fill="#012169"/><path d="M0 0 L20 14 M20 0 L0 14" stroke="#fff" stroke-width="2.6"/><path d="M0 0 L20 14 M20 0 L0 14" stroke="#C8102E" stroke-width="1.2"/><rect x="8" width="4" height="14" fill="#fff"/><rect y="5" width="20" height="4" fill="#fff"/><rect x="8.9" width="2.2" height="14" fill="#C8102E"/><rect y="5.9" width="20" height="2.2" fill="#C8102E"/></svg></a><a href="#" title="Deutsch"><svg viewBox="0 0 20 14"><rect width="20" height="14" fill="#000"/><rect y="4.7" width="20" height="4.6" fill="#D00"/><rect y="9.3" width="20" height="4.7" fill="#FFCE00"/></svg></a></div>
    <form class="nav-search" method="get" action="<?php echo shop_url($LANG); ?>" role="search"><input type="text" name="q" placeholder="جستجو..."><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21 L16.5 16.5"/></svg></form>
    <button class="nav-btn nav-cart" aria-label="cart"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/><path d="M3 4 H5.4 L8 15 H18 L21 7 H6.2"/></svg><span class="cart-count"><?php echo cart_count_label(); ?></span></button>
    <a class="nav-btn" href="<?php echo account_url(); ?>" aria-label="account"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.5 20 C5.5 16.5 8.5 15 12 15 s6.5 1.5 7.5 5"/></svg></a>
    <button class="nav-burger" id="navBurger" type="button" aria-label="باز کردن منو" aria-expanded="false" aria-controls="mobileDrawer"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7 H20 M4 12 H20 M4 17 H20"/></svg></button>
  </div>
</nav></header>

<!-- منوی همبرگری موبایل — از سمت راست باز می‌شود / mobile drawer, opens from the right -->
<style id="drawer-critical">
/* استایل بحرانی کشوی موبایل — خودکفا؛ حتی اگر مرورگر style.css قدیمی را از کش بخواند منو درست می‌ماند
   Critical drawer styles — self-sufficient; guards against a stale cached style.css */
.nav-burger{display:none;-webkit-appearance:none;appearance:none}
.mobile-drawer,.drawer-overlay{display:none}
@media (max-width:900px){
.nav-burger{display:grid;place-items:center;width:34px;height:34px;border-radius:10px;background:rgba(255,255,255,.2);border:0;cursor:pointer;color:#fff}
.nav-burger .ic{width:19px;height:19px}
.drawer-overlay{display:block;position:fixed;inset:0;z-index:980;background:rgba(15,35,8,.5);opacity:0;visibility:hidden;pointer-events:none;transition:opacity .28s ease,visibility .28s ease}
.drawer-overlay.open{opacity:1;visibility:visible;pointer-events:auto}
.mobile-drawer{display:flex;flex-direction:column;position:fixed;top:0;right:0;bottom:0;z-index:990;width:min(310px,84vw);background:#fff;box-shadow:-14px 0 40px rgba(15,45,8,.28);transform:translateX(105%);visibility:hidden;transition:transform .3s ease,visibility .3s ease}
html[dir="ltr"] .mobile-drawer{right:0;left:auto}
.mobile-drawer.open{transform:translateX(0);visibility:visible}
.drawer-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 16px;background:linear-gradient(90deg,#76b32c,#8cc63f 45%,#8cc63f);color:#fff}
.drawer-brand{display:flex;align-items:center;gap:10px;min-width:0}
.drawer-brand .logo{width:40px;height:40px;border-radius:50%;background:#fff;display:grid;place-items:center;flex:none;box-shadow:0 3px 8px rgba(0,0,0,.15)}
.drawer-brand .logo svg{width:27px;height:27px}
.drawer-brand b{font-size:14px;font-weight:800;display:block;line-height:1.5;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.drawer-brand span span{font-size:10px;opacity:.85;display:block}
.drawer-close{width:32px;height:32px;flex:none;border-radius:9px;border:0;cursor:pointer;background:rgba(255,255,255,.2);color:#fff;display:grid;place-items:center}
.drawer-close .ic{width:17px;height:17px}
.drawer-search{padding:14px 14px 4px}
.drawer-search .nav-search{display:flex;width:100%;height:38px}
.drawer-nav{display:flex;flex-direction:column;gap:4px;padding:10px 12px;overflow-y:auto;flex:1}
.drawer-nav a{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:12px;font-size:14px;font-weight:600;color:#44523f}
.drawer-nav a .ic{width:19px;height:19px;color:#43a047}
.drawer-foot{border-top:1px solid #e4ecda;padding:14px 16px max(16px,env(safe-area-inset-bottom));display:flex;flex-direction:column;gap:10px;background:#fff}
.drawer-foot .lang-flags{display:flex;gap:8px;justify-content:center}
.drawer-foot .lang-flags a{width:26px;height:18px;box-shadow:0 0 0 1px rgba(0,0,0,.15)}
.drawer-foot .btn{width:100%}
body.drawer-lock{overflow:hidden}
}
</style>
<div class="drawer-overlay" id="drawerOverlay"></div>
<aside class="mobile-drawer" id="mobileDrawer" aria-label="منوی موبایل">
  <div class="drawer-head">
    <span class="drawer-brand">
      <span class="logo"><svg viewBox="0 0 48 48" aria-hidden="true">
  <path d="M14.5 7.5 C8.5 16 8.5 30 14.5 40.5 C20.5 36.5 22.6 29 22.6 24 C22.6 19 20.5 11.5 14.5 7.5 Z" fill="#e2c088"/>
  <path d="M33.5 7.5 C39.5 16 39.5 30 33.5 40.5 C27.5 36.5 25.4 29 25.4 24 C25.4 19 27.5 11.5 33.5 7.5 Z" fill="#d0ab6b"/>
  <ellipse cx="24" cy="25" rx="4.6" ry="11.5" fill="#7cb342"/>
  <ellipse cx="24" cy="22.5" rx="2" ry="5.5" fill="#9ccc65" opacity="0.8"/>
</svg></span>
      <span><b>فروشگاه پسته ایرانی</b><span>با بهترین کیفیت پسته ایرانی</span></span>
    </span>
    <button class="drawer-close" id="drawerClose" type="button" aria-label="بستن منو"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6 L18 18 M18 6 L6 18"/></svg></button>
  </div>
  <div class="drawer-search">
    <form class="nav-search" method="get" action="<?php echo shop_url($LANG); ?>" role="search"><input type="text" name="q" placeholder="جستجو..."><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21 L16.5 16.5"/></svg></form>
  </div>
  <nav class="drawer-nav">
    <a href="index.php"<?php echo nav_active('home'); ?>><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11 L12 3 L21 11"/><path d="M5.5 9.8 V20 H18.5 V9.8"/></svg><span>صفحه اصلی</span></a>
    <a href="shop.php"<?php echo nav_active('shop'); ?>><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 7 H18 L19.2 20 H4.8 Z"/><path d="M9 10 V7 a3 3 0 0 1 6 0 v3"/></svg><span>فروشگاه</span></a>
    <a href="blog.php"<?php echo nav_active('blog'); ?>><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3 H14 L19 8 V21 H6 Z"/><path d="M14 3 V8 H19"/><path d="M9.5 13 H15.5 M9.5 17 H15.5"/></svg><span>وبلاگ</span></a>
    <a href="about.php"<?php echo nav_active('about'); ?>><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8 h.01"/><path d="M12 11.5 V16"/></svg><span>درباره ما</span></a>
    <a href="contact.php"<?php echo nav_active('contact'); ?>><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 16.5 v3 a2 2 0 0 1-2.2 2 A19 19 0 0 1 2.5 4.7 2 2 0 0 1 4.5 2.5 h3 a2 2 0 0 1 2 1.7 c.13 1 .37 2 .7 2.9 a2 2 0 0 1-.45 2.1 L8.6 10.4 a16 16 0 0 0 5 5 l1.2-1.15 a2 2 0 0 1 2.1-.45 c.9.33 1.9.57 2.9.7 a2 2 0 0 1 1.7 2 Z"/></svg><span>تماس با ما</span></a>
  </nav>
  <div class="drawer-foot">
    <div class="lang-flags"><a href="<?php echo lang_switch_url('fa'); ?>" title="فارسی"><svg viewBox="0 0 20 14"><rect width="20" height="14" fill="#fff"/><rect width="20" height="4.7" fill="#239f40"/><rect y="9.3" width="20" height="4.7" fill="#da0000"/><circle cx="10" cy="7" r="1.5" fill="#da0000" opacity="0.85"/></svg></a><a href="<?php echo lang_switch_url('en'); ?>" title="English"><svg viewBox="0 0 20 14"><rect width="20" height="14" fill="#012169"/><path d="M0 0 L20 14 M20 0 L0 14" stroke="#fff" stroke-width="2.6"/><path d="M0 0 L20 14 M20 0 L0 14" stroke="#C8102E" stroke-width="1.2"/><rect x="8" width="4" height="14" fill="#fff"/><rect y="5" width="20" height="4" fill="#fff"/><rect x="8.9" width="2.2" height="14" fill="#C8102E"/><rect y="5.9" width="20" height="2.2" fill="#C8102E"/></svg></a><a href="#" title="Deutsch"><svg viewBox="0 0 20 14"><rect width="20" height="14" fill="#000"/><rect y="4.7" width="20" height="4.6" fill="#D00"/><rect y="9.3" width="20" height="4.7" fill="#FFCE00"/></svg></a></div>
    <a class="btn btn-dark" href="<?php echo account_url(); ?>">حساب کاربری</a>
    <a class="btn btn-outline" href="cart.php">سبد خرید</a>
  </div>
</aside>