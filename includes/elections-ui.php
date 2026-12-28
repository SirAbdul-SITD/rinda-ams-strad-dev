<?php
/**
 * Prefect elections, the school office's side: make an election with its posts and candidates, open and close the vote,
 * see how many have voted while it is open, and the counts only when it is closed.
 *
 * The vote is secret. election_voters says only that a student has voted, election_candidates.votes is only a number;
 * nothing says who chose whom, so the office cannot look it up either. Posts and candidates change only in a draft,
 * and a closed election is never opened again.
 */
declare(strict_types=1);

require_once __DIR__ . '/school-life.php';
require_once __DIR__ . '/notices.php';

function elections_get(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT * FROM elections WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function elections_voted(PDO $pdo, int $id): int
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM election_voters WHERE election_id = ?');
    $st->execute([$id]);
    return (int) $st->fetchColumn();
}

/** Classes that vote: those chosen, with the portal on. */
function elections_classes(PDO $pdo, array $e): array
{
    return array_filter(sp_all_classes($pdo), static fn($c) => $c['on'] && life_for_class($e['classes'], $c['id']));
}

/** A posted date and time as seconds, 0 when empty, null when it is not one. */
function elections_time(string $key): ?int
{
    $v = trim((string) (is_string($_POST[$key] ?? null) ? $_POST[$key] : ''));
    if ($v === '') {
        return 0;
    }
    $d = DateTime::createFromFormat('!Y-m-d\TH:i', substr($v, 0, 16));
    return $d && $d->format('Y-m-d\TH:i') === substr($v, 0, 16) ? $d->getTimestamp() : null;
}

/**
 * Runs $f($election) with the election locked, so that no vote is counted halfway through a change and no change is made after voting began.
 * $states: the states this may be done in.
 */
