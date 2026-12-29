<?php
// The school library: look for a book, ask for it, and see the books the student has and when they are due.
require __DIR__ . '/../settings.php';
student_need('library');
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../../includes/school-life.php';
require_once __DIR__ . '/../../includes/ui.php';

$q = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 80)) : '';
$category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
$page = max(1, life_id($_GET, 'page'));
$per = 30;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $text = 'Your session expired. Please try again.';
    $done = '';
    if (csrf_ok()) {
        $text = 'Nothing was changed.';
        try {
            if (($_POST['do'] ?? '') === 'ask') {
                $id = life_id($_POST, 'book');
                $text = life_tx($pdo, static function () use ($pdo, $id, $user_id): string {
                    // Locks this student's own row too, so that the limit holds when several are sent at once.
                    $pdo->prepare('SELECT student_id FROM student_accounts WHERE student_id = ? FOR UPDATE')->execute([$user_id]);
                    $st = $pdo->prepare('SELECT 1 FROM library_books WHERE id = ? AND status = 1 FOR UPDATE');
                    $st->execute([$id]);
                    if (!$st->fetchColumn()) {
                        return 'That book is no longer in the list.';
                    }
                    $st = $pdo->prepare("SELECT COALESCE(SUM(book_id = ?), 0), COALESCE(SUM(status = 'asked'), 0) FROM library_loans WHERE student_id = ? AND status IN ('asked', 'out')");
                    $st->execute([$id, $user_id]);
                    [$same, $asked] = array_map('intval', $st->fetch(PDO::FETCH_NUM));
                    if ($same) {
                        return 'You already have this book or asked for it.';
                    }
                    if ($asked >= LIFE_MAX_ASKED) {
                        return 'You can ask for up to ' . LIFE_MAX_ASKED . ' books at a time. Cancel one first.';
                    }
                    $pdo->prepare("INSERT INTO library_loans (book_id, student_id, status, asked_at) VALUES (?, ?, 'asked', ?)")->execute([$id, $user_id, date('Y-m-d H:i:s')]);
                    return '';
                });
                $done = 'You asked for the book. The library will answer.';
                if ($text === '') {
                    library_asked($pdo, $id, trim($student['firstName'] . ' ' . $student['lastName']));
                }
            } elseif (($_POST['do'] ?? '') === 'cancel') {
                $st = $pdo->prepare("UPDATE library_loans SET status = 'cancelled' WHERE id = ? AND student_id = ? AND status = 'asked'");
                $st->execute([life_id($_POST, 'loan'), $user_id]);
                $text = $st->rowCount() ? '' : 'The library has already answered this request.';
                $done = 'Your request is cancelled.';
                library_asked_none($pdo);
            }
        } catch (PDOException $e) {
            error_log('student library: ' . $e->getMessage());
            $text = 'That could not be saved. Please try again.';
        }
    }
    student_flash($text !== '' ? $text : $done, $text !== '' ? 'danger' : 'success');
    header('Location: library.php' . (($keep = array_filter(['q' => $q, 'category' => $category, 'page' => $page > 1 ? $page : ''])) ? '?' . http_build_query($keep) : ''));
    exit;
}

$st = $pdo->prepare("SELECT l.id, l.book_id, l.status, l.asked_at, l.borrowed_on, l.due_on, l.returned_on, b.title, b.author FROM library_loans l JOIN library_books b ON b.id = l.book_id
    WHERE l.student_id = ? AND l.status != 'cancelled' ORDER BY l.due_on, l.asked_at, l.id");
$st->execute([$user_id]);
$out = $asked = $past = $have = [];
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $l) {
    if ($l['status'] === 'returned') {
        $past[] = $l;
        continue;
    }
    $have[(int) $l['book_id']] = $l;
    $l['status'] === 'out' ? $out[] = $l : $asked[] = $l;
}
usort($past, static fn($a, $b) => [$b['returned_on'], $b['id']] <=> [$a['returned_on'], $a['id']]);
[$books, $total] = life_books($pdo, $q, $category, false, $page, $per);
$kinds = life_categories($pdo);

