<?php
/**
 * Small building blocks shared by the module dashboards (Academics,
 * Assessments, HR, LMS, Shop, Messages): safe queries, stat cards, list
 * cards, quick actions and the "needs attention" list. Every query fails
 * quietly so one missing table never blanks a whole dashboard.
 */

if (!function_exists('dash_rows')) {
    function dash_h($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    function dash_rows(PDO $pdo, string $sql, array $args = []): array
    {
        try {
            $st = $pdo->prepare($sql);
            $st->execute($args);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('Dashboard query: ' . $e->getMessage());
            return [];
        }
    }

    /** First column of the first row, or null when the query fails or finds nothing. */
    function dash_val(PDO $pdo, string $sql, array $args = [])
    {
        $r = dash_rows($pdo, $sql, $args);
        return $r ? reset($r[0]) : null;
    }

    function dash_int(PDO $pdo, string $sql, array $args = []): int
    {
        return (int) (dash_val($pdo, $sql, $args) ?? 0);
    }

    function dash_plural(int $n, string $one, ?string $many = null): string
    {
        return number_format($n) . ' ' . ($n === 1 ? $one : ($many ?? $one . 's'));
    }

    function dash_term_label(int $term, string $session = ''): string
    {
        $names = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
        return trim(($names[$term] ?? ($term > 0 ? "Term $term" : 'No term chosen yet')) . ' ' . $session);
    }

    /** The styles now live in ui/rinda.css; kept so that older pages can still call it. */
    function dash_css(): string
    {
        return '';
    }

    function dash_header(string $title, string $subtitle, string $right = ''): string
    {
        return '<div class="phead"><div><h1 class="page-title">' . dash_h($title) . '</h1>'
            . ($subtitle !== '' ? '<p>' . dash_h($subtitle) . '</p>' : '') . '</div>'
            . ($right !== '' ? '<div class="phead-actions">' . $right . '</div>' : '') . '</div>';
    }

    /** One figure. Put them inside <div class="stats is-4">. $bar is an optional 0-100 progress value. */
    function dash_kpi(string $label, string $value, string $sub, string $icon, string $tone, string $href = '', ?float $bar = null): string
    {
        $tag = $href !== '' ? 'a' : 'div';
        // Long amounts are written smaller, so that they stay on one line on a phone
        $chars = mb_strlen($value);
        $size = $chars > 14 ? ' is-longest' : ($chars > 11 ? ' is-longer' : ($chars > 9 ? ' is-long' : ''));
        $html = '<' . $tag . ' class="stat"' . ($href !== '' ? ' href="' . dash_h($href) . '"' : '') . '>'
            . '<span class="stat-label"><i class="fe fe-' . dash_h($icon) . ' text-' . dash_h($tone) . '" aria-hidden="true"></i>' . dash_h($label) . '</span>'
            . '<span class="stat-value' . $size . '">' . dash_h($value) . '</span>';
        if ($bar !== null) {
            $html .= '<span class="meter"><span style="width:' . max(0, min(100, $bar)) . '%"></span></span>';
        }
        return $html . '<span class="stat-meta">' . dash_h($sub) . '</span></' . $tag . '>';
    }

    /** Opens a card with a header; close with dash_card_close(). */
    function dash_card_open(string $title, string $col = 'col-lg-6', string $linkHref = '', string $linkText = '', string $note = ''): string
    {
        return '<div class="' . dash_h($col) . ' mb-4"><section class="block h-100"><header class="block-head"><h2>' . dash_h($title)
            . ($note !== '' ? ' <small class="text-muted">' . dash_h($note) . '</small>' : '') . '</h2>'
            . ($linkHref !== '' ? '<a href="' . dash_h($linkHref) . '">' . dash_h($linkText) . '</a>' : '')
            . '</header>';
    }

    function dash_card_close(): string
    {
        return '</section></div>';
    }

    function dash_empty(string $text): string
    {
        return '<div class="list-group-item text-muted text-center py-4">' . dash_h($text) . '</div>';
    }

    /**
     * A list row: main text, optional small line under it, optional right-hand text.
     * $right is trusted HTML (callers escape it).
     */
    function dash_row(string $main, string $sub = '', string $right = '', string $href = '', string $leftHtml = ''): string
    {
        $tag = $href !== '' ? 'a href="' . dash_h($href) . '" class="list-group-item list-group-item-action d-flex align-items-center"'
            : 'div class="list-group-item d-flex align-items-center"';
        return '<' . $tag . '>' . $leftHtml
            . '<div class="mr-auto" style="min-width:0"><div class="text-truncate">' . dash_h($main) . '</div>'
            . ($sub !== '' ? '<small class="text-muted text-truncate d-block">' . dash_h($sub) . '</small>' : '')
            . '</div>' . ($right !== '' ? '<div class="ml-2 text-nowrap">' . $right . '</div>' : '')
            . '</' . ($href !== '' ? 'a' : 'div') . '>';
    }

    /** Calendar-style date badge for list rows. */
    function dash_date_badge(string $date): string
    {
        $t = strtotime($date) ?: time();
        return '<span class="datebox"><small>' . date('M', $t) . '</small><b>' . date('j', $t) . '</b></span>';
    }

    /** Quick action tiles: [[href, icon, label], ...]. An empty href shows the tile greyed out, with the fourth value as the reason. */
    function dash_quick(array $actions, string $col = 'col-lg-7'): string
    {
        $html = dash_card_open('Quick actions', $col) . '<div class="block-body"><div class="quick mb-0">';
        foreach ($actions as $action) {
            [$href, $icon, $label] = $action;
            if ($href === '') { // not allowed for this account: shown, but not a link; the fourth value says why
                $html .= '<span class="is-off" title="' . dash_h($action[3] ?? '') . '" aria-disabled="true"><span class="row-ico"><i class="fe fe-lock" aria-hidden="true"></i></span>' . dash_h($label) . '</span>';
                continue;
            }
            $html .= '<a href="' . dash_h($href) . '"><span class="row-ico"><i class="fe fe-' . dash_h($icon) . '" aria-hidden="true"></i></span>' . dash_h($label) . '</a>';
        }
        return $html . '</div></div>' . dash_card_close();
    }

    /**
     * "Needs attention" card. Items: ['level','icon','text','href'] with href
     * relative to the current page.
     */
    function dash_attention(array $items, string $col = 'col-lg-5'): string
    {
        $html = dash_card_open('Needs attention', $col) . '<div class="rows">';
        if (!$items) {
            $html .= '<div><span class="row-ico is-ok"><i class="fe fe-check" aria-hidden="true"></i></span><span class="row-main">Nothing needs your attention here right now.</span></div>';
        }
        $order = ['danger' => 0, 'warning' => 1, 'info' => 2];
        $tones = ['danger' => 'is-bad', 'warning' => 'is-warn', 'info' => 'is-accent'];
        usort($items, fn($a, $b) => ($order[$a['level']] ?? 3) <=> ($order[$b['level']] ?? 3));
        foreach ($items as $a) {
            $html .= '<a href="' . dash_h($a['href']) . '"><span class="row-ico ' . ($tones[$a['level']] ?? '') . '"><i class="fe fe-' . dash_h($a['icon']) . '" aria-hidden="true"></i></span>'
                . '<span class="row-main">' . dash_h($a['text']) . '</span><i class="fe fe-chevron-right text-muted" aria-hidden="true"></i></a>';
        }
        return $html . '</div>' . dash_card_close();
    }

    /**
     * Chart.js 2 (bundled) plus a tiny helper: DashChart.bar(id, labels,
     * datasets, opts) and DashChart.doughnut(id, labels, values, colours).
     */
    function dash_chart_js(string $prefix = '../'): string
    {
        return '<script src="' . dash_h($prefix) . 'js/Chart.min.js"></script>' . <<<'JS'
<script>
window.DashChart = (function () {
  var ok = typeof Chart !== 'undefined';
  if (ok) {
    // Same type and colours as the page (ui/theme.js), thin bars with rounded ends, quiet grid lines
    var g = Chart.defaults.global, r = Chart.elements.Rectangle.prototype;
    g.defaultFontFamily = 'Inter, sans-serif'; g.defaultFontColor = colors.bodyColor; g.defaultFontSize = 12;
    g.legend.labels.usePointStyle = true; g.legend.labels.boxWidth = 8; g.legend.labels.padding = 16;
    g.tooltips.backgroundColor = '#1b1d23'; g.tooltips.cornerRadius = 8; g.tooltips.xPadding = 12; g.tooltips.yPadding = 10;
    g.elements.arc.borderColor = colors.backgroundColor;
    Chart.scaleService.updateScaleDefaults('linear', {gridLines: {color: colors.borderColor, zeroLineColor: colors.borderColor, drawBorder: false, drawTicks: false}, ticks: {padding: 8, maxTicksLimit: 6}});
    r.draw = function () {
      var c = this._chart.ctx, v = this._view, flat = v.horizontal, x = flat ? Math.min(v.base, v.x) : v.x - v.width / 2, y = flat ? v.y - v.height / 2 : Math.min(v.base, v.y),
        w = flat ? Math.abs(v.x - v.base) : v.width, h = flat ? v.height : Math.abs(v.base - v.y), k = Math.min(4, w / 2, h / 2), stacked = false, d = this._chart.options.scales || {};
      (d.xAxes || []).concat(d.yAxes || []).forEach(function (a) { if (a.stacked) stacked = true; });
      if (w <= 0 || h <= 0) return;
      c.beginPath(); c.fillStyle = v.backgroundColor;
      if (stacked) { flat ? c.rect(x, y, Math.max(0, w - 2), h) : c.rect(x, y + 2, w, Math.max(0, h - 2)); }
      else if (flat) { c.moveTo(x, y); c.lineTo(x + w - k, y); c.quadraticCurveTo(x + w, y, x + w, y + k); c.lineTo(x + w, y + h - k); c.quadraticCurveTo(x + w, y + h, x + w - k, y + h); c.lineTo(x, y + h); }
      else if (v.y <= v.base) { c.moveTo(x, y + h); c.lineTo(x, y + k); c.quadraticCurveTo(x, y, x + k, y); c.lineTo(x + w - k, y); c.quadraticCurveTo(x + w, y, x + w, y + k); c.lineTo(x + w, y + h); }
      else c.rect(x, y, w, h);
      c.closePath(); c.fill();
    };
  }
  var naira = function (v) {
    var a = Math.abs(v);
    if (a >= 1e9) return '₦' + (v / 1e9).toFixed(1) + 'bn';
    if (a >= 1e6) return '₦' + (v / 1e6).toFixed(1) + 'm';
    if (a >= 1e3) return '₦' + Math.round(v / 1e3) + 'k';
    return '₦' + v;
  };
  return {
    naira: naira,
    bar: function (id, labels, datasets, opts) {
      var el = document.getElementById(id); if (!ok || !el) return;
      opts = opts || {};
      var money = !!opts.money, horizontal = !!opts.horizontal, stacked = !!opts.stacked;
      var ticks = {beginAtZero: true, precision: 0};
      if (money) ticks.callback = naira;
      var valueAxis = [{stacked: stacked, ticks: ticks}];
      var catAxis = [{stacked: stacked, gridLines: {display: false}, maxBarThickness: 22, barPercentage: .82, categoryPercentage: .62}];
      new Chart(el.getContext('2d'), {
        type: horizontal ? 'horizontalBar' : 'bar',
        data: {labels: labels, datasets: datasets},
        options: {
          maintainAspectRatio: false,
          legend: {display: datasets.length > 1, position: 'bottom'},
          scales: horizontal ? {xAxes: valueAxis, yAxes: catAxis} : {yAxes: valueAxis, xAxes: catAxis},
          tooltips: money ? {callbacks: {label: function (i, d) {
            return d.datasets[i.datasetIndex].label + ': ₦' + Number(horizontal ? i.xLabel : i.yLabel).toLocaleString();
          }}} : {}
        }
      });
    },
    line: function (id, labels, datasets) {
      var el = document.getElementById(id); if (!ok || !el) return;
      new Chart(el.getContext('2d'), {
        type: 'line', data: {labels: labels, datasets: datasets},
        options: {maintainAspectRatio: false, legend: {display: datasets.length > 1, position: 'bottom'},
          scales: {yAxes: [{ticks: {beginAtZero: true, precision: 0}}], xAxes: [{gridLines: {display: false}}]}}
      });
    },
    doughnut: function (id, labels, values, colours) {
      var el = document.getElementById(id); if (!ok || !el) return;
      new Chart(el.getContext('2d'), {
        type: 'doughnut',
        data: {labels: labels, datasets: [{data: values, backgroundColor: colours, borderWidth: 2}]},
        options: {maintainAspectRatio: false, cutoutPercentage: 70, legend: {position: 'bottom', labels: {
          // the number is written beside each name, so nobody has to judge the ring by colour alone
          generateLabels: function (chart) {
            return Chart.defaults.doughnut.legend.labels.generateLabels(chart).map(function (l, i) { l.text += '  ' + Number(values[i]).toLocaleString(); return l; });
          }
        }}}
      });
    }
  };
})();
</script>
JS;
    }

    function dash_json($v): string
    {
        return json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    }
}
