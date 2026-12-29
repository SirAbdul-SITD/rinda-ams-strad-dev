<?php
// Emails to a family about its application, from the admissions site and the parent portal.

require_once __DIR__ . '/application-documents.php';

if (!function_exists('application_sent_mail')) {
    /** An email in the plain frame that app_mail() turns into the school's own design. */
    function application_mail_send(array $SCH, string $to, string $title, string $content): bool
    {
        $school = application_h($SCH['name'] ?? '');
        return app_mail($to, $title, "<!DOCTYPE html>
<html lang='en'>
<body>
  <div class='container'>
    <div class='header'><h2>" . application_h($title) . "</h2></div>
    <div class='content'>$content</div>
    <div class='footer'><p>Thank you for choosing $school.</p><p>This is an automated message. Please do not reply to this email.</p></div>
  </div>
</body>
</html>", 'From: ' . $SCH['mail_from'] . "\r\nContent-Type: text/html; charset=UTF-8\r\n");
    }

    /** The application fee for people ("15,000"), or '' when the school asks nothing. */
    function application_fee_words(array $SCH, $sectionId): string
    {
        return school_application_fee($SCH, $sectionId) > 0 ? school_application_fee_text($SCH, $sectionId) : '';
    }

    /**
     * Tells the family that its application arrived: the child, the number, the fee, where to pay, and where to follow it.
     * Once for each application, however often "Finish" is pressed or the page is sent again. $link: the status page.
     * Returns the address when the family has (or already had) its email, else ''.
     */
    function application_sent_mail(PDO $pdo, array $SCH, array $app, string $class, $sectionId, string $link, bool $firstTime = true): string
    {
        $to = trim((string) ($app['email'] ?? ''));
        $ref = (string) $app['ref'];
        if ($to === '') {
            return '';
        }
        $kept = application_extra_ensure($pdo);
        if ($kept) { // whoever writes the time first sends the email
            $pdo->prepare('INSERT IGNORE INTO application_extra (ref) VALUES (?)')->execute([$ref]);
            $st = $pdo->prepare('UPDATE application_extra SET sent_mail_at = NOW() WHERE ref = ? AND sent_mail_at IS NULL');
            $st->execute([$ref]);
            if ($st->rowCount() !== 1) {
                return $to;
            }
        } elseif (!$firstTime) {
            return '';
        }
        $h = 'application_h';
        $child = trim($app['student_firstName'] . ' ' . $app['student_lastName']);
        $fee = application_fee_words($SCH, $sectionId);
        $school = $h($SCH['name'] ?? 'the school');
        $content = '<p>We have received the application of <b>' . $h($child) . '</b>' . ($class !== '' ? ' for ' . $h($class) : '') . " at $school.</p>"
            . '<p>Your reference number is: <b>' . $h($ref) . '</b><br>Please keep it safe. You need it to follow the application.</p>'
            . ($fee !== '' ? "<p>Next, please pay the application fee of <b>₦$fee</b> to " . $h($SCH['bank_sentence']) . '. This fee is not returned.</p>' : '')
            . ($link !== '' ? '<p>You can see how far the application is, and add documents, on the <a href="' . $h($link) . '">application status page</a>.</p>' : '');
        if (application_mail_send($SCH, $to, 'We have received your application', $content)) {
            return $to;
        }
        if ($kept) { // not sent: another try may send it
            $pdo->prepare('UPDATE application_extra SET sent_mail_at = NULL WHERE ref = ?')->execute([$ref]);
        }
        return '';
    }

    /** The admissions page with the number filled in; the email address is still asked for there. */
    function application_public_link(array $SCH, string $ref): string
    {
        return ($SCH['application_portal_url'] ?? '') !== '' ? $SCH['application_portal_url'] . '/index.php?ref=' . rawurlencode($ref) : '';
    }

    /**
     * "Finish" was pressed again on an application that is in already (a second window, or the answer got lost on the way).
     * The number and the fee are shown again. The email goes out now only if it never did.
     */
    function application_sent_before(PDO $pdo, array $SCH, string $ref, ?string $link = null): array
    {
        $st = $pdo->prepare('SELECT a.*, c.class, c.section_id FROM applications a LEFT JOIN classes c ON c.id = a.class_id WHERE a.ref = ? LIMIT 1');
        $st->execute([$ref]);
        $app = $st->fetch(PDO::FETCH_ASSOC);
        if (!$app) {
            return [];
        }
        $waiting = $app['status'] === 'Submitted';
        return ['ref' => $ref, 'amount' => $waiting ? application_fee_words($SCH, $app['section_id']) : '',
            'mail_to' => $waiting ? application_sent_mail($pdo, $SCH, $app, (string) $app['class'], $app['section_id'], $link ?? application_public_link($SCH, $ref), false) : trim((string) $app['email'])];
    }
}
