<?php
/**
 * How often and how well pupils of JSS and SS use the exam practice, for the school: the page of entrance-ui.php with these classes.
 * It only shows; nothing is changed here. Owner and admin see every class that has it, a teacher only their own classes.
 */
declare(strict_types=1);

require_once __DIR__ . '/entrance-ui.php';
require_once __DIR__ . '/practice-view.php';

function pr_ui_post(PDO $pdo, array $viewer): void
{
    ce_ui_post($pdo, $viewer);
}

function pr_ui_html(PDO $pdo, array $viewer): string
{
    return ce_ui_html($pdo, $viewer, [
        'title' => 'Exam practice',
        'classes' => pr_classes($pdo, $viewer['office'] ? null : $viewer['id']),
        'compare' => '<>',
        'history' => static fn(int $id): array => pr_school_history($pdo, $id),
        'banks' => array_filter(pr_banks(), static fn($b) => $b['level'] !== 'primary'),
        'parts' => 'Subjects',
        'settings' => '',
        'closed' => ['It opens in Settings > Student portal, for JSS and SS classes whose pupils can sign in.', 'The school chooses the classes. It is for JSS and SS.'],
        'tell' => 'Tell the pupils: sign in to the student portal and open Exam practice.',
    ]);
}
