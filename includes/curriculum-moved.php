<?php
/**
 * The old "View Plan" / "View Content" links on the curriculum pages used to
 * generate lesson plans with AI. Lesson plans are now lesson notes that
 * teachers write (with optional AI drafting) and management approves.
 * curriculum_moved($target): $target is where this portal writes or reads
 * lesson notes, or null (admin portal) to show where they are instead.
 */
function curriculum_moved(?string $target): void
{
    if ($target !== null) {
        $q = [];
        foreach (['topic', 'subtopic'] as $k) {
            $v = trim((string) ($_GET[$k] ?? ''));
            if ($v !== '') {
                $q[$k] = mb_substr($v, 0, 255);
            }
        }
        header('Location: ' . $target . ($q && strpos($target, '?') !== false ? '&' . http_build_query($q) : ''));
        exit;
    }
    $back = 'javascript:history.back()';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Lesson notes</title><link rel="stylesheet" href="../css/app-light.css"></head><body class="bg-light">'
        . '<div class="container py-5" style="max-width:640px"><div class="card shadow-sm"><div class="card-body">'
        . '<h4>Lesson plans are now lesson notes</h4>'
        . '<p>Teachers write a lesson note for each week in the staff portal (Academics &gt; Lesson notes), where they can also draft it with AI. '
        . 'Management reads and approves them in the super-admin portal (LMS &gt; Lesson notes).</p>'
        . '<a class="btn btn-primary" href="' . $back . '">Back</a></div></div></div></body></html>';
    exit;
}
