<?php
/**
 * helpers.php — توابع کمکی عمومی (اعداد فارسی، تاریخ شمسی، اسلاگ، ...)
 * General helpers: Persian digits, Jalali dates, slugify, price formatting.
 */

declare(strict_types=1);

/** کلاس active منو بر اساس صفحه جاری / nav active class */
function nav_active(string $key): string
{
    global $NAV;
    return (($NAV ?? '') === $key) ? ' class="active"' : '';
}

/** تبدیل ارقام لاتین به فارسی / Latin digits → Persian digits */
function fa_num(int|string $value): string
{
    return strtr((string)$value, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ]);
}

/** جداکننده هزارگان فارسی (٬) / Persian thousands separator */
function fa_price(int|float $amount): string
{
    return str_replace(',', '٬', number_format((float)$amount, 0, '.', ','));
}

/** قیمت نمایشی بر اساس زبان / Display price per language */
function price_label(int|float $amount, string $lang): string
{
    if ($lang === 'en') {
        return number_format((float)$amount, 0);
    }
    return fa_num(fa_price($amount));
}

/** کاراکترهای فارسی به لاتین (برای اعتبارسنجی شماره تماس) / Persian → Latin digits */
function latin_num(string $value): string
{
    return strtr($value, [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
}

/**
 * تبدیل میلادی به شمسی (الگوریتم جلالی) / Gregorian → Jalali
 */
function gregorian_to_jalali(int $gy, int $gm, int $gd): array
{
    $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $jy = ($gy <= 1600) ? 0 : 979;
    $gy -= ($gy <= 1600) ? 621 : 1600;
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100)
        + intdiv($gy2 + 399, 400) - 80 + $gd + $g_d_m[$gm - 1];
    $jy += 33 * intdiv($days, 12053);
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }
    $jm = ($days < 186) ? 1 + intdiv($days, 31) : 7 + intdiv($days - 186, 30);
    $jd = 1 + (($days < 186) ? ($days % 31) : (($days - 186) % 30));
    return [$jy, $jm, $jd];
}

/** تاریخ شمسی با قالب «۱۴۰۴/۰۳/۱۵» */
function jalali_date_slash(string $ymd): string
{
    [$y, $m, $d] = array_map('intval', explode('-', $ymd));
    [$jy, $jm, $jd] = gregorian_to_jalali($y, $m, $d);
    return fa_num(sprintf('%04d/%02d/%02d', $jy, $jm, $jd));
}

/** تاریخ شمسی با قالب «آذر ۱۵، ۱۴۰۴» */
function jalali_date_long(string $ymd): string
{
    $months = ['', 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    [$y, $m, $d] = array_map('intval', explode('-', $ymd));
    [$jy, $jm, $jd] = gregorian_to_jalali($y, $m, $d);
    return $months[$jm] . ' ' . fa_num($jd) . '، ' . fa_num($jy);
}

/** تاریخ انگلیسی «Dec 15, 2025» */
function en_date_long(string $ymd): string
{
    $ts = strtotime($ymd);
    return $ts ? date('M j, Y', $ts) : $ymd;
}

/** تاریخ نمایشی بر اساس زبان / Localized date */
function display_date(string $ymd, string $lang, string $style = 'slash'): string
{
    if ($lang === 'en') {
        return en_date_long($ymd);
    }
    return $style === 'long' ? jalali_date_long($ymd) : jalali_date_slash($ymd);
}

/** ساخت اسلاگ امن / URL-safe slug */
function slugify(string $text): string
{
    $text = trim(mb_strtolower($text));
    // حذف نقاط اضافه و نگه‌داشتن حروف فارسی/لاتین، اعداد و خط تیره
    $text = preg_replace('/[^\p{L}\p{Nd}\-]+/u', '-', $text);
    $text = preg_replace('/-{2,}/u', '-', trim($text, '-'));
    return $text !== '' ? $text : 'n-a';
}

/** متذکر امن برای URL param / safe int from request */
function req_int(array $src, string $key, int $default = 0): int
{
    $v = $src[$key] ?? null;
    return is_numeric($v) ? (int)$v : $default;
}

/** متن امن از درخواست / trimmed string from request */
function req_str(array $src, string $key, int $maxLen = 500): string
{
    $v = isset($src[$key]) && is_string($src[$key]) ? trim($src[$key]) : '';
    return mb_substr($v, 0, $maxLen);
}

/** برش متن با حفظ کلمات کامل / truncate on word boundary */
function excerpt(string $text, int $len = 160): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    if (mb_strlen($text) <= $len) {
        return $text;
    }
    $cut = mb_substr($text, 0, $len);
    $pos = mb_strrpos($cut, ' ');
    return ($pos !== false ? mb_substr($cut, 0, $pos) : $cut) . '…';
}

/** قالب «X دیدگاه» فارسی / Persian comment label */
function fa_comments_label(int $count): string
{
    if ($count === 0) {
        return 'بدون دیدگاه';
    }
    return fa_num($count) . ' دیدگاه';
}

function en_comments_label(int $count): string
{
    return $count === 0 ? 'No comments' : $count . ' comments';
}

function comments_label(int $count, string $lang): string
{
    return $lang === 'en' ? en_comments_label($count) : fa_comments_label($count);
}

/** آدرس صفحه فیلترشده فروشگاه / shop url with params */
function shop_url(string $lang, array $params = []): string
{
    $base = $lang === 'en' ? 'shop-en.php' : 'shop.php';
    $params = array_filter($params, static fn($v) => $v !== null && $v !== '' && $v !== []);
    return $base . ($params ? '?' . http_build_query($params) : '');
}

/** آدرس محصول / product url */
function product_url(string $lang, string $slug): string
{
    return ($lang === 'en' ? 'product-en.php?p=' : 'product.php?p=') . rawurlencode($slug);
}

/** آدرس مقاله / post url */
function post_url(string $lang, string $slug): string
{
    return ($lang === 'en' ? 'post-en.php?p=' : 'post.php?p=') . rawurlencode($slug);
}

/** برچسب موجودی / stock label */
function stock_label(bool $inStock, string $lang): string
{
    if ($lang === 'en') {
        return $inStock ? 'In Stock' : 'Out of Stock';
    }
    return $inStock ? 'موجود' : 'ناموجود';
}
