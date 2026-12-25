<?php /** admin/includes/footer.php — پایان قالب پنل */ ?>
    </main>
  </div>
</div>
<script>
// منوی موبایل / mobile sidebar toggle
(function () {
  var t = document.getElementById('sideToggle'),
      s = document.getElementById('adminSide'),
      o = document.getElementById('adminOverlay');
  if (t && s) {
    function setOpen(open) {
      s.classList.toggle('open', open);
      if (o) o.classList.toggle('open', open);
      document.body.classList.toggle('drawer-lock', open);
    }
    t.addEventListener('click', function () { setOpen(!s.classList.contains('open')); });
    if (o) o.addEventListener('click', function () { setOpen(false); });
    document.addEventListener('click', function (ev) {
      if (s.classList.contains('open') && !s.contains(ev.target) && ev.target !== t && !t.contains(ev.target)) {
        setOpen(false);
      }
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape') setOpen(false);
    });
  }
  // تأیید قبل از انجام عملیات حساس / confirm before risky actions
  document.querySelectorAll('.js-confirm').forEach(function (el) {
    el.addEventListener('click', function (ev) {
      if (!window.confirm(el.getAttribute('data-confirm') || 'مطمئن هستید؟')) {
        ev.preventDefault();
        ev.stopPropagation();
      }
    });
  });
})();
</script>
<?php if (!empty($adminPrint)) { echo '<script>window.addEventListener("load",function(){window.print();});</script>'; } ?>
<script src="../js/main.js?v=12" defer></script>
</body>
</html>
