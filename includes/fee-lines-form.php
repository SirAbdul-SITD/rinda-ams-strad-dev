<?php
/**
 * The part of a form where one sum is shared over the open fees of a family: the lines, their look and their script.
 * Used by Family payment and Payment slips. The page has a form #familyForm with the fields #sum, #fpAll, #fpAgain, #fpState.
 *
 *   $lines = fee_open_lines(...);                          a line with 'first' => true is paid before the others
 *   $typed = fee_lines_share($lines, 150000.0);            ['invoice-12' => '105000', ...] to fill the lines with
 *   [$typed, $send, $error] = fee_lines_read($_POST['line'] ?? null);   $send is what fee_family_pay() takes
 */
require_once __DIR__ . '/fee-family.php';

if (!function_exists('fee_lines_rows')) {
    /** What was typed in the lines: [as typed, ready for fee_family_pay(), what is wrong or '']. */
    function fee_lines_read($raw): array
    {
        $typed = array_filter(is_array($raw) ? $raw : [], static fn($v) => is_string($v) && trim($v) !== '');
        $send = [];
        $error = '';
        foreach ($typed as $k => $v) {
            $amount = fee_typed_amount($v);
            [$kind, $id] = explode('-', (string) $k) + ['', 0];
            if ($amount === null) {
                $error = $error ?: '"' . mb_substr($v, 0, 20) . '" is not an amount. Type numbers only, like 25000.';
            }
            $send[] = ['kind' => $kind, 'id' => (int) $id, 'amount' => (float) $amount];
        }
        return [$typed, $send, $error];
    }

    /** The sum shared over the lines: those marked 'first', then the others, each time the oldest first. */
    function fee_lines_share(array $lines, float $sum): array
    {
        $out = [];
        foreach ([true, false] as $first) {
            $some = array_filter($lines, static fn($l) => !empty($l['first']) === $first);
            foreach (fee_family_spread($some, $sum) as $i => $v) {
                if ($i === 'left') {
                    $sum = $v;
                } elseif ($v > 0) {
                    $out[$lines[$i]['kind'] . '-' . $lines[$i]['id']] = number_format($v, fmod($v, 1) ? 2 : 0, '.', '');
                }
            }
        }
        return $out;
    }

    /** The lines, under a heading for each term. */
    function fee_lines_rows(array $lines, array $typed): string
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $terms = [];
        foreach ($lines as $l) {
            $terms[$l['session'] . '|' . $l['term']][] = $l;
        }
        $out = '';
        foreach ($terms as $t => $list) {
            $term = fee_term_words((string) $t);
            $out .= '<div class="block-head"><h3>' . $h($term) . '</h3><p>' . $h(fee_money(array_sum(array_column($list, 'owed')))) . ' owed</p></div><div class="rows">';
            foreach ($list as $l) {
                $k = $h($l['kind'] . '-' . $l['id']);
                $was = (string) ($typed[$l['kind'] . '-' . $l['id']] ?? '');
                $owed = number_format($l['owed'], 2, '.', '');
                $service = $l['kind'] !== 'invoice';
                $out .= '<div class="fp-line" data-owed="' . $owed . '" data-kind="' . ($service ? 'service' : 'invoice') . '"' . (!empty($l['first']) ? ' data-first' : '') . '>'
                    . '<span class="row-main"><strong>' . $h($l['label']) . '</strong><small>' . $h($l['student']) . ($l['status'] !== 1 ? ' (left)' : '') . '</small>'
                    . '<small>' . $h(fee_money($l['owed'])) . ' owed' . ($l['paid'] > 0 ? ' of ' . $h(fee_money($l['amount'])) : '') . '</small>'
                    . (!empty($l['first']) ? '<span class="badge badge-info mt-1">Chosen by the parent</span>' : '') . '</span><span class="fp-box">'
                    . ($service
                        ? '<label class="fp-tick" title="A school service can only be paid in full"><input type="checkbox" name="line[' . $k . ']" value="' . $owed . '"' . ($was !== '' ? ' checked' : '') . '> Pay in full</label>'
                        : '<input class="form-control" name="line[' . $k . ']" inputmode="decimal" autocomplete="off" maxlength="16" value="' . $h($was) . '" placeholder="0" aria-label="'
                            . $h('Amount for ' . $l['label'] . ', ' . $l['student'] . ', ' . $term) . '">')
                    . '</span></div>';
            }
            $out .= '</div>';
        }
        return $out;
    }

    function fee_lines_css(): string
    {
        return <<<'HTML'
<style>
  .fp-line .row-end { min-width: 7rem }
  .fp-line input.form-control { width: 9.5rem; text-align: right; font-variant-numeric: tabular-nums }
  .fp-line .fp-box { width: 9.5rem; display: flex; justify-content: flex-end }
  .fp-line label.fp-tick { display: inline-flex; align-items: center; gap: .5rem; min-height: 44px; margin: 0; cursor: pointer }
  .fp-line label.fp-tick input { width: 20px; height: 20px }
  .fp-line.is-paid { background: var(--accent-subtle) }
  .fp-state { flex: 1 1 100%; margin: 0; font-weight: 500 }
  .fp-fields { display: grid; gap: 0 1.5rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 15rem), 1fr)) }
  .fp-sum { font-size: 1.25rem; font-weight: 600; font-variant-numeric: tabular-nums }
  .fp-tel { display: inline-flex; align-items: center; min-height: 44px }
  @media screen and (min-width: 768px) { .fp-bar { position: sticky; bottom: 0; z-index: 5; background: var(--surface); padding-bottom: 1rem; align-items: center } .fp-state { flex: 1 1 auto } }
  @media (max-width: 767.98px) { .fp-line .row-main { flex: 1 1 9rem !important } .fp-line .row-end { display: none } }
