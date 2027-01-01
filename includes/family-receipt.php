<?php
/**
 * Printable receipt of one family payment (includes/fee-pay.php), in the style of fee-receipt.php.
 * Used by super-admin/administration/family-receipt.php and parent/dashboard/family-receipt.php.
 *
 *   $g = fee_family_load($pdo, $id);
 *   family_receipt_render($g, $SCH, $logoUrl, $backUrl, ['notice' => 'Saved.', 'bar' => $html, 'below' => $html]);
 *
 * A part that was cancelled later is crossed out and not counted.
 */
require_once __DIR__ . '/fee-pay.php';

if (!function_exists('family_receipt_render')) {
    /** The parent's list of these receipts (Fees), or '' when there is none. $student: only payments that include this child. */
    function family_receipt_list(PDO $pdo, int $parentId, int $student = 0): string
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $rows = '';
        $kids = array_keys(fee_family_children($pdo, $parentId));
        foreach (fee_family_list($pdo, ['parent' => $parentId]) as $g) {
            $of = array_map('intval', array_column($g['lines'], 'student_id'));
            if ($student && !in_array($student, $of, true)) {
                continue;
            }
            $names = fee_join_names(array_map(static fn($l) => in_array((int) $l['student_id'], $kids, true) ? $l['student_name'] : '', $g['lines']));
            $state = $g['counts'] <= 0 ? '<span class="badge badge-danger">Cancelled</span>' : ((float) $g['amount'] - $g['counts'] > 0.004 ? '<span class="badge badge-warning">Partly cancelled</span>' : '');
            $rows .= '<a href="family-receipt.php?id=' . (int) $g['id'] . ($student ? '&amp;from=' . $student : '') . '"><span class="row-ico"><i class="fe fe-file-text" aria-hidden="true"></i></span><span class="row-main"><strong>'
                . $h(date('j M Y', strtotime((string) $g['paid_on']))) . ' ' . $state . '</strong><small>' . ($names !== '' ? 'For ' . $h($names) . ', ' : '') . $h($g['method']) . '</small></span><span class="row-end"><strong>'
                . $h(fee_money($g['amount'])) . '</strong></span><i class="fe fe-chevron-right text-muted" aria-hidden="true"></i></a>';
        }
        return $rows === '' ? '' : '<section class="block" id="familyReceipts"><header class="block-head"><div><h2>Family receipts</h2><p>One receipt for everything you paid at once.</p></div></header><div class="rows">' . $rows . '</div></section>';
    }

    /** $opt: notice (a sentence on top), bar and below (HTML for the school's own buttons), hide (ids of students whose name is not shown). */
    function family_receipt_render(array $g, array $SCH, string $logoUrl, string $backUrl, array $opt = []): void
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $no = fee_family_number((int) $g['id']);
        $kids = [];
        foreach ($g['lines'] as $l) {
            $kids[(int) $l['student_id']][] = $l;
        }
        $cancelled = (float) $g['amount'] - (float) $g['counts'];
        $all = $g['counts'] <= 0;
        $stamp = $all ? ['CANCELLED', 'bad'] : ($cancelled > 0.004 ? ['PARTLY CANCELLED', 'part'] : ['RECEIVED', '']);
        ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">
  <title>Receipt <?= $h($no) ?> &middot; <?= $h($SCH['name']) ?></title>
  <link rel="icon" href="<?= $h($logoUrl) ?>">
  <style>
    :root { --ink:#1f2937; --muted:#5b6472; --line:#e5e7eb; --brand:#1b68ff; --ok:#15803d; --bad:#b91c1c; }
    * { box-sizing: border-box; }
    body { margin:0; background:#f3f4f6; color:var(--ink); font:14px/1.5 -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
    .bar { max-width:760px; margin:16px auto 0; padding:0 16px; display:flex; flex-wrap:wrap; gap:8px; justify-content:flex-end; }
    .bar a:first-child { margin-right:auto; }
    .btn { font:inherit; min-height:44px; display:inline-flex; align-items:center; padding:8px 14px; border-radius:6px; border:1px solid var(--line); background:#fff; color:var(--ink); text-decoration:none; cursor:pointer; }
    .btn.main { background:var(--brand); border-color:var(--brand); color:#fff; }
    .btn.bad { background:var(--bad); border-color:var(--bad); color:#fff; }
    .say, .under { max-width:760px; margin:12px auto 0; padding:12px 16px; border-radius:8px; background:#dcfce7; color:#14532d; }
    .say.error { background:#fee2e2; color:#7f1d1d; }
    .under { margin-bottom:32px; background:#fff; color:var(--ink); box-shadow:0 1px 3px rgba(0,0,0,.08); }
    .under summary { cursor:pointer; min-height:44px; display:flex; align-items:center; color:var(--bad); font-weight:600; }
    .under label { display:block; margin:12px 0 4px; }
    .under textarea { width:100%; font:inherit; font-size:16px; padding:10px; border:1px solid #9ca3af; border-radius:6px; }
    .under .tick { display:flex; gap:10px; align-items:center; min-height:44px; margin:4px 0; }
    .under .tick input { width:20px; height:20px; }
    .sheet { max-width:760px; margin:12px auto 24px; background:#fff; padding:36px 40px; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,.08); }
    .head { display:flex; gap:16px; align-items:center; border-bottom:2px solid var(--ink); padding-bottom:16px; }
    .head img { width:72px; height:72px; object-fit:contain; }
    .head h1 { margin:0; font-size:22px; }
    .head p { margin:2px 0 0; color:var(--muted); font-size:13px; }
    .title { display:flex; justify-content:space-between; align-items:flex-start; margin:24px 0 16px; flex-wrap:wrap; gap:8px; }
    .title h2 { margin:0 0 8px; letter-spacing:.08em; font-size:18px; }
    .meta { text-align:right; font-size:13px; color:var(--muted); }
    .meta strong { color:var(--ink); }
    table { width:100%; border-collapse:collapse; }
    .info td { padding:4px 0; vertical-align:top; overflow-wrap:anywhere; }
    .info td:first-child { color:var(--muted); width:38%; }
    .items { margin-top:20px; }
    .items th, .items td { padding:10px 8px; border-bottom:1px solid var(--line); text-align:left; vertical-align:top; }
    .items thead th { background:#f9fafb; font-size:12px; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); }
    .items tbody th { padding-top:18px; font-size:15px; }
    .items tbody th small { font-weight:400; color:var(--muted); }
    .items .n { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
    .items tr.total td { font-weight:700; border-bottom:2px solid var(--ink); font-size:16px; }
    .items small { color:var(--muted); display:block; }
    .items tr.off del { color:var(--muted); }
    .items tr.off small.why { color:var(--bad); }
    .items tr { break-inside:avoid; }
    .stamp { display:inline-block; border:3px solid var(--ok); color:var(--ok); padding:4px 12px; font-weight:800; letter-spacing:.1em; border-radius:6px; }
    .stamp.part { border-color:#b45309; color:#b45309; }
    .stamp.bad { border-color:var(--bad); color:var(--bad); }
    .foot { margin-top:28px; display:flex; justify-content:space-between; gap:24px; flex-wrap:wrap; font-size:13px; color:var(--muted); }
    .sign { min-width:200px; text-align:center; }
    .sign div { border-top:1px solid var(--ink); margin-top:40px; padding-top:4px; }
    @media (max-width:600px) { .sheet { padding:20px 16px; border-radius:0; } .say, .under { border-radius:0; } .meta { text-align:left; } .items th, .items td { padding:10px 4px; } .items .n { font-size:13px; } }
    @media print {
      body { background:#fff; }
      .bar, .say, .under { display:none; }
      .sheet { box-shadow:none; margin:0; max-width:none; padding:0; }
      @page { margin:16mm; }
    }
  </style>
<?php require_once __DIR__ . '/paper-script.php'; echo paper_script(); ?>
</head>
<body>
  <nav class="bar">
    <a class="btn" href="<?= $h($backUrl) ?>">&larr; Back</a>
    <?= $opt['bar'] ?? '' ?>
    <button class="btn main" type="button" onclick="window.print()">Print / Save as PDF</button>
  </nav>
  <?php if (($opt['notice'] ?? '') !== ''): ?><div class="say<?= !empty($opt['error']) ? ' error' : '' ?>" role="<?= !empty($opt['error']) ? 'alert' : 'status' ?>"><?= $h($opt['notice']) ?></div><?php endif; ?>
  <main class="sheet">
    <div class="head">
      <img src="<?= $h($logoUrl) ?>" alt="">
      <div>
        <h1><?= $h($SCH['name']) ?></h1>
        <?php if (trim((string) $SCH['address']) !== ''): ?><p><?= $h($SCH['address']) ?></p><?php endif; ?>
        <p><?= $h($SCH['email']) ?></p>
      </div>
    </div>

    <div class="title">
      <div><h2>FAMILY RECEIPT</h2><span class="stamp <?= $stamp[1] ?>"><?= $stamp[0] ?></span></div>
      <div class="meta">
        Receipt no. <strong><?= $h($no) ?></strong><br>
        Date paid <strong><?= $h(date('j M Y', strtotime((string) $g['paid_on']))) ?></strong>
      </div>
    </div>

    <table class="info">
      <tr><td><?= $g['parent_id'] ? 'Received from' : 'Received for' ?></td><td><strong><?= $h($g['payer_name']) ?></strong></td></tr>
      <tr><td>How it was paid</td><td><?= $h($g['method']) ?></td></tr>
      <?php if ($g['reference'] !== ''): ?><tr><td>Reference</td><td><?= $h($g['reference']) ?></td></tr><?php endif; ?>
      <?php if ($g['note'] !== ''): ?><tr><td>Note</td><td><?= $h($g['note']) ?></td></tr><?php endif; ?>
      <tr><td>Recorded</td><td><?= $h(date('j M Y', strtotime((string) $g['created_at']))) ?><?= $g['recorded_by_name'] !== '' ? ' by ' . $h($g['recorded_by_name']) : '' ?></td></tr>
    </table>

    <table class="items">
      <thead><tr><th>Fee</th><th class="n">Paid</th><th class="n">Balance after</th></tr></thead>
      <tbody>
        <?php foreach ($kids as $id => $lines): ?>
          <tr><th colspan="3" scope="colgroup"><?= in_array($id, $opt['hide'] ?? [], true) ? 'A child no longer on your account' : $h($lines[0]['student_name']) . ($lines[0]['class_name'] !== '' ? ' <small style="display:inline">' . $h($lines[0]['class_name']) . '</small>' : '') ?></th></tr>
          <?php foreach ($lines as $l): $off = $l['void']; ?>
            <tr<?= $off ? ' class="off"' : '' ?>>
              <td><?= $off ? '<del>' . $h($l['label']) . '</del>' : $h($l['label']) ?><small><?= $h(fee_term_words($l['session'] . '|' . $l['term'])) ?></small>
                <?php if ($off): ?><small class="why">Cancelled<?= $off['at'] ? ' ' . $h(date('j M Y', strtotime((string) $off['at']))) : '' ?><?= $off['why'] !== '' ? ': ' . $h($off['why']) : '' ?></small><?php endif; ?></td>
              <td class="n"><?= $off ? '<del>' . $h(fee_money($l['amount'])) . '</del>' : $h(fee_money($l['amount'])) ?></td>
              <td class="n"><?= $off ? '&mdash;' : ((float) $l['balance_after'] > 0 ? $h(fee_money($l['balance_after'])) : 'Fully paid') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endforeach; ?>
        <?php if ($cancelled > 0.004): ?>
          <tr><td>Sum received</td><td class="n"><?= $h(fee_money($g['amount'])) ?></td><td></td></tr>
          <tr><td>Cancelled later</td><td class="n">&minus;<?= $h(fee_money($cancelled)) ?></td><td></td></tr>
        <?php endif; ?>
        <tr class="total"><td>Total paid</td><td class="n"><?= $h(fee_money($g['counts'])) ?></td><td></td></tr>
      </tbody>
    </table>

    <div class="foot">
      <div>
        <?php if ($all): ?>This payment was cancelled by the school, so it no longer counts.<br>
        <?php elseif ($cancelled <= 0.004 && $g['owed_after'] !== null): ?>
          <?= (float) $g['owed_after'] > 0 ? 'Left to pay for the family on that day: <strong>' . $h(fee_money($g['owed_after'])) . '</strong>.' : 'Nothing was left to pay on that day.' ?><br>
          Thank you for your payment.<br>
        <?php endif; ?>
        This receipt was generated by the school's records system.
      </div>
      <div class="sign"><div>Bursar / Accounts</div></div>
    </div>
  </main>
  <?= $opt['below'] ?? '' ?>
</body>
</html>
        <?php
    }
}
