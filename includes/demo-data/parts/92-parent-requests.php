<?php
// Parents > Requests: one parent asks to link another child, so that the page shows what a request looks like.
declare(strict_types=1);

return static function (DemoBuilder $d): void {
    $ids = array_values(array_diff(array_keys($d->parents), [$d->demoParent]));
    [$aunt, $family] = [$d->parents[$ids[4]], $d->parents[$ids[11]]];
    $kid = $d->students[$family['children'][0]];
    $d->insert('parent_child_requests', [['parent_id' => $aunt['id'], 'child_name' => $kid['firstName'] . ' ' . $kid['lastName'], 'admission_no' => $kid['admission_no'], 'relationship' => 'Guardian',
        'status' => 'waiting', 'student_id' => null, 'decided_by' => null, 'decided_at' => null, 'created_at' => $d->now->modify('-3 hours')->format('Y-m-d H:i:s')]]);
};
