<?php
/**
 * seo.php — خروجی تگ‌های سئو: عنوان، توضیحات، canonical، hreflang، OG، Twitter، JSON-LD
 * SEO output: title, description, canonical, hreflang, Open Graph, Twitter cards, JSON-LD.
 *
 * هر صفحه متغیر $SEO را تعیین می‌کند و سپس seo_render() را فراخوانی می‌کند.
 * Each page defines $SEO and then calls seo_render().
 */

declare(strict_types=1);

/** آدرس پایه سایت / site base URL */
function site_url(): string
{
    $u = rtrim(s('site_url', ''), '/');
    if ($u !== '') {
        return $u;
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host;
}

/** مقدار زبان جاری / current language */
function seo_lang(): string
{
    global $LANG;
    return $LANG ?? 'fa';
}

/** ساخت آدرس مطلق / absolute URL */
function abs_url(string $path): string
{
    return site_url() . '/' . ltrim($path, '/');
}

/**
 * چاپ همه تگ‌های سئو در <head>
 * راست‌چین/چپ‌چین و زبان‌ها به‌صورت خودکار مدیریت می‌شوند.
 */
function seo_render(array $seo): void
{
    $lang = seo_lang();
    $title = $seo['title'] ?? '';
    $desc = mb_substr(excerpt($seo['desc'] ?? '', 160), 0, 158);
    $pagePath = $seo['path'] ?? '';
    $faPath = $seo['fa_path'] ?? ($lang === 'fa' ? $pagePath : null);
    $enPath = $seo['en_path'] ?? ($lang === 'en' ? $pagePath : null);
    $canonical = abs_url($pagePath);
    $ogType = $seo['og_type'] ?? 'website';
    $ogImage = isset($seo['og_image']) ? abs_url($seo['og_image']) : abs_url('images/hero-pistachios.png');
    $noindex = !empty($seo['noindex']);

    echo "\n" . '<!-- SEO -->' . "\n";
    echo '<meta name="description" content="' . e($desc) . '">' . "\n";
    echo '<meta name="robots" content="' . ($noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large') . '">' . "\n";
    echo '<meta name="theme-color" content="#8cc63f">' . "\n";
    echo '<meta name="csrf-token" content="' . e(csrf_token()) . '">' . "\n";
    echo '<link rel="canonical" href="' . e($canonical) . '">' . "\n";

    // hreflang فقط برای صفحاتی که هر دو زبان دارند
    if ($faPath && $enPath) {
        echo '<link rel="alternate" hreflang="fa-IR" href="' . e(abs_url($faPath)) . '">' . "\n";
        echo '<link rel="alternate" hreflang="en" href="' . e(abs_url($enPath)) . '">' . "\n";
        echo '<link rel="alternate" hreflang="x-default" href="' . e(abs_url($faPath)) . '">' . "\n";
    }

    // Open Graph
    $locale = $lang === 'en' ? 'en_US' : 'fa_IR';
    $altLocale = $lang === 'en' ? 'fa_IR' : 'en_US';
    echo '<meta property="og:site_name" content="' . e(s('site_title', 'فروشگاه پسته ایرانی')) . '">' . "\n";
    echo '<meta property="og:locale" content="' . $locale . '" data-alternate="' . $altLocale . '">' . "\n";
    echo '<meta property="og:type" content="' . e($ogType) . '">' . "\n";
    echo '<meta property="og:title" content="' . e($title) . '">' . "\n";
    echo '<meta property="og:description" content="' . e($desc) . '">' . "\n";
    echo '<meta property="og:url" content="' . e($canonical) . '">' . "\n";
    echo '<meta property="og:image" content="' . e($ogImage) . '">' . "\n";

    // Twitter card
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:title" content="' . e($title) . '">' . "\n";
    echo '<meta name="twitter:description" content="' . e($desc) . '">' . "\n";
    echo '<meta name="twitter:image" content="' . e($ogImage) . '">' . "\n";

    // JSON-LD
    $jsonld = seo_jsonld($seo);
    if ($jsonld) {
        echo '<script type="application/ld+json">' . json_encode($jsonld,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . '</script>' . "\n";
    }
    echo '<!-- /SEO -->' . "\n";
}

/** ساخت داده ساختاریافته / structured data */
function seo_jsonld(array $seo): array
{
    $lang = seo_lang();
    $org = [
        '@context' => 'https://schema.org',
        '@type'    => 'Organization',
        'name'     => s('site_title', 'فروشگاه پسته ایرانی'),
        'url'      => site_url() . '/',
        'logo'     => abs_url('images/single-pistachio.png'),
        'email'    => s('contact_email', 'info@yoursite.com'),
        'telephone' => s('phone_fa', '۰۲۱-۳۳۲۴۵۸۴۷'),
        'address'  => [
            '@type'        => 'PostalAddress',
            'streetAddress' => s('address_fa', 'یزد، خیابان طراحان، کوچه آسمان، پلاک ۱۵'),
            'addressCountry' => 'IR',
        ],
    ];

    $website = [
        '@context' => 'https://schema.org',
        '@type'    => 'WebSite',
        'name'     => s('site_title', 'فروشگاه پسته ایرانی'),
        'url'      => site_url() . '/',
        'inLanguage' => $lang === 'en' ? 'en' : 'fa-IR',
        'potentialAction' => [
            '@type'       => 'SearchAction',
            'target'      => abs_url($lang === 'en' ? 'shop-en.php?q={search_term_string}' : 'shop.php?q={search_term_string}'),
            'query-input' => 'required name=search_term_string',
        ],
    ];

    $items = [$org, $website];

    if (!empty($seo['breadcrumb'])) {
        $items[] = seo_breadcrumb_ld($seo['breadcrumb']);
    }
    if (!empty($seo['product'])) {
        $items[] = $seo['product'];
    }
    if (!empty($seo['article'])) {
        $items[] = $seo['article'];
    }
    return $items;
}

/** JSON-LD مسیر راهنما / BreadcrumbList */
function seo_breadcrumb_ld(array $crumbs): array
{
    $list = [];
    $pos = 1;
    foreach ($crumbs as $name => $url) {
        $item = ['@type' => 'ListItem', 'position' => $pos++, 'name' => $name];
        if ($url) {
            $item['item'] = abs_url($url);
        }
        $list[] = $item;
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
}

/** JSON-LD محصول / Product JSON-LD */
function seo_product_ld(array $p, float $rating = 0, int $reviews = 0): array
{
    global $LANG;
    $out = [
        '@context'  => 'https://schema.org',
        '@type'     => 'Product',
        'name'      => $LANG === 'en' ? $p['title_en'] : $p['title_fa'],
        'image'     => abs_url('images/' . $p['image']),
        'description' => excerpt($LANG === 'en' ? (string)$p['short_en'] : (string)$p['short_fa'], 300),
        'sku'       => 'PS-' . $p['id'],
        'brand'     => ['@type' => 'Brand', 'name' => (($LANG === 'en' ? (string)($p['brand_en'] ?? '') : (string)($p['brand_fa'] ?? '')) ?: 'Pistachio Store')],
        'offers'    => [
            '@type'         => 'Offer',
            'url'           => abs_url(product_url($LANG, (string)$p['slug'])),
            'priceCurrency' => $LANG === 'en' ? 'USD' : 'IRR',
            'price'         => $LANG === 'en' ? (string)$p['price_usd'] : (string)($p['price'] * 10), // ریال
            'availability'  => ((int)$p['stock'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'),
            'itemCondition' => 'https://schema.org/NewCondition',
        ],
    ];
    if ($rating > 0 && $reviews > 0) {
        $out['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => round($rating, 1), 'reviewCount' => $reviews];
    }
    return $out;
}

/** JSON-LD مقاله / BlogPosting JSON-LD */
function seo_article_ld(array $post): array
{
    global $LANG;
    return [
        '@context'      => 'https://schema.org',
        '@type'         => 'BlogPosting',
        'headline'      => $LANG === 'en' ? $post['title_en'] : $post['title_fa'],
        'description'   => excerpt($LANG === 'en' ? (string)$post['excerpt_en'] : (string)$post['excerpt_fa'], 300),
        'image'         => abs_url('images/' . $post['image']),
        'datePublished' => $post['published_at'],
        'dateModified'  => $post['updated_at'] ?: $post['published_at'],
        'inLanguage'    => $LANG === 'en' ? 'en' : 'fa-IR',
        'author'        => ['@type' => 'Person', 'name' => s('author_name', 'مدیر سایت')],
        'publisher'     => [
            '@type' => 'Organization',
            'name'  => s('site_title', 'فروشگاه پسته ایرانی'),
            'logo'  => ['@type' => 'ImageObject', 'url' => abs_url('images/single-pistachio.png')],
        ],
        'mainEntityOfPage' => abs_url(post_url($LANG, (string)$post['slug'])),
    ];
}
