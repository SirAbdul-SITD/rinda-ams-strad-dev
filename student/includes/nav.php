<?php
/**
 * The whole menu of the student portal, in one place (see includes/ui.php).
 * Addresses are written from the student/ folder. Parts the school switched off are left out.
 */
$on = static fn(string $f): bool => ($GLOBALS['pdo'] ?? null) instanceof PDO && sp_feature($GLOBALS['pdo'], $f);
$level = sp_level((string) ($GLOBALS['student']['class'] ?? '')) ?? 0;
$if = static fn(bool $show, array $item): array => $show ? [$item] : [];
require_once __DIR__ . '/../../includes/online-classes.php';
$practice = $on('practice') && $level >= 7;
require_once __DIR__ . '/../../includes/entrance-practice.php';
$entrance = ($GLOBALS['pdo'] ?? null) instanceof PDO && ce_open($GLOBALS['pdo'], $GLOBALS['student'] ?? []);

require_once __DIR__ . '/../../includes/classroom.php';
// Classroom style: the subjects as pages. On the bottom bar they take the place of Tests, which are inside them (and stay in the menu).
$classes = cr_menu($GLOBALS['pdo'] ?? null, 'dashboard/classes.php', isset($GLOBALS['student']) ? oc_student_classes($GLOBALS['student']) : [], ['match' => ['dashboard/class.php'], 'badge' => 'classes']);

return [
    'home' => 'dashboard/index.php',

    'tabs' => [
        ['label' => 'Home', 'icon' => 'home', 'href' => 'dashboard/index.php'],
        ['label' => 'Homework', 'icon' => 'clipboard', 'href' => 'dashboard/homework.php', 'badge' => 'homework'],
        $classes ? ['label' => 'Classes'] + $classes[0] : ($on('tests') ? ['label' => 'Tests', 'icon' => 'edit-3', 'href' => 'dashboard/tests.php', 'match' => ['dashboard/test.php', 'dashboard/test-result.php'], 'badge' => 'tests']
            : ['label' => 'Materials', 'icon' => 'folder', 'href' => 'dashboard/materials.php']),
        ['label' => 'Results', 'icon' => 'award', 'href' => 'dashboard/results.php', 'match' => ['dashboard/result.php', 'dashboard/progress.php']],
    ],

    'panel' => array_merge(
        [['Home', 'home', 'dashboard/index.php', ['dashboard/index.php']],
         ['Homework', 'clipboard', 'dashboard/homework.php', ['dashboard/homework.php']]],
        $if($on('tests'), ['Tests', 'edit-3', 'dashboard/tests.php', ['dashboard/tests.php', 'dashboard/test.php', 'dashboard/test-result.php']]),
        [['Results', 'award', 'dashboard/results.php', ['dashboard/results.php', 'dashboard/result.php']],
         ['Materials', 'folder', 'dashboard/materials.php', ['dashboard/materials.php', 'dashboard/material.php']],
         ['Timetable', 'clock', 'dashboard/timetable.php', ['dashboard/timetable.php']]]
    ),

    'modules' => [
        'dashboard' => ['label' => '', 'icon' => 'home', 'menu' => array_merge(
            [['label' => 'Home', 'href' => 'dashboard/index.php', 'icon' => 'home']],
            $if($on('messages'), ['label' => 'Messages', 'href' => 'dashboard/messages.php', 'icon' => 'mail', 'badge' => 'messages']),
            [['heading' => 'Learning'], ...$classes,
             ['label' => 'Homework', 'href' => 'dashboard/homework.php', 'icon' => 'clipboard', 'badge' => 'homework'],
             ['label' => 'Learning materials', 'href' => 'dashboard/materials.php', 'icon' => 'folder', 'match' => ['dashboard/material.php']]],
            $if($on('tests'), ['label' => 'Tests', 'href' => 'dashboard/tests.php', 'icon' => 'edit-3', 'match' => ['dashboard/test.php', 'dashboard/test-result.php'], 'badge' => 'tests']),
            oc_menu($GLOBALS['pdo'] ?? null, 'dashboard/online-classes.php', ['badge' => 'online']),
            $if($practice, ['label' => 'Exam practice', 'href' => 'dashboard/practice.php', 'icon' => 'target', 'match' => $entrance ? [] : ['dashboard/practice-round.php']]),
            $if($entrance, ['label' => 'Common Entrance', 'href' => 'dashboard/entrance.php', 'icon' => 'target', 'match' => ['dashboard/practice-round.php']]),
            $if($on('library'), ['label' => 'Library', 'href' => 'dashboard/library.php', 'icon' => 'book']),
            [['heading' => 'How I am doing'],
             ['label' => 'Results', 'href' => 'dashboard/results.php', 'icon' => 'award', 'match' => ['dashboard/result.php']]],
            $if($on('progress'), ['label' => 'Progress and badges', 'href' => 'dashboard/progress.php', 'icon' => 'trending-up']),
            [['label' => 'Attendance', 'href' => 'dashboard/attendance.php', 'icon' => 'check-square'],
             ['heading' => 'My school'],
             ['label' => 'Timetable', 'href' => 'dashboard/timetable.php', 'icon' => 'clock'],
             ['label' => 'School events', 'href' => 'dashboard/events.php', 'icon' => 'calendar']],
            $if($on('clubs'), ['label' => 'Clubs', 'href' => 'dashboard/clubs.php', 'icon' => 'users']),
            $if($on('elections'), ['label' => 'Elections', 'href' => 'dashboard/elections.php', 'icon' => 'check-circle']),
            [['heading' => 'Me'],
             ['label' => 'My ID card', 'href' => 'dashboard/id-card.php', 'icon' => 'credit-card'],
             ['label' => 'Change PIN', 'href' => 'change-pin.php', 'icon' => 'lock']]
        )],
    ],

    'user' => [
        ['label' => 'My ID card', 'href' => 'dashboard/id-card.php', 'icon' => 'credit-card'],
        ['label' => 'Change PIN', 'href' => 'change-pin.php', 'icon' => 'lock'],
    ],
    'logout' => 'logout.php',
];
