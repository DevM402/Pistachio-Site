<?php
/**
 * datalayer.php — کوئری‌های داده صفحات (محصولات، مقالات، دسته‌ها، ...)
 * Data queries used by front pages. All queries are prepared statements.
 */

declare(strict_types=1);

require_once __DIR__ . '/cards.php';

// --------------------------- محصولات ---------------------------

const PRODUCT_FIELDS = '`id`, `slug`, `title_fa`, `title_en`, `short_fa`, `short_en`, `price`, `price_usd`,
    `image`, `category_id`, `brand_fa`, `brand_en`, `weight_g`, `is_new`, `is_sale`, `is_hot`,
    `stock`, `views`, `created_at`';

/** محصولات شگفت‌انگیز / special products */
function products_special(int $limit = 3): array
{
    return q_all('SELECT ' . PRODUCT_FIELDS . ' FROM `' . T('products') . '`
        WHERE `status` = 1 AND `is_special` = 1 ORDER BY `home_special_order` ASC LIMIT ' . (int)$limit);
}

/**
 * محصولات شگفت‌انگیز برای اسلایدر صفحه اصلی / special products for the home slider.
 * اول محصولات ویژه، سپس تکمیل با پرفروش‌ها و پر بازدیدها تا اسلایدر همیشه قابل اسکرول باشد.
 * Special products first, then filled with bestsellers / most viewed so the slider can scroll.
 */
function products_special_slider(int $limit = 8): array
{
    $rows = products_special($limit);
    if (count($rows) >= $limit) {
        return $rows;
    }
    $have = array_map('intval', array_column($rows, 'id'));
    $need = $limit - count($rows);
    $sql = 'SELECT ' . PRODUCT_FIELDS . ' FROM `' . T('products') . '` WHERE `status` = 1';
    $params = [];
    if ($have) {
        $sql .= ' AND `id` NOT IN (' . implode(',', array_fill(0, count($have), '?')) . ')';
        $params = $have;
    }
    $sql .= ' ORDER BY `is_bestseller` DESC, `views` DESC, `id` ASC LIMIT ' . (int)$need;
    return array_merge($rows, q_all($sql, $params));
}

/** پرفروش‌ها / best sellers */
function products_bestsellers(int $limit = 5): array
{
    return q_all('SELECT ' . PRODUCT_FIELDS . ' FROM `' . T('products') . '`
        WHERE `status` = 1 AND `is_bestseller` = 1 ORDER BY `home_best_order` ASC LIMIT ' . (int)$limit);
}

/** محصولات یک دسته / products of a category */
function products_by_category_slug(string $slug, int $limit = 5): array
{
    return q_all('SELECT ' . PRODUCT_FIELDS . ', (SELECT `slug` FROM `' . T('categories') . '` c WHERE c.`id` = p.`category_id`) AS `cat_slug`
        FROM `' . T('products') . '` p
        WHERE p.`status` = 1 AND p.`category_id` = (SELECT `id` FROM `' . T('categories') . '` WHERE `slug` = ? LIMIT 1)
        ORDER BY p.`home_cat_order` ASC LIMIT ' . (int)$limit, [$slug]);
}

/** جدیدترین‌ها / newest products */
function products_latest(int $limit = 5): array
{
    return q_all('SELECT ' . PRODUCT_FIELDS . ' FROM `' . T('products') . '`
        WHERE `status` = 1 ORDER BY `created_at` DESC, `id` DESC LIMIT ' . (int)$limit);
}

/** محصول با اسلاگ / product by slug */
function product_find(string $slug): ?array
{
    return q_one('SELECT * FROM `' . T('products') . '` WHERE `slug` = ? AND `status` = 1 LIMIT 1', [$slug]);
}

/** محصولات مرتبط / related products */
function product_related(int $categoryId, int $excludeId, int $limit = 4): array
{
    return q_all('SELECT ' . PRODUCT_FIELDS . ' FROM `' . T('products') . '`
        WHERE `status` = 1 AND `category_id` = ? AND `id` <> ? ORDER BY RAND() LIMIT ' . (int)$limit,
        [$categoryId, $excludeId]);
}

/** افزایش بازدید محصول / increment product views */
function product_track_view(int $id): void
{
    if (empty($_SESSION['viewed_products'])) {
        $_SESSION['viewed_products'] = [];
    }
    if (!in_array($id, $_SESSION['viewed_products'], true)) {
        $_SESSION['viewed_products'][] = $id;
        if (count($_SESSION['viewed_products']) > 200) {
            array_shift($_SESSION['viewed_products']);
        }
        q('UPDATE `' . T('products') . '` SET `views` = `views` + 1 WHERE `id` = ?', [$id]);
    }
}

/** لیست فروشگاه با فیلتر/مرتب‌سازی/صفحه‌بندی / shop listing with filters */
function shop_products(array $filters, int $page, int $perPage, string $lang): array
{
    $where = ['p.`status` = 1'];
    $params = [];
    if (!empty($filters['q'])) {
        $like = '%' . $filters['q'] . '%';
        $where[] = '(`title_fa` LIKE ? OR `title_en` LIKE ? OR `short_fa` LIKE ? OR `short_en` LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }
    if (!empty($filters['cats'])) {
        $slugs = array_slice(array_values($filters['cats']), 0, 10);
        $ph = implode(',', array_fill(0, count($slugs), '?'));
        $where[] = "`category_id` IN (SELECT `id` FROM `" . T('categories') . "` WHERE `slug` IN ($ph))";
        foreach ($slugs as $sl) {
            $params[] = (string)$sl;
        }
    }
    $sortMap = [
        'popular'   => '`views` DESC, `id` DESC',
        'newest'    => '`created_at` DESC, `id` DESC',
        'cheap'     => '`price` ASC',
        'expensive' => '`price` DESC',
        'default'   => '`shop_order` ASC, `id` ASC',
    ];
    $order = $sortMap[$filters['sort'] ?? 'default'] ?? $sortMap['default'];

    $whereSql = implode(' AND ', $where);
    $total = (int)q_val("SELECT COUNT(*) FROM `" . T('products') . "` p WHERE $whereSql", $params, 0);
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    $offset = ($page - 1) * $perPage;
    $rows = q_all("SELECT " . PRODUCT_FIELDS . " FROM `" . T('products') . "` p
                   WHERE $whereSql ORDER BY $order LIMIT $perPage OFFSET $offset", $params);
    return ['rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page];
}

// --------------------------- دسته‌ها ---------------------------

/** دسته‌های فروشگاه (سایدبار) / shop categories */
function categories_all(): array
{
    return q_all('SELECT `id`, `slug`, `name_fa`, `name_en`, `image` FROM `' . T('categories') . '`
        WHERE `status` = 1 ORDER BY `sort_order` ASC');
}

/** دسته‌های فوتر / footer categories */
function footer_categories(string $lang): array
{
    $rows = q_all('SELECT `slug`, `name_fa`, `name_en` FROM `' . T('categories') . '`
        WHERE `status` = 1 AND `footer_order` IS NOT NULL ORDER BY `footer_order` ASC LIMIT 4');
    foreach ($rows as &$r) {
        $r['name'] = $lang === 'en' ? $r['name_en'] : $r['name_fa'];
    }
    return $rows;
}

/** کارت‌های دسته صفحه اصلی / home category cards */
function home_cards(string $lang): array
{
    return q_all("SELECT `category_slug` AS `slug`, `title`, `image` FROM `" . T('home_cards') . "`
        WHERE `lang` = ? ORDER BY `position` ASC", [$lang]);
}

// --------------------------- مقالات ---------------------------

/** جدیدترین مقالات / latest posts */
function posts_latest(int $limit = 4): array
{
    return q_all('SELECT `id`, `slug`, `title_fa`, `title_en`, `excerpt_fa`, `excerpt_en`, `image`, `comment_count`, `published_at`
        FROM `' . T('posts') . '` WHERE `status` = 1 ORDER BY `published_at` DESC LIMIT ' . (int)$limit);
}

/** مقالات ویژه صفحه وبلاگ / featured posts */
function posts_featured(int $limit = 6): array
{
    return q_all('SELECT `id`, `slug`, `title_fa`, `title_en`, `image`, `comment_count`, `published_at`
        FROM `' . T('posts') . '` WHERE `status` = 1 AND `is_featured` = 1 ORDER BY `published_at` DESC LIMIT ' . (int)$limit);
}

/** پرطرفدارترین / most viewed */
function posts_popular(int $limit = 4): array
{
    return q_all('SELECT `id`, `slug`, `title_fa`, `title_en`, `image`, `comment_count`, `published_at`
        FROM `' . T('posts') . '` WHERE `status` = 1 ORDER BY `views` DESC LIMIT ' . (int)$limit);
}

/** لیست مقالات با صفحه‌بندی و فیلتر دسته / posts list with pagination */
function posts_list(int $page, int $perPage, ?string $catSlug): array
{
    $where = ['`status` = 1'];
    $params = [];
    if ($catSlug) {
        $where[] = '`cat_id` = (SELECT `id` FROM `' . T('post_categories') . '` WHERE `slug` = ? LIMIT 1)';
        $params[] = $catSlug;
    }
    $whereSql = implode(' AND ', $where);
    $total = (int)q_val("SELECT COUNT(*) FROM `" . T('posts') . "` WHERE $whereSql", $params, 0);
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    $offset = ($page - 1) * $perPage;
    $rows = q_all("SELECT `id`, `slug`, `title_fa`, `title_en`, `excerpt_fa`, `excerpt_en`, `image`, `comment_count`, `published_at`, `views`
        FROM `" . T('posts') . "` WHERE $whereSql ORDER BY `published_at` DESC LIMIT $perPage OFFSET $offset", $params);
    return ['rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page];
}

/** دسته‌های مقالات با تعداد / post categories with counts */
function post_categories_all(): array
{
    return q_all('SELECT c.`id`, c.`slug`, c.`name_fa`, `name_en`, c.`image`,
        (SELECT COUNT(*) FROM `' . T('posts') . '` p WHERE p.`cat_id` = c.`id` AND p.`status` = 1) AS `posts_count`
        FROM `' . T('post_categories') . '` c WHERE c.`status` = 1 ORDER BY c.`sort_order` ASC');
}

/** مقاله با اسلاگ / post by slug */
function post_find(string $slug): ?array
{
    return q_one('SELECT * FROM `' . T('posts') . '` WHERE `slug` = ? AND `status` = 1 LIMIT 1', [$slug]);
}

function post_track_view(int $id): void
{
    q('UPDATE `' . T('posts') . '` SET `views` = `views` + 1 WHERE `id` = ?', [$id]);
}

/** دیدگاه‌های تأییدشده مقاله / approved comments of a post */
function post_comments(int $postId): array
{
    return q_all('SELECT `name`, `body`, `created_at` FROM `' . T('post_comments') . '`
        WHERE `post_id` = ? AND `status` = 1 ORDER BY `created_at` ASC', [$postId]);
}

// --------------------------- نظرات محصول ---------------------------

function product_reviews(int $productId): array
{
    return q_all('SELECT `name`, `rating`, `body`, `created_at` FROM `' . T('product_reviews') . '`
        WHERE `product_id` = ? AND `status` = 1 ORDER BY `created_at` DESC', [$productId]);
}

function product_rating_avg(int $productId): float
{
    return (float)q_val('SELECT AVG(`rating`) FROM `' . T('product_reviews') . '` WHERE `product_id` = ? AND `status` = 1',
        [$productId], 0);
}

// --------------------------- درباره ما ---------------------------

function testimonials_all(): array
{
    return q_all('SELECT * FROM `' . T('testimonials') . '` WHERE `status` = 1 ORDER BY `sort_order` ASC');
}

/** آمار نوارهای درباره ما / about stats bars */
function about_stats(): array
{
    $raw = s('about_stats', '');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return [
            ['label_fa' => 'تازگی و سلامت محصول', 'label_en' => 'Fast order delivery', 'pct' => 85],
            ['label_fa' => 'رضایت مشتریان', 'label_en' => 'Customer satisfaction', 'pct' => 86],
            ['label_fa' => 'کیفیت ممتاز محصولات', 'label_en' => 'Fair price guarantee', 'pct' => 93],
        ];
    }
    return $data;
}

// --------------------------- قالب‌بندی صفحه‌بندی ---------------------------

/** خروجی صفحه‌بندی مطابق طرح / pagination markup matching the design */
function pagination_html(int $page, int $pages, string $urlFormat, string $lang, string $ariaPrev = 'next'): string
{
    if ($pages <= 1) {
        return '';
    }
    $chev = '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 6 L8 12 L14 18"/></svg>';
    $html = '<div class="shop-pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        $cls = $i === $page ? ' class="on"' : '';
        $html .= '<a' . $cls . ' href="' . e(sprintf($urlFormat, $i)) . '">' . ($lang === 'fa' ? fa_num($i) : $i) . '</a>';
    }
    if ($page < $pages) {
        $html .= '<a href="' . e(sprintf($urlFormat, $page + 1)) . '" aria-label="' . e($ariaPrev) . '">' . $chev . '</a>';
    }
    $html .= '</div>';
    return $html;
}
