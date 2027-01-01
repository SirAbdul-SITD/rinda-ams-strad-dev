<?php
/**
 * Printable fee receipt for a fees_invoices row that has money paid against it.
 * Used by super-admin/administration/receipt.php and parent/dashboard/receipt.php, and with a school service
 * (service_receipt() in includes/service-pay.php) by the service-receipt.php beside each of them.
 *
 *   $inv = fee_receipt_load($pdo, $invoiceId);           // null if not found
 *   fee_receipt_render($inv, $SCH, '../assets/images/logo.jpg', 'invoices.php');
 */

if (!function_exists('fee_receipt_load')) {
    define('FEE_RECEIPT_TERMS', [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term']);

    function fee_receipt_load(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare("SELECT i.*, i.`updated_ on` AS updated_on, s.firstName, s.lastName, s.admission_no, c.class
            FROM fees_invoices i
            INNER JOIN students s ON s.id = i.student_id
            LEFT JOIN classes c ON c.id = i.class_id
            WHERE i.id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        // Payment history (instalments), when the school has recorded any.
        require_once __DIR__ . '/fee-ledger.php';
        try {
            $row['_payments'] = array_values(array_filter(fee_payments_for($pdo, (int) $row['id']), fn($p) => empty($p['voided_at'])));
            $row['_charges'] = fee_charges_for($pdo, (int) $row['id']);
        } catch (Throwable $e) {
            $row['_payments'] = [];
            $row['_charges'] = [];
        }
        return $row;
    }

    /** True when the invoice has a payment recorded, so a receipt makes sense. */
    function fee_receipt_available(array $inv): bool
    {
        $paid = (float) ($inv['paid_amount'] ?? 0);
        $status = (string) ($inv['status'] ?? '');
        return $paid > 0 || $status === 'Paid';
    }

    function fee_receipt_number(array $inv): string
    {
        return $inv['number'] ?? 'RCT-' . str_pad((string) (int) $inv['id'], 6, '0', STR_PAD_LEFT);
    }

    function fee_receipt_render(array $inv, array $SCH, string $logoUrl, string $backUrl): void
    {
        $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $naira = static fn($v) => '&#8358;' . number_format((float) $v, 2);
        $amount = (float) $inv['amount'];
        $status = (string) $inv['status'];
        $paid = (float) ($inv['paid_amount'] ?? 0);
        if ($status === 'Paid' && $paid <= 0) {
            $paid = $amount;
        }
        $settled = in_array($status, ['Paid', 'Paid (Discounted)'], true);
        $balance = $settled ? 0.0 : max(0.0, $amount - $paid);
        $discount = $status === 'Paid (Discounted)' ? max(0.0, $amount - $paid) : 0.0;
        $date = !empty($inv['updated_on']) ? date('j F Y', strtotime((string) $inv['updated_on'])) : date('j F Y');
        $term = FEE_RECEIPT_TERMS[(int) $inv['term']] ?? '';
        $student = trim($inv['firstName'] . ' ' . $inv['lastName']);
        $statusLabel = $status === 'Paid' ? 'Paid in full' : ($balance <= 0 && !$settled ? 'Paid in full' : $status);
        ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Receipt <?= $h(fee_receipt_number($inv)) ?> &middot; <?= $h($SCH['name']) ?></title>
  <link rel="icon" href="<?= $h($logoUrl) ?>">
  <style>
    :root { --ink:#1f2937; --muted:#6b7280; --line:#e5e7eb; --brand:#1b68ff; --ok:#15803d; }
    * { box-sizing: border-box; }
    body { margin:0; background:#f3f4f6; color:var(--ink); font:14px/1.5 -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
    .bar { max-width:760px; margin:16px auto 0; padding:0 16px; display:flex; gap:8px; justify-content:flex-end; }
    .bar a, .bar button { font:inherit; padding:8px 14px; border-radius:6px; border:1px solid var(--line); background:#fff; color:var(--ink); text-decoration:none; cursor:pointer; }
    .bar button { background:var(--brand); border-color:var(--brand); color:#fff; }
    .sheet { max-width:760px; margin:12px auto 24px; background:#fff; padding:36px 40px; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,.08); position:relative; overflow:hidden; }
    .head { display:flex; gap:16px; align-items:center; border-bottom:2px solid var(--ink); padding-bottom:16px; }
    .head img { width:72px; height:72px; object-fit:contain; }
    .head h1 { margin:0; font-size:22px; }
    .head p { margin:2px 0 0; color:var(--muted); font-size:13px; }
    .title { display:flex; justify-content:space-between; align-items:flex-end; margin:24px 0 16px; flex-wrap:wrap; gap:8px; }
    .title h2 { margin:0; letter-spacing:.08em; font-size:18px; }
    .meta { text-align:right; font-size:13px; color:var(--muted); }
    .meta strong { color:var(--ink); }
    table { width:100%; border-collapse:collapse; }
    .info td { padding:4px 0; vertical-align:top; }
    .info td:first-child { color:var(--muted); width:38%; }
    .items { margin-top:20px; }
    .items th, .items td { padding:10px 8px; border-bottom:1px solid var(--line); text-align:left; }
    .items th { background:#f9fafb; font-size:12px; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); }
    .items td.n, .items th.n { text-align:right; white-space:nowrap; }
    .items tr.total td { font-weight:700; border-bottom:2px solid var(--ink); }
    .stamp { position:absolute; right:56px; top:300px; transform:rotate(-12deg); border:3px solid var(--ok); color:var(--ok); padding:6px 14px; font-weight:800; letter-spacing:.1em; border-radius:6px; opacity:.8; }
    .stamp.part { border-color:#b45309; color:#b45309; }
    .foot { margin-top:28px; display:flex; justify-content:space-between; gap:24px; flex-wrap:wrap; font-size:13px; color:var(--muted); }
    .sign { min-width:200px; text-align:center; }
    .sign div { border-top:1px solid var(--ink); margin-top:40px; padding-top:4px; }
    @media (max-width:600px) { .sheet { padding:20px 16px; } .stamp { position:static; display:inline-block; transform:none; margin-top:8px; } .meta { text-align:left; } }
    @media print {
      body { background:#fff; }
      .bar { display:none; }
      .sheet { box-shadow:none; margin:0; max-width:none; padding:0; }
      @page { margin:16mm; }
    }
  </style>
<?php require_once __DIR__ . '/paper-script.php'; echo paper_script(); ?>
</head>
<body>
  <div class="bar">
    <a href="<?= $h($backUrl) ?>">&larr; Back</a>
    <button type="button" onclick="window.print()">Print / Save as PDF</button>
  </div>
  <div class="sheet">
    <div class="head">
      <img src="<?= $h($logoUrl) ?>" alt="">
      <div>
        <h1><?= $h($SCH['name']) ?></h1>
        <?php if (trim((string) $SCH['address']) !== ''): ?><p><?= $h($SCH['address']) ?></p><?php endif; ?>
        <p><?= $h($SCH['email']) ?></p>
      </div>
    </div>

    <div class="title">
      <h2>PAYMENT RECEIPT</h2>
      <div class="meta">
        Receipt no. <strong><?= $h(fee_receipt_number($inv)) ?></strong><br>
        <?php if ((string) $inv['invoice_ref'] !== ''): ?>Invoice ref. <strong><?= $h($inv['invoice_ref']) ?></strong><br><?php endif; ?>
        Date <strong><?= $h($date) ?></strong>
      </div>
    </div>
    <div class="stamp<?= $balance > 0 ? ' part' : '' ?>"><?= $balance > 0 ? 'PART PAYMENT' : 'PAID' ?></div>

    <table class="info">
      <tr><td>Received from (student)</td><td><strong><?= $h($student) ?></strong></td></tr>
      <tr><td>Admission no.</td><td><?= $h($inv['admission_no'] ?: '—') ?></td></tr>
      <tr><td>Class</td><td><?= $h($inv['class'] ?: '—') ?></td></tr>
      <tr><td>Session / term</td><td><?= $h($inv['session']) ?><?= $term !== '' ? ' &middot; ' . $h($term) : '' ?></td></tr>
    </table>

    <table class="items">
      <thead><tr><th>Description</th><th class="n">Amount</th></tr></thead>
      <tbody>
        <tr><td><?= $h($inv['type']) ?><?= trim((string) $inv['validity']) !== '' ? ' <span style="color:#6b7280">(' . $h($inv['validity']) . ')</span>' : '' ?></td>
          <td class="n"><?= $naira(!empty($inv['_charges']) ? $inv['_charges'][0]['amount_before'] : $amount) ?></td></tr>
        <?php foreach ($inv['_charges'] ?? [] as $c): $ca = (float) $c['added_amount']; ?>
          <tr><td style="color:#6b7280"><?= $ca < 0 ? 'Discount' : 'Extra charge' ?><?= $c['reason'] !== '' ? ': ' . $h($c['reason']) : '' ?></td>
            <td class="n"><?= $ca < 0 ? '&minus;' . $naira(-$ca) : '+' . $naira($ca) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!empty($inv['_charges'])): ?>
          <tr><td><strong>Total due</strong></td><td class="n"><strong><?= $naira($amount) ?></strong></td></tr>
        <?php endif; ?>
        <?php if ($discount > 0): ?>
          <tr><td>Discount approved</td><td class="n">&minus;<?= $naira($discount) ?></td></tr>
        <?php endif; ?>
        <?php if (!empty($inv['_payments'])):
            $earlier = round((float) ($inv['paid_amount'] ?? 0) - array_sum(array_map(fn($p) => (float) $p['amount'], $inv['_payments'])), 2); ?>
          <?php if ($earlier > 0.004): ?>
            <tr><td style="color:#6b7280">Paid earlier</td><td class="n"><?= $naira($earlier) ?></td></tr>
          <?php endif; ?>
          <?php foreach ($inv['_payments'] as $p): ?>
            <tr><td style="color:#6b7280">Payment<?= $p['paid_on'] ? ' ' . $h(date('j M Y', strtotime((string) $p['paid_on']))) : '' ?><?= $p['method'] !== '' ? ' &middot; ' . $h($p['method']) : '' ?><?= $p['reference'] !== '' ? ' &middot; ref ' . $h($p['reference']) : '' ?></td>
              <td class="n"><?= $naira($p['amount']) ?></td></tr>
          <?php endforeach; ?>
          <?php if ($earlier < -0.004): /* the paid amount was corrected by hand after these payments */ ?>
            <tr><td style="color:#6b7280">Correction by the school</td><td class="n">&minus;<?= $naira(-$earlier) ?></td></tr>
          <?php endif; ?>
        <?php endif; ?>
        <tr class="total"><td>Amount paid</td><td class="n"><?= $naira($paid) ?></td></tr>
        <tr><td>Balance outstanding</td><td class="n"><?= $naira($balance) ?></td></tr>
        <tr><td>Status</td><td class="n"><?= $h($statusLabel) ?></td></tr>
      </tbody>
    </table>

    <div class="foot">
      <div>
        <?php if ($balance > 0): ?>
          Please pay the balance of <?= $naira($balance) ?> to <?= $h($SCH['bank_sentence']) ?>.<br>
        <?php endif; ?>
        Thank you for your payment.<br>
        This receipt was generated by the school's records system.
      </div>
      <div class="sign"><div>Bursar / Accounts</div></div>
    </div>
  </div>
</body>
</html>
        <?php
    }
}
