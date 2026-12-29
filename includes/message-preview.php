<?php
/**
 * "As one parent will see it": a message before it is sent, with the real names filled in, for one person who would get it.
 * The names, the email and the SMS come from the same functions as the sending itself. Nothing is sent and nothing is saved.
 *
 * Used by Messages > compose, Message a class and Message a parent. Each has a small page load-message-preview.php that
 * calls msg_preview_answer(); the button and the window come from msg_preview_button().
 */
require_once __DIR__ . '/message-send.php';

if (!function_exists('msg_preview_answer')) {
    /** The people this form would reach, as [audience, ids or null for everybody, $about], or a sentence why there are none. */
    function msg_preview_people(PDO $pdo, string $from, ?int $staffId)
    {
        $ints = static fn($v): array => array_values(array_filter(array_map('intval', array_filter(is_array($v) ? $v : [], 'is_scalar'))));
        if ($from === 'parent') {
            $pid = (int) (is_scalar($_POST['parent_id'] ?? null) ? $_POST['parent_id'] : 0);
            if ($pid < 1 || ($staffId !== null && !msg_teacher_has_parent($pdo, $staffId, $pid))) {
                return 'You can only message parents of pupils in your classes or subjects.';
            }
            return ['parents', [$pid], msg_parent_about($pdo, $pid, $staffId)];
        }
        if ($from === 'class') {
            $picked = array_values(array_intersect($ints($_POST['class_ids'] ?? []), array_map('intval', array_keys(msg_classes($pdo, $staffId)))));
            if (!$picked) {
                return 'Choose a class first.';
            }
            return ['parents', msg_class_parent_ids($pdo, $picked), msg_about(['class_ids' => $picked])];
        }
        $audience = is_string($_POST['audience'] ?? null) ? $_POST['audience'] : '';
        if (!isset(MESSAGE_AUDIENCES[$audience])) {
            return 'Choose who the message is for.';
        }
        if (($_POST['whom'] ?? 'all') === 'all') {
            return [$audience, null, null];
        }
        $ids = $ints($_POST['recipients'] ?? []);
        if ($audience !== 'parents') {
            return $ids ? [$audience, $ids, null] : 'Choose who gets the message first.';
        }
        $about = msg_about_posted($_POST['about'] ?? '');
        if ($classIds = $ints($_POST['class_ids'] ?? [])) { // a planned message to whole classes
            $in = msg_class_parent_ids($pdo, $classIds);
            foreach ($in as $pid) {
                $about['child_classes'][$pid] = array_merge($about['child_classes'][$pid] ?? [], $classIds);
            }
            $ids = array_values(array_unique(array_merge($ids, $in)));
        }
        return $ids ? ['parents', $ids, msg_about($about)] : 'Choose who gets the message first.';
    }

    /** Answers load-message-preview.php with JSON. $from: 'compose', 'class' or 'parent'. $staffId: a teacher sees only parents of their own classes. */
    function msg_preview_answer(PDO $pdo, array $SCH, string $from, ?int $staffId, string $sender = ''): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $say = static function (array $a): void {
            echo json_encode($a, JSON_INVALID_UTF8_SUBSTITUTE);
            exit;
        };
        $csrf = (string) ($_SESSION['csrf_token'] ?? '');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $csrf === '' || !hash_equals($csrf, is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')) {
            http_response_code(419);
            $say(['success' => false, 'message' => 'You were away for a while. Reload the page and try again.']);
        }
        try {
            $say(msg_preview($pdo, $SCH, $from, $staffId, $sender));
        } catch (Throwable $e) {
            error_log('message preview: ' . $e->getMessage());
            $say(['success' => false, 'message' => 'The preview could not be made. Please try again.']);
        }
    }

    function msg_preview(PDO $pdo, array $SCH, string $from, ?int $staffId, string $sender): array
    {
        $no = static fn(string $m): array => ['success' => false, 'message' => $m];
        $text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
        $subject = mb_substr(trim((string) preg_replace('/[\r\n]+/', ' ', $text('subject'))), 0, 255);
        $body = mb_substr(trim($from === 'compose' ? $text('content') : $text('message')), 0, $from === 'parent' ? 10000 : 20000);
        if ($subject === '' && $body === '') {
            return $no('Write the message first, then look at it here.');
        }
        $to = msg_preview_people($pdo, $from, $staffId);
        if (is_string($to)) {
            return $no($to);
        }
        [$audience, $ids, $about] = $to;
        if (($bad = msg_unknown_error($subject . "\n" . $body, $audience, 'Take the word out, or use one from the list.')) !== '') {
            return $no($bad);
        }
        $one = MESSAGE_AUDIENCES[$audience]['singular'];
        $all = message_recipients($pdo, $audience, $ids);
        if (!$all && $from === 'parent') { // a closed parent account still gets a message written to that one parent
            $st = $pdo->prepare("SELECT id, CONCAT(firstName, ' ', lastName) AS name, email, phoneNumber AS phone FROM parents WHERE id = ?");
            $st->execute($ids);
            $all = $st->fetchAll(PDO::FETCH_ASSOC);
        }
        if (!$all) {
            return $no('Nobody would get this message: no active ' . strtolower(MESSAGE_AUDIENCES[$audience]['label']) . ' found.');
        }
        $q = trim($text('q'));
        $list = $q === '' ? $all : array_values(array_filter($all, static fn($p) => mb_stripos((string) $p['name'], $q) !== false));
        $want = (int) $text('person');
        $me = null;
        foreach ($list as $p) {
            if ((int) $p['id'] === $want) {
                $me = $p;
            }
        }
        $me = $me ?? ($list[0] ?? null);
        $people = ['total' => count($all), 'found' => count($list), 'people' => array_map(static fn($p) => [(int) $p['id'], (string) $p['name']], array_slice($list, 0, 200))];
        if (!$me) {
            return ['success' => true, 'one' => $one] + $people;
        }
        [$me] = msg_people_fields($pdo, $audience, [$me], $about);
        $school = (string) (($SCH['name'] ?? '') ?: 'the school');
        $title = msg_merge($subject, $me, $school);
        $words = msg_merge($body, $me, $school);
        if ($from === 'parent') {
            $title = mb_substr($title, 0, 255);
        }

        $chosen = $from === 'compose' ? (array) ($_POST['channels'] ?? []) : array_keys(array_filter(['email' => !empty($_POST['email']), 'sms' => !empty($_POST['sms']), 'whatsapp' => !empty($_POST['whatsapp'])]));
        $off = $audience === 'parents' ? array_map(static fn($v) => !$v, msg_prefs($pdo, [(int) $me['id']])[(int) $me['id']] ?? []) : [];
        $phone = chan_phone((string) ($me['phone'] ?? ''));
        $why = static function (string $way, string $label, bool $ready, bool $reach, string $missing) use ($chosen, $off, $one): string {
            if (!$ready) {
                return $label . ' is not set up yet, so none is sent.';
            }
            if (!in_array($way, $chosen, true)) {
                return $label . ' is not ticked, so none is sent.';
            }
            return !empty($off[$way]) ? "This $one turned $label off, so none is sent to them." : ($reach ? '' : $missing);
        };

        // The email exactly as it is built for sending, with the logo put in the page instead of attached
        [$parts, ] = msg_email_parts($SCH, $audience, $title, $words, (string) $me['name'], []);
        $logo = email_logo_bytes();
        $style = $audience === 'students' || $from !== 'compose' || $text('sms_style') === 'full' ? 'full' : 'short';
        $sms = sms_text($style, $school, $title, $words, msg_read_at($audience, $SCH));
        $long = $style === 'full' && mb_strlen($sms) >= 1530;
        $n = mb_strlen($sms);
        $pages = sms_pages($sms);
        $box = $audience === 'students' ? '' : ($audience === 'parents' ? 'parent portal' : 'staff portal');
        return ['success' => true, 'one' => $one, 'id' => (int) $me['id'], 'name' => (string) $me['name'], 'title' => $title, 'text' => $words,
            'from' => $from === 'compose' ? $school : $sender,
            'inbox' => $box === '' ? '' : "In the $box, under Messages. The notice on their phone only says that there is a message.",
            'email' => ['html' => email_render($parts, email_brand([]), $logo ? 'data:image/jpeg;base64,' . base64_encode($logo) : ''), 'subject' => $title, 'to' => (string) ($me['email'] ?? ''),
                'no' => $why('email', 'Email', true, (bool) filter_var((string) ($me['email'] ?? ''), FILTER_VALIDATE_EMAIL), "This $one has no email address, so none is sent to them.")],
            'sms' => ['text' => $sms, 'size' => $n . ($n === 1 ? ' character' : ' characters') . ', ' . $pages . ($pages === 1 ? ' part' : ' parts'),
                'more' => $long ? 'The message is longer than an SMS can be. The end is cut off.' : (preg_match('/[^\x00-\x7F]/', $sms) ? 'Special characters (like ₦ or an emoji) make an SMS use more parts.' : ($pages > 1 && preg_match('/[\[\]{}~^|\\\\]/', $sms) ? 'Signs like [ and ] take the room of two characters.' : '')),
                'no' => $why('sms', 'SMS', sms_configured(), $phone !== '', "This $one has no phone number that works, so none is sent to them.")],
            'whatsapp' => wa_configured() ? ['text' => wa_param($words), 'no' => $why('whatsapp', 'WhatsApp', true, $phone !== '', "This $one has no phone number that works, so none is sent to them.")] : null,
        ] + $people;
    }

    /** The button. $form: the id of the form; put it beside Send. The window is made by the script that comes with it. */
    function msg_preview_button(string $form, string $one = 'parent', string $class = 'btn btn-outline-secondary'): string
    {
        $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        return '<button type="button" class="' . $e($class) . '" id="msgPreviewBtn" data-form="' . $e($form) . '" data-one="' . $e($one) . '"><span class="fe fe-eye mr-1" aria-hidden="true"></span> See it as one ' . $e($one) . '</button>'
            . '<script>' . msg_preview_script() . '</script>';
    }

    function msg_preview_script(): string
    {
        return <<<'JS'
(function () {
  var btn = document.getElementById('msgPreviewBtn'), form = document.getElementById(btn.getAttribute('data-form')), one = btn.getAttribute('data-one'), box, turn = 0, timer, last = '';
  function el(tag, cls, text) { var x = document.createElement(tag); if (cls) { x.className = cls; } if (text != null) { x.textContent = text; } return x; }
  function make() {
    box = el('div', 'modal fade'); box.id = 'msgPreview'; box.tabIndex = -1; box.setAttribute('role', 'dialog'); box.setAttribute('aria-labelledby', 'msgPreviewT');
    box.innerHTML = '<div class="modal-dialog modal-lg" role="document"><div class="modal-content"><div class="modal-header"><h2 class="modal-title" id="msgPreviewT"></h2><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>'
      + '<div class="modal-body"><div class="form-row mb-2" id="mpWho"><div class="col-sm-6 mb-2 d-none" id="mpFind"><label for="mpQ">Find a name</label><input type="search" class="form-control" id="mpQ" autocomplete="off"></div><div class="col-sm-6 mb-2"><label for="mpOne"></label><select class="custom-select" id="mpOne"></select></div></div><div id="mpOut" aria-live="polite"></div></div></div></div>';
    document.body.appendChild(box);
    box.querySelector('#msgPreviewT').textContent = 'As one ' + one + ' will see it';
    box.querySelector('label[for=mpOne]').textContent = one.charAt(0).toUpperCase() + one.slice(1);
    box.querySelector('#mpOne').addEventListener('change', function () { load(this.value); });
    box.querySelector('#mpQ').addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { load(''); }, 350); });
  }
  function part(title, note) {
    var s = el('section', 'mb-4'); s.appendChild(el('h3', 'h6 mb-1', title));
    if (note) { s.appendChild(el('p', 'small text-muted mb-2', note)); }
    return s;
  }
  function paper(text) { var p = el('div', 'border rounded p-3', text); p.style.cssText = 'white-space:pre-wrap;overflow-wrap:anywhere;background:var(--surface-2)'; return p; }
  function show(r) {
    var out = box.querySelector('#mpOut'), sel = box.querySelector('#mpOne'); out.textContent = '';
    if (!r.success) {
      out.appendChild(el('div', 'alert alert-warning mb-0', r.message || 'The preview could not be made. Please try again.'));
      if (r.redirect_url) { var a = el('a', 'btn btn-primary mt-2', 'Sign in again'); a.href = r.redirect_url; out.appendChild(a); }
      box.querySelector('#mpWho').classList.toggle('d-none', !sel.options.length); return;
    }
    box.querySelector('#mpWho').classList.toggle('d-none', r.total < 2);
    if (r.total > 20) { box.querySelector('#mpFind').classList.remove('d-none'); }
    sel.textContent = '';
    r.people.forEach(function (p) { var o = el('option', '', p[1]); o.value = p[0]; o.selected = p[0] === r.id; sel.appendChild(o); });
    if (r.found > r.people.length) { var m = el('option', '', 'And ' + (r.found - r.people.length) + ' more: type a name to find them'); m.disabled = true; sel.appendChild(m); }
    if (!r.id) { out.appendChild(el('p', 'text-muted mb-0', 'Nobody with that name gets this message.')); return; }
    var s, f;
    if (r.inbox) {
      s = part('Message', r.inbox); f = paper(''); f.appendChild(el('strong', 'd-block', r.title || '(no title yet)')); f.appendChild(el('small', 'd-block text-muted mb-2', 'From ' + r.from)); f.appendChild(document.createTextNode(r.text)); s.appendChild(f);
      var files = []; Array.prototype.forEach.call(form.querySelectorAll('input[type=file]'), function (i) { Array.prototype.forEach.call(i.files || [], function (x) { files.push(x.name); }); });
      Array.prototype.forEach.call(form.querySelectorAll('input[name="keep_attachments[]"]:checked'), function (i) { files.push(i.parentNode.textContent.trim().replace(/^Keep /, '')); });
      if (files.length) { s.appendChild(el('p', 'small mt-2 mb-0', 'With: ' + files.join(', '))); }
      out.appendChild(s);
    }
    s = part('Email', r.email.no || 'To ' + r.email.to + '. Subject: ' + r.email.subject); f = document.createElement('iframe');
    f.setAttribute('sandbox', ''); f.title = 'The email'; f.style.cssText = 'width:100%;height:420px;border:1px solid var(--border);border-radius:var(--r-md);background:#fff'; f.srcdoc = r.email.html; s.appendChild(f); out.appendChild(s);
    s = part('SMS', r.sms.no); s.appendChild(paper(r.sms.text)); s.appendChild(el('p', 'small mt-2 mb-0', r.sms.size + '. ' + r.sms.more)); out.appendChild(s);
    if (r.whatsapp) { s = part('WhatsApp', r.whatsapp.no || 'Your approved WhatsApp message, with this text in it.'); s.appendChild(paper(r.whatsapp.text)); out.appendChild(s); }
    out.appendChild(el('p', 'small text-muted mb-0', 'Nothing was sent.'));
  }
  function load(person) {
    var d = new FormData(form), mine = ++turn; d.delete('attachments[]'); d.append('person', person || ''); d.append('q', box.querySelector('#mpQ').value); last = person || last;
    fetch('load-message-preview.php', { method: 'POST', body: d, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (x) { return x.json(); }).catch(function () { return { success: false, message: 'The preview could not be made. Check your connection and try again.' }; })
      .then(function (r) { if (mine === turn) { show(r); } });
  }
  btn.addEventListener('click', function () {
    if (!box) { make(); }
    box.querySelector('#mpOut').textContent = 'Loading…'; box.querySelector('#mpQ').value = '';
    load(last); window.jQuery(box).modal('show');
  });
})();
JS;
    }
}
