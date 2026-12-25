<?php
/**
 * install/index.php — Setup Wizard نصب فروشگاه پسته ایرانی
 * Setup Wizard: requirements → database (+ schema + seed) → admin account → settings → finish.
 *
 * امنیت ویزارد:
 *  - پس از نصب با install.lock قفل می‌شود و دیگر اجرا نمی‌شود
 *  - توکن CSRF جدا در سشن ویزارد
 *  - همه ورودی‌ها اعتبارسنجی و با Prepared Statements ذخیره می‌شوند
 *  - APP_KEY تصادفی (64 hex) هنگام نوشتن config.php تولید می‌شود
 *  - گذرواژه ادمین با password_hash (Argon2id/bcrypt)
 */
declare(strict_types=1);

session_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Tehran');

$BASE = dirname(__DIR__);
$LOCK_FILE = $BASE . '/storage/install.lock';
$CONFIG_FILE = $BASE . '/config.php';

// ---------- قفل نصب / installation lock ----------
if (is_file($LOCK_FILE)) {
    if (is_file($CONFIG_FILE)) {
        http_response_code(403);
        die('<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="UTF-8"><title>نصب قفل شده</title></head><body style="font-family:Vazirmatn,Tahoma;text-align:center;padding:60px"><h1>نصب قبلاً انجام شده است</h1><p>برای امنیت، ویزارد نصب قفل شده است. فایل <code>storage/install.lock</code> و پوشه <code>install/</code> را پس از اطمینان از عملکرد سایت حذف کنید.</p><a href="../index.php">رفتن به سایت</a></body></html>');
    }
    // حالت ترمیم: قفل وجود دارد ولی config.php از بین رفته است (مثلاً بازگذاری مجدد فایل‌ها)
    // در این حالت اجازه می‌دهیم نصب از نو اجرا شود تا سایت بن‌بست نبیند / repair mode
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['repair'])) {
        if (!empty($_SESSION['wiz_csrf']) && hash_equals((string)$_SESSION['wiz_csrf'], (string)($_POST['_token'] ?? ''))) {
            @unlink($LOCK_FILE);
            unset($_SESSION['wiz_max_done'], $_SESSION['wiz_data']);
            header('Location: index.php');
            exit;
        }
    }
    if (empty($_SESSION['wiz_csrf'])) {
        $_SESSION['wiz_csrf'] = bin2hex(random_bytes(32));
    }
    $repairToken = htmlspecialchars($_SESSION['wiz_csrf'], ENT_QUOTES, 'UTF-8');
    die('<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="UTF-8"><title>ترمیم نصب</title></head><body style="font-family:Vazirmatn,Tahoma;text-align:center;padding:60px;line-height:2"><h1>نصب نیمه‌تمام تشخیص داده شد</h1><p>فایل قفل نصب (<code>storage/install.lock</code>) موجود است اما فایل پیکربندی (<code>config.php</code>) یافت نشد.<br>احتمالاً فایل‌های سایت را دوباره بازگذاری کرده‌اید. برای بازسازی کامل نصب، دکمه زیر را بزنید.</p><form method="post" style="margin-top:24px"><input type="hidden" name="_token" value="' . $repairToken . '"><button style="padding:12px 28px;background:#0d6b2f;color:#fff;border:0;border-radius:10px;cursor:pointer;font-family:inherit;font-size:15px">حذف قفل و شروع مجدد نصب</button></form><p style="margin-top:24px;font-size:13px;color:#888">نکته: داده‌های دیتابیس قبلی حذف نمی‌شود؛ نصب مجدد فقط جدول‌های محتوا را با داده‌های نمونه بازسازی می‌کند.</p></body></html>');
}

$step = isset($_GET['step']) && preg_match('/^[1-5]$/', (string)$_GET['step']) ? (int)$_GET['step'] : 1;
$maxDone = (int)($_SESSION['wiz_max_done'] ?? 1);
if ($step > $maxDone) {
    $step = $maxDone;
}

