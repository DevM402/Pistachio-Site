<?php
/**
 * coupons.php — سیستم کد تخفیف (درصدی یا ارسال رایگان)
 * Discount coupons: percent off or free shipping.
 *
 * جریان:
 *   ۱) ادمین از پنل «کدهای تخفیف» کد با نام دلخواه می‌سازد (جدول coupons).
 *   ۲) مشتری در صفحه پرداخت کد را وارد می‌کند → coupon_session_set()
 *   ۳) محاسبه نهایی سبد با coupon_cart_calc() و ثبت روی سفارش (discount, coupon_code)
 */

declare(strict_types=1);

// ------------------- مهاجرت امن نصب‌های قبلی -------------------

/**
 * ساخت جدول coupons و ستون‌های سفارش در صورت نبود / safe migration for existing installs
 */
function coupons_migrate(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        q("CREATE TABLE IF NOT EXISTS `" . T('coupons') . "` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `code` VARCHAR(40) NOT NULL,
            `type` VARCHAR(20) NOT NULL DEFAULT 'percent',
            `value` INT UNSIGNED NOT NULL DEFAULT 0,
            `min_order` INT UNSIGNED NOT NULL DEFAULT 0,
            `max_uses` INT UNSIGNED NOT NULL DEFAULT 0,
            `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
            `expires_at` DATETIME NULL,
            `status` TINYINT NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_coupon_code` (`code`),
            KEY `k_coupon_status` (`status`, `expires_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $cols = q_all('SHOW COLUMNS FROM `' . T('orders') . '`');
        $names = array_column($cols, 'Field');
        if (!in_array('discount', $names, true)) {
            q('ALTER TABLE `' . T('orders') . '` ADD COLUMN `discount` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `shipping`');
        }
        if (!in_array('coupon_code', $names, true)) {
            q('ALTER TABLE `' . T('orders') . '` ADD COLUMN `coupon_code` VARCHAR(40) NULL AFTER `discount`');
        }
    } catch (Throwable $e) {
        error_log('coupons_migrate: ' . $e->getMessage());
    }
}

// ------------------- کمکی‌های سشن / session helpers -------------------

/** کد فعال در سشن جاری / current coupon code in session (empty = none) */
function coupon_session_get(): string
{
    return isset($_SESSION['coupon_code']) && is_string($_SESSION['coupon_code'])
        ? $_SESSION['coupon_code'] : '';
}

/** ثبت/حذف کد در سشن / store or clear coupon code (empty string = remove) */
function coupon_session_set(string $code): void
{
    if (trim($code) === '') {
        unset($_SESSION['coupon_code']);
    } else {
        $_SESSION['coupon_code'] = coupon_normalize($code);
    }
}

/** یکسان‌سازی کد: حذف فاصله + حروف بزرگ + تبدیل ارقام فارسی / normalize code */
function coupon_normalize(string $code): string
{
    $latin = latin_num($code);
    return mb_strtoupper(trim($latin));
}

// ------------------- یافتن و اعتبارسنجی / find & validate -------------------

/**
 * یافتن کد تخفیف معتبر و قابل استفاده / find a usable coupon row (or null)
 * فعال بودن، انقضا و سقف استفاده اینجا چک می‌شود؛ حداقل مبلغ سبد در coupon_apply_calc
 */
function coupon_find(string $code): ?array
{
    coupons_migrate();
    $code = coupon_normalize($code);
    if ($code === '' || mb_strlen($code) > 40 || !preg_match('/^[A-Z0-9_-]+$/', $code)) {
        return null;
    }
    try {
        $c = q_one('SELECT * FROM `' . T('coupons') . '` WHERE `code` = ? LIMIT 1', [$code]);
    } catch (Throwable $e) {
        error_log('coupon_find: ' . $e->getMessage());
        return null;
    }
    if (!$c || (int)$c['status'] !== 1) {
        return null;
    }
    $exp = (string)($c['expires_at'] ?? '');
    if ($exp !== '' && strtotime($exp) < time()) {
        return null;
    }
    if ((int)$c['max_uses'] > 0 && (int)$c['used_count'] >= (int)$c['max_uses']) {
        return null;
    }
    return $c;
}

/**
 * اعمال کد روی مبناها — بازگشت [ok, error, discount, shipping]
 * percent       → discount = floor(subtotal × value ÷ 100) (حداکثر به اندازه subtotal)
 * free_shipping → shipping = صفر
 */
function coupon_apply_calc(array $coupon, int $subtotal, int $shipping): array
{
    $minOrder = (int)$coupon['min_order'];
    if ($minOrder > 0 && $subtotal < $minOrder) {
        return [false, 'این کد تخفیف فقط برای سبدهای بالای ' . fa_price($minOrder) . ' تومان فعال است.', 0, $shipping];
    }
    if ((string)$coupon['type'] === 'free_shipping') {
        return [true, null, 0, 0];
    }
    $percent = min(90, max(1, (int)$coupon['value']));
    $discount = (int)floor(((float)$subtotal * $percent) / 100);
    $discount = max(0, min($discount, $subtotal));
    return [true, null, $discount, $shipping];
}

/**
 * محاسبه سبد جاری با کد سشن — بازگشت [coupon|null, discount, shipping, error|null]
 * اگر کد نامعتبر شده باشد خودکار از سشن پاک و بدون تخفیف ادامه می‌یابد
 */
function coupon_cart_calc(int $subtotal, int $shipping): array
{
    $code = coupon_session_get();
    if ($code === '') {
        return [null, 0, $shipping, null];
    }
    $c = coupon_find($code);
    if (!$c) {
        coupon_session_set('');
        return [null, 0, $shipping, 'کد تخفیف معتبر نیست، منقضی شده یا سقف استفاده آن پر شده است.'];
    }
    [$ok, $err, $discount, $ship2] = coupon_apply_calc($c, $subtotal, $shipping);
    if (!$ok) {
        coupon_session_set('');
        return [null, 0, $shipping, $err];
    }
    return [$c, $discount, $ship2, null];
}

/** معادل دلاری تخفیف برای نمایش نسخه انگلیسی — بازگشت [discountUsd, shippingUsd] */
function coupon_usd_calc(?array $coupon, int $usdSubtotal, int $usdShipping): array
{
    if (!$coupon) {
        return [0, $usdShipping];
    }
    if ((string)$coupon['type'] === 'free_shipping') {
        return [0, 0];
    }
    $percent = min(90, max(1, (int)$coupon['value']));
    $discount = (int)floor(((float)$usdSubtotal * $percent) / 100);
    return [max(0, min($discount, $usdSubtotal)), $usdShipping];
}

/** برچسب نوع کد تخفیف / coupon type label */
function coupon_type_label(string $type, int $value = 0): string
{
    if ($type === 'free_shipping') {
        return 'ارسال رایگان';
    }
    return fa_num($value) . '٪ تخفیف';
}
