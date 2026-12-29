<?php
/**
 * "Close my application" on the admissions form: answers typed since the last "Next" are not lost without a question.
 * The family saves them as they are (nothing has to be complete yet), closes without saving, or stays.
 */
require_once __DIR__ . '/application-form.php';

if (!function_exists('application_leave_save')) {
    /**
     * Saves the answers that were changed: only questions that are in $post. An answer that cannot be right (a birthday that has
     * not come yet) is left as it was. Returns the answers that were not saved: question => its words.
     */
    function application_leave_save(PDO $pdo, string $ref, array $questions, array $post, array $saved): array
    {
        $values = $wrong = [];
        foreach (array_intersect_key($questions, $post) as $name => $q) {
            if (!empty($post[$q[0] . '_none'])) {
                continue;
            }
            $q[3] = false; // may still be empty
            if (application_check($pdo, [$name => $q], [$name => $post[$name]], $saved)) {
                $wrong[$name] = rtrim($q[4] ?? $q[1], '?');
                continue;
            }
            $values += application_values([$name => $q], [$name => $post[$name]]);
        }
        if ($values) {
            application_store($pdo, $ref, $values);
        }
        return $wrong;
    }

    /** Put after public_page_bottom()'s form is on the page, or before it: it waits for the page. */
    function application_leave_js(): string
    {
        return <<<'HTML'
<style>
  .leave-ask { text-align: left; }
  .leave-ask:focus { outline: 0; }
  .leave-ask .app-nav { flex-wrap: wrap; justify-content: flex-start; margin-top: 1rem; }
  .leave-ask .btn { min-height: 48px; }
  @media (max-width: 767.98px) { .leave-ask .btn { flex: 1 0 100%; } }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('applicationForm'), leave = document.querySelector('.pub-leave');
  if (!form || !leave) return;
  var touched = {}, sure = false;
  ['input', 'change'].forEach(function (t) { form.addEventListener(t, function (e) { if (e.target.name) touched[e.target.name] = true; }); });
  function changed() {
    return form.hidden ? [] : [].filter.call(form.querySelectorAll('.form-control[data-was]'), function (el) {
      return touched[el.name] && !el.disabled && el.value.trim() !== el.dataset.was.trim();
    });
  }
  var box = document.createElement('div');
  box.className = 'leave-ask card'; box.hidden = true; box.tabIndex = -1;
  box.setAttribute('role', 'alertdialog'); box.setAttribute('aria-labelledby', 'leaveAsk');
  box.innerHTML = '<p id="leaveAsk"></p><div class="app-nav"><button type="button" class="btn btn-primary" data-do="save">Save and close</button>'
    + '<button type="button" class="btn btn-secondary" data-do="lose">Close without saving</button><button type="button" class="btn btn-secondary" data-do="stay">Stay here</button></div>';
  leave.parentNode.insertBefore(box, leave.nextSibling);
  var text = box.querySelector('#leaveAsk'), save = box.querySelector('[data-do="save"]'), lose = box.querySelector('[data-do="lose"]');
  function ask(t, canSave) {
    text.textContent = t; lose.textContent = canSave ? 'Close without saving' : 'Close'; save.hidden = !canSave; save.style.display = canSave ? '' : 'none'; save.disabled = false;
    box.hidden = false; leave.hidden = true; leave.style.display = 'none'; box.scrollIntoView({ block: 'center' }); box.focus({ preventScroll: true });
  }
  function close() { sure = true; leave.querySelector('button').click(); }
  leave.addEventListener('submit', function (e) {
    var n = changed().length;
    if (sure || !n) return;
    e.preventDefault();
    ask((n === 1 ? 'One answer is' : n + ' answers are') + ' not saved yet. Do you want to save before you close?', true);
  });
  box.addEventListener('click', function (e) {
    var d = e.target.getAttribute('data-do');
    if (d === 'stay') { box.hidden = true; leave.hidden = false; leave.style.display = ''; return; }
    if (d === 'lose') { close(); return; }
    if (d !== 'save' || save.disabled) return;
    save.disabled = true;
    var data = new FormData();
    data.set('csrf_token', window.CSRF_TOKEN || ''); data.set('leave', '1'); data.set('ref', form.querySelector('[name="ref"]').value);
    var sent = changed();
    sent.forEach(function (el) { data.set(el.name, el.value); });
    fetch(form.getAttribute('action'), { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': window.CSRF_TOKEN || '' } })
      .then(function (r) { return r.json(); }).then(function (r) {
        if (r.token) window.CSRF_TOKEN = r.token;
        if (!r.success) { ask(r.message || 'Your answers could not be saved. Please try again.', true); return; }
        if (r.not_saved && r.not_saved.length) {
          sent.forEach(function (el) { if (r.names.indexOf(el.name) < 0) el.dataset.was = el.value.trim(); });
          ask('Everything is saved, but not this, because it cannot be right: ' + r.not_saved.join(', ') + '. You can stay and correct it, or close.', false);
          return;
        }
        close();
      }).catch(function () { ask('Your answers could not be saved. Please check your connection and try again.', true); });
  });
});
</script>
HTML;
    }
}