$errors = [];
$data = $_SESSION['wiz_data'] ?? [
    'db_host' => '127.0.0.1', 'db_port' => '3306', 'db_name' => 'pistachio_store',
    'db_user' => '', 'db_pass' => '', 'db_prefix' => 'ps_',
    'admin_name' => '', 'admin_username' => '', 'admin_email' => '',
    'site_title' => 'فروشگاه پسته ایرانی', 'site_url' => '',
];

// توکن CSRF ویزارد
if (empty($_SESSION['wiz_csrf'])) {
    $_SESSION['wiz_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['wiz_csrf'];

// ---------- بررسی پیش‌نیازها / requirements ----------
function wiz_requirements(): array
{
    $checks = [];
    $checks[] = ['PHP >= 8.0', version_compare(PHP_VERSION, '8.0.0', '>='), PHP_VERSION];
    $checks[] = ['افزونه PDO', extension_loaded('pdo'), ''];
    $checks[] = ['افزونه pdo_mysql', extension_loaded('pdo_mysql'), ''];
    $checks[] = ['افزونه mbstring', extension_loaded('mbstring'), ''];
    $checks[] = ['افزونه openssl', extension_loaded('openssl'), ''];
    $checks[] = ['افزونه json', extension_loaded('json'), ''];
    $checks[] = ['افزونه GD (اختیاری، برای پردازش تصویر)', extension_loaded('gd') ? true : false, ''];
    $checks[] = ['قابل نوشتن بودن پوشه storage', is_writable(dirname(__DIR__) . '/storage'), ''];
    $checks[] = ['قابل نوشتن بودن پوشه uploads', is_writable(dirname(__DIR__) . '/uploads'), ''];
    return $checks;
}
$reqs = wiz_requirements();
$reqsOk = true;
foreach ($reqs as [$lbl, $ok, $extra]) {
    if (!$ok && strpos($lbl, 'اختیاری') === false) {
        $reqsOk = false;
    }
}
// عبور از مرحله ۱ (پیش‌نیازها) اجازه ورود به مرحله ۲ را می‌دهد
if ($step === 1 && $reqsOk) {
    $_SESSION['wiz_max_done'] = max($maxDone, 2);
    $maxDone = max($maxDone, 2);
}

// ---------- پردازش هر مرحله / step handling ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // اعتبارسنجی CSRF
    if (!isset($_POST['_token']) || !hash_equals($csrf, (string)$_POST['_token'])) {
        $errors[] = 'توکن امنیتی نامعتبر است؛ صفحه را دوباره بارگذاری کنید.';
    } elseif ($step === 2) {
        $dbHost = trim((string)($_POST['db_host'] ?? '127.0.0.1'));
        $dbPort = (string)($_POST['db_port'] ?? '3306');
        $dbName = trim((string)($_POST['db_name'] ?? ''));
        $dbUser = trim((string)($_POST['db_user'] ?? ''));
        $dbPass = (string)($_POST['db_pass'] ?? '');
        $dbPrefix = trim((string)($_POST['db_prefix'] ?? 'ps_'));

        if (!preg_match('/^[a-zA-Z0-9_\-\.]{1,120}$/', $dbHost)) $errors[] = 'میزبان دیتابیس نامعتبر است.';
        if (!ctype_digit($dbPort) || (int)$dbPort < 1 || (int)$dbPort > 65535) $errors[] = 'پورت دیتابیس نامعتبر است.';
        if (!preg_match('/^[a-zA-Z0-9_\-]{1,64}$/', $dbName)) $errors[] = 'نام دیتابیس فقط می‌تواند شامل حروف، عدد و زیرخط باشد.';
        if (!preg_match('/^[a-zA-Z0-9_]{1,20}_$/', $dbPrefix)) $errors[] = 'پیشوند جدول‌ها باید با زیرخط تمام شود (مثال: ps_).';

        if (!$errors) {
            try {
                $pdo = new PDO("mysql:host=$dbHost;port=" . (int)$dbPort . ";charset=utf8mb4", $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                // ساخت دیتابیس در صورت نبود
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . str_replace('`', '', $dbName) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `" . str_replace('`', '', $dbName) . "`");

                // اجرای اسکیمای جدول‌ها
                $schema = file_get_contents(__DIR__ . '/schema.sql');
                $schema = str_replace('{{prefix}}', $dbPrefix, $schema);
                foreach (array_filter(array_map('trim', explode(';', $schema))) as $stmt) {
                    if ($stmt !== '') {
                        $pdo->exec($stmt);
                    }
                }

                // داده‌های اولیه (seed)
                $seed = require __DIR__ . '/seed.php';
                wiz_seed($pdo, $dbPrefix, $seed);

                $_SESSION['wiz_data'] = array_merge($_SESSION['wiz_data'] ?? [], [
                    'db_host' => $dbHost, 'db_port' => $dbPort, 'db_name' => $dbName,
                    'db_user' => $dbUser, 'db_pass' => $dbPass, 'db_prefix' => $dbPrefix,
                ]);
                $_SESSION['wiz_max_done'] = max($maxDone, 3);
                header('Location: ?step=3');
                exit;
            } catch (PDOException $ex) {
                $errors[] = 'اتصال به دیتابیس ناموفق بود: ' . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8');
            } catch (Throwable $ex) {
                $errors[] = 'خطا در اجرای نصب: ' . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8');
            }
        }
        $data = array_merge($data, $_POST);
    } elseif ($step === 3) {
        $data['admin_name'] = trim((string)($_POST['admin_name'] ?? ''));
        $data['admin_username'] = trim((string)($_POST['admin_username'] ?? ''));
        $data['admin_email'] = trim(mb_strtolower((string)($_POST['admin_email'] ?? '')));
        $pass = (string)($_POST['admin_pass'] ?? '');
        $pass2 = (string)($_POST['admin_pass2'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_.]{3,50}$/', $data['admin_username'])) $errors[] = 'نام کاربری مدیر باید ۳ تا ۵۰ کاراکتر و شامل حروف/عدد/نقطه/زیرخط باشد.';
        if (!filter_var($data['admin_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'ایمیل مدیر معتبر نیست.';
        if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) $errors[] = 'گذرواژه باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.';
        if ($pass !== $pass2) $errors[] = 'تکرار گذرواژه مطابقت ندارد.';

        if (!$errors) {
            $data['admin_pass'] = $pass;
            $_SESSION['wiz_data'] = array_merge($_SESSION['wiz_data'] ?? [], [
                'admin_name' => $data['admin_name'], 'admin_username' => $data['admin_username'],
                'admin_email' => $data['admin_email'], 'admin_pass' => $pass,
            ]);
            $_SESSION['wiz_max_done'] = max($maxDone, 4);
            header('Location: ?step=4');
            exit;
        }
    } elseif ($step === 4) {
        $data['site_title'] = trim((string)($_POST['site_title'] ?? 'فروشگاه پسته ایرانی'));
        $data['site_url'] = trim((string)($_POST['site_url'] ?? ''));
        if ($data['site_url'] !== '' && !filter_var($data['site_url'], FILTER_VALIDATE_URL)) $errors[] = 'آدرس سایت معتبر نیست (مثال: https://example.com).';
        if (mb_strlen($data['site_title']) < 2) $errors[] = 'عنوان سایت الزامی است.';

        if (!$errors) {
            $_SESSION['wiz_data'] = array_merge($_SESSION['wiz_data'] ?? [], [
                'site_title' => $data['site_title'], 'site_url' => $data['site_url'],
            ]);
            // ---------- نصب نهایی: config + ادمین + تنظیمات + قفل ----------
            try {
                wiz_finalize($BASE, $_SESSION['wiz_data']);
                $_SESSION['wiz_max_done'] = 5;
                header('Location: ?step=5');
                exit;
            } catch (Throwable $ex) {
                $errors[] = 'خطا در نوشتن فایل‌های نصب: ' . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8');
            }
        }
    }
}

/** درج داده‌های اولیه / seed data (idempotent: جداول محتوا پیش از درج خالی می‌شوند) */
function wiz_seed(PDO $pdo, string $prefix, array $seed): void
{
    $t = fn(string $x): string => $prefix . $x;

    // پاک‌سازی جداول داده اولیه برای اجرای مجدد نصب / wipe content tables for idempotent re-install
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['settings', 'categories', 'products', 'product_reviews', 'post_categories', 'posts',
              'testimonials', 'home_cards'] as $tbl) {
        $pdo->exec("TRUNCATE TABLE `{$t($tbl)}`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    // تنظیمات
    $st = $pdo->prepare("INSERT INTO `{$t('settings')}` (`k`, `v`) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE `v` = VALUES(`v`)");
    foreach ($seed['settings'] as $k => $v) {
        $st->execute([$k, (string)$v]);
    }

    // دسته‌بندی محصولات
    $st = $pdo->prepare("INSERT INTO `{$t('categories')}` (`slug`, `name_fa`, `name_en`, `image`, `sort_order`, `footer_order`, `status`)
        VALUES (?, ?, ?, ?, ?, ?, 1)");
    $catIds = [];
    foreach ($seed['categories'] as $c) {
        $st->execute([$c['slug'], $c['name_fa'], $c['name_en'], $c['image'], $c['sort_order'], $c['footer_order']]);
        $catIds[$c['slug']] = (int)$pdo->lastInsertId();
    }

    // محصولات
    $st = $pdo->prepare("INSERT INTO `{$t('products')}`
        (`slug`, `title_fa`, `title_en`, `short_fa`, `short_en`, `desc_fa`, `desc_en`,
         `price`, `price_usd`, `image`, `gallery`, `category_id`, `brand_fa`, `brand_en`,
         `variety_fa`, `variety_en`, `weight_g`, `attrs_fa`, `attrs_en`, `specs_fa`, `specs_en`,
         `is_new`, `is_sale`, `is_hot`, `is_special`, `is_bestseller`,
         `home_special_order`, `home_best_order`, `home_bulk_order`, `home_gaz_order`, `home_cat_order`,
         `shop_order`, `stock`, `views`, `status`, `created_at`, `updated_at`)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)");
    $productIds = [];
    $created = time();
    foreach ($seed['products'] as $i => $p) {
        $f = $p['flags'];
        $o = $p['orders'];
        // ترتیب زمانی: محصولات جدیدترین‌ها اول
        $ts = date('Y-m-d H:i:s', $created - (int)($o['latest_rank'] ?? 99) * 3600 - $i * 60);
        $st->execute([
            $p['slug'], $p['title_fa'], $p['title_en'], $p['short_fa'], $p['short_en'],
            $p['desc_fa'], $p['desc_en'], $p['price'], $p['price_usd'], $p['image'],
            json_encode($p['gallery'], JSON_UNESCAPED_UNICODE),
            $catIds[$p['cat']] ?? null,
            $p['brand_fa'], $p['brand_en'], $p['variety_fa'], $p['variety_en'], $p['weight_g'],
            json_encode($p['attrs_fa'], JSON_UNESCAPED_UNICODE), json_encode($p['attrs_en'], JSON_UNESCAPED_UNICODE),
            json_encode($p['specs_fa'], JSON_UNESCAPED_UNICODE), json_encode($p['specs_en'], JSON_UNESCAPED_UNICODE),
            (int)($f['is_new'] ?? 0), (int)($f['is_sale'] ?? 0), (int)($f['is_hot'] ?? 0),
            isset($o['home_special_order']) ? 1 : 0,
            isset($o['home_best_order']) ? 1 : 0,
            $o['home_special_order'] ?? null, $o['home_best_order'] ?? null,
            $o['home_bulk_order'] ?? null, $o['home_gaz_order'] ?? null,
            $o['home_bulk_order'] ?? $o['home_gaz_order'] ?? null, // home_cat_order برای بخش‌های دسته‌ای
            $p['shop_order'], $p['stock'], $p['views'], $ts, $ts,
        ]);
        $productIds[$p['title_fa']] = (int)$pdo->lastInsertId();
    }

    // یک نظر نمونه تأییدشده برای محصول دوم (مطابق «یک دیدگاه» طراحی)
    if (!empty($seed['sample_review'])) {
        $rv = $seed['sample_review'];
        $pid = $productIds[$rv['product_title']] ?? null;
        if ($pid) {
            $stR = $pdo->prepare("INSERT INTO `{$t('product_reviews')}` (`product_id`, `name`, `rating`, `body`, `status`, `created_at`)
                VALUES (?, ?, ?, ?, 1, ?)");
            $stR->execute([$pid, $rv['name'], $rv['rating'], $rv['body'], date('Y-m-d H:i:s')]);
        }
    }

    // دسته‌های مقاله
    $st = $pdo->prepare("INSERT INTO `{$t('post_categories')}` (`slug`, `name_fa`, `name_en`, `image`, `sort_order`, `status`)
        VALUES (?, ?, ?, ?, ?, 1)");
    $postCatIds = [];
    foreach ($seed['post_categories'] as $c) {
        $st->execute([$c['slug'], $c['name_fa'], $c['name_en'], $c['image'], $c['sort_order']]);
        $postCatIds[$c['slug']] = (int)$pdo->lastInsertId();
    }

    // مقالات
    $st = $pdo->prepare("INSERT INTO `{$t('posts')}`
        (`slug`, `cat_id`, `title_fa`, `title_en`, `excerpt_fa`, `excerpt_en`, `body_fa`, `body_en`,
         `image`, `comment_count`, `views`, `is_featured`, `status`, `published_at`, `created_at`, `updated_at`)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)");
    foreach ($seed['posts'] as $i => $p) {
        $st->execute([
            $p['slug'], $postCatIds[$p['cat']] ?? null, $p['title_fa'], $p['title_en'],
            $p['excerpt_fa'], $p['excerpt_en'], $p['body_fa'], $p['body_en'], $p['image'],
            $p['comments'], $p['views'],
            $p['featured'] ? 1 : 0,
            $p['date'], $p['date'] . ' 10:00:00', $p['date'] . ' 10:00:00',
        ]);
    }

    // نظرات مشتریان
    $st = $pdo->prepare("INSERT INTO `{$t('testimonials')}`
        (`name_fa`, `name_en`, `role_fa`, `role_en`, `avatar`, `stars`, `body_fa`, `body_en`, `sort_order`, `status`)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    foreach ($seed['testimonials'] as $i => $tst) {
        $st->execute([$tst['name_fa'], $tst['name_en'], $tst['role_fa'], $tst['role_en'],
            $tst['avatar'], $tst['stars'], $tst['body_fa'], $tst['body_en'], $i + 1]);
    }

    // کارت‌های دسته صفحه اصلی
    $st = $pdo->prepare("INSERT INTO `{$t('home_cards')}` (`lang`, `position`, `title`, `image`, `category_slug`)
        VALUES (?, ?, ?, ?, ?)");
    foreach (['fa', 'en'] as $lang) {
        foreach ($seed['home_cards'][$lang] as $i => $hc) {
            $st->execute([$lang, $i + 1, $hc['title'], $hc['image'], $hc['category_slug']]);
        }
    }
}

/** نصب نهایی / finalize: config.php + admin + settings + lock */
function wiz_finalize(string $BASE, array $d): void
{
    $key = bin2hex(random_bytes(32));
    $config = "<?php\n"
        . "/**\n"
        . " * config.php — پیکربندی فروشگاه (تولیدشده توسط Setup Wizard در " . date('Y-m-d H:i:s') . ")\n"
        . " * THIS FILE CONTAINS SECRETS — DO NOT COMMIT TO VCS\n"
        . " */\n\n"
        . "return [\n"
        . "    'db' => [\n"
        . "        'host'    => '" . addslashes($d['db_host']) . "',\n"
        . "        'port'    => " . (int)$d['db_port'] . ",\n"
        . "        'name'    => '" . addslashes($d['db_name']) . "',\n"
        . "        'user'    => '" . addslashes($d['db_user']) . "',\n"
        . "        'pass'    => '" . addslashes($d['db_pass']) . "',\n"
        . "        'prefix'  => '" . addslashes($d['db_prefix']) . "',\n"
        . "        'charset' => 'utf8mb4',\n"
        . "    ],\n"
        . "    'app' => [\n"
        . "        'key'      => '$key',\n"
        . "        'env'      => 'production',\n"
        . "        'timezone' => 'Asia/Tehran',\n"
        . "    ],\n"
        . "];\n";
    if (@file_put_contents($CONFIG_FILE2 = $BASE . '/config.php', $config) === false) {
        throw new RuntimeException('نوشتن config.php ممکن نشد؛ دسترسی پوشه را 0755/0644 کنید.');
    }
    @chmod($BASE . '/config.php', 0640);

    // اتصال و ساخت ادمین + تنظیمات
    $pdo = new PDO("mysql:host={$d['db_host']};port=" . (int)$d['db_port'] . ";dbname={$d['db_name']};charset=utf8mb4",
        $d['db_user'], $d['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $t = fn(string $x): string => $d['db_prefix'] . $x;

    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    $st = $pdo->prepare("INSERT INTO `{$t('admins')}` (`username`, `email`, `name`, `password_hash`, `created_at`)
        VALUES (?, ?, ?, ?, ?)");
    $st->execute([$d['admin_username'], $d['admin_email'], $d['admin_name'] ?: $d['admin_username'],
        password_hash($d['admin_pass'], $algo), date('Y-m-d H:i:s')]);

    $st = $pdo->prepare("INSERT INTO `{$t('settings')}` (`k`, `v`) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE `v` = VALUES(`v`)");
    $st->execute(['site_title', $d['site_title']]);
    $st->execute(['site_url', $d['site_url']]);

    // قفل نصب
    @mkdir($BASE . '/storage', 0755, true);
    @file_put_contents($BASE . '/storage/install.lock', 'installed at ' . date('c') . "\n");
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>نصب فروشگاه پسته ایرانی — ویزارد نصب</title>
<meta name="robots" content="noindex, nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css?v=12">
<link rel="stylesheet" href="../css/extra.css?v=12">
<style>
  .wiz-steps { display: flex; gap: 6px; margin-bottom: 26px; flex-wrap: wrap; }
  .wiz-steps span { padding: 8px 16px; border-radius: 999px; font-size: 13px; background: var(--card); border: 1px solid var(--line); color: var(--text-soft); }
  .wiz-steps span.on { background: var(--lime); color: #fff; border-color: var(--lime); }
  .wiz-steps span.done { background: var(--green-soft); color: var(--dark-green); }
  .req-table { width: 100%; border-collapse: collapse; font-size: 14px; }
  .req-table td { padding: 10px 12px; border-bottom: 1px solid var(--line); color: var(--text); }
  .req-table .ok { color: var(--dark-green); font-weight: 700; }
  .req-table .no { color: var(--red); font-weight: 700; }
</style>
</head>
<body>
<div class="container">
  <div class="auth-wrap">
    <div class="auth-col" style="width:100%">
      <div class="auth-head">ویزارد نصب فروشگاه پسته ایرانی</div>
      <div class="auth-card" style="padding:24px">

        <div class="wiz-steps">
          <span class="<?php echo $step === 1 ? 'on' : 'done'; ?>">۱. پیش‌نیازها</span>
          <span class="<?php echo $step === 2 ? 'on' : ($step > 2 ? 'done' : ''); ?>">۲. دیتابیس</span>
          <span class="<?php echo $step === 3 ? 'on' : ($step > 3 ? 'done' : ''); ?>">۳. حساب مدیر</span>
          <span class="<?php echo $step === 4 ? 'on' : ($step > 4 ? 'done' : ''); ?>">۴. تنظیمات سایت</span>
          <span class="<?php echo $step === 5 ? 'on' : ''; ?>">۵. پایان</span>
        </div>

        <?php foreach ($errors as $er): ?><p class="form-note err"><?php echo $er; ?></p><?php endforeach; ?>

        <?php if ($step === 1): ?>
        <h3 style="margin-bottom:14px">بررسی پیش‌نیازهای سرور</h3>
        <table class="req-table">
          <?php foreach ($reqs as [$lbl, $ok, $extra]): ?>
          <tr><td><?php echo htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8'); ?></td>
              <td class="<?php echo $ok ? 'ok' : 'no'; ?>"><?php echo $ok ? '✔ دارد' : '✕ ندارد'; ?></td></tr>
          <?php endforeach; ?>
        </table>
        <?php if ($reqsOk): ?>
        <div class="f-end" style="margin-top:18px"><a class="btn btn-dark" href="?step=2">ادامه به مرحله دیتابیس</a></div>
        <?php else: ?>
        <p class="form-note err">پیش‌نیازهای ضروری کامل نیست؛ موارد بالا را رفع کنید و صفحه را دوباره بارگذاری کنید.</p>
        <?php endif; ?>

        <?php elseif ($step === 2): ?>
        <h3 style="margin-bottom:14px">اطلاعات اتصال به MySQL/MariaDB</h3>
        <p class="a-help" style="margin-bottom:16px">دیتابیس در صورت نبود به‌صورت خودکار ساخته می‌شود و جدول‌ها + داده‌های نمونه (مطابق طراحی سایت) درج می‌گردند.</p>
        <form method="post" action="?step=2">
          <input type="hidden" name="_token" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
          <div class="f-field"><label class="f-label">میزبان دیتابیس <span class="req">*</span></label>
            <input class="f-input" type="text" name="db_host" value="<?php echo htmlspecialchars($data['db_host'] ?? '127.0.0.1', ENT_QUOTES, 'UTF-8'); ?>" required></div>
          <div class="f-field"><label class="f-label">پورت <span class="req">*</span></label>
            <input class="f-input" type="text" name="db_port" value="<?php echo htmlspecialchars($data['db_port'] ?? '3306', ENT_QUOTES, 'UTF-8'); ?>" required></div>
          <div class="f-field"><label class="f-label">نام دیتابیس <span class="req">*</span></label>
            <input class="f-input" type="text" name="db_name" value="<?php echo htmlspecialchars($data['db_name'] ?? 'pistachio_store', ENT_QUOTES, 'UTF-8'); ?>" required></div>
          <div class="f-field"><label class="f-label">نام کاربری MySQL <span class="req">*</span></label>
            <input class="f-input" type="text" name="db_user" value="<?php echo htmlspecialchars($data['db_user'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required autocomplete="off"></div>
          <div class="f-field"><label class="f-label">گذرواژه MySQL</label>
            <input class="f-input" type="password" name="db_pass" value="" autocomplete="new-password"></div>
          <div class="f-field"><label class="f-label">پیشوند جدول‌ها <span class="req">*</span></label>
            <input class="f-input" type="text" name="db_prefix" value="<?php echo htmlspecialchars($data['db_prefix'] ?? 'ps_', ENT_QUOTES, 'UTF-8'); ?>" required></div>
          <div class="f-end"><button class="btn btn-dark" type="submit">آزمایش اتصال و ایجاد جدول‌ها</button></div>
        </form>

        <?php elseif ($step === 3): ?>
        <h3 style="margin-bottom:14px">ساخت حساب مدیر</h3>
        <p class="a-help" style="margin-bottom:16px">این حساب برای ورود به پنل مدیریت (<code>/admin</code>) استفاده می‌شود. گذرواژه قوی انتخاب کنید.</p>
        <form method="post" action="?step=3">
          <input type="hidden" name="_token" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
          <div class="f-field"><label class="f-label">نام و نام خانوادگی</label>
            <input class="f-input" type="text" name="admin_name" value="<?php echo htmlspecialchars($data['admin_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" maxlength="100"></div>
          <div class="f-field"><label class="f-label">نام کاربری مدیر <span class="req">*</span></label>
            <input class="f-input" type="text" name="admin_username" value="<?php echo htmlspecialchars($data['admin_username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required></div>
          <div class="f-field"><label class="f-label">ایمیل مدیر <span class="req">*</span></label>
            <input class="f-input" type="email" name="admin_email" dir="ltr" value="<?php echo htmlspecialchars($data['admin_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required></div>
          <div class="f-field"><label class="f-label">گذرواژه <span class="req">*</span></label>
            <input class="f-input" type="password" name="admin_pass" required minlength="8" autocomplete="new-password">
            <div class="a-help">حداقل ۸ کاراکتر شامل حرف و عدد.</div></div>
          <div class="f-field"><label class="f-label">تکرار گذرواژه <span class="req">*</span></label>
            <input class="f-input" type="password" name="admin_pass2" required minlength="8" autocomplete="new-password"></div>
          <div class="f-end"><button class="btn btn-dark" type="submit">ادامه</button></div>
        </form>

        <?php elseif ($step === 4): ?>
        <h3 style="margin-bottom:14px">تنظیمات سایت</h3>
        <form method="post" action="?step=4">
          <input type="hidden" name="_token" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
          <div class="f-field"><label class="f-label">عنوان سایت <span class="req">*</span></label>
            <input class="f-input" type="text" name="site_title" value="<?php echo htmlspecialchars($data['site_title'] ?? 'فروشگاه پسته ایرانی', ENT_QUOTES, 'UTF-8'); ?>" required></div>
          <div class="f-field"><label class="a-label">آدرس کامل سایت (برای canonical و نقشه سایت)</label>
            <input class="f-input" type="url" name="site_url" dir="ltr" placeholder="https://example.com" value="<?php echo htmlspecialchars($data['site_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
          <p class="a-help">پس از این مرحله: فایل config.php نوشته می‌شود، حساب مدیر ساخته می‌شود و نصب قفل می‌گردد.</p>
          <div class="f-end"><button class="btn btn-dark" type="submit">نهایی‌سازی نصب</button></div>
        </form>

        <?php elseif ($step === 5): ?>
        <h3 style="margin-bottom:14px">نصب با موفقیت انجام شد 🎉</h3>
        <p style="line-height:2">فروشگاه شما آماده است. نکات امنیتی پس از نصب:</p>
        <ul style="line-height:2.2;padding-right:20px;margin-bottom:16px">
          <li>پوشه <code>install/</code> را از هاست حذف کنید (فایل قفل هم وجود دارد، اما حذف اصل احتیاط است).</li>
          <li>مجوز فایل <code>config.php</code> روی 0640 است؛ دسترسی آن را تغییر ندهید.</li>
          <li>پنل مدیریت: <code>/admin</code> — ورود با حسابی که ساخته‌اید.</li>
          <li>در تنظیمات پنل، «آدرس کامل سایت» را برای فعال شدن canonical و sitemap وارد کنید.</li>
        </ul>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <a class="btn btn-dark" href="../index.php">مشاهده فروشگاه</a>
          <a class="btn btn-outline" href="../admin/login.php">ورود به پنل مدیریت</a>
        </div>
        <?php endif; ?>

      </div>
    </div>
  </div>
</div>
</body>
</html>
