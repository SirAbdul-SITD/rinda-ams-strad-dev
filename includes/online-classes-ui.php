<?php
/**
 * Online classes on the school's side: what is coming up, setting and changing a class, who joined, recording and notes.
 * Teachers see their own classes, owner and admin all. The rules are in includes/online-classes.php.
 *   (list)  ?view=past[&page=2]   ?new=1   ?id=5[&edit=1|&export=1]
 */
declare(strict_types=1);

require_once __DIR__ . '/online-classes.php';
require_once __DIR__ . '/sheet-excel.php';
require_once dirname(__DIR__) . '/super-admin/includes/dash.php';
require_once __DIR__ . '/teacher-pick.php';

function oc_n(int $n, string $one, string $many = ''): string
{
    return $n . ' ' . ($n === 1 ? $one : ($many ?: $one . 's'));
}

function oc_ui_id(array $from, string $key): int
{
    return is_scalar($from[$key] ?? null) ? min(2147483647, max(0, (int) $from[$key])) : 0;
}

/** The class, if this person may see and change it. */
function oc_ui_row(PDO $pdo, array $viewer, int $id): ?array
{
    $r = oc_get($pdo, $id);
    return $r && ($viewer['office'] || (int) $r['teacher_id'] === $viewer['id']) ? $r : null;
}

function oc_ui_post(PDO $pdo, array $viewer): void
{
    $self = $viewer['self'];
    $do = (string) (is_string($_POST['do'] ?? null) ? $_POST['do'] : '');
    $id = oc_ui_id($_POST, 'id');
    $staff = $viewer['office'] ? null : $viewer['id'];
    $admin = $viewer['kind'] === 'admin' ? (int) $viewer['id'] : 0;
    $r = oc_ui_row($pdo, $viewer, $id);
    if (!$r && !($do === 'save' && $id === 0)) {
        sp_back($self, 'That is not one of your online classes.', 'danger');
    }
    $here = $self . ($r ? '?id=' . $id : '');
    $what = $r ? $r['title'] . ', ' . $r['class'] . ', ' . date('Y-m-d H:i', (int) $r['starts_at']) : '';
    $rest = ($_POST['scope'] ?? '') === 'rest';
    try {
        if ($do === 'open') { // the teacher opens the meeting; this is not a join
            if (in_array(oc_state($r), ['ended', 'cancelled'], true)) {
                throw new OcError('This class is over or cancelled.');
            }
            oc_go(oc_demo() ? OC_DEMO_LINK : oc_link($r['link']));
        }
        if ($do === 'save') {
            $form = $self . ($r ? "?id=$id&edit=1" : '?new=1');
            $keep = static function (array $clash = []) use ($id): void {
                $_SESSION['oc_form'] = [$id, array_filter(array_diff_key($_POST, ['csrf_token' => 1, 'anyway' => 1]), 'is_string'), $clash];
            };
            try {
                $x = oc_save($pdo, ['until' => ($_POST['repeat'] ?? '') === '1' ? ((is_string($_POST['until'] ?? null) ? $_POST['until'] : '') ?: 'none') : ''] + $_POST, $staff, $viewer['name'], $r, $rest, ($_POST['anyway'] ?? '') === '1', $admin);
            } catch (OcError $e) {
                $keep();
                sp_back($form, $e->getMessage() . ' Nothing was saved.', 'danger');
            }
            if ($x['clash']) {
                $keep(array_map(static fn($c) => oc_when($c['starts_at']) . ' to ' . date('g:ia', (int) $c['ends_at']) . ': ' . $c['title'] . ', ' . $c['class'] . ($c['teacher'] ? ', ' . $c['teacher'] : ''), array_slice($x['clash'], 0, 6)));
                header('Location: ' . $form);
                exit;
            }
            $new = oc_get($pdo, $x['id']);
            sp_log($pdo, $viewer, $r ? 'Online class changed' : 'Online class set', $new['title'] . ', ' . $new['class'] . ', ' . date('Y-m-d H:i', (int) $new['starts_at']) . ($x['n'] > 1 ? ', ' . $x['n'] . ' weeks' : ''));
            sp_back($self . '?id=' . $x['id'], ($r ? ($x['n'] > 1 ? $x['n'] . ' classes changed.' : 'Saved.') : ($x['n'] > 1 ? $x['n'] . ' weekly classes are set.' : 'The class is set.')) . ' The Join button opens ' . oc_host($new['link']) . '.');
        }
        if ($do === 'cancel') {
            $n = oc_cancel($pdo, $r, $rest, $staff, $admin);
            sp_log($pdo, $viewer, 'Online class cancelled', $what . ($n > 1 ? ' and the following, ' . $n . ' classes' : ''));
            sp_back($here, $n > 1 ? $n . ' classes are cancelled.' : 'The class is cancelled.');
        }
        if ($do === 'after') {
            try {
                oc_after($pdo, $r, $_POST);
            } catch (OcError $e) {
                $_SESSION['oc_form'] = ["after$id", array_filter(['notes' => $_POST['notes'] ?? '', 'recording_link' => $_POST['recording_link'] ?? ''], 'is_string'), []];
                throw $e;
            }
            sp_log($pdo, $viewer, 'Online class recording and notes', $what);
            sp_back($here, 'Saved. Everyone in the class can see it.');
        }
    } catch (OcError $e) {
        sp_back($here, $e->getMessage(), 'danger');
    } catch (PDOException $e) {
        error_log('online classes: ' . $e->getMessage());
        sp_back($here, 'That could not be saved. Please try again.', 'danger');
    }
    sp_back($here, 'Nothing was changed.', 'warning');
}

