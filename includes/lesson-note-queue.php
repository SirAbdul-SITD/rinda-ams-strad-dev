<?php
/**
 * Reading lesson notes one after another: which note waits next, how many wait, and pages for long lists.
 * The order is the one of the list "Waiting for approval". Nobody gets their own notes.
 */
if (!function_exists('lnq_ids')) {
    /** Ids of the notes that wait for this reader. */
    function lnq_ids(PDO $pdo, array $v): array
    {
        if (!ln_ui_admin($v) && empty($v['reviewer'])) {
            return [];
        }
        $mine = $v['kind'] !== 'super-admin';
        $st = $pdo->prepare("SELECT n.id FROM lesson_notes n JOIN subjects s ON s.id = n.subject_id JOIN classes c ON c.id = n.class_id
              WHERE n.status = 'submitted'" . ($mine ? ' AND n.teacher_id <> ?' : '') . ' ORDER BY n.session DESC, n.term DESC, n.week DESC, n.id DESC');
        $st->execute($mine ? [(int) $v['id']] : []);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** The one after $id in $order that still waits ($now), or the first one that waits; 0 = none. */
    function lnq_next(array $order, int $id, array $now): int
    {
        $at = array_search($id, $order, true);
        foreach ($at === false ? [] : array_slice($order, $at + 1) as $x) {
            if (in_array($x, $now, true)) {
                return $x;
            }
        }
        return array_values(array_diff($now, [$id]))[0] ?? 0;
    }

    function lnq_words(int $n): string
    {
        return $n === 1 ? '1 note is waiting' : number_format($n) . ' notes are waiting';
    }

    /** Above a note that a head reads: how many wait, and the way to the next one. */
    function lnq_strip(array $v, array $n, array $ids): string
    {
        $id = (int) $n['id'];
        $next = lnq_next($ids, $id, $ids);
        $at = array_search($id, $ids, true);
        if (!$ids) {
            return $n['status'] === 'draft' ? '' : '<div class="lnq ln-noprint"><span>No other note is waiting.</span></div>';
        }
        return '<div class="lnq ln-noprint"><span><strong>' . lnq_words(count($ids)) . '</strong>' . ($at !== false ? ' · this is number ' . ($at + 1) : '') . '</span>'
            . ($next ? '<a class="btn btn-outline-primary" href="' . asg_h($v['self'] . '?id=' . $next) . '">Next waiting note<span class="fe fe-arrow-right ml-2" aria-hidden="true"></span></a>' : '') . '</div>';
    }

    function lnq_css(): string
    {
        return '<style>
  .lnq{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.5rem 1rem;margin-bottom:1rem;padding:.5rem .5rem .5rem 1rem;min-height:52px;border:1px solid var(--border);border-radius:var(--r-lg);background:var(--surface);color:var(--text-2)}
  .lnq strong{color:var(--text)}.lnq .btn{min-height:40px;display:inline-flex;align-items:center}
  #lnReview .card-footer{display:flex;flex-wrap:wrap;gap:.5rem;justify-content:flex-end}
  #lnReview .card-footer .btn{margin:0!important}
  @media (max-width:767.98px){.lnq .btn{min-height:44px;flex:1 1 auto;justify-content:center}#lnReview .card-footer .btn{min-height:44px;flex:1 1 40%}#lnReview .is-first{flex-basis:100%!important}}
</style>';
    }

    /** One page of a long list: [rows of this page, HTML with Newer/Older links]. */
    function lnq_page(array $rows, int $size = 50): array
    {
        $pages = max(1, (int) ceil(count($rows) / $size));
        $p = is_scalar($_GET['page'] ?? null) ? max(1, min($pages, (int) $_GET['page'])) : 1;
        if ($pages === 1) {
            return [$rows, ''];
        }
        $q = array_filter(array_intersect_key($_GET, ['tab' => 1, 'term' => 1, 'status' => 1, 'q' => 1]), 'is_scalar');
        $to = static fn(int $n, string $text, bool $on): string => $on ? '<a class="btn btn-secondary" href="?' . asg_h(http_build_query($q + ['page' => $n])) . '">' . $text . '</a>'
            : '<span class="btn btn-secondary disabled" aria-disabled="true">' . $text . '</span>';
        return [array_slice($rows, ($p - 1) * $size, $size), '<nav class="lnq" aria-label="Pages"><span>' . (($p - 1) * $size + 1) . ' to ' . min(count($rows), $p * $size) . ' of ' . number_format(count($rows))
            . '</span><span style="display:flex;gap:.5rem">' . $to($p - 1, 'Previous', $p > 1) . $to($p + 1, 'Next', $p < $pages) . '</span></nav>'];
    }
}