$finding = $q !== '' || $category !== '';
$pageTitle = 'Library';
$extraHead = life_css() . '<style>.lib-find{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem 1rem;margin-bottom:1.5rem}.lib-line{display:flex;flex:1 1 20rem;gap:.5rem}.lib-line .form-control{min-width:0}.lib-line .form-control,.lib-line .btn{min-height:44px}'
    . '.lib-kind{display:flex;align-items:center;gap:.5rem;margin:0;color:var(--text-2);font-size:.875rem;font-weight:400}.lib-kind select{max-width:11rem;min-height:44px;padding:0 .5rem;border:1px solid var(--border-2);border-radius:var(--r-md);background:var(--surface);color:var(--text)}'
    . '.lib-mine{display:inline-flex;align-items:center;gap:.375rem;min-height:44px}#mine,#asked{scroll-margin-top:5rem}</style>';
// A book found with the search box of the portal opens by itself.
$extraScripts = "<script>(function(){function go(){var d=/^#book\\d+$/.test(location.hash)&&document.getElementById(location.hash.slice(1));if(d){d.open=true;d.scrollIntoView({block:'center'})}var p=document.querySelector('.pal.on [data-pal-close]');if(p)p.click()}window.addEventListener('hashchange',go);document.addEventListener('click',function(e){var a=e.target.closest('.pal a');if(a&&a.href===location.href)setTimeout(go)});go()})()</script>";
require __DIR__ . '/../includes/page-top.php';
$cancel = static fn(array $l): string => life_form('cancel', ['loan' => (int) $l['id']], '<button class="btn btn-sm btn-secondary">Cancel</button>', 'Cancel your request for ' . $l['title'] . '?');
?>
<div class="phead"><div><h1 class="page-title">Library</h1><p>Look for a book and ask for it. The library tells you when you can collect it.</p></div></div>
<?php if ($books || $finding): ?>
  <form method="get" class="lib-find" role="search">
    <div class="lib-line"><input class="form-control" type="search" name="q" maxlength="80" placeholder="Title or author" aria-label="Find a book" value="<?= sp_h($q) ?>"><button class="btn btn-primary">Search</button></div>
    <?php if ($kinds): ?><label class="lib-kind"><span>Kind</span> <select name="category" onchange="this.form.submit()"><option value="">Every kind</option><?php foreach ($kinds as $k): ?><option<?= $k === $category ? ' selected' : '' ?>><?= sp_h($k) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <?php if ($finding && ($out || $asked)): $late = count(array_filter($out, static fn($l) => (string) $l['due_on'] < date('Y-m-d'))); // the results come first then ?>
      <a class="lib-mine" href="#<?= $out ? 'mine' : 'asked' ?>"><i class="fe fe-bookmark" aria-hidden="true"></i> My books: <?= implode(', ', array_filter([$out ? count($out) . ' with me' . ($late ? ' (' . $late . ' late)' : '') : '', $asked ? count($asked) . ' asked for' : ''])) ?></a>
    <?php endif; ?>
  </form>
<?php endif; ?>
<?php ob_start(); ?>
<?php if ($out): ?>
  <section class="block" id="mine"><header class="block-head"><h2>Books I have</h2></header><ul class="rows">
    <?php foreach ($out as $l): [$text, $tone] = life_due((string) $l['due_on']); ?>
      <li><span class="row-ico is-accent"><i class="fe fe-book-open" aria-hidden="true"></i></span><span class="row-main"><strong><?= sp_h($l['title']) ?></strong><small>Bring it back by <?= date('l j F', strtotime((string) $l['due_on'])) ?></small></span><span class="badge badge-<?= $tone ?>"><?= $text ?></span></li>
    <?php endforeach; ?>
  </ul></section>
