<?php
/**
 * What the "many classes at once" pages show alike: the frame of the page, the list of classes to tick, the
 * preview table and the forms. The logic is in bulk-setup.php. Loaded after the portal's settings.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/bulk-setup.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/form-tools.php';
require_once __DIR__ . '/../super-admin/includes/dash.php';

if (!function_exists('bulk_flash')) {
    /** The answer to a sent form, kept for the page that opens next. */
    function bulk_flash(?array $new = null): ?array
    {
        if ($new !== null) {
            $_SESSION['bulk_flash'] = $new;
            return null;
        }
        $f = $_SESSION['bulk_flash'] ?? null;
        unset($_SESSION['bulk_flash']);
        return is_array($f) ? $f : null;
    }

    function bulk_go(string $to): void
    {
        header('Location: ' . $to);
        exit;
    }

    /** Is this POST from this page? Else what to say. */
    function bulk_post_problem(): string
    {
        require_once dirname((string) $_SERVER['SCRIPT_FILENAME'], 2) . '/csrf-check.php';
        if (csrf_post_too_large() !== '') {
            return 'That is too much for one go. Please choose fewer classes.';
        }
        return csrf_ok() ? '' : 'Your session expired. Please try again.';
    }

    function bulk_alert(?array $f): string
    {
        return $f ? '<div class="alert alert-' . dash_h($f['type']) . '" role="' . ($f['type'] === 'success' ? 'status' : 'alert') . '">' . dash_h($f['message']) . (isset($f['more']) ? ' ' . $f['more'] : '') . '</div>' : '';
    }

    /** Hidden fields of every form here. $key only on a preview: that preview is saved once. */
    function bulk_fields(array $data, string $key = ''): string
    {
        return '<input type="hidden" name="csrf_token" value="' . dash_h($_SESSION['csrf_token'] ?? '') . '">'
            . '<input type="hidden" name="data" value="' . dash_h(json_encode($data, JSON_UNESCAPED_UNICODE)) . '">'
            . ($key !== '' ? '<input type="hidden" name="key" value="' . dash_h($key) . '">' : '');
    }

    /** A thing to tick, as a rounded box. $attr: more attributes, written by us. */
    function bulk_tick(string $value, string $label, bool $on = false, string $attr = '', string $small = ''): string
    {
        return '<label class="bk-tick"><input type="checkbox" value="' . dash_h($value) . '"' . ($on ? ' checked' : '') . ' ' . $attr . '><span>' . dash_h($label)
            . ($small !== '' ? ' <small>' . dash_h($small) . '</small>' : '') . '</span></label>';
    }

    /**
     * The classes, section by section, with "All Primary". $ticked: ids. $notes: [id => [small text, may be ticked?]].
     */
    function bulk_class_picker(array $classes, array $ticked, array $notes = []): string
    {
        $by = [];
        foreach ($classes as $id => $c) {
            $by[$c['section']][$id] = $c;
        }
        $html = '<div class="bk-classes" data-classes>';
        if (count($by) > 1) {
            $html .= '<div class="bk-all">' . bulk_tick('', 'All classes', false, 'data-all') . '</div>';
        }
        foreach ($by as $section => $list) {
            $html .= '<div class="bk-section"><div class="bk-section-head">' . (count($list) > 1 ? bulk_tick('', 'All ' . $section, false, 'data-section') : '<strong>' . dash_h($section) . '</strong>') . '</div><div class="bk-ticks">';
            foreach ($list as $id => $c) {
                [$note, $can] = ($notes[$id] ?? []) + ['', true];
                $html .= bulk_tick((string) $id, $c['class'], $can && in_array($id, $ticked, true), 'data-class' . ($can ? '' : ' disabled'), $note);
            }
            $html .= '</div></div>';
        }
        return $html . '</div>';
    }

    /** <option>s of classes, in groups by section. $only: ids that may be chosen, null = all. */
    function bulk_class_options(array $classes, int $selected = 0, ?array $only = null): string
    {
        $html = '';
        $section = null;
        foreach ($classes as $id => $c) {
            if ($only !== null && !in_array($id, $only, true)) {
                continue;
            }
            if ($c['section'] !== $section) {
                $html .= ($section !== null ? '</optgroup>' : '') . '<optgroup label="' . dash_h($c['section']) . '">';
                $section = $c['section'];
            }
            $html .= '<option value="' . $id . '"' . ($id === $selected ? ' selected' : '') . '>' . dash_h($c['class']) . '</option>';
        }
        return $html . ($section !== null ? '</optgroup>' : '');
    }

    /** Two ways to do the same thing, as tabs: [[href, words, open?], ...]. */
    function bulk_tabs(array $tabs): string
    {
        $html = '<nav class="chips bk-tabs">';
        foreach ($tabs as [$href, $words, $on]) {
            $html .= '<a class="chip" href="' . dash_h($href) . '"' . ($on ? ' aria-current="page"' : '') . '>' . dash_h($words) . '</a>';
        }
        return $html . '</nav>';
    }

    /**
     * The preview: classes down, subjects or fees across; on a phone a card for each class.
     * $heads: [n => name]. $cells: [class id => [n => ['kind' => new|back|teach|have|none|bad, 'word', 'small', 'off']]].
     * A cell that would be saved can be taken off with its tick.
     */
    function bulk_grid(array $classes, array $heads, array $cells, string $first = 'Class'): string
    {
        $html = '<div class="table-sticky bk-grid"><table class="table no-stack"><thead><tr><th scope="col">' . dash_h($first) . '</th>';
        foreach ($heads as $name) {
            $html .= '<th scope="col"><span>' . dash_h($name) . '</span></th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($cells as $c => $line) {
            $name = $classes[$c]['class'] ?? 'Class';
            $there = [];
            $html .= '<tr><th scope="row">' . dash_h($name) . '</th>';
            foreach ($heads as $n => $head) {
                $x = $line[$n];
                $can = in_array($x['kind'], ['new', 'back', 'teach'], true);
                $words = '<b>' . dash_h($head) . '</b><i>' . dash_h($x['word']) . '</i>' . (($x['small'] ?? '') !== '' ? '<small>' . dash_h($x['small']) . '</small>' : '');
                if (!$can && $x['kind'] === 'have') {
                    $there[] = $head . (isset($x['short']) ? ' ' . $x['short'] : '');
                }
                $html .= '<td class="is-' . $x['kind'] . '">' . ($can
                    ? '<label class="bk-cell"><input type="checkbox" data-cell="' . $c . '-' . $n . '"' . (empty($x['off']) ? ' checked' : '') . ' aria-label="' . dash_h($head . ', ' . $name . ': ' . $x['word']) . '"><span>' . $words . '</span></label>'
                    : '<span class="bk-cell">' . $words . '</span>') . '</td>';
            }
            // on a phone what is there already is one quiet line
            $html .= $there ? '<td class="bk-there">There already: ' . dash_h(implode(', ', $there)) . '</td>' : '';
            $html .= '</tr>';
        }
        return $html . '</tbody></table></div>';
    }

    /** What the marks in the grid mean: only those that are in it. */
    function bulk_legend(array $lines): string
    {
        $html = '';
        foreach ($lines as [$kind, $text]) {
            $html .= '<li><span class="bk-key is-' . $kind . '"></span>' . dash_h($text) . '</li>';
        }
        return $html !== '' ? '<ul class="bk-legend">' . $html . '</ul>' : '';
    }

    function bulk_css(): string
    {
        return <<<'CSS'
<style>
.bk-tabs{margin-bottom:1.5rem}
.bk-tick{position:relative;display:inline-flex;margin:0;font-weight:400;cursor:pointer;max-width:100%}
.bk-tick input{position:absolute;z-index:1;opacity:0;width:100%;height:100%;margin:0;cursor:pointer}
.bk-tick span{display:inline-flex;flex-wrap:wrap;align-items:center;column-gap:.5rem;min-height:36px;padding:.25rem .75rem .25rem .5rem;border:1px solid var(--border-2);border-radius:var(--r-md);background:var(--surface);color:var(--text);overflow-wrap:anywhere}
.bk-tick span::before{content:"";flex:none;width:18px;height:18px;border:1.5px solid var(--control);border-radius:5px;background:var(--surface) center/14px no-repeat}
.bk-tick small{color:var(--text-2)}
.bk-tick:hover span{background:var(--surface-2)}
.bk-tick input:checked+span{border-color:var(--accent-line);background:var(--accent-subtle)}
.bk-tick input:checked+span::before,.bk-cell input:checked+span::before{border-color:var(--accent);background-color:var(--accent);background-image:url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='none' stroke='%23fff' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3e%3cpath d='m3 8.5 3.2 3.2L13 5'/%3e%3c/svg%3e")}
.bk-tick input:indeterminate+span::before{border-color:var(--accent);background:linear-gradient(var(--accent),var(--accent)) center/10px 2px no-repeat}
.bk-tick input:focus-visible+span,.bk-cell input:focus-visible+span{outline:2px solid var(--accent);outline-offset:2px}
.bk-tick input:disabled{cursor:default}.bk-tick input:disabled+span{background:var(--surface-2);color:var(--text-2);border-style:dashed}.bk-tick input:disabled+span::before{display:none}
.bk-ticks{display:flex;flex-wrap:wrap;gap:.5rem}
.bk-all{padding-bottom:.75rem}
.bk-section{padding:.75rem 0;border-top:1px solid var(--border)}.bk-section:first-child{border-top:0;padding-top:0}.bk-section:last-child{padding-bottom:0}
.bk-section-head{margin-bottom:.5rem}
.bk-section-head .bk-tick input+span,.bk-all .bk-tick input+span{border-color:transparent;background:none;padding-left:0;font-weight:600}
.bk-names{min-height:11rem}
.bk-count .bk-tick span{flex-wrap:nowrap}
.bk-count{margin-right:auto;align-self:center;color:var(--text-2)}
.block .form-actions.is-sticky{padding-bottom:0;margin-bottom:0}
.bk-actions{position:sticky;bottom:0;z-index:6;display:flex;flex-wrap:wrap;align-items:center;justify-content:flex-end;gap:.5rem;margin:0 0 1.5rem;padding:.75rem 1.5rem;border:1px solid var(--border);border-radius:var(--r-lg);background:var(--surface);box-shadow:var(--shadow-2)}
.bk-say{flex:1 0 100%;font-weight:500}
.table-sticky.bk-grid{max-height:64vh}
.table-sticky.bk-grid .table thead th{max-width:9rem;white-space:normal;vertical-align:bottom;text-align:left}
.table-sticky.bk-grid .table tbody th{font-weight:500;text-align:left}
.table-sticky.bk-grid .table td{padding:.25rem .5rem;white-space:normal;min-width:6.5rem;max-width:18rem}
.bk-cell{display:block;margin:0;position:relative;font-weight:400}
label.bk-cell{cursor:pointer}
.bk-cell input{position:absolute;z-index:1;opacity:0;width:100%;height:100%;margin:0;cursor:pointer}
.bk-cell b{display:none;font-weight:500}.bk-cell i{font-style:normal}.bk-cell small{display:block;color:var(--text-2);font-size:.8125rem;line-height:1.3}
label.bk-cell>span{display:block;position:relative;min-height:36px;padding:.375rem .5rem .375rem 2rem;border-radius:var(--r-md);background:var(--accent-subtle)}
label.bk-cell>span::before{content:"";position:absolute;left:.5rem;top:.5rem;width:16px;height:16px;border:1.5px solid var(--control);border-radius:5px;background:var(--surface) center/12px no-repeat}
.is-back label.bk-cell>span{background:var(--warn-bg)}
.is-teach label.bk-cell>span{background:var(--info-bg)}
.bk-cell input:not(:checked)+span{background:var(--surface-2);color:var(--text-2)}.bk-cell input:not(:checked)+span i{text-decoration:line-through}
.is-have,.is-none{color:var(--text-2)}.is-bad{color:var(--bad-text)}
span.bk-cell{padding:.375rem .5rem}
.bk-there{display:none}
.bk-legend{display:flex;flex-wrap:wrap;gap:.25rem 1.25rem;margin:0 0 1rem;padding:0;list-style:none;color:var(--text-2)}
.bk-legend li{display:flex;align-items:center;gap:.5rem}
.bk-key{flex:none;width:16px;height:16px;border-radius:5px;border:1px solid var(--border-2);background:var(--surface)}
.bk-key.is-new{background:var(--accent-subtle-2);border-color:var(--accent-line)}.bk-key.is-back{background:var(--warn-bg);border-color:var(--warn-line)}.bk-key.is-teach{background:var(--info-bg);border-color:var(--info-line)}.bk-key.is-bad{background:var(--bad-bg);border-color:var(--bad-line)}
.bk-money{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem}
.bk-money label{margin-bottom:.25rem;font-weight:400;color:var(--text-2)}
.bk-line{padding:.75rem 0;border-top:1px solid var(--border)}.bk-line>strong{display:block;margin-bottom:.25rem;font-weight:600}
.bk-line[hidden]{display:none}
.bk-swap{color:var(--warn-text)}.bk-off{color:var(--bad-text)}
.bk-pick{flex:0 1 17rem;width:17rem;max-width:100%;min-width:0}.bk-pick select{width:100%}
.bk-changed{box-shadow:inset 3px 0 0 var(--accent)}
@media screen and (max-width:767.98px){
  .bk-tick span{min-height:44px}
  .bk-classes .bk-ticks{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,8.5rem),1fr))}.bk-classes .bk-ticks .bk-tick span{width:100%}.bk-classes .bk-tick small{flex:0 0 100%;padding-left:26px;line-height:1.3}.bk-classes .bk-tick input:disabled+span small{padding-left:0}
  .chips.bk-tabs .chip{min-height:44px}
  .bk-actions{bottom:calc(var(--tabbar-h) + var(--safe-b) + .5rem);padding:.75rem 1rem}
  .bk-actions .btn{flex:1 1 8rem;min-height:44px}.bk-count{flex:1 0 100%;margin:0}
  .bk-money{grid-template-columns:repeat(2,minmax(0,1fr))}
  .bk-pick{flex:1 1 100%;width:100%}
  .table-sticky.bk-grid{max-height:none;overflow:visible;border:0;border-radius:0}
  .table-sticky.bk-grid .table,.table-sticky.bk-grid tbody,.table-sticky.bk-grid tr{display:block;width:auto}
  .table-sticky.bk-grid thead{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
  .table-sticky.bk-grid tr{display:flex!important;flex-wrap:wrap;gap:.5rem;padding:.75rem 0;border-top:1px solid var(--border)}
  .table-sticky.bk-grid .table tbody th{flex:0 0 100%;max-width:none;position:static;padding:0;border:0;box-shadow:none;background:none;font-weight:600}
  .table-sticky.bk-grid tr:first-child{border-top:0;padding-top:0}
  .table-sticky.bk-grid .table tbody td{display:block;position:static;min-width:0;max-width:100%;padding:0;border:0;box-shadow:none;background:none}
  .table-sticky.bk-grid .table tbody td.is-have{display:none}
  .table-sticky.bk-grid .table tbody td.bk-there{display:block;flex:0 0 100%;color:var(--text-2);font-size:.875rem}
  .bk-cell b{display:block}label.bk-cell>span{min-height:44px}
  .is-new .bk-cell b+i{color:var(--text-2);font-size:.875rem}
  span.bk-cell{padding:.375rem .75rem;border:1px dashed var(--border-2);border-radius:var(--r-md)}
}
</style>
CSS;
    }

    /** The script of these pages. A form with data-bulk gets its hidden "data" field filled from what is ticked and typed. */
    function bulk_js(): string
    {
        return <<<'JS'
<script>
(function () {
  "use strict";
  function all(s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); }
  function many(n, one, more) { return n.toLocaleString("en-NG") + " " + (n === 1 ? one : more || one + "s"); }

  /* ---------- the classes: "All Primary", "All classes" ---------- */
  function sums(box) {
    function sum(head, list) {
      list = list.filter(function (x) { return !x.disabled; });
      var on = list.filter(function (x) { return x.checked; }).length;
      head.checked = on > 0 && on === list.length; head.indeterminate = on > 0 && on < list.length; head.disabled = !list.length;
    }
    all(".bk-section", box).forEach(function (s) { var h = s.querySelector("[data-section]"); if (h) sum(h, all("[data-class]", s)); });
    var a = box.querySelector("[data-all]"); if (a) sum(a, all("[data-class]", box));
  }
  function classes() { return all("[data-class]:checked").map(function (x) { return +x.value; }); }
  all("[data-classes]").forEach(function (box) {
    box.addEventListener("change", function (e) {
      var t = e.target, set = t.matches("[data-all]") ? all("[data-class]", box) : t.matches("[data-section]") ? all("[data-class]", t.closest(".bk-section")) : [];
      set.forEach(function (x) { if (!x.disabled) x.checked = t.checked; });
      sums(box);
    });
    sums(box);
  });
  window.addEventListener("pageshow", function () { all("[data-classes]").forEach(sums); document.dispatchEvent(new Event("bulk")); });

  /* in the bar with the button: a message at the bottom of the screen would lie on that button */
  function say(text, bad) {
    var bar = document.querySelector(".bk-actions"), m = bar.querySelector(".bk-say");
    if (!m) { m = document.createElement("div"); m.className = "bk-say"; m.setAttribute("role", "alert"); bar.insertBefore(m, bar.firstChild); }
    m.textContent = text; m.classList.toggle("text-danger", !!bad); m.hidden = !text;
  }
  function quiet() { var m = document.querySelector(".bk-say"); if (m) m.hidden = true; }
  document.addEventListener("input", quiet); document.addEventListener("change", quiet);

  function form(f, read, show) {   /* read(): the data, or words that say what is missing */
    f.addEventListener("submit", function (e) {
      var v = read();
      if (typeof v === "string") { e.preventDefault(); say(v, true); return; }
      f.elements.data.value = JSON.stringify(v);
    });
    if (show) { document.addEventListener("change", show); document.addEventListener("input", show); document.addEventListener("bulk", show); show(); }
  }

  /* ---------- the preview: a cell can be taken off ---------- */
  all("form[data-preview]").forEach(function (f) {
    var data = JSON.parse(f.elements.data.value), btn = f.querySelector("[data-save]"), cells = all("[data-cell]");
    if (!btn || !cells.length) return;
    var w = (btn.getAttribute("data-save") || "").split("|"), was = btn.innerHTML;
    form(f, function () { data.skip = cells.filter(function (c) { return !c.checked; }).map(function (c) { return c.getAttribute("data-cell"); }); return data; }, function () {
      var n = cells.filter(function (c) { return c.checked; }).length, ask = f.querySelector("[data-ask]");
      btn.disabled = !n; if (w[0]) btn.textContent = n ? w[0] + " " + many(n, w[1], w[2]) : "Nothing ticked"; else btn.innerHTML = was;
      if (ask) ask.required = n > 0;
    });
  });
  window.Bulk = { all: all, many: many, classes: classes, form: form, say: say };
})();
</script>
JS;
    }
}
