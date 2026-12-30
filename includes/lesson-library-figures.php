<?php
/**
 * The figures (diagrams) of the ready-made lesson notes.
 *
 * A note says which it has: "figures": [{"n": 1, "title": "...", "alt": "..."}]. The drawings stand beside the note file, in
 * includes/data/lesson-notes/<level>-<subject>.figures.json: {"<note id>-<n>": "<svg ...>"}. Only that one file is read, and only for a note
 * that has figures. A drawing that is missing or not safe (lib_svg) is left out; the words "Figure 1" then stay plain text.
 * A drawing is shown as an image from a data address, so nothing in it could run.
 *
 * A figure stands right after the paragraph that first says "Figure n", else at the end of the presentation. Notes that teachers made
 * from the library find their figures through lesson_note_origins; no_figures there: the teacher took them off this note.
 */
if (!function_exists('lib_figures')) {
    define('LIB_FIGS_MOST', 9);
    define('LIB_FIG_PARTS', ['introduction', 'presentation', 'evaluation', 'conclusion', 'assignment']); // where the words "Figure n" count

    // ------------------------------------------------------------ the files

    /** The "figures" of a note in its file: [n => ['title', 'alt']]. $wrong gets the ones that cannot be used. */
    function lib_figures_said($list, array &$wrong): array
    {
        $out = [];
        foreach (is_array($list) ? $list : [] as $f) {
            $n = is_array($f) && is_int($f['n'] ?? null) ? $f['n'] : 0;
            $title = is_array($f) && is_string($f['title'] ?? null) ? trim($f['title']) : '';
            if ($n < 1 || $n > LIB_FIGS_MOST || isset($out[$n]) || $title === '' || mb_strlen($title) > 200) {
                $wrong[] = 'figure ' . ($n ?: '?');
                continue;
            }
            $out[$n] = ['title' => $title, 'alt' => is_string($f['alt'] ?? null) && trim($f['alt']) !== '' ? mb_substr(trim($f['alt']), 0, 600) : $title];
        }
        ksort($out);
        return $out;
    }

    /** The drawings of one set as they are in the file, not checked yet: ["<note id>-<n>" => svg]. */
    function lib_drawings(string $key): array
    {
        static $done = [];
        if (isset($done[$key])) {
            return $done[$key];
        }
        $path = LIB_DIR . "/$key.figures.json";
        $d = preg_match('/^' . LIB_KEY . '$/D', $key) && is_file($path) ? json_decode((string) file_get_contents($path), true) : [];
        if (!is_array($d)) {
            error_log("ready-made lesson notes: $key.figures.json cannot be read");
            $d = [];
        }
        return $done[$key] = array_filter($d, 'is_string');
    }

    /**
     * A drawing that may be shown: ['svg', 'w', 'h'], or null. Only plain shapes and text, well formed (else the browser shows a broken
     * picture), and nothing that runs or comes from somewhere else. The size of the viewBox is written into it.
     */
    function lib_svg(string $svg): ?array
    {
        $svg = trim($svg);
        if (strlen($svg) > 200000 || !mb_check_encoding($svg, 'UTF-8') || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]|\xEF\xBF[\xBE\xBF]|\]\]>|&(?!(?:amp|lt|gt|quot|apos|#[1-9]\d{1,5}|#x[1-9a-f][0-9a-f]{1,4});)/i', $svg)) {
            return null;
        }
        preg_match_all('/&#(?:x([0-9a-f]+)|(\d+));/i', $svg, $refs, PREG_SET_ORDER);
        foreach ($refs as $m) { // a letter XML does not know: the browser would show a broken picture
            $c = $m[1] !== '' ? hexdec($m[1]) : (int) $m[2];
            if (($c < 32 && $c !== 9 && $c !== 10 && $c !== 13) || ($c >= 0xD800 && $c <= 0xDFFF) || $c === 0xFFFE || $c === 0xFFFF) {
                return null;
            }
        }
        $tag = '<(?<end>/?)(?<name>[A-Za-z]++)(?<attr>(?:\s++[A-Za-z][\w:.-]*+\s*+=\s*+(?:"[^"<]*+"|\'[^\'<]*+\'))*+)\s*+(?<self>/?)>';
        if (!preg_match_all("~\\G(?:$tag|<!--(?:(?!--).)*+-->|(?<text>[^<]++))~su", $svg, $all, PREG_SET_ORDER) || strlen(implode('', array_column($all, 0))) !== strlen($svg)) {
            return null;
        }
        $may = array_flip(['svg', 'g', 'defs', 'title', 'desc', 'path', 'line', 'polyline', 'polygon', 'rect', 'circle', 'ellipse', 'text', 'tspan', 'textPath', 'marker',
            'clipPath', 'mask', 'pattern', 'symbol', 'use', 'linearGradient', 'radialGradient', 'stop', 'style']);
        $bad = static fn(string $css): bool => (bool) preg_match('~\\\\|url\s*+\(\s*+["\']?+\s*+(?!#)|src\s*+\(|(?:javascript|data|https?|file):|//|@import|@font|image|expression~i', $css);
        $open = $ids = []; // the elements that are open, and which of them others can draw again
        $size = null;
        $links = false;
        $copies = 0;
        foreach ($all as $i => $t) {
            $name = $t['name'] ?? '';
            if ($name === '') {
                $text = $t['text'] ?? '';
                if ((!isset($t['text']) && end($open) === 'style') || (!$open && trim($text) !== '') || (end($open) === 'style' && $bad(html_entity_decode($text, ENT_QUOTES | ENT_XML1)))) {
                    return null;
                }
                continue;
            }
            if (!isset($may[$name]) || ($name === 'svg') !== ($i === 0 || ($t['end'] === '/' && $open === ['svg']))) {
                return null;
            }
            if ($t['end'] === '/') {
                if (array_pop($open) !== $name || $t['attr'] !== '' || $t['self'] !== '') {
                    return null;
                }
                array_pop($ids);
                continue;
            }
            preg_match_all('~([\w:.-]++)\s*+=\s*+(?:"([^"]*+)"|\'([^\']*+)\')~', $t['attr'], $as, PREG_SET_ORDER);
            $seen = [];
            foreach ($as as $a) {
                $value = html_entity_decode($a[3] ?? $a[2], ENT_QUOTES | ENT_XML1);
                $known = ['xmlns' => 'http://www.w3.org/2000/svg', 'xmlns:xlink' => 'http://www.w3.org/1999/xlink'][$a[1]] ?? null;
                if (isset($seen[$a[1]]) || stripos($a[1], 'on') === 0 || ($known !== null ? $value !== $known || $i > 0 : $bad($value))
                    || (strpos($a[1], ':') !== false && !in_array($a[1], ['xmlns:xlink', 'xlink:href', 'xml:space', 'xml:lang'], true))
                    || (preg_match('/href$/i', $a[1]) && !preg_match('/^#[\w.:-]+$/D', $value))) {
                    return null;
                }
                $seen[$a[1]] = $value;
            }
            // Copies of copies, or a pattern filled with patterns, are a small file that keeps a phone busy for ever.
            $to = isset($seen['href']) || isset($seen['xlink:href']);
            if (($name === 'use' && (++$copies > 60 || array_filter($ids)))
                || (array_intersect($open, ['pattern', 'mask', 'marker', 'clipPath', 'symbol']) && ($to || preg_match('/url\s*\(/i', implode(' ', $seen))))) {
                return null;
            }
            if ($i === 0) {
                $size = preg_match('/^\s*-?\d*\.?\d+[\s,]+-?\d*\.?\d+[\s,]+(\d+(?:\.\d+)?)[\s,]+(\d+(?:\.\d+)?)\s*$/D', $seen['viewBox'] ?? '', $m) ? [(float) $m[1], (float) $m[2]] : null;
                if (!$size || $size[0] < 1 || $size[1] < 1 || $size[0] > 10 * $size[1] || $size[1] > 4 * $size[0] || max($size) > 10000 || $t['self'] !== '') {
                    return null;
                }
                $links = isset($seen['xmlns:xlink']);
            } elseif (isset($seen['xlink:href']) && !$links) {
                return null;
            }
            if ($t['self'] === '') {
                $open[] = $name;
                $ids[] = $i > 0 && isset($seen['id']);
            } elseif (!$open) {
                return null;
            }
        }
        if ($open || !$size) {
            return null;
        }
        $attr = preg_replace('~\s(?:width|height|xmlns)\s*=\s*(?:"[^"]*"|\'[^\']*\')~', '', $all[0]['attr']);
        [$w, $h] = [max(1, (int) round($size[0])), max(1, (int) round($size[1]))];
        return ['svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '"' . $attr . '>' . substr($svg, strlen($all[0][0])), 'w' => $w, 'h' => $h];
    }

    /** The figures of a note of lib_note() that can be shown: [n => ['n', 'title', 'alt', 'svg', 'w', 'h']]. */
    function lib_figures(?array $note): array
    {
        $out = [];
        foreach ($note['figures'] ?? [] as $n => $f) {
            $d = lib_drawings($note['file'])[$note['id'] . '-' . $n] ?? '';
            if ($d !== '' && ($d = lib_svg($d))) { // what is left out here is named by lesson-library-index.php
                $out[$n] = ['n' => $n] + $f + $d;
            }
        }
        return $out;
    }

    /** For the index: how many figures each note of a file really has, [id => number]. $said: a line for everything left out. */
    function lib_figures_count(array $file, array &$said): array
    {
        $all = lib_drawings($file['key']);
        if (!$all && is_file(LIB_DIR . "/{$file['key']}.figures.json")) {
            $said[] = "{$file['key']}.figures.json has no drawings, or it is not JSON";
        }
        $out = [];
        foreach ($file['notes'] as $id => $note) {
            $out[$id] = 0;
            foreach ($note['figures'] as $n => $f) {
                $d = $all["$id-$n"] ?? null;
                unset($all["$id-$n"]);
                if ($d !== null && lib_svg($d)) {
                    $out[$id]++;
                } else {
                    $said[] = "{$file['key']}.figures.json: $id-$n is left out: " . ($d === null ? 'there is no drawing' : 'the drawing is not safe or not well formed');
                }
            }
        }
        foreach ($all as $k => $x) {
            $said[] = "{$file['key']}.figures.json: $k is left out: no note has this figure";
        }
        return $out;
    }

    // ------------------------------------------------------------ the figures of a teacher's own note

    /** Is the column there that says "taken off"? $make: add it when it is not (never inside a transaction). */
    function lib_figures_ready(PDO $pdo, bool $make = false): bool
    {
        static $there = false;
        $look = static function () use ($pdo): bool {
            try {
                $pdo->query('SELECT no_figures FROM lesson_note_origins LIMIT 0')->fetchAll();
                return true;
            } catch (PDOException $e) {
                return false;
            }
        };
        if (!$there && !($there = $look()) && $make && lib_ready($pdo) && !$pdo->inTransaction()) {
            try {
                $pdo->exec('ALTER TABLE lesson_note_origins ADD COLUMN no_figures TINYINT NOT NULL DEFAULT 0');
            } catch (PDOException $e) {
                error_log('ready-made lesson notes: ' . $e->getMessage());
            }
            $there = $look();
        }
        return $there;
    }

    /** What a saved lesson note has: ['figures' => lib_figures(), 'off' => taken off by the teacher]. */
    function lib_figures_of(PDO $pdo, int $noteId): array
    {
        $r = null;
        if (lib_ready($pdo)) {
            $st = $pdo->prepare('SELECT * FROM lesson_note_origins WHERE note_id = ?');
            $st->execute([$noteId]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
        }
        return ['figures' => $r ? lib_figures(lib_note($r['library_id'])) : [], 'off' => !empty($r['no_figures'])];
    }

    function lib_figures_set(PDO $pdo, int $noteId, bool $on): void
    {
        if (!lib_figures_ready($pdo, true)) {
            throw new RuntimeException('This cannot be kept yet. Please ask the super admin to run Settings > Database update.');
        }
        $pdo->prepare('UPDATE lesson_note_origins SET no_figures = ? WHERE note_id = ?')->execute([$on ? 0 : 1, $noteId]);
    }

    // ------------------------------------------------------------ where they stand

    /** The figures a line names, in its order: "Figure 2", "Fig. 2", "Figures 1 and 3", "Figures 1 to 3". A small "figure 5" is a digit in a maths note. */
    function lib_fig_named(string $line): array
    {
        $out = [];
        preg_match_all('/(?<!\p{L})(?:(?:Figures|FIGURES|Figs\.?)\s*(\d{1,2}(?!\d)(?:\s*(?:,\s*and|,|&|and|to|-|–)\s*\d{1,2}(?!\d))*)|(?:Figure|FIGURE|Fig\.?|FIG\.?)\s*(\d{1,2})(?!\d))/u', $line, $all, PREG_SET_ORDER);
        foreach ($all as $m) {
            preg_match_all('/(to|-|–)?\s*(\d+)/u', $m[1] !== '' ? $m[1] : $m[2], $nums, PREG_SET_ORDER);
            foreach ($nums as $x) {
                $n = (int) $x[2];
                $out = array_merge($out, $x[1] !== '' && $out && end($out) < $n ? range(end($out) + 1, $n) : [$n]);
            }
        }
        return array_values(array_unique($out));
    }

    /** [section => [line number, or 'end' => html of the figures after it]]. $n: a note, ready-made or saved. */
    function lib_fig_places(array $n, array $figs): array
    {
        $out = [];
        if (!$figs) {
            return $out;
        }
        foreach (LIB_FIG_PARTS as $k) {
            foreach (explode("\n", (string) ($n[$k] ?? '')) as $i => $line) {
                foreach (lib_fig_named($line) as $x) {
                    if (isset($figs[$x])) {
                        $out[$k][$i] = ($out[$k][$i] ?? '') . lib_fig_html($figs[$x]);
                        unset($figs[$x]);
                    }
                }
            }
        }
        if ($figs) {
            $out['presentation']['end'] = implode('', array_map('lib_fig_html', $figs));
        }
        return $out;
    }

    /** One part of a saved note as the note page shows it: the text as it was typed, with its figures. */
    function lib_fig_text(string $text, array $places): string
    {
        $div = static fn(string $t): string => '<div style="white-space:pre-wrap;unicode-bidi:plaintext;text-align:start">' . asg_h($t) . '</div>';
        if (!$places) {
            return $div($text);
        }
        $h = '';
        $part = [];
        foreach (explode("\n", $text) as $i => $line) {
            $part[] = $line;
            if (isset($places[$i])) {
                $h .= $div(trim(implode("\n", $part), "\r\n")) . $places[$i];
                $part = [];
            }
        }
        $rest = trim(implode("\n", $part), "\r\n");
        return $h . (trim($rest) !== '' ? $div($rest) : '') . ($places['end'] ?? '');
    }

    // ------------------------------------------------------------ how they look

    /** One figure: the picture on white, a tap opens it large; the title below. $small: beside the lesson note form. */
    function lib_fig_html(array $f, bool $small = false): string
    {
        $wide = max(200, min(500, (int) round(420 * $f['w'] / $f['h']))); // a tall one is not wider than its height allows
        return '<figure class="lib-fig' . ($small ? ' is-small' : '') . '" data-n="' . $f['n'] . '"' . ($small ? '' : ' style="max-width:' . $wide . 'px"') . '><button type="button" class="lib-fig-open" aria-label="' . asg_h("Open Figure {$f['n']} large: {$f['title']}") . '">'
            . '<img src="data:image/svg+xml;base64,' . base64_encode($f['svg']) . '" width="' . $f['w'] . '" height="' . $f['h'] . '" alt="' . asg_h($f['alt']) . '"><span class="lib-fig-tip" aria-hidden="true"><span class="fe fe-maximize-2"></span>' . ($small ? '' : 'Large, print, save') . '</span></button>'
            . '<figcaption><strong>Figure ' . $f['n'] . '.</strong> <span>' . asg_h($f['title']) . '</span>' . ($small ? '<small></small>' : '') . '</figcaption></figure>';
    }

    /** On the note's own page: the teacher takes the figures off, or puts them back. */
    function lib_fig_switch(int $count, bool $off, string $hidden): string
    {
        return !$count ? '' : '<form method="post" class="lib-fig-switch ln-noprint">' . $hidden . '<span>' . ($off ? 'The diagrams of the ready-made note are off.' : ($count === 1 ? 'With 1 diagram' : "With $count diagrams") . ' of the ready-made note.')
            . '</span><button class="btn btn-sm btn-outline-secondary" name="ln_action" value="' . ($off ? 'figures_on' : 'figures_off') . '">' . ($off ? 'Put ' . ($count === 1 ? 'it' : 'them') . ' back' : 'Take ' . ($count === 1 ? 'it' : 'them') . ' off') . '</button></form>';
    }

    /** Beside the presentation on the lesson note form. $figs: of the note as it opens; $fixed: they come from the saved note, not from what is picked here. */
    function lib_fig_form(array $figs, bool $off, bool $fixed): string
    {
        return '<aside class="lib-figs" id="lnFigs" aria-label="Diagrams"' . ($fixed ? ' data-fixed' : '') . ($figs ? '' : ' hidden') . '>' . ($off ? '<p>The diagrams are off for this note. You can put them back on the page of the note.</p>'
                : '<p>A diagram stands after the paragraph that names it.</p><div id="lnFigList">' . lib_fig_small($figs) . '</div>') . '</aside>' . lib_fig_kit() . <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () { /* shows the diagrams of the ready-made note the form was filled with, and which words name them */
  var side = document.getElementById('lnFigs'), list = document.getElementById('lnFigList'), form = document.getElementById('lnForm'), from = form.elements.library_id;
  if (!list) return;
  function numbers(text) {
    var out = [], m, re = /(?:^|[^A-Za-z\u00C0-\u024F])(?:(?:Figures|FIGURES|Figs\.?)\s*(\d{1,2}(?!\d)(?:\s*(?:,\s*and|,|&|and|to|-|\u2013)\s*\d{1,2}(?!\d))*)|(?:Figure|FIGURE|Fig\.?|FIG\.?)\s*(\d{1,2})(?!\d))/g;
    while ((m = re.exec(text))) (m[1] || m[2]).replace(/(to|-|\u2013)?\s*(\d+)/g, function (x, to, n) { for (var i = to && out.length ? out[out.length - 1] + 1 : +n; i < +n; i++) out.push(i); out.push(+n); });
    return out;
  }
  function paint() {
    if (!side.hasAttribute('data-fixed') && !from.value) list.textContent = '';
    side.hidden = !list.children.length;
    side.parentNode.classList.toggle('has-figs', !side.hidden);
    if (side.hidden) return;
    var there = numbers(['introduction', 'presentation', 'evaluation', 'conclusion', 'assignment'].map(function (k) { return form.elements[k].value; }).join('\n'));
    Array.prototype.forEach.call(list.children, function (f) {
      var n = +f.dataset.n, ok = there.indexOf(n) >= 0, s = f.querySelector('small'), t = ok ? 'Your text says \u201cFigure ' + n + '\u201d' : 'Not named in your text: it stands at the end. Write \u201cFigure ' + n + '\u201d where you want it.';
      if (s.textContent !== t) s.textContent = t;
      s.className = ok ? 'is-ok' : '';
    });
  }
  window.rindaFigs = function (html) { list.innerHTML = html || ''; paint(); };
  form.addEventListener('input', paint);
  paint();
  if (from.value && !list.children.length && !side.hasAttribute('data-fixed')) /* the text came back from this device */
    fetch('lesson-library.php?note=' + encodeURIComponent(from.value), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) { if (d.ok && d.id === from.value) window.rindaFigs(d.figures); }).catch(function () { /* the text is there; the note page shows them */ });
});
</script>
HTML;
    }

    function lib_fig_small(array $figs): string
    {
        return implode('', array_map(static fn($f) => lib_fig_html($f, true), $figs));
    }

    /** The look, and the large view: zoom, print one on a page, save as a picture. Once on a page. */
    function lib_fig_kit(): string
    {
        static $done = false;
        if ($done) {
            return '';
        }
        $done = true;
        return <<<'HTML'
<style>
.lib-fig{margin:.875rem 0 1.25rem;color:var(--text)}
.lib-fig-open{position:relative;display:block;width:100%;margin:0;padding:.75rem;border:1px solid var(--border-2);border-radius:var(--r-lg);background:#fff;cursor:zoom-in;text-align:center}
.lib-fig-open:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.lib-fig img{display:block;width:100%;height:auto;margin:0 auto}
.lib-fig-tip{display:block;margin:.5rem 0 0;color:#4a5160;font-size:.8125rem;line-height:1.3;text-align:right}.lib-fig-tip .fe{margin-right:.375rem}
.lib-fig figcaption{margin:.5rem 0 0;line-height:1.45;overflow-wrap:anywhere}
.lib-fig-switch{display:flex;flex-wrap:wrap;align-items:center;gap:.25rem .75rem;margin:0 0 1rem;color:var(--text-2);font-size:.875rem}.lib-fig-switch .btn{min-height:44px}
.lib-figs{margin:.75rem 0 0;padding:.75rem;border:1px solid var(--border);border-radius:var(--r-lg);background:var(--surface-2)}.lib-figs[hidden]{display:none}.lib-figs>p{margin:0;color:var(--text-2);font-size:.875rem}
.lib-fig.is-small{display:grid;grid-template-columns:7.5rem minmax(0,1fr);gap:.75rem;align-items:start;margin:.75rem 0 0;font-size:.875rem}.lib-fig.is-small .lib-fig-open{padding:.375rem;border-radius:var(--r-md)}.lib-fig.is-small img{max-height:7rem;object-fit:contain}.lib-fig.is-small .lib-fig-tip{margin:.25rem 0 0}.lib-fig.is-small .lib-fig-tip .fe{margin:0}
.lib-fig.is-small figcaption{margin:0}.lib-fig small{display:block;margin-top:.25rem;color:var(--text-2);font-size:.8125rem}.lib-fig small.is-ok{color:var(--ok-text)}
@media (max-width:480px){.lib-fig:not(.is-small) .lib-fig-open{padding:.5rem .375rem}}
@media (min-width:992px){.lib-figs-by.has-figs{display:grid;grid-template-columns:minmax(0,1fr) 19rem;gap:1rem;align-items:start}.lib-figs-by.has-figs .lib-figs{margin:0}.lib-figs-by.has-figs textarea{min-height:22rem}}
.fig-view{position:fixed;inset:0;width:100%;max-width:none;height:100%;max-height:none;margin:0;padding:0;border:0;background:#fff;color:#16181e}.fig-view[open]{display:flex;flex-direction:column}
.fig-view header{flex:none;display:flex;align-items:center;gap:.75rem;padding:.5rem .5rem .5rem 1rem;border-bottom:1px solid #d9dce3}.fig-view h2{flex:1 1 0;min-width:0;margin:0;color:inherit;font-size:1rem;line-height:1.35;font-weight:500;overflow-wrap:anywhere}
.fig-view button{min-height:44px;padding:.375rem .875rem;border:1px solid #868d9b;border-radius:var(--r-md);background:#fff;color:#16181e;font:inherit;cursor:pointer}.fig-view button:hover{background:#f1f3f6}.fig-view button:focus-visible{outline:2px solid #1d4ed8;outline-offset:2px}
.fig-view .fig-area{flex:1 1 0;min-height:0;overflow:auto;padding:.75rem;display:flex}.fig-view img{display:block;width:100%;height:100%;margin:auto;object-fit:contain;cursor:zoom-in}
.fig-view.is-big img{flex:none;width:220%;height:auto;margin:0;cursor:zoom-out}
.fig-view footer{flex:none;display:flex;flex-wrap:wrap;justify-content:center;gap:.5rem;padding:.625rem .5rem calc(.625rem + env(safe-area-inset-bottom));border-top:1px solid #d9dce3}
.fig-sheet{display:none}
@media print{
  .lib-board:has(.lib-fig){break-inside:auto}
  .lib-fig{break-inside:avoid;page-break-inside:avoid;margin:.5rem 0 .875rem}.lib-fig-open{padding:0;border:0}.lib-fig-tip,.fig-view{display:none!important}.lib-fig figcaption{color:#000}
  html.fig-one body>*:not(.fig-sheet){display:none!important}html.fig-one body{padding:0!important;margin:0!important}
  html.fig-one .fig-sheet{display:block;color:#000;text-align:center}.fig-sheet img{display:block;width:100%;height:calc(100vh - 2.25cm);object-fit:contain}.fig-sheet p{margin:.375cm 0 0;font-size:15pt;line-height:1.25}
}
</style>
<script>
(function () {
  if (window.rindaFigure) return;
  window.rindaFigure = true;
  var root = document.documentElement, view, now, sheet, paper, step = false;   /* step: the open figure is a step in the history */
  function make() {
    view = document.createElement('dialog');
    view.className = 'fig-view';
    view.setAttribute('aria-labelledby', 'figViewT');
    view.innerHTML = '<header><h2 id="figViewT"></h2><button type="button" data-do="close">Close</button></header><div class="fig-area"><img alt=""></div><footer><button type="button" data-do="big" aria-pressed="false">Zoom in</button><button type="button" data-do="print">Print on a full page</button><button type="button" data-do="save">Save as a picture</button></footer>';
    document.body.appendChild(view);
    view.addEventListener('click', function (e) {
      var b = e.target.closest('[data-do]'), what = b ? b.getAttribute('data-do') : e.target.tagName === 'IMG' ? 'big' : '';
      if (what === 'close') shut(); else if (what === 'big') big(!view.classList.contains('is-big')); else if (what === 'print') print(); else if (what === 'save') save();
    });
    view.addEventListener('cancel', function (e) { e.stopPropagation(); });
    view.addEventListener('close', function () { if (history.state && history.state.libFig) history.back(); });
  }
  function shut() { if (view.close) view.close(); else { view.removeAttribute('open'); if (history.state && history.state.libFig) history.back(); } }
  function big(on) {
    var b = view.querySelector('[data-do=big]'), a = view.querySelector('.fig-area');
    view.classList.toggle('is-big', on);
    b.textContent = on ? 'Zoom out' : 'Zoom in'; b.setAttribute('aria-pressed', on ? 'true' : 'false');
    if (on) { a.scrollLeft = (a.scrollWidth - a.clientWidth) / 2; a.scrollTop = 0; }
  }
  function show(fig) {
    var i = fig.querySelector('img');
    if (!view) make();
    if (view.open) return;
    now = { src: i.src, w: +i.getAttribute('width'), h: +i.getAttribute('height'), alt: i.alt, n: fig.dataset.n, title: fig.querySelector('figcaption span').textContent };
    var big1 = view.querySelector('img');
    big1.src = now.src; big1.alt = now.alt;
    view.querySelector('h2').textContent = 'Figure ' + now.n + '. ' + now.title;
    big(false);
    if (view.showModal) view.showModal(); else view.setAttribute('open', '');
    step = true;
    history.pushState({ libFig: 1 }, '');   /* Back closes the figure, not the page */
  }
  function clear() {
    root.classList.remove('fig-one');
    if (sheet) { sheet.remove(); paper.remove(); sheet = paper = null; }
  }
  function print() {
    clear();
    sheet = document.createElement('div'); sheet.className = 'fig-sheet';
    var i = document.createElement('img'), p = document.createElement('p');
    i.alt = now.alt; p.textContent = 'Figure ' + now.n + '. ' + now.title;
    sheet.appendChild(i); sheet.appendChild(p); document.body.appendChild(sheet);
    paper = document.createElement('style'); paper.textContent = '@page{size:A4 ' + (now.w > now.h * 1.1 ? 'landscape' : 'portrait') + ';margin:12mm}'; document.head.appendChild(paper);
    root.classList.add('fig-one');
    i.onload = i.onerror = function () { window.print(); };
    i.src = now.src;
  }
  function give(url, kind) {
    var a = document.createElement('a');
    a.href = url; a.download = (now.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 60) || 'figure') + '-figure-' + now.n + '.' + kind;
    document.body.appendChild(a); a.click(); a.remove();
  }
  function save() {   /* a PNG on white: it goes into tests, materials and Word; where that fails, the drawing itself */
    var i = new Image();
    i.onerror = function () { give(now.src, 'svg'); };
    i.onload = function () {
      try {
        var k = 1600 / Math.max(now.w, now.h), c = document.createElement('canvas'), x = c.getContext('2d'), pad = 40;
        c.width = Math.round(now.w * k) + 2 * pad; c.height = Math.round(now.h * k) + 2 * pad;
        x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height);
        x.drawImage(i, pad, pad, c.width - 2 * pad, c.height - 2 * pad);
        c.toBlob(function (b) {
          if (!b) return give(now.src, 'svg');
          var u = URL.createObjectURL(b);
          give(u, 'png');
          setTimeout(function () { URL.revokeObjectURL(u); }, 60000);
        }, 'image/png');
      } catch (e) { give(now.src, 'svg'); }
    };
    i.src = now.src;
  }
  window.addEventListener('afterprint', clear);
  window.addEventListener('pointerdown', clear, true);   /* where the browser does not say that printing is over */
  window.addEventListener('popstate', function () {
    if (!step) return;
    step = false;
    if (view.open) { if (view.close) view.close(); else view.removeAttribute('open'); }
    var f = document.getElementById('lnForm'), e = f && f.elements;   /* the form may have saved itself meanwhile: keep its address */
    if (e && +e.ver.value) history.replaceState(history.state, '', location.pathname + (e.id.value ? '?edit=' + e.id.value : '?new=1') + '&draft=' + e.draft_key.value);
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.lib-fig-open');
    if (b) show(b.closest('.lib-fig'));
  });
})();
</script>
HTML;
    }
}
