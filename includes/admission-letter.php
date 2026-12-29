<?php
// The acceptance letter that is emailed when a child is given a place (super-admin/academics/grant-admission.php).
// The school writes it in Settings > Admissions; until it does, the usual words below are sent.
// Kept in app_settings: admission_letter (the letter) and admission_letter_sign (the lines at the end).
//
// Places such as {child} are filled in for each child. In capitals ({CHILD}) the words come in capitals.
// A line with a place that has nothing to show (for example {fees} when there are none) is left out.

if (!function_exists('admission_letter_places')) {
    /** The places that may stand in the letter, and what they show. */
    function admission_letter_places(): array
    {
        return [
            'child' => "The child's name",
            'class' => 'The class',
            'admission_no' => 'The admission number',
            'term' => 'The term, e.g. First Term',
            'session' => 'The academic year, e.g. 2026/2027',
            'fees' => 'The fees invoiced for this term',
            'school' => 'The name of the school',
            'date' => 'The day the letter is sent',
            'parent_portal' => 'The address of the parent portal',
            'he_she' => 'He or she',
            'his_her' => 'His or her',
        ];
    }

    /** The usual letter: [text, last lines]. The first school's own words stay its own. */
    function admission_letter_default(bool $firstSchool): array
    {
        if ($firstSchool) {
            return ["Assalamu Alaikum\n\n"
                . "On behalf of {school}, I am pleased to inform you that your ward, {child}, has been given a space as a pupil at our school ON PROBATION, PROVIDED THAT {HE_SHE} FULFILLS ALL REQUIREMENTS FOR THE CLASS AT THE END OF THE SESSION.\n\n"
                . "Based on {his_her} age and the assessment done, your ward is considered for placement into the {class} class for the {term} of the {session} academic session, BI'ITHNILLAH.\n\n"
                . "Kindly meet the Administrative Officer for other necessary procedures before the school's resumption on the 16th of September, 2024.\n\n"
                . "We look forward to your ward having a beneficial and successful stay with us at {SCHOOL}.\n\n"
                . "Bismillah, to great heights together, In Shaa Allah.\n\n"
                . 'Please accept my congratulations.',
                "Yours faithfully,\nZ. A BANKOLE\nGHA HEAD OF SCHOOL"];
        }
        return ["Dear parent or guardian,\n\n"
            . "We are happy to tell you that {child} has been given a place in {class} at {school}, from the {term} of the {session} academic year.\n\n"
            . "Admission number: {admission_no}\nFees for this term: {fees}\n\n"
            . "Please come to the school office to complete the registration. We will gladly answer any question you have.\n\n"
            . "In the parent portal you can follow your child's lessons, results and fees: {parent_portal}\n\n"
            . 'Congratulations to {child}. We look forward to welcoming your family.',
            "Yours faithfully,\nHead of School\n{school}"];
    }

    /** The letter in use: [text, last lines, is it the school's own?] */
    function admission_letter(PDO $pdo, array $SCH): array
    {
        [$text, $sign] = admission_letter_default(school_info_is_first_school($SCH['name'] ?? ''));
        $own = ['admission_letter' => '', 'admission_letter_sign' => ''];
        try {
            foreach ($pdo->query("SELECT name, value FROM app_settings WHERE name IN ('admission_letter', 'admission_letter_sign')")->fetchAll(PDO::FETCH_KEY_PAIR) as $k => $v) {
                $own[$k] = trim((string) $v);
            }
        } catch (PDOException $e) {
            // no app_settings table yet: the usual letter
        }
        return [$own['admission_letter'] ?: $text, $own['admission_letter_sign'] ?: $sign, implode('', $own) !== ''];
    }

    /** A place in the text that we do not know, e.g. "{childs}", or ''. */
    function admission_letter_unknown_place(string $text): string
    {
        preg_match_all('/\{([^{}\n]*)\}/', $text, $m);
        foreach ($m[1] as $k) {
            if (!isset(admission_letter_places()[strtolower($k)]) || ($k !== strtolower($k) && $k !== strtoupper($k))) {
                return '{' . $k . '}';
            }
        }
        return '';
    }

    /** What the places show for one child. $gender as saved in the application. */
    function admission_letter_values(array $SCH, string $child, string $class, string $gender, string $admissionNo, string $term, string $session, float $fees): array
    {
        return [
            'child' => $child, 'class' => $class, 'admission_no' => $admissionNo, 'term' => $term, 'session' => $session,
            'fees' => $fees > 0 ? '₦' . number_format($fees, floor($fees) == $fees ? 0 : 2) : '',
            'school' => (string) ($SCH['name'] ?? ''), 'date' => date('j M Y'), 'parent_portal' => (string) ($SCH['parent_portal_url'] ?? ''),
            // The school may choose not to ask for the gender (Settings > Admissions).
            'he_she' => ['Male' => 'he', 'Female' => 'she'][$gender] ?? 'he or she', 'his_her' => ['Male' => 'his', 'Female' => 'her'][$gender] ?? 'his or her',
        ];
    }

    /** Text with its places filled in, as HTML paragraphs. */
    function admission_letter_part_html(string $text, array $values): string
    {
        $out = '';
        foreach (preg_split('/\n\s*\n/', trim(str_replace(["\r\n", "\r"], "\n", $text))) as $para) {
            $lines = [];
            foreach (explode("\n", $para) as $line) {
                // Only the sentence with nothing to show is left out: a line can be a whole paragraph.
                $parts = [];
                foreach (preg_split('/(?<=[.!?])\s+/u', trim($line)) ?: [trim($line)] as $sentence) {
                    $skip = false;
                    $html = preg_replace_callback('/\{([a-z_]+)\}/i', static function ($m) use ($values, &$skip) {
                        $k = strtolower($m[1]);
                        if (!array_key_exists($k, $values)) {
                            return $m[0];
                        }
                        $v = trim((string) $values[$k]);
                        $skip = $skip || $v === '';
                        $v = $m[1] === strtoupper($m[1]) ? mb_strtoupper($v) : $v;
                        $h = htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
                        return $k === 'parent_portal' && preg_match('~^https?://~i', $v) ? "<a href='$h'>$h</a>" : $h;
                    }, htmlspecialchars($sentence, ENT_QUOTES, 'UTF-8'));
                    if (!$skip) {
                        $parts[] = $html;
                    }
                }
                if ($parts) {
                    $lines[] = implode(' ', $parts);
                }
            }
            $para = trim(implode('<br>', $lines));
            $out .= $para === '' ? '' : "<p>$para</p>\n";
        }
        return $out;
    }

    /** The whole email. app_mail() then gives it the school's email design, as it does with every email. */
    function admission_letter_email(string $text, string $sign, array $values): string
    {
        return "<!DOCTYPE html>
<html lang='en'>
<body>
  <div class='container'>
    <div class='header'><h2>Acceptance Letter</h2></div>
    <div class='content'>" . admission_letter_part_html($text, $values) . "</div>
    <div class='footer'>" . admission_letter_part_html($sign, $values) . '</div>
  </div>
</body>
</html>';
    }
}
