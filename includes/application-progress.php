<?php
// How far an application is, in words for the family: the admissions site and the parent portal show the same.

require_once __DIR__ . '/application-mail.php';

if (!function_exists('application_progress')) {
    /** [status => word for the family] */
    function application_family_words(): array
    {
        return ['Initiated' => 'Form not finished', 'Submitted' => 'Form sent', 'Paid' => 'Fee received', 'Interviewed' => 'Interview done', 'Admitted' => 'Admitted', 'Rejected' => 'Not successful'];
    }

    /**
     * ['word' => ..., 'step' => 0 to 4 steps done, 'text' => one or two sentences, 'interview' => '30 Nov 2026, 10:00am' or '', 'note' => ..., 'fee' => '15,000' or '']
     */
    function application_progress(PDO $pdo, array $SCH, array $app, $sectionId): array
    {
        $status = (string) $app['status'];
        $school = ($SCH['name'] ?? '') !== '' ? $SCH['name'] : 'the school';
        $fee = application_fee_words($SCH, $sectionId);
        $extra = application_extra($pdo, (string) $app['ref']);
        $interview = in_array($status, ['Submitted', 'Paid'], true) ? application_interview_words($extra['interview_at'] ?? null) : '';
        $text = [
            'Initiated' => 'The form is not finished yet. Please fill it in and send it.',
            'Submitted' => $fee !== '' ? "We have your form. Next, please pay the application fee of ₦$fee." : 'We have your form. The school will look at it and write to you.',
            'Paid' => 'We have your application fee. ' . ($interview !== '' ? 'Next is the interview.' : 'The school will tell you the day of the interview.'),
            'Interviewed' => 'The interview is done. Please wait for the answer of the school.',
            'Admitted' => "Congratulations! Your child has a place at $school. The school will tell you what to do next.",
            'Rejected' => "We are sorry. We cannot offer your child a place this time. Thank you for thinking of $school.",
        ][$status] ?? '';
        return ['word' => application_family_words()[$status] ?? $status, 'step' => ['Submitted' => 1, 'Paid' => 2, 'Interviewed' => 3, 'Admitted' => 4, 'Rejected' => 4][$status] ?? 0,
            'text' => $text, 'interview' => $interview, 'note' => $interview !== '' ? (string) $extra['interview_note'] : '', 'fee' => $status === 'Submitted' ? $fee : ''];
    }

    /** May the family see the fees of the class now? Not before the form is sent, and not after a rejection. */
    function application_fees_shown(string $status): bool
    {
        return !in_array($status, ['Initiated', 'Rejected'], true);
    }
}
