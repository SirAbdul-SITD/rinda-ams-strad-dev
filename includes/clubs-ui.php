<?php
/**
 * Clubs, the school's side. Owner and admin: make, change, close and open every club. Staff: only the clubs they are
 * in charge of, where they accept or decline students, give roles, take students off and note when the club meets.
 */
declare(strict_types=1);

require_once __DIR__ . '/school-life.php';
require_once __DIR__ . '/notices.php';

/** Clubs this person may manage. */
function clubs_mine(PDO $pdo, array $viewer): array
{
    return $viewer['office'] ? life_clubs($pdo) : life_clubs($pdo, 'c.teacher_id = ? AND c.status = 1', [$viewer['id']]);
}

/** Students of a club who are still at the school, by name. */
function clubs_students(PDO $pdo, int $clubId, string $status): array
{
    $st = $pdo->prepare("SELECT m.id, m.student_id, m.role, m.updated_at, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.admission_no, s.photo, TRIM(c.class) AS class
        FROM club_members m JOIN students s ON s.id = m.student_id AND s.status = 1 LEFT JOIN classes c ON c.id = s.class_id
        WHERE m.club_id = ? AND m.status = ? ORDER BY " . ($status === 'asked' ? 'm.updated_at' : "m.role IS NULL OR m.role = ''") . ', name, m.id');
    $st->execute([$clubId, $status]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Notices ----------

/** Tells students about their club. */
function clubs_tell(PDO $pdo, array $ids, int $clubId, string $what, string $title, $body): void
{
    sp_push($pdo, $ids, $title, $body, 'dashboard/clubs.php#club' . $clubId, 'club_answer', $what . $clubId);
}

/** Tells the parents of these students. $text goes on after the child's name: " is now in Chess club." */
function clubs_tell_parents(PDO $pdo, array $ids, int $clubId, string $text): void
{
    try {
        $parents = notice_parents($pdo, $ids);
        if (!$parents) {
            return;
        }
        $s = [];
        if (count($ids) === 1) {
            $st = $pdo->prepare("SELECT TRIM(CONCAT(firstName, ' ', lastName)) AS name, admission_no FROM students WHERE id = ?");
            $st->execute([(int) reset($ids)]);
            $s = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        }
        $no = (string) ($s['admission_no'] ?? '');
        notice($pdo, 'child_club', 'parent', $parents, 'Club news', [($s['name'] ?? 'Your child') . $text, 'There is news about a club of your child.'],
            $no !== '' ? 'dashboard/student.php?admission_no=' . rawurlencode($no) : 'dashboard/students.php', 'club' . $clubId . ($s ? '-' . (int) reset($ids) : ''));
    } catch (Throwable $e) {
        error_log('clubs, parents: ' . $e->getMessage());
    }
}

/** Tells the members and their parents that the club meets at another time or place. */
function clubs_tell_meets(PDO $pdo, array $club, string $meets, string $place): void
{
    $new = implode(', ', array_filter([$meets, $place], 'strlen'));
    if ($new === '' || !(int) $club['status'] || ($meets === (string) $club['meets'] && $place === (string) $club['place'])) {
        return;
    }
    $id = (int) $club['id'];
    $ids = array_column(clubs_students($pdo, $id, 'member'), 'student_id');
    clubs_tell($pdo, $ids, $id, 'meets', 'Club meeting changed', [$club['name'] . ' has a new time or place: ' . $new . '.', $club['name'] . ' has a new time or place.']);
    clubs_tell_parents($pdo, $ids, $id, ' is in ' . $club['name'] . ', which has a new time or place: ' . $new . '.');
}

/** Tells a teacher that they were put in charge of a club, or taken off it; never the person who did it. */
function clubs_tell_teacher(PDO $pdo, array $viewer, int $teacher, int $clubId, string $name, bool $in, int $asking = 0): void
{
    if ($teacher && ($viewer['kind'] === 'super-admin' || $teacher !== $viewer['id'])) {
        $url = 'academics/clubs.php' . ($in ? '?club=' . $clubId : '');
        notice($pdo, 'duty', 'staff', [$teacher], 'Club teacher', ($in ? 'You are now in charge of ' : 'You are no longer in charge of ') . $name . '.' . ($in && $asking ? ' ' . life_n($asking, 'student is', 'students are') . ' asking to join.' : ''),
            ['staffs' => $url, 'admin' => $url], 'club' . $clubId);
    }
}

/** Tells the teacher in charge that a student asks to join, or the office when nobody is in charge. */
function clubs_tell_ask(PDO $pdo, array $club, string $student): void
{
    try {
        $id = (int) $club['id'];
        $n = clubs_asking($pdo, $id) - 1;
        $body = [$student . ($n > 0 ? ' and ' . life_n($n, 'other student') . ' ask' : ' asks') . ' to join ' . $club['name'] . '.', 'A student asks to join ' . $club['name'] . '.'];
        $url = 'academics/clubs.php?club=' . $id;
        if ($t = clubs_teacher($pdo, $club)) {
            notice($pdo, 'club_ask', 'staff', [$t], 'Club request', $body, ['staffs' => $url, 'admin' => $url], 'club' . $id);
        } else {
            notice($pdo, 'club_ask', 'staff', notice_admins($pdo), 'Club request', $body, ['admin' => $url], 'club' . $id);
            notice_owners($pdo, 'club_ask', 'Club request', $body, $url, 'club' . $id);
        }
    } catch (Throwable $e) {
        error_log('clubs, request: ' . $e->getMessage());
    }
}

/** The teacher in charge, when they can sign in; otherwise 0. */
function clubs_teacher(PDO $pdo, array $club): int
{
    $st = $pdo->prepare('SELECT * FROM staffs WHERE id = ? AND status = 1');
    $st->execute([(int) $club['teacher_id']]);
    $t = $st->fetch(PDO::FETCH_ASSOC);
    return $t && ((int) ($t['privilege'] ?? 3) === 3 || (int) ($t['admin'] ?? 0) === 1) ? (int) $t['id'] : 0;
}

function clubs_asking(PDO $pdo, int $clubId): int
{
    return count(clubs_students($pdo, $clubId, 'asked'));
}

/** Every request was answered or taken back: its line leaves the bell. */
function clubs_ask_over(PDO $pdo, int $clubId): void
{
    if (!clubs_asking($pdo, $clubId)) {
        notice_drop($pdo, 'club_ask', 'club' . $clubId);
    }
}

// ---------- Forms sent ----------

function clubs_ui_post(PDO $pdo, array $viewer): void
{
    $self = $viewer['self'];
    $do = (string) ($_POST['do'] ?? '');
    $clubs = clubs_mine($pdo, $viewer);
    $id = life_id($_POST, 'club');
    $club = $clubs[$id] ?? null;
    if (!$club && !($do === 'save' && $id === 0 && $viewer['office'])) {
        sp_back($self, 'That is not one of your clubs.', 'danger');
    }
    $here = $self . '?club=' . $id;
    try {
        if ($do === 'save' && $viewer['office']) {
            clubs_save($pdo, $viewer, $club);
        }
        if (($do === 'close' || $do === 'open') && $viewer['office']) {
            if ($do === 'open' && !(int) $club['status'] && ($why = clubs_same_name($pdo, (string) $club['name'], $id)) !== '') {
                sp_back($here, $why . ' Give this one another name before you open it.', 'danger');
            }
            $pdo->prepare('UPDATE clubs SET status = ? WHERE id = ?')->execute([$do === 'open' ? 1 : 0, $id]);
            sp_log($pdo, $viewer, $do === 'open' ? 'Club opened' : 'Club closed', $club['name']);
            if ((int) $club['status'] !== ($do === 'open' ? 1 : 0)) {
                $ids = array_column(clubs_students($pdo, $id, 'member'), 'student_id');
                $now = $do === 'open' ? ' is open again' : ' has stopped for now';
                clubs_tell($pdo, $ids, $id, 'open', 'Club news', $club['name'] . $now . '.');
                clubs_tell_parents($pdo, $ids, $id, ' is in ' . $club['name'] . ', which' . $now . '.');
            }
            sp_back($here, $club['name'] . ($do === 'open' ? ' is open again.' : ' is closed. Students no longer see it; its members are kept.'));
        }
        if ($do === 'meets') {
            $pdo->prepare('UPDATE clubs SET meets = ?, place = ? WHERE id = ?')->execute([life_text('meets', 150) ?: null, life_text('place', 120) ?: null, $id]);
            clubs_tell_meets($pdo, $club, life_text('meets', 150), life_text('place', 120));
            sp_back($here, 'Saved. Members see it on their clubs page.');
        }
        if ($do === 'accept' || $do === 'accept_all') {
            clubs_accept($pdo, $viewer, $club, $do === 'accept' ? life_id($_POST, 'member') : 0, $here);
        }
        $st = $pdo->prepare("SELECT m.id, m.student_id, m.status, m.role, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name FROM club_members m JOIN students s ON s.id = m.student_id WHERE m.id = ? AND m.club_id = ?");
        $st->execute([life_id($_POST, 'member'), $id]);
        $m = $st->fetch(PDO::FETCH_ASSOC);
        if (!$m) {
            sp_back($here, 'That student is not in this club.', 'danger');
        }
        if ($do === 'decline' || $do === 'remove') {
            $st = $pdo->prepare('UPDATE club_members SET status = ?, role = NULL, updated_at = ? WHERE id = ? AND status = ?');
            $st->execute($do === 'decline' ? ['declined', date('Y-m-d H:i:s'), $m['id'], 'asked'] : ['left', date('Y-m-d H:i:s'), $m['id'], 'member']);
            if (!$st->rowCount()) {
                sp_back($here, 'Nothing was changed: the student may have left or withdrawn just now.', 'warning');
            }
            sp_log($pdo, $viewer, $do === 'decline' ? 'Club request declined' : 'Club member removed', $club['name'] . ', student #' . $m['student_id']);
            if ($do === 'decline') {
                // The phone says the same for yes and no: it can be read by others.
                clubs_tell($pdo, [$m['student_id']], $id, 'ask', 'Club request', ['Your request to join ' . $club['name'] . ' was not accepted. You can talk to the teacher in charge.', 'There is an answer to your request to join ' . $club['name'] . '.']);
                clubs_ask_over($pdo, $id);
            } else {
                clubs_tell($pdo, [$m['student_id']], $id, 'ask', 'Club news', ['You are no longer in ' . $club['name'] . '. Ask the teacher in charge if you have a question.', 'There is news about ' . $club['name'] . '.']);
                clubs_tell_parents($pdo, [$m['student_id']], $id, ' is no longer in ' . $club['name'] . '.');
            }
            sp_back($here, $m['name'] . ($do === 'decline' ? ' was not accepted.' : ' is no longer a member.'));
        }
        if ($do === 'role') {
            $role = life_text('role', 60);
            $pdo->prepare("UPDATE club_members SET role = ? WHERE id = ? AND status = 'member'")->execute([$role !== '' ? $role : null, $m['id']]);
            if ($role !== '' && $m['status'] === 'member' && $role !== (string) $m['role']) {
                clubs_tell($pdo, [$m['student_id']], $id, 'role', 'Club news', ['You have a new role in ' . $club['name'] . ': ' . $role . '.', 'You have a new role in ' . $club['name'] . '.']);
            }
            sp_back($here, $role !== '' ? $m['name'] . ': ' . $role . '.' : $m['name'] . ' has no role now.');
        }
    } catch (PDOException $e) {
        error_log('clubs: ' . $e->getMessage());
        sp_back($id ? $here : $self, 'That could not be saved. Please try again.', 'danger');
    }
    sp_back($here, 'Nothing was changed.', 'warning');
}

/** "Coding  club" and "coding club" are the same name. */
function clubs_key(string $name): string
{
    return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
}

/** Says so when another open club has this name; '' when it is free. */
function clubs_same_name(PDO $pdo, string $name, int $not): string
{
    foreach ($pdo->query('SELECT id, name FROM clubs WHERE status = 1') as $c) {
        if ((int) $c['id'] !== $not && clubs_key((string) $c['name']) === clubs_key($name)) {
            return 'There is already a club with the name ' . $c['name'] . '.';
        }
    }
    return '';
}

function clubs_save(PDO $pdo, array $viewer, ?array $club): void
{
    $form = $viewer['self'] . ($club ? '?club=' . $club['id'] . '&edit=1' : '?new=1');
    $name = life_text('name', 120);
    $classes = life_classes_posted($pdo);
    $places = trim((string) (is_scalar($_POST['places'] ?? '') ? $_POST['places'] ?? '' : ''));
    $teacher = life_id($_POST, 'teacher');
    $icon = (string) ($_POST['icon'] ?? '');
    $wrong = '';
    if ($name === '') {
        $wrong = 'Give the club a name.';
    } elseif ($classes === false) {
        $wrong = 'Choose the classes again.';
    } elseif ($places !== '' && (!ctype_digit($places) || (int) $places < 1 || (int) $places > 5000)) {
        $wrong = 'Places must be a number from 1 up, or empty for no limit.';
    } elseif ($teacher && $teacher !== (int) ($club['teacher_id'] ?? 0)) {
        $st = $pdo->prepare('SELECT 1 FROM staffs WHERE id = ? AND status = 1');
        $st->execute([$teacher]);
        $wrong = $st->fetchColumn() ? '' : 'Choose the teacher again.';
    }
    if ($wrong === '' && (!$club || ((int) $club['status'] && clubs_key($name) !== clubs_key((string) $club['name'])))) {
        $wrong = clubs_same_name($pdo, $name, (int) ($club['id'] ?? 0));
    }
    if ($wrong !== '') {
        $_SESSION['clubs_typed'] = ['at' => time()] + array_intersect_key($_POST, array_flip(['name', 'about', 'meets', 'place', 'places', 'teacher', 'icon', 'joining', 'classes']));
        sp_back($form, $wrong . ' Nothing was saved.', 'danger');
    }
    $row = [$name, life_text('about', 3000, true) ?: null, life_text('meets', 150) ?: null, life_text('place', 120) ?: null, isset(LIFE_CLUB_ICONS[$icon]) ? $icon : 'star',
        $teacher ?: null, $classes, $places === '' ? null : (int) $places, empty($_POST['joining']) ? 0 : 1];
    if (!$club) {
        $pdo->prepare('INSERT INTO clubs (name, about, meets, place, icon, teacher_id, classes, places, joining, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute(array_merge($row, [date('Y-m-d H:i:s')]));
        $id = (int) $pdo->lastInsertId();
        sp_log($pdo, $viewer, 'Club added', $name);
        clubs_tell_teacher($pdo, $viewer, $teacher, $id, $name, true);
        sp_back($viewer['self'] . '?club=' . $id, $name . ' is ready.' . ($row[8] ? ' Students of its classes can ask to join now.' : ''));
    }
    $id = (int) $club['id'];
    $why = life_tx($pdo, static function () use ($pdo, $row, $id): string {
        $pdo->prepare('SELECT id FROM clubs WHERE id = ? FOR UPDATE')->execute([$id]);
        $n = clubs_count($pdo, $id);
        if ($row[7] !== null && $row[7] < $n) {
            return 'The club already has ' . life_n($n, 'member') . ', so it needs at least that many places.';
        }
        $pdo->prepare('UPDATE clubs SET name = ?, about = ?, meets = ?, place = ?, icon = ?, teacher_id = ?, classes = ?, places = ?, joining = ? WHERE id = ?')->execute(array_merge($row, [$id]));
        return '';
    });
    if ($why !== '') {
        sp_back($form, $why . ' Nothing was saved.', 'danger');
    }
    sp_log($pdo, $viewer, 'Club changed', $name);
    clubs_tell_meets($pdo, ['name' => $name] + $club, (string) $row[2], (string) $row[3]);
    if ($teacher !== (int) $club['teacher_id']) {
        notice_drop($pdo, 'club_ask', 'club' . $id); // the new teacher reads below how many are asking
        clubs_tell_teacher($pdo, $viewer, (int) $club['teacher_id'], $id, $name, false);
        clubs_tell_teacher($pdo, $viewer, $teacher, $id, $name, true, (int) $club['asking']);
    }
    sp_back($viewer['self'] . '?club=' . $id, 'Saved.');
}

function clubs_count(PDO $pdo, int $clubId): int
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM club_members m JOIN students s ON s.id = m.student_id AND s.status = 1 WHERE m.club_id = ? AND m.status = 'member'");
    $st->execute([$clubId]);
    return (int) $st->fetchColumn();
}

/** One request, or with $member 0 every request, the oldest first, while there are places. */
function clubs_accept(PDO $pdo, array $viewer, array $club, int $member, string $here): void
{
    $id = (int) $club['id'];
    $in = [];
    $why = life_tx($pdo, static function () use ($pdo, $id, $member, &$in): string {
        $in = [];
        $st = $pdo->prepare('SELECT places, status FROM clubs WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $c = $st->fetch(PDO::FETCH_ASSOC);
        if (!(int) ($c['status'] ?? 0)) {
            return 'This club is closed.';
        }
        $free = $c['places'] === null ? PHP_INT_MAX : (int) $c['places'] - clubs_count($pdo, $id);
        $asked = array_filter(clubs_students($pdo, $id, 'asked'), static fn($m) => !$member || (int) $m['id'] === $member);
        if (!$asked) {
            return 'That request is no longer there.';
        }
        if ($free < 1) {
            return 'The club is full. Add places, or take someone off first.';
        }
        $st = $pdo->prepare("UPDATE club_members SET status = 'member', role = NULL, updated_at = ? WHERE id = ? AND status = 'asked'");
        foreach (array_slice($asked, 0, $free) as $m) {
            $st->execute([date('Y-m-d H:i:s'), $m['id']]);
            if ($st->rowCount()) {
                $in[(int) $m['student_id']] = $m['name'];
            }
        }
        return '';
    });
    if ($why !== '') {
        sp_back($here, $why, 'warning');
    }
    if (!$in) {
        sp_back($here, 'Nothing was changed: the student may have withdrawn just now.', 'warning');
    }
    $meets = implode(', ', array_filter([(string) $club['meets'], (string) $club['place']], 'strlen'));
    $meets = $meets !== '' ? ' It meets: ' . $meets . '.' : '';
    clubs_tell($pdo, array_keys($in), $id, 'ask', 'Club request', ['You are now in ' . $club['name'] . '.' . $meets, 'There is an answer to your request to join ' . $club['name'] . '.']);
    clubs_tell_parents($pdo, array_keys($in), $id, ' is now in ' . $club['name'] . '.' . $meets);
    clubs_ask_over($pdo, $id);
    sp_log($pdo, $viewer, 'Club members accepted', $club['name'] . ', ' . (count($in) === 1 ? 'student #' . key($in) : count($in) . ' students'));
    $left = $member ? 0 : $club['asking'] - count($in);
    sp_back($here, (count($in) === 1 ? reset($in) . ' is' : count($in) . ' students are') . ' now in the club.' . ($left > 0 ? ' It is full, so ' . life_n($left, 'request is', 'requests are') . ' still waiting.' : ''));
}

function clubs_ui_html(PDO $pdo, array $viewer): string
{
    $clubs = clubs_mine($pdo, $viewer);
    $self = sp_h($viewer['self']);
    $id = life_id($_GET, 'club');
    if (isset($clubs[$id])) {
        $club = $clubs[$id];
        if (isset($_GET['print'])) {
            clubs_print($pdo, $viewer, $club);
            exit;
        }
        return life_css() . ($viewer['office'] && isset($_GET['edit']) ? clubs_form($pdo, $viewer, $club) : clubs_page($pdo, $viewer, $club));
    }
    if ($viewer['office'] && isset($_GET['new'])) {
        return life_css() . clubs_form($pdo, $viewer, null);
    }
    $new = $viewer['office'] ? '<a class="btn btn-primary" href="' . $self . '?new=1"><i class="fe fe-plus" aria-hidden="true"></i> New club</a>' : '';
    $out = '<div class="phead"><div><h1 class="page-title">Clubs</h1><p>' . ($viewer['office'] ? 'Students ask to join in the student portal. The teacher in charge accepts them.' : 'The clubs you are in charge of. Students ask to join in the student portal, and you accept them here.')
        . '</p></div><div class="phead-actions">' . ($clubs ? $new : '') . '</div></div>';
    if (!$clubs) {
        return $out . '<section class="block">' . ($viewer['office'] ? ui_empty('No clubs yet', 'Add the first one, with the teacher in charge and the classes it is for.', 'users', $new)
            : ui_empty('You are not in charge of a club', 'The school office chooses the teacher in charge of each club.', 'users')) . '</section>';
    }
    foreach ([1 => 'Open clubs', 0 => 'Closed clubs'] as $status => $title) {
        $list = array_filter($clubs, static fn($c) => (int) $c['status'] === $status);
        if (!$list) {
            continue;
        }
        $out .= '<section class="block"><header class="block-head"><h2>' . ($viewer['office'] ? $title : 'Your clubs') . '</h2></header><ul class="rows">';
        foreach ($list as $c) {
            $out .= '<li class="is-link"><span class="row-ico is-accent"><i class="fe fe-' . life_club_icon($c) . '" aria-hidden="true"></i></span><span class="row-main"><a class="stretched-link text-reset" href="' . $self . '?club=' . (int) $c['id'] . '"><strong>'
                . sp_h($c['name']) . '</strong></a><small>' . clubs_size($c) . ($viewer['office'] ? ' · ' . sp_h($c['teacher'] ?: 'no teacher in charge') : '') . ($c['meets'] ? ' · ' . sp_h($c['meets']) : '') . '</small></span>'
                . ($status && $c['asking'] ? '<span class="badge badge-warning">' . (int) $c['asking'] . ' asking</span>' : '') . '</li>';
        }
        $out .= '</ul></section>';
    }
    return $out;
}

function clubs_size(array $c): string
{
    return $c['places'] === null ? life_n((int) $c['members'], 'member') : (int) $c['members'] . ' of ' . life_n((int) $c['places'], 'place');
}

function clubs_page(PDO $pdo, array $viewer, array $c): string
{
    $id = (int) $c['id'];
    $self = sp_h($viewer['self']);
    $open = (int) $c['status'] === 1;
    $hid = static fn(array $m): array => ['club' => $id, 'member' => (int) $m['id']];
    $members = clubs_students($pdo, $id, 'member');
    $asked = $open ? clubs_students($pdo, $id, 'asked') : [];
    $full = $c['places'] !== null && count($members) >= (int) $c['places'];

    $out = '<div class="phead"><div><h1 class="page-title">' . sp_h($c['name']) . '</h1><p>' . clubs_size($c) . ' · ' . sp_h(life_class_names($pdo, $c['classes'])) . '</p></div><div class="phead-actions">'
        . '<a class="btn btn-secondary" href="' . $self . '">All clubs</a>' . ($members ? '<a class="btn btn-secondary" href="' . $self . '?club=' . $id . '&amp;print=1" target="_blank" rel="noopener">Print members</a>' : '')
        . ($viewer['office'] ? '<a class="btn btn-primary" href="' . $self . '?club=' . $id . '&amp;edit=1">Edit</a>' : '') . '</div></div>';
    if (!$open) {
        $out .= '<div class="alert alert-warning">This club is closed. Students do not see it.</div>';
    }
    if ($asked) {
        $out .= '<section class="block"><header class="block-head"><h2>Asking to join</h2>' . ($full ? '<span class="badge badge-warning">The club is full</span>'
            : (count($asked) > 1 ? life_form('accept_all', ['club' => $id], '<button class="btn btn-sm btn-secondary">Accept all</button>', 'Accept every student who asked, while there are places?') : '')) . '</header><ul class="rows">';
        foreach ($asked as $m) {
            $out .= '<li class="flex-wrap">' . ui_avatar($m['name'], sp_photo($m)) . '<span class="row-main"><strong>' . sp_h($m['name']) . '</strong><small>' . sp_h($m['class']) . ' · asked ' . date('j M', strtotime($m['updated_at'])) . '</small></span><span class="btn-row">'
                . ($full ? '' : life_form('accept', $hid($m), '<button class="btn btn-sm btn-primary">Accept</button>')) . life_form('decline', $hid($m), '<button class="btn btn-sm btn-secondary">Decline</button>', 'Decline ' . $m['name'] . '?') . '</span></li>';
        }
        $out .= '</ul></section>';
    }
    $out .= '<section class="block"><header class="block-head"><h2>Members</h2></header>';
    if (!$members) {
        $out .= ui_empty('No members yet', $open && $c['joining'] ? 'Students of its classes can ask to join in the student portal.' : 'Joining is closed at the moment.', 'users');
    }
    foreach ($members as $m) {
        $out .= '<details class="fold life-in"><summary>' . ui_avatar($m['name'], sp_photo($m)) . '<span class="row-main"><strong>' . sp_h($m['name']) . '</strong><small class="d-block text-muted">' . sp_h($m['class']) . '</small></span>'
            . ($m['role'] ? '<span class="badge badge-info ml-auto">' . sp_h($m['role']) . '</span>' : '') . '</summary>'
            . life_form('role', $hid($m), '<label for="role' . (int) $m['id'] . '">Role in the club</label><div class="d-flex mb-3" style="gap:.5rem;max-width:26rem"><input class="form-control" id="role' . (int) $m['id'] . '" name="role" maxlength="60" list="roles" placeholder="For example President" value="' . sp_h($m['role'])
                . '"><button class="btn btn-primary">Save</button></div>', '', 'd-block')
            . life_form('remove', $hid($m), '<button class="btn btn-sm btn-secondary">Take off the club</button>', 'Take ' . $m['name'] . ' off ' . $c['name'] . '?') . '</details>';
    }
    $out .= ($members ? '<p class="text-muted life-in pt-3 mb-3 border-top">Other students see only the names of members with a role.</p>' : '') . '</section><datalist id="roles"><option>President</option><option>Vice president</option><option>Secretary</option><option>Treasurer</option><option>Captain</option></datalist>'
        . '<section class="block"><header class="block-head"><h2>When it meets</h2></header><div class="block-body">'
        . life_form('meets', ['club' => $id], '<div class="form-row"><div class="form-group col-md-6"><label for="meets">Day and time</label><input class="form-control" id="meets" name="meets" maxlength="150" placeholder="For example Thursdays, 2:30pm" value="' . sp_h($c['meets'])
            . '"></div><div class="form-group col-md-6"><label for="place">Place</label><input class="form-control" id="place" name="place" maxlength="120" value="' . sp_h($c['place']) . '"></div></div><button class="btn btn-primary">Save</button>', '', 'd-block') . '</div></section>';
    if ($c['about']) {
        $out .= '<section class="block"><header class="block-head"><h2>About</h2></header><div class="block-body life-text">' . sp_h($c['about']) . '</div></section>';
    }
    if ($viewer['office']) {
        $out .= '<section class="block"><header class="block-head"><h2>' . ($open ? 'Close this club' : 'Open this club again') . '</h2></header><div class="block-body"><p>' . ($open ? 'Students no longer see it. Its members are kept, so it can be opened again.' : 'It comes back with the members it had.') . '</p>'
            . life_form($open ? 'close' : 'open', ['club' => $id], '<button class="btn btn-secondary">' . ($open ? 'Close the club' : 'Open the club') . '</button>', $open ? 'Close ' . $c['name'] . '?' : '') . '</div></section>';
    }
    return $out;
}

function clubs_form(PDO $pdo, array $viewer, ?array $c): string
{
    // What was typed before something was refused.
    $typed = $_SESSION['clubs_typed'] ?? null;
    unset($_SESSION['clubs_typed']);
    $v = $c ?? ['id' => 0, 'name' => '', 'about' => '', 'meets' => '', 'place' => '', 'places' => '', 'teacher_id' => 0, 'icon' => 'star', 'joining' => 1, 'classes' => null];
    if (is_array($typed) && $typed['at'] > time() - 300) {
        foreach (['name', 'about', 'meets', 'place', 'places', 'icon'] as $k) {
            $v[$k] = is_string($typed[$k] ?? null) ? $typed[$k] : $v[$k];
        }
        $v['teacher_id'] = life_id($typed, 'teacher');
        $v['joining'] = !empty($typed['joining']);
        $v['classes'] = is_array($typed['classes'] ?? null) ? json_encode(array_values($typed['classes'])) : null;
    }
    $staff = $pdo->query("SELECT id, TRIM(CONCAT(first_name, ' ', last_name)) FROM staffs WHERE status = 1 ORDER BY first_name, last_name")->fetchAll(PDO::FETCH_KEY_PAIR);
    if ($v['teacher_id'] && !isset($staff[$v['teacher_id']]) && $c) {
        $staff[(int) $v['teacher_id']] = ($c['teacher'] ?: 'Former teacher') . ' (left)';
    }
    $options = '<option value="0">Nobody yet</option>';
    foreach ($staff as $id => $name) {
        $options .= '<option value="' . $id . '"' . ((int) $v['teacher_id'] === (int) $id ? ' selected' : '') . '>' . sp_h($name) . '</option>';
    }
    $icons = '';
    foreach (LIFE_CLUB_ICONS as $k => $name) {
        $icons .= '<option value="' . $k . '"' . ($v['icon'] === $k ? ' selected' : '') . '>' . sp_h($name) . '</option>';
    }
    $back = sp_h($viewer['self'] . ($c ? '?club=' . $c['id'] : ''));
    return '<div class="phead"><div><h1 class="page-title">' . ($c ? 'Edit ' . sp_h($c['name']) : 'New club') . '</h1></div></div><section class="block"><div class="block-body pt-4">'
        . life_form('save', ['club' => (int) $v['id']], '<div class="form-row"><div class="form-group col-md-6"><label for="name">Name</label><input class="form-control" id="name" name="name" maxlength="120" required value="' . sp_h($v['name']) . '"></div>'
            . '<div class="form-group col-md-6"><label for="icon">Kind</label><select class="form-control" id="icon" name="icon">' . $icons . '</select></div></div>'
            . '<div class="form-group"><label for="about">What the club does</label><textarea class="form-control" id="about" name="about" maxlength="3000" rows="4">' . sp_h($v['about']) . '</textarea></div>'
            . '<div class="form-row"><div class="form-group col-md-6"><label for="meets">When it meets</label><input class="form-control" id="meets" name="meets" maxlength="150" placeholder="For example Thursdays, 2:30pm" value="' . sp_h($v['meets']) . '"></div>'
            . '<div class="form-group col-md-6"><label for="place">Place</label><input class="form-control" id="place" name="place" maxlength="120" value="' . sp_h($v['place']) . '"></div>'
            . '<div class="form-group col-md-6"><label for="teacher">Teacher in charge</label><select class="form-control" id="teacher" name="teacher">' . $options . '</select><small class="form-text">Accepts students and gives roles, from the staff portal.</small></div>'
            . '<div class="form-group col-md-6"><label for="places">Places</label><input class="form-control" id="places" name="places" type="number" inputmode="numeric" min="1" max="5000" value="' . sp_h($v['places']) . '"><small class="form-text">Leave empty for no limit.</small></div></div>'
            . life_class_boxes($pdo, $v['classes'], 'Which classes is it for?')
            . '<div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="joining" name="joining" value="1"' . ($v['joining'] ? ' checked' : '') . '><label class="custom-control-label" for="joining">Students can ask to join now</label></div>'
            . '<div class="form-actions"><a class="btn btn-secondary" href="' . $back . '">Cancel</a><button class="btn btn-primary">' . ($c ? 'Save' : 'Add the club') . '</button></div>', '', 'd-block') . '</div></section>';
}

/** The member list on paper, with room to mark who came. */
function clubs_print(PDO $pdo, array $viewer, array $c): void
{
    $school = (string) ($GLOBALS['SCH']['name'] ?? $GLOBALS['school_name'] ?? '');
    $rows = clubs_students($pdo, (int) $c['id'], 'member');
    header('Cache-Control: no-store');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . sp_h($c['name']) . ' · members</title><style>'
        . 'body{margin:0;font:14px/1.4 -apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#111827;background:#eef0f3}.bar{padding:12px 16px;background:#fff;border-bottom:1px solid #d1d5db}.bar button{font:inherit;padding:10px 18px;border:0;border-radius:8px;background:#2456d3;color:#fff;cursor:pointer}'
        . '.sheet{max-width:800px;margin:16px auto;padding:24px;background:#fff;box-sizing:border-box;overflow-x:auto}h1{margin:0;font-size:20px}h2{margin:0 0 2px;font-size:13px;color:#4b5563}p{margin:4px 0 16px;color:#4b5563}table{width:100%;border-collapse:collapse}th,td{border:1px solid #9ca3af;padding:6px 8px;text-align:left}'
        . 'th{background:#f3f4f6;font-size:12px}.box{width:34px}tr{break-inside:avoid}@media print{body{background:#fff}.bar{display:none}.sheet{margin:0;padding:0;max-width:none}@page{size:A4;margin:12mm}}</style></head><body>'
        . '<div class="bar"><button type="button" onclick="print()">Print</button></div><div class="sheet"><h2>' . sp_h($school) . '</h2><h1>' . sp_h($c['name']) . '</h1><p>'
        . sp_h(implode(' · ', array_filter([life_n(count($rows), 'member'), $c['teacher'] ? 'Teacher in charge: ' . $c['teacher'] : '', $c['meets'], $c['place'], date('j F Y')]))) . '</p><table><thead><tr><th>No.</th><th>Name</th><th>Class</th><th>Admission number</th><th>Role</th>'
        . str_repeat('<th class="box"></th>', 4) . '</tr></thead><tbody>';
    foreach ($rows as $i => $m) {
        echo '<tr><td>' . ($i + 1) . '</td><td>' . sp_h($m['name']) . '</td><td>' . sp_h($m['class']) . '</td><td>' . sp_h($m['admission_no']) . '</td><td>' . sp_h($m['role']) . '</td>' . str_repeat('<td></td>', 4) . '</tr>';
    }
    echo '</tbody></table></div></body></html>';
}