/** What was typed before a refusal: [fields, clashes]. $form: the class id, 0 for a new one, "after5" for the recording. */
function oc_ui_kept($form): array
{
    $k = $_SESSION['oc_form'] ?? null;
    if (!is_array($k) || $k[0] !== $form) {
        return [[], []];
    }
    unset($_SESSION['oc_form']);
    return [$k[1], $k[2]];
}

function oc_ui_html(PDO $pdo, array $viewer): string
{
    $css = '<style>.phead .page-title{overflow-wrap:anywhere}.oc-host{display:inline-flex;align-items:center;gap:.375rem;overflow-wrap:anywhere}.oc-text{white-space:pre-line;overflow-wrap:anywhere}.oc-two{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.oc-two>div+div{border-left:1px solid var(--border)}'
        . '.oc-two h3{font-size:1rem;margin:0;padding:.75rem 1.5rem}.oc-late .row-main small{color:var(--text-2)}.oc-past{color:var(--text-2);text-decoration:line-through}.oc-side{flex:none;display:flex;flex-direction:column;align-items:flex-end;gap:.25rem;text-align:right}'
        . '@media(max-width:767.98px){.oc-two{grid-template-columns:minmax(0,1fr)}.oc-two>div+div{border-left:0;border-top:1px solid var(--border)}.oc-two h3{padding:.75rem 1rem}}</style>';
    if (isset($_GET['new'])) {
        return $css . oc_ui_form($pdo, $viewer, null);
    }
    if (!isset($_GET['id'])) {
        return $css . oc_ui_list($pdo, $viewer);
    }
    $r = oc_ui_row($pdo, $viewer, oc_ui_id($_GET, 'id'));
    if (!$r) {
        return '<section class="block">' . ui_empty('This class was not found', 'It belongs to another teacher, or the address is wrong.', 'video', '<a class="btn btn-primary" href="' . sp_h($viewer['self']) . '">All online classes</a>') . '</section>';
    }
    if (isset($_GET['export'])) {
        oc_ui_export($pdo, $r);
    }
    return $css . (isset($_GET['edit']) && !in_array(oc_state($r), ['ended', 'cancelled'], true) ? oc_ui_form($pdo, $viewer, $r) : oc_ui_detail($pdo, $viewer, $r));
}

function oc_ui_badge(array $r): string
{
    [$tone, $text] = ['live' => ['success', 'On now'], 'open' => ['warning', 'Starts soon'], 'soon' => ['info', 'Planned'], 'ended' => ['secondary', 'Over'], 'cancelled' => ['danger', 'Cancelled']][oc_state($r)];
    return '<span class="badge badge-' . $tone . '">' . $text . '</span>';
}

function oc_ui_options(array $items, $selected, string $blank): string
{
    $h = $blank !== '' ? '<option value="">' . sp_h($blank) . '</option>' : '';
    foreach ($items as $k => $v) {
        $h .= '<option value="' . sp_h($k) . '"' . ((string) $k === (string) $selected ? ' selected' : '') . '>' . sp_h($v) . '</option>';
    }
    return $h;
}

/** A small form of one button. $extra: attributes of the form. */
function oc_ui_button(int $id, string $do, string $label, string $class, array $fields = [], string $ask = '', string $extra = ''): string
{
    $h = '';
    foreach (['id' => $id, 'do' => $do] + $fields as $k => $v) {
        $h .= '<input type="hidden" name="' . sp_h($k) . '" value="' . sp_h($v) . '">';
    }
    return '<form method="post" class="d-inline" autocomplete="off"' . $extra . ($ask !== '' ? ' onsubmit="return confirm(' . sp_h(json_encode($ask)) . ')"' : '') . '>' . sp_token() . $h . '<button class="btn ' . $class . '">' . $label . '</button></form>';
}