</style>
HTML;
    }

    function fee_lines_js(): string
    {
        return <<<'HTML'
<script>
(function () {
  var form = document.getElementById('familyForm');
  if (!form) return;
  var sum = document.getElementById('sum'), state = document.getElementById('fpState'), save = document.getElementById('fpSave');
  var lines = [].map.call(form.querySelectorAll('.fp-line'), function (row) {
    return { row: row, input: row.querySelector('input'), service: row.dataset.kind === 'service', first: 'first' in row.dataset, owed: Math.round(parseFloat(row.dataset.owed) * 100) };
  });
  var owes = lines.reduce(function (n, l) { return n + l.owed; }, 0);
  // Money is counted in kobo, so that no part of a naira gets lost. null: not an amount.
  function kobo(text) {
    var t = String(text).replace(/[\s,₦]/g, '');
    if (t === '') return 0;
    return /^\d{1,10}(\.\d{1,2})?$/.test(t) ? Math.round(parseFloat(t) * 100) : null;
  }
  function plain(k) { return (k / 100).toLocaleString('en-NG', { minimumFractionDigits: k % 100 ? 2 : 0, maximumFractionDigits: 2 }); }
  function naira(k) { return '₦' + plain(k); }
  function amount(l) { return l.service ? (l.input.checked ? l.owed : 0) : kobo(l.input.value); }
  function share(left) {
    // What the parent chose first, then the rest; in each the invoices before the services. As fee_lines_share().
    [[true, false], [true, true], [false, false], [false, true]].forEach(function (turn) {
      var services = turn[1];
      lines.forEach(function (l) {
        if (l.first !== turn[0] || l.service !== services) return;
        var give = services ? (l.owed <= left ? l.owed : 0) : Math.min(l.owed, left);
        if (services) l.input.checked = give > 0; else l.input.value = give ? plain(give) : '';
        left -= give;
      });
    });
  }
  function show() {
    var got = kobo(sum.value), placed = 0, wrong = '';
    lines.forEach(function (l) {
      var a = amount(l), bad = a === null || a > l.owed;
      l.row.classList.toggle('is-paid', !bad && a > 0);
      l.input.classList.toggle('is-invalid', bad);
      if (a === null) wrong = 'One of the lines is not an amount.';
      else if (bad) wrong = 'One of the lines is more than is owed for it.';
      placed += a || 0;
    });
    var text;
    if (got === null) text = 'Type the sum in numbers, like 150000.';
    else if (!got) text = 'Type the sum received.';
    else if (got > owes) text = naira(got) + ' is more than this family owes (' + naira(owes) + '). Rinda cannot keep money for later.';
    else if (wrong) text = wrong;
    else if (placed > got) text = 'The lines are ' + naira(placed - got) + ' more than the sum received.';
    else if (placed < got) {
      var open = lines.some(function (l) { return !l.service && amount(l) < l.owed; });
      text = open ? naira(got - placed) + ' is not placed on a fee yet.'
        : naira(got - placed) + ' is left, and a school service can only be paid in full. Record ' + naira(placed) + ' now and the rest when it covers a service.';
    } else text = '';
    state.textContent = text || (naira(placed) + ' placed. ' + (owes > placed ? naira(owes - placed) + ' still owed after this.' : 'Everything is paid after this.'));
    state.style.color = text && got ? 'var(--bad-text, #b91c1c)' : '';
    return text;
  }
  sum.addEventListener('input', function () { var k = kobo(sum.value); if (k !== null && k <= owes) share(k); show(); });
  lines.forEach(function (l) { l.input.addEventListener(l.service ? 'change' : 'input', show); });
  document.getElementById('fpAgain').addEventListener('click', function () { share(Math.min(kobo(sum.value) || 0, owes)); show(); });
  document.getElementById('fpAll').addEventListener('click', function () { sum.value = plain(owes); share(owes); show(); });
  form.addEventListener('submit', function (e) {
    if (show()) {
      e.preventDefault(); e.stopImmediatePropagation();
      if (!kobo(sum.value)) sum.focus();
      state.scrollIntoView({ block: 'center' });
    }
  }, true);
  if (kobo(sum.value) && !lines.some(amount)) share(Math.min(kobo(sum.value), owes));
  show();
  var error = document.getElementById('fpError');
  if (error) error.scrollIntoView({ block: 'center' });
})();
</script>
HTML;
    }
}
