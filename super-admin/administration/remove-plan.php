<?php
// Delete a Breakfast, Lunch, IEP, Shadow or Shuttle plan (the "Delete" item on
// each plan list). A plan that students are or were subscribed to is kept,
// because those subscriptions (and their payments) point at it.
declare(strict_types=1);

require '../settings.php';
header('Content-Type: application/json');

const PLAN_KINDS = [
    'breakfast' => ['breakfast_fees', 'breakfast_members', 'breakfast_id', 'Breakfast plan'],
    'lunch'     => ['lunch_fees', 'lunch_members', 'lunch_id', 'Lunch plan'],
    'iep'       => ['iep_fees', 'iep_members', 'iep_id', 'IEP plan'],
    'shadow'    => ['shadow_fees', 'shadow_members', 'shadow_id', 'Shadow plan'],
    'shuttle'   => ['routes', 'shuttle_members', 'route_id', 'Shuttle route'],
];

$respond = function (bool $ok, string $message): void {
    echo json_encode(['success' => $ok, 'message' => $message]);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {
    $respond(false, 'Your session expired. Reload the page and try again.');
}
$kind = (string) ($_POST['kind'] ?? '');
$id = (int) ($_POST['id'] ?? 0);
if (!isset(PLAN_KINDS[$kind]) || $id <= 0) {
    $respond(false, 'Plan not found.');
}
[$table, $members, $col, $label] = PLAN_KINDS[$kind];

try {
    $st = $pdo->prepare("SELECT * FROM `$table` WHERE id = ?");
    $st->execute([$id]);
    $plan = $st->fetch(PDO::FETCH_ASSOC);
    if (!$plan) {
        $respond(false, 'That plan no longer exists.');
    }
    $st = $pdo->prepare("SELECT COUNT(*) FROM `$members` WHERE `$col` = ?");
    $st->execute([$id]);
    $used = (int) $st->fetchColumn();
    if ($used > 0) {
        $respond(false, "This $label has $used subscription" . ($used === 1 ? '' : 's') . ' (current or past), so it cannot be deleted. Edit it instead.');
    }
    $pdo->prepare("DELETE FROM `$table` WHERE id = ?")->execute([$id]);
} catch (PDOException $e) {
    error_log("remove-plan $kind: " . $e->getMessage());
    $respond(false, 'Could not delete the plan.');
}

$name = (string) ($kind === 'shuttle' ? ($plan['route'] ?? '') : ($plan['category'] ?? ''));
activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, $label . ' deleted', 'administration/' . ($kind === 'shuttle' ? 'shuttle' : $kind) . '.php',
    sprintf('%s #%d %s (%s)', $label, $id, $name, isset($plan['amount']) ? '₦' . number_format((float) $plan['amount'], 2) : '₦' . number_format((float) ($plan['fare'] ?? 0), 2)));
$respond(true, "$label deleted.");
