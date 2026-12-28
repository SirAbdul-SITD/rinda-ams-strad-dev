<?php
// Prefect elections: vote once for all posts, and see the results when the school publishes them.
// The vote is secret. What the student chose is never written to the session, a log or any table with their name:
// between choosing and confirming it travels only in the form.
require __DIR__ . '/../settings.php';
student_need('elections');
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/school-life.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/student-page.php';

$classId = (int) $student['class_id'];
$get = static function (int $id) use ($pdo, $classId): ?array {
    $st = $pdo->prepare("SELECT * FROM elections WHERE id = ? AND status != 'draft'");
    $st->execute([$id]);
    $e = $st->fetch(PDO::FETCH_ASSOC);
    return $e && life_for_class($e['classes'], $classId) ? $e : null;
};
$voted = static function (int $id) use ($pdo, $user_id): bool {
    $st = $pdo->prepare('SELECT 1 FROM election_voters WHERE election_id = ? AND student_id = ?');
    $st->execute([$id, $user_id]);
    return (bool) $st->fetchColumn();
};
$away = static function (string $text, string $kind) {
    student_flash($text, $kind);
    header('Location: elections.php');
    exit;
};
$chosen = [];
$check = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $away('Your session expired. Your vote was not counted. Please try again.', 'danger');
    }
    $id = life_id($_POST, 'election');
    $step = (string) ($_POST['do'] ?? '');
    $vote = $get($id);
    if (!$vote || life_election_state($vote) !== 'open') {
        $away('This vote is not open.', 'danger');
    }
    $posts = life_posts($pdo, $id);
    foreach (is_array($_POST['pick'] ?? null) ? $_POST['pick'] : [] as $post => $k) {
        $k = is_scalar($k) ? (int) $k : 0;
        if ($k && isset($posts[(int) $post]['candidates'][$k])) {
            $chosen[(int) $post] = $k;
        }
    }
    if ($voted($id)) {
        $away('You have already voted. Each student votes once.', 'warning');
    }
    $wrong = $chosen ? '' : 'Choose at least one candidate.';
    if ($step === 'cast' && !$wrong) {
        sort($chosen); // always the same order, so that two votes never wait for each other
        try {
            $why = life_tx($pdo, static function () use ($pdo, $id, $user_id, $classId, $chosen): string {
                // The office closes the vote with this row locked: no vote is counted after that.
                $st = $pdo->prepare('SELECT * FROM elections WHERE id = ? LOCK IN SHARE MODE');
                $st->execute([$id]);
                $e = $st->fetch(PDO::FETCH_ASSOC);
                if (!$e || life_election_state($e) !== 'open' || !life_for_class($e['classes'], $classId)) {
                    return 'The vote has closed. Your vote was not counted.';
                }
                $st = $pdo->prepare('INSERT IGNORE INTO election_voters (election_id, student_id) VALUES (?, ?)');
                $st->execute([$id, $user_id]);
                if (!$st->rowCount()) {
                    return 'You have already voted. Each student votes once.';
                }
                $st = $pdo->prepare('UPDATE election_candidates k JOIN election_posts p ON p.id = k.post_id SET k.votes = k.votes + 1 WHERE k.id = ? AND p.election_id = ?');
                foreach ($chosen as $k) {
                    $st->execute([$k, $id]);
                    if ($st->rowCount() !== 1) {
                        return 'Your vote could not be counted. Please try again.';
                    }
                }
                return '';
            });
        } catch (Throwable $e) {
            error_log('election vote could not be saved: ' . $e->getCode()); // never the student or the choice
            $why = 'Your vote could not be counted. Please try again.';
        }
        $away($why !== '' ? $why : 'Thank you. Your vote is counted.', $why !== '' ? 'danger' : 'success');
    }
    $check = $step === 'check' && !$wrong;
} else {
    $wrong = '';
    $id = life_id($_GET, 'vote');
    $vote = $id ? $get($id) : null;
    if ($vote && (life_election_state($vote) !== 'open' || $voted($id))) {
        $vote = null;
    }
    $posts = $vote ? life_posts($pdo, $id) : [];
}

