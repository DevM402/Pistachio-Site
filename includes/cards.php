<?php
/**
 * cards.php — قالب‌های کارت استخراج‌شده عیناً از طراحی اصلی (فارسی/انگلیسی)
 * Card templates extracted verbatim from the original design.
 */

declare(strict_types=1);
$CARD_TPL = [];

$CARD_TPL['p_plain_fa'] = <<<'CARD'
<article class="p-card">
  <a class="p-thumb" href="{URL}"><img src="images/{IMG}" alt="{ALT}"{LAZY}></a>
  <h3 class="p-name"><a href="{URL}">{NAME}</a></h3>
  <div class="p-foot">
    <span class="p-price">{PRICE} <small>تومان</small></span>
    <a class="btn-cart" href="{ADD}" data-add="{ID}"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/><path d="M3 4 H5.4 L8 15 H18 L21 7 H6.2"/></svg><span>{LBL}</span></a>
  </div>
</article>
CARD;

$CARD_TPL['p_plain_en'] = <<<'CARD'
<article class="p-card">
  <a class="p-thumb" href="{URL}"><img src="images/{IMG}" alt="{ALT}"{LAZY}></a>
  <h3 class="p-name"><a href="{URL}">{NAME}</a></h3>
  <div class="p-foot">
    <span class="p-price">5 <small>USD</small></span>
    <a class="btn-cart" href="{ADD}" data-add="{ID}"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/><path d="M3 4 H5.4 L8 15 H18 L21 7 H6.2"/></svg><span>{LBL}</span></a>
  </div>
</article>
CARD;

$CARD_TPL['p_badged_fa'] = <<<'CARD'
<article class="p-card p-card--badges">
  <div class="flags-col"><span class="tag tag--new">جدید</span><span class="tag tag--sale">حراج</span><span class="tag tag--hot">محبوب</span><span class="tag tag--stock">موجود</span></div><a class="p-thumb" href="{URL}"><img src="images/{IMG}" alt="{ALT}"{LAZY}></a>
  <h3 class="p-name"><a href="{URL}">{NAME}</a></h3>
  <div class="p-foot">
    <span class="p-price">{PRICE} <small>تومان</small></span>
    <a class="btn-cart" href="{ADD}" data-add="{ID}"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/><path d="M3 4 H5.4 L8 15 H18 L21 7 H6.2"/></svg><span>{LBL}</span></a>
  </div>
</article>
CARD;

$CARD_TPL['p_badged_en'] = <<<'CARD'
<article class="p-card p-card--badges">
  <div class="flags-col"><span class="tag tag--new">New</span><span class="tag tag--sale">Sale</span><span class="tag tag--hot">Hot</span><span class="tag tag--stock">In Stock</span></div><a class="p-thumb" href="{URL}"><img src="images/{IMG}" alt="{ALT}"{LAZY}></a>
  <h3 class="p-name"><a href="{URL}">{NAME}</a></h3>
  <div class="p-foot">
    <span class="p-price">{PRICE} <small>USD</small></span>
    <a class="btn-cart" href="{ADD}" data-add="{ID}"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/><path d="M3 4 H5.4 L8 15 H18 L21 7 H6.2"/></svg><span>{LBL}</span></a>
  </div>
</article>
CARD;

$CARD_TPL['b_home_fa'] = <<<'CARD'
<article class="b-card">
  <a class="b-img" href="{URL}"><img src="images/{IMG}" alt="{ALT}"{LAZY}></a>
  <div class="b-body">
    <h3><a href="{URL}">{TITLE}</a></h3>
    <p>{EXCERPT}</p>
    <div class="b-meta">
      <span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10 H21"/><path d="M8 3 V7"/><path d="M16 3 V7"/></svg>تاریخ: {DATE}</span>
      <span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z"/></svg>دیدگاه‌ها: {COMMENTS}</span>
      <span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.5 20 C5.5 16.5 8.5 15 12 15 s6.5 1.5 7.5 5"/></svg>نویسنده: {AUTHOR}</span>
    </div>
  </div>
</article>
CARD;

