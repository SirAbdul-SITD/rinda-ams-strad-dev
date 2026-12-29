<?php
// What is kept beside an application: which document each uploaded file is, the day of the interview,
// that the family got its email, and the student the application became. The tables applications and
// application_uploads are not changed. Without the two tables below everything reads as "nothing kept".

require_once __DIR__ . '/application-form.php';

if (!function_exists('application_extra_ensure')) {
    /** Makes the two tables when they are first needed. Never call it inside a transaction. */
    function application_extra_ensure(PDO $pdo): bool
    {
        static $ok = null;
        if ($ok === null) {
            try {
                $pdo->query('SELECT upload_id FROM application_document_kinds LIMIT 1')->fetchAll();
                $pdo->query('SELECT student_id FROM application_extra LIMIT 1')->fetchAll();
                return $ok = true; // both are there, also when this database account may not make tables
            } catch (PDOException $e) {
                // not yet: made below
            }
            if ($pdo->inTransaction()) {
                return false; // making a table would end the transaction
            }
            try {
                $pdo->exec("CREATE TABLE IF NOT EXISTS application_document_kinds (
                    upload_id INT NOT NULL PRIMARY KEY,
                    kind VARCHAR(30) NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
                $pdo->exec("CREATE TABLE IF NOT EXISTS application_extra (
                    ref VARCHAR(190) NOT NULL PRIMARY KEY,
                    interview_at DATETIME NULL,
                    interview_note VARCHAR(300) NOT NULL DEFAULT '',
                    interview_by VARCHAR(150) NOT NULL DEFAULT '',
                    sent_mail_at DATETIME NULL,
                    student_id INT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
                $ok = true;
            } catch (PDOException $e) {
                error_log('application_extra_ensure: ' . $e->getMessage());
                $ok = false;
            }
        }
        return $ok;
    }

    /** What is kept beside one application ([] when nothing is). */
    function application_extra(PDO $pdo, string $ref): array
    {
        try {
            $st = $pdo->prepare('SELECT * FROM application_extra WHERE ref = ?');
            $st->execute([$ref]);
            return $st->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            return []; // no table yet
        }
    }

    /** "30 Nov 2026, 10:00am" */
    function application_interview_words(?string $at): string
    {
        return $at ? date('j M Y, g:ia', strtotime($at)) : '';
    }

    // ---------- Documents ----------

    /** The files sent for an application, oldest first: [id, filename, create_datetime, kind, name]. */
    function application_documents(PDO $pdo, string $ref): array
    {
        $st = $pdo->prepare('SELECT id, filename, create_datetime FROM application_uploads WHERE ref = ? ORDER BY id');
        $st->execute([$ref]);
        $docs = $st->fetchAll(PDO::FETCH_ASSOC);
        $kinds = [];
        if ($docs) {
            try {
                $st = $pdo->prepare('SELECT k.upload_id, k.kind FROM application_document_kinds k JOIN application_uploads u ON u.id = k.upload_id WHERE u.ref = ?');
                $st->execute([$ref]);
                $kinds = $st->fetchAll(PDO::FETCH_KEY_PAIR);
            } catch (PDOException $e) {
                // no table yet: files from before
            }
        }
        foreach ($docs as &$d) {
            $d['kind'] = (string) ($kinds[$d['id']] ?? '');
            $d['name'] = application_document_kinds()[$d['kind']][0] ?? '';
        }
        return $docs;
    }

    /** Keeps which document a file is. */
    function application_document_kind_save(PDO $pdo, int $uploadId, string $kind): void
    {
        if ($uploadId > 0 && isset(application_document_kinds()[$kind]) && application_extra_ensure($pdo)) {
            try {
                $pdo->prepare('INSERT IGNORE INTO application_document_kinds (upload_id, kind) VALUES (?, ?)')->execute([$uploadId, $kind]);
            } catch (PDOException $e) {
                error_log('application document kind: ' . $e->getMessage()); // the file itself is saved
            }
        }
    }

    /** The documents this school asks for: [kind => 'must' | 'ask']. */
    function application_documents_asked(PDO $pdo, array $SCH): array
    {
        $rules = application_rules($pdo, $SCH);
        $out = [];
        foreach (application_document_kinds() as $kind => $_) {
            if (($rules["doc_$kind"] ?? 'ask') !== 'no') {
                $out[$kind] = $rules["doc_$kind"] ?? 'ask';
            }
        }
        return $out;
    }

    /** Names of the required documents that have not been sent: [kind => name]. */
    function application_documents_missing(PDO $pdo, array $SCH, string $ref): array
    {
        $must = array_filter(application_documents_asked($pdo, $SCH), static fn($v) => $v === 'must');
        if (!$must || !application_extra_ensure($pdo)) { // names cannot be kept on this database: nobody may be stopped for them
            return [];
        }
        $sent = $ref === '' ? [] : array_column(application_documents($pdo, $ref), 'kind');
        return array_map(static fn($kind) => $kind[0], array_diff_key(array_intersect_key(application_document_kinds(), $must), array_flip($sent)));
    }

    /**
     * What is wrong with the kind a file is sent as, or ''. $isPicture: judged by its content.
     * An upload that names no kind (a page opened before the update) is still taken.
     */
    function application_document_refusal(PDO $pdo, array $SCH, string $kind, bool $isPicture): string
    {
        if ($kind === '') {
            return '';
        }
        if (!isset(application_documents_asked($pdo, $SCH)[$kind])) {
            return 'The school does not ask for this document. Please open the page again.';
        }
        return application_document_kinds()[$kind][2] === 'picture' && !$isPicture ? 'Please send a picture here (JPG or PNG), not a document.' : '';
    }

    /**
     * One place for each document, with what was sent already, and the script that sends the files.
     * $url: the page that saves a file. $fields: sent along with every file (reference, session token).
     */
    function application_documents_html(PDO $pdo, array $SCH, string $ref, string $url, array $fields, bool $word = false): string
    {
        $h = 'application_h';
        $sent = [];
        $before = 0; // sent before the documents had names
        foreach ($ref === '' ? [] : application_documents($pdo, $ref) as $d) {
            if ($d['kind'] === '') {
                $before++;
            } else {
                $sent[$d['kind']][] = $d;
            }
        }
        $asked = application_documents_asked($pdo, $SCH);
        $out = $before ? '<p><strong>' . ($before === 1 ? '1 document has' : "$before documents have") . ' been sent already.</strong> You do not need to send ' . ($before === 1 ? 'it' : 'them') . ' again.</p>' : '';
        $out .= '<ul class="app-files" data-url="' . $h($url) . '" data-fields="' . $h(json_encode($fields)) . '">';
        foreach ($asked + array_fill_keys(array_keys($sent), 'ask') as $kind => $rule) {
            [$name, $more, $picture] = application_document_kinds()[$kind];
            $rows = '';
            foreach ($sent[$kind] ?? [] as $d) {
                $rows .= '<li>Sent ' . $h(date('j M Y', strtotime((string) $d['create_datetime']))) . ' (' . $h(strtoupper(pathinfo((string) $d['filename'], PATHINFO_EXTENSION))) . ')</li>';
            }
            $accept = $picture ? 'image/*' : 'image/*,application/pdf' . ($word ? ',.doc,.docx' : '');
            $out .= '<li class="app-file' . ($rows !== '' ? ' is-sent' : '') . '" id="doc_' . $kind . '" data-kind="' . $kind . '"' . ($rule === 'must' ? ' data-must="1"' : '') . ' tabindex="-1">'
                . '<div class="app-file-main"><strong>' . $h($name) . ($rule === 'must' ? ' *' : '') . '</strong>' . ($more !== '' ? '<small>' . $h($more) . '</small>' : '')
                . '<ul class="app-file-sent">' . $rows . '</ul><div class="app-file-msg" role="status"></div></div>'
                . (isset($asked[$kind]) ? '<label class="btn btn-secondary app-file-pick"><input type="file" accept="' . $accept . '"' . (in_array($kind, ['parent_photo', 'parent_id', 'other'], true) ? ' multiple' : '') . ' aria-label="' . $h($name) . '"><span>' . ($rows !== '' ? 'Send another' : 'Choose file') . '</span></label>' : '') . '</li>';
        }
        return $out . '</ul><p class="text-muted mt-2">Pictures' . ($word ? ', PDF or Word' : ' or PDF') . ' files, up to 15 MB each. Each file is sent as soon as you choose it. Sent a wrong one? Send the right one in the same place.</p>'
            . application_documents_css() . application_documents_js();
    }

    function application_documents_css(): string
    {
        return <<<'HTML'
<style>
  .app-files, .app-file-sent { list-style: none; margin: 0; padding: 0; }
  .app-files > .app-file { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem 1rem; padding: .875rem 0; border-top: 1px solid var(--border); outline-offset: 4px; }
  .app-files > .app-file:first-child { border-top: 0; }
  .app-file-main { flex: 1 1 14rem; min-width: 0; }
  .app-file-main strong, .app-file-main small { display: block; }
  .app-file-main small { color: var(--text-2); }
  .app-file-sent li { color: var(--ok-text); font-size: .875rem; font-weight: 500; }
  .app-file-sent li::before { content: "\2713"; margin-right: .375rem; }
  .app-file-msg { font-size: .875rem; color: var(--text-2); }
  .app-file-msg.is-bad { color: var(--bad-text); font-weight: 500; }
  .app-files .app-file-pick { position: relative; flex: 0 0 auto; min-width: 8.5rem; min-height: 44px; margin: 0; cursor: pointer; }
  .app-file-pick input { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; font-size: 0; }
  .app-file-pick:focus-within { outline: 2px solid var(--accent); outline-offset: 2px; }
  .app-file.is-busy .app-file-pick { opacity: .5; pointer-events: none; }
  @media (max-width: 479.98px) { .app-files .app-file-pick { flex: 1 1 100%; } }
</style>
HTML;
    }

    function application_documents_js(): string
    {
        return <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.app-files').forEach(function (list) {
    if (list.dataset.on) return;
    list.dataset.on = '1';
    var line = Promise.resolve(); // one file at a time
    window.APPLICATION_UPLOADS = 0;
    list.addEventListener('change', function (e) {
      var box = e.target.closest('.app-file'), files = [].slice.call(e.target.files || []);
      if (!box || !files.length) return;
      e.target.value = '';
      files.forEach(function (f) { window.APPLICATION_UPLOADS++; line = line.then(function () { return send(box, f); }).then(function () { window.APPLICATION_UPLOADS--; }); });
    });
    function send(box, file) {
      var msg = box.querySelector('.app-file-msg');
      function say(t, bad) { msg.textContent = t; msg.classList.toggle('is-bad', !!bad); }
      return new Promise(function (ok) {
        if (file.size > 15 * 1024 * 1024) { say(file.name + ' is too large. The largest allowed is 15 MB.', true); ok(); return; }
        box.classList.add('is-busy');
        say('Sending ...');
        var data = new FormData(), fields = JSON.parse(list.dataset.fields || '{}');
        if (!fields.ref) { var typed = document.querySelector('#applicationForm input[name="ref"]'); if (typed) fields.ref = typed.value; }
        Object.keys(fields).forEach(function (k) { data.append(k, fields[k]); });
        data.append('kind', box.dataset.kind);
        data.append('file', file);
        var x = new XMLHttpRequest();
        x.open('POST', list.dataset.url);
        x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        x.upload.onprogress = function (p) { if (p.lengthComputable && p.total) say('Sending ... ' + Math.round(p.loaded / p.total * 100) + '%'); };
        x.onload = function () {
          var r = null;
          try { r = JSON.parse(x.responseText); } catch (e) { }
          box.classList.remove('is-busy');
          if (r && r.success) {
            var li = document.createElement('li');
            li.textContent = 'Sent: ' + file.name;
            box.querySelector('.app-file-sent').appendChild(li);
            box.classList.add('is-sent');
            box.querySelector('.app-file-pick span').textContent = 'Send another';
            say('');
          } else say((r && r.message) || (x.status === 413 ? 'This file is too large for the server. Please choose a smaller one.' : 'The file could not be sent. Please try again.'), true);
          ok();
        };
        x.onerror = function () { box.classList.remove('is-busy'); say('The file could not be sent. Please check your connection and try again.', true); ok(); };
        x.send(data);
      });
    }
  });
});
window.addEventListener('beforeunload', function (e) { if (window.APPLICATION_UPLOADS > 0) { e.preventDefault(); e.returnValue = ''; } });
</script>
HTML;
    }

    // ---------- After admission ----------

    /** The student an admitted application became: kept since the update, else the one student with the same name and date of birth. 0 = not known. */
    function application_student(PDO $pdo, array $app): int
    {
        $id = (int) (application_extra($pdo, (string) $app['ref'])['student_id'] ?? 0);
        if ($id > 0) {
            $st = $pdo->prepare('SELECT id FROM students WHERE id = ?');
            $st->execute([$id]);
            return (int) $st->fetchColumn();
        }
        if (empty($app['student_dob'])) {
            return 0;
        }
        $st = $pdo->prepare('SELECT id FROM students WHERE LOWER(TRIM(firstName)) = LOWER(TRIM(?)) AND LOWER(TRIM(lastName)) = LOWER(TRIM(?)) AND dob = ? LIMIT 2');
        $st->execute([(string) $app['student_firstName'], (string) $app['student_lastName'], (string) $app['student_dob']]);
        $ids = $st->fetchAll(PDO::FETCH_COLUMN);
        return count($ids) === 1 ? (int) $ids[0] : 0;
    }

    /** The newest passport photo of the child among the files, or null. */
    function application_photo(array $docs): ?array
    {
        foreach (array_reverse($docs) as $d) {
            if ($d['kind'] === 'photo' && is_file(__DIR__ . '/../application/uploads/' . basename((string) $d['filename']))) {
                return $d;
            }
        }
        return null;
    }
}
