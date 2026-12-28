<?php
// Adds this session's CSRF token to every POST the page makes: jQuery AJAX
// calls, fetch() calls and ordinary form submits. Include it right after
// jQuery is loaded. Handlers check it with csrf_ok() from student/csrf-check.php.
$__csrfTok = (string) ($_SESSION['csrf_token'] ?? '');
?>
<script>
(function () {
  var t = <?= json_encode($__csrfTok) ?>;
  if (!t) return;
  window.CSRF_TOKEN = window.CSRF_TOKEN || t;
  if (window.jQuery) {
    jQuery.ajaxPrefilter(function (o) {
      if (String(o.type || o.method || '').toUpperCase() !== 'POST') return;
      if (typeof FormData !== 'undefined' && o.data instanceof FormData) {
        if (!o.data.has('csrf_token')) o.data.append('csrf_token', t);
      } else if (typeof o.data === 'string' || o.data == null) {
        var d = o.data || '';
        if (!/(^|&)csrf_token=/.test(d)) o.data = d + (d ? '&' : '') + 'csrf_token=' + encodeURIComponent(t);
      }
    });
  }
  if (window.fetch) {
    var origFetch = window.fetch;
    window.fetch = function (input, init) {
      if (init && String(init.method || '').toUpperCase() === 'POST') {
        var b = init.body;
        if (typeof FormData !== 'undefined' && b instanceof FormData) {
          if (!b.has('csrf_token')) b.append('csrf_token', t);
        } else if (typeof URLSearchParams !== 'undefined' && b instanceof URLSearchParams) {
          if (!b.has('csrf_token')) b.append('csrf_token', t);
        } else if (b == null || typeof b === 'string') {
          var isJson = /^\s*[\[{]/.test(b || '');
          if (!isJson && !/(^|&)csrf_token=/.test(b || '')) init.body = (b || '') + (b ? '&' : '') + 'csrf_token=' + encodeURIComponent(t);
        }
      }
      return origFetch.apply(this, arguments);
    };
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