function elections_change(PDO $pdo, int $id, array $states, callable $f): string
{
    return life_tx($pdo, static function () use ($pdo, $id, $states, $f): string {
        $st = $pdo->prepare('SELECT * FROM elections WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $e = $st->fetch(PDO::FETCH_ASSOC);
        if (!$e) {
            return 'That election is no longer there.';
        }
        if (!in_array(life_election_state($e), $states, true)) {
            return $states === ['draft'] ? 'Posts and candidates can be changed only before the vote is opened.' : 'That cannot be done at this stage of the election.';
        }
        return (string) $f($e);
    });
}

function elections_ui_post(PDO $pdo, array $viewer): void
{
    $self = $viewer['self'];
    if (!$viewer['office']) {
        sp_back('index.php', 'Elections are run by the school office.', 'danger');
    }
    $do = (string) ($_POST['do'] ?? '');
    $id = life_id($_POST, 'election');
    $here = $self . ($id ? '?election=' . $id : '');
    $back = $here;
    $why = '';
    $done = 'Saved.';
    $log = '';
    try {
        if ($do === 'save') {
            [$why, $id] = elections_save($pdo, $id);
            $done = 'Saved.';
            $log = 'Election saved';
            $back = $self . '?election=' . $id;
            if ($why !== '') {
                $_SESSION['elections_typed'] = ['at' => time()] + array_intersect_key($_POST, array_flip(['title', 'about', 'opens', 'closes', 'classes']));
                $back = $here . ($id ? '&edit=1' : '?new=1');
            }
        } elseif ($do === 'post_save') {
            $post = life_id($_POST, 'post');
            $title = life_text('title', 120);
            $why = $title === '' ? 'Write the name of the post.' : elections_change($pdo, $id, ['draft'], static function () use ($pdo, $id, $post, $title): string {
                if ($post) {
                    $pdo->prepare('UPDATE election_posts SET title = ? WHERE id = ? AND election_id = ?')->execute([$title, $post, $id]);
                    return '';
                }
                $st = $pdo->prepare('SELECT COALESCE(MAX(position), 0) + 1, COUNT(*) FROM election_posts WHERE election_id = ?');
                $st->execute([$id]);
                [$next, $n] = $st->fetch(PDO::FETCH_NUM);
                if ((int) $n >= 40) {
                    return 'An election can have up to 40 posts.';
                }
                $pdo->prepare('INSERT INTO election_posts (election_id, title, position) VALUES (?, ?, ?)')->execute([$id, $title, (int) $next]);
                return '';
            });
        } elseif ($do === 'post_delete') {
            $post = life_id($_POST, 'post');
            $why = elections_change($pdo, $id, ['draft'], static function () use ($pdo, $id, $post): string {
                $pdo->prepare('DELETE k FROM election_candidates k JOIN election_posts p ON p.id = k.post_id WHERE p.id = ? AND p.election_id = ?')->execute([$post, $id]);
                $pdo->prepare('DELETE FROM election_posts WHERE id = ? AND election_id = ?')->execute([$post, $id]);
                return '';
            });
            $done = 'The post was removed.';
        } elseif ($do === 'add') {
            $post = life_id($_POST, 'post');
            $student = life_id($_POST, 'student');
            $motto = life_text('motto', 300);
            $why = elections_change($pdo, $id, ['draft'], static function () use ($pdo, $id, $post, $student, $motto): string {
                $st = $pdo->prepare('SELECT 1 FROM election_posts WHERE id = ? AND election_id = ?');
                $st->execute([$post, $id]);
                if (!$st->fetchColumn()) {
                    return 'That post is no longer there.';
                }
                $st = $pdo->prepare('SELECT 1 FROM students WHERE id = ? AND status = 1');
                $st->execute([$student]);
                if (!$st->fetchColumn()) {
                    return 'Choose a student.';
                }
                $st = $pdo->prepare('INSERT IGNORE INTO election_candidates (post_id, student_id, motto) VALUES (?, ?, ?)');
                $st->execute([$post, $student, $motto !== '' ? $motto : null]);
                return $st->rowCount() ? '' : 'That student is already a candidate for this post.';
            });
            $done = 'The candidate was added.';
            if ($why !== '') {
                $back = $here . '&post=' . $post . '&class=' . life_id($_POST, 'class');
            }
        } elseif ($do === 'motto' || $do === 'drop') {
            $k = life_id($_POST, 'candidate');
            $motto = life_text('motto', 300);
            $why = elections_change($pdo, $id, ['draft'], static function () use ($pdo, $id, $k, $motto, $do): string {
                if ($do === 'drop') {
                    $pdo->prepare('DELETE k FROM election_candidates k JOIN election_posts p ON p.id = k.post_id WHERE k.id = ? AND p.election_id = ?')->execute([$k, $id]);
                } else {
                    $pdo->prepare('UPDATE election_candidates k JOIN election_posts p ON p.id = k.post_id SET k.motto = ? WHERE k.id = ? AND p.election_id = ?')->execute([$motto !== '' ? $motto : null, $k, $id]);
                }
                return '';
            });
            $done = $do === 'drop' ? 'The candidate was removed.' : 'Saved.';
        } elseif ($do === 'open') {
            $e = [];
            $why = elections_change($pdo, $id, ['draft'], static function (array $row) use ($pdo, $id, &$e): string {
                $e = $row;
                $wrong = elections_not_ready($pdo, $e);
                if ($wrong) {
                    return $wrong[0];
                }
                $e['opens_at'] = max(time(), (int) $e['opens_at']);
                // No votes can exist yet: the counts start from nothing.
                $pdo->prepare('UPDATE election_candidates k JOIN election_posts p ON p.id = k.post_id SET k.votes = 0 WHERE p.election_id = ?')->execute([$id]);
                $pdo->prepare("UPDATE elections SET status = 'open', opens_at = ? WHERE id = ?")->execute([$e['opens_at'], $id]);
                return '';
            });
            if ($why === '') {
                $now = $e['opens_at'] <= time();
                $done = $now ? 'Voting is open.' : 'Voting opens by itself on ' . life_when((int) $e['opens_at']) . '.';
                $log = 'Election opened';
                require_once __DIR__ . '/notices.php';
                if ($now) {
                    notice_once($pdo, 'vote_open', $id . '-' . $e['opens_at']); // told here, so the reminders do not say it again
                    elections_tell($pdo, $e, 'Voting is open', $e['title'] . ': vote before ' . life_when((int) $e['closes_at']) . '.', 'dashboard/elections.php?vote=' . $id, 'vote_open', 'e' . $id);
                }
                foreach (life_posts($pdo, $id) as $p) {
                    sp_push($pdo, array_column($p['candidates'], 'student_id'), 'Election', ['You are a candidate for ' . $p['title'] . ' in ' . $e['title'] . '.', 'There is news for you about an election.'], 'dashboard/elections.php', 'vote_results', 'post' . $p['id']);
                }
            }
        } elseif ($do === 'draft') {
            $why = elections_change($pdo, $id, ['soon'], static function () use ($pdo, $id): string {
                $pdo->prepare("UPDATE elections SET status = 'draft' WHERE id = ?")->execute([$id]);
                return '';
            });
            $done = 'It is a draft again. Students no longer see it.';
            foreach ($why === '' ? life_posts($pdo, $id) : [] as $p) {
                notice_drop($pdo, 'vote_results', 'post' . $p['id']);
            }
        } elseif ($do === 'later') {
            $old = [];
            $to = elections_time('closes');
            $why = !$to || $to <= time() ? 'Choose a closing time that is still to come.' : elections_change($pdo, $id, ['open', 'soon'], static function (array $e) use ($pdo, $id, $to, &$old): string {
                $old = $e;
                if ($to <= (int) $e['opens_at']) {
                    return 'Voting must close after it opens.';
                }
                $pdo->prepare('UPDATE elections SET closes_at = ? WHERE id = ?')->execute([$to, $id]);
                return '';
            });
            $done = 'Voting now closes ' . life_when($to) . '.';
            $log = 'Election closing time changed';
            if ($why === '' && (int) $old['closes_at'] !== $to && life_election_state($old) === 'open') {
                elections_tell($pdo, $old, 'Voting time changed', 'You can vote in ' . $old['title'] . ' until ' . life_when($to) . '.', 'dashboard/elections.php?vote=' . $id, 'vote_open', 'e' . $id);
            }
        } elseif ($do === 'close') {
            $why = elections_change($pdo, $id, ['open'], static function () use ($pdo, $id): string {
                $pdo->prepare("UPDATE elections SET status = 'closed', closes_at = ? WHERE id = ?")->execute([time(), $id]);
                return '';
            });
            $done = 'Voting is closed. Only the office sees the counts until you publish them.';
            $log = 'Election closed';
        } elseif ($do === 'publish' || $do === 'hide') {
            $e = [];
            $why = elections_change($pdo, $id, [$do === 'publish' ? 'closed' : 'published'], static function (array $row) use ($pdo, $id, $do, &$e): string {
                $e = $row;
                $pdo->prepare('UPDATE elections SET status = ? WHERE id = ?')->execute([$do === 'publish' ? 'published' : 'closed', $id]);
                return '';
            });
            $done = $do === 'publish' ? 'The results are out: the classes that voted can see them.' : 'Students no longer see the results.';
            $log = $do === 'publish' ? 'Election results published' : 'Election results hidden';
            if ($why === '' && $do === 'hide') {
                require_once __DIR__ . '/notices.php';
                notice_drop($pdo, 'vote_results', 'e' . $id);
            }
            if ($why === '' && $do === 'publish') {
                elections_tell($pdo, $e, 'Election results', 'The results of ' . $e['title'] . ' are out.', 'dashboard/elections.php?results=' . $id, 'vote_results', 'e' . $id);
            }
        } elseif ($do === 'delete') {
            $why = elections_change($pdo, $id, ['draft'], static function () use ($pdo, $id): string {
                $pdo->prepare('DELETE k FROM election_candidates k JOIN election_posts p ON p.id = k.post_id WHERE p.election_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM election_posts WHERE election_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM elections WHERE id = ?')->execute([$id]);
                return '';
            });
            $done = 'The draft was deleted.';
            $log = 'Election draft deleted';
            $back = $why === '' ? $self : $here;
        } else {
            $why = 'Nothing was changed.';
        }
    } catch (PDOException $e) {
        error_log('elections: ' . $e->getMessage());
        sp_back($here, 'That could not be saved. Please try again.', 'danger');
    }
    if ($why === '' && $log !== '') {
        sp_log($pdo, $viewer, $log, 'election #' . $id);
    }
    sp_back($back, $why !== '' ? $why : $done, $why !== '' ? 'danger' : 'success');
}

/**
 * Tells the students of the classes that vote (by their own class, as the vote itself does). About the vote: only those who have
 * not voted. About the results: only those who were not told before, so hiding and publishing again says nothing new.
 */
function elections_tell(PDO $pdo, array $e, string $title, string $body, string $url, string $kind, string $ref): void
{
    try {
        $classes = array_map('intval', array_column(elections_classes($pdo, $e), 'id'));
        if (!$classes) {
            return;
        }
        $st = $pdo->prepare('SELECT s.id FROM students s JOIN student_accounts a ON a.student_id = s.id AND a.blocked = 0 WHERE s.status = 1 AND s.class_id IN (' . implode(',', $classes) . ')'
            . ($kind === 'vote_open' ? ' AND NOT EXISTS (SELECT 1 FROM election_voters v WHERE v.election_id = ? AND v.student_id = s.id)' : ''));
        $st->execute($kind === 'vote_open' ? [(int) $e['id']] : []);
        $ids = $st->fetchAll(PDO::FETCH_COLUMN);
        if ($kind === 'vote_results') {
            try {
                $st = $pdo->prepare("SELECT user_id FROM app_notices WHERE who = 'student' AND kind = ? AND ref = ?");
                $st->execute([$kind, $ref]);
                $ids = array_diff($ids, $st->fetchAll(PDO::FETCH_COLUMN));
            } catch (Throwable $x) {
                // no notice was ever made here
            }
        }
        sp_push($pdo, $ids, $title, $body, $url, $kind, $ref);
    } catch (Throwable $x) {
        error_log('elections, notice: ' . $x->getMessage());
    }
}

/** Saves title, text, classes and times: [why not, id]. */
function elections_save(PDO $pdo, int $id): array
{
    $title = life_text('title', 150);
    $classes = life_classes_posted($pdo);
    $opens = elections_time('opens');
    $closes = elections_time('closes');
    if ($title === '') {
        return ['Give the election a name.', $id];
    }
    if ($classes === false) {
        return ['Choose the classes again.', $id];
    }
    if ($opens === null || $closes === null) {
        return ['Check the opening and closing times.', $id];
    }
    if ($opens && $closes && $closes <= $opens) {
        return ['Voting must close after it opens.', $id];
    }
    $row = [$title, life_text('about', 2000, true) ?: null, $classes, $opens ?: null, $closes ?: null];
    if (!$id) {
        $pdo->prepare("INSERT INTO elections (title, about, classes, opens_at, closes_at, status, created_at) VALUES (?, ?, ?, ?, ?, 'draft', ?)")->execute(array_merge($row, [date('Y-m-d H:i:s')]));
        return ['', (int) $pdo->lastInsertId()];
    }
    return [elections_change($pdo, $id, ['draft'], static function () use ($pdo, $id, $row): string {
        $pdo->prepare('UPDATE elections SET title = ?, about = ?, classes = ?, opens_at = ?, closes_at = ? WHERE id = ?')->execute(array_merge($row, [$id]));
        return '';
    }), $id];
}

/** What is still missing before the vote can be opened. */
function elections_not_ready(PDO $pdo, array $e): array
{
    $out = [];
    $posts = life_posts($pdo, (int) $e['id']);
    if (!$posts) {
        $out[] = 'Add at least one post, for example Head girl.';
    }
    foreach ($posts as $p) {
        if (!$p['candidates']) {
            $out[] = 'Add a candidate for ' . $p['title'] . '.';
        }
    }
    if (!$e['closes_at']) {
        $out[] = 'Choose when voting closes.';
    } elseif ((int) $e['closes_at'] <= max(time(), (int) $e['opens_at'])) {
        $out[] = 'The closing time has passed. Choose a new one.';
    }
    if (!elections_classes($pdo, $e)) {
        $out[] = 'Choose classes that use the student portal.';
    }
    return $out;
}

function elections_badge(string $state): string
{
    [$tone, $text] = ['draft' => ['secondary', 'Draft'], 'soon' => ['info', 'Opens soon'], 'open' => ['success', 'Voting is open'], 'closed' => ['warning', 'Closed'], 'published' => ['info', 'Results are out']][$state];
    return '<span class="badge badge-' . $tone . '">' . $text . '</span>';
}

function elections_ui_html(PDO $pdo, array $viewer): string
{
    if (!$viewer['office']) {
        header('Location: index.php');
        exit;
    }
    $self = sp_h($viewer['self']);
    $e = elections_get($pdo, life_id($_GET, 'election'));
    if ($e) {
        $state = life_election_state($e);
        if ($state === 'draft' && isset($_GET['edit'])) {
            return life_css() . elections_form($pdo, $viewer, $e);
        }
        if ($state === 'draft' && isset($_GET['post']) && ($p = life_posts($pdo, (int) $e['id'])[life_id($_GET, 'post')] ?? null)) {
            return life_css() . elections_pick($pdo, $viewer, $e, $p);
        }
        return life_css() . elections_page($pdo, $viewer, $e, $state);
    }
    if (isset($_GET['new'])) {
        return life_css() . elections_form($pdo, $viewer, null);
    }
    $all = $pdo->query('SELECT e.*, (SELECT COUNT(*) FROM election_posts p WHERE p.election_id = e.id) AS posts, (SELECT COUNT(*) FROM election_voters v WHERE v.election_id = e.id) AS voted FROM elections e ORDER BY e.id DESC')->fetchAll(PDO::FETCH_ASSOC);
    $new = '<a class="btn btn-primary" href="' . $self . '?new=1"><i class="fe fe-plus" aria-hidden="true"></i> New election</a>';
    $out = '<div class="phead"><div><h1 class="page-title">Elections</h1><p>Students vote in the student portal. The vote is secret: nobody can look up who chose whom.</p></div><div class="phead-actions">' . ($all ? $new : '') . '</div></div><section class="block">';
    if (!$all) {
        return $out . ui_empty('No elections yet', 'Add the posts and the candidates first. Students see nothing until you open the vote.', 'check-circle', $new) . '</section>';
    }
    $out .= '<ul class="rows">';
    foreach ($all as $e) {
        $state = life_election_state($e);
        $sub = $state === 'draft' ? '' : ($state === 'soon' ? ' · opens ' . life_when((int) $e['opens_at']) : ' · ' . (int) $e['voted'] . ' voted · ' . ($state === 'open' ? 'closes ' : 'closed ') . life_when((int) $e['closes_at']));
        $out .= '<li class="is-link"><span class="row-ico is-accent"><i class="fe fe-check-circle" aria-hidden="true"></i></span><span class="row-main"><a class="stretched-link text-reset" href="' . $self . '?election=' . (int) $e['id'] . '"><strong>' . sp_h($e['title']) . '</strong></a><small>'
            . life_n((int) $e['posts'], 'post') . sp_h($sub) . '</small></span>' . elections_badge($state) . '</li>';
    }
    return $out . '</ul></section>';
}

function elections_page(PDO $pdo, array $viewer, array $e, string $state): string
{
    $id = (int) $e['id'];
    $self = sp_h($viewer['self']);
    $h = ['election' => $id];
    $counted = $state === 'closed' || $state === 'published';
    $posts = life_posts($pdo, $id, $counted); // the counts are not even read before the vote is closed
    $missing = $state === 'draft' ? elections_not_ready($pdo, $e) : [];
    $times = array_filter([$e['opens_at'] ? ($state === 'draft' || $state === 'soon' ? 'Opens ' : 'Opened ') . life_when((int) $e['opens_at']) : ($state === 'draft' ? 'Opens when you open it' : ''),
        $e['closes_at'] ? ($counted ? 'Closed ' : 'Closes ') . life_when((int) $e['closes_at']) : '']);

    $out = '<div class="phead"><div><h1 class="page-title">' . sp_h($e['title']) . '</h1><p>' . elections_badge($state) . ' ' . sp_h(implode(' · ', $times)) . '<br>' . sp_h(life_class_names($pdo, $e['classes'])) . '</p></div><div class="phead-actions">'
        . '<a class="btn btn-secondary" href="' . $self . '">All elections</a>';
    if ($state === 'draft') {
        $later = (int) $e['opens_at'] > time();
        $out .= '<a class="btn btn-secondary" href="' . $self . '?election=' . $id . '&amp;edit=1">Edit</a>'
            . ($missing ? '' : life_form('open', $h, '<button class="btn btn-primary">' . ($later ? 'Set to open' : 'Open the vote now') . '</button>', $later ? 'Open the vote on ' . life_when((int) $e['opens_at']) . '? Once voting has begun, posts and candidates cannot be changed.'
                : 'Open the vote now? Posts and candidates cannot be changed after this.'));
    } elseif ($state === 'soon') {
        $out .= life_form('draft', $h, '<button class="btn btn-secondary">Make it a draft again</button>');
    } elseif ($state === 'open') {
        $out .= life_form('close', $h, '<button class="btn btn-primary">Close the vote now</button>', 'Close the vote now? It cannot be opened again.');
    } elseif ($state === 'closed') {
        $out .= life_form('publish', $h, '<button class="btn btn-primary">Publish the results</button>', 'Show the results to the classes that voted?');
    } else {
        $out .= life_form('hide', $h, '<button class="btn btn-secondary">Hide the results</button>', 'Hide the results from students?');
    }
    $out .= '</div></div>';

    if ($state !== 'draft' && $state !== 'soon') {
        // By the class a voter is in today, and only numbers.
        $classes = elections_classes($pdo, $e);
        $st = $pdo->prepare('SELECT s.class_id, COUNT(*) FROM election_voters v JOIN students s ON s.id = v.student_id WHERE v.election_id = ? GROUP BY s.class_id');
        $st->execute([$id]);
        $voted = $st->fetchAll(PDO::FETCH_KEY_PAIR);
        $total = elections_voted($pdo, $id);
        $can = array_sum(array_column($classes, 'students'));
        $out .= '<section class="block"><header class="block-head"><h2>Turnout</h2><p>' . $total . ' of ' . life_n($can, 'student') . ' voted</p></header><ul class="rows">';
        foreach ($classes as $c) {
            $n = (int) ($voted[$c['id']] ?? 0);
            $out .= '<li><span class="row-main"><strong>' . sp_h($c['class']) . '</strong><span class="meter mt-2 d-block"><span style="width:' . ($c['students'] ? min(100, round($n / $c['students'] * 100)) : 0) . '%"></span></span></span><span class="row-end"><strong>' . $n . '</strong> of ' . $c['students'] . '</span></li>';
        }
        $out .= '</ul>' . ($counted ? '' : '<p class="text-muted life-in pt-3 mb-3 border-top">The counts show here after the vote is closed.</p>') . '</section>';
    }
    if ($state === 'open' || $state === 'soon') {
        $out .= '<section class="block"><header class="block-head"><h2>Closing time</h2></header><div class="block-body">'
            . life_form('later', $h, '<div class="d-flex flex-wrap align-items-end" style="gap:.75rem"><div><label for="closes">Voting closes</label><input class="form-control" type="datetime-local" id="closes" name="closes" required value="' . date('Y-m-d\TH:i', (int) $e['closes_at']) . '"></div><button class="btn btn-secondary">Change</button></div>', '', 'd-block')
            . '</div></section>';
    }
    if ($counted) {
        return $out . life_results_html($posts);
    }
    if ($missing) {
        $out .= '<div class="alert alert-warning"><strong>Before you can open the vote:</strong><ul class="mb-0 pl-3">' . implode('', array_map(static fn($m) => '<li>' . sp_h($m) . '</li>', $missing)) . '</ul></div>';
    }
    if ($e['about']) {
        $out .= '<section class="block"><header class="block-head"><h2>What students read</h2></header><div class="block-body life-text">' . sp_h($e['about']) . '</div></section>';
    }
    foreach ($posts as $p) {
        $pid = (int) $p['id'];
        $out .= '<section class="block"><header class="block-head"><h2>' . sp_h($p['title']) . '</h2>' . ($state === 'draft' ? '<a class="btn btn-sm btn-secondary" href="' . $self . '?election=' . $id . '&amp;post=' . $pid . '">Add a candidate</a>' : '') . '</header>';
        if (!$p['candidates']) {
            $out .= '<p class="text-muted life-in">No candidates yet.</p>';
        } elseif ($state !== 'draft') {
            $out .= '<ul class="rows">';
        }
        foreach ($p['candidates'] as $k) {
            $main = ui_avatar((string) $k['name'], sp_photo($k)) . '<span class="row-main"><strong>' . sp_h($k['name'] ?: 'Former student') . '</strong><small class="d-block text-muted">' . sp_h($k['class'] . ($k['motto'] ? ' · ' . $k['motto'] : '')) . '</small></span>';
            $out .= $state !== 'draft' ? '<li>' . $main . '</li>' : '<details class="fold life-in"><summary>' . $main . '</summary>'
                . life_form('motto', $h + ['candidate' => (int) $k['id']], '<label for="motto' . (int) $k['id'] . '">Motto</label><div class="d-flex mb-3" style="gap:.5rem"><input class="form-control" id="motto' . (int) $k['id'] . '" name="motto" maxlength="300" value="' . sp_h($k['motto']) . '"><button class="btn btn-primary">Save</button></div>', '', 'd-block')
                . life_form('drop', $h + ['candidate' => (int) $k['id']], '<button class="btn btn-sm btn-secondary">Remove the candidate</button>', 'Remove ' . $k['name'] . ' from ' . $p['title'] . '?') . '</details>';
        }
        if ($state === 'draft') {
            $out .= '<details class="fold life-in"><summary class="text-muted">Rename or remove this post</summary>'
                . life_form('post_save', $h + ['post' => $pid], '<label for="post' . $pid . '">Name of the post</label><div class="d-flex mb-3" style="gap:.5rem"><input class="form-control" id="post' . $pid . '" name="title" maxlength="120" required value="' . sp_h($p['title']) . '"><button class="btn btn-primary">Save</button></div>', '', 'd-block')
                . life_form('post_delete', $h + ['post' => $pid], '<button class="btn btn-sm btn-secondary">Remove the post</button>', 'Remove ' . $p['title'] . ' and its candidates?') . '</details>';
        } elseif ($p['candidates']) {
            $out .= '</ul>';
        }
        $out .= '</section>';
    }
    if ($state === 'draft') {
        $out .= '<section class="block"><header class="block-head"><h2>Add a post</h2></header><div class="block-body">'
            . life_form('post_save', $h, '<label for="newpost">Name of the post</label><div class="d-flex" style="gap:.5rem;max-width:30rem"><input class="form-control" id="newpost" name="title" maxlength="120" required placeholder="For example Head girl"><button class="btn btn-primary">Add</button></div>', '', 'd-block')
            . '</div></section><section class="block"><header class="block-head"><h2>Delete this draft</h2></header><div class="block-body">'
            . life_form('delete', $h, '<button class="btn btn-secondary">Delete the draft</button>', 'Delete ' . $e['title'] . ' with its posts and candidates?') . '</div></section>';
    }
    return $out;
}

/** Choose a candidate: first the class, then the student. */
function elections_pick(PDO $pdo, array $viewer, array $e, array $post): string
{
    $url = $viewer['self'] . '?election=' . (int) $e['id'];
    $classId = life_id($_GET, 'class');
    $classes = sp_all_classes($pdo);
    $out = '<div class="phead"><div><h1 class="page-title">Candidate for ' . sp_h($post['title']) . '</h1><p>Choose the class, then the student.</p></div><div class="phead-actions"><a class="btn btn-secondary" href="' . sp_h($url) . '">Back</a></div></div><div class="chips">';
    foreach (array_reverse($classes) as $c) { // the oldest first: they are usually the candidates
        if ($c['students']) {
            $out .= '<a class="chip"' . ($c['id'] === $classId ? ' aria-current="true"' : '') . ' href="' . sp_h($url . '&post=' . (int) $post['id'] . '&class=' . $c['id']) . '">' . sp_h($c['class']) . '</a>';
        }
    }
    $out .= '</div>';
    if (!isset($classes[$classId])) {
        return $out;
    }
    $st = $pdo->prepare("SELECT id, TRIM(CONCAT(firstName, ' ', lastName)) AS name, admission_no, photo FROM students WHERE class_id = ? AND status = 1 ORDER BY firstName, lastName, id");
    $st->execute([$classId]);
    $taken = array_column($post['candidates'], 'student_id');
    $list = '';
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $s) {
        if (!in_array($s['id'], $taken, false)) {
            $list .= '<label class="life-pick"><input type="radio" name="student" value="' . (int) $s['id'] . '" required>' . ui_avatar($s['name'], sp_photo($s)) . '<span class="row-main"><strong>' . sp_h($s['name']) . '</strong><small>' . sp_h($s['admission_no']) . '</small></span></label>';
        }
    }
    return $out . '<section class="block"><header class="block-head"><h2>' . sp_h($classes[$classId]['class']) . '</h2></header>' . ($list === '' ? '<p class="text-muted life-in">Every student of this class is already a candidate.</p></section>'
        : life_form('add', ['election' => (int) $e['id'], 'post' => (int) $post['id'], 'class' => $classId], $list . '<div class="block-body border-top pt-3"><label for="motto">Motto (may be empty)</label><input class="form-control mb-3" id="motto" name="motto" maxlength="300"><button class="btn btn-primary">Add the candidate</button></div>', '', 'd-block') . '</section>');
}

