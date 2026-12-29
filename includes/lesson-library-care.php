<?php
/**
 * "Read this first": one sentence that stands above a ready-made lesson note when the topic needs care in class.
 *
 * In the file of the notes: "care": "Read this first: ..." (at most 300 characters). A note without it, or with one that is not right,
 * is shown as every other note; lesson-library-index.php names the wrong ones. It is no part of the lesson: it never goes into the boxes of
 * a teacher's note. A teacher's own note finds it through lesson_note_origins, also while the library is switched off.
 * Only staff and management pages use this. Students and parents never see it.
 */
if (!function_exists('lib_care_said')) {
    define('LIB_CARE_MOST', 300);
    define('LIB_CARE_START', 'Read this first:');

    /** The "care" of a note in its file, or ''. $why: what is wrong with it, when there is one that cannot be used. */
    function lib_care_said(array $n, string &$why): string
    {
        $why = '';
        if (!array_key_exists('care', $n)) {
            return '';
        }
        $s = is_string($n['care']) ? trim(preg_replace('/\s+/u', ' ', $n['care']) ?? '') : '';
        if (!is_string($n['care'])) {
            $why = 'it is not text';
        } elseif (mb_strlen($s) > LIB_CARE_MOST) {
            $why = 'it is longer than ' . LIB_CARE_MOST . ' characters';
        } elseif (strpos($s, LIB_CARE_START) !== 0) {
            $why = 'it does not start with "' . LIB_CARE_START . '"';
        } elseif (!preg_match('/\p{L}/u', substr($s, strlen(LIB_CARE_START)))) { // nothing, or only dots
            $why = 'it says nothing';
        }
        return $why === '' ? $s : '';
    }

    /** The sentence of the ready-made note that a saved lesson note began as, or ''. */
    function lib_care_of(PDO $pdo, int $noteId): string
    {
        return lib_note(lib_origin_id($pdo, $noteId))['care'] ?? '';
    }

    /** Which of these saved lesson notes have a sentence: [note id => true]. One question to the database for the whole list. */
    function lib_care_which(PDO $pdo, array $noteIds): array
    {
        if (!$noteIds || !lib_ready($pdo)) {
            return [];
        }
        $st = $pdo->prepare('SELECT note_id, library_id FROM lesson_note_origins WHERE note_id IN (' . implode(',', array_fill(0, count($noteIds), '?')) . ')');
        $st->execute(array_map('intval', array_values($noteIds)));
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_KEY_PAIR) as $id => $from) {
            $p = lib_id_parts($from);
            if ($p && !empty(lib_index()[$p[0]]['notes'][$from][5])) {
                $out[(int) $id] = true;
            }
        }
        return $out;
    }

    // ------------------------------------------------------------ how it looks

    /** The box above the note, or nothing. The page needs lib_care_css() too. */
    function lib_care_html(string $care): string
    {
        return $care === '' ? '' : '<div class="lib-care" role="note"><span class="fe fe-alert-circle" aria-hidden="true"></span><p><strong>' . asg_h(LIB_CARE_START) . '</strong> ' . asg_h(ltrim(substr($care, strlen(LIB_CARE_START)))) . '</p></div>';
    }

    /** The small sign in a list. */
    function lib_care_sign(bool $has): string
    {
        return $has ? '<span class="lib-first"><span class="fe fe-alert-circle" aria-hidden="true"></span>Read first</span>' : '';
    }

    /**
     * Above the lesson note form. A saved note keeps the sentence of the note it began as ($fixed). On a new one it follows what the form
     * is filled with: another ready-made note, text that came back from this device, or the teacher's own words.
     */
    function lib_care_form(string $id, string $care, bool $fixed): string
    {
        if ($fixed) {
            return $care === '' ? '' : lib_care_css() . lib_care_html($care);
        }
        return lib_care_css() . '<div id="lnCare" data-id="' . asg_h($id) . '" aria-live="polite">' . lib_care_html($care) . '</div>' . <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
  var out = document.getElementById('lnCare'), form = document.getElementById('lnForm'), from = form.elements.library_id, now = out.dataset.id;
  window.rindaCare = function (id, html) {   /* filled in from the box of the form: the sentence stands right below that box */
    var box = document.getElementById('lnLib');
    now = id;
    if (box) box.after(out);
    out.innerHTML = html || '';
  };
  function look() {
    var id = from.value;
    if (id === now) return;
    now = id;
    out.innerHTML = '';
    if (id) fetch('lesson-library.php?care=' + encodeURIComponent(id), { credentials: 'same-origin' }).then(function (r) { return r.json(); })
      .then(function (d) { if (d.ok && now === id) out.innerHTML = d.care; }).catch(function () { /* the page of the saved note shows it */ });
  }
  form.addEventListener('input', look);
  look();
});
</script>
HTML;
    }

    /** Once on a page. */
    function lib_care_css(): string
    {
        static $done = false;
        if ($done) {
            return '';
        }
        $done = true;
        return <<<'HTML'
<style>
.lib-care{display:flex;align-items:flex-start;gap:.75rem;margin:0 0 1rem;padding:.875rem 1rem;border:1px solid var(--warn-line);border-radius:var(--r-lg);background:var(--warn-bg);color:var(--warn-text)}
.lib-care .fe{flex:none;font-size:1.25rem;line-height:1.5rem}.lib-care p{flex:1 1 0;min-width:0;margin:0;color:inherit;line-height:1.5rem;overflow-wrap:anywhere}.lib-care strong{color:inherit}
.lib-note .lib-care{margin:1rem 0 0}
.lib-first{display:inline-flex;align-items:center;gap:.25rem;margin:.25rem 0 0;padding:.125rem .5rem;border-radius:var(--r-full);background:var(--warn-bg);color:var(--warn-text);font-size:.75rem;line-height:1.125rem;font-weight:500;white-space:nowrap}
.rows>a>.lib-first{flex:none;margin:0}
@media print{.lib-care{border-color:#8a5a00;background:none;color:#000;break-inside:avoid}}
</style>
HTML;
    }
}
