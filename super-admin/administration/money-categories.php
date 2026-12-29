<?php
// The categories of School Expenses or Other income (?kind=income): add, rename, take off the list, put back.
// The list pages also send the ticked lines here (do=set).
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../csrf-check.php';
require_once __DIR__ . '/../includes/dash.php';
require_once __DIR__ . '/../../includes/money-lines.php';

$h = 'dash_h';
$kind = ($_POST['kind'] ?? $_GET['kind'] ?? '') === 'income' ? 'income' : 'expense';
$book = money_book($kind);
$ready = money_ensure($pdo);
$text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = $text('do');
    $back = 'money-categories.php' . ($kind === 'income' ? '?kind=income' : '');
    if ($do === 'set') { // back to the list as it was
        parse_str($text('back'), $q);
        $back = $book['page'] . money_query(money_filters($pdo, $kind, $q, $sessions));
    }
    $done = static function (string $type, string $message) use ($back): void {
        $_SESSION['money_flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . $back, true, 303);
        exit;
    };
    if (!csrf_ok()) {
        $done('danger', 'You were away for a while. Nothing was changed. Please try again.');
    }
    if (!$ready) {
        $done('danger', 'Categories cannot be saved yet. Ask the person who looks after the website to run the database update.');
    }
    $id = max(0, (int) $text('id'));
    $all = money_categories($pdo, $kind, true);
    $say = static fn(string $what, string $about) => activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, $what, 'administration/' . $book['page'], $about);
    try {
        if ($do === 'set') {
            $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $text('ids'))), static fn($i) => $i > 0)));
            $to = max(0, (int) $text('category'));
            if (!$ids || $text('category') === '') {
                $done('warning', 'Tick some lines and choose a category first.');
            }
            if (!money_category_ok($pdo, $kind, $to)) {
                $done('danger', 'That category is not in your list any more. Nothing was changed.');
            }
            $n = 0;
            $pdo->beginTransaction();
            foreach (array_chunk($ids, 200) as $some) {
                $in = implode(',', $some);
                // a bursar who may not see salary lines cannot reach them here either
                $there = $pdo->query("SELECT id FROM {$book['table']} WHERE id IN ($in)" . ($kind === 'expense' && bursar_hides_salaries($pdo) ? ' AND NOT ' . money_salary_sql($pdo, $book['table'] . '.') : ''))->fetchAll(PDO::FETCH_COLUMN);
                foreach ($there as $one) {
                    if ($kind === 'income') {
                        $pdo->prepare('UPDATE other_income SET category_id = ?, updated_by = ? WHERE id = ?')->execute([$to ?: null, (int) $user_id, (int) $one]);
                    } else {
                        money_expense_category($pdo, (int) $one, $to, (int) $user_id);
                    }
                    $n++;
                }
            }
            $pdo->commit();
            $name = $to ? $all[$to]['name'] : 'No category';
            $say('Category set', dash_plural($n, 'line') . ' to "' . $name . '": ' . implode(', ', array_slice($ids, 0, 60)));
            $done('success', dash_plural($n, 'line') . ' now ' . ($n === 1 ? 'has' : 'have') . ($to ? ' the category "' . $name . '".' : ' no category.'));
        }

        $name = (string) preg_replace('/\s+/u', ' ', $text('name'));
        if (in_array($do, ['add', 'rename'], true)) {
            if ($name === '' || mb_strlen($name) > 60) {
                $done('danger', 'Write a name of at most 60 letters.');
            }
            if (mb_strtolower($name) === 'no category') {
                $done('danger', '"No category" is already used for lines without one. Choose another name.');
            }
            $st = $pdo->prepare('SELECT id, status FROM money_categories WHERE kind = ? AND name = ?');
            $st->execute([$kind, $name]);
            $same = $st->fetch(PDO::FETCH_ASSOC);
            if ($same && (int) $same['id'] !== ($do === 'rename' ? $id : 0)) {
                if ($do === 'add' && !(int) $same['status']) {
                    $pdo->prepare('UPDATE money_categories SET status = 1 WHERE id = ?')->execute([(int) $same['id']]);
                    $say('Category added', $name);
                    $done('success', '"' . $name . '" is back in the list.');
                }
                $done('danger', '"' . $name . '" is already in the list.');
            }
        }
        if ($do === 'add') {
            $pdo->prepare('INSERT INTO money_categories (kind, name) VALUES (?, ?)')->execute([$kind, $name]);
            $say('Category added', $name);
            $done('success', '"' . $name . '" was added.');
        }
        if (!isset($all[$id])) {
            $done('danger', 'That category was not found. Someone may have removed it.');
        }
        if ($do === 'rename') {
            if ($text('was') !== $all[$id]['name']) {
                $done('danger', 'Someone renamed this category to "' . $all[$id]['name'] . '" after you opened the page. Nothing was changed.');
            }
            $pdo->prepare('UPDATE money_categories SET name = ? WHERE id = ?')->execute([$name, $id]);
            $say('Category renamed', $all[$id]['name'] . ' to ' . $name);
            $done('success', 'Saved. Every line in it now says "' . $name . '".');
        }
        if ($do === 'back') {
            $pdo->prepare('UPDATE money_categories SET status = 1 WHERE id = ?')->execute([$id]);
            $done('success', '"' . $all[$id]['name'] . '" is back in the list.');
        }
        if ($do === 'remove') { // lines keep it; it can no longer be chosen
            $pdo->prepare('UPDATE money_categories SET status = 0 WHERE id = ?')->execute([$id]);
            $say('Category taken off the list', $all[$id]['name']);
            $done('success', '"' . $all[$id]['name'] . '" is off the list. Lines that have it keep it.');
        }
        $done('danger', 'Nothing was changed.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('money-categories: ' . $e->getMessage());
        $done('danger', 'Something went wrong. Nothing was changed. Please try again.');
    }
}

