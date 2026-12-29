<?php
// Administration > Fees for many classes: one General Fee for many classes, or the fees of one class copied to others.
// Only adds to General Fees. A fee a class has already is never changed, and no invoice is made here.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/bulk-setup-ui.php';
require_once __DIR__ . '/../../includes/fee-totals.php';

const FEE_TERMS = ['first_term' => 'First Term', 'second_term' => 'Second Term', 'third_term' => 'Third Term'];
$h = 'dash_h';
$me = 'bulk-fees.php';
$classes = bulk_classes($pdo);
$flash = bulk_flash();
$step = $_SERVER['REQUEST_METHOD'] === 'POST' ? (string) ($_POST['step'] ?? '') : '';
$in = ['mode' => isset($_GET['copy']) ? 'copy' : 'one', 'type' => '', 'all' => ['', '', '', ''], 'each' => false, 'lines' => [], 'from' => (int) ($_GET['copy'] ?? 0), 'pick' => null, 'classes' => []];
$skip = [];
$want = [];

if ($step !== '') {
    $wrong = bulk_post_problem();
    $sent = bulk_input();
    if ($wrong === '' && $sent === null) {
        $wrong = 'That could not be read. Please try again.';
    }
    if ($sent !== null) {
        $four = static fn($v): array => array_slice(array_map(static fn($x) => is_scalar($x) ? mb_substr((string) $x, 0, 30) : '', array_values(is_array($v) ? $v : [])) + ['', '', '', ''], 0, 4);
        $in['mode'] = ($sent['mode'] ?? '') === 'copy' ? 'copy' : 'one';
        $in['type'] = is_string($sent['type'] ?? null) ? trim((string) preg_replace('/[\p{Cc}\s]+/u', ' ', $sent['type'])) : '';
        $in['all'] = $four($sent['all'] ?? []);
        $in['each'] = !empty($sent['each']);
        $in['classes'] = bulk_ids($sent['classes'] ?? [], $classes);
        foreach ($in['classes'] as $c) {
            $in['lines'][$c] = $four($sent['lines'][$c] ?? []);
        }
        $in['from'] = is_scalar($sent['from'] ?? null) && isset($classes[(int) $sent['from']]) ? (int) $sent['from'] : 0;
        $in['pick'] = is_array($sent['pick'] ?? null) ? array_values(array_unique(array_map('intval', array_filter($sent['pick'], 'is_scalar')))) : null;
        $skip = array_fill_keys(array_filter(is_array($sent['skip'] ?? null) ? $sent['skip'] : [], 'is_string'), true);
    }
    if ($wrong === '' && $in['mode'] === 'copy') {
        $in['classes'] = array_values(array_diff($in['classes'], [$in['from']]));
        $source = $in['from'] ? array_column(bulk_class_fees($pdo, $in['from']), null, 'id') : [];
        $fees = [];
        foreach ($in['pick'] ?? [] as $n => $id) {
            if (isset($source[$id])) {
                $fees[$n] = ['type' => (string) $source[$id]['type']] + array_map('floatval', array_intersect_key($source[$id], FEE_TERMS + ['annual' => 1]));
            }
        }
        $want = array_fill_keys($in['classes'], $fees);
        $wrong = !$in['from'] ? 'Choose the class to copy from.' : (!$fees ? 'Tick at least one fee to copy.' : '');
    } elseif ($wrong === '') {
        if ($in['type'] === '') {
            $wrong = 'Type the name of the fee.';
        } elseif (mb_strlen($in['type']) > 100) {
            $wrong = 'That name is too long. Use up to 100 letters.';
        }
        foreach ($wrong === '' ? $in['classes'] : [] as $c) {
            $v = array_map('bulk_amount', $in['each'] ? $in['lines'][$c] : $in['all']);
            if (in_array(null, $v, true)) {
                $wrong = 'Please check the amounts' . ($in['each'] ? ' of ' . $classes[$c]['class'] : '') . '. Use numbers only, for example 25000.';
                break;
            }
            $year = trim((string) ($in['each'] ? $in['lines'][$c][3] : $in['all'][3])) === '' ? $v[0] + $v[1] + $v[2] : $v[3]; // blank: the three terms added up
            $want[$c][0] = ['type' => $in['type'], 'first_term' => $v[0], 'second_term' => $v[1], 'third_term' => $v[2], 'annual' => $year];
        }
        if ($wrong === '' && $want && !array_filter($want, static fn($l) => $l[0]['first_term'] + $l[0]['second_term'] + $l[0]['third_term'] > 0)) {
            $wrong = 'Enter an amount for at least one term.';
        }
    }
    if ($wrong === '' && !$in['classes']) {
        $wrong = 'Tick at least one class.';
    }
    if ($wrong === '' && $step === 'save') {
        $flash = bulk_once((string) ($_POST['key'] ?? ''), static fn() => bulk_fees_save($pdo, $want, $skip, !empty($_POST['amount_ok']), (int) $user_id,
            $in['mode'] === 'copy' ? $classes[$in['from']]['class'] : ''));
        if (empty($flash['failed'])) {
            $flash['next'] = true;
            bulk_flash($flash);
            bulk_go($me . ($in['mode'] === 'copy' ? '?copy=0' : ''));
        }
        $step = 'preview';
    }
    if ($wrong !== '') {
        $flash = ['type' => 'danger', 'message' => $wrong];
        $step = 'edit';
    }
}