/** "Joined 14 of 22" */
function oc_ui_joined(array $x): string
{
    return 'Joined ' . count($x['joined']) . ' of ' . count($x['ids']);
}

function oc_ui_rows(PDO $pdo, array $viewer, array $list): string
{
    $seen = oc_expected($pdo, array_filter($list, static fn($r) => in_array(oc_state($r), ['open', 'live', 'ended'], true)));
    $out = '<ul class="rows">';
    foreach ($list as $r) {
        $state = oc_state($r);
        $x = $seen[(int) $r['id']] ?? null;
        $out .= '<li class="is-link' . ($state === 'live' ? ' is-now' : '') . '"><span class="row-ico"><i class="fe fe-' . ($state === 'cancelled' ? 'video-off' : 'video') . '" aria-hidden="true"></i></span><span class="row-main"><a class="stretched-link text-reset" href="' . sp_h($viewer['self'] . '?id=' . (int) $r['id']) . '"><strong'
            . ($state === 'cancelled' ? ' class="oc-past"' : '') . '>' . sp_h($r['title']) . '</strong></a><small>' . sp_h(implode(' · ', array_filter([$r['subject'], $r['class'], $viewer['office'] ? ($r['teacher'] ?: 'No teacher') : '']))) . '</small><small>'
            . sp_h(ucfirst(oc_when($r['starts_at'])) . ' to ' . date('g:ia', (int) $r['ends_at']) . ($r['series_id'] !== null ? ' · weekly' : '')) . '</small></span><span class="oc-side">' . oc_ui_badge($r)
            . ($x ? '<small class="text-muted">' . oc_ui_joined($x) . '</small>' : '') . ((string) $r['recording'] !== '' ? '<small class="text-muted"><i class="fe fe-play-circle" aria-hidden="true"></i> Recording</small>' : '') . '</span></li>';
    }
    return $out . '</ul>';
}

