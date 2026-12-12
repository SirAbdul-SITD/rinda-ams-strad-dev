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
        return trim(($names[$term] ?? "Term $term") . ' ' . $session);
    }

    function dash_css(): string
    {
        return <<<'CSS'
<style>
  .kpi .h4 { font-weight: 600; }
  .kpi .kpi-value { overflow-wrap: anywhere; line-height: 1.2; }
  .kpi .kpi-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex: 0 0 44px; }
  .kpi .kpi-icon .fe { font-size: 20px; }
  .bg-soft-primary { background: rgba(27, 104, 255, .12); color: #1b68ff; }
  .bg-soft-success { background: rgba(58, 210, 159, .15); color: #23a479; }
  .bg-soft-warning { background: rgba(238, 196, 47, .18); color: #b28704; }
  .bg-soft-danger  { background: rgba(220, 53, 69, .12); color: #dc3545; }
  .bg-soft-info    { background: rgba(23, 162, 184, .12); color: #17a2b8; }
  .bg-soft-secondary { background: rgba(108, 117, 125, .12); color: #6c757d; }
  .attention-item { border-left: 3px solid transparent; }
  .attention-item.danger { border-left-color: #dc3545; }
  .attention-item.warning { border-left-color: #eec42f; }
  .attention-item.info { border-left-color: #1b68ff; }
  .quick a { display: block; text-align: center; padding: 14px 6px; border-radius: 8px; color: inherit; }
  .quick a:hover { background: rgba(27, 104, 255, .07); text-decoration: none; }
  .quick .fe { font-size: 22px; display: block; margin-bottom: 6px; }
  .chart-box { position: relative; height: 260px; }
  .progress-thin { height: 6px; }
  .dash-date { width: 44px; }
</style>
CSS;
    }

    function dash_header(string $title, string $subtitle, string $right = ''): string
    {
        return '<div class="row align-items-center mb-3"><div class="col-12 col-md mb-2 mb-md-0">'
            . '<h2 class="h4 page-title mb-1">' . dash_h($title) . '</h2>'
            . '<p class="text-muted mb-0">' . dash_h($subtitle) . '</p></div>'
            . ($right !== '' ? '<div class="col-12 col-md-auto">' . $right . '</div>' : '')
            . '</div>';
    }

    /** One stat card. $bar is an optional 0-100 progress value. */
    function dash_kpi(string $label, string $value, string $sub, string $icon, string $tone, string $href = '', ?float $bar = null): string
    {
        $tag = $href !== '' ? 'a href="' . dash_h($href) . '"' : 'div';
        $end = $href !== '' ? 'a' : 'div';
        $html = '<div class="col-sm-6 col-xl-3 mb-4"><' . $tag . ' class="card shadow-sm kpi h-100 text-reset text-decoration-none">'
            . '<div class="card-body d-flex align-items-center">'
            . '<div class="kpi-icon bg-soft-' . dash_h($tone) . ' mr-3"><span class="fe fe-' . dash_h($icon) . '"></span></div>'
            . '<div class="flex-fill" style="min-width:0">'
            . '<div class="small text-muted">' . dash_h($label) . '</div>'
            . '<div class="h4 mb-0 kpi-value" title="' . dash_h($value) . '">' . dash_h($value) . '</div>'
            . '<div class="small text-muted" title="' . dash_h($sub) . '">' . dash_h($sub) . '</div>'
            . '</div></div>';
        if ($bar !== null) {
            $tone2 = $bar >= 75 ? 'success' : ($bar >= 40 ? 'warning' : 'danger');
            $html .= '<div class="progress progress-thin mx-3 mb-3"><div class="progress-bar bg-' . $tone2 . '" style="width:'
                . max(0, min(100, $bar)) . '%"></div></div>';
        }
        return $html . '</' . $end . '></div>';
    }

    /** Opens a card with a header; close with dash_card_close(). */
    function dash_card_open(string $title, string $col = 'col-lg-6', string $linkHref = '', string $linkText = '', string $note = ''): string
    {
        return '<div class="' . dash_h($col) . ' mb-4"><div class="card shadow-sm h-100">'
            . '<div class="card-header d-flex align-items-center"><strong class="card-title mb-0">' . dash_h($title) . '</strong>'
            . ($note !== '' ? '<span class="small text-muted ml-2">' . dash_h($note) . '</span>' : '')
            . ($linkHref !== '' ? '<a class="small ml-auto" href="' . dash_h($linkHref) . '">' . dash_h($linkText) . '</a>' : '')
            . '</div>';
    }

    function dash_card_close(): string
    {
        return '</div></div>';
    }

    function dash_empty(string $text): string
    {
        return '<div class="list-group-item text-muted text-center py-3">' . dash_h($text) . '</div>';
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
        return '<div class="text-center mr-3 dash-date"><div class="small text-muted text-uppercase">' . date('M', $t)
            . '</div><div class="h5 mb-0">' . date('j', $t) . '</div></div>';
    }

    /** Quick action tiles: [[href, icon, label, text-colour class], ...] */
    function dash_quick(array $actions, string $col = 'col-lg-7'): string
    {
        $html = dash_card_open('Quick actions', $col) . '<div class="card-body quick"><div class="row no-gutters">';
        foreach ($actions as [$href, $icon, $label, $tone]) {
            $html .= '<div class="col-6 col-sm-3"><a href="' . dash_h($href) . '"><span class="fe fe-' . dash_h($icon) . ' '
                . dash_h($tone) . '"></span><small>' . dash_h($label) . '</small></a></div>';
        }
        return $html . '</div></div>' . dash_card_close();
    }

    /**
     * "Needs attention" card. Items: ['level','icon','text','href'] with href
     * relative to the current page.
     */
    function dash_attention(array $items, string $col = 'col-lg-5'): string
    {
        $html = dash_card_open('Needs attention', $col) . '<div class="list-group list-group-flush">';
        if (!$items) {
            $html .= '<div class="list-group-item text-center text-muted py-4"><span class="fe fe-check-circle fe-24 text-success d-block mb-2"></span>'
                . 'Nothing needs your attention here right now.</div>';
        }
        $order = ['danger' => 0, 'warning' => 1, 'info' => 2];
        usort($items, fn($a, $b) => ($order[$a['level']] ?? 3) <=> ($order[$b['level']] ?? 3));
        foreach ($items as $a) {
            $tone = $a['level'] === 'info' ? 'primary' : $a['level'];
            $html .= '<a href="' . dash_h($a['href']) . '" class="list-group-item list-group-item-action attention-item ' . dash_h($a['level'])
                . ' d-flex align-items-center"><span class="fe fe-' . dash_h($a['icon']) . ' mr-3 text-' . dash_h($tone) . '"></span>'
                . '<span class="mr-auto">' . dash_h($a['text']) . '</span><span class="fe fe-chevron-right text-muted"></span></a>';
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
      var catAxis = [{stacked: stacked, gridLines: {display: false}}];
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
        data: {labels: labels, datasets: [{data: values, backgroundColor: colours, borderWidth: 1}]},
        options: {maintainAspectRatio: false, cutoutPercentage: 62, legend: {position: 'bottom'}}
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