function elections_form(PDO $pdo, array $viewer, ?array $e): string
{
    $time = static fn($t): string => $t ? date('Y-m-d\TH:i', (int) $t) : '';
    $v = ['title' => $e['title'] ?? '', 'about' => $e['about'] ?? '', 'opens' => $time($e['opens_at'] ?? 0), 'closes' => $time($e['closes_at'] ?? 0)];
    $classes = $e['classes'] ?? null;
    $typed = $_SESSION['elections_typed'] ?? null;
    unset($_SESSION['elections_typed']);
    if (is_array($typed) && $typed['at'] > time() - 300) {
        foreach ($v as $k => $x) {
            $v[$k] = is_string($typed[$k] ?? null) ? $typed[$k] : $x;
        }
        $classes = is_array($typed['classes'] ?? null) ? json_encode(array_values($typed['classes'])) : null;
    }
    return '<div class="phead"><div><h1 class="page-title">' . ($e ? 'Edit the election' : 'New election') . '</h1><p>Students see nothing until you open the vote.</p></div></div><section class="block"><div class="block-body pt-4">'
        . life_form('save', ['election' => (int) ($e['id'] ?? 0)], '<div class="form-group"><label for="title">Name</label><input class="form-control" id="title" name="title" maxlength="150" required placeholder="For example Prefects 2026/2027" value="' . sp_h($v['title']) . '"></div>'
            . '<div class="form-group"><label for="about">A few words for students (may be empty)</label><textarea class="form-control" id="about" name="about" maxlength="2000" rows="3">' . sp_h($v['about']) . '</textarea></div>'
            . '<div class="form-row"><div class="form-group col-md-6"><label for="opens">Voting opens</label><input class="form-control" type="datetime-local" id="opens" name="opens" value="' . sp_h($v['opens']) . '"><small class="form-text">Leave empty to open it yourself with a button.</small></div>'
            . '<div class="form-group col-md-6"><label for="closes">Voting closes</label><input class="form-control" type="datetime-local" id="closes" name="closes" value="' . sp_h($v['closes']) . '"></div></div>'
            . life_class_boxes($pdo, $classes, 'Which classes vote?')
            . '<div class="form-actions"><a class="btn btn-secondary" href="' . sp_h($viewer['self'] . ($e ? '?election=' . (int) $e['id'] : '')) . '">Cancel</a><button class="btn btn-primary">Save</button></div>', '', 'd-block') . '</div></section>';
}