function oc_ui_list(PDO $pdo, array $viewer): string
{
    $office = $viewer['office'];
    $self = $viewer['self'];
    $past = ($_GET['view'] ?? '') === 'past';
    $class = oc_ui_id($_GET, 'class');
    $teacher = $office ? oc_ui_id($_GET, 'teacher') : 0;
    $now = time();
    [$mine, $args] = $office ? ['1 = 1', []] : ['o.teacher_id = ?', [$viewer['id']]];
    $w = $mine . ($class ? ' AND o.class_id = ?' : '') . ($teacher ? ' AND o.teacher_id = ?' : '');
    $a = array_merge($args, $class ? [$class] : [], $teacher ? [$teacher] : []);
    $new = '<a class="btn btn-primary" href="' . sp_h($self) . '?new=1"><i class="fe fe-plus mr-1" aria-hidden="true"></i>New online class</a>';
    $out = '<div class="phead"><div><h1 class="page-title">Online classes</h1><p>' . ($office ? 'Classes of every teacher by video. Students and parents join from their own portal.' : 'Your classes by video. Students and parents join from their own portal.') . '</p></div><div class="phead-actions">' . $new . '</div></div>';
    if (!oc_rows($pdo, "SELECT 1 FROM online_classes o WHERE $mine LIMIT 1", $args)) {
        return $out . '<section class="block">' . ui_empty('No online classes yet', 'Pick a class and a time, and paste the link of your Google Meet or Zoom meeting.', 'video', $new) . '</section>';
    }
    $n = static fn(string $where, array $x): int => (int) oc_rows($pdo, "SELECT COUNT(*) AS n FROM online_classes o WHERE $mine AND o.status = 'on' AND $where", array_merge($args, $x))[0]['n'];
    $midnight = strtotime('today');
    $week = oc_expected($pdo, oc_select($pdo, "$mine AND o.status = 'on' AND o.ends_at <= ? AND o.starts_at >= ?", array_merge($args, [$now, $now - 7 * 86400])));
    $of = array_sum(array_map(static fn($x) => count($x['ids']), $week));
    $in = array_sum(array_map(static fn($x) => count($x['joined']), $week));
    $out .= '<div class="stats is-4">' . dash_kpi('On now', (string) $n('o.starts_at <= ? AND o.ends_at > ?', [$now, $now]), 'at this moment', 'video', 'success')
        . dash_kpi('Today', (string) $n('o.starts_at >= ? AND o.starts_at < ?', [$midnight, strtotime('tomorrow')]), 'on ' . date('D j M'), 'calendar', 'primary')
        . dash_kpi('Next 7 days', (string) $n('o.starts_at >= ? AND o.starts_at < ?', [strtotime('tomorrow'), strtotime('+8 days', $midnight)]), 'from tomorrow', 'clock', 'info')
        . dash_kpi('Joined', $of ? round(100 * $in / $of) . '%' : '-', 'of students, last 7 days', 'users', 'warning') . '</div>';

    $keep = array_filter(['class' => $class, 'teacher' => $teacher]);
    $url = static fn(array $x): string => sp_h($self . (($q = http_build_query($x + $keep)) !== '' ? '?' . $q : ''));
    $out .= '<nav class="nav nav-tabs mb-3" aria-label="Which classes"><a class="nav-link' . ($past ? '' : ' active" aria-current="page') . '" href="' . $url([]) . '">Coming up</a><a class="nav-link' . ($past ? ' active" aria-current="page' : '') . '" href="' . $url(['view' => 'past']) . '">Past</a></nav>';
    $pick = static fn(string $col, string $name, string $from): array => array_column(oc_rows($pdo, "SELECT DISTINCT o.$col AS id, $name AS name FROM online_classes o JOIN $from x ON x.id = o.$col WHERE $mine ORDER BY name", $args), 'name', 'id');
    $classes = $pick('class_id', 'TRIM(x.class)', 'classes');
    $teachers = $office ? $pick('teacher_id', "TRIM(CONCAT(x.first_name, ' ', x.last_name))", 'staffs') : [];
    if (count($classes) > 1 || count($teachers) > 1 || $keep) {
        $out .= '<form method="get" class="filters">' . ($past ? '<input type="hidden" name="view" value="past">' : '') . '<div><label for="fClass">Class</label><select class="custom-select" id="fClass" name="class">' . oc_ui_options($classes, $class ?: '', 'All classes') . '</select></div>'
            . ($office ? '<div><label for="fTeacher">Teacher</label><select class="custom-select" id="fTeacher" name="teacher">' . oc_ui_options($teachers, $teacher ?: '', 'All teachers') . '</select></div>' : '') . '<button class="btn btn-secondary">Show</button>'
            . ($keep ? '<a class="btn btn-link" href="' . sp_h($self . ($past ? '?view=past' : '')) . '">Show all</a>' : '') . '</form>';
    }
    if ($past) {
        $page = max(1, min(1000, oc_ui_id($_GET, 'page')));
        $rows = oc_select($pdo, "$w AND o.ends_at <= ?", array_merge($a, [$now]), 'o.starts_at DESC, o.id DESC LIMIT 31 OFFSET ' . 30 * ($page - 1));
        if (!$rows) {
            return $out . '<section class="block">' . ui_empty('No past classes', $keep ? 'Try another class or teacher.' : 'When a class is over it moves here, with who joined.', 'video') . '</section>';
        }
        $more = count($rows) > 30;
        return $out . '<section class="block"><header class="block-head"><h2>Past classes</h2></header>' . oc_ui_rows($pdo, $viewer, array_slice($rows, 0, 30)) . '</section>'
            . ($page > 1 || $more ? '<div class="d-flex justify-content-between mb-4">' . ($page > 1 ? '<a class="btn btn-secondary" href="' . $url(['view' => 'past', 'page' => $page - 1]) . '">Newer</a>' : '<span></span>') . ($more ? '<a class="btn btn-secondary" href="' . $url(['view' => 'past', 'page' => $page + 1]) . '">Older</a>' : '') . '</div>' : '');
    }
    $groups = ['On now' => [], 'Today' => [], 'Next 14 days' => [], 'Later' => []];
    $soon = strtotime('+15 days', $midnight);
    foreach (oc_select($pdo, "$w AND o.ends_at > ?", array_merge($a, [$now]), 'o.starts_at, o.id LIMIT 500') as $r) {
        $s = (int) $r['starts_at'];
        $groups[$s <= $now && $r['status'] === 'on' ? 'On now' : ($s < strtotime('tomorrow') ? 'Today' : ($s < $soon ? 'Next 14 days' : 'Later'))][] = $r;
    }
    if (!array_filter($groups)) {
        return $out . '<section class="block">' . ui_empty('Nothing planned', $keep ? 'Try another class or teacher.' : 'Set the next online class. Past ones are under "Past".', 'calendar', $new) . '</section>';
    }
    foreach ($groups as $name => $list) {
        if ($list) {
            $rows = oc_ui_rows($pdo, $viewer, $list);
            $out .= $name === 'Later' ? '<details class="fold"' . (count(array_filter($groups)) === 1 ? ' open' : '') . '><summary>Later (' . count($list) . ')</summary>' . $rows . '</details>'
                : '<section class="block"><header class="block-head"><h2>' . $name . '</h2><p>' . count($list) . '</p></header>' . $rows . '</section>';
        }
    }
    return $out;
}