$CARD_TPL['b_home_en'] = <<<'CARD'
<article class="b-card">
  <a class="b-img" href="{URL}"><img src="images/{IMG}" alt="{ALT}"{LAZY}></a>
  <div class="b-body">
    <h3><a href="{URL}">{TITLE}</a></h3>
    <p>{EXCERPT}</p>
    <div class="b-meta">
      <span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10 H21"/><path d="M8 3 V7"/><path d="M16 3 V7"/></svg>Date: {DATE}</span>
      <span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z"/></svg>Comments: {COMMENTS}</span>
      <span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.5 20 C5.5 16.5 8.5 15 12 15 s6.5 1.5 7.5 5"/></svg>Author: {AUTHOR}</span>
    </div>
  </div>
</article>
CARD;

$CARD_TPL['bf_tall_fa'] = <<<'CARD'
<a class="bf-card bf-tall" href="{URL}">
  <img src="images/{IMG}" alt="{ALT}"{LAZY}>
  <div class="bf-overlay">
    <h3>{TITLE}</h3>
    <div class="bf-meta"><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10 H21"/><path d="M8 3 V7"/><path d="M16 3 V7"/></svg>{DATE}</span><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z"/></svg>{COMMENTS}</span></div>
  </div>
</a>
CARD;

$CARD_TPL['bf_mid_fa'] = <<<'CARD'
<a class="bf-card bf-mid" href="{URL}">
  <img src="images/{IMG}" alt="{ALT}"{LAZY}>
  <div class="bf-overlay">
    <h3>{TITLE}</h3>
    <div class="bf-meta"><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10 H21"/><path d="M8 3 V7"/><path d="M16 3 V7"/></svg>{DATE}</span><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z"/></svg>{COMMENTS}</span></div>
  </div>
</a>
CARD;

$CARD_TPL['bf_tall_en'] = <<<'CARD'
<a class="bf-card bf-tall" href="{URL}">
  <img src="images/{IMG}" alt="{ALT}"{LAZY}>
  <div class="bf-overlay">
    <h3>{TITLE}</h3>
    <div class="bf-meta"><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10 H21"/><path d="M8 3 V7"/><path d="M16 3 V7"/></svg>{DATE}</span><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z"/></svg>{COMMENTS}</span></div>
  </div>
</a>
CARD;

$CARD_TPL['bf_mid_en'] = <<<'CARD'
<a class="bf-card bf-mid" href="{URL}">
  <img src="images/{IMG}" alt="{ALT}"{LAZY}>
  <div class="bf-overlay">
    <h3>{TITLE}</h3>
    <div class="bf-meta"><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10 H21"/><path d="M8 3 V7"/><path d="M16 3 V7"/></svg>{DATE}</span><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z"/></svg>{COMMENTS}</span></div>
  </div>
</a>
CARD;

$CARD_TPL['pl_item_fa'] = <<<'CARD'
<div class="pl-item">
  <a class="pl-thumb" href="{URL}"><img src="images/{IMG}" alt="{ALT}"{LAZY}></a>
  <div class="pl-body">
    <h4><a href="{URL}">{TITLE}</a></h4>
    <p>{EXCERPT}</p>
    <div class="pl-meta"><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10 H21"/><path d="M8 3 V7"/><path d="M16 3 V7"/></svg>{DATE}</span><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z"/></svg>دیدگاه‌ها: {COMMENTS}</span></div>
  </div>
</div>
CARD;

$CARD_TPL['pl_item_en'] = <<<'CARD'
<div class="pl-item">
  <a class="pl-thumb" href="{URL}"><img src="images/{IMG}" alt="{ALT}"{LAZY}></a>
  <div class="pl-body">
    <h4><a href="{URL}">{TITLE}</a></h4>
    <p>{EXCERPT}</p>
    <div class="pl-meta"><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10 H21"/><path d="M8 3 V7"/><path d="M16 3 V7"/></svg>{DATE}</span><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z"/></svg>Comments: {COMMENTS}</span></div>
  </div>
</div>
CARD;

$CARD_TPL['pop_item_fa'] = <<<'CARD'
<div class="pop-item"><a class="pop-thumb" href="{URL}"><img src="images/{IMG}" alt="{ALT}"{LAZY}></a><h4><a href="{URL}">{TITLE}</a></h4></div>
CARD;

