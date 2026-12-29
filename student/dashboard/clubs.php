<?php
// Clubs for the student's class: ask to join, withdraw, leave. Of other members only those with a role are named.
require __DIR__ . '/../settings.php';
student_need('clubs');
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/clubs-ui.php';
require_once __DIR__ . '/../../includes/ui.php';

$classId = (int) $student['class_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = life_id($_POST, 'club');
    $do = (string) ($_POST['do'] ?? '');
    $text = '';
    $done = '';
    $asked = null; // the club, when this is a new request
    if (!csrf_ok()) {
        $text = 'Your session expired. Please try again.';
    } else {
        try {
            $now = date('Y-m-d H:i:s');
            if ($do === 'ask') {
                $text = life_tx($pdo, static function () use ($pdo, $id, $user_id, $classId, $now, &$asked): string {
                    $asked = null;
                    $st = $pdo->prepare('SELECT * FROM clubs WHERE id = ? FOR UPDATE');
                    $st->execute([$id]);
                    $c = $st->fetch(PDO::FETCH_ASSOC);
                    if (!$c || !$c['status'] || !life_for_class($c['classes'], $classId)) {
                        return 'That club is not open to your class.';
                    }
                    if (!$c['joining']) {
                        return 'This club is not taking new members now.';
                    }
                    $st = $pdo->prepare("SELECT COUNT(*) FROM club_members m JOIN students s ON s.id = m.student_id AND s.status = 1 WHERE m.club_id = ? AND m.status = 'member'");
                    $st->execute([$id]);
                    if ($c['places'] !== null && (int) $st->fetchColumn() >= (int) $c['places']) {
                        return 'This club is full.';
                    }
                    // A member who presses an old button stays a member.
                    $st = $pdo->prepare("INSERT INTO club_members (club_id, student_id, status, updated_at) VALUES (?, ?, 'asked', ?)
                        ON DUPLICATE KEY UPDATE updated_at = IF(status IN ('member', 'asked'), updated_at, VALUES(updated_at)), role = IF(status = 'member', role, NULL), status = IF(status = 'member', status, 'asked')");
                    $st->execute([$id, $user_id, $now]);
                    $asked = $st->rowCount() ? $c : null; // 0: a member, or asked already
                    return '';
                });
                $done = 'You asked to join. The teacher in charge will answer.';
                if ($text === '' && $asked) {
                    clubs_tell_ask($pdo, $asked, $full_name);
                }
            } elseif ($do === 'withdraw' || $do === 'leave') {
                $st = $pdo->prepare("UPDATE club_members SET status = 'left', role = NULL, updated_at = ? WHERE club_id = ? AND student_id = ? AND status = ?");
                $st->execute([$now, $id, $user_id, $do === 'leave' ? 'member' : 'asked']);
                $text = $st->rowCount() ? '' : ($do === 'leave' ? 'You are not a member of that club.' : 'The teacher has already answered your request.');
                $done = $do === 'leave' ? 'You left the club.' : 'You took your request back.';
                if ($text === '' && $do === 'withdraw') {
                    clubs_ask_over($pdo, $id);
                } elseif ($text === '' && ($c = life_clubs($pdo, 'c.id = ?', [$id])[$id] ?? null)) {
                    $url = 'academics/clubs.php?club=' . $id;
                    notice($pdo, 'club_ask', 'staff', [clubs_teacher($pdo, $c)], 'Club news', [$full_name . ' left ' . $c['name'] . '.', 'A student left ' . $c['name'] . '.'], ['staffs' => $url, 'admin' => $url], 'left' . $id . '-' . $user_id);
                    clubs_tell_parents($pdo, [$user_id], $id, ' left ' . $c['name'] . '.');
                }
            }
        } catch (PDOException $e) {
            error_log('student clubs: ' . $e->getMessage());
            $text = 'That could not be saved. Please try again.';
        }
    }
    student_flash($text !== '' ? $text : ($done ?: 'Nothing was changed.'), $text !== '' ? 'danger' : 'success');
    header('Location: clubs.php');
    exit;
}

$st = $pdo->prepare('SELECT club_id, status, role FROM club_members WHERE student_id = ?');
$st->execute([$user_id]);
$my = array_column($st->fetchAll(PDO::FETCH_ASSOC), null, 'club_id');
$mine = $others = [];
foreach (life_clubs($pdo, 'c.status = 1') as $id => $c) {
    $c['my'] = $my[$id]['status'] ?? '';
    $c['role'] = $my[$id]['role'] ?? '';
    if (in_array($c['my'], ['member', 'asked'], true)) {
        $mine[$id] = $c;
    } elseif (life_for_class($c['classes'], $classId)) {
        $others[$id] = $c;
    }
}
// Names of those with a role, for the clubs on this page only.
$roles = [];
if ($ids = array_keys($mine + $others)) {
    $st = $pdo->prepare("SELECT m.club_id, m.role, TRIM(CONCAT_WS(' ', s.firstName, s.lastName)) AS name, TRIM(c.class) AS class FROM club_members m JOIN students s ON s.id = m.student_id AND s.status = 1 LEFT JOIN classes c ON c.id = s.class_id
        WHERE m.status = 'member' AND m.role IS NOT NULL AND m.role != '' AND m.club_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY m.id');
    $st->execute($ids);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $roles[$r['club_id']][] = $r;
    }
}

$club = static function (array $c) use ($roles): string {
    $id = (int) $c['id'];
    $full = $c['places'] !== null && (int) $c['members'] >= (int) $c['places'];
    $badge = $c['my'] === 'member' ? '<span class="badge badge-success ml-auto">' . sp_h($c['role'] ?: 'Member') . '</span>' : ($c['my'] === 'asked' ? '<span class="badge badge-warning ml-auto">Waiting</span>'
        : ($full ? '<span class="badge badge-secondary ml-auto">Full</span>' : (!$c['joining'] ? '<span class="badge badge-secondary ml-auto">Joining closed</span>' : '')));
    $facts = [['Meets', $c['meets']], ['Place', $c['place']], ['Teacher', $c['teacher']],
        ['Places', $c['places'] === null ? '' : ($full ? 'All ' . (int) $c['places'] . ' taken' : (int) $c['places'] - (int) $c['members'] . ' of ' . (int) $c['places'] . ' left')]];
    foreach ($roles[$id] ?? [] as $r) {
        $facts[] = [$r['role'], $r['name'] . ', ' . $r['class']];
    }
    $facts = array_filter($facts, static fn($f) => (string) $f[1] !== '');
    $out = '<details class="fold life-in" id="club' . $id . '"' . ($c['my'] === 'member' ? ' open' : '') . '><summary><span class="row-ico is-accent"><i class="fe fe-' . life_club_icon($c) . '" aria-hidden="true"></i></span><span class="row-main"><strong>' . sp_h($c['name']) . '</strong>'
        . ($c['meets'] ? '<small class="d-block text-muted">' . sp_h($c['meets']) . '</small>' : '') . '</span>' . $badge . '</summary>' . ($c['about'] ? '<p class="life-text">' . sp_h($c['about']) . '</p>' : '');
    if ($facts) {
        $out .= '<dl class="kv mb-3">';
        foreach ($facts as [$k, $v]) {
            $out .= '<dt>' . sp_h($k) . '</dt><dd>' . sp_h($v) . '</dd>';
        }
        $out .= '</dl>';
    }
    if ($c['my'] === 'member') {
        return $out . life_form('leave', ['club' => $id], '<button class="btn btn-secondary">Leave the club</button>', 'Leave ' . $c['name'] . '? To come back you must ask again.') . '</details>';
    }
    if ($c['my'] === 'asked') {
        return $out . '<p class="text-muted">You asked to join. The teacher in charge will answer.</p>' . life_form('withdraw', ['club' => $id], '<button class="btn btn-secondary">Take back my request</button>') . '</details>';
    }
    return $out . ($c['my'] === 'declined' ? '<p class="text-muted">Your last request was not accepted. You can talk to the teacher in charge.</p>' : '')
        . ($full ? '<p class="text-muted mb-0">There is no place left now.</p>' : ($c['joining'] ? life_form('ask', ['club' => $id], '<button class="btn btn-primary">Ask to join</button>') : '<p class="text-muted mb-0">This club is not taking new members now.</p>')) . '</details>';
};

$pageTitle = 'Clubs';
$extraHead = life_css();
require __DIR__ . '/../includes/page-top.php';
?>
<div class="phead"><div><h1 class="page-title">Clubs</h1><p>Ask to join a club for your class. The teacher in charge accepts you.</p></div></div>
<?php if ($mine): ?>
  <section class="block"><header class="block-head"><h2>My clubs</h2></header><?= implode('', array_map($club, $mine)) ?></section>
<?php endif; ?>
<?php if ($others || !$mine): ?>
  <section class="block">
    <header class="block-head"><h2><?= $mine ? 'Other clubs' : 'Clubs for ' . sp_h($student['class']) ?></h2></header>
    <?= $others ? implode('', array_map($club, $others)) : ui_empty('No clubs for your class yet', 'When the school opens a club for your class, it shows here.', 'users') ?>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
