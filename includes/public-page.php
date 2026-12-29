<?php
// The look of the public pages for families (application/) and of the first set-up page (signup/):
// the school's logo, name and colour (Settings > Look & colours) in the style of the sign-in pages.
//
// The first page and signup are drawn by render_login_page() with public_card_css() for their own card.
// The longer pages (form, status) use public_page_top() and public_page_bottom(), with application/css/public.css.
// Dark mode: the choice made in a portal on this phone or computer; without one, what the phone or computer uses.
// public_theme_script() puts it in html[data-theme], and every dark rule here and in login-page.php looks only at that.

require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/login-page.php';

if (!function_exists('public_palette')) {
    /** Three colours for the coloured part, from the school's colour. White text is readable on each. */
    function public_palette(string $portal = 'application'): array
    {
        [$L, $C, $H] = ui_color_to_oklch(ui_color_set(ui_look()['accent'] ?: ui_portal_seed($portal))['light']['accent']);
        $out = [];
        foreach ([0, 24, 48] as $turn) {
            for ($l = min($L + $turn / 1200, 0.6); ; $l -= 0.01) {
                $hex = ui_color_from_oklch($l, $C, fmod($H + $turn, 360));
                if ($l < 0.2 || ui_color_contrast($hex, '#ffffff') >= 4.6) {
                    break;
                }
            }
            $out[] = $hex;
        }
        return $out;
    }

    function public_theme_script(): string
    {
        return '<script>(function(d){var m="";try{m=localStorage.getItem("mode")}catch(e){}if(m!=="dark"&&m!=="light")m=window.matchMedia&&matchMedia("(prefers-color-scheme: dark)").matches?"dark":"light";d.setAttribute("data-theme",m)})(document.documentElement)</script>';
    }

    /** The colours as CSS values, light and dark. */
    function public_colors(string $portal = 'application'): string
    {
        $c = ui_color_set(ui_look()['accent'] ?: ui_portal_seed($portal));
        $vars = static function (array $a): string {
            $s = '';
            foreach ($a as $k => $v) {
                $s .= "--$k:$v;";
            }
            return $s;
        };
        return ':root{' . $vars($c['light']) . '}html[data-theme="dark"]{' . $vars($c['dark']) . '}';
    }

    /** For a card inside render_login_page(): two extra pieces, and their dark mode. */
    function public_card_css(string $portal = 'application'): string
    {
        return public_theme_script() . '<style>' . public_colors($portal) . <<<'CSS'
  .card { max-width: 440px; }
  .card a { color: var(--accent-text); }
  .portal { color: var(--accent-text); background: var(--accent-subtle); }
  .card h2 { font-size: 1.6rem; line-height: 1.2; }
  .card .foot b { color: var(--accent-text); }
  .card .foot, .field input::placeholder { color: #6b7280; opacity: 1; }
  .card .hint { line-height: 1.5; }
  .pick { display: flex; gap: 6px; margin: 0 0 20px; padding: 5px; border-radius: 16px; background: #eef1f6; }
  .pick button { flex: 1; min-height: 46px; padding: 6px 8px; border: 0; border-radius: 12px; background: none; font: inherit; font-weight: 700; font-size: .95rem; color: #4b5563; cursor: pointer; }
  .pick button[aria-selected="true"] { background: #fff; color: var(--accent-text); box-shadow: 0 1px 4px rgba(31,41,55,.16); }
  .pick button:focus-visible { outline: 3px solid var(--accent-line); }
  .plain { font-size: .92rem; line-height: 1.5; color: #4b5563; margin: 14px 0 0; }
  .refbox { margin: 0 0 16px; padding: 16px; border: 2px dashed var(--accent-line); border-radius: 14px; background: var(--accent-subtle); text-align: center; font-size: 1.15rem; font-weight: 800; overflow-wrap: anywhere; user-select: all; }
  a.btn { text-decoration: none; color: #fff; }
  .two { display: grid; grid-template-columns: 1fr 1fr; gap: 0 12px; }
  .eye[aria-pressed="true"] .i-eye, .eye[aria-pressed="false"] .i-off { display: none; }
  .field input.bad { border-color: #dc2626; }
  .panel [hidden] { display: none !important; }
  @media (max-width: 420px) { .two { grid-template-columns: 1fr; } }
  html[data-theme="dark"] .pick { background: #121316; }
  html[data-theme="dark"] .pick button { color: #a8abb0; }
  html[data-theme="dark"] .pick button[aria-selected="true"] { background: #2a2b2f; color: var(--accent-text); }
  html[data-theme="dark"] .card .plain { color: #c9ccd1; }
  html[data-theme="dark"] .eye { color: #a8abb0; }
  html[data-theme="dark"] .field input.bad { border-color: #e2595c; }
</style>
CSS;
    }

    /** Head and coloured top of a longer public page. $o: title, h1, sub, back => [address, words] */
    function public_page_top(array $SCH, array $o): void
    {
        $e = 'ui_e';
        $school = trim((string) ($SCH['name'] ?? '')) ?: 'Rinda AMS';
        [$c1, $c2, $c3] = public_palette();
        $logo = school_logo_src('logo.jpg?v=' . rawurlencode(school_logo_version()));
        $css = 'css/public.css?v=' . (int) @filemtime(dirname(__DIR__) . '/application/css/public.css');
        ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="<?= $c1 ?>">
  <meta name="robots" content="noindex">
  <?= public_theme_script() ?>
  <link rel="icon" href="<?= $e($logo) ?>">
  <title><?= $e($o['title']) ?> · <?= $e($school) ?></title>
  <link href="overpass-font.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= $e($css) ?>">
  <style><?= public_colors() ?>:root{--c1:<?= $c1 ?>;--c2:<?= $c2 ?>;--c3:<?= $c3 ?>}</style>
</head>
<body>
  <header class="pub-top">
    <div class="pub-wrap">
      <a class="pub-school" href="index.php"><img src="<?= $e($logo) ?>" alt="" width="56" height="56"><span><strong><?= $e($school) ?></strong><small>Admissions</small></span></a>
      <h1><?= $e($o['h1']) ?></h1>
      <?php if (($o['sub'] ?? '') !== ''): ?><p><?= $e($o['sub']) ?></p><?php endif; ?>
    </div>
    <?= login_edge_svgs('torn') ?>
  </header>
  <main class="pub-wrap pub-main">
        <?php
    }

    /** $leave: show "Close this application", for phones and computers that others use too. */
    function public_page_bottom(string $leave = ''): void
    {
        if ($leave !== '') {
            echo '<form method="post" action="application-status.php" class="pub-leave"><input type="hidden" name="csrf_token" value="' . ui_e($leave) . '"><p>Is this not your own phone or computer? Close your application when you are done.</p>'
                . '<button type="submit" class="btn btn-secondary" name="leave" value="1">Close my application</button></form>';
        }
        echo '</main><footer class="pub-foot">Powered by <b>STRAD Africa</b> &middot; &copy; ' . date('Y') . "</footer>\n</body>\n</html>\n";
    }
}