$CARD_TPL['pop_item_en'] = <<<'CARD'
<div class="pop-item"><a class="pop-thumb" href="{URL}"><img src="images/{IMG}" alt="{ALT}"{LAZY}></a><h4><a href="{URL}">{TITLE}</a></h4></div>
CARD;

$CARD_TPL['w_card_fa'] = <<<'CARD'
<article class="w-card">
  <a class="w-img" href="{URL}"><img src="images/{IMG}" alt="{ALT}"{LAZY}></a>
  <div class="w-body">
    <h3><a href="{URL}">{TITLE}</a></h3>
    <p>{EXCERPT}</p>
    <div class="w-foot">
      <div class="w-meta"><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10 H21"/><path d="M8 3 V7"/><path d="M16 3 V7"/></svg>{DATE}</span><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z"/></svg>دیدگاه‌ها: {COMMENTS}</span></div>
      <a class="w-more" href="{URL}">ادامه مطلب</a>
    </div>
  </div>
</article>
CARD;

$CARD_TPL['w_card_en'] = <<<'CARD'
<article class="w-card">
  <a class="w-img" href="{URL}"><img src="images/{IMG}" alt="{ALT}"{LAZY}></a>
  <div class="w-body">
    <h3><a href="{URL}">{TITLE}</a></h3>
    <p>{EXCERPT}</p>
    <div class="w-foot">
      <div class="w-meta"><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10 H21"/><path d="M8 3 V7"/><path d="M16 3 V7"/></svg>{DATE}</span><span><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z"/></svg>Comments: {COMMENTS}</span></div>
      <a class="w-more" href="{URL}">Read more</a>
    </div>
  </div>
</article>
CARD;

$CARD_TPL['cat_chip_fa'] = <<<'CARD'
<a class="cat-chip" href="{URL}"><img src="images/{IMG}" alt="{ALT}"><h3>{TITLE}<small>{COUNT}</small><span class="chip-plus"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5.5 V18.5"/><path d="M5.5 12 H18.5"/></svg></span></h3></a>
CARD;

$CARD_TPL['cat_chip_en'] = <<<'CARD'
<a class="cat-chip" href="{URL}"><img src="images/{IMG}" alt="{ALT}"><h3>{TITLE}<small>{COUNT}</small><span class="chip-plus"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5.5 V18.5"/><path d="M5.5 12 H18.5"/></svg></span></h3></a>
CARD;

$CARD_TPL['t_card_fa'] = <<<'CARD'
<div class="t-card">
  <div class="t-avatar"><img src="images/{AVATAR}" alt="{NAME}"></div>
  <div class="t-name">{NAME}</div>
  <div class="t-role">{ROLE}</div>
  <div class="t-stars">{STARS}</div>
  <p>{BODY}</p>
</div>
CARD;

$CARD_TPL['t_card_en'] = <<<'CARD'
<div class="t-card">
  <div class="t-avatar"><img src="images/{AVATAR}" alt="{NAME}"></div>
  <div class="t-name">{NAME}</div>
  <div class="t-role">{ROLE}</div>
  <div class="t-stars">{STARS}</div>
  <p>{BODY}</p>
</div>
CARD;

$CARD_TPL['bar_row_fa'] = <<<'CARD'
<div class="bar-row"><span class="bar-label">{LBL}</span><div class="bar-track"><div class="bar-fill" style="width:{PCT}%"></div></div><span class="bar-pct">{PCT_LBL}</span></div>
CARD;

$CARD_TPL['bar_row_en'] = <<<'CARD'
<div class="bar-row"><span class="bar-label">{LBL}</span><div class="bar-track"><div class="bar-fill" style="width:{PCT}%"></div></div><span class="bar-pct">{PCT_LBL}</span></div>
CARD;


/** رندر قالب با مقادیر امن / render template with safe values */
function card_render(string $key, array $vals): string
{
    global $CARD_TPL;
    $out = $CARD_TPL[$key] ?? '';
    $lazy = !empty($vals['LAZY']) ? ' loading="lazy"' : '';
    unset($vals['LAZY']);
    foreach ($vals as $k => $v) {
        $out = str_replace('{' . $k . '}', (string)$v, $out);
    }
    return str_replace('{LAZY}', $lazy, $out);
}

