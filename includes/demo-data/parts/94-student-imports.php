<?php
// Import Students > Past imports: this year's new pupils came in one file, so that the page shows what an import looks like.
declare(strict_types=1);

require_once __DIR__ . '/../../student-import.php';

return static function (DemoBuilder $d): void {
    $new = array_slice(array_filter($d->students, static fn($s) => $s['init_class_id'] === $s['class_id'] && $s['photo'] !== null), -12, null, true);
    if (!$new) {
        return;
    }
    $at = max(array_column($new, 'create_datetime'));
    $d->insert('student_imports', [['id' => 1, 'file_name' => 'New pupils ' . substr($at, 0, 4) . '.xlsx', 'session' => end($new)['session'], 'students' => count($new), 'parents' => 0,
        'made_by' => 1, 'made_by_name' => 'School Office', 'made_at' => $at]]);
    $rows = [];
    foreach ($new as $id => $s) {
        $rows[] = ['import_id' => 1, 'kind' => 'student', 'person_id' => $id, 'name' => $s['firstName'] . ' ' . $s['lastName'], 'info' => $s['admission_no'],
            'made' => $s['create_datetime'], 'details' => simport_print($s, SIMPORT_STUDENT_COLS)];
    }
    $d->insert('student_import_rows', $rows);
};
