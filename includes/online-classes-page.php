<?php
/**
 * Online classes as students and parents see them: rows with the Join button, and the script that turns the button on.
 * Used by student/ and parent/ dashboard/online-classes.php and both home pages. The rules are in includes/online-classes.php;
 * the rows here never have the meeting link, only the name of the site it opens.
 */
declare(strict_types=1);

require_once __DIR__ . '/online-classes.php';

/** Rows for the home page: today's classes (3 at most), else the next one. */
function oc_page_home(array $classes): array
{
    return array_slice($classes['today'], 0, 3) ?: array_filter([$classes['first']]);
}

/** The Join form. $kid: the child a parent joins for, 0 on the student's own pages. */
function oc_page_join(array $r, int $kid): string
{
    return '<form method="post" action="online-classes.php" target="_blank" rel="noopener noreferrer" class="oc-join" data-no-busy data-opens="' . $r['opens_in'] . '" data-ends="' . $r['ends_in'] . '">'
        . '<input type="hidden" name="csrf_token" value="' . sp_h($_SESSION['csrf_token'] ?? '') . '"><input type="hidden" name="class" value="' . $r['id'] . '">'
        . ($kid ? '<input type="hidden" name="child" value="' . $kid . '">' : '')
        . '<button type="submit" class="btn btn-primary"' . ($r['can'] ? '' : ' disabled') . '>' . ($r['can'] ? ($r['joined'] ? 'Join again' : 'Join') : 'Join opens ' . oc_when($r['opens_at'])) . '</button>'
        . '<small>Opens ' . sp_h($r['host']) . '</small></form>';
}

/** One class. $childName: put before the teacher on a parent's home page. */
function oc_page_row(array $r, array $student, bool $byParent = false, string $childName = ''): string
{
    $kid = $byParent ? (int) $student['id'] : 0;
    $over = $r['state'] === 'ended';
    $badge = ['live' => ['success', 'On now'], 'open' => ['info', 'Starting soon'], 'cancelled' => ['danger', 'Cancelled']][$r['state']] ?? null;
    $about = array_filter([$childName, $r['subject'], $r['class'] !== (string) $student['class'] ? $r['class'] : '', $r['teacher']]);
    $out = '<li class="oc-row' . ($r['state'] === 'live' ? ' is-now' : '') . '" id="class' . $r['id'] . ($kid ? '-' . $kid : '') . '" data-starts="' . max(0, $r['starts_at'] - time()) . '">'
        . '<span class="row-ico' . ($r['can'] ? ' is-accent' : '') . '"><i class="fe fe-video' . ($r['state'] === 'cancelled' ? '-off' : '') . '" aria-hidden="true"></i></span>'
        . '<span class="row-main"><strong>' . sp_h($r['title']) . '</strong><small>' . sp_h(implode(' · ', $about)) . '</small>'
        . '<small class="oc-time">' . ucfirst(oc_when($r['starts_at'])) . ' to ' . date('g:ia', $r['ends_at']) . '</small></span>'
        . '<span class="oc-badges">' . ($badge ? '<span class="badge badge-' . $badge[0] . ' oc-state">' . $badge[1] . '</span>' : '<span class="badge oc-state" hidden></span>')
        . ($r['joined'] ? '<span class="badge badge-secondary">Joined</span>' : ($over ? '<span class="badge badge-secondary">Not joined</span>' : '')) . '</span>';
    if ($r['can'] || ($r['state'] === 'soon' && $r['opens_in'] < 86400)) {
        $out .= oc_page_join($r, $kid);
    }
    if ($r['recording'] !== null || $r['notes'] !== null) {
        $out .= '<div class="oc-after">';
        if ($r['recording'] !== null) {
            $out .= '<a class="btn btn-secondary" href="' . sp_h($r['recording']) . '" target="_blank" rel="noopener noreferrer"><i class="fe fe-play-circle" aria-hidden="true"></i> ' . ($r['joined'] ? 'Watch the recording' : 'Missed it? Watch the recording') . '</a>'
                . '<small>Opens ' . sp_h($r['recording_host']) . '</small>';
        }
        if ($r['notes'] !== null) {
            $text = '<div class="oc-notes">' . sp_h($r['notes']) . '</div>';
            $out .= mb_strlen($r['notes']) > 400 ? '<details><summary>Notes from the teacher</summary>' . $text . '</details>' : '<div><small>Notes from the teacher</small>' . $text . '</div>';
        }
        $out .= '</div>';
    }
    return $out . '</li>';
}

/** A list of classes; those after the first $show wait behind "Show more". */
function oc_page_rows(array $list, array $student, bool $byParent, int $show = 4): string
{
    $rows = array_map(static fn($r) => oc_page_row($r, $student, $byParent), $list);
    $more = array_slice($rows, $show);
    return '<ul class="rows">' . implode('', array_slice($rows, 0, $show)) . '</ul>'
        . ($more ? '<details class="fold oc-more"><summary>Show ' . count($more) . ' more</summary><ul class="rows">' . implode('', $more) . '</ul></details>' : '');
}

