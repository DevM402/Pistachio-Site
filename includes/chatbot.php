<?php
/**
 * chatbot.php — دستیار هوشمند پاسخگوی مشتریان (هم‌تم و هم‌زبان سایت)
 * AI customer assistant: knowledge-based engine + optional external LLM.
 *
 * معماری پاسخ‌دهی (به ترتیب اولویت):
 *   ۱) پیگیری سفارش با کد (PS-xxxxxx-xxxxxx) → جستجو در جدول سفارش‌ها
 *   ۲) درخواست‌های داینامیک (هزینه ارسال، تماس، ساعت کاری، ...) → جدول تنظیمات
 *   ۳) جستجوی محصول بر اساس نام/برند → قیمت و موجودی از دیتابیس
 *   ۴) پرسش‌های متداول مدیریت‌شده در پنل (جدول chat_faq)
 *   ۵) پاسخ از سرویس هوش مصنوعی خارجی (اختیاری؛ سازگار با OpenAI) در صورت تنظیم
 *   ۶) پیام پیش‌فرض محترمانه با پیشنهادهای متن
 *
 * امنیت: هیچ ورودی مستقیم در SQL استفاده نمی‌شود (Prepared Statements)،
 * خروجی‌ها قبل از نمایش در مرورگر با textContent رندر می‌شوند (ضد XSS).
 */

declare(strict_types=1);

require_once __DIR__ . '/security.php';

// --------------------------- فعال‌سازی و جدول ---------------------------

function chatbot_enabled(): bool
{
    return s('chatbot_enabled', '1') !== '0';
}