$pageTitle = 'Fees for many classes';
$activePage = 'bulk-fees';
$extraScripts = '';
require __DIR__ . '/../../includes/bulk-setup-top.php';
$copy = $in['mode'] === 'copy';
$money = static fn(float $v): string => fee_money($v, abs($v - round($v)) > 0.004 ? 2 : 0);
/** "First Term ₦25,000, Third Term ₦5,000. Whole year ₦30,000" */
$amounts = static function (array $f) use ($money): string {
    $say = [];
    foreach (FEE_TERMS as $k => $name) {
        if ((float) $f[$k] > 0) {
            $say[] = $name . ' ' . $money((float) $f[$k]);
        }
    }
    return ($say ? implode(', ', $say) : 'No amount') . '. Whole year ' . $money((float) $f['annual']);
};

if ($step === 'preview'):
    $plan = bulk_fee_plan($pdo, $want, $skip, false);
    $n = $plan['count'];
    $heads = $cells = [];
    foreach ($plan['cells'] as $c => $line) {
        foreach ($line as $k => $f) {
            $heads[$k] = $f['type'];
            $cells[$c][$k] = ['kind' => $f['state'], 'off' => !empty($f['off'])] + ($f['state'] === 'new' ? ['word' => 'New', 'small' => $amounts($f)]
                : ($f['state'] === 'have' ? ['word' => 'There already', 'small' => $f['has'] ? $amounts($f['has']) : '', 'short' => $f['has'] ? '(' . $money((float) $f['has']['annual']) . ')' : '']
                : ($f['state'] === 'none' ? ['word' => 'Left out', 'small' => 'No amount for any term'] : ['word' => 'Not possible', 'small' => $f['why']])));
        }
    }
    echo dash_header('Check before saving', ($copy ? 'Copied from ' . $classes[$in['from']]['class'] : $in['type']) . '. Nothing is saved yet.');
    echo bulk_alert($flash); ?>
    <div class="stats">
      <?= dash_kpi('New', number_format($n['new']), 'fees to add', 'plus', 'primary') ?>
      <?= dash_kpi('There already', number_format($n['have']), 'not changed', 'check', 'success') ?>
      <?= $n['none'] ? dash_kpi('Left out', number_format($n['none']), 'no amount', 'minus', 'warning') : '' ?>
    </div>
    <section class="block">
      <header class="block-head"><h2>Classes and fees</h2><p><?= $n['new'] || $skip ? 'Untick what you do not want.' : 'There is nothing to add.' ?></p></header>
      <div class="block-body">
        <?= bulk_legend(array_merge($n['new'] ? [['new', 'New']] : [], $n['have'] ? [['have', 'There already, not changed']] : [], $n['bad'] ? [['bad', 'Not possible']] : [])) ?>
        <?= bulk_grid($classes, $heads, $cells) ?>
      </div>
    </section>
    <form method="post" action="<?= $me ?>" class="bk-actions" data-preview>
      <?= bulk_fields(['mode' => $in['mode'], 'type' => $in['type'], 'all' => $in['all'], 'each' => $in['each'], 'lines' => $in['each'] ? $in['lines'] : (object) [], 'from' => $in['from'], 'pick' => $in['pick'], 'classes' => $in['classes'], 'skip' => array_keys($skip)], bin2hex(random_bytes(8))) ?>
      <span class="bk-count">No invoices are made and no parent is told.</span>
      <button class="btn btn-outline-secondary" name="step" value="edit" formnovalidate>Change</button>
      <?php if (($n['new'] || $skip) && !$n['bad']): ?>
        <?php if ($plan['ask']): ?><div class="bk-count" style="flex:1 0 100%;order:-1"><p class="mb-2 text-warning"><?= $h(str_replace(' Save it like this?', '', $plan['ask'][0])) ?></p><?= bulk_tick('1', 'Yes, the amounts are right', false, 'required data-ask name="amount_ok"') ?></div><?php endif; ?>
        <button class="btn btn-primary" name="step" value="save" data-save="Add|fee">Add <?= $h(bulk_n($n['new'], 'fee')) ?></button>
      <?php endif; ?>
    </form>
    <?php

