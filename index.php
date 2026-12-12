<?php
declare(strict_types=1);

/**
 * Demo landing page.
 * Welcomes visitors and lets them pick which Rinda AMS portal to explore.
 * Self-contained: no database or session needed.
 *
 * If SCHOOL_WEBSITE is set in .env (e.g. https://myschool.com), visitors who
 * open the bare portal address are sent to the school's website instead.
 * The portals themselves (/parent/, /staffs/, /application/ ...) are unaffected.
 */

$envFile = __DIR__ . '/.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if (strncmp($line, 'SCHOOL_WEBSITE=', 15) !== 0) {
            continue;
        }
        $site = trim(substr($line, 15), " \t\"'");
        if (preg_match('#^https?://[^\s/?\#]+(/[^\s]*)?$#i', $site)) {
            header('Location: ' . $site, true, 302);
            exit;
        }
    }
}

$portals = [
    [
        'title' => 'Super Admin',
        'tag'   => 'Full control',
        'desc'  => 'Academics, assessments, administration, HR, e-learning, messages and the school shop, all in one place.',
        'href'  => 'super-admin/login.php',
        'icon'  => '<path d="M12 2l8 4v6c0 5-3.5 9-8 10-4.5-1-8-5-8-10V6l8-4z"/><path d="M9 12l2 2 4-4"/>',
        'accent'=> 'blue',
    ],
    [
        'title' => 'School Admin',
        'tag'   => 'Day-to-day running',
        'desc'  => 'Manage classes, students, subjects, curriculum and assessments for the school.',
        'href'  => 'admin/login.php',
        'icon'  => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'accent'=> 'indigo',
    ],
    [
        'title' => 'Staff & Teachers',
        'tag'   => 'Classroom tools',
        'desc'  => 'Record assessments, enter marks and remarks, and work with assigned classes and subjects.',
        'href'  => 'staffs/login.php',
        'icon'  => '<path d="M2 7l10-4 10 4-10 4L2 7z"/><path d="M6 9v5c0 1.7 2.7 3 6 3s6-1.3 6-3V9"/><path d="M22 7v6"/>',
        'accent'=> 'green',
    ],
    [
        'title' => 'Admissions',
        'tag'   => 'For applicants',
        'desc'  => 'Start a new admission application, upload documents and check application status.',
        'href'  => 'application/index.php',
        'icon'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 15h6M12 12v6"/>',
        'accent'=> 'amber',
    ],
    [
        'title' => 'Parents',
        'tag'   => 'Families',
        'desc'  => 'Follow your children\'s results, pay invoices, and subscribe to meals, shuttle and special programmes.',
        'href'  => 'parent/login.php',
        'icon'  => '<circle cx="9" cy="7" r="3"/><path d="M3 21v-1a6 6 0 0 1 12 0v1"/><circle cx="17" cy="9" r="2.5"/><path d="M16 21v-1a5 5 0 0 1 5-5"/>',
        'accent'=> 'rose',
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Rinda AMS Demo</title>
  <meta name="description" content="Explore the Rinda AMS school management demo. Choose a portal to get started.">
  <link rel="icon" href="logo.jpg">
  <style>
    :root {
      --bg: #f5f7fb;
      --surface: #ffffff;
      --text: #1f2937;
      --muted: #6b7280;
      --border: #e5e7eb;
      --primary: #1b68ff;
      --primary-soft: #e8f0ff;
      --shadow: 0 1px 2px rgba(16, 24, 40, .05), 0 4px 16px rgba(16, 24, 40, .06);
      --blue: #1b68ff;   --blue-soft: #e8f0ff;
      --indigo: #5b5bd6; --indigo-soft: #eeedfc;
      --green: #16a34a;  --green-soft: #e7f6ec;
      --amber: #d97706;  --amber-soft: #fdf2e2;
      --gray: #6b7280;   --gray-soft: #f0f1f3;
      --rose: #e11d48;   --rose-soft: #fde8ec;
    }
    @media (prefers-color-scheme: dark) {
      :root {
        --bg: #0f1420;
        --surface: #171d2b;
        --text: #e5e7eb;
        --muted: #9aa3b2;
        --border: #263043;
        --primary-soft: #1a2846;
        --shadow: 0 1px 2px rgba(0, 0, 0, .3), 0 4px 16px rgba(0, 0, 0, .25);
        --blue: #5b8dff;   --blue-soft: #1a2846;
        --indigo: #8f8cf0; --indigo-soft: #24233f;
        --green: #4ade80;  --green-soft: #15291d;
        --amber: #fbbf24;  --amber-soft: #2d2412;
        --gray: #9aa3b2;   --gray-soft: #222a38;
        --rose: #fb7185;   --rose-soft: #2f1820;
      }
    }

    * { box-sizing: border-box; }
    html, body { margin: 0; }
    body {
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      background: var(--bg);
      color: var(--text);
      line-height: 1.5;
      -webkit-font-smoothing: antialiased;
    }
    a { color: inherit; }

    .wrap { max-width: 1080px; margin: 0 auto; padding: 0 16px; }

    header.top { padding: 20px 0; }
    .brand { display: flex; align-items: center; gap: 10px; font-weight: 600; text-decoration: none; }
    .brand img { width: 36px; height: 36px; border-radius: 8px; object-fit: cover; }

    .hero { padding: 40px 0 32px; max-width: 680px; }
    .badge {
      display: inline-block; font-size: 12px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase;
      color: var(--primary); background: var(--primary-soft); padding: 4px 10px; border-radius: 999px;
    }
    .hero h1 { font-size: clamp(28px, 5vw, 40px); line-height: 1.15; margin: 14px 0 12px; letter-spacing: -.02em; }
    .hero p { font-size: 17px; color: var(--muted); margin: 0; }

    .section-label { font-size: 13px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; margin: 8px 0 14px; }

    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px; }

    .card {
      position: relative; display: flex; flex-direction: column; gap: 10px;
      background: var(--surface); border: 1px solid var(--border); border-radius: 12px;
      padding: 22px; box-shadow: var(--shadow); text-decoration: none;
      transition: transform .15s ease, border-color .15s ease;
    }
    a.card:hover { transform: translateY(-2px); border-color: var(--accent); }
    a.card:focus-visible { outline: 3px solid var(--accent); outline-offset: 2px; }
    .card.disabled { opacity: .7; }

    .card-head { display: flex; align-items: center; gap: 12px; }
    .icon {
      width: 44px; height: 44px; border-radius: 10px; flex: none;
      display: grid; place-items: center; background: var(--accent-soft); color: var(--accent);
    }
    .icon svg { width: 22px; height: 22px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    .card h2 { font-size: 18px; margin: 0; }
    .tag { font-size: 12px; color: var(--accent); font-weight: 600; }
    .card p { margin: 0; color: var(--muted); font-size: 15px; flex: 1; }
    .cta { font-size: 14px; font-weight: 600; color: var(--accent); display: inline-flex; align-items: center; gap: 6px; }
    a.card:hover .cta span { transform: translateX(3px); }
    .cta span { transition: transform .15s ease; }

    .accent-blue   { --accent: var(--blue);   --accent-soft: var(--blue-soft); }
    .accent-indigo { --accent: var(--indigo); --accent-soft: var(--indigo-soft); }
    .accent-green  { --accent: var(--green);  --accent-soft: var(--green-soft); }
    .accent-amber  { --accent: var(--amber);  --accent-soft: var(--amber-soft); }
    .accent-rose   { --accent: var(--rose);   --accent-soft: var(--rose-soft); }
    .accent-gray   { --accent: var(--gray);   --accent-soft: var(--gray-soft); }

    .note {
      margin: 28px 0 0; padding: 16px 18px; border-radius: 12px;
      background: var(--surface); border: 1px dashed var(--border); color: var(--muted); font-size: 14px;
    }
    .note a { color: var(--primary); font-weight: 600; }

    footer { padding: 36px 0 28px; color: var(--muted); font-size: 13px; }

    @media (max-width: 480px) {
      .hero { padding: 24px 0 20px; }
      .grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <header class="top">
    <div class="wrap">
      <a class="brand" href="./">
        <img src="logo.jpg" alt="">
        <span>Rinda AMS</span>
      </a>
    </div>
  </header>

  <main class="wrap">
    <section class="hero">
      <span class="badge">Live demo</span>
      <h1>Welcome to the Rinda AMS demo</h1>
      <p>
        Rinda AMS is a complete school management system. Pick a portal below to see the
        school from that person's point of view.
      </p>
    </section>

    <p class="section-label">Choose a dashboard to explore</p>

    <div class="grid">
      <?php foreach ($portals as $p):
        $cls = 'card accent-' . $p['accent'] . ($p['href'] ? '' : ' disabled');
        $tagOpen  = $p['href'] ? '<a class="' . $cls . '" href="' . htmlspecialchars($p['href'], ENT_QUOTES, 'UTF-8') . '">' : '<div class="' . $cls . '" aria-disabled="true">';
        $tagClose = $p['href'] ? '</a>' : '</div>';
      ?>
        <?= $tagOpen ?>
          <div class="card-head">
            <div class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $p['icon'] ?></svg></div>
            <div>
              <h2><?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?></h2>
              <div class="tag"><?= htmlspecialchars($p['tag'], ENT_QUOTES, 'UTF-8') ?></div>
            </div>
          </div>
          <p><?= htmlspecialchars($p['desc'], ENT_QUOTES, 'UTF-8') ?></p>
          <?php if ($p['href']): ?>
            <div class="cta">Open dashboard <span aria-hidden="true">&rarr;</span></div>
          <?php endif; ?>
        <?= $tagClose ?>
      <?php endforeach; ?>
    </div>

    <div class="note">
      Each portal asks you to sign in first. Brand-new install with no accounts yet?
      <a href="signup/">Create the first super admin account</a> to get started.
    </div>
  </main>

  <footer>
    <div class="wrap">&copy; <?= date('Y') ?> Rinda AMS &middot; Demo environment</div>
  </footer>
</body>
</html>