/** ساخت خودکار جدول chat_faq در صورت نبود + درج پیش‌فرض‌ها (بدون نیاز به نصب مجدد) */
function chatbot_migrate(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        q('CREATE TABLE IF NOT EXISTS `' . T('chat_faq') . '` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `lang` VARCHAR(2) NOT NULL DEFAULT \'fa\',
            `question` VARCHAR(190) NOT NULL,
            `answer` TEXT NOT NULL,
            `keywords` VARCHAR(255) NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `status` TINYINT NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `k_faq` (`lang`, `status`, `sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $n = (int)q_val('SELECT COUNT(*) FROM `' . T('chat_faq') . '`', [], 0);
        if ($n === 0) {
            $st = q('INSERT INTO `' . T('chat_faq') . '` (`lang`, `question`, `answer`, `keywords`, `sort_order`, `status`, `created_at`)
                VALUES (?, ?, ?, ?, ?, 1, ?)');
            foreach (chatbot_default_faq() as $f) {
                $st->execute([$f['lang'], $f['question'], $f['answer'], $f['keywords'], $f['sort'], date('Y-m-d H:i:s')]);
            }
        }
        // گزارش گفتگوها برای پنل مدیریت (در نصب‌های قدیمی هم ساخته می‌شود)
        q('CREATE TABLE IF NOT EXISTS `' . T('chat_logs') . '` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `session_id` VARCHAR(64) NULL,
            `lang` VARCHAR(2) NOT NULL DEFAULT \'fa\',
            `message` VARCHAR(500) NOT NULL,
            `reply` TEXT NULL,
            `source` VARCHAR(20) NOT NULL DEFAULT \'fallback\',
            `ip` VARCHAR(45) NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `k_chatlog_date` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    } catch (Throwable $e) {
        error_log('chatbot_migrate: ' . $e->getMessage());
    }
}

/** پرسش‌های متداول پیش‌فرض / default FAQ entries */
function chatbot_default_faq(): array
{
    return [
        ['lang' => 'fa', 'sort' => 1, 'question' => 'هزینه و روش‌های ارسال چگونه است؟', 'keywords' => 'ارسال,هزینه ارسال,پست,تیپاکس,پیک,shipping',
         'answer' => 'سفارش‌ها با پست پیشتاز یا تیپاکس به سراسر ایران ارسال می‌شود. هزینه ارسال در تهران و شهرستان‌ها به‌صورت خودکار در صفحه پرداخت محاسبه می‌شود و برای خریدهای بالای مبلغ تعیین‌شده، ارسال رایگان است.'],
        ['lang' => 'fa', 'sort' => 2, 'question' => 'روش‌های پرداخت چیست؟', 'keywords' => 'پرداخت,کارت,کارت به کارت,درگاه,پرداخت انلاین,payment',
         'answer' => 'پرداخت به‌صورت آنلاین از طریق درگاه بانکی انجام می‌شود. برای سفارش‌های عمده امکان پرداخت کارت به کارت یا حواله بانکی نیز وجود دارد؛ کافی است با پشتیبانی هماهنگ کنید.'],
        ['lang' => 'fa', 'sort' => 3, 'question' => 'امکان مرجوع کردن یا تعویض محصول هست؟', 'keywords' => 'مرجوع,بازگشت,تعویض,گارانتی,مرجوعی,return',
         'answer' => 'بله؛ اگر مشکل از کیفیت محصول باشد (مانند تازگی یا بسته‌بندی معیوب)، تا ۷ روز پس از دریافت، مرجوعی یا تعویض کامل انجام می‌شود. کافی است با پشتیبانی تماس بگیرید.'],
        ['lang' => 'fa', 'sort' => 4, 'question' => 'خرید عمده و همکاری در فروش چگونه است؟', 'keywords' => 'عمده,توزین,بسته بندی,عمده فروشی,همکاری,wholesale',
         'answer' => 'برای خرید عمده (کیسه‌های ۵۰ کیلوگرمی و سفارش‌های سازمانی) قیمت ویژه داریم. لطفاً از طریق بخش تماس با ما یا شماره پشتیبانی درخواست خود را ثبت کنید تا پیش‌فاکتور صادر شود.'],
        ['lang' => 'fa', 'sort' => 5, 'question' => 'چطور سفارشم را پیگیری کنم؟', 'keywords' => 'پیگیری,کد سفارش,رهگیری,track,پیگیری سفارش',
         'answer' => 'کد سفارش خود را (مثلاً PS-250101-ABC123) همین‌جا بنویسید تا وضعیت آن را بگویم. کد پس از ثبت سفارش نمایش داده می‌شود و در داشبورد حساب کاربری هم قابل مشاهده است.'],
        ['lang' => 'fa', 'sort' => 6, 'question' => 'ساعت کاری فروشگاه و پشتیبانی؟', 'keywords' => 'ساعت کاری,پشتیبانی,تلفن,تماس,زمان,hours',
         'answer' => 'پاسخگویی پشتیبانی شنبه تا پنجشنبه از ساعت ۹ تا ۱۸ است. ثبت سفارش در سایت به‌صورت ۲۴ ساعته انجام می‌شود.'],
        ['lang' => 'fa', 'sort' => 7, 'question' => 'پسته‌ها چقدر تازه هستند؟', 'keywords' => 'تازگی,تازه,کیفیت,امسال,برداشت,fresh',
         'answer' => 'محصولات ما مستقیماً از باغ‌های پسته (کرمان و رفسنجان) تهیه و در همان فصل برداشت بسته‌بندی می‌شوند؛ بنابراین تازگی محصول تضمینی است.'],
        ['lang' => 'fa', 'sort' => 8, 'question' => 'چه نوع پسته‌هایی دارید؟', 'keywords' => 'انواع,نوع,پسته اکبری,احمدآقی,فندقی,کله قوچی,بدونی,خنجی',
         'answer' => 'انواع اکبری، احمدآقی، فندقی، کله‌قوچی، خنجی و بدونی به‌صورت خام و شور (مغز و دهنی) در فروشگاه موجود است. می‌توانید نام پسته مورد نظرتان را بنویسید تا قیمت و موجودی آن را بگویم.'],
        ['lang' => 'en', 'sort' => 1, 'question' => 'What are the shipping options and costs?', 'keywords' => 'shipping,delivery,post,cost,send',
         'answer' => 'We ship nationwide via Iranian Post and Tipax carriers. Shipping cost is calculated automatically at checkout, and large orders qualify for free shipping.'],
        ['lang' => 'en', 'sort' => 2, 'question' => 'How can I pay for my order?', 'keywords' => 'pay,payment,card,online,gateway',
         'answer' => 'Payment is processed through the online bank gateway. For bulk orders, bank transfer options are available upon coordination with support.'],
        ['lang' => 'en', 'sort' => 3, 'question' => 'What is your return policy?', 'keywords' => 'return,refund,exchange,warranty',
         'answer' => 'If a quality issue occurs (freshness or damaged packaging), full return or exchange is accepted within 7 days of delivery. Just contact support.'],
        ['lang' => 'en', 'sort' => 4, 'question' => 'How do I track my order?', 'keywords' => 'track,tracking,order code,status',
         'answer' => 'Type your order code (e.g. PS-250101-ABC123) here and I will tell you its current status. The code is shown after checkout and in your account dashboard.'],
    ];
}

// --------------------------- نرمال‌سازی متن ---------------------------

/** یکسان‌سازی نویسه‌های فارسی/عربی و ارقام / normalize Persian & Arabic chars */
function chatbot_normalize(string $text): string
{
    $text = latin_num($text);
    $text = strtr($text, [
        'ي' => 'ی', 'ك' => 'ک', 'ۀ' => 'ه', 'ة' => 'ه',
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ؤ' => 'و', 'ئ' => 'ی',
        "\u{200C}" => ' ', // نیم‌فاصله → فاصله
        "\u{200F}" => '', "\u{200E}" => '',
    ]);
    $text = mb_strtolower(trim($text));
    return (string)preg_replace('/\s+/u', ' ', $text);
}

/** توکن‌سازی / tokenize */
function chatbot_tokens(string $text): array
{
    $parts = preg_split('/[^\p{L}\p{Nd}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
    $out = [];
    foreach ($parts as $p) {
        if (mb_strlen($p) >= 2) {
            $out[] = $p;
        }
    }
    return $out;
}

// --------------------------- درخواست‌های داینامیک ---------------------------

/** پاسخ درخواست‌های متصل به تنظیمات / dynamic intents backed by settings */
function chatbot_intent_reply(string $norm, string $lang): ?string
{
    $has = static function (string $hay, array $needles): bool {
        foreach ($needles as $n) {
            if (mb_strpos($hay, $n) !== false) {
                return true;
            }
        }
        return false;
    };

    $phone = s('phone_fa', '۰۲۱-۰۰۰۰۰۰۰');
    $email = s('contact_email', 'info@example.com');
    $address = s('address_fa', '');

    if ($lang === 'en') {
        if ($has($norm, ['shipping cost', 'how ship', 'delivery cost', 'post']) || ($has($norm, ['shipping']) && $has($norm, ['how', 'cost', 'much']))) {
            $cost = (int)s('shipping_cost', '40000');
            $free = (int)s('shipping_free_over', '500000');
            return 'Shipping cost is ' . number_format($cost) . ' Toman nationwide, and shipping is FREE for orders over ' . number_format($free) . ' Toman. Delivery usually takes 2 to 4 business days.';
        }
        if ($has($norm, ['contact', 'phone', 'email', 'support'])) {
            return 'You can reach our support at ' . $phone . ' or ' . $email . '. Support hours: Saturday to Thursday, 9:00-18:00.';
        }
        if ($has($norm, ['pay', 'payment', 'card'])) {
            return 'Payment is done through the secure online bank gateway at checkout. Bulk orders can also be paid via bank transfer.';
        }
        return null;
    }

    if ($has($norm, ['هزینه ارسال', 'هزینه پست', 'چقدر ارسال', 'هزینه فرستادن', 'پست چقدر'])) {
        $cost = (int)s('shipping_cost', '40000');
        $free = (int)s('shipping_free_over', '500000');
        return 'هزینه ارسال به سراسر ایران ' . fa_num(fa_price($cost)) . ' تومان است و برای سفارش‌های بالای ' . fa_num(fa_price($free)) . ' تومان ارسال رایگان می‌شود. زمان رسیدن سفارش معمولاً ۲ تا ۴ روز کاری است.';
    }
    if ($has($norm, ['شماره تماس', 'شماره پشتیبانی', 'تلفن', 'تماس با شما', 'راه ارتباطی', 'آدرس فروشگاه', 'نشانی'])) {
        $reply = 'شماره پشتیبانی: ' . $phone . ' — ایمیل: ' . $email;
        if ($address !== '') {
            $reply .= ' — آدرس: ' . $address;
        }
        return $reply . ' (پاسخگویی شنبه تا پنجشنبه، ۹ تا ۱۸)';
    }
    if ($has($norm, ['پرداخت', 'کارت به کارت', 'درگاه'])) {
        return 'پرداخت از طریق درگاه امن بانکی در صفحه پرداخت انجام می‌شود. برای سفارش‌های عمده، پرداخت کارت به کارت یا حواله بانکی هم ممکن است؛ با پشتیبانی هماهنگ کنید.';
    }
    if ($has($norm, ['ساعت کاری', 'کِی باز', 'زمان پاسخگویی'])) {
        return 'پاسخگویی پشتیبانی شنبه تا پنجشنبه از ساعت ۹ تا ۱۸ است؛ ثبت سفارش در سایت ۲۴ ساعته انجام می‌شود.';
    }
    return null;
}

// --------------------------- پیگیری سفارش ---------------------------

/** وضعیت سفارش با کد / order status lookup by code */
function chatbot_order_reply(string $raw, string $lang): ?string
{
    if (!preg_match('/PS[\s\-]*\d{6}[\s\-]*[A-Z0-9]{4,8}/iu', $raw, $m)) {
        return null;
    }
    // نرمال‌سازی: حذف فاصله و خط تیره → مقایسه با کد بدون قالب (PS260101ABC123)
    $norm = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $m[0]));
    try {
        $order = q_one('SELECT `code`, `total`, `status`, `created_at` FROM `' . T('orders') . '`
            WHERE REPLACE(`code`, \'-\', \'\') = ? LIMIT 1', [$norm]);
    } catch (Throwable $e) {
        return null;
    }
    if (!$order) {
        return $lang === 'en'
            ? 'I could not find an order with this code. Please double-check the code (like PS-250101-ABC123) or contact support.'
            : 'سفارشی با این کد پیدا نکردم. لطفاً کد را دوباره بررسی کنید (مثلاً PS-250101-ABC123) یا با پشتیبانی تماس بگیرید.';
    }
    $labels = [
        'pending'    => ['در انتظار بررسی', 'Pending review'],
        'processing' => ['در حال پردازش و بسته‌بندی', 'Processing'],
        'shipped'    => ['ارسال شده — در راه است', 'Shipped'],
        'delivered'  => ['تحویل داده شده', 'Delivered'],
        'canceled'   => ['لغو شده', 'Canceled'],
    ];
    [$fa, $en] = $labels[$order['status']] ?? [$order['status'], $order['status']];
    $lbl = $lang === 'en' ? $en : $fa;
    $total = $lang === 'en' ? number_format((int)$order['total']) . ' Toman' : fa_num(fa_price((int)$order['total'])) . ' تومان';
    return $lang === 'en'
        ? 'Order ' . $order['code'] . ' — status: ' . $lbl . ' — amount: ' . $total . '.'
        : 'سفارش ' . $order['code'] . ' — وضعیت: ' . $lbl . ' — مبلغ: ' . $total . '.';
}

// --------------------------- جستجوی محصول ---------------------------

/** پاسخ بر اساس محصولات / product-based reply */
function chatbot_product_reply(string $norm, array $tokens, string $lang): ?string
{
    // درخواست لیست عمومی قیمت‌ها / general price list request
    $listIntent = $lang === 'en'
        ? (bool)preg_match('/(price|prices|list|catalog|how much)/u', $norm)
        : (bool)preg_match('/قیمت|لیست|فهرست|چه پسته|انواع پسته|قیمت ها|قیمتها|چند است|چنده/u', $norm);

    try {
        $rows = q_all('SELECT `id`, `slug`, `title_fa`, `title_en`, `brand_fa`, `variety_fa`, `variety_en`,
                `price`, `price_usd`, `stock` FROM `' . T('products') . '` WHERE `status` = 1 ORDER BY `shop_order` IS NULL, `shop_order`, `id` ASC LIMIT 60');
    } catch (Throwable $e) {
        return null;
    }
    if (!$rows) {
        return null;
    }

    if ($listIntent && count($tokens) <= 4) {
        $lines = [];
        $top = array_slice($rows, 0, 5);
        foreach ($top as $p) {
            $name = $lang === 'en' ? (string)$p['title_en'] : (string)$p['title_fa'];
            $price = $lang === 'en' ? number_format((int)$p['price_usd']) . ' USD' : fa_num(fa_price((int)$p['price'])) . ' تومان';
            $stock = (int)$p['stock'] > 0
                ? ($lang === 'en' ? 'in stock' : 'موجود')
                : ($lang === 'en' ? 'out of stock' : 'ناموجود');
            $lines[] = '• ' . $name . ' — ' . $price . ' (' . $stock . ')';
        }
        return ($lang === 'en' ? 'A few of our popular products:' : 'چند محصول منتخب ما:') . "\n" . implode("\n", $lines)
            . "\n" . ($lang === 'en' ? 'Type the product name for details, or visit the Shop page.' : 'نام محصول را بنویسید تا جزئیاتش را بگویم یا به صفحه فروشگاه مراجعه کنید.');
    }

    // تطبیق نام محصول / match a specific product
    $best = null;
    $bestScore = 0;
    foreach ($rows as $p) {
        $hay = chatbot_normalize(implode(' ', [$p['title_fa'], $p['title_en'], (string)$p['brand_fa'], (string)$p['variety_fa'], (string)$p['variety_en']]));
        $score = 0;
        foreach ($tokens as $t) {
            if (mb_strlen($t) >= 3 && mb_strpos($hay, $t) !== false) {
                $score++;
            }
        }
        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $p;
        }
    }
    if (!$best || $bestScore < 1) {
        return null;
    }

    $name = $lang === 'en' ? (string)$best['title_en'] : (string)$best['title_fa'];
    $price = $lang === 'en' ? number_format((int)$best['price_usd']) . ' USD' : fa_num(fa_price((int)$best['price'])) . ' تومان';
    $url = product_url($lang, (string)$best['slug']);
    if ((int)$best['stock'] > 0) {
        $stockLine = $lang === 'en' ? 'It is in stock and ready to ship.' : 'این محصول موجود است و آماده ارسال می‌باشد.';
    } else {
        $stockLine = $lang === 'en' ? 'Unfortunately it is currently out of stock.' : 'متأسفانه این محصول فعلاً ناموجود است.';
    }
    return $lang === 'en'
        ? $name . ' — ' . $price . '. ' . $stockLine . ' Details: ' . $url
        : $name . ' — قیمت: ' . $price . '. ' . $stockLine . ' مشاهده جزئیات: ' . $url;
}

// --------------------------- پرسش‌های متداول ---------------------------

/** بهترین تطبیق از جدول chat_faq / best FAQ match */
function chatbot_faq_reply(string $norm, array $tokens, string $lang): ?string
{
    try {
        $rows = q_all('SELECT `question`, `answer`, `keywords` FROM `' . T('chat_faq') . '`
            WHERE `status` = 1 AND `lang` = ? ORDER BY `sort_order` ASC LIMIT 60', [$lang]);
    } catch (Throwable $e) {
        return null;
    }
    $best = null;
    $bestScore = 0;
    foreach ($rows as $f) {
        $kw = chatbot_normalize((string)($f['keywords'] ?? ''));
        $score = 0;
        if ($kw !== '') {
            foreach (preg_split('/[,،]+/u', $kw) as $k) {
                $k = trim($k);
                if ($k !== '' && mb_strpos($norm, $k) !== false) {
                    $score += 2;
                }
            }
        }
        $qTokens = chatbot_tokens(chatbot_normalize((string)$f['question']));
        $overlap = array_intersect($qTokens, $tokens);
        $score += count($overlap);
        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $f;
        }
    }
    if ($best && $bestScore >= 2) {
        return (string)$best['answer'];
    }
    return null;
}

// --------------------------- پاسخ هوش مصنوعی (اختیاری) ---------------------------

/**
 * تماس با سرویس سازگار با OpenAI (در صورت تنظیم در پنل مدیریت) / optional LLM call
 * تنظیم‌های لازم: ai_api_url، ai_api_key، ai_api_model در بخش «دستیار هوشمند» پنل.
 */
function chatbot_ai_reply(array $history, string $message, string $lang): ?string
{
    $url = trim(s('ai_api_url', ''));
    $key = trim(s('ai_api_key', ''));
    $model = trim(s('ai_api_model', ''));
    if ($url === '' || $key === '' || $model === '') {
        return null;
    }

    // زمینه دانش سایت / site knowledge context
    $ctx = [];
    try {
        $prods = q_all('SELECT `title_fa`, `title_en`, `price`, `price_usd`, `stock` FROM `' . T('products') . '`
            WHERE `status` = 1 ORDER BY `shop_order` IS NULL, `shop_order` LIMIT 15');
        foreach ($prods as $p) {
            $ctx[] = 'product: ' . $p['title_fa'] . ' / ' . $p['title_en'] . ' — ' . number_format((int)$p['price']) . ' Toman — stock ' . (int)$p['stock'];
        }
        $faqs = q_all('SELECT `question`, `answer` FROM `' . T('chat_faq') . '` WHERE `status` = 1 AND `lang` = ? LIMIT 12', [$lang]);
        foreach ($faqs as $f) {
            $ctx[] = 'faq: ' . $f['question'] . ' => ' . excerpt((string)$f['answer'], 120);
        }
    } catch (Throwable $e) {
        // بدون زمینه ادامه بده / continue without context
    }
    $ctx[] = 'site: ' . s('site_title', 'فروشگاه پسته ایرانی') . ' | phone: ' . s('phone_fa', '') . ' | email: ' . s('contact_email', '');
    $ctx[] = 'shipping: ' . s('shipping_cost', '40000') . ' Toman, free over ' . s('shipping_free_over', '500000') . ' Toman';

    $system = $lang === 'en'
        ? 'You are the friendly support assistant of an Iranian pistachio online store. Answer ONLY using the context below, in concise English (max 120 words). If the answer is not in the context, politely suggest contacting support. Never invent prices or policies.'
        : 'تو دستیار پاسخگوی فروشگاه اینترنتی پسته ایرانی هستی. فقط بر اساس «زمینه» زیر پاسخ بده، به زبان فارسی، دوستانه و حداکثر ۱۲۰ کلمه. اگر جواب در زمینه نبود، محترمانه به تماس با پشتیبانی راهنمایی کن. هیچ قیمت یا قاعده‌ای از خودت نساز.';
    $system .= "\n--- CONTEXT ---\n" . implode("\n", $ctx);

    $messages = [['role' => 'system', 'content' => $system]];
    foreach (array_slice($history, -5) as $h) {
        if (isset($h['u'], $h['b'])) {
            $messages[] = ['role' => 'user', 'content' => (string)$h['u']];
            $messages[] = ['role' => 'assistant', 'content' => (string)$h['b']];
        }
    }
    $messages[] = ['role' => 'user', 'content' => mb_substr($message, 0, 500)];

    $body = json_encode([
        'model'       => $model,
        'messages'    => $messages,
        'temperature' => 0.4,
        'max_tokens'  => 400,
    ], JSON_UNESCAPED_UNICODE);

    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $key,
    ];

    // cURL یا stream (XAMPP معمولاً هر دو را دارد) / curl with stream fallback
    $raw = null;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => implode("\r\n", $headers),
                'content' => $body,
                'timeout' => 15,
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($url, false, $context);
    }

    if (!is_string($raw) || $raw === '') {
        return null;
    }
    $data = json_decode($raw, true);
    $text = $data['choices'][0]['message']['content'] ?? null;
    if (!is_string($text) || trim($text) === '') {
        return null;
    }
    return excerpt(trim($text), 1200);
}

// --------------------------- موتور اصلی ---------------------------

/**
 * پاسخ به یک پیام مشتری / main answer engine
 * بازگشت: ['reply' => string, 'source' => string]
 */
function chatbot_answer(string $message, string $lang, array $history = []): array
{
    $lang = $lang === 'en' ? 'en' : 'fa';
    $raw = trim($message);
    if ($raw === '' || mb_strlen($raw) > 500) {
        $raw = mb_substr($raw, 0, 500);
    }
    $norm = chatbot_normalize($raw);
    $tokens = chatbot_tokens($norm);

    // ۱) پیگیری سفارش با کد / order tracking
    $r = chatbot_order_reply(strtoupper($raw), $lang);
    if ($r !== null) {
        return ['reply' => $r, 'source' => 'order'];
    }

    // ۲) درخواست‌های داینامیک متصل به تنظیمات / dynamic intents
    $r = chatbot_intent_reply($norm, $lang);
    if ($r !== null) {
        return ['reply' => $r, 'source' => 'intent'];
    }

    // ۳) درخواست قیمت/محصول / product lookup
    $r = chatbot_product_reply($norm, $tokens, $lang);
    if ($r !== null) {
        return ['reply' => $r, 'source' => 'product'];
    }

    // ۴) پرسش‌های متداول / FAQ knowledge base
    $r = chatbot_faq_reply($norm, $tokens, $lang);
    if ($r !== null) {
        return ['reply' => $r, 'source' => 'faq'];
    }

    // ۵) سرویس هوش مصنوعی خارجی (اختیاری) / optional AI
    $r = chatbot_ai_reply($history, $raw, $lang);
    if ($r !== null) {
        return ['reply' => $r, 'source' => 'ai'];
    }

    // ۶) پیام پیش‌فرض / graceful fallback
    if ($lang === 'en') {
        $reply = "I could not find an exact answer. You can try one of these:\n"
            . "- Type a product name (e.g. Akbari pistachio)\n"
            . "- Type your order code to track it\n"
            . "- Contact support at " . s('phone_fa', '') . " or " . s('contact_email', '');
    } else {
        $reply = "پاسخ دقیق سوال شما را پیدا نکردم. می‌توانید یکی از این کارها را انجام دهید:\n"
            . "- نام محصول مورد نظرتان را بنویسید (مثلاً: پسته اکبری)\n"
            . "- کد سفارش خود را برای پیگیری بنویسید\n"
            . "- با پشتیبانی تماس بگیرید: " . s('phone_fa', '') . " یا " . s('contact_email', '');
    }
    return ['reply' => $reply, 'source' => 'fallback'];
}

/** پیشنهادهای متن دکمه‌های سریع ویجت / quick chips for the widget */
function chatbot_chips(string $lang): array
{
    chatbot_migrate();
    $chips = [];
    try {
        $rows = q_all('SELECT `question` FROM `' . T('chat_faq') . '` WHERE `status` = 1 AND `lang` = ? ORDER BY `sort_order` ASC LIMIT 4', [$lang]);
        foreach ($rows as $r) {
            $q = trim((string)$r['question']);
            if (mb_strlen($q) <= 34) {
                $chips[] = $q;
            }
        }
    } catch (Throwable $e) {
        // بدون چیپ ادامه بده
    }
    if (count($chips) < 3) {
        $chips = $lang === 'en'
            ? ['Shipping cost?', 'How can I pay?', 'Track my order']
            : ['هزینه ارسال چقدر است؟', 'قیمت پسته اکبری', 'پیگیری سفارش'];
    }
    return array_slice($chips, 0, 4);
}