else:
    $count = $pdo->query('SELECT class_id, COUNT(*) FROM compulsory_fees GROUP BY class_id')->fetchAll(PDO::FETCH_KEY_PAIR);
    $notes = [];
    foreach ($classes as $id => $c) {
        $notes[$id] = [($count[$id] ?? 0) ? bulk_n((int) $count[$id], 'fee') : 'no fees'];
    }
    echo dash_header('Fees for many classes', 'Add to General Fees for many classes at once. Existing fees are never changed and no invoices are made.', '<a class="btn btn-outline-secondary" href="fees.php">General Fees</a>');
    if ($flash && !empty($flash['next'])) {
        $flash['more'] = 'No invoices were made. <a class="alert-link" href="create-invoices.php">Create invoices</a>';
    }
    echo bulk_alert($flash);
    if (!$classes): ?>
      <section class="block"><div class="empty"><span class="empty-ico"><i class="fe fe-home" aria-hidden="true"></i></span><h3>No classes yet</h3><p><?= bursar_active() ? 'The school office adds the classes first.' : 'Add the classes of the school first.' ?> Then you can give them their fees here.</p><?php if (!bursar_active()): ?><a class="btn btn-primary" href="../academics/classes.php">Go to classes</a><?php endif; ?></div></section>
    <?php else:
    echo bulk_tabs([[$me, 'Add one fee', !$copy], [$me . '?copy=0', 'Copy from another class', $copy]]);
    $from = isset($classes[$in['from']]) ? $in['from'] : 0;
    $secondClass = (bool) preg_grep('/^islamiyyah$/i', array_column($classes, 'section'));
    $money4 = static function (string $id, array $v, string $attr) use ($h): string {
        $html = '<div class="bk-money">';
        foreach (array_merge(array_values(FEE_TERMS), ['Whole year']) as $i => $name) {
            $html .= '<div><label for="' . $id . $i . '">' . $name . ' (₦)</label><input class="form-control" id="' . $id . $i . '" inputmode="decimal" autocomplete="off" maxlength="20" ' . $attr . ' value="' . $h($v[$i]) . '" placeholder="' . ($i === 3 ? 'Added up' : '0') . '"></div>';
        }
        return $html . '</div>';
    }; ?>
    <form method="post" action="<?= $me ?>" id="bulkForm" data-guard="<?= $step === 'edit' ? 'unsaved' : '' ?>">
      <?= bulk_fields([]) ?>
      <input type="hidden" name="step" value="preview">
      <?php if (!$copy): $types = $pdo->query('SELECT TRIM(type) FROM compulsory_fees GROUP BY TRIM(type) ORDER BY MIN(id)')->fetchAll(PDO::FETCH_COLUMN); ?>
        <section class="block">
          <header class="block-head"><h2>1. The fee</h2></header>
          <div class="block-body">
            <div class="form-group"><label for="type">Name</label><input class="form-control" id="type" maxlength="100" list="types" placeholder="For example Tuition" autocomplete="off" value="<?= $h($in['type']) ?>">
              <datalist id="types"><?php foreach ($types as $t): ?><option value="<?= $h($t) ?>"><?php endforeach; ?></datalist></div>
            <div id="same"<?= $in['each'] ? ' hidden' : '' ?>><p class="mb-2">Amount for each child</p><?= $money4('all', $in['all'], 'data-all4') ?></div>
            <div class="mt-3"><?= bulk_tick('1', 'A different amount for each class', $in['each'], 'id="each"') ?></div>
            <small class="form-text">Leave a term empty when the fee is not charged in it. Whole year is the price for parents who pay for the year; empty means the three terms added up.</small>
          </div>
        </section>
      <?php else: $some = array_map('intval', array_keys($count)); $source = $from ? bulk_class_fees($pdo, $from) : []; ?>
        <section class="block">
          <header class="block-head"><h2>1. Copy the fees of</h2></header>
          <div class="block-body">
            <?php if (!array_intersect($some, array_keys($classes))): ?><p class="mb-0">No class has fees yet. <a href="<?= $me ?>">Add the first fee.</a></p>
            <?php else: ?>
              <div class="form-group bk-pick"><label for="from">Class</label><select class="form-control" id="from" name="how"><option value="0">Choose a class…</option><?= bulk_class_options($classes, $from, $some) ?></select></div>
              <?php if ($source): ?><div class="bk-ticks" data-pick>
                <?php foreach ($source as $f) { echo bulk_tick((string) $f['id'], (string) $f['type'], $in['pick'] === null || in_array((int) $f['id'], $in['pick'], true), '', $amounts($f)); } ?></div><?php endif; ?>
            <?php endif; ?>
          </div>
        </section>
      <?php endif;
      if (!$copy || $from):
        if ($copy) { $notes[$from] = ['copied from here', false]; } ?>
        <section class="block">
          <header class="block-head"><h2>2. Classes</h2><?php if ($secondClass): ?><p>General Fees are charged for a child's main class. For the second class, use <a href="islamiyyah-fees.php">Islamiyyah Fees</a>.</p><?php endif; ?></header>
          <div class="block-body"><?= bulk_class_picker($classes, $in['classes'], $notes) ?></div>
        </section>
        <?php if (!$copy): ?>
          <section class="block" id="lines" hidden>
            <header class="block-head"><h2>3. Amount for each class</h2><button type="button" class="btn btn-sm btn-outline-secondary" id="fillDown">Copy the first class down</button></header>
            <div class="block-body">
              <p class="text-muted" id="noLines">Tick the classes above first.</p>
              <?php foreach ($classes as $c => $x): ?><div class="bk-line" data-line="<?= $c ?>" hidden><strong><?= $h($x['class']) ?></strong><?= $money4('c' . $c . '_', $in['lines'][$c] ?? ['', '', '', ''], 'data-one') ?></div><?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>
        <div class="bk-actions"><span class="bk-count" data-count aria-live="polite"></span><button class="btn btn-primary">See what will be added</button></div>
      <?php endif; ?>
    </form>
    <?php $extraScripts = '<script>
