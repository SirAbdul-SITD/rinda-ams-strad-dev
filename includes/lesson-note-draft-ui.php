<?php
/**
 * What the lesson-note pages show about notes that save by themselves (rules: includes/lesson-note-draft.php,
 * the page's script: ui/note-draft.js).
 */
if (!function_exists('lnd_ui_who')) {
    /** Marks this account's text on a device: another person on the same phone, or another school, has another mark. */
    function lnd_ui_who(array $v): string
    {
        return substr(hash('sha256', __DIR__ . '|staff|' . (int) $v['id']), 0, 16);
    }

    function lnd_ui_when(string $at): string
    {
        $t = strtotime($at);
        return (date('Y-m-d', $t) === date('Y-m-d') ? 'today' : date('j M Y', $t)) . ' at ' . date('g:i a', $t);
    }

    /** On every lesson-note page of a teacher: sends text that is still on this device. */
    function lnd_ui_script(array $v): string
    {
        return $v['kind'] !== 'staff' ? '' : '<div id="lnKeep" hidden data-url="draft-lesson-note.php" data-who="' . lnd_ui_who($v) . '" data-token="' . asg_h(ln_ui_csrf()) . '"></div>' . form_script('note-draft');
    }

    /**
     * What the form opens with: ['draft' => row or null, 'key', 'was', 'banner'].
     * ?draft=<key> goes on with that text; a note opened to edit goes on with the newest text typed for it (not with ?fresh=1).
     */
    function lnd_ui_open(PDO $pdo, array $v, ?array $n): array
    {
        $me = (int) $v['id'];
        $key = is_string($_GET['draft'] ?? null) ? $_GET['draft'] : '';
        $d = $key !== '' ? lnd_get($pdo, $key, $me) : null;
        if (!$d && $n && !isset($_GET['fresh'])) {
            $d = lnd_list($pdo, $me, (int) $n['id'])[0] ?? null;
        }
        $was = $n ? lnd_mark($n) : '';
        $b = [];
        if ($key !== '' && (!$d || $d['draft_key'] !== $key)) {
            $b[] = 'That text is not here any more. It was saved or thrown away.';
        }
        if ($d) {
            $b[] = 'This is what you typed ' . asg_h(lnd_ui_when((string) $d['updated_at'])) . '. ' . ($n ? 'It is not in the lesson note yet: press Save draft or submit it.' : 'It is not a lesson note yet: save it when you are ready.')
                . ($n ? ' <a href="' . asg_h($v['self'] . '?edit=' . (int) $n['id'] . '&fresh=1') . '">Open the saved note instead</a>' : '');
            if ($n && $d['base'] !== $was) {
                $b[] = '<strong>The lesson note was changed in another window after this was typed.</strong> <a href="' . asg_h($v['self'] . '?id=' . (int) $n['id']) . '" target="_blank" rel="noopener">See the saved note</a>. If you save now, the text below takes its place.';
            }
        }
        return ['draft' => $d, 'key' => $d ? $d['draft_key'] : lnd_key(), 'was' => $was,
            'banner' => $b ? '<div class="alert alert-info">' . implode('<br>', $b) . '</div>' : ''];
    }

    /** The hidden boxes of the form. */
    function lnd_ui_hidden(array $o): string
    {
        $d = $o['draft'];
        return '<input type="hidden" name="draft_key" value="' . asg_h($o['key']) . '"><input type="hidden" name="was" value="' . asg_h($o['was']) . '">'
            . '<input type="hidden" name="ver" value="' . (int) ($d['ver'] ?? 0) . '"><input type="hidden" name="tab" value=""><input type="hidden" name="seq" value="0">'
            . '<span hidden id="lnOpened" data-tab="' . asg_h($d['tab'] ?? '') . '" data-seq="' . (int) ($d['seq'] ?? 0) . '" data-at="' . ($d ? asg_h(lnd_ui_when((string) $d['updated_at'])) : '') . '"></span>';
    }

    /** The sign beside the Save buttons. */
    function lnd_ui_sign(): string
    {
        return '<style>
  #lnForm .form-actions{align-items:center;margin-top:0;gap:.5rem}
  .ln-sign{flex:1 1 16rem;min-width:0;margin:0;text-align:left;font-size:.875rem;color:var(--text-2);line-height:1.35}
  .ln-sign strong{display:block;color:var(--text)}.ln-sign.is-ok strong{color:var(--ok-text)}.ln-sign.is-bad strong{color:var(--bad-text)}
  @media (max-width:767.98px){.ln-sign{flex:1 1 100%}.ln-sign small{display:none}.ln-sign.is-bad small{display:block}#lnForm .form-actions .btn{min-height:44px;margin:0!important;white-space:normal;padding:.25rem .5rem}#lnForm .form-actions{margin:0;padding:.5rem 1rem}#lnForm{overflow:visible}}
</style><p class="ln-sign" id="lnSign" role="status"><strong>What you type is saved by itself</strong><small>As your own draft. The school sees it only when you submit it.</small></p>';
    }

    /** "Not finished": text that is not in a lesson note yet, above the teacher's own list. */
    function lnd_ui_list(PDO $pdo, array $v): string
    {
        if ($v['kind'] !== 'staff' || !($rows = lnd_list($pdo, (int) $v['id']))) {
            return '';
        }
        $names = [];
        foreach (asg_subjects($pdo, (int) $v['id']) as $s) {
            $names[(int) $s['id']] = trim((string) $s['subject']) . ' · ' . trim((string) $s['class']);
        }
        $h = '<section class="block" id="lnOpen"><header class="block-head"><h2>Not finished (' . count($rows) . ')</h2><p>Saved by themselves while you typed. Only you see them.</p></header><div class="rows">';
        foreach ($rows as $r) {
            $f = $r['fields'];
            $note = $r['has_note'] ? (int) $r['note_id'] : 0;
            $about = array_filter([$names[$f['subject_id']] ?? '', $f['week'] ? 'Term ' . $f['term'] . ', week ' . $f['week'] : '', 'typed ' . lnd_ui_when((string) $r['updated_at'])]);
            $title = $f['topic'] !== '' ? $f['topic'] : 'No topic yet';
            $h .= '<div><span class="row-main"><strong>' . asg_h($title) . '</strong><small>' . ($note ? 'Changes to a note you saved before · ' : '') . asg_h(implode(' · ', $about)) . '</small></span>'
                . '<a class="btn btn-sm btn-primary" href="' . asg_h($v['self'] . ($note ? '?edit=' . $note : '?new=1') . '&draft=' . $r['draft_key']) . '">Go on</a>'
                . lnd_ui_drop($r['draft_key'], 'Throw away what you typed for “' . $title . '”?' . ($note ? ' The saved lesson note stays.' : ' It cannot be brought back.')) . '</div>';
        }
        return $h . '</div></section><style>#lnOpen .rows>div{flex-wrap:wrap}#lnOpen .row-main{flex:1 1 12rem}#lnOpen form{margin:0}@media (max-width:767.98px){#lnOpen .btn{min-height:44px}#lnOpen .row-main{flex-basis:100%!important}}</style>';
    }

    function lnd_ui_drop(string $key, string $ask): string
    {
        return '<form method="post" onsubmit="return confirm(' . asg_h((string) json_encode($ask, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)) . ')"><input type="hidden" name="csrf_token" value="' . asg_h(ln_ui_csrf()) . '">'
            . '<input type="hidden" name="draft_key" value="' . asg_h($key) . '"><button class="btn btn-sm btn-outline-secondary" name="ln_action" value="draft_drop">Throw away</button></form>';
    }

    /** On the note itself: the writer typed changes that are not in it. */
    function lnd_ui_on_note(PDO $pdo, array $v, array $n): string
    {
        $rows = ln_ui_owner($v, $n) ? lnd_list($pdo, (int) $v['id'], (int) $n['id']) : [];
        if (!$rows) {
            return '';
        }
        $go = $n['status'] === 'submitted' ? 'Withdraw the note to go on with them.'
            : '<a href="' . asg_h($v['self'] . '?edit=' . (int) $n['id'] . '&draft=' . $rows[0]['draft_key']) . '">' . ($n['status'] === 'approved' ? 'Open them as a new note' : 'Go on with them') . '</a>';
        return '<div class="alert alert-warning ln-noprint">You typed changes ' . asg_h(lnd_ui_when((string) $rows[0]['updated_at'])) . ' that are not in this note. ' . $go . '</div>';
    }

    /**
     * Before the page starts: text typed for a note that is approved by now opens as a new note. Text that is in a note by
     * now (Back after Save) opens that note, so that pressing Save there makes no second one.
     */
    function lnd_ui_before(PDO $pdo, array $v): void
    {
        $key = $v['kind'] === 'staff' && isset($_GET['new']) && is_string($_GET['draft'] ?? null) ? $_GET['draft'] : '';
        if ($key !== '' && ($id = lnd_saved_in($pdo, $key, (int) $v['id']))) {
            ln_ui_go($v['self'] . '?edit=' . $id);
        }
        $n = $v['kind'] === 'staff' && isset($_GET['edit']) && is_scalar($_GET['edit']) ? ln_get($pdo, (int) $_GET['edit']) : null;
        if ($n && ln_ui_owner($v, $n) && $n['status'] === 'approved' && ($has = lnd_ui_has($pdo, $v, $n))) {
            ln_ui_go($v['self'] . '?new=1&draft=' . $has['draft_key']);
        }
    }

    function lnd_ui_has(PDO $pdo, array $v, array $n): ?array
    {
        return lnd_get($pdo, is_string($_GET['draft'] ?? null) ? $_GET['draft'] : '', (int) $v['id']) ?: (lnd_list($pdo, (int) $v['id'], (int) $n['id'])[0] ?? null);
    }

    /** ?edit= on a note that is waiting or approved: it is not changed. Returns '' when the form may open. */
    function lnd_ui_closed(PDO $pdo, array $v, array $n): string
    {
        if (in_array($n['status'], ['draft', 'returned'], true)) {
            return '';
        }
        $has = lnd_ui_has($pdo, $v, $n);
        return '<div class="container-fluid"><div class="phead"><h2 class="page-title">Lesson note</h2></div>' . ln_ui_flash() . '<section class="block">'
            . ui_empty($n['status'] === 'approved' ? 'This note is approved' : 'This note is waiting for approval',
                ($n['status'] === 'approved' ? 'An approved note can no longer be changed.' : 'Withdraw it first if you want to change it.') . ($has ? ' What you typed is kept.' : ''), 'lock',
                '<a class="btn btn-primary" href="' . asg_h($v['self'] . '?id=' . (int) $n['id']) . '">Open the note</a>') . '</section></div>';
    }
}