/**
 * قاب اسلایدر محصولات صفحه اصلی / home product slider frame (RTL/LTR aware).
 * $labels keys: track (aria-label مسیر), prev, next, dot (الگوی برچسب نقاط).
 */
function slider_frame(string $inner, array $labels, string $modifier = 'pslider--pv5'): string
{
    $track = isset($labels['track']) ? (string)$labels['track'] : '';
    $prev = isset($labels['prev']) ? (string)$labels['prev'] : 'Previous slide';
    $next = isset($labels['next']) ? (string)$labels['next'] : 'Next slide';
    $dot = isset($labels['dot']) ? (string)$labels['dot'] : 'slide {i} of {n}';
    $chevPrev = '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5 L16 12 L9 19"/></svg>';
    $chevNext = '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5 L8 12 L15 19"/></svg>';
    return '<div class="pslider ' . e($modifier) . '" data-pslider data-dot-label="' . e($dot) . '">'
        . '<button class="pslider-arrow pslider-prev" type="button" aria-label="' . e($prev) . '">' . $chevPrev . '</button>'
        . '<div class="pslider-track" tabindex="0" aria-label="' . e($track) . '">' . $inner . '</div>'
        . '<button class="pslider-arrow pslider-next" type="button" aria-label="' . e($next) . '">' . $chevNext . '</button>'
        . '<div class="pslider-dots"></div>'
        . '</div>';
}

/** اسلایدر محصولات با کارت‌های آماده / product slider built from card_product() */
function slider_products(array $items, string $lang, string $buyLabel, array $labels, string $modifier = 'pslider--pv5', bool $badged = false): string
{
    $inner = '';
    foreach ($items as $p) {
        $inner .= card_product($p, $lang, $buyLabel, $badged);
    }
    return slider_frame($inner, $labels, $modifier);
}

/** کارت محصول / product card */
function card_product(array $p, string $lang, string $label, bool $badged = false): string
{
    $key = ($badged ? 'p_badged_' : 'p_plain_') . $lang;
    $title = $lang === 'en' ? $p['title_en'] : $p['title_fa'];
    $price = $lang === 'en' ? price_label((int)$p['price_usd'], 'en') : price_label((int)$p['price'], 'fa');
    $url = product_url($lang, (string)$p['slug']);
    $id = (int)$p['id'];
    return card_render($key, [
        'URL' => $url,
        'IMG' => e((string)$p['image']),
        'ALT' => e($title),
        'NAME' => e($title),
        'PRICE' => $price,
        'ADD' => ($lang === 'en' ? 'cart-en.php' : 'cart.php') . '?action=add&id=' . $id,
        'ID' => $id,
        'LBL' => e($label),
        'LAZY' => true,
    ]);
}

/** کارت مقاله صفحه اصلی / home blog card */
function card_blog_home(array $p, string $lang): string
{
    $title = $lang === 'en' ? $p['title_en'] : $p['title_fa'];
    $excerpt = $lang === 'en' ? $p['excerpt_en'] : $p['excerpt_fa'];
    return card_render('b_home_' . $lang, [
        'URL' => post_url($lang, (string)$p['slug']),
        'IMG' => e((string)$p['image']),
        'ALT' => e($title),
        'TITLE' => e($title),
        'EXCERPT' => e(excerpt((string)$excerpt, 140)),
        'DATE' => e(display_date((string)$p['published_at'], $lang, 'long')),
        'COMMENTS' => e(comments_label((int)$p['comment_count'], $lang)),
        'AUTHOR' => e($lang === 'fa' ? s('author_name', 'مدیر سایت') : s('author_name_en', 'Admin')),
        'LAZY' => true,
    ]);
}

function card_blog_featured(array $p, string $lang, bool $tall): string
{
    $title = $lang === 'en' ? $p['title_en'] : $p['title_fa'];
    return card_render('bf_' . ($tall ? 'tall' : 'mid') . '_' . $lang, [
        'URL' => post_url($lang, (string)$p['slug']),
        'IMG' => e((string)$p['image']),
        'ALT' => e($title),
        'TITLE' => e($title),
        'DATE' => e(display_date((string)$p['published_at'], $lang, 'slash')),
        'COMMENTS' => e(comments_label((int)$p['comment_count'], $lang)),
        'LAZY' => true,
    ]);
}

