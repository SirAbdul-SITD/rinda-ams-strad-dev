<?php
/**
 * Parents > Requests, in super-admin and admin: parents who ask to link their child. One press accepts or declines.
 * Drawn by sp_school_page() (includes/student-school.php); the rules are in includes/parent-requests.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/parent-requests.php';
require_once __DIR__ . '/student-record.php';
require_once __DIR__ . '/../super-admin/includes/dash.php'; // dash_plural()

/** What parents may do themselves: app_settings name => [label, help]. Only the owner changes them. */
function preq_switches(): array
{
    return ['parent_child_requests' => ['Parents can ask to link their child', 'On sign-up and in the parent portal. Nothing is linked before you accept.'],
        'parent_own_details' => ['Parents can correct their own details', 'Phone numbers, address, job and email address. You see every change in the activity log.']];
}

function preq_ui_post(PDO $pdo, array $viewer): void
{
    $text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    $do = $text('do');
    if ($do === 'switch' && $viewer['kind'] === 'super-admin') {
        $name = $text('name');
        if (!isset(preq_switches()[$name])) {
            sp_back($viewer['self'], 'That setting was not found.', 'danger');
        }
        require_once __DIR__ . '/admin-permissions.php';
        admin_perm_ensure($pdo);
        $on = $text('on') === '1';
        $pdo->prepare('INSERT INTO app_settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)')->execute([$name, $on ? '1' : '0']);
        sp_log($pdo, $viewer, 'Parent settings changed', preq_switches()[$name][0] . ': ' . ($on ? 'yes' : 'no'));
        sp_back($viewer['self'] . '#rules', 'Saved. ' . preq_switches()[$name][0] . ': ' . ($on ? 'yes.' : 'no.'));
    }
    $id = (int) $text('id');
    if (!in_array($do, ['accept', 'decline'], true) || $id < 1) {
        sp_back($viewer['self'], 'Nothing was changed. Please try again.', 'danger');
    }
    $student = (int) $text('student');
    if ($do === 'accept' && $student < 1) {
        sp_back($viewer['self'], 'Choose the child first.', 'danger');
    }
    [$ok, $message, $log] = parent_request_answer($pdo, $id, $do === 'accept' ? $student : 0, $text('as'), $viewer['id'], $viewer['name']);
    if ($ok) {
        sp_log($pdo, $viewer, $do === 'accept' ? 'Parent request accepted' : 'Parent request declined', $log);
    }
    sp_back($viewer['self'], $message, $ok ? 'success' : 'danger');
}

