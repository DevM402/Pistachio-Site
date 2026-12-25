<?php
/**
 * includes/chat-widget.php — ویجت دستیار هوشمند (هم‌تم با طراحی سایت)
 * Smart assistant widget markup, included at the end of front footers.
 * استایل‌ها در css/style.css (بخش Smart Assistant) و رفتار در js/chat.js
 */
require_once __DIR__ . '/chatbot.php';
$psLang = ($LANG ?? 'fa') === 'en' ? 'en' : 'fa';
if (SITE_INSTALLED && chatbot_enabled()):
    chatbot_migrate();
    $psChips = chatbot_chips($psLang);
    $psWelcome = $psLang === 'en'
        ? s('chatbot_welcome_en', 'Hello! I am the smart assistant of this store. Ask me about products, prices, shipping or your order.')
        : s('chatbot_welcome_fa', 'سلام! من دستیار هوشمند فروشگاه هستم. درباره محصولات، قیمت‌ها، هزینه ارسال یا پیگیری سفارش هر سؤالی داری بپرس.');
    $psName = $psLang === 'en' ? 'Smart Assistant' : 'دستیار هوشمند';
    $psOnline = $psLang === 'en' ? 'Online' : 'آنلاین';
    $psPlaceholder = $psLang === 'en' ? 'Type your question...' : 'سؤال خود را بنویسید...';
?>
<div class="pschat-root" dir="<?php echo $psLang === 'en' ? 'ltr' : 'rtl'; ?>">
  <button class="pschat-fab" type="button" aria-label="chat" aria-expanded="false">
    <svg class="pschat-ic pschat-ic--chat" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5 C21 16.2 17 20 12 20 C10.6 20 9.3 19.7 8.1 19.2 L3 20.5 L4.4 15.9 C3.5 14.6 3 13.1 3 11.5 C3 6.8 7 3 12 3 C17 3 21 6.8 21 11.5 Z"/><path d="M8.5 11.5 h.01"/><path d="M12 11.5 h.01"/><path d="M15.5 11.5 h.01"/></svg>
    <svg class="pschat-ic pschat-ic--x" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6 L18 18"/><path d="M18 6 L6 18"/></svg>
  </button>

  <section class="pschat-panel" hidden aria-label="chat">
    <header class="pschat-head">
      <div class="pschat-bot">
        <span class="pschat-avatar" aria-hidden="true">
          <svg viewBox="0 0 48 48"><path d="M14.5 7.5 C8.5 16 8.5 30 14.5 40.5 C20.5 36.5 22.6 29 22.6 24 C22.6 19 20.5 11.5 14.5 7.5 Z" fill="#e2c088"/><path d="M33.5 7.5 C39.5 16 39.5 30 33.5 40.5 C27.5 36.5 25.4 29 25.4 24 C25.4 19 27.5 11.5 33.5 7.5 Z" fill="#d0ab6b"/><ellipse cx="24" cy="25" rx="4.6" ry="11.5" fill="#9ccc65"/><ellipse cx="24" cy="22.5" rx="2" ry="5.5" fill="#c5e1a5" opacity="0.85"/></svg>
        </span>
        <div class="pschat-title"><b><?php echo e($psName); ?></b><span><i class="pschat-dot"></i><?php echo e($psOnline); ?></span></div>
      </div>
      <button class="pschat-x" type="button" aria-label="close">
        <svg class="pschat-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6 L18 18"/><path d="M18 6 L6 18"/></svg>
      </button>
    </header>

    <div class="pschat-body">
      <div class="pschat-msg pschat-msg--bot"><?php echo e($psWelcome); ?></div>
    </div>

    <?php if ($psChips): ?>
    <div class="pschat-chips" role="listbox">
      <?php foreach ($psChips as $pc): ?>
      <button class="pschat-chip" type="button"><?php echo e($pc); ?></button>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form class="pschat-form" autocomplete="off">
      <input class="pschat-input" type="text" maxlength="500" placeholder="<?php echo e($psPlaceholder); ?>">
      <button class="pschat-send" type="submit" aria-label="send">
        <svg class="pschat-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M21.5 3.5 L2.8 10.7 c-.8.3-.8 1.4 0 1.7 l4.6 1.5 1.8 5.5 c.25.75 1.2.9 1.7.3 l2.6-2.9 4.7 3.4 c.6.4 1.4.1 1.6-.6 L22.9 4.7 c.2-.8-.6-1.5-1.4-1.2 Z"/></svg>
      </button>
    </form>
  </section>
</div>
<script src="js/chat.js?v=12" defer></script>
<?php endif; ?>