function card_blog_list(array $p, string $lang): string
{
    $title = $lang === 'en' ? $p['title_en'] : $p['title_fa'];
    $excerpt = $lang === 'en' ? $p['excerpt_en'] : $p['excerpt_fa'];
    return card_render('pl_item_' . $lang, [
        'URL' => post_url($lang, (string)$p['slug']),
        'IMG' => e((string)$p['image']),
        'ALT' => e($title),
        'TITLE' => e($title),
        'EXCERPT' => e(excerpt((string)$excerpt, 110)),
        'DATE' => e(display_date((string)$p['published_at'], $lang, 'slash')),
        'COMMENTS' => e(comments_label((int)$p['comment_count'], $lang)),
        'LAZY' => true,
    ]);
}

function card_blog_popular(array $p, string $lang): string
{
    $title = $lang === 'en' ? $p['title_en'] : $p['title_fa'];
    return card_render('pop_item_' . $lang, [
        'URL' => post_url($lang, (string)$p['slug']),
        'IMG' => e((string)$p['image']),
        'ALT' => e($title),
        'TITLE' => e($title),
        'LAZY' => true,
    ]);
}

function card_blog_wide(array $p, string $lang): string
{
    $title = $lang === 'en' ? $p['title_en'] : $p['title_fa'];
    $excerpt = $lang === 'en' ? $p['excerpt_en'] : $p['excerpt_fa'];
    return card_render('w_card_' . $lang, [
        'URL' => post_url($lang, (string)$p['slug']),
        'IMG' => e((string)$p['image']),
        'ALT' => e($title),
        'TITLE' => e($title),
        'EXCERPT' => e(excerpt((string)$excerpt, 180)),
        'DATE' => e(display_date((string)$p['published_at'], $lang, 'slash')),
        'COMMENTS' => e(comments_label((int)$p['comment_count'], $lang)),
        'LAZY' => true,
    ]);
}

function card_cat_chip(array $c, string $lang): string
{
    $name = $lang === 'en' ? $c['name_en'] : $c['name_fa'];
    $cnt = (int)$c['posts_count'];
    return card_render('cat_chip_' . $lang, [
        'URL' => blog_url($lang, ['cat' => (string)$c['slug']]),
        'IMG' => e((string)$c['image']),
        'ALT' => e($name),
        'TITLE' => e($name),
        'COUNT' => e($lang === 'fa' ? fa_num($cnt) . ' مقاله' : $cnt . ' posts'),
    ]);
}

function card_testimonial(array $t, string $lang): string
{
    $name = $lang === 'en' ? $t['name_en'] : $t['name_fa'];
    $role = $lang === 'en' ? $t['role_en'] : $t['role_fa'];
    $body = $lang === 'en' ? $t['body_en'] : $t['body_fa'];
    $star = '<svg class="ic ic--fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5 L14.9 8.7 21.5 9.5 16.6 14.1 17.9 20.7 12 17.4 6.1 20.7 7.4 14.1 2.5 9.5 9.1 8.7 Z"/></svg>';
    return card_render('t_card_' . $lang, [
        'AVATAR' => e((string)$t['avatar']),
        'NAME' => e($name),
        'ROLE' => e($role),
        'STARS' => str_repeat($star, max(1, min(5, (int)$t['stars']))),
        'BODY' => e($body),
    ]);
}

function card_bar_row(array $st, string $lang): string
{
    $pct = (int)$st['pct'];
    $label = $lang === 'en' ? $st['label_en'] : $st['label_fa'];
    return card_render('bar_row_' . $lang, [
        'LBL' => e($label),
        'PCT' => (string)$pct,
        'PCT_LBL' => e($lang === 'fa' ? fa_num($pct) . '٪' : $pct . '%'),
    ]);
}

function blog_url(string $lang, array $params = []): string
{
    $base = $lang === 'en' ? 'blog-en.php' : 'blog.php';
    $params = array_filter($params, static fn($v) => $v !== null && $v !== '' && $v !== []);
    return $base . ($params ? '?' . http_build_query($params) : '');
}