/** Today, coming and past classes of one student. */
function oc_page_blocks(array $classes, array $student, bool $byParent = false): string
{
    [$h, $end] = $byParent ? ['<h3>', '</h3>'] : ['<h2>', '</h2>']; // a parent's page has the child's name above
    $next = array_values(array_filter($classes['next'], static fn($r) => $r['state'] !== 'cancelled'))[0] ?? null;
    if (!$classes['today'] && !$classes['next'] && !$classes['past']) {
        return '<section class="block">' . ui_empty('No online classes yet', 'A class shows here as soon as a teacher sets one.', 'video') . '</section>';
    }
    $had = ($classes['past'][0]['starts_at'] ?? 0) >= strtotime('today');
    $out = '<section class="block"><header class="block-head">' . $h . 'Today' . $end . '</header>'
        . ($classes['today'] ? oc_page_rows($classes['today'], $student, $byParent) : ui_empty($had ? 'No more online classes today' : 'No online class today', $next ? 'The next one is ' . oc_when($next['starts_at']) . '.' : 'Nothing is planned at the moment.', 'video')) . '</section>';
    if ($classes['next']) {
        $out .= '<section class="block"><header class="block-head">' . $h . 'Coming' . $end . '</header>' . oc_page_rows($classes['next'], $student, $byParent) . '</section>';
    }
    if ($classes['past']) {
        $out .= '<section class="block"><header class="block-head">' . $h . 'Past classes' . $end . '</header>' . oc_page_rows($classes['past'], $student, $byParent) . '</section>';
    }
    return $out;
}

function oc_page_css(): string
{
    return '<style>.oc-row{flex-wrap:wrap}.oc-join .btn:disabled{opacity:1;background:var(--surface-2);border-color:var(--border);color:var(--text-2)}.oc-row .row-main strong,.oc-row .row-main small{overflow-wrap:anywhere}.oc-row .oc-time{color:var(--text)}.oc-badges{flex:none;display:flex;flex-direction:column;align-items:flex-end;gap:.25rem}'
        . '.oc-join,.oc-after{flex:0 0 100%;display:flex;flex-wrap:wrap;align-items:center;gap:.5rem 1rem;margin:0;padding-left:calc(36px + 1rem)}.oc-join .btn,.oc-after .btn{min-height:44px;display:inline-flex;align-items:center;justify-content:center;gap:.5rem}'
        . '.oc-join small,.oc-after small{color:var(--text-2);overflow-wrap:anywhere}.oc-after>div,.oc-after>details{flex:0 0 100%}.oc-after summary{min-height:44px;display:flex;align-items:center;cursor:pointer;color:var(--accent-text)}.oc-notes{white-space:pre-line;overflow-wrap:anywhere}'
        . '.oc-row:target{background:var(--accent-subtle)}.fold.oc-more>summary{padding:.5rem 1.5rem}.fold.oc-more[open]{padding-bottom:0}'
        . '@media(max-width:767.98px){.oc-join,.oc-after{padding-left:0}.oc-join .btn,.oc-after .btn{width:100%}.oc-join small,.oc-after small{flex:0 0 100%}.fold.oc-more>summary{padding:.5rem 1rem}}</style>';
}

/**
 * Turns Join on when it opens and off when the class is over. The seconds left come from the server, so a wrong clock on the phone
 * does not matter; the server checks again when Join is pressed. After a join, or a while away, the page loads again to be up to date.
 */
function oc_page_script(): string
{
    return <<<'HTML'
<div class="sr-only" role="status" id="ocSay"></div>
<script>
(function () {
  var t0 = Date.now(), left = false, say = document.getElementById('ocSay');
  function state(li, text, tone) { var b = li.querySelector('.oc-state'); b.className = 'badge oc-state badge-' + tone; b.textContent = text; b.hidden = false; }
  function look() {
    var gone = (Date.now() - t0) / 1000;
    document.querySelectorAll('form.oc-join').forEach(function (f) {
      var li = f.closest('.oc-row'), b = f.querySelector('button'), live = gone >= +li.dataset.starts;
      var now = gone >= +f.dataset.ends ? 'over' : (gone >= +f.dataset.opens ? (live ? 'live' : 'open') : 'soon');
      if (now === 'soon' || f.dataset.now === now) { return; }
      f.dataset.now = now;
      if (now === 'over') { b.disabled = true; b.textContent = 'This class is over'; li.classList.remove('is-now'); state(li, 'Over', 'secondary'); return; }
      if (b.disabled) {
        b.disabled = false; b.textContent = 'Join';
        li.querySelector('.row-ico').classList.add('is-accent');
        say.textContent = li.querySelector('strong').textContent + ': you can join now.';
      }
      li.classList.toggle('is-now', live);
      state(li, live ? 'On now' : 'Starting soon', live ? 'success' : 'info');
    });
  }
  function back() { if (!document.hidden && (left || Date.now() - t0 > 300000)) { left = false; t0 = Date.now(); location.reload(); } else { look(); } }
  document.addEventListener('submit', function (e) { if (e.target.matches('form.oc-join')) { setTimeout(function () { left = true; }, 1000); } });
  document.addEventListener('visibilitychange', back);
  window.addEventListener('focus', back);
  look();
  setInterval(look, 1000);
})();
</script>
HTML;
}
