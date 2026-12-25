<?php
/**
 * settings.php — تنظیمات سایت از دیتابیس با کش
 * Site settings from DB with per-request cache.
 */

declare(strict_types=1);

/** یک تنظیم / single setting */
function s(string $key, string $default = ''): string
{
    $all = settings_all();
    return isset($all[$key]) && $all[$key] !== '' ? (string)$all[$key] : $default;
}

/** همه تنظیمات (کش در هر درخواست) / all settings */
function settings_all(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $rows = q_all('SELECT `k`, `v` FROM `' . T('settings') . '`');
        $cache = array_column($rows, 'v', 'k');
    } catch (Throwable $e) {
        error_log('settings: ' . $e->getMessage());
        $cache = [];
    }
    return $cache;
}

/** ذخیره/به‌روزرسانی یک تنظیم / upsert setting */
function settings_set(string $key, string $value): void
{
    q('INSERT INTO `' . T('settings') . '` (`k`, `v`) VALUES (?, ?)
       ON DUPLICATE KEY UPDATE `v` = VALUES(`v`)', [$key, $value]);
}
