<?php
// Adds this session's CSRF token to every POST the page makes: jQuery AJAX
// calls and ordinary form submits. Include it right after jQuery is loaded.
$__csrfTok = (string) ($_SESSION['csrf_token'] ?? '');
?>
<script>
(function () {
  var t = <?= json_encode($__csrfTok) ?>;
  if (!t) return;
  if (window.jQuery) {
    jQuery.ajaxPrefilter(function (o) {
      if (String(o.type || '').toUpperCase() !== 'POST') return;
      if (typeof FormData !== 'undefined' && o.data instanceof FormData) {
        if (!o.data.has('csrf_token')) o.data.append('csrf_token', t);
      } else if (typeof o.data === 'string' || o.data == null) {
        var d = o.data || '';
        if (!/(^|&)csrf_token=/.test(d)) o.data = d + (d ? '&' : '') + 'csrf_token=' + encodeURIComponent(t);
      }
    });
  }
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f || String(f.method || '').toLowerCase() !== 'post' || f.querySelector('input[name="csrf_token"]')) return;
    var i = document.createElement('input');
    i.type = 'hidden'; i.name = 'csrf_token'; i.value = t;
    f.appendChild(i);
  }, true);
})();
</script>