$out = '';
if ($vote) {
    $face = static fn(array $k): string => ui_avatar((string) $k['name'], sp_photo($k)) . '<span class="row-main"><strong>' . sp_h($k['name'] ?: 'Former student') . '</strong><small>' . sp_h($k['class']) . '</small>'
        . ($k['motto'] ? '<small>"' . sp_h($k['motto']) . '"</small>' : '') . '</span>';
    $out .= '<div class="phead"><div><h1 class="page-title">' . sp_h($vote['title']) . '</h1><p>' . ($check ? 'Check your choices. After you vote, nothing can be changed.' : 'Choose one candidate for each post. You vote once, and nobody can see whom you chose.') . '</p></div></div>'
        . ($wrong ? '<div class="alert alert-danger" role="alert">' . sp_h($wrong) . '</div>' : '');
    if ($check) {
        $hidden = ['election' => $id];
        $out .= '<section class="block"><header class="block-head"><h2>Your choices</h2></header><ul class="rows">';
        foreach ($posts as $p) {
            $k = $p['candidates'][$chosen[(int) $p['id']] ?? 0] ?? null;
            $out .= '<li>' . ($k ? ui_avatar((string) $k['name'], sp_photo($k)) : '<span class="row-ico"><i class="fe fe-minus" aria-hidden="true"></i></span>') . '<span class="row-main"><small>' . sp_h($p['title']) . '</small><strong>' . ($k ? sp_h($k['name'] . ', ' . $k['class']) : 'Nobody') . '</strong></span></li>';
            if ($k) {
                $hidden['pick[' . (int) $p['id'] . ']'] = (int) $k['id'];
            }
        }
        $out .= '</ul></section><div class="btn-row">' . life_form('cast', $hidden, '<button class="btn btn-primary">Cast my vote</button>') . life_form('change', $hidden, '<button class="btn btn-secondary">Change</button>') . '</div>';
    } else {
        $in = $vote['about'] ? '<div class="note"><i class="fe fe-info" aria-hidden="true"></i><p class="life-text mb-0">' . sp_h($vote['about']) . '</p></div>' : '';
        foreach ($posts as $p) {
            $name = 'pick[' . (int) $p['id'] . ']';
            $mine = $chosen[(int) $p['id']] ?? 0;
            $in .= '<fieldset class="block"><legend class="sr-only">' . sp_h($p['title']) . '</legend><div class="block-head"><h2>' . sp_h($p['title']) . '</h2></div>';
            foreach ($p['candidates'] as $k) {
                $in .= '<label class="life-pick"><input type="radio" name="' . $name . '" value="' . (int) $k['id'] . '"' . ($mine === (int) $k['id'] ? ' checked' : '') . '>' . $face($k) . '</label>';
            }
            $in .= '<label class="life-pick"><input type="radio" name="' . $name . '" value="0"' . ($mine ? '' : ' checked') . '><span class="row-main text-muted">Skip this post</span></label></fieldset>';
        }
        $out .= life_form('check', ['election' => $id], $in . '<div class="btn-row"><button class="btn btn-primary">Check my choices</button><a class="btn btn-secondary" href="elections.php">Not now</a></div>', '', 'd-block');
    }
} elseif (($id = life_id($_GET, 'results')) && ($e = $get($id)) && life_election_state($e) === 'published') {
    $out .= '<div class="phead"><div><h1 class="page-title">' . sp_h($e['title']) . '</h1><p>Results. Voting closed ' . sp_h(life_when((int) $e['closes_at'])) . '.</p></div><div class="phead-actions"><a class="btn btn-secondary" href="elections.php">All elections</a></div></div>' . life_results_html(life_posts($pdo, $id, true));
} else {
    $rows = '';
    $st = $pdo->prepare("SELECT e.*, EXISTS (SELECT 1 FROM election_voters v WHERE v.election_id = e.id AND v.student_id = ?) AS voted FROM elections e WHERE e.status != 'draft' ORDER BY e.closes_at DESC, e.id DESC LIMIT 100");
    $st->execute([$user_id]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $e) {
        if (!life_for_class($e['classes'], $classId)) {
            continue;
        }
        $state = life_election_state($e);
        $url = '';
        if ($state === 'soon') {
            $sub = 'Voting opens ' . life_when((int) $e['opens_at']);
            $right = '<span class="badge badge-secondary">Not open yet</span>';
        } elseif ($state === 'open') {
            $sub = 'Voting closes ' . life_when((int) $e['closes_at']);
            $right = $e['voted'] ? '<span class="badge badge-success">You have voted</span>' : '<span class="btn btn-sm btn-primary">Vote</span>';
            $url = $e['voted'] ? '' : 'elections.php?vote=' . (int) $e['id'];
        } elseif ($state === 'closed') {
            $sub = 'Voting has closed. The school has not given out the results yet.';
            $right = $e['voted'] ? '<span class="badge badge-success">You voted</span>' : '';
        } else {
            $sub = 'Voting closed ' . life_when((int) $e['closes_at']);
            $right = '<span class="badge badge-info">Results</span>';
            $url = 'elections.php?results=' . (int) $e['id'];
        }
        $rows .= student_row($state === 'published' ? 'award' : 'check-circle', (string) $e['title'], $sub, $right, $url);
    }
    $out .= '<div class="phead"><div><h1 class="page-title">Elections</h1><p>Your vote is secret. The school sees how many have voted, but nobody can see whom you chose.</p></div></div><section class="block">'
        . ($rows !== '' ? '<div class="rows">' . $rows . '</div>' : ui_empty('No elections now', 'When your class can vote, it shows here.', 'check-circle')) . '</section>';
}

$pageTitle = 'Elections';
$extraHead = life_css();
require __DIR__ . '/../includes/page-top.php';
echo $out;
require __DIR__ . '/../includes/page-bottom.php';
