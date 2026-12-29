<?php
/**
 * Shared login page for every portal (super-admin, admin, staff, parent).
 *
 * Everything (styles, drawings, scripts) is inline so the page works the
 * same on the parent portal's own subdomain. Motion is switched off for
 * visitors who ask their device for reduced motion.
 *
 *   render_login_page([
 *     'school'   => $school_name,
 *     'portal'   => 'Staff portal',
 *     'headline' => 'Ready to inspire today?',
 *     'subline'  => '...',
 *     'palette'  => ['#0f766e', '#0ea5e9', '#6366f1'],
 *     'csrf'     => $csrfToken,
 *     'redirect' => 'academics/',              // after login, if the server names none
 *     'links'    => [['href' => 'forgot-password.php', 'label' => 'Forgot password?']],
 *     'id' => ['label' => 'Admission number', ...],   // when people do not sign in with an email (student portal)
 *     'edge'     => 'torn',                    // join between the halves: 'torn' (default) or 'wave'
 *     // Another page in the same design (e.g. parent sign-up): your own card and script
 *     // instead of the sign-in form.
 *     'title'    => 'Create an account',
 *     'card'     => '<form class="card" ...>...</form>',
 *     'script'   => 'JavaScript run after the page script',
 *   ]);
 */

require_once __DIR__ . '/school-logo.php';

