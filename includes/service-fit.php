<?php
/**
 * Does a plan of a school service fit the child's class? The office may still choose any plan; it is asked first.
 * The rule is the one the parents' portal goes by: service_plans_by_child() in includes/service-plans.php.
 */
require_once __DIR__ . '/service-plans.php';

if (!function_exists('service_fit_problem')) {
    function service_fit_name(array $plan): string
    {
        return implode(', ', array_filter([trim((string) $plan['category']), trim((string) $plan['duration'])]));
    }

    /** A sentence for the office when this plan is not one for the child's class, else ''. */
    function service_fit_problem(PDO $pdo, string $kind, int $planId, int $studentId): string
    {
        if (!isset(service_kinds()[$kind])) { // bus routes are for every class
            return '';
        }
        $plans = service_plans_by_child($pdo, $kind, [$studentId])[$studentId] ?? null;
        if ($plans === null || in_array($planId, array_map('intval', array_column($plans, 'id')), true)) {
            return '';
        }
        $st = $pdo->prepare('SELECT category, duration FROM `' . service_kinds()[$kind][0] . '` WHERE id = ?');
        $st->execute([$planId]);
        $plan = $st->fetch(PDO::FETCH_ASSOC);
        if (!$plan) {
            return '';
        }
        $st = $pdo->prepare("SELECT TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, c.class FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?");
        $st->execute([$studentId]);
        $s = $st->fetch(PDO::FETCH_ASSOC) ?: ['name' => 'This child', 'class' => ''];
        return service_fit_words(service_fit_name($plan), (string) $s['name'], (string) $s['class'], array_map('service_fit_name', $plans));
    }

    function service_fit_words(string $plan, string $child, string $class, array $fits): string
    {
        return '"' . $plan . '" is not a plan for the class of ' . $child . ($class !== '' ? ' (' . $class . ')' : '') . '. '
            . ($fits ? 'Plans for this class: ' . implode('; ', $fits) . '.' : 'There is no plan for this class yet.');
    }

    /** For the page, which warns while the office chooses: [class id => ['name' => 'Primary 2', 'plans' => [ids that fit]]]. */
    function service_fit_classes(PDO $pdo, string $kind): array
    {
        if (!isset(service_kinds()[$kind])) {
            return [];
        }
        $out = [];
        try {
            // One child of each class is enough: the rule looks at the class and the section only.
            $one = $pdo->query('SELECT COALESCE(s.class_id, 0) AS class_id, MIN(s.id) AS id, MAX(c.class) AS class FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.status = 1 GROUP BY COALESCE(s.class_id, 0)')
                ->fetchAll(PDO::FETCH_ASSOC);
            $plans = service_plans_by_child($pdo, $kind, array_column($one, 'id'));
            foreach ($one as $r) {
                $out[(int) $r['class_id']] = ['name' => (string) $r['class'], 'plans' => array_map('intval', array_column($plans[(int) $r['id']] ?? [], 'id'))];
            }
        } catch (Throwable $e) {
            error_log('service_fit_classes: ' . $e->getMessage()); // the server still asks when the form is sent
        }
        return $out;
    }
}