/** The form for a new class, or to change one. */
function oc_ui_form(PDO $pdo, array $viewer, ?array $r): string
{
    $office = $viewer['office'];
    $self = $viewer['self'];
    $id = (int) ($r['id'] ?? 0);
    $back = $self . ($r ? '?id=' . $id : '');
    [$kept, $clash] = oc_ui_kept($id);
    $live = $r && oc_state($r) === 'live';
    $v = $kept + ['title' => $r['title'] ?? '', 'subject_id' => $r['subject_id'] ?? (is_string($_GET['subject_id'] ?? null) ? (int) $_GET['subject_id'] : ''), 'teacher_id' => $r['teacher_id'] ?? '', 'date' => $r ? date('Y-m-d', (int) $r['starts_at']) : '', 'time' => $r ? date('H:i', (int) $r['starts_at']) : '', 'minutes' => $r['minutes'] ?? 40, 'meet_link' => '', 'repeat' => '', 'until' => '', 'scope' => 'one'];
    $out = '<div class="phead"><div><h1 class="page-title">' . ($r ? 'Change this class' : 'New online class') . '</h1><p>' . ($r ? sp_h($r['class'] . ' · ' . ucfirst(oc_when($r['starts_at']))) : 'Make the meeting in Google Meet or Zoom first, then paste its link here.') . '</p></div><div class="phead-actions"><a class="btn btn-secondary" href="' . sp_h($back) . '">' . ($r ? 'Back' : 'Cancel') . '</a></div></div>';
    $subjects = oc_subjects($pdo, $office ? null : $viewer['id']);
    if ($r) {
        $subjects = array_filter($subjects, static fn($s) => (int) $s['class_id'] === (int) $r['class_id']);
    }
    $names = array_map(static fn($s) => trim($s['class']) . ' - ' . trim($s['subject']), $subjects);
    if ($r) {
        $names += [(int) $r['subject_id'] => $r['class'] . ' - ' . $r['subject']];
    }
    if (!$r && !$office && count($names) === 1 && (string) $v['subject_id'] === '') {
        $v['subject_id'] = array_key_first($names); // the only subject needs no choice
    }
    if (!$names) {
        return $out . '<section class="block">' . ui_empty('No subject to teach yet', $office ? 'Add subjects to your classes first.' : 'You have no class or subject yet. Please ask the school office.', 'book') . '</section>';
    }
    if ($clash) {
        $out .= '<div class="alert alert-warning" role="alert"><strong>There is already an online class at that time.</strong><ul class="mb-1 pl-3">' . implode('', array_map(static fn($c) => '<li>' . sp_h($c) . '</li>', $clash)) . '</ul>Change the time, or press "Save anyway". Nothing was saved yet.</div>';
    }
    $rest = $r ? count(oc_following($pdo, $r)) - 1 : 0;
    $staff = $office ? array_column(oc_rows($pdo, "SELECT id, TRIM(CONCAT(first_name, ' ', last_name)) AS name FROM staffs WHERE status = 1 ORDER BY first_name, last_name"), 'name', 'id') : [];
    if ($r && $r['teacher_id'] !== null) {
        $staff += [(int) $r['teacher_id'] => $r['teacher'] ?: 'Teacher who left'];
    }
    $lock = $live ? ' disabled' : '';
    $scope = static fn(string $k, string $label): string => '<div class="custom-control custom-radio mb-2"><input type="radio" class="custom-control-input" id="oScope_' . $k . '" name="scope" value="' . $k . '"' . ($v['scope'] === $k ? ' checked' : '') . '><label class="custom-control-label" for="oScope_' . $k . '">' . $label . '</label></div>';
    $demo = oc_demo();
    $out .= '<form method="post" class="block" autocomplete="off" id="ocForm">' . sp_token() . '<input type="hidden" name="do" value="save"><input type="hidden" name="id" value="' . $id . '"><div class="block-body pt-4">'
        . ($rest > 0 ? '<fieldset class="form-group"><legend class="col-form-label pt-0">What to change</legend>' . $scope('one', 'Only this class') . $scope('rest', 'This and the following ' . oc_n($rest, 'class', 'classes')) . '</fieldset>' : '')
        . '<div class="form-row"><div class="form-group col-md-6"><label for="oSubject">Class and subject</label><select class="custom-select" id="oSubject" name="subject_id" required>' . oc_ui_options($names, $v['subject_id'], $r ? '' : 'Choose...') . '</select></div>'
        . ($office ? '<div class="form-group col-md-6"><label for="oTeacher">Teacher</label><select class="custom-select" id="oTeacher" name="teacher_id">' . '<option value="">The teacher of the subject</option>' . teacher_options($pdo, $staff, (int) $v['teacher_id']) . '</select></div>' : '') . '</div>'
        . '<div class="form-group"><label for="oTitle">Title</label><input class="form-control" id="oTitle" name="title" maxlength="200" required value="' . sp_h($v['title']) . '" placeholder="For example: Fractions, part 2"></div>'
        . '<div class="form-row"><div class="form-group col-6 col-md-4"><label for="oDate">Date</label><input type="date" class="form-control" id="oDate" name="date" required value="' . sp_h($v['date']) . '" min="' . date('Y-m-d') . '"' . $lock . '></div>'
        . '<div class="form-group col-6 col-md-4"><label for="oTime">Starts at</label><input type="time" class="form-control" id="oTime" name="time" required value="' . sp_h($v['time']) . '"' . $lock . '></div>'
        . '<div class="form-group col-md-4"><label for="oMinutes">Length in minutes</label><input type="number" inputmode="numeric" class="form-control" id="oMinutes" name="minutes" min="5" max="300" required value="' . sp_h($v['minutes']) . '"></div></div>'
        . ($live ? '<p class="form-text mt-0 mb-3">The class is on now, so its start stays. You can still make it longer, or change the link.</p>' : '') . oc_clock()
        . ($r ? '' : '<div class="custom-control custom-checkbox mb-2"><input type="checkbox" class="custom-control-input" id="oRepeat" name="repeat" value="1"' . ($v['repeat'] === '1' ? ' checked' : '') . '><label class="custom-control-label" for="oRepeat">Repeat every week</label></div>'
            . '<div class="form-group" id="oUntilBox"><label for="oUntil">Until</label><input type="date" class="form-control" id="oUntil" name="until" value="' . sp_h($v['until']) . '" min="' . date('Y-m-d', strtotime('+7 days')) . '"><small class="form-text">Same day and time, for ' . OC_WEEKS . ' weeks at most. You can change or cancel each one later.</small></div>')
        . '<div class="form-group mt-3"><label for="oLink">Meeting link</label>' . ($demo ? '<input class="form-control" id="oLink" value="' . OC_DEMO_LINK . '" disabled><small class="form-text">In the demo every class opens ' . OC_DEMO_LINK . ', so that visitors never open each other\'s links. In your own school you paste your own link here.</small>'
            : '<input class="form-control" id="oLink" name="meet_link" inputmode="url" maxlength="500" autocapitalize="none" spellcheck="false" value="' . sp_h($v['meet_link']) . '"' . ($r ? ' placeholder="Leave empty to keep the link to ' . sp_h(oc_host($r['link'])) . '"' : ' required placeholder="https://meet.google.com/abc-defg-hij"') . '>'
            . '<small class="form-text" id="oHost" aria-live="polite">Google Meet: https://meet.google.com/abc-defg-hij, Zoom: https://zoom.us/j/123456789, Teams: https://teams.microsoft.com/l/meetup-join/...</small>'
            . '<small class="form-text">Students never see the link. Their Join button works from 10 minutes before the start until the end.</small>') . '</div>'
        . '<div class="form-actions"><button class="btn btn-primary">' . ($r ? 'Save' : 'Set the class') . '</button>' . ($clash ? '<button class="btn btn-secondary" name="anyway" value="1">Save anyway</button>' : '') . '</div></div></form>';
    $GLOBALS['spScripts'] = ($GLOBALS['spScripts'] ?? '') . '<script>(function(){var d=document,r=d.getElementById("oRepeat"),b=d.getElementById("oUntilBox"),u=d.getElementById("oUntil"),l=d.querySelector("[name=meet_link]"),h=d.getElementById("oHost"),t=h&&h.textContent;'
        . 'function rep(){b.hidden=!r.checked;u.required=r.checked;u.disabled=!r.checked}if(r){r.addEventListener("change",rep);rep()}'
        . 'function host(){var v=l.value.trim(),n="";if(/^[a-z0-9-]+(\.[a-z0-9-]+)+\//i.test(v))v="https://"+v;try{var x=new URL(v);if(x.protocol==="https:")n=x.hostname}catch(e){}h.textContent=v===""?t:n?"The Join button opens "+n+".":"The link must start with https://"}if(l){l.addEventListener("input",host);host()}})();</script>';
    return $out;
}

