<?php
/**
 * Curriculum browser, shared by super-admin, staff and admin portals.
 * Reads the NERDC curriculum from includes/data/nerdc-curriculum.json (the
 * same data the scheme of work uses), so there is one copy of it.
 *
 * $viewer = ['self' => this page, 'notes' => lesson-note page to open with
 * "?new=1&topic=..." (teachers) or null, 'scheme' => scheme-of-work page or null].
 */

require_once __DIR__ . '/lesson-notes.php';
require_once __DIR__ . '/lesson-library.php';

if (!function_exists('cur_html')) {

    /** "Primary%201", "primary 1", "Jss 2", "SS 3" -> the level name used in the data, or ''. */
    function cur_level(string $raw): string
    {
        $want = strtolower(preg_replace('/\s+/', ' ', trim(rawurldecode($raw))));
        $want = preg_replace('/^ss (\d)$/', 'sss $1', $want);
        foreach (ln_nerdc() as $level) {
            if (strtolower($level) === $want) {
                return $level;
            }
        }
        return '';
    }

    function cur_html(array $v): string
    {
        $h = fn($x) => htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8');
        $levels = ln_nerdc();
        $level = cur_level((string) ($_GET['level'] ?? ($_GET['class'] ?? '')));
        $subjects = $level !== '' ? ln_nerdc($level) : [];
        $subject = (string) ($_GET['subject'] ?? '');
        if (!isset($subjects[$subject])) {
            $subject = '';
        }
        $ready = $subject !== '' && lib_open($GLOBALS['pdo'] ?? null) ? lib_covers($level, $subject) : []; // [curriculum item => ready-made note]
        $url = fn(array $q) => $v['self'] . '?' . http_build_query($q);
        $noteUrl = function (string $topic, string $sub = '') use ($v): string {
            return $v['notes'] . (strpos($v['notes'], '?') === false ? '?' : '&') . http_build_query(['new' => 1, 'topic' => mb_substr($topic, 0, 255)] + ($sub !== '' ? ['subtopic' => mb_substr($sub, 0, 255)] : []));
        };
        ob_start(); ?>
<style>@media (max-width:767.98px){.cur-go{display:inline-flex;align-items:center;min-height:44px;padding:0 .25rem}}</style>
<div class="container-fluid">
  <div class="row justify-content-center"><div class="col-12 col-xl-10">
    <div class="d-flex flex-wrap align-items-center my-3">
      <div class="mr-auto"><h2 class="page-title mb-0">Curriculum</h2>
        <p class="text-muted small mb-0">Topics from the national (NERDC) curriculum for each class level.<?= $v['scheme'] ? ' Use them to plan the <a href="' . $h($v['scheme']) . '">scheme of work</a>' . ($v['notes'] ? ' or to start a lesson note.' : '.') : '' ?></p></div>
    </div>
    <div class="mb-3" role="group" aria-label="Class level">
      <?php foreach ($levels as $l): ?>
        <a class="btn btn-sm mb-1 <?= $l === $level ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= $h($url(['level' => $l])) ?>"><?= $h($l) ?></a>
      <?php endforeach; ?>
    </div>
    <?php if ($level === ''): ?>
      <div class="card shadow-sm"><div class="card-body text-muted">Choose a class level above to see its subjects and topics.</div></div>
    <?php elseif ($subject === ''): ?>
      <div class="card shadow-sm mb-4">
        <div class="card-header"><strong><?= $h($level) ?></strong> <span class="text-muted small"><?= count($subjects) ?> subjects</span></div>
        <div class="list-group list-group-flush">
          <?php foreach ($subjects as $name => $topics): ?>
            <a class="list-group-item list-group-item-action d-flex align-items-center" href="<?= $h($url(['level' => $level, 'subject' => $name])) ?>">
              <span class="fe fe-book-open text-muted mr-3"></span><span class="mr-auto"><?= $h($name) ?></span>
              <span class="small text-muted"><?= count($topics) ?> topic<?= count($topics) === 1 ? '' : 's' ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php else: $topics = $subjects[$subject]; ?>
      <div class="d-flex flex-wrap align-items-center mb-2">
        <a class="small mr-3 mb-2" href="<?= $h($url(['level' => $level])) ?>"><span class="fe fe-arrow-left"></span> All <?= $h($level) ?> subjects</a>
        <form method="get" class="form-inline mb-2 mr-auto">
          <input type="hidden" name="level" value="<?= $h($level) ?>">
          <select name="subject" class="custom-select custom-select-sm" aria-label="Subject" onchange="this.form.submit()">
            <?php foreach (array_keys($subjects) as $name): ?><option<?= $name === $subject ? ' selected' : '' ?>><?= $h($name) ?></option><?php endforeach; ?>
          </select>
        </form>
        <input type="search" class="form-control form-control-sm mb-2" id="curSearch" placeholder="Search topics" aria-label="Search topics" style="max-width:240px">
      </div>
      <h4 class="h5 mb-3"><?= $h($subject) ?> <span class="text-muted small"><?= $h($level) ?></span></h4>
      <?php if (array_sum(array_column($topics, 'left_out'))): ?><div class="alert alert-info"><?= $h(CUR_BROKEN_NOTE . ($v['notes'] ? ' You can start a lesson note from a heading and type your own points.' : '')) ?></div><?php endif; ?>
      <?php foreach ($topics as $i => $t): ?>
        <div class="card shadow-sm mb-3 cur-topic">
          <div class="card-header d-flex flex-wrap align-items-center">
            <strong class="mr-auto"><?= $i + 1 ?>. <bdi><?= $h($t['topic']) ?></bdi></strong>
            <?php if ($v['notes']): ?><a class="btn btn-sm btn-outline-primary mt-1 mt-md-0" href="<?= $h($noteUrl($t['topic'])) ?>"><span class="fe fe-edit-3 mr-1"></span>Write lesson note</a><?php endif; ?>
          </div>
          <?php if (!empty($t['items'])): ?>
            <ul class="list-group list-group-flush">
              <?php foreach ($t['items'] as $item): ?>
                <li class="list-group-item d-flex flex-wrap align-items-center py-2">
                  <span class="mr-auto small" style="flex:1 1 220px" dir="auto"><?= $h($item) ?></span>
                  <?php if (isset($ready[lib_name((string) $item)])): ?><a class="small ml-2 cur-ready cur-go" href="<?= $h('lesson-library.php?id=' . $ready[lib_name((string) $item)]) ?>">Ready-made note</a><?php endif; ?>
                  <?php if ($v['notes']): ?><a class="small ml-2 cur-go" href="<?= $h($noteUrl($t['topic'], (string) $item)) ?>">Lesson note</a><?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <p class="text-muted text-center d-none" id="curNone">No topics match.</p>
<script>
(function () {
  var box = document.getElementById('curSearch');
  box.addEventListener('input', function () {
    var q = box.value.trim().toLowerCase(), shown = 0;
    document.querySelectorAll('.cur-topic').forEach(function (c) {
      var hit = !q || c.textContent.toLowerCase().indexOf(q) !== -1;
      c.style.display = hit ? '' : 'none';
      if (hit) shown++;
    });
    document.getElementById('curNone').classList.toggle('d-none', shown > 0);
  });
})();
</script>
    <?php endif; ?>
  </div></div>
</div>
<?php
        return (string) ob_get_clean();
    }

    /** For the old curriculum addresses: go to the one page, keeping the class level. */
    function cur_redirect(string $target): void
    {
        $level = cur_level((string) ($_GET['level'] ?? ($_GET['class'] ?? '')));
        header('Location: ' . $target . ($level !== '' ? '?' . http_build_query(['level' => $level]) : ''));
        exit;
    }
}
