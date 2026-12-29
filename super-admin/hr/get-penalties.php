<?php
require_once '../settings.php';
require_once __DIR__ . '/../../includes/hr.php';

// Recent Penalties table: penalties recorded by hand plus lateness/absence taken
// from attendance, searched, sorted and paged here for DataTables.
ini_set('display_errors', 0);
header('Content-Type: application/json');

$draw = (int) ($_POST['draw'] ?? 1);
try {
    $start = max(0, (int) ($_POST['start'] ?? 0));
    $length = (int) ($_POST['length'] ?? 10);
    $search = trim((string) ($_POST['search']['value'] ?? ''));
    $orderCol = (int) ($_POST['order'][0]['column'] ?? 5);
    $orderDir = strtolower((string) ($_POST['order'][0]['dir'] ?? 'desc')) === 'asc' ? 1 : -1;

    $rows = hr_all_penalties($pdo);
    $total = count($rows);
    foreach ($rows as &$r) { // the word people see; the stored status stays
        $r['status_word'] = hr_penalty_word((string) $r['status']);
    }
    unset($r);

    if ($search !== '') {
        $rows = array_values(array_filter($rows, function ($r) use ($search) {
            foreach (['staff_name', 'department', 'type', 'description', 'status_word', 'date'] as $k) {
                $at = stripos((string) ($r[$k] ?? ''), $search);
                if ($k === 'status_word' ? $at === 0 : $at !== false) { // "settled" must not find "Not settled"
                    return true;
                }
            }
            return false;
        }));
    }

    $keys = ['staff_name', 'department', 'type', 'description', 'amount', 'date', 'status_word'];
    $key = $keys[$orderCol] ?? 'date';
    usort($rows, function ($a, $b) use ($key, $orderDir) {
        $c = $key === 'amount'
            ? ((float) $a['amount'] <=> (float) $b['amount'])
            : strcasecmp((string) ($a[$key] ?? ''), (string) ($b[$key] ?? ''));
        if ($c === 0) {
            $c = strcmp((string) $a['date'], (string) $b['date']);
        }
        return $c * $orderDir;
    });

    $filtered = count($rows);
    $page = $length > 0 ? array_slice($rows, $start, $length) : array_slice($rows, $start);

    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => $total,
        'recordsFiltered' => $filtered,
        'data' => $page,
    ]);
} catch (Throwable $e) {
    error_log('get-penalties: ' . $e->getMessage());
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Could not load penalties.',
    ]);
}