/** The website's clock, with a warning when the person's phone or computer shows another time. Also on the settings page. Demo visitors may be in any country, so they get no warning. */
function oc_clock(string $do = 'tell the school office before you set a class.'): string
{
    return '<p class="form-text mt-0 mb-3" id="ocClock" data-now="' . time() . '" data-min="' . (60 * (int) date('G') + (int) date('i')) . '">Rinda\'s clock says ' . date('g:ia') . '. Classes open and close by this clock.</p>'
        . (oc_demo() ? '' : '<script>(function(){var p=document.getElementById("ocClock"),n=new Date(),d=Math.abs(n.getHours()*60+n.getMinutes()-p.dataset.min);if(Math.min(d,1440-d)>10){p.className="alert alert-warning";p.textContent+=" Your own clock shows another time: ' . sp_h($do) . '"}})()</script>');
}

function oc_ui_detail(PDO $pdo, array $viewer, array $r): string
{
    $id = (int) $r['id'];
    $self = $viewer['self'];
    $state = oc_state($r);
    $host = oc_host(oc_demo() ? OC_DEMO_LINK : $r['link']);
    $rest = in_array($state, ['ended', 'cancelled'], true) ? 0 : count(oc_following($pdo, $r)) - 1;
    $act = $rest >= 0 && !in_array($state, ['ended', 'cancelled'], true)
        ? oc_ui_button($id, 'open', '<i class="fe fe-video mr-1" aria-hidden="true"></i>Open the meeting', 'btn-primary', [], '', ' target="_blank" rel="noopener noreferrer"') . '<a class="btn btn-secondary" href="' . sp_h($self . '?id=' . $id . '&edit=1') . '">Change</a>' : '';
    $out = '<div class="phead"><div><p class="mb-1 mt-0"><a href="' . sp_h($self . ($state === 'ended' ? '?view=past' : '')) . '"><i class="fe fe-arrow-left mr-1" aria-hidden="true"></i>All online classes</a></p><h1 class="page-title">' . sp_h($r['title']) . '</h1><p>' . sp_h(implode(' · ', array_filter([$r['subject'], $r['class'], $viewer['office'] ? ($r['teacher'] ?: 'No teacher') : '']))) . '</p><p>'
        . sp_h(ucfirst(oc_when($r['starts_at'])) . ' to ' . date('g:ia', (int) $r['ends_at']) . ' (' . oc_n((int) $r['minutes'], 'minute') . ')' . ($r['series_id'] !== null ? ', weekly' : '')) . ' ' . oc_ui_badge($r) . '</p></div><div class="phead-actions">' . $act . '</div></div>';
    if ($state === 'cancelled') {
        return $out . '<div class="alert alert-secondary">This class was cancelled.</div>' . (oc_rows($pdo, 'SELECT 1 FROM online_class_joins WHERE online_class_id = ? LIMIT 1', [$id]) ? oc_ui_who($pdo, $viewer, $r) : '');
    }
    if ($state !== 'ended') {
        $out .= '<section class="block"><div class="block-body pt-4"><p class="oc-host mb-1"><i class="fe fe-external-link" aria-hidden="true"></i><span>Opens <strong>' . sp_h($host) . '</strong></span></p><p class="text-muted mb-0">'
            . ($state === 'soon' ? 'Students and parents of ' . sp_h($r['class']) . ' can join from ' . sp_h(oc_when((int) $r['starts_at'] - OC_EARLY)) . '. Start the meeting a little earlier and let them in.' : 'Students and parents can join now, until ' . date('g:ia', (int) $r['ends_at']) . '.')
            . (oc_demo() ? ' In the demo every class opens ' . OC_DEMO_LINK . '.' : '') . '</p></div></section>';
    }
    if ($state === 'ended') {
        [$kept] = oc_ui_kept("after$id");
        $v = $kept + ['recording_link' => (string) $r['recording'], 'notes' => (string) $r['notes']];
        $out .= '<form method="post" class="block" autocomplete="off">' . sp_token() . '<input type="hidden" name="do" value="after"><input type="hidden" name="id" value="' . $id . '"><header class="block-head"><h2>Recording and notes</h2></header><div class="block-body"><p class="text-muted">For students who missed the class. Everyone in ' . sp_h($r['class']) . ' and their parents can see this.</p>'
            . '<div class="form-group"><label for="aRec">Recording link <span class="text-muted">(optional)</span></label>' . (oc_demo() ? '<input class="form-control" id="aRec" value="' . sp_h((string) $r['recording'] !== '' ? OC_DEMO_LINK : 'No recording') . '" disabled><small class="form-text">Links cannot be changed in the demo.</small>'
                : '<input class="form-control" id="aRec" name="recording_link" inputmode="url" maxlength="500" autocapitalize="none" spellcheck="false" value="' . sp_h($v['recording_link']) . '" placeholder="https://drive.google.com/file/d/..."><small class="form-text">Share the file so that anyone with the link can view it, or students cannot open it.</small>') . '</div>'
            . '<div class="form-group"><label for="aNotes">Notes <span class="text-muted">(optional)</span></label><textarea class="form-control" id="aNotes" name="notes" rows="4" maxlength="5000" placeholder="What the class was about, and what to do before the next one.">' . sp_h($v['notes']) . '</textarea></div><button class="btn btn-primary">Save</button></div></form>';
    }
    if ($state !== 'soon') {
        $out .= oc_ui_who($pdo, $viewer, $r);
    }
    if ($state !== 'ended') {
        $day = oc_when($r['starts_at']);
        $out .= '<section class="block"><header class="block-head"><h2>Cancel</h2></header><div class="block-body"><p>Students and parents get a notice on their phones. A cancelled class cannot be opened again.</p>' . oc_ui_button($id, 'cancel', $rest > 0 ? 'Cancel only this class' : 'Cancel the class', 'btn-outline-danger mr-2 mb-2', [], 'Cancel "' . $r['title'] . '", ' . $day . '? This cannot be undone.')
            . ($rest > 0 ? oc_ui_button($id, 'cancel', 'Cancel this and the following ' . oc_n($rest, 'class', 'classes'), 'btn-outline-danger mb-2', ['scope' => 'rest'], 'Cancel this class and ' . oc_n($rest, 'following class', 'following classes') . ' of "' . $r['title'] . '"? This cannot be undone.') : '') . '</div></section>';
    }
    return $out;
}

