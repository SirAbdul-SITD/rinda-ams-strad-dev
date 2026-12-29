<?php
/**
 * Choosing children for a parent, in both office portals: finding a child by name or admission number, reading the
 * chosen children of a form, and linking them. Used by Add parent (parent-add-page.php) and by the requests of
 * parents to link their child (parent-requests-ui.php).
 */
declare(strict_types=1);

require_once __DIR__ . '/parent-record.php';

if (!function_exists('parent_child_search')) {
    define('PARENT_CHILDREN_MAX', 12);

    /** Children with these ids: [id => id, name, no, class, active, parents (names with the relationship)]. In the order of the ids. */
    function parent_child_rows(PDO $pdo, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($i) => $i > 0)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', $ids);
        $out = array_fill_keys($ids, null);
        foreach ($pdo->query("SELECT s.id, s.admission_no, TRIM(CONCAT(COALESCE(s.firstName, ''), ' ', COALESCE(s.lastName, ''))) AS name, COALESCE(s.status, 0) = 1 AS active, c.class
            FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id IN ($in)") as $s) {
            $out[(int) $s['id']] = ['id' => (int) $s['id'], 'name' => (string) $s['name'], 'no' => (string) $s['admission_no'], 'class' => (string) ($s['class'] ?: 'No class'),
                'active' => (bool) $s['active'], 'parents' => [], 'parent_ids' => []];
        }
        foreach ($pdo->query("SELECT ps.student_id, p.id, TRIM(CONCAT(COALESCE(p.firstName, ''), ' ', COALESCE(p.lastName, ''))) AS name, MAX(ps.relationship_type) AS rel
            FROM parent_student ps INNER JOIN parents p ON p.id = ps.parent_id WHERE ps.status = 1 AND ps.student_id IN ($in)
            GROUP BY ps.student_id, p.id, p.firstName, p.lastName ORDER BY p.id") as $p) {
            $k = (int) $p['student_id'];
            if ($out[$k]) {
                $out[$k]['parents'][] = ($p['name'] ?: 'A parent') . (trim((string) $p['rel']) !== '' ? ' (' . mb_strtolower(trim((string) $p['rel'])) . ')' : '');
                $out[$k]['parent_ids'][] = (int) $p['id'];
            }
        }
        return array_filter($out);
    }

    /** Active children whose name or admission number has every typed word: at most 15 rows as in parent_child_rows(). */
    function parent_child_search(PDO $pdo, string $q): array
    {
        $words = array_slice(array_filter(preg_split('/\s+/u', mb_substr(trim($q), 0, 80)) ?: [], static fn($w) => $w !== ''), 0, 5);
        if (!$words || mb_strlen(implode('', $words)) < 2) {
            return [];
        }
        $where = [];
        $args = [];
        foreach ($words as $w) {
            $like = '%' . addcslashes($w, '%_\\') . '%';
            $where[] = "(CONCAT(COALESCE(s.firstName, ''), ' ', COALESCE(s.lastName, '')) LIKE ? OR s.admission_no LIKE ?)";
            array_push($args, $like, $like);
        }
        $st = $pdo->prepare('SELECT s.id FROM students s WHERE s.status = 1 AND ' . implode(' AND ', $where) . ' ORDER BY s.admission_no = ? DESC, s.firstName, s.lastName, s.id LIMIT 15');
        $st->execute(array_merge($args, [trim($q)]));
        return array_values(parent_child_rows($pdo, $st->fetchAll(PDO::FETCH_COLUMN)));
    }

    /** Is the typed name the name on the list? Every word of the shorter one is in the longer one, in any order. */
    function parent_same_name(string $typed, string $listed): bool
    {
        $words = static fn(string $v): array => array_values(array_unique(preg_split('/[^\p{L}]+/u', mb_strtolower($v), -1, PREG_SPLIT_NO_EMPTY) ?: []));
        $a = $words($typed);
        $b = $words($listed);
        [$short, $long] = count($a) <= count($b) ? [$a, $b] : [$b, $a];
        return count($short) >= min(2, count($b)) && !array_diff($short, $long);
    }

    /** search-children.php of both portals: GET ?q=.. answers JSON {children: [..]}. Only for signed-in people of the office. */
    function parent_child_search_page(PDO $pdo): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        try {
            $rows = parent_child_search($pdo, is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
            echo json_encode(['children' => array_map(static fn($r) => array_diff_key($r, ['parent_ids' => 1]), $rows)], JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (Throwable $e) {
            error_log('search-children: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['children' => [], 'message' => 'The search did not work. Please try again.']);
        }
    }

    /** The children chosen on a form (child[] and child_as[], in the same order): [[id => relationship], what is wrong or '']. */
    function parent_children_input(PDO $pdo, array $post): array
    {
        $ids = array_values(is_array($post['child'] ?? null) ? $post['child'] : []);
        $as = array_values(is_array($post['child_as'] ?? null) ? $post['child_as'] : []);
        $out = [];
        foreach ($ids as $i => $id) {
            if (!is_string($id) || !ctype_digit($id) || strlen($id) > 9 || (int) $id < 1) {
                return [[], 'One of the chosen children was not understood. Please choose the children again.'];
            }
            if (!is_string($as[$i] ?? null) || !in_array($as[$i], PARENT_RELATIONS, true)) {
                return [[], 'Please choose the relationship to each child.'];
            }
            $out[(int) $id] = $as[$i];
        }
        if (count($out) > PARENT_CHILDREN_MAX) {
            return [[], 'Please choose at most ' . PARENT_CHILDREN_MAX . ' children at a time.'];
        }
        if (count(parent_child_rows($pdo, array_keys($out))) !== count($out)) {
            return [[], 'One of the chosen children is no longer on the student list. Please choose the children again.'];
        }
        return [$out, ''];
    }

    /** Links children ([student id => relationship]) to a parent. Inside the caller's transaction. Answers the ids that were not linked before. */
    function parent_children_link(PDO $pdo, int $parent, array $children, int $user): array
    {
        $new = [];
        foreach ($children as $child => $as) {
            $st = $pdo->prepare('SELECT 1 FROM parent_student WHERE status = 1 AND parent_id = ? AND student_id = ? LIMIT 1 FOR UPDATE');
            $st->execute([$parent, (int) $child]);
            if (!$st->fetchColumn()) {
                $pdo->prepare('INSERT INTO parent_student (parent_id, student_id, relationship_type, modified_by) VALUES (?, ?, ?, ?)')->execute([$parent, (int) $child, $as, $user]);
                $new[] = (int) $child;
            }
        }
        return $new;
    }

    /**
     * One change to parents' phone numbers and email addresses at a time, so that two people never save the same number
     * at the same moment. False when it is busy for more than five seconds.
     */
    function parent_contact_lock(PDO $pdo, bool $take = true): bool
    {
        $st = $pdo->prepare($take ? "SELECT GET_LOCK(CONCAT(LEFT(DATABASE(), 40), ':parent'), 5)" : "SELECT RELEASE_LOCK(CONCAT(LEFT(DATABASE(), 40), ':parent'))");
        $st->execute();
        return (int) $st->fetchColumn() === 1;
    }

    /** Look of the search box and its lists. */
    function parent_child_css(): string
    {
        return '<style>
  .kid-find { position: relative; max-width: 34rem }
  .kid-hits:empty { display: none }
  .kid-hits { border: 1px solid var(--border); border-radius: var(--r-lg); margin-top: .5rem; overflow: hidden }
  .kid-hits > button { display: flex; align-items: center; gap: .75rem; width: 100%; min-height: 48px; padding: .625rem 1rem; border: 0; border-top: 1px solid var(--border); background: none; color: var(--text); text-align: left }
  .kid-hits > button:first-child { border-top: 0 }
  .kid-hits > button:hover, .kid-hits > button:focus-visible { background: var(--surface-2) }
  .kid-hits > p { margin: 0; padding: .75rem 1rem; color: var(--text-2) }
  .kid-hits span, .kid-row span { flex: 1; min-width: 0; overflow-wrap: anywhere }
  .kid-hits small, .kid-row small { display: block; color: var(--text-2) }
  .kid-row { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem .75rem; padding: .75rem 0; border-top: 1px solid var(--border) }
  .kid-row > span { flex: 1 1 12rem }
  .kid-row select { width: auto; min-height: 44px }
  .kid-row .btn { min-width: 44px; min-height: 44px }
</style>';
    }

    /**
     * rindaChildSearch(input, list, onPick): the search while typing. The list shows name, class, admission number and
     * the parents a child already has. onPick gets the child. The arrow keys go through the list, Escape goes back to the box.
     * opts (pupil-picker.php): url of the search, text(child) for the small line, more() for extra words of the address,
     * enter: the Enter key takes the first one found, chosen(): one is chosen already, so Enter does nothing more.
     */
    function parent_child_script(): string
    {
        return <<<'HTML'
<script>
    function rindaChildText(k) { return [k.class, k.no].filter(Boolean).join(', ') + '. ' + (k.parents.length ? 'Parents now: ' + k.parents.join(', ') : 'No parent linked yet'); }
    function rindaChildSearch(input, list, onPick, opts) {
      var timer = 0, turn = 0, found = null;
      opts = opts || {};
      function note(t) { list.textContent = ''; if (t) { var p = document.createElement('p'); p.textContent = t; list.appendChild(p); } }
      function look() {
        var q = input.value.trim(), mine = ++turn;
        found = null;
        if (q.length < 2) { note(q ? 'Type at least 2 letters.' : ''); return; }
        fetch((opts.url || 'search-children.php') + '?q=' + encodeURIComponent(q) + (opts.more ? opts.more() : ''), { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { if (!r.ok) { throw 0; } return r.json(); }).then(function (r) {
          if (mine !== turn) { return; }
          found = q;
          note(r.children.length ? '' : opts.none && opts.none() || 'No child found. Check the spelling, or try the admission number.');
          r.children.forEach(function (k) {
            var b = document.createElement('button'), s = document.createElement('span'), n = document.createElement('strong'), m = document.createElement('small');
            b.type = 'button'; n.textContent = k.name; m.textContent = (opts.text || rindaChildText)(k); s.append(n, m); b.append(s);
            var i = document.createElement('i'); i.className = 'fe fe-plus'; i.setAttribute('aria-hidden', 'true'); b.append(i);
            b.setAttribute('aria-label', 'Choose ' + k.name + ', ' + k.class);
            b.addEventListener('click', function () { clearTimeout(timer); turn++; input.value = ''; note(''); onPick(k); });
            list.appendChild(b);
          });
        }).catch(function () { if (mine === turn) { note('The search did not work. Check your connection and try again.'); } });
      }
      input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(look, 250); });
      input.addEventListener('keydown', function (e) {
        var first = list.querySelector('button');
        if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); if (opts.chosen && opts.chosen()) { return; } if (opts.enter && first && found === input.value.trim()) { first.click(); } else { look(); } }
        if (e.key === 'ArrowDown' && first) { e.preventDefault(); first.focus(); }
      });
      list.addEventListener('keydown', function (e) {
        var b = e.target.closest('button'), to = !b ? null : { ArrowDown: b.nextElementSibling, ArrowUp: b.previousElementSibling || input, Escape: input }[e.key];
        if (b && /^(ArrowDown|ArrowUp|Escape)$/.test(e.key)) { e.preventDefault(); e.stopPropagation(); if (to) { to.focus(); } }
      });
    }
  </script>
HTML;
    }
}
