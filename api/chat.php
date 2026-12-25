<?php
/**
 * api/chat.php — اندپوینت دستیار هوشمند برای ویجت چت مشتریان
 * Chat endpoint for the customer assistant widget.
 *
 * امنیت:
 *  - فقط POST
 *  - محدودسازی نرخ: ۲۰ پیام در ۵ دقیقه برای هر IP (جدول login_attempts)
 *  - محدودیت طول پیام: ۵۰۰ کاراکتر
 *  - بدون CSRF: اندپوینت read-only است (هیچ تغییری در حالت سایت ایجاد نمی‌کند)
 *    و برای جلوگیری از سوءاستفاده، سقف نرخ سختگیرانه اعمال می‌شود.
 *  - خروجی JSON؛ متن پاسخ در مرورگر با textContent رندر می‌شود (ضد XSS)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/chatbot.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function chat_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!SITE_INSTALLED) {
    chat_json(['ok' => false, 'error' => 'not_installed'], 503);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    chat_json(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

if (!chatbot_enabled()) {
    chat_json(['ok' => false, 'error' => 'chat_disabled'], 404);
}

// محدودسازی نرخ / rate limit: ۲۰ پیام در ۵ دقیقه
if (!rate_limit(rate_key('chat'), 20, 300)) {
    chat_json(['ok' => false, 'error' => 'rate_limited'], 429);
}

// ساخت جدول‌های دستیار در صورت نبود / ensure chatbot tables
chatbot_migrate();

// خواندن ورودی (JSON یا form) / parse input
$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$message = trim((string)($data['message'] ?? ''));
$lang = ($data['lang'] ?? '') === 'en' ? 'en' : 'fa';

if ($message === '') {
    chat_json(['ok' => false, 'error' => 'empty_message'], 400);
}
if (mb_strlen($message) > 500) {
    $message = mb_substr($message, 0, 500);
}

// تاریخچه مکالمه در سشن (برای پاسخ‌های هوش مصنوعی) / conversation memory
$history = $_SESSION['chat_history'] ?? [];
if (!is_array($history)) {
    $history = [];
}

$result = chatbot_answer($message, $lang, $history);

$history[] = ['u' => mb_substr($message, 0, 500), 'b' => mb_substr((string)$result['reply'], 0, 1200)];
$_SESSION['chat_history'] = array_slice($history, -8);

// ثبت گفتگو برای گزارش پنل مدیریت / log conversation for the admin panel
try {
    if (!empty($_SESSION['chat_sid'])) {
        $sid = (string)$_SESSION['chat_sid'];
    } else {
        $sid = bin2hex(random_bytes(8));
        $_SESSION['chat_sid'] = $sid;
    }
    q('INSERT INTO `' . T('chat_logs') . '` (`session_id`, `lang`, `message`, `reply`, `source`, `ip`, `created_at`)
       VALUES (?, ?, ?, ?, ?, ?, ?)', [
        $sid, $lang,
        mb_substr($message, 0, 500),
        mb_substr((string)$result['reply'], 0, 2000),
        mb_substr((string)$result['source'], 0, 20),
        $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        date('Y-m-d H:i:s'),
    ]);
    // نگه‌داشتن حداکثر ۱۰۰۰ رکورد آخر / keep the newest 1000 rows
    q('DELETE FROM `' . T('chat_logs') . '` WHERE `id` NOT IN (SELECT `id` FROM (SELECT `id` FROM `' . T('chat_logs') . '` ORDER BY `id` DESC LIMIT 1000) AS keep_rows)');
} catch (Throwable $e) {
    error_log('chat log: ' . $e->getMessage());
}

chat_json([
    'ok'     => true,
    'reply'  => (string)$result['reply'],
    'source' => (string)$result['source'],
]);