<?php endif; ?>
<?php if ($asked): ?>
  <section class="block" id="asked"><header class="block-head"><h2>Books I asked for</h2></header><ul class="rows">
    <?php foreach ($asked as $l): ?>
      <li><span class="row-ico"><i class="fe fe-bookmark" aria-hidden="true"></i></span><span class="row-main"><strong><?= sp_h($l['title']) ?></strong><small>Asked <?= date('D j M', strtotime((string) $l['asked_at'])) ?> · waiting for the library</small></span><?= $cancel($l) ?></li>
    <?php endforeach; ?>
  </ul></section>
<?php endif; ?>
<?php $loans = (string) ob_get_clean(); ?>
<?= $finding ? '' : $loans ?>
<section class="block">
  <header class="block-head"><h2><?= $finding ? life_n($total, 'book') . ' found' : 'All books' ?></h2><?= $finding ? '<a href="library.php">Show all</a>' : '' ?></header>
  <?php if (!$books): ?>
    <?= $q !== '' || $category !== '' || $page > 1 ? ui_empty('No book found', 'Try fewer words, or only the author.', 'search') : ui_empty('No books in the list yet', 'When the library adds its books, you can look for them here.', 'book') ?>
  <?php endif; ?>
  <?php foreach ($books as $b):
      $id = (int) $b['id'];
      $free = max(0, (int) $b['copies'] - (int) $b['lent']);
      $l = $have[$id] ?? null;
      $facts = array_filter(['Kind' => $b['category'], 'Shelf' => $b['shelf'], 'Waiting' => $b['waiting'] ? life_n((int) $b['waiting'], 'request') : '']);
      ?>
    <details class="fold life-in" id="book<?= $id ?>">
      <summary><span class="row-main"><strong><?= sp_h($b['title']) ?></strong><?php if ($b['author']): ?><small class="d-block text-muted"><?= sp_h($b['author']) ?></small><?php endif; ?></span>
        <?= $l ? '<span class="badge badge-info ml-auto">' . ($l['status'] === 'out' ? 'You have it' : 'You asked') . '</span>' : ($free ? '<span class="badge badge-success ml-auto">' . $free . ' here</span>' : '<span class="badge badge-secondary ml-auto">All out</span>') ?></summary>
      <?php if ($b['about']): ?><p class="life-text"><?= sp_h($b['about']) ?></p><?php endif; ?>
      <?php if ($facts): ?><dl class="kv mb-3"><?php foreach ($facts as $k => $v): ?><dt><?= $k ?></dt><dd><?= sp_h($v) ?></dd><?php endforeach; ?></dl><?php endif; ?>
      <?php if ($l): ?>
        <?= $l['status'] === 'asked' ? $cancel($l) : '<p class="text-muted mb-0">Bring it back by ' . date('l j F', strtotime((string) $l['due_on'])) . '.</p>' ?>
      <?php else: ?>
        <?= $free ? '' : '<p class="text-muted">Every copy is out now. You can ask, and the library keeps your request.</p>' ?>
        <?= life_form('ask', ['book' => $id], '<button class="btn btn-primary">Ask for this book</button>') ?>
      <?php endif; ?>
    </details>
  <?php endforeach; ?>
</section>
<?= life_pager($page, $total, $per, array_filter(['q' => $q, 'category' => $category])) ?>
<?= $finding ? $loans : '' ?>
<?php if ($past): ?>
  <section class="block"><details class="fold border-0 life-in"><summary>Books I returned (<?= count($past) ?>)</summary><ul class="rows life-out">
    <?php foreach (array_slice($past, 0, 100) as $l): ?>
      <li><span class="row-main"><strong><?= sp_h($l['title']) ?></strong><small><?= sp_h($l['author']) ?></small></span><small class="text-muted"><?= date('j M Y', strtotime((string) $l['returned_on'])) ?></small></li>
    <?php endforeach; ?>
  </ul></details></section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/page-bottom.php'; ?>