/** How a student joined: "4:02pm, by a parent" */
function oc_ui_how(array $s): string
{
    $first = min(array_merge($s['own'] ? [$s['own']['first']] : [], array_column($s['parents'], 'first')));
    $times = ($s['own']['times'] ?? 0) + array_sum(array_column($s['parents'], 'times'));
    return date('g:ia', $first) . ($s['own'] ? ($s['parents'] ? ', student and parent' : '') : ', with a parent') . ($times > 1 ? ', pressed Join ' . $times . ' times' : '');
}

/** Who joined and who did not. */
function oc_ui_who(PDO $pdo, array $viewer, array $r): string
{
    $all = oc_sheet($pdo, $r);
    $in = array_filter($all, static fn($s) => $s['own'] || $s['parents']);
    $out = array_diff_key($all, $in);
    $list = static function (array $some, callable $sub, string $none): string {
        $h = '';
        foreach ($some as $s) {
            $h .= '<li>' . ui_avatar($s['name'], sp_photo($s)) . '<span class="row-main"><strong>' . sp_h($s['name']) . '</strong><small>' . sp_h($sub($s)) . '</small></span></li>';
        }
        return $h !== '' ? '<ul class="rows">' . $h . '</ul>' : '<p class="text-muted px-4 pb-3">' . $none . '</p>';
    };
    return '<section class="block"><header class="block-head"><h2>Joined ' . count($in) . ' of ' . count($all) . '</h2>' . ($all ? '<a class="btn btn-sm btn-secondary" href="' . sp_h($viewer['self'] . '?id=' . (int) $r['id'] . '&export=1') . '"><i class="fe fe-download mr-1" aria-hidden="true"></i>Excel</a>' : '')
        . '</header><div class="block-body pb-3"><p class="text-muted mb-0">This is not the attendance register. It only shows who pressed Join in Rinda, not how long they stayed. Mark attendance as usual.</p></div>'
        . '<div class="oc-two"><div><h3>Joined (' . count($in) . ')</h3>' . $list($in, 'oc_ui_how', 'Nobody has joined yet.') . '</div><div><h3>' . (oc_state($r) === 'ended' ? 'Did not join' : 'Not yet') . ' (' . count($out) . ')</h3>'
        . $list($out, static fn($s) => (string) $s['admission_no'], $all ? 'Everyone joined.' : 'There are no students in this class.') . '</div></div></section>';
}

function oc_ui_export(PDO $pdo, array $r): void
{
    $rows = [];
    $t = static fn(array $x, string $f) => $x ? sheet_time(date('Y-m-d H:i', $f(array_column($x, $f === 'min' ? 'first' : 'last')))) : '';
    foreach (oc_sheet($pdo, $r) as $s) {
        $x = array_merge($s['own'] ? [$s['own']] : [], $s['parents']);
        $rows[] = [$s['name'], $s['admission_no'], $s['class'], $x ? 'Yes' : 'No', $x ? implode(' and ', array_filter([$s['own'] ? 'Student' : '', $s['parents'] ? 'Parent' : ''])) : '', implode(', ', array_filter(array_column($s['parents'], 'name'))),
            $t($x, 'min'), $t($x, 'max'), $x ? array_sum(array_column($x, 'times')) : 0];
    }
    sheet_excel('Online class joins ' . $r['class'] . ' ' . $r['title'] . ' ' . date('Y-m-d', (int) $r['starts_at']) . '.xlsx',
        ['Name', 'Admission number', 'Class', 'Joined (not the attendance register)', 'Joined by', 'Parent', 'First joined', 'Last joined', 'Times'], $rows);
}