(function () {
  var B = Bulk, f = document.getElementById("bulkForm"), copy = ' . ($copy ? 'true' : 'false') . ', from = ' . $from . ', each = document.getElementById("each"), go = document.getElementById("from"), lines = document.getElementById("lines");
  if (go) go.addEventListener("change", function () { location.href = "' . $me . '?copy=" + go.value; });
  if (!f.querySelector("[data-count]")) return;
  function vals(q, box) { return B.all(q, box).map(function (x) { return x.value.trim(); }); }
  function wrong(v) { return v.some(function (x) { return x && !/^(₦|N)?\s*\d[\d,\s]*(\.\d{1,2})?$/.test(x); }); }
  function pick() { return B.all("[data-pick] input:checked").map(function (x) { return +x.value; }); }
  /* 25000 is shown as 25,000 once it is typed */
  B.all(".bk-money input").forEach(function (x) { x.addEventListener("blur", function () { var m = /^(?:₦|N)?\s*(\d[\d,\s]*)(\.\d{1,2})?$/.exec(x.value.trim()); if (m) x.value = m[1].replace(/\D/g, "").replace(/^0+(?=\d)/, "").replace(/\B(?=(\d{3})+$)/g, ",") + (m[2] || ""); }); });
  if (each) document.getElementById("fillDown").addEventListener("click", function () {
    var open = B.all("[data-line]").filter(function (l) { return !l.hidden; }), first = open.length ? vals("input", open[0]) : [];
    open.slice(1).forEach(function (l) { B.all("input", l).forEach(function (x, i) { x.value = first[i]; }); });
    B.say(open.length > 1 ? "Copied to " + B.many(open.length - 1, "class", "classes") + ". Nothing is saved yet." : "Tick more classes first.", open.length > 1 ? false : true);
  });
  B.form(f, function () {
    var c = B.classes(), n = copy ? pick() : [], d;
    if (copy) return !n.length ? "Tick at least one fee to copy." : !c.length ? "Tick at least one class." : { mode: "copy", from: from, pick: n, classes: c };
    d = { mode: "one", type: document.getElementById("type").value.trim(), each: each.checked, all: vals("[data-all4]"), lines: {}, classes: c };
    if (!d.type) return "Type the name of the fee.";
    if (!c.length) return "Tick at least one class.";
    if (d.each) c.forEach(function (id) { d.lines[id] = vals("input", document.querySelector("[data-line=\"" + id + "\"]")); });
    var sent = d.each ? c.map(function (id) { return d.lines[id]; }) : [d.all];
    if (sent.some(wrong)) return "Please check the amounts. Use numbers only, for example 25000.";
    if (!sent.some(function (v) { return v.slice(0, 3).some(function (x) { return +x.replace(/[^\d.]/g, "") > 0; }); })) return "Enter an amount for at least one term.";
    return d;
  }, function () {
    var c = B.classes();
    if (each) {
      document.getElementById("same").hidden = each.checked; lines.hidden = !each.checked;
      B.all("[data-line]").forEach(function (l) { l.hidden = c.indexOf(+l.getAttribute("data-line")) < 0; });
      document.getElementById("noLines").hidden = c.length > 0;
    }
    f.querySelector("[data-count]").textContent = (copy ? B.many(pick().length, "fee") + ", " : "") + B.many(c.length, "class", "classes");
  });
})();
</script>';
    endif;
endif;
require __DIR__ . '/../../includes/bulk-setup-bottom.php';
