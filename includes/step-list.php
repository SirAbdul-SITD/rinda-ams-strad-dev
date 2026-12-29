<?php
/**
 * A list of steps with what the school's own data says about each: done, to do, or not needed.
 * Used by Settings > Start next term and Settings > Set up your school.
 *
 * A step: key => ['title', 'why' (one short sentence), 'state' => 'done' | 'todo' | 'none' (does not apply here),
 *                 'href' and 'button' ('' = no button), 'locked' => why this account cannot open it, 'extra' => own HTML]
 * "Not needed", pressed by a person, is kept in app_settings (steps_skipped) for one list, such as one term.
 */
require_once __DIR__ . '/admin-permissions.php';

if (!function_exists('steps_skipped')) {
    define('STEPS_SKIPPED', 'steps_skipped');

    /** Everything that was marked "Not needed": list => [step keys]. */
    function steps_skipped_all(PDO $pdo, bool $lock = false): array
    {
        try {
            $v = json_decode((string) $pdo->query("SELECT value FROM app_settings WHERE name = '" . STEPS_SKIPPED . "'" . ($lock ? ' FOR UPDATE' : ''))->fetchColumn(), true);
        } catch (PDOException $e) {
            if ($lock) {
                throw $e;
            }
            return []; // no settings table yet
        }
        return is_array($v) ? $v : [];
    }

    function steps_skipped(PDO $pdo, string $list): array
    {
        return array_values(array_filter((array) (steps_skipped_all($pdo)[$list] ?? []), 'is_string'));
    }

    /** Marks a step "Not needed" in this list, or takes that back. */
    function steps_skip(PDO $pdo, string $list, string $step, bool $skip): void
    {
        admin_perm_ensure($pdo);
        $pdo->exec("INSERT IGNORE INTO app_settings (name, value) VALUES ('" . STEPS_SKIPPED . "', '{}')");
        $pdo->beginTransaction();
        try {
            $all = steps_skipped_all($pdo, true); // locked: two people may press at the same time
            $keys = array_diff((array) ($all[$list] ?? []), [$step]);
            unset($all[$list]);
            $all[$list] = array_values($skip ? [...$keys, $step] : $keys);
            $all = array_slice($all, -12, null, true); // the lists used last; older terms are over
            $pdo->prepare('UPDATE app_settings SET value = ? WHERE name = ?')->execute([json_encode($all, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), STEPS_SKIPPED]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Puts "Not needed" on the steps a person marked so. A step that is done stays done. */
    function steps_mark(PDO $pdo, string $list, array $steps): array
    {
        $skipped = steps_skipped($pdo, $list);
        foreach ($steps as $k => $s) {
            if ($s['state'] === 'todo' && in_array((string) $k, $skipped, true)) {
                $steps[$k]['state'] = 'skipped';
            }
        }
        return $steps;
    }

    /** [steps finished, all steps]: what is not needed counts as finished. */
    function steps_count(array $steps): array
    {
        return [count(array_filter($steps, static fn($s) => $s['state'] !== 'todo')), count($steps)];
    }

    /** The first step that is still to do: [key, step], or null. */
    function steps_next(array $steps): ?array
    {
        foreach ($steps as $k => $s) {
            if ($s['state'] === 'todo') {
                return [$k, $s];
            }
        }
        return null;
    }

    /** "3 of 10 done" with a bar. */
    function steps_meter(array $steps): string
    {
        [$n, $of] = steps_count($steps);
        return '<div class="steps-meter"><span>' . $n . ' of ' . $of . ' done</span><span class="meter" aria-hidden="true"><span style="width:' . ($of ? round(100 * $n / $of) : 0) . '%"></span></span></div>';
    }

    /** The rows. $list and $csrf: for the "Not needed" buttons; $first: the number of the first step. */
    function steps_html(array $steps, string $list, string $csrf, int $first = 1): string
    {
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $badge = ['done' => ['badge-success', 'Done'], 'todo' => ['badge-warning', 'To do'], 'none' => ['badge-secondary', 'Not needed'], 'skipped' => ['badge-secondary', 'Not needed']];
        $next = steps_next($steps)[0] ?? null; // one button stands out: the first that is still to do
        $out = '<ol class="rows steps-list" start="' . $first . '">';
        foreach ($steps as $k => $s) {
            [$tone, $word] = $badge[$s['state']];
            $todo = $s['state'] === 'todo';
            $out .= '<li id="step-' . $h($k) . '" class="is-' . $s['state'] . '"><span class="row-ico ' . ($s['state'] === 'done' ? 'is-ok' : ($todo ? 'is-warn' : '')) . '" aria-hidden="true">'
                . ($s['state'] === 'done' ? '<i class="fe fe-check"></i>' : $first) . '</span>'
                . '<div class="row-main"><strong>' . $h($s['title']) . ' <span class="badge ' . $tone . '">' . $word . '</span></strong><small>' . $h($s['why']) . '</small>' . ($s['extra'] ?? '') . '</div>'
                . '<div class="steps-act">';
            if (!empty($s['locked'])) {
                $out .= '<small class="text-muted"><i class="fe fe-lock" aria-hidden="true"></i> ' . $h($s['locked']) . '</small>';
            } elseif (($s['button'] ?? '') !== '') {
                $out .= '<a class="btn ' . ($k === $next ? 'btn-primary' : 'btn-outline-secondary') . '" href="' . $h($s['href']) . '">' . $h($s['button']) . '</a>';
            }
            if (($todo && empty($s['must'])) || $s['state'] === 'skipped') { // 'must': nothing works without it
                $out .= '<form method="post" class="m-0"><input type="hidden" name="csrf_token" value="' . $h($csrf) . '"><input type="hidden" name="list" value="' . $h($list) . '">'
                    . '<input type="hidden" name="step" value="' . $h($k) . '"><button class="btn btn-link" name="action" value="' . ($todo ? 'skip' : 'unskip') . '" aria-label="' . $h(($todo ? 'Not needed: ' : 'Needed after all: ') . $s['title']) . '">'
                    . ($todo ? 'Not needed' : 'Needed after all') . '</button></form>';
            }
            $out .= '</div></li>';
            $first++;
        }
        return $out . '</ol>';
    }

    /** The few styles of these two pages, for $extraHead. */
    function steps_css(): string
    {
        return '<style>.rows.steps-list>li{align-items:flex-start}.steps-list .row-ico{font-weight:600;font-size:.875rem}.steps-list strong .badge{margin-left:.25rem;vertical-align:1px}'
            . '.steps-act{flex:none;display:flex;flex-wrap:wrap;align-items:center;justify-content:flex-end;gap:.25rem .5rem;max-width:24rem}.steps-act .btn-link{padding-left:.5rem;padding-right:.5rem}'
            . '.steps-list>li.is-none .row-main strong,.steps-list>li.is-skipped .row-main strong{color:var(--text-2)}'
            . '.steps-meter{display:grid;gap:.5rem;max-width:26rem;font-weight:500}'
            . '.term-swap{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem .75rem;margin-bottom:1rem;font-size:1rem;font-weight:600}'
            . '@media (max-width:767.98px){.steps-act{flex:1 0 100%;max-width:none;justify-content:flex-start;padding-left:calc(36px + .75rem)}.steps-act .btn{min-height:44px;display:inline-flex;align-items:center}.steps-meter{max-width:none}}</style>';
    }
}