$used = [];
if ($ready) {
    foreach (money_by_category(money_rows($pdo, $kind, money_filters($pdo, $kind, [], []))) as $c) {
        $used[$c['id']] = $c;
    }
}
$list = money_categories($pdo, $kind, true);
$flash = $_SESSION['money_flash'] ?? null;
unset($_SESSION['money_flash']);
$csrf = $h($_SESSION['csrf_token'] ?? '');
$pageTitle  = 'Categories';
$activePage = $kind === 'income' ? 'other-income' : 'expenses';
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
$hidden = static fn(string $do, int $id = 0): string => '<input type="hidden" name="csrf_token" value="' . $csrf . '"><input type="hidden" name="kind" value="' . $kind . '"><input type="hidden" name="do" value="' . $do . '">' . ($id ? '<input type="hidden" name="id" value="' . $id . '">' : '');
?>
<style>
  .mc-row { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem .75rem; padding: .75rem 1.5rem; border-top: 1px solid var(--border) }
  .mc-row form { display: flex; gap: .5rem; margin: 0 } .mc-row .mc-name { flex: 1 1 16rem } .mc-row .mc-name .form-control { flex: 1 1 auto; min-width: 0 }
  .mc-row .mc-used { flex: 0 1 12rem; color: var(--text-2); font-size: .875rem }
  @media (max-width: 767.98px) { .mc-row { padding: .75rem 1rem } .mc-row .btn, .mc-row .form-control { min-height: 44px } .mc-row .mc-name { flex-basis: 100% } .mc-row .mc-used { flex: 1 1 auto } }
</style>
<main role="main" class="main-content">
  <div class="container-fluid">
    <?= dash_header('Categories', 'For ' . $book['title'] . '. Change the list to suit your school.', '<a class="btn btn-secondary" href="' . $book['page'] . '">Back to ' . $h($book['title']) . '</a>') ?>
    <?php if ($flash): ?><div class="alert alert-<?= $h($flash['type']) ?>" role="status"><?= $h($flash['message']) ?></div><?php endif; ?>
    <?php if (!$ready): ?>
      <div class="alert alert-warning">Categories are not ready here yet. Ask the person who looks after the website to run the database update.</div>
    <?php else: ?>
    <section class="block">
      <header class="block-head"><h2>Add a category</h2></header>
      <div class="block-body"><form method="post" class="filters mb-0"><?= $hidden('add') ?>
        <div class="form-group"><label for="new">Name</label><input class="form-control" id="new" name="name" maxlength="60" required autocomplete="off"></div>
        <button class="btn btn-primary">Add</button></form></div>
    </section>
    <?php foreach ([1 => 'In the list', 0 => 'Taken off the list'] as $state => $title):
        $some = array_filter($list, static fn($c) => $c['status'] === $state);
        if (!$some && !$state) { continue; } ?>
      <section class="block">
        <header class="block-head"><h2><?= $title ?></h2></header>
        <?php if (!$some): ?><div class="empty"><p>No categories yet. Add the first one above.</p></div><?php endif; ?>
        <?php foreach ($some as $id => $c): $u = $used[$id] ?? null; ?>
          <div class="mc-row">
            <form method="post" class="mc-name"><?= $hidden('rename', $id) ?><input type="hidden" name="was" value="<?= $h($c['name']) ?>">
              <input class="form-control" name="name" value="<?= $h($c['name']) ?>" maxlength="60" required autocomplete="off" aria-label="Name of <?= $h($c['name']) ?>"><button class="btn btn-secondary">Rename</button></form>
            <span class="mc-used"><?= $u ? '<a href="' . $book['page'] . '?category=' . $id . '">' . $h(dash_plural($u['n'], 'line')) . '</a> &middot; ' . $h(fee_money($u['sum'], 0)) : 'Not used yet' ?></span>
            <form method="post"<?= $state ? ' onsubmit="return confirm(this.dataset.ask)" data-ask="' . $h('Take "' . $c['name'] . '" off the list? ' . ($u ? 'The ' . dash_plural($u['n'], 'line') . ' in it will keep it, but nobody can choose it for new ones.' : 'You can put it back later.')) . '"' : '' ?>><?= $hidden($state ? 'remove' : 'back', $id) ?>
              <button class="btn btn-secondary<?= $state ? ' text-danger' : '' ?>"><?= $state ? 'Take off' : 'Put back' ?><span class="sr-only"> <?= $h($c['name']) ?></span></button></form>
          </div>
        <?php endforeach; ?>
      </section>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';