function preq_ui_html(PDO $pdo, array $viewer): string
{
    $h = 'sp_h';
    $rows = $done = [];
    try {
        $sql = "SELECT r.*, TRIM(CONCAT(p.firstName, ' ', COALESCE(p.lastName, ''))) AS parent, p.phoneNumber, p.email FROM parent_child_requests r INNER JOIN parents p ON p.id = r.parent_id ";
        $rows = $pdo->query($sql . "WHERE r.status = 'waiting' AND COALESCE(p.status, 1) = 1 ORDER BY r.id LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        $done = $pdo->query($sql . "WHERE r.status IN ('accepted', 'declined') ORDER BY r.decided_at DESC, r.id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // no table yet: no parent has asked
    }
    $total = parent_requests_waiting($pdo);
    $day = static fn($d): string => date('j M Y', (int) strtotime((string) $d));
    $html = parent_child_css() . '<style>
  .ask-form { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .75rem }
  .ask-form .form-control { min-height: 44px; width: auto }
  .ask-form .btn, .ask-no .btn, .ask-other summary { min-height: 44px }
  .ask-no { margin-top: .75rem }
  .ask-child { border: 1px solid var(--border); border-radius: var(--r-lg); padding: .75rem 1rem; margin-bottom: 1rem; overflow-wrap: anywhere }
  .ask-child small { display: block; color: var(--text-2) }
</style>
<div class="phead"><div><h1 class="page-title">Requests from parents</h1><p>' . ($total ? dash_plural($total, 'parent request') . ' waiting' : 'Parents who ask to link their child') . '</p></div>
<div class="phead-actions"><a class="btn btn-outline-primary" href="parents.php">All parents</a></div></div>';
    if (!$rows) {
        $html .= '<section class="block">' . ui_empty('No requests waiting', parent_requests_on($pdo) ? 'When a parent asks to link their child, the request comes here.' : 'Parents cannot ask at the moment: this is switched off.', 'user-check') . '</section>';
    } else {
        $html .= '<div class="alert alert-info" role="note">Anyone can open a parent account. Accept only when you are sure that this person is the parent: they then see the results, fees and messages of the child.</div>';
    }
    foreach ($rows as $r) {
        $id = (int) $r['id'];
        $found = parent_request_students($pdo, (string) $r['admission_no']);
        $kid = $found[0] ?? null;
        $exact = count($found) === 1 && $kid['active'];
        $same = $kid && parent_same_name((string) $r['child_name'], $kid['name']);
        $box = '';
        if (!$kid) {
            $box = '<div class="ask-child"><span class="badge badge-warning">Not found</span> No student has this admission number. Find the child below, or decline.</div>';
        } elseif (!$exact) {
            $box = '<div class="ask-child"><span class="badge badge-warning">Check</span> ' . (count($found) > 1 ? 'More than one student has this admission number.' : $h($kid['name']) . ' has this admission number, but is not an active student.') . ' Find the child below, or decline.</div>';
        } else {
            $box = '<div class="ask-child"><strong>' . $h($kid['name']) . '</strong> ' . ($same ? '<span class="badge badge-success">Name fits</span>' : '<span class="badge badge-danger">Another name</span>')
                . '<small>' . $h($kid['class'] . ', ' . $kid['no']) . '</small><small>' . ($kid['parents'] ? 'Parents now: ' . $h(implode(', ', $kid['parents'])) : 'No parent linked yet') . '</small></div>';
        }
        $form = static function (int $student, string $label, string $ask, bool $hide = false) use ($r, $id, $h): string {
            return '<form method="post" class="ask-form"' . ($ask !== '' ? ' data-ask="' . $h($ask) . '"' : '') . ($hide ? ' hidden' : '') . '>' . sp_token() . '<input type="hidden" name="do" value="accept"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="student" value="' . ($student ?: '') . '">'
                . '<div><label class="d-block mb-1" for="as' . $id . ($hide ? 'b' : '') . '">Relationship</label><select class="form-control" id="as' . $id . ($hide ? 'b' : '') . '" name="as">' . student_options(PARENT_RELATIONS, (string) $r['relationship'], null) . '</select></div>'
                . '<button class="btn btn-primary">' . $h($label) . '</button></form>';
        };
        $html .= '<section class="block" data-request="' . $id . '"><header class="block-head"><h2>' . $h($r['parent'] ?: 'A parent') . '</h2><a href="parent.php?parent_id=' . (int) $r['parent_id'] . '">Open parent</a></header><div class="block-body">'
            . '<dl class="kv mb-3"><dt>Child</dt><dd>' . $h($r['child_name']) . '</dd><dt>Admission number</dt><dd>' . $h($r['admission_no']) . '</dd><dt>Contact</dt><dd>' . $h(implode(', ', array_filter([(string) $r['phoneNumber'], (string) $r['email']])) ?: 'None')
            . '</dd><dt>Asked on</dt><dd>' . $day($r['created_at']) . '</dd></dl>' . $box
            . ($exact ? $form($kid['id'], 'Accept', $same ? '' : 'The parent typed "' . $r['child_name'] . '", but this number belongs to ' . $kid['name'] . '. Link ' . $kid['name'] . ' to ' . $r['parent'] . '?') : '')
            . '<details class="fold ask-other mt-3"' . ($exact ? '' : ' open') . '><summary>' . ($exact ? 'It is another child' : 'Find the child') . '</summary><div class="kid-find mb-3"><input type="search" class="form-control ask-find" maxlength="80" autocomplete="off" placeholder="Name or admission number" aria-label="Find the child by name or admission number"><div class="kid-hits" aria-live="polite"></div></div>'
            . '<div class="ask-child ask-picked" hidden></div>' . $form(0, 'Accept', '', true) . '</details>'
            . '<form method="post" class="ask-no" data-ask="Decline the request of ' . $h($r['parent']) . '? The parent is told.">' . sp_token() . '<input type="hidden" name="do" value="decline"><input type="hidden" name="id" value="' . $id . '"><button class="btn btn-outline-danger">Decline</button></form>'
            . '</div></section>';
    }
    if ($done) {
        $html .= '<section class="block"><header class="block-head"><h2>Answered lately</h2></header><div class="rows">';
        foreach ($done as $r) {
            $html .= '<a href="parent.php?parent_id=' . (int) $r['parent_id'] . '"><span class="row-main"><strong>' . $h($r['parent']) . '</strong><small>' . $h($r['child_name'] . ', ' . $r['admission_no']) . '</small><small>' . $day($r['decided_at']) . ($r['decided_by'] ? ' by ' . $h($r['decided_by']) : '') . '</small></span>'
                . '<span class="badge badge-' . ($r['status'] === 'accepted' ? 'success">Accepted' : 'secondary">Declined') . '</span></a>';
        }
        $html .= '</div></section>';
    }
    if ($viewer['kind'] === 'super-admin') {
        $html .= '<section class="block" id="rules"><header class="block-head"><h2>What parents can do themselves</h2></header><div class="rows">';
        foreach (preq_switches() as $name => [$label, $help]) {
            $on = parent_switch($pdo, $name);
            $html .= '<div><span class="row-main"><strong>' . $h($label) . '</strong><small>' . $h($help) . '</small></span><form method="post">' . sp_token() . '<input type="hidden" name="do" value="switch"><input type="hidden" name="name" value="' . $name . '"><input type="hidden" name="on" value="' . ($on ? '0' : '1') . '">'
                . '<span class="badge badge-' . ($on ? 'success">On' : 'secondary">Off') . '</span> <button class="btn btn-sm btn-outline-secondary" style="min-height:44px" aria-label="' . $h(($on ? 'Switch off: ' : 'Switch on: ') . $label) . '">' . ($on ? 'Switch off' : 'Switch on') . '</button></form></div>';
        }
        $html .= '</div></section>';
    }
    $GLOBALS['spScripts'] = parent_child_script() . <<<'HTML'
<script>
    document.querySelectorAll('form[data-ask]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.dataset.ask)) { e.preventDefault(); e.stopImmediatePropagation(); } }, true); });
    document.querySelectorAll('.ask-other').forEach(function (d) {
      var form = d.querySelector('form'), box = d.querySelector('.ask-picked');
      rindaChildSearch(d.querySelector('.ask-find'), d.querySelector('.kid-hits'), function (k) {
        box.textContent = ''; var n = document.createElement('strong'), s = document.createElement('small');
        n.textContent = k.name; s.textContent = rindaChildText(k); box.append(n, s); box.hidden = false;
        form.student.value = k.id; form.hidden = false; form.querySelector('.btn').textContent = 'Accept with ' + k.name;
      });
    });
  </script>
HTML;
    return $html;
}
