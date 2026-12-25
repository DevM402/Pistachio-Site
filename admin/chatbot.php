<?php
/**
 * admin/chatbot.php — مدیریت دستیار هوشمند (تنظیمات + پرسش‌های متداول)
 * Smart assistant management: settings + FAQ knowledge base CRUD.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/guard.php';
admin_require();
require_once __DIR__ . '/../includes/chatbot.php';

chatbot_migrate();

$flash = null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_verify()) {
        $errors[] = 'توکن امنیتی نامعتبر است.';
    } else {
        $mode = (string)($_POST['mode'] ?? '');

        if ($mode === 'faq_delete') {
            $id = req_int($_POST, 'id', 0);
            if ($id > 0) {
                q('DELETE FROM `' . T('chat_faq') . '` WHERE `id` = ?', [$id]);
                $flash = ['ok', 'پرسش حذف شد.'];
            }
        } elseif ($mode === 'faq_save') {
            $id = req_int($_POST, 'id', 0);
            $lang = (string)($_POST['lang'] ?? 'fa') === 'en' ? 'en' : 'fa';
            $question = req_str($_POST, 'question', 190);
            $answer = req_str($_POST, 'answer', 2000);
            $keywords = req_str($_POST, 'keywords', 255);
            $sort = req_int($_POST, 'sort_order', 0);
            $status = (string)($_POST['status'] ?? '1') === '0' ? 0 : 1;

            if (mb_strlen($question) < 3) $errors[] = 'متن پرسش الزامی است (حداقل ۳ کاراکتر).';
            if (mb_strlen($answer) < 2) $errors[] = 'متن پاسخ الزامی است.';

            if (!$errors) {
                if ($id > 0) {
                    q('UPDATE `' . T('chat_faq') . '` SET `lang` = ?, `question` = ?, `answer` = ?, `keywords` = ?, `sort_order` = ?, `status` = ?
                        WHERE `id` = ?', [$lang, $question, $answer, $keywords, $sort, $status, $id]);
                    $flash = ['ok', 'پرسش با موفقیت ویرایش شد.'];
                } else {
                    q('INSERT INTO `' . T('chat_faq') . '` (`lang`, `question`, `answer`, `keywords`, `sort_order`, `status`, `created_at`)
                        VALUES (?, ?, ?, ?, ?, ?, ?)', [$lang, $question, $answer, $keywords, $sort, $status, date('Y-m-d H:i:s')]);
                    $flash = ['ok', 'پرسش جدید به دانش دستیار اضافه شد.'];
                }
            }
        } elseif ($mode === 'settings') {
            $enabled = (string)($_POST['chatbot_enabled'] ?? '1') === '0' ? '0' : '1';
            settings_set('chatbot_enabled', $enabled);
            settings_set('chatbot_welcome_fa', req_str($_POST, 'chatbot_welcome_fa', 300));
            settings_set('chatbot_welcome_en', req_str($_POST, 'chatbot_welcome_en', 300));
            settings_set('ai_api_url', req_str($_POST, 'ai_api_url', 300));
            settings_set('ai_api_model', req_str($_POST, 'ai_api_model', 100));
            // کلید API فقط وقتی مقدار جدید وارد شده باشد تغییر می‌کند
            $newKey = trim((string)($_POST['ai_api_key'] ?? ''));
            if ($newKey !== '') {
                settings_set('ai_api_key', mb_substr($newKey, 0, 300));
            }
            $flash = ['ok', 'تنظیمات دستیار ذخیره شد.'];
        } elseif ($mode === 'logs_delete') {
            q('DELETE FROM `' . T('chat_logs') . '`');
            $flash = ['ok', 'گزارش گفتگوها پاک‌سازی شد.'];
        }
    }
}

$deleteId = req_int($_GET, 'delete', 0);
$editId = req_int($_GET, 'edit', 0);
if ($deleteId > 0) {
    $editing = null;
} else {
    $editing = $editId > 0 ? q_one('SELECT * FROM `' . T('chat_faq') . '` WHERE `id` = ?', [$editId]) : null;
}

$faqs = q_all('SELECT * FROM `' . T('chat_faq') . '` ORDER BY `lang` ASC, `sort_order` ASC, `id` ASC');
$aiKeyExists = s('ai_api_key', '') !== '';

// گزارش گفتگوهای اخیر مشتریان / recent customer conversations
try {
    $chatLogs = q_all('SELECT * FROM `' . T('chat_logs') . '` ORDER BY `id` DESC LIMIT 60');
    $chatTotal = (int)q_val('SELECT COUNT(*) FROM `' . T('chat_logs') . '`', [], 0);
    $chatToday = (int)q_val('SELECT COUNT(*) FROM `' . T('chat_logs') . '` WHERE `created_at` >= ?', [date('Y-m-d') . ' 00:00:00'], 0);
    $chatFallback = (int)q_val('SELECT COUNT(*) FROM `' . T('chat_logs') . '` WHERE `source` = ?', ['fallback'], 0);
} catch (Throwable $e) {
    $chatLogs = [];
    $chatTotal = $chatToday = $chatFallback = 0;
}
$sourceLabels = [
    'order'    => 'پیگیری سفارش',
    'intent'   => 'پاسخ هوشمند',
    'product'  => 'محصولات',
    'faq'      => 'پرسش‌های متداول',
    'ai'       => 'هوش مصنوعی',
    'fallback' => 'پاسخ پیش‌فرض',
];

$adminTitle = 'دستیار هوشمند';
$adminActive = 'chatbot';
require __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?><div class="a-alert <?php echo e($flash[0]); ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="a-alert err"><?php echo e($er); ?></div><?php endforeach; ?>

<?php if ($deleteId > 0): ?>
<div class="a-card">
  <h3>حذف پرسش #<?php echo fa_num($deleteId); ?></h3>
  <p style="margin-bottom:14px">آیا از حذف این پرسش از دانش دستیار مطمئن هستید؟</p>
  <form method="post" action="chatbot.php">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="faq_delete">
    <input type="hidden" name="id" value="<?php echo $deleteId; ?>">
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">بله، حذف شود</button>
      <a class="btn btn-outline" href="chatbot.php">انصراف</a>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="a-card">
  <h3>تنظیمات دستیار</h3>
  <form method="post" action="chatbot.php">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="settings">
    <div class="a-form">
      <div><label class="a-label">وضعیت دستیار در سایت</label>
        <select class="a-select" name="chatbot_enabled">
          <option value="1"<?php echo chatbot_enabled() ? ' selected' : ''; ?>>فعال (نمایش در سایت)</option>
          <option value="0"<?php echo chatbot_enabled() ? '' : ' selected'; ?>>غیرفعال</option>
        </select></div>
      <div class="full"><label class="a-label">پیام خوش‌آمد (فارسی)</label>
        <input class="a-input" type="text" name="chatbot_welcome_fa" maxlength="300" value="<?php echo e(s('chatbot_welcome_fa', 'سلام! من دستیار هوشمند فروشگاه هستم. چطور می‌توانم کمک کنم؟')); ?>"></div>
      <div class="full"><label class="a-label">پیام خوش‌آمد (انگلیسی)</label>
        <input class="a-input" type="text" name="chatbot_welcome_en" maxlength="300" dir="ltr" value="<?php echo e(s('chatbot_welcome_en', 'Hello! I am the smart assistant of this store. How can I help you?')); ?>"></div>
    </div>

    <h3 style="margin-top:20px">اتصال به هوش مصنوعی (اختیاری)</h3>
    <p class="a-help" style="margin-bottom:12px">اگر این بخش را خالی بگذارید، دستیار فقط بر اساس دانش داخلی (محصولات، سفارش‌ها و پرسش‌های متداول زیر) پاسخ می‌دهد. برای پاسخ‌های بازتر، یک سرویس سازگار با OpenAI تنظیم کنید؛ در صورت نبود پاسخ از سرویس، دستیار خودکار به حالت دانش داخلی برمی‌گردد.</p>
    <div class="a-form">
      <div class="full"><label class="a-label">آدرس سرویس (Chat Completions)</label>
        <input class="a-input" type="url" name="ai_api_url" dir="ltr" placeholder="https://api.example.com/v1/chat/completions" value="<?php echo e(s('ai_api_url', '')); ?>"></div>
      <div><label class="a-label">کلید API</label>
        <input class="a-input" type="password" name="ai_api_key" dir="ltr" autocomplete="new-password" placeholder="<?php echo $aiKeyExists ? '•••••••••• (ذخیره شده — خالی بگذارید تا تغییر نکند)' : ''; ?>" value=""></div>
      <div><label class="a-label">نام مدل</label>
        <input class="a-input" type="text" name="ai_api_model" dir="ltr" placeholder="gpt-4o-mini" value="<?php echo e(s('ai_api_model', '')); ?>"></div>
    </div>
    <div class="a-actions"><button class="btn btn-dark" type="submit">ذخیره تنظیمات</button></div>
  </form>
</div>

<div class="a-card">
  <h3><?php echo $editing ? 'ویرایش پرسش #' . fa_num((int)$editing['id']) : 'افزودن پرسش و پاسخ جدید'; ?></h3>
  <form method="post" action="chatbot.php<?php echo $editing ? '?edit=' . (int)$editing['id'] : ''; ?>">
    <?php echo admin_csrf_field(); ?>
    <input type="hidden" name="mode" value="faq_save">
    <input type="hidden" name="id" value="<?php echo (int)($editing['id'] ?? 0); ?>">
    <div class="a-form">
      <div><label class="a-label">زبان *</label>
        <select class="a-select" name="lang">
          <option value="fa"<?php echo ($editing['lang'] ?? 'fa') === 'fa' ? ' selected' : ''; ?>>فارسی</option>
          <option value="en"<?php echo ($editing['lang'] ?? '') === 'en' ? ' selected' : ''; ?>>English</option>
        </select></div>
      <div><label class="a-label">وضعیت</label>
        <select class="a-select" name="status">
          <option value="1"<?php echo (int)($editing['status'] ?? 1) === 1 ? ' selected' : ''; ?>>فعال</option>
          <option value="0"<?php echo (int)($editing['status'] ?? 1) === 0 ? ' selected' : ''; ?>>غیرفعال</option>
        </select></div>
      <div class="full"><label class="a-label">متن پرسش *</label>
        <input class="a-input" type="text" name="question" required maxlength="190" value="<?php echo e($editing['question'] ?? ''); ?>"></div>
      <div class="full"><label class="a-label">متن پاسخ *</label>
        <textarea class="a-textarea" name="answer" required maxlength="2000"><?php echo e($editing['answer'] ?? ''); ?></textarea></div>
      <div class="full"><label class="a-label">کلمات کلیدی (با ویرگول جدا کنید)</label>
        <input class="a-input" type="text" name="keywords" maxlength="255" value="<?php echo e($editing['keywords'] ?? ''); ?>">
        <div class="a-help">هرچه کلمات کلیدی دقیق‌تر باشند، تطبیق سؤال مشتری بهتر انجام می‌شود.</div></div>
      <div><label class="a-label">ترتیب نمایش</label>
        <input class="a-input" type="number" name="sort_order" value="<?php echo (int)($editing['sort_order'] ?? 0); ?>"></div>
    </div>
    <div class="a-actions">
      <button class="btn btn-dark" type="submit">ذخیره پرسش</button>
      <?php if ($editing): ?><a class="btn btn-outline" href="chatbot.php">انصراف از ویرایش</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="a-card">
  <div class="admin-topbar" style="margin-bottom:12px">
    <h3 style="margin:0">گزارش گفتگوهای مشتریان</h3>
    <form method="post" action="chatbot.php" class="js-confirm" data-confirm="همه گزارش گفتگوها پاک شود؟">
      <?php echo admin_csrf_field(); ?>
      <input type="hidden" name="mode" value="logs_delete">
      <button class="btn btn-outline" type="submit">پاک‌سازی گزارش‌ها</button>
    </form>
  </div>
  <div class="stat-grid" style="margin-bottom:16px">
    <div class="stat-card tone-blue"><div class="num"><?php echo fa_num($chatToday); ?></div><div class="lbl">گفتگو امروز</div></div>
    <div class="stat-card tone-green"><div class="num"><?php echo fa_num($chatTotal); ?></div><div class="lbl">کل پیام‌های ثبت‌شده</div></div>
    <div class="stat-card tone-orange"><div class="num"><?php echo fa_num($chatFallback); ?></div><div class="lbl">پاسخ‌های پیش‌فرض (بدون یافتن جواب)</div></div>
  </div>
  <div class="table-wrap">
  <table class="a-table">
    <thead><tr><th>زبان</th><th>پرسش مشتری</th><th>پاسخ دستیار</th><th>منبع پاسخ</th><th>IP</th><th>زمان</th></tr></thead>
    <tbody>
    <?php if ($chatLogs): foreach ($chatLogs as $l): ?>
      <tr>
        <td><?php echo (string)$l['lang'] === 'en' ? 'EN' : 'FA'; ?></td>
        <td style="max-width:240px"><b><?php echo e(excerpt((string)$l['message'], 70)); ?></b></td>
        <td style="max-width:300px"><small><?php echo e(excerpt((string)$l['reply'], 110)); ?></small></td>
        <td><span class="a-badge <?php echo ($l['source'] ?? '') === 'fallback' ? 'warn' : ''; ?>"><?php echo e($sourceLabels[(string)$l['source']] ?? (string)$l['source']); ?></span></td>
        <td class="cell-ltr"><small><?php echo e($l['ip'] ?? '—'); ?></small></td>
        <td><small><?php echo e(fa_num(date('H:i', strtotime((string)$l['created_at'])))); ?> — <?php echo e(jalali_date_slash(substr((string)$l['created_at'], 0, 10))); ?></small></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="6">هنوز گفتگویی ثبت نشده است. پس از استفاده مشتریان از ویجت چت، گفتگوها اینجا گزارش می‌شود.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
  <p class="a-help" style="margin-top:10px">«پاسخ‌های پیش‌فرض» نشان می‌دهد کدام سوال‌ها را به دانش دستیار اضافه کنید تا پاسخ‌دهی بهتر شود.</p>
</div>

<div class="a-card">
  <h3>دانش دستیار (<?php echo fa_num(count($faqs)); ?> پرسش)</h3>
  <table class="a-table">
    <thead><tr><th>زبان</th><th>پرسش</th><th>کلمات کلیدی</th><th>ترتیب</th><th>وضعیت</th><th>عملیات</th></tr></thead>
    <tbody>
    <?php if ($faqs): foreach ($faqs as $f): ?>
      <tr>
        <td><?php echo (string)$f['lang'] === 'en' ? 'EN' : 'FA'; ?></td>
        <td><?php echo e($f['question']); ?></td>
        <td><small><?php echo e($f['keywords'] ?? '—'); ?></small></td>
        <td><?php echo fa_num((int)$f['sort_order']); ?></td>
        <td><?php echo (int)$f['status'] === 1 ? '<span class="a-badge">فعال</span>' : '<span class="a-badge err">غیرفعال</span>'; ?></td>
        <td>
          <a href="chatbot.php?edit=<?php echo (int)$f['id']; ?>">ویرایش</a> ·
          <a href="chatbot.php?delete=<?php echo (int)$f['id']; ?>">حذف</a>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="6">هنوز پرسشی ثبت نشده است.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  <p class="a-help" style="margin-top:10px">دستیار علاوه بر این پرسش‌ها، به‌صورت خودکار از محصولات، قیمت‌ها، موجودی، هزینه ارسال و کد سفارش‌ها (مثل PS-250101-ABC123) پاسخ می‌دهد.</p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