if (!function_exists('render_login_page')) {
    /**
     * The shape where the coloured half meets the form half, as two SVGs:
     * one down the right edge (wide screens) and one along the bottom (phones,
     * where the coloured half sits on top). Filled with the form side's colour.
     */
    function login_edge_svgs(string $edge): string
    {
        $bg = '#f5f7fb';
        if ($edge === 'wave') {
            $v = '<path d="M150 0 L95 0 C 20 90, 5 230, 70 330 C 140 430, 150 520, 95 600 C 50 670, 55 800, 110 1000 L150 1000 Z" fill="' . $bg . '"/>';
            $h = '<path d="M0 60 L0 34 C 160 4, 300 4, 470 30 C 640 56, 800 58, 1000 22 L1000 60 Z" fill="' . $bg . '"/>';
            $vw = 150;
        } else {
            // A torn notebook page: small uneven teeth on a slow drift (the same tear every time).
            $seed = 7;
            $rnd = static function () use (&$seed): float { $seed = ($seed * 9301 + 49297) % 233280; return $seed / 233280; };
            $d = 'M70 0 L36 0';
            for ($y = 0; $y < 1000;) {
                $y += 6 + $rnd() * 16;
                $x = 30 + 10 * sin($y / 90) + ($rnd() - .5) * 18;
                $d .= sprintf(' L%.1f %.1f', $x, min($y, 1000));
            }
            $d .= ' L70 1000 Z';
            $hd = 'M0 60 L0 30';
            for ($x = 0; $x < 1000;) {
                $x += 6 + $rnd() * 14;
                $y = 26 + 6 * sin($x / 70) + ($rnd() - .5) * 14;
                $hd .= sprintf(' L%.1f %.1f', min($x, 1000), $y);
            }
            $hd .= ' L1000 60 Z';
            $v = '<path d="' . $d . '" fill="' . $bg . '" filter="url(#edgeShadow)"/>';
            $h = '<path d="' . $hd . '" fill="' . $bg . '" filter="url(#edgeShadowH)"/>';
            $v = '<defs><filter id="edgeShadow" x="-50%" y="0" width="200%" height="100%"><feDropShadow dx="-4" dy="0" stdDeviation="4" flood-opacity=".22"/></filter></defs>' . $v;
            $h = '<defs><filter id="edgeShadowH" x="0" y="-80%" width="100%" height="260%"><feDropShadow dx="0" dy="-3" stdDeviation="3" flood-opacity=".2"/></filter></defs>' . $h;
            $vw = 70;
        }
        return '<svg class="edge edge-v" viewBox="0 0 ' . $vw . ' 1000" preserveAspectRatio="none" aria-hidden="true" focusable="false">' . $v . '</svg>'
            . '<svg class="edge edge-h" viewBox="0 0 1000 60" preserveAspectRatio="none" aria-hidden="true" focusable="false">' . $h . '</svg>';
    }

    function render_login_page(array $o): void
    {
    $demoLogin = demo_login_offer((string) ($o['csrf'] ?? '') !== '' ? basename(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? ''))) : ''); // before any output: it may show the "One moment" page instead
        $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $school = trim((string) ($o['school'] ?? '')) ?: 'Rinda AMS';
        [$c1, $c2, $c3] = array_map(
            static fn($c) => preg_match('/^#[0-9a-f]{6}$/i', (string) $c) ? $c : '#1A66E0',
            array_pad($o['palette'] ?? [], 3, '#1A66E0')
        );
        $logo = school_logo_src(($o['logo'] ?? 'assets/images/logo.jpg?v=') . rawurlencode(school_logo_version()));
        // What people sign in with: an email and password, unless the page says otherwise.
        $id = ($o['id'] ?? []) + ['label' => 'Email address', 'hint' => 'you@example.com', 'type' => 'email', 'mode' => 'email', 'secret' => 'Password',
            'secret_hint' => 'Your password', 'secret_mode' => 'text', 'keep' => 'Stay logged in', 'missing' => 'Please enter both your email and password.'];
        $links = $o['links'] ?? [];
        $redirect = (string) ($o['redirect'] ?? 'dashboard/');
        $edge = ($o['edge'] ?? 'torn') === 'wave' ? 'wave' : 'torn';
        $card = $o['card'] ?? null;      // another page's card instead of the sign-in form
        // Set by includes/session-check.php when an account was signed out (e.g. disabled); shown once.
        $notice = '';
        if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['login_notice'])) {
            $notice = (string) $_SESSION['login_notice'];
            unset($_SESSION['login_notice']);
        }
        $facts = [
            ['Did you know?', 'An octopus has three hearts and blue blood.'],
            ['Did you know?', 'Honey found in ancient Egyptian tombs was still good to eat.'],
            ['Did you know?', 'Nigeria is home to more than 500 languages.'],
            ['Did you know?', 'A group of owls is called a parliament.'],
            ['Did you know?', 'Light from the Sun takes about 8 minutes to reach Earth.'],
            ['Did you know?', 'The word "school" comes from the Greek "scholē", meaning free time.'],
            ['Food for thought', '"Education is the passport to the future." — Malcolm X'],
            ['Food for thought', '"It always seems impossible until it\'s done." — Nelson Mandela'],
            ['Food for thought', '"The beautiful thing about learning is that no one can take it away from you." — B.B. King'],
            ['Food for thought', '"Live as if you were to die tomorrow. Learn as if you were to live forever." — Mahatma Gandhi'],
        ];
        $factsJson = json_encode($facts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
        ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="theme-color" content="<?= $e($c1) ?>">
  <?php if (!function_exists('public_card_css')): // the pages of includes/public-page.php follow the phone or computer instead: only one of the two may decide ?>
  <script>try{document.documentElement.setAttribute("data-theme",localStorage.getItem("mode")==="dark"?"dark":"light")}catch(e){}</script>
  <?php endif; ?>
  <link rel="icon" href="<?= $e($logo) ?>">
  <title><?= $e($o['title'] ?? 'Sign in') ?> · <?= $e($o['portal'] ?? 'Portal') ?> · <?= $e($school) ?></title>
  <link href="overpass-font.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --c1: <?= $e($c1) ?>; --c2: <?= $e($c2) ?>; --c3: <?= $e($c3) ?>;
      --ink: #1f2937; --muted: #6b7280; --line: #e5e7eb; --paper: #ffffff; --side: #f5f7fb;
      --sun: #FFD54A; --pink: #FF7AB6; --mint: #5EEAD4;
      --hand: 'Caveat', 'Segoe Print', 'Comic Sans MS', cursive;
    }
    * { box-sizing: border-box; }
    html, body { margin: 0; height: 100%; }
    body {
      font-family: 'Overpass', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
      color: var(--ink); background: #f5f7fb; -webkit-font-smoothing: antialiased;
    }
    .lp { display: flex; min-height: 100vh; }

    /* ---------- Left: the playful stage ---------- */
    .stage {
      position: relative; flex: 1.15; overflow: hidden; color: #fff;
      display: flex; align-items: center; justify-content: center; padding: 48px;
      background: linear-gradient(125deg, var(--c1), var(--c2), var(--c3), var(--c1));
      background-size: 300% 300%; animation: sky 18s ease-in-out infinite;
    }
    @keyframes sky { 0%,100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }
    /* exercise-book lines and margin */
    .stage::before {
      content: ""; position: absolute; inset: 0; pointer-events: none;
      background:
        linear-gradient(90deg, transparent 63px, rgba(255,120,150,.35) 63px, rgba(255,120,150,.35) 65px, transparent 65px),
        repeating-linear-gradient(180deg, transparent 0 37px, rgba(255,255,255,.09) 37px 38px);
    }
    .stage::after { /* soft vignette so text stays readable */
      content: ""; position: absolute; inset: 0; pointer-events: none;
      background: radial-gradient(ellipse at center, rgba(0,0,0,0) 35%, rgba(0,0,0,.22) 100%);
    }
    .doodles { position: absolute; inset: -20px; pointer-events: none; z-index: 1; }
    /* the join with the form half: keep drawings and text clear of it */
    .edge { position: absolute; z-index: 3; pointer-events: none; display: block; }
    .edge-v { top: 0; right: -1px; width: 70px; height: 100%; }
    .edge-h { display: none; left: 0; bottom: -1px; width: 100%; height: 34px; }
    .lp.edge-torn .doodles { right: 50px; }
    .lp.edge-torn .stage { padding-right: 90px; }
    .lp.edge-wave .edge-v { width: 150px; }
    .lp.edge-wave .doodles { right: 130px; }
    .lp.edge-wave .stage { padding-right: 170px; }
    .layer { position: absolute; inset: 0; transition: transform .25s ease-out; }
    .d { position: absolute; color: #fff; opacity: .75; }
    .d svg { display: block; width: 100%; height: 100%; overflow: visible; }
    .d svg * { vector-effect: non-scaling-stroke; }
    .d.hand { font-family: var(--hand); font-weight: 700; white-space: nowrap; opacity: .8; letter-spacing: .5px; }
    .bob   { animation: bob 6s ease-in-out infinite; }
    .bob2  { animation: bob 7.5s ease-in-out infinite reverse; }
    .sway  { animation: sway 8s ease-in-out infinite; }
    .spin  { animation: spin 26s linear infinite; }
    .twinkle { animation: twinkle 2.8s ease-in-out infinite; }
    @keyframes bob { 0%,100% { transform: translateY(0) rotate(var(--r,0deg)); } 50% { transform: translateY(-16px) rotate(calc(var(--r,0deg) + 4deg)); } }
    @keyframes sway { 0%,100% { transform: rotate(calc(var(--r,0deg) - 7deg)); } 50% { transform: rotate(calc(var(--r,0deg) + 7deg)); } }
    @keyframes spin { to { transform: rotate(360deg); } }
    @keyframes twinkle { 0%,100% { transform: scale(.6); opacity: .35; } 50% { transform: scale(1.15); opacity: 1; } }
    .orbit { transform-origin: 50px 50px; animation: spin 6s linear infinite; }
    .orbit.o2 { animation-duration: 9s; animation-direction: reverse; }
    .rays { animation: rays 1.8s ease-in-out infinite; transform-origin: 50px 40px; }
    @keyframes rays { 0%,100% { opacity: .35; transform: scale(.92); } 50% { opacity: 1; transform: scale(1.05); } }
    .page-flip { transform-origin: 50px 70px; animation: flip 4.5s ease-in-out infinite; }
    @keyframes flip { 0%,60%,100% { transform: scaleX(1); } 75% { transform: scaleX(-1); } }
    .plane { position: absolute; left: -12%; top: 70%; width: 64px; z-index: 1; color: #fff; animation: fly 16s linear infinite; }
    @keyframes fly {
      0%   { transform: translate(0, 0) rotate(-12deg); opacity: 0; }
      5%   { opacity: .95; }
      30%  { transform: translate(40vw, -22vh) rotate(-20deg); }
      55%  { transform: translate(55vw, -42vh) rotate(8deg); }
      80%  { transform: translate(38vw, -60vh) rotate(-160deg); }
      95%  { opacity: .95; }
      100% { transform: translate(10vw, -80vh) rotate(-190deg); opacity: 0; }
    }

    .hero { position: relative; z-index: 2; max-width: 520px; text-align: center; }
    .badge-logo { position: relative; width: 112px; height: 112px; margin: 0 auto 22px; }
    .badge-logo img {
      position: relative; z-index: 1; width: 112px; height: 112px; border-radius: 50%;
      object-fit: cover; background: #fff; border: 5px solid #fff; box-shadow: 0 14px 40px rgba(0,0,0,.25);
      animation: pop .9s cubic-bezier(.2,1.4,.4,1) both;
    }
    .badge-logo::before, .badge-logo::after {
      content: ""; position: absolute; inset: -6px; border-radius: 50%;
      border: 2px solid rgba(255,255,255,.6); animation: ring 3.2s ease-out infinite;
    }
    .badge-logo::after { animation-delay: 1.6s; }
    @keyframes ring { from { transform: scale(1); opacity: .8; } to { transform: scale(1.6); opacity: 0; } }
    @keyframes pop { from { transform: scale(.3) rotate(-25deg); opacity: 0; } to { transform: none; opacity: 1; } }
    .greet {
      display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 999px;
      background: rgba(255,255,255,.16); backdrop-filter: blur(4px); font-weight: 600; font-size: .95rem;
      animation: rise .7s .25s both;
    }
    .greet svg { width: 18px; height: 18px; }
    .hero h1 {
      margin: 18px 0 6px; font-size: clamp(2rem, 3.4vw, 3rem); line-height: 1.12; font-weight: 800;
      text-shadow: 0 2px 16px rgba(0,0,0,.18); animation: rise .7s .35s both;
    }
    .hero h1 .hl { position: relative; white-space: nowrap; }
    .hero h1 .hl svg { position: absolute; left: -4%; bottom: -14px; width: 108%; height: 18px; overflow: visible; }
    .hero h1 .hl path { stroke: var(--sun); stroke-width: 5; fill: none; stroke-linecap: round;
      stroke-dasharray: 420; stroke-dashoffset: 420; animation: draw 1.2s 1s ease-out forwards; }
    @keyframes draw { to { stroke-dashoffset: 0; } }
    .hero .school { font-family: var(--hand); font-size: 1.9rem; color: var(--sun); margin: 2px 0 0; animation: rise .7s .2s both; }
    .hero p.sub { margin: 18px auto 0; max-width: 420px; font-size: 1.08rem; line-height: 1.6; opacity: .95; animation: rise .7s .45s both; }
    @keyframes rise { from { transform: translateY(18px); opacity: 0; } to { transform: none; opacity: 1; } }

    .fact {
      position: relative; margin: 30px auto 0; max-width: 430px; min-height: 104px; text-align: left;
      padding: 16px 18px 16px 58px; border-radius: 16px; background: rgba(255,255,255,.14);
      border: 1px dashed rgba(255,255,255,.45); backdrop-filter: blur(6px); animation: rise .7s .6s both;
    }
    .fact .bulb { position: absolute; left: 14px; top: 16px; width: 30px; height: 30px; color: var(--sun); }
    .fact .bulb .glow { animation: rays 2.2s ease-in-out infinite; transform-origin: 12px 10px; }
    .fact .k { font-family: var(--hand); font-size: 1.35rem; color: var(--sun); line-height: 1; }
    .fact .v { margin-top: 6px; font-size: .98rem; line-height: 1.45; transition: opacity .45s, transform .45s; }
    .fact .v.out { opacity: 0; transform: translateY(8px); }
    .dots { display: flex; gap: 6px; margin-top: 10px; }
    .dots i { width: 6px; height: 6px; border-radius: 50%; background: rgba(255,255,255,.4); transition: all .3s; }
    .dots i.on { width: 18px; border-radius: 4px; background: #fff; }

    /* ---------- Right: the form ---------- */
    .panel {
      position: relative; flex: 1; display: flex; align-items: center; justify-content: center;
      padding: 40px 24px; overflow: hidden;
      background:
        /* soft circles behind the card, placed so they sit wholly on this side (no straight cut at the join) */
        radial-gradient(circle at 150px 18%, color-mix(in srgb, var(--c2) 12%, transparent) 0 120px, transparent 121px),
        radial-gradient(circle at 88% 85%, color-mix(in srgb, var(--c3) 12%, transparent) 0 160px, transparent 161px),
        var(--side);
    }
    .card {
      position: relative; width: 100%; max-width: 420px; padding: 36px 32px 28px; border-radius: 24px;
      background: var(--paper); box-shadow: 0 30px 60px -24px rgba(31,41,55,.28), 0 2px 6px rgba(31,41,55,.06);
      animation: cardIn .8s cubic-bezier(.2,.9,.3,1.2) both;
    }
    .card::before { /* sticky tape */
      content: ""; position: absolute; top: -12px; left: 50%; width: 110px; height: 26px; transform: translateX(-50%) rotate(-3deg);
      background: color-mix(in srgb, var(--sun) 70%, transparent); border-radius: 3px; box-shadow: 0 2px 4px rgba(0,0,0,.08);
    }
    @keyframes cardIn { from { transform: translateY(40px) scale(.96); opacity: 0; } to { transform: none; opacity: 1; } }
    .card > * { animation: rise .6s both; }
    .card > *:nth-child(1) { animation-delay: .15s; } .card > *:nth-child(2) { animation-delay: .22s; }
    .card > *:nth-child(3) { animation-delay: .29s; } .card > *:nth-child(4) { animation-delay: .36s; }
    .card > *:nth-child(5) { animation-delay: .43s; } .card > *:nth-child(6) { animation-delay: .5s; }
    .portal {
      display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 999px; font-size: .8rem; font-weight: 700;
      letter-spacing: .4px; text-transform: uppercase; color: var(--c1); background: color-mix(in srgb, var(--c2) 12%, #fff);
    }
    .portal svg { width: 14px; height: 14px; }
    .card h2 { margin: 14px 0 4px; font-size: 1.75rem; font-weight: 800; }
    .card h2 .wave { display: inline-block; transform-origin: 70% 70%; animation: wave 2.4s 1s ease-in-out 2; }
    @keyframes wave { 0%,60%,100% { transform: rotate(0); } 10%,30% { transform: rotate(16deg); } 20%,40% { transform: rotate(-10deg); } }
    .card .hint { margin: 0 0 22px; color: var(--muted); font-size: .95rem; }
    .field { position: relative; margin-bottom: 16px; }
    .field label { display: block; font-size: .85rem; font-weight: 700; margin-bottom: 6px; color: #374151; }
    .field .box { position: relative; }
    .field .ico { position: absolute; left: 14px; top: 50%; width: 18px; height: 18px; transform: translateY(-50%); color: #9ca3af; transition: color .2s, transform .2s; }
    .field input {
      width: 100%; height: 52px; padding: 0 46px; border: 2px solid var(--line); border-radius: 14px; font: inherit; font-size: 1rem;
      color: var(--ink); background: #fafbfc; transition: border-color .2s, box-shadow .2s, background .2s;
    }
    .field input:focus { outline: none; border-color: var(--c2); background: #fff; box-shadow: 0 0 0 5px color-mix(in srgb, var(--c2) 16%, transparent); }
    .field input:focus + .ico, .field .box:focus-within .ico { color: var(--c2); transform: translateY(-50%) scale(1.12); }
    .eye { position: absolute; right: 4px; top: 50%; transform: translateY(-50%); width: 44px; height: 44px; border: 0; border-radius: 10px;
      background: transparent; color: #9ca3af; cursor: pointer; display: grid; place-items: center; }
    .eye:hover, .eye:focus-visible { color: var(--c1); background: #f1f5f9; outline: none; }
    .eye svg { width: 18px; height: 18px; }
    .caps { display: none; margin-top: 6px; font-size: .8rem; color: #b45309; }
    .caps.on { display: block; }
    .row { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 4px 0 20px; flex-wrap: wrap; }
    .toggle { display: inline-flex; align-items: center; gap: 10px; cursor: pointer; font-size: .92rem; color: #374151; user-select: none; }
    .toggle input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .toggle .t { width: 40px; height: 22px; border-radius: 999px; background: #d1d5db; position: relative; transition: background .2s; flex: none; }
    .toggle .t::after { content: ""; position: absolute; left: 3px; top: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff;
      box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: transform .25s cubic-bezier(.3,1.6,.5,1); }
    .toggle input:checked + .t { background: var(--c2); }
    .toggle input:checked + .t::after { transform: translateX(18px); }
    .toggle input:focus-visible + .t { box-shadow: 0 0 0 4px color-mix(in srgb, var(--c2) 25%, transparent); }
    .row a { padding: 13px 0; margin: -13px 0; color: var(--c1); font-weight: 700; font-size: .9rem; text-decoration: none; }
    .row a:hover { text-decoration: underline; }
    .btn {
      position: relative; width: 100%; height: 54px; border: 0; border-radius: 14px; cursor: pointer; overflow: hidden;
      font: inherit; font-size: 1.05rem; font-weight: 800; color: #fff; letter-spacing: .2px;
      background: linear-gradient(110deg, var(--c1), var(--c2), var(--c3)); background-size: 200% 100%;
      box-shadow: 0 12px 24px -10px color-mix(in srgb, var(--c2) 70%, transparent);
      transition: transform .15s, box-shadow .2s, background-position .5s;
      display: inline-flex; align-items: center; justify-content: center; gap: 10px;
    }
    .btn:hover { background-position: 100% 0; transform: translateY(-2px); box-shadow: 0 16px 30px -12px color-mix(in srgb, var(--c2) 80%, transparent); }
    .btn:active { transform: translateY(0) scale(.99); }
    .btn:focus-visible { outline: 3px solid color-mix(in srgb, var(--c2) 45%, transparent); outline-offset: 3px; }
    .btn::after { /* shimmer */
      content: ""; position: absolute; top: 0; left: -60%; width: 40%; height: 100%;
      background: linear-gradient(100deg, transparent, rgba(255,255,255,.35), transparent); transform: skewX(-20deg);
      animation: shimmer 3.6s 2s ease-in-out infinite;
    }
    @keyframes shimmer { 0% { left: -60%; } 30%,100% { left: 130%; } }
    .btn .arrow { width: 20px; height: 20px; transition: transform .2s; }
    .btn:hover .arrow { transform: translateX(4px); }
    .btn .spin { display: none; width: 20px; height: 20px; border-radius: 50%; border: 3px solid rgba(255,255,255,.35); border-top-color: #fff; animation: spin .8s linear infinite; }
    .btn.busy .spin { display: inline-block; } .btn.busy .arrow { display: none; }
    .btn.busy { pointer-events: none; opacity: .92; }
    .btn.ok { background: linear-gradient(110deg, #10b981, #22c55e); }
    .msg { min-height: 22px; margin-top: 12px; font-size: .9rem; text-align: center; color: #dc2626; font-weight: 600; }
    .msg.good { color: #059669; }
    .shake { animation: shake .45s; }
    @keyframes shake { 20%,60% { transform: translateX(-8px); } 40%,80% { transform: translateX(8px); } }
    .extra { display: flex; gap: 10px; margin-top: 14px; }
    .extra a { flex: 1; text-align: center; padding: 11px; border-radius: 12px; border: 2px dashed var(--line); color: var(--c1);
      font-weight: 700; font-size: .9rem; text-decoration: none; transition: border-color .2s, background .2s, transform .2s; }
    .extra a:hover { border-color: var(--c2); background: color-mix(in srgb, var(--c2) 6%, #fff); transform: translateY(-2px); }
    .foot { margin-top: 22px; text-align: center; color: #6b7280; font-size: .8rem; }
    .foot b { font-family: var(--hand); font-size: 1.05rem; color: var(--c1); }
    canvas#confetti { position: fixed; inset: 0; width: 100%; height: 100%; pointer-events: none; z-index: 50; }

    /* ---------- Small screens: the stage becomes a header ---------- */
    @media (max-width: 991.98px) {
      .lp { flex-direction: column; }
      .stage { flex: none; min-height: 300px; padding: 36px 20px 64px; }
      .hero h1 { font-size: 1.9rem; }
      .hero p.sub, .fact, .hide-sm { display: none; }
      .badge-logo, .badge-logo img { width: 84px; height: 84px; }
      .panel { flex: 1; margin-top: -48px; padding: 0 16px 32px; background: transparent; z-index: 4; }
      .edge-v { display: none; }
      .edge-h { display: block; }
      .lp.edge-torn .stage, .lp.edge-wave .stage { padding-right: 20px; }
      .lp.edge-torn .doodles, .lp.edge-wave .doodles { right: -20px; }
      .card { padding: 30px 22px 22px; }
      .plane { top: 85%; }
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { animation: none !important; transition: none !important; }
      .hero h1 .hl path { stroke-dashoffset: 0; }
      .plane { display: none; }
    }

    /* ---------- The dark setting of the app (chosen with the moon in the portals), as in ui/rinda.css ---------- */
    html[data-theme="dark"] {
      --ink: #edeef0; --muted: #a8abb0; --line: #3c3d42; --paper: #17181b; --side: #121316;
      --link: color-mix(in srgb, var(--c2) 55%, #fff); color-scheme: dark;
    }
    html[data-theme="dark"] body { background: var(--side); }
    html[data-theme="dark"] .edge path { fill: var(--side); }
    html[data-theme="dark"] .stage::after { background: radial-gradient(ellipse at center, rgba(0,0,0,.18) 35%, rgba(0,0,0,.42) 100%); }
    html[data-theme="dark"] .card { box-shadow: 0 30px 60px -24px rgba(0,0,0,.7), 0 0 0 1px #2b2c30; }
    html[data-theme="dark"] .card :is(label, p, .toggle, .back, .roles span) { color: var(--ink); }
    html[data-theme="dark"] .card :is(.hint, .muted, .opt, .foot) { color: var(--muted); }
    html[data-theme="dark"] .card :is(input:not([type=checkbox], [type=radio]), select, textarea) { color: var(--ink); background: #1f2023; }
    html[data-theme="dark"] .card ::placeholder { color: #8c8f95; }
    html[data-theme="dark"] .card :is(.portal, .links a, .row a, .extra a, .have a, .foot b) { color: var(--link); }
    html[data-theme="dark"] .card .portal { background: color-mix(in srgb, var(--c2) 22%, #17181b); }
    html[data-theme="dark"] .card :is(.extra a:hover, .eye:hover, .eye:focus-visible, .back) { background: #2a2b2f; color: var(--ink); }
    html[data-theme="dark"] .card .roles input:checked + span { background: color-mix(in srgb, var(--c2) 26%, #17181b); color: #fff; }
    html[data-theme="dark"] .toggle .t { background: #55575e; }
    html[data-theme="dark"] .toggle input:checked + .t { background: var(--c2); }
    html[data-theme="dark"] .card .msg { color: #ffaba3; }
    html[data-theme="dark"] .card .msg.good { color: #8cd9a1; }
    html[data-theme="dark"] .caps { color: #f2b772; }
    html[data-theme="dark"] .acct .msg.ok { background: #112d1a; color: #8cd9a1; }
    html[data-theme="dark"] .acct .msg.bad { background: #3b1c1a; color: #ffaba3; }
    html[data-theme="dark"] .acct .msg.note { background: #0b293c; color: #86cdff; }
  </style>
<?php require_once __DIR__ . '/ui.php'; echo ui_app_head(''); ?>
</head>
<body>
<div class="lp edge-<?= $edge ?>">
  <section class="stage" aria-hidden="false">
    <?= login_edge_svgs($edge) ?>
    <div class="doodles" aria-hidden="true">
      <div class="layer" data-depth="0.6">
        <!-- pencil -->
        <div class="d sway" style="left:8%;top:12%;width:110px;height:28px;--r:-28deg">
          <svg viewBox="0 0 110 28" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round">
            <path d="M14 4h76l14 10-14 10H14z" fill="rgba(255,213,74,.35)"/><path d="M90 4v20M14 4v20"/><path d="M104 14l-7-5v10z" fill="currentColor"/>
            <path d="M14 4H6a4 4 0 0 0-4 4v12a4 4 0 0 0 4 4h8" fill="rgba(255,122,182,.5)"/><path d="M24 14h56" stroke-dasharray="3 6"/>
          </svg>
        </div>
        <!-- atom -->
        <div class="d" style="right:9%;top:10%;width:96px;height:96px;color:var(--mint)">
          <svg viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="2.2">
            <circle cx="50" cy="50" r="6" fill="currentColor"/>
            <g class="orbit"><ellipse cx="50" cy="50" rx="44" ry="15"/><circle cx="94" cy="50" r="4" fill="#fff" stroke="none"/></g>
            <g class="orbit o2"><ellipse cx="50" cy="50" rx="44" ry="15" transform="rotate(60 50 50)"/><circle cx="72" cy="88" r="4" fill="#fff" stroke="none"/></g>
            <ellipse cx="50" cy="50" rx="44" ry="15" transform="rotate(-60 50 50)"/>
          </svg>
        </div>
        <!-- formulas -->
        <div class="d hand bob hide-sm" style="left:6%;top:44%;font-size:2.1rem;--r:-8deg">a² + b² = c²</div>
        <div class="d hand bob2 hide-sm" style="right:7%;top:42%;font-size:2rem;--r:6deg;color:var(--sun)">E = mc²</div>
        <div class="d hand bob hide-sm" style="left:16%;bottom:10%;font-size:1.9rem;--r:5deg">π ≈ 3.14</div>
      </div>
      <div class="layer" data-depth="1.2">
        <!-- open book -->
        <div class="d bob hide-sm" style="left:11%;top:66%;width:110px;height:84px">
          <svg viewBox="0 0 100 80" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round">
            <path d="M50 18C40 10 22 8 6 12v58c16-4 34-2 44 6 10-8 28-10 44-6V12C78 8 60 10 50 18z" fill="rgba(255,255,255,.12)"/>
            <path d="M50 18v58"/><path d="M14 26c9-2 19-1 28 3M14 36c9-2 19-1 28 3M14 46c9-2 19-1 28 3" opacity=".7"/>
            <g class="page-flip"><path d="M50 18c8-6 22-8 34-6v52c-12-2-26 0-34 6z" fill="rgba(94,234,212,.3)"/></g>
          </svg>
        </div>
        <!-- light bulb -->
        <div class="d bob2 hide-sm" style="right:14%;top:63%;width:74px;height:90px;color:var(--sun)">
          <svg viewBox="0 0 100 120" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <g class="rays"><path d="M50 2v10M14 16l8 7M86 16l-8 7M2 46h10M88 46h10"/></g>
            <path d="M50 22a26 26 0 0 0-15 47c4 3 6 8 6 13h18c0-5 2-10 6-13a26 26 0 0 0-15-47z" fill="rgba(255,213,74,.25)"/>
            <path d="M41 92h18M43 101h14M46 110h8"/><path d="M44 66c2-8 10-8 12 0" opacity=".8"/>
          </svg>
        </div>
        <!-- globe -->
        <div class="d hide-sm" style="left:42%;top:5%;width:70px;height:70px">
          <svg viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="2.2">
            <circle cx="50" cy="50" r="40" fill="rgba(255,255,255,.1)"/>
            <path d="M10 50h80M50 10c-14 12-14 68 0 80M50 10c14 12 14 68 0 80M18 30h64M18 70h64" opacity=".85"/>
            <g class="spin" style="transform-origin:50px 50px"><path d="M50 4a46 46 0 0 1 46 46" stroke="var(--pink)" stroke-width="3" stroke-dasharray="4 7"/></g>
          </svg>
        </div>
        <!-- ruler -->
        <div class="d sway hide-sm" style="right:30%;bottom:7%;width:130px;height:30px;--r:12deg">
          <svg viewBox="0 0 130 30" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="2" y="4" width="126" height="22" rx="4" fill="rgba(94,234,212,.25)"/>
            <path d="M14 4v8M26 4v12M38 4v8M50 4v12M62 4v8M74 4v12M86 4v8M98 4v12M110 4v8"/>
          </svg>
        </div>
        <!-- ABC -->
        <div class="d hand bob hide-sm" style="right:15%;top:27%;font-size:2.3rem;--r:-6deg;color:var(--pink)">A B C</div>
        <div class="d hand bob2 hide-sm" style="left:38%;bottom:16%;font-size:1.8rem;--r:4deg">1 + 2 = 3</div>
        <!-- music note -->
        <div class="d bob hide-sm" style="left:30%;top:30%;width:34px;height:46px;--r:10deg">
          <svg viewBox="0 0 40 56" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M14 46V8l22-6v36"/><ellipse cx="9" cy="46" rx="7" ry="5" fill="currentColor"/><ellipse cx="31" cy="40" rx="7" ry="5" fill="currentColor"/></svg>
        </div>
      </div>
      <div class="layer" data-depth="2">
        <?php foreach ([[22, 22, 14], [70, 30, 10], [86, 54, 16], [30, 84, 12], [58, 74, 10], [4, 30, 12], [92, 84, 10]] as $i => [$x, $y, $s]): ?>
          <div class="d twinkle" style="left:<?= $x ?>%;top:<?= $y ?>%;width:<?= $s ?>px;height:<?= $s ?>px;animation-delay:<?= $i * 0.45 ?>s;color:<?= $i % 2 ? 'var(--sun)' : '#fff' ?>">
            <svg viewBox="0 0 20 20"><path d="M10 0l2.6 7.4L20 10l-7.4 2.6L10 20l-2.6-7.4L0 10l7.4-2.6z" fill="currentColor"/></svg>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="plane" aria-hidden="true">
      <svg viewBox="0 0 64 40" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M2 20L62 2 44 38 30 26z" fill="rgba(255,255,255,.85)" stroke="#fff"/><path d="M62 2L30 26v12l6-8" stroke="rgba(0,0,0,.25)"/></svg>
    </div>

    <div class="hero">
      <div class="badge-logo"><img src="<?= $e($logo) ?>" alt="<?= $e($school) ?> logo"></div>
      <p class="school"><?= $e($school) ?></p>
      <span class="greet" id="greet"><span id="greetIcon"></span><span id="greetText">Hello there</span></span>
      <h1><?= $e($o['headline_pre'] ?? 'Welcome') ?> <span class="hl"><?= $e($o['headline'] ?? 'back!') ?><svg viewBox="0 0 200 18" preserveAspectRatio="none" aria-hidden="true"><path d="M3 12C40 4 70 16 105 9s70-6 92 2"/></svg></span></h1>
      <p class="sub"><?= $e($o['subline'] ?? '') ?></p>
      <div class="fact" aria-live="polite">
        <svg class="bulb" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
          <g class="glow"><path d="M12 1v2M4 4l1.5 1.5M20 4l-1.5 1.5M1 11h2M21 11h2"/></g>
          <path d="M12 6a5 5 0 0 0-3 9c.8.6 1 1.4 1 2h4c0-.6.2-1.4 1-2a5 5 0 0 0-3-9z" fill="rgba(255,213,74,.3)"/><path d="M10 20h4M10.5 22.5h3"/>
        </svg>
        <div class="k" id="factK">Did you know?</div>
        <div class="v" id="factV">Every day is a good day to learn something new.</div>
        <div class="dots" id="factDots"></div>
      </div>
    </div>
  </section>

  <main class="panel">
<?php if ($card !== null): ?>
    <?= $card ?>
<?php else: ?>
    <form class="card" id="loginForm" method="post" action="validate_login.php" novalidate>
      <span class="portal">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 2.5 9 2.5 12 0v-5"/><path d="M22 9v6"/></svg>
        <?= $e($o['portal'] ?? 'Portal') ?>
      </span>
      <h2>Sign in <span class="wave" aria-hidden="true">👋</span></h2>
      <p class="hint"><?= $e($o['hint'] ?? 'Use the email and password the school gave you.') ?></p>
      <div>
        <input type="hidden" name="csrf_token" id="csrf_token" value="<?= $e($o['csrf'] ?? '') ?>">
        <div class="field">
          <label for="inputEmail"><?= $e($id['label']) ?></label>
          <div class="box">
            <input type="<?= $e($id['type']) ?>" id="inputEmail" name="email" placeholder="<?= $e($id['hint']) ?>" autocomplete="username" inputmode="<?= $e($id['mode']) ?>" autocapitalize="none" spellcheck="false" required autofocus>
            <?php if ($id['type'] === 'email'): ?><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="M3 6l9 7 9-7"/></svg><?php else: ?><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><circle cx="8.500" cy="10.500" r="2.200"/><path d="M5 16.500a3.800 3.800 0 0 1 7 0M15 9.500h4M15 13.500h4"/></svg><?php endif; ?>
          </div>
        </div>
        <div class="field">
          <label for="inputPassword"><?= $e($id['secret']) ?></label>
          <div class="box">
            <input type="password" id="inputPassword" name="password" placeholder="<?= $e($id['secret_hint']) ?>" autocomplete="current-password" inputmode="<?= $e($id['secret_mode']) ?>" required>
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
            <button type="button" class="eye" id="togglePw" aria-label="Show password" aria-pressed="false">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path id="eyeShape" d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/><path id="eyeSlash" d="M3 3l18 18" style="display:none"/></svg>
            </button>
          </div>
          <div class="caps" id="capsHint">Caps Lock is on.</div>
        </div>
      </div>
      <?php if ($demoLogin): ?>
        <button type="button" id="demoFill" data-email="<?= $e($demoLogin[0]) ?>" data-password="<?= $e($demoLogin[1]) ?>"
          style="width:100%;margin:0 0 14px;padding:12px 14px;border:1.5px dashed currentColor;border-radius:14px;background:none;color:inherit;font:inherit;text-align:left;cursor:pointer;line-height:1.45">
          <b>Try the demo</b><br><span style="overflow-wrap:anywhere"><?= $e($demoLogin[0]) ?></span><br><?= $e($id['secret']) ?>: <?= $e($demoLogin[1]) ?>
        </button>
      <?php endif; ?>
      <div class="row">
        <label class="toggle"><input type="checkbox" id="rememberMe" name="remember_me" value="1"><span class="t"></span><?= $e($id['keep']) ?></label>
        <?php foreach ($links as $l): if (!empty($l['inline'])): ?>
          <a href="<?= $e($l['href']) ?>"><?= $e($l['label']) ?></a>
        <?php endif; endforeach; ?>
      </div>
      <div>
        <button class="btn" id="loginBtn" type="submit">
          <span class="spin" aria-hidden="true"></span>
          <span class="label" id="btnLabel">Let me in</span>
          <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
        <div class="msg" id="loginMsg" role="status" aria-live="polite"><?= $e($notice) ?></div>
        <?php $blockLinks = array_filter($links, static fn($l) => empty($l['inline'])); if ($blockLinks): ?>
          <div class="extra">
            <?php foreach ($blockLinks as $l): ?><a href="<?= $e($l['href']) ?>"><?= $e($l['label']) ?></a><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="foot">Powered by <b>STRAD Africa</b> · &copy; <?= date('Y') ?></div>
    </form>
<?php endif; ?>
  </main>
</div>
<canvas id="confetti" aria-hidden="true"></canvas>

<script>
(function () {
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var DEFAULT_REDIRECT = <?= json_encode($redirect) ?>;

  // Greeting by time of day
  var h = new Date().getHours();
  var sun = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4.5" fill="#FFD54A" stroke="#FFD54A"/><path d="M12 1.5v2.5M12 20v2.5M1.5 12H4M20 12h2.5M4.6 4.6l1.8 1.8M17.6 17.6l1.8 1.8M4.6 19.4l1.8-1.8M17.6 6.4l1.8-1.8" stroke="#FFD54A"/></svg>';
  var moon = '<svg viewBox="0 0 24 24"><path d="M20 15.5A8.5 8.5 0 0 1 8.5 4a8.5 8.5 0 1 0 11.5 11.5z" fill="#FFD54A"/></svg>';
  var g = h < 12 ? ['Good morning', sun] : h < 17 ? ['Good afternoon', sun] : ['Good evening', moon];
  document.getElementById('greetText').textContent = g[0] + '!';
  document.getElementById('greetIcon').innerHTML = g[1];

  // "Did you know?" carousel
  var facts = <?= $factsJson ?>;
  for (var i = facts.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)); var t = facts[i]; facts[i] = facts[j]; facts[j] = t; }
  var shown = facts.slice(0, 5), idx = 0, K = document.getElementById('factK'), V = document.getElementById('factV'), D = document.getElementById('factDots');
  shown.forEach(function () { D.appendChild(document.createElement('i')); });
  function showFact(n) {
    V.classList.add('out');
    setTimeout(function () {
      K.textContent = shown[n][0]; V.textContent = shown[n][1]; V.classList.remove('out');
      [].forEach.call(D.children, function (d, k) { d.className = k === n ? 'on' : ''; });
    }, reduce ? 0 : 400);
  }
  showFact(0);
  if (!reduce) setInterval(function () { idx = (idx + 1) % shown.length; showFact(idx); }, 6500);

  // Gentle parallax as the mouse moves over the drawings
  var stage = document.querySelector('.stage'), layers = document.querySelectorAll('.layer');
  if (!reduce && window.matchMedia('(pointer: fine)').matches) {
    stage.addEventListener('mousemove', function (ev) {
      var r = stage.getBoundingClientRect(), x = (ev.clientX - r.left) / r.width - .5, y = (ev.clientY - r.top) / r.height - .5;
      layers.forEach(function (l) { var d = +l.dataset.depth; l.style.transform = 'translate(' + (-x * 18 * d) + 'px,' + (-y * 18 * d) + 'px)'; });
    });
    stage.addEventListener('mouseleave', function () { layers.forEach(function (l) { l.style.transform = ''; }); });
  }

  window.LOGIN_PAGE = { reduce: reduce };
  if (!document.getElementById('loginForm')) return; // another page in this design runs its own script

  // Show / hide password, Caps Lock hint
  var pw = document.getElementById('inputPassword'), eye = document.getElementById('togglePw');
  eye.addEventListener('click', function () {
    var show = pw.type === 'password';
    pw.type = show ? 'text' : 'password';
    eye.setAttribute('aria-pressed', show); eye.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    document.getElementById('eyeSlash').style.display = show ? '' : 'none';
    pw.focus();
  });
  var caps = document.getElementById('capsHint');
  ['keydown', 'keyup'].forEach(function (t) {
    pw.addEventListener(t, function (ev) { if (ev.getModifierState) caps.classList.toggle('on', ev.getModifierState('CapsLock')); });
  });
  pw.addEventListener('blur', function () { caps.classList.remove('on'); });

  // Confetti for a successful sign-in
  function confetti() {
    if (reduce) return;
    var c = document.getElementById('confetti'), ctx = c.getContext('2d'), W = c.width = innerWidth, H = c.height = innerHeight;
    var cols = ['#FFD54A', '#FF7AB6', '#5EEAD4', '<?= $e($c2) ?>', '<?= $e($c3) ?>', '#ffffff'];
    var b = document.getElementById('loginBtn').getBoundingClientRect(), ox = b.left + b.width / 2, oy = b.top;
    var ps = [];
    for (var n = 0; n < 140; n++) {
      var a = -Math.PI / 2 + (Math.random() - .5) * 2.2, s = 6 + Math.random() * 9;
      ps.push({ x: ox, y: oy, vx: Math.cos(a) * s, vy: Math.sin(a) * s, w: 5 + Math.random() * 6, h: 8 + Math.random() * 8,
        r: Math.random() * 6, vr: (Math.random() - .5) * .4, c: cols[n % cols.length], star: n % 9 === 0 });
    }
    var t0 = performance.now();
    (function frame(t) {
      ctx.clearRect(0, 0, W, H);
      ps.forEach(function (p) {
        p.vy += .28; p.vx *= .99; p.x += p.vx; p.y += p.vy; p.r += p.vr;
        ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.r); ctx.fillStyle = p.c;
        if (p.star) { ctx.font = '16px serif'; ctx.fillText('★', -6, 6); } else { ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h * Math.abs(Math.cos(p.r))); }
        ctx.restore();
      });
      if (t - t0 < 1800) requestAnimationFrame(frame); else ctx.clearRect(0, 0, W, H);
    })(t0);
  }

  var demo = document.getElementById('demoFill');
  if (demo) demo.addEventListener('click', function () {
    document.getElementById('inputEmail').value = demo.dataset.email; pw.value = demo.dataset.password;
    document.getElementById('loginBtn').click();
  });

  // Sign in
  var form = document.getElementById('loginForm'), btn = document.getElementById('loginBtn'),
      label = document.getElementById('btnLabel'), msg = document.getElementById('loginMsg'), card = form;
  function say(text, good) {
    msg.textContent = text; msg.className = 'msg' + (good ? ' good' : '');
    if (!good && !reduce) { card.classList.remove('shake'); void card.offsetWidth; card.classList.add('shake'); }
  }
  function busy(on) { btn.classList.toggle('busy', on); btn.disabled = on; label.textContent = on ? 'Signing you in…' : 'Let me in'; }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var email = document.getElementById('inputEmail').value.trim(), password = pw.value;
    if (!email || !password) { say(<?= json_encode($id['missing'], JSON_HEX_TAG | JSON_HEX_AMP) ?>); (email ? pw : document.getElementById('inputEmail')).focus(); return; }
    busy(true); say('');
    var body = new URLSearchParams();
    body.append('email', email); body.append('password', password);
    body.append('remember_me', document.getElementById('rememberMe').checked ? '1' : '0');
    body.append('csrf_token', document.getElementById('csrf_token').value);
    fetch('validate_login.php', { method: 'POST', body: body, credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.text().then(function (t) { var j = null; try { j = JSON.parse(t); } catch (e) {} return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        var j = res.j || {};
        if (j.success) {
          btn.classList.remove('busy'); btn.classList.add('ok'); btn.style.pointerEvents = 'none'; label.textContent = 'Welcome!'; say(j.message || 'Login successful.', true); confetti();
          setTimeout(function () { window.location.href = j.redirect_url || DEFAULT_REDIRECT; }, reduce ? 200 : 1100);
          return;
        }
        busy(false);
        say(j.message || (res.ok ? 'Incorrect email or password.' : 'We could not sign you in right now. Please try again.'));
        if (j.redirect_url) setTimeout(function () { window.location.href = j.redirect_url; }, 1500);
      })
      .catch(function () { busy(false); say('No connection. Please check your internet and try again.'); });
  });
})();
</script>
<?php if (!empty($o['script'])): ?>
<script>
<?= $o['script'] ?>
</script>
<?php endif; ?>
</body>
</html>
<?php
    }
}
