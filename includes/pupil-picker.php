<?php
/**
 * Choosing one pupil on the office pages (hostel, services, Islamiyyah, clubs): type a name or admission number and
 * choose from the list, in place of a list of the whole school. The search itself is rindaChildSearch of parent-children.php.
 *
 *   <?= pupil_picker($pdo, 'student_id', 'student_id') ?>   in the form
 *   <?= pupil_picker_script() ?>                            once, after the page's own scripts
 *
 * The form gets the pupil from a hidden <select> with one <option data-class="..">, which tells the page with a
 * "change" event, so scripts that listened to the long list go on working.
 */
declare(strict_types=1);

require_once __DIR__ . '/parent-children.php';

if (!function_exists('pupil_search')) {
    /**
     * Active pupils whose name or admission number has every typed word, at most 15: id, name, no, class, class_id.
     * $only: 'no-islamiyyah' = not yet in an Islamiyyah class.
     */
    function pupil_search(PDO $pdo, string $q, string $only = ''): array
    {
        $words = array_slice(preg_split('/\s+/u', mb_substr(trim($q), 0, 80), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 5);
        if (mb_strlen(implode('', $words)) < 2) {
            return [];
        }
        $where = $args = [];
        foreach ($words as $w) {
            $where[] = "CONCAT_WS(' ', s.firstName, s.lastName, s.admission_no) LIKE ?";
            $args[] = '%' . addcslashes($w, '%_\\') . '%';
        }
        $st = $pdo->prepare('SELECT s.id FROM students s WHERE s.status = 1 AND ' . implode(' AND ', $where) . ($only === 'no-islamiyyah' ? ' AND COALESCE(s.`2ndClass_id`, 0) = 0' : '')
            . ' ORDER BY s.admission_no = ? DESC, s.firstName, s.lastName, s.id LIMIT 15');
        $st->execute(array_merge($args, [trim($q)]));
        return pupil_rows($pdo, $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Active pupils with these ids, in the order of the ids. */
    function pupil_rows(PDO $pdo, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($i) => $i > 0)));
        if (!$ids) {
            return [];
        }
        $out = array_fill_keys($ids, null);
        foreach ($pdo->query("SELECT s.id, TRIM(CONCAT(COALESCE(s.firstName, ''), ' ', COALESCE(s.lastName, ''))) AS name, COALESCE(s.admission_no, '') AS no, COALESCE(s.class_id, 0) AS class_id,
            COALESCE(TRIM(c.class), 'No class') AS class FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.status = 1 AND s.id IN (" . implode(',', $ids) . ')')->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $out[(int) $s['id']] = ['id' => (int) $s['id'], 'class_id' => (int) $s['class_id']] + $s;
        }
        return array_values(array_filter($out));
    }

    /** search-pupils.php of the office portals: GET ?q=..&only=.. answers JSON {children: [..]}. */
    function pupil_search_page(PDO $pdo): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        try {
            echo json_encode(['children' => pupil_search($pdo, is_string($_GET['q'] ?? null) ? $_GET['q'] : '', is_string($_GET['only'] ?? null) ? $_GET['only'] : '')], JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (Throwable $e) {
            error_log('search-pupils: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['children' => [], 'message' => 'The search did not work. Please try again.']);
        }
    }

    /**
     * The search box. $name and $id: of the hidden <select>, as the long list had them. $selected: a pupil chosen before.
     * $only: see pupil_search().
     */
    function pupil_picker(PDO $pdo, string $name, string $id, int $selected = 0, string $only = '', string $label = 'Student'): string
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $now = $selected > 0 ? (pupil_rows($pdo, [$selected])[0] ?? null) : null;
        static $css = false;
        $style = $css ? '' : parent_child_css();
        $css = true;
        return $style . '<div class="kid-find" data-pupil-pick data-only="' . $h($only) . '"><label for="' . $h($id) . '_find">' . $h($label) . '</label>'
            . '<input type="search" class="form-control" id="' . $h($id) . '_find" maxlength="80" autocomplete="off" placeholder="Type a name or admission number" aria-controls="' . $h($id) . '_hits" value="'
            . ($now ? $h($now['name'] . ' (' . implode(', ', array_filter([$now['class'], $now['no']], 'strlen')) . ')') : '') . '">'
            . '<div class="kid-hits" id="' . $h($id) . '_hits" aria-live="polite"></div>'
            . '<select name="' . $h($name) . '" id="' . $h($id) . '" hidden aria-hidden="true" tabindex="-1">' . ($now ? '<option value="' . $now['id'] . '" data-class="' . $now['class_id'] . '" selected>' . $h($now['name']) . '</option>' : '<option value=""></option>')
            . '</select><noscript><p class="text-danger mb-0">This search needs JavaScript. Please turn it on in your browser.</p></noscript></div>';
    }

    function pupil_picker_script(): string
    {
        return parent_child_script() . <<<'HTML'
<script>
  document.querySelectorAll('[data-pupil-pick]').forEach(function (box) {
    var input = box.querySelector('input'), select = box.querySelector('select'), list = box.querySelector('.kid-hits');
    function text(k) { return [k.class, k.no].filter(Boolean).join(', '); }
    function check() { input.setCustomValidity(select.value ? '' : 'Type a name, then choose the pupil from the list.'); }
    function set(k) {
      var o = document.createElement('option');
      o.value = k ? k.id : ''; o.textContent = k ? k.name : '';
      if (k) { o.dataset.class = k.class_id; }
      select.textContent = ''; select.appendChild(o); select.value = o.value;
      check();
      select.dispatchEvent(new Event('change', { bubbles: true }));
    }
    input.addEventListener('input', function () { if (select.value) { set(null); } }); // typing again takes the choice back
    input.addEventListener('focus', function () { if (select.value) { input.select(); } });
    rindaChildSearch(input, list, function (k) { set(k); input.value = k.name + ' (' + text(k) + ')'; input.focus(); },
      { url: '../search-pupils.php', text: text, enter: true, chosen: function () { return select.value !== ''; }, more: function () { return box.dataset.only ? '&only=' + encodeURIComponent(box.dataset.only) : ''; }, none: function () { return box.dataset.only === 'no-islamiyyah' ? 'No child found. Children who already have an Islamiyyah class are not shown. Otherwise check the spelling, or try the admission number.' : ''; } });
    if (input.form) { input.form.addEventListener('reset', function () { setTimeout(function () { set(null); }); }); }
    check();
  });
</script>
HTML;
    }
}
