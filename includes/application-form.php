<?php
// The admission form, used by the admissions site (application/) and by the parent portal
// (parent/dashboard/apply.php), so that both ask the same questions, in the same words, and
// check the answers in the same way. The questions are listed once, in application_questions().
//
//   application_form_html($pdo, $SCH, $options)   the form, its steps and its script
//   application_check($pdo, $SCH, $post, ...)     what is wrong with the answers, or null
//   application_values($pdo, $SCH, $post, ...)    the answers as they are saved

require_once __DIR__ . '/school-info.php';
require_once __DIR__ . '/application-rules.php';

if (!function_exists('application_questions')) {
    function application_h($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    /** In the demo, beside every "we have sent": '' in a real school. */
    function application_demo_words(): string
    {
        return function_exists('demo_quiet') && demo_quiet() ? ' This is the demo: no email or SMS really leaves.' : '';
    }

    /** A value of app_settings, or '' (also when that table is not there yet). */
    function application_setting(PDO $pdo, string $name): string
    {
        try {
            $st = $pdo->prepare('SELECT value FROM app_settings WHERE name = ?');
            $st->execute([$name]);
            return trim((string) $st->fetchColumn());
        } catch (PDOException $e) {
            return '';
        }
    }

    /** Has the school set up Islamiyyah classes? */
    function application_has_islamiyyah(PDO $pdo): bool
    {
        require_once __DIR__ . '/../parent/includes/own-islamiyyah.php';
        try {
            $section = islamiyyah_offered_section($pdo);
            if ($section === null) {
                return false;
            }
            $st = $pdo->prepare('SELECT 1 FROM classes WHERE section_id = ? AND status = 1 LIMIT 1');
            $st->execute([$section]);
            return (bool) $st->fetchColumn();
        } catch (PDOException $e) {
            return false;
        }
    }

    /** The questions about juz, huruf and the Qur'an: the school's choice in Settings > Admissions, else by its classes. */
    function application_quran_questions(PDO $pdo, array $SCH): bool
    {
        $choice = application_setting($pdo, 'application_quran');
        return $choice === 'yes' || ($choice !== 'no' && (school_info_is_first_school($SCH['name'] ?? '') || application_has_islamiyyah($pdo)));
    }

    /**
     * The questions: column of `applications` => [step, words on the form, kind, must be answered, words in messages].
     * In the parent portal nothing is asked about the parents: the school knows the account.
     * What must be answered below is the starting choice; the school's own is in Settings > Admissions (application-rules.php).
     */
    function application_questions(PDO $pdo, array $SCH, bool $portal): array
    {
        $school = ($SCH['name'] ?? '') !== '' ? $SCH['name'] : 'the school';
        $q = [
            'student_firstName' => ['child', 'First name', 'text', true, "The child's first name"],
            'student_lastName' => ['child', 'Last name', 'text', true, "The child's last name"],
            'student_gender' => ['child', 'Gender', ['Male' => 'Male', 'Female' => 'Female'], true],
            'student_dob' => ['child', 'Date of birth', 'date', true],
            'class_id' => ['child', 'Applying class', 'class', true],
            'student_country' => ['child', 'Nationality', ['Nigeria' => 'Nigerian'], true],
            'student_state' => ['child', 'State of origin', 'state', true],
            'student_origin' => ['child', 'Place of origin', 'text', true],
            'student_address' => ['child', 'Residential address', 'text', true],
            'student_pos_in_family' => ['child', 'Position in the family', 'number', false],
            'student_prev_school' => ['child', 'Previous school', 'text', false],
            'student_languages' => ['child', 'Language(s) child can speak', 'text', true],
            'referrer' => ['child', "How did you hear about $school?", 'area', true],
            'rfj' => ['child', "Reason(s) for joining $school", 'area', true],
            'student_genotype' => ['child', 'Genotype', 'text', true],
            'student_bloodGroup' => ['child', 'Blood group', array_combine($b = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], $b), true],
            'student_likes' => ['child', 'Likes', 'area', true],
            'student_dislikes' => ['child', 'Dislikes', 'area', true],
            'student_allergies' => ['child', 'Allergies', 'area', true],
            'student_learning_disorder' => ['child', 'Any learning difficulty?', 'area', true],
            'student_health_info' => ['child', 'All vital health information', 'area', true],
        ];
        if (application_quran_questions($pdo, $SCH)) {
            $must = school_info_is_first_school($SCH['name'] ?? ''); // elsewhere a family may leave them empty
            $some = ['Yes' => 'Yes', 'No' => 'No', 'Partially' => 'Partially'];
            $at = array_search('student_languages', array_keys($q), true);
            $q = array_slice($q, 0, $at, true) + [
                'student_juz_memorised' => ['child', 'Juz memorised', 'text', $must],
                'student_kyh' => ['child', 'Know your huruf?', $some, $must],
                'student_quran' => ['child', "Can blend the Qur'an?", $some, $must],
            ] + array_slice($q, $at, null, true);
        }
        if (!$portal) {
            // One parent or guardian is enough: the other part has a tick, "No details for this parent".
            foreach (['father' => "Father's", 'mother' => "Mother's"] as $k => $who) {
                $q += [
                    "{$k}_firstName" => [$k, 'First name', 'text', true, "$who first name"],
                    "{$k}_lastName" => [$k, 'Last name', 'text', true, "$who last name"],
                    "{$k}_number" => [$k, 'Phone number', 'tel', true, "$who phone number"],
                    "{$k}_email" => [$k, 'Email address', 'email', true, "$who email address"],
                    "{$k}_state" => [$k, 'State of origin', 'state', false, "$who state of origin"],
                    "{$k}_job" => [$k, 'Job description', 'text', false, "$who job description"],
                    "{$k}_office" => [$k, 'Office address', 'area', false, "$who office address"],
                    "{$k}_ps" => [$k, 'Parenting style adopted at home', 'area', false, "$who parenting style"],
                ];
            }
        }
        $q += [
            'emergency_name' => ['emergency', 'Emergency contact name', 'text', true],
            'emergency_number' => ['emergency', 'Emergency contact number', 'tel', true],
        ];
        foreach ([1, 2, 3] as $i) {
            $q += [
                "pickup_name$i" => ["pickup$i", 'Full name', 'text', $i === 1, "Pickup person $i, full name"],
                "pickup_relationship$i" => ["pickup$i", 'Relationship', 'text', $i === 1, "Pickup person $i, relationship"],
                "pickup_number$i" => ["pickup$i", 'Contact number', 'tel', $i === 1, "Pickup person $i, contact number"],
            ];
        }
        $rules = application_rules($pdo, $SCH);
        application_second_parent($rules['second_parent']);
        return application_rules_apply($q, $rules);
    }

    /** The rule for the second parent (must | ask | no), as application_questions() found it. */
    function application_second_parent(?string $set = null): string
    {
        static $now = 'ask';
        return $now = $set ?? $now;
    }

    /** The step of the form a question is on: 1 = the child, 2 = everybody else. */
    function application_step(array $question): int
    {
        return $question[0] === 'child' ? 1 : 2;
    }

    /** The most letters each answer may have in this database. */
    function application_limits(PDO $pdo): array
    {
        static $limits = null;
        if ($limits === null) {
            $limits = [];
            try {
                foreach ($pdo->query('SHOW COLUMNS FROM applications')->fetchAll(PDO::FETCH_ASSOC) as $c) {
                    $limits[$c['Field']] = preg_match('/char\((\d+)\)/i', (string) $c['Type'], $m) ? min(2000, (int) $m[1]) : 2000;
                }
            } catch (PDOException $e) {
                error_log('application_limits: ' . $e->getMessage());
            }
        }
        return $limits;
    }

    /** What was typed, by question ('' when nothing was). An answer for a parent who was skipped does not count. */
    function application_typed(array $questions, array $post): array
    {
        $in = [];
        $post = application_parents_post($questions, $post, application_second_parent());
        foreach ($questions as $name => $q) {
            $v = $post[$name] ?? '';
            $in[$name] = is_string($v) && empty($post[$q[0] . '_none']) ? trim(str_replace("\r\n", "\n", $v)) : '';
        }
        return $in;
    }

    /**
     * The first thing that is wrong with the answers: [question, message], or null.
     * $saved is the application as it is saved: an answer that has not been changed is not checked again.
     * $step: only the questions of that step (0 = all).
     */
    function application_check(PDO $pdo, array $questions, array $post, array $saved = [], int $step = 0): ?array
    {
        $post = application_parents_post($questions, $post, application_second_parent());
        $in = application_typed($questions, $post);
        $limits = application_limits($pdo);
        if ($step !== 1 && isset($questions['father_firstName']) && !empty($post['father_none']) && !empty($post['mother_none'])) {
            return ['mother_none', 'Please give the details of at least one parent or guardian.'];
        }
        foreach ($questions as $name => $q) {
            if (($step && application_step($q) !== $step) || !empty($post[$q[0] . '_none'])) {
                continue;
            }
            $v = $in[$name];
            $label = rtrim($q[4] ?? $q[1], '?');
            if ($v === '') {
                if ($q[3]) {
                    return [$name, (is_array($q[2]) || in_array($q[2], ['class', 'state'], true) ? 'Please choose: ' : 'Please fill in: ') . $label
                        . (in_array($q[0], ['father', 'mother'], true) && application_second_parent() === 'ask' ? ', or tick "No details for this parent"' : '') . '.'];
                }
                continue;
            }
            if ($q[2] !== 'class' && $v === trim(str_replace("\r\n", "\n", (string) ($saved[$name] ?? '')))) {
                continue;
            }
            if (mb_strlen($v) > ($limits[$name] ?? 2000)) {
                return [$name, "$label: please use at most " . ($limits[$name] ?? 2000) . ' letters.'];
            }
            if (is_array($q[2]) && !isset($q[2][$v])) {
                return [$name, "Please choose: $label."];
            }
            if ($q[2] === 'date') {
                $d = DateTime::createFromFormat('!Y-m-d', $v);
                if (!$d || $d->format('Y-m-d') !== $v) {
                    return [$name, "$label: please enter a real date."];
                }
                if ($v > date('Y-m-d')) {
                    return [$name, "$label: this day has not come yet."];
                }
                if ($v < date('Y-m-d', strtotime('-25 years'))) {
                    return [$name, "$label: please check the year. The child would be more than 25 years old."];
                }
            } elseif ($q[2] === 'tel' && strlen(preg_replace('/\D/', '', $v)) < 7) {
                return [$name, "$label: please enter a phone number with at least 7 digits."];
            } elseif ($q[2] === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                return [$name, "$label: please enter a valid email address."];
            } elseif ($q[2] === 'class') {
                $st = $pdo->prepare('SELECT 1 FROM classes WHERE id = ?');
                $st->execute([(int) $v]);
                if (!$st->fetchColumn()) {
                    return [$name, 'Please choose the class you are applying for.'];
                }
            }
        }
        return null;
    }

    /** The answers as they go into the application: an empty one is saved as "nothing". */
    function application_values(array $questions, array $post, int $step = 0): array
    {
        $out = [];
        foreach (application_typed($questions, $post) as $name => $v) {
            if (!$step || application_step($questions[$name]) === $step) {
                $out[$name] = $v === '' ? null : $v;
            }
        }
        return $out;
    }

    /** Saves answers (and a new status) in the application that is still being filled in. False when it was sent already. */
    function application_store(PDO $pdo, string $ref, array $values, ?string $status = null): bool
    {
        if ($status !== null) {
            $values['status'] = $status;
        }
        $set = implode(', ', array_map(static fn($c) => "`$c` = ?", array_keys($values))); // names from application_questions()
        $st = $pdo->prepare("UPDATE applications SET $set WHERE ref = ? AND status = 'Initiated'");
        $st->execute([...array_values($values), $ref]);
        return $st->rowCount() > 0;
    }

    /**
     * May the saved answers be shown again to whoever opened the application with its reference and email?
     * The oldest references are only the time (GHA_1723566764) and could be guessed, so for those only in the
     * browser that typed the answers.
     */
    function application_may_refill(string $ref): bool
    {
        return !preg_match('/^[A-Z]+_\d{9,11}$/D', $ref) || !empty($_SESSION['app_typed'][$ref]);
    }

    function application_states(): array
    {
        $s = ['FCT', 'Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno', 'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'Gombe',
            'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos', 'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers', 'Sokoto',
            'Taraba', 'Yobe', 'Zamfara'];
        return array_combine($s, $s);
    }

    /** One question on the form. */
    function application_field_html(PDO $pdo, string $name, array $q, string $value, string $col): string
    {
        [, $label, $kind, $must] = $q;
        $h = 'application_h';
        $max = application_limits($pdo)[$name] ?? 2000;
        $attr = 'id="' . $name . '" name="' . $name . '"' . ($must ? ' data-must="1"' : '') . ' data-was="' . $h($value) . '"';
        if ($kind === 'class') {
            $options = [];
            foreach ($pdo->query('SELECT c.id, c.class, s.section FROM classes c INNER JOIN sections s ON c.section_id = s.id WHERE s.status = 1 AND c.status = 1 ORDER BY c.section_id, c.id')->fetchAll(PDO::FETCH_ASSOC) as $c) {
                $options[(int) $c['id']] = $c['class'] . ' - ' . $c['section'] . ' Section';
            }
            if ($value !== '' && !isset($options[(int) $value])) { // chosen earlier, and closed since
                $st = $pdo->prepare('SELECT class FROM classes WHERE id = ?');
                $st->execute([(int) $value]);
                $was = $st->fetchColumn();
                $options += $was === false ? [] : [(int) $value => $was];
            }
        } else {
            $options = $kind === 'state' ? application_states() : (is_array($kind) ? $kind : null);
            if ($options !== null && $value !== '' && !isset($options[$value])) {
                $options[$value] = $value;
            }
        }
        if ($options !== null) {
            $first = count($options) === 1 && $kind !== 'class' ? '' : '<option value="">' . ($kind === 'class' && !$options ? 'There are no classes to choose yet' : 'Choose') . '</option>';
            $control = "<select $attr class=\"form-control\">$first";
            foreach ($options as $v => $words) {
                $control .= '<option value="' . $h($v) . '"' . ((string) $v === $value ? ' selected' : '') . '>' . $h($words) . '</option>';
            }
            $control .= '</select>';
        } elseif ($kind === 'area') {
            $control = "<textarea $attr class=\"form-control\" rows=\"2\" maxlength=\"$max\">" . $h($value) . '</textarea>';
        } else {
            $extra = ['date' => ' min="' . date('Y-m-d', strtotime('-25 years')) . '" max="' . date('Y-m-d') . '"', 'number' => ' min="1"', 'tel' => " maxlength=\"$max\" autocomplete=\"off\"", 'email' => " maxlength=\"$max\" autocomplete=\"off\""][$kind] ?? " maxlength=\"$max\"";
            $control = "<input $attr type=\"$kind\" class=\"form-control\" value=\"" . $h($value) . "\"$extra>";
        }
        return "<div class=\"$col\"><div class=\"form-group\"><label for=\"$name\">" . $h($label) . ($must ? ' *' : '') . "</label>$control<div class=\"invalid-feedback\" id=\"{$name}_msg\"></div></div></div>";
    }

    /**
     * The whole form. Options:
     *   portal   true in the parent portal (no questions about the parents, documents are added afterwards)
     *   saved    the application as saved, to fill the answers in again
     *   hidden   hidden fields to send along
     *   draft    save the answers at every step (needs an application that has been started)
     *   keep     name under which this browser tab remembers unsent answers, or ''
     *   ref      the reference, when the documents are sent in the form: always on the admissions site,
     *            in the parent portal only when the school requires a document
     *   upload   fields to send along with every document
     *   start    true when "Next" on the first step starts the application on the server (it then has no reference yet)
     *   status   address of the status page
     */
    function application_form_html(PDO $pdo, array $SCH, array $o): string
    {
        require_once __DIR__ . '/application-documents.php';
        $h = 'application_h';
        $portal = !empty($o['portal']);
        $saved = $o['saved'] ?? [];
        $questions = application_questions($pdo, $SCH, $portal);
        $value = static fn(string $k): string => trim((string) ($saved[$k] ?? ''));
        $group = static function (string $g, string $col = 'col-md-6') use ($pdo, $questions, $value): string {
            $out = '<div class="row">';
            foreach ($questions as $name => $q) {
                if ($q[0] === $g) {
                    $out .= application_field_html($pdo, $name, $q, $value($name), $col);
                }
            }
            return $out . '</div>';
        };
        $hasDocs = (!$portal || !empty($o['start']) || isset($o['ref'])) && application_documents_asked($pdo, $SCH);
        $groups = array_column($questions, 0);
        $steps = ['child' => "Child's details", 'people' => $portal ? 'Emergency and pickup' : 'Parents', 'documents' => 'Documents', 'terms' => 'Terms and conditions'];

        $body = ['child' => $group('child')];

        $people = '';
        if (!$portal) {
            $second = application_second_parent();
            $given = static fn(string $k): bool => $value("{$k}_firstName") . $value("{$k}_lastName") . $value("{$k}_number") . $value("{$k}_email") !== '';
            $one = !$given('father') && $given('mother') ? 'mother' : 'father';
            $people .= $second === 'must' ? '<p>Please give the details of both parents or guardians.</p>'
                : ($second === 'no' ? '<fieldset class="app-one"><legend>Your details</legend><p>The details of one parent or guardian are enough. Who are you?</p>'
                : '<p>The details of one parent or guardian are enough. Tick the box of the other one if you have no details.</p>');
            if ($second === 'no') {
                foreach (['father' => 'Father or guardian', 'mother' => 'Mother or guardian'] as $k => $title) {
                    $people .= '<div class="custom-control custom-radio"><input type="radio" class="custom-control-input" id="one_' . $k . '" name="one_parent" value="' . $k . '"' . ($one === $k ? ' checked' : '') . '>'
                        . '<label class="custom-control-label" for="one_' . $k . '">' . $title . '</label></div>';
                }
                $people .= '</fieldset>';
            }
            foreach (['father' => ['Father or guardian', 'mother'], 'mother' => ['Mother or guardian', 'father']] as $k => [$title, $other]) {
                $none = $second === 'no' ? $one !== $k : !$given($k) && $given($other);
                $people .= "<fieldset class=\"app-parent\" id=\"$k\"><legend>$title</legend>"
                    . ($second === 'must' ? '' : '<div class="custom-control custom-checkbox mb-3"' . ($second === 'no' ? ' hidden' : '') . '><input type="checkbox" class="custom-control-input" id="' . $k . '_none" name="' . $k . '_none" value="1"' . ($none ? ' checked' : '') . '>'
                    . '<label class="custom-control-label" for="' . $k . '_none">No details for this parent</label><div class="invalid-feedback" id="' . $k . '_none_msg"></div></div>')
                    . '<div class="app-parent-fields">' . $group($k) . '</div></fieldset>';
            }
        }
        if (in_array('emergency', $groups, true)) {
            $people .= '<fieldset id="emergency"><legend>Emergency contact</legend><p>The person to call when we cannot reach ' . ($portal ? 'you' : 'the parents') . '.</p>' . $group('emergency') . '</fieldset>';
        }
        $pickup = '';
        foreach ([1, 2, 3] as $i) {
            if (in_array("pickup$i", $groups, true)) {
                $free = !$questions["pickup_name$i"][3];
                $pickup .= '<p class="mb-2"><strong>Person ' . $i . ($free ? ' <small class="text-muted">(if you like)</small>' : '') . '</strong></p>' . $group("pickup$i", 'col-md-4');
            }
        }
        $people .= $pickup === '' ? '' : '<fieldset id="pickup"><legend>Who may pick the child up</legend>' . $pickup . '</fieldset>';
        if ($people === '') {
            unset($steps['people']); // the school asks nothing here
        } else {
            $body['people'] = $people;
        }

        if ($hasDocs) {
            $body['documents'] = '<p>' . (in_array('must', application_documents_asked($pdo, $SCH), true) ? 'Documents marked with * must be sent before you can finish. ' : 'Send what you have now. ')
                . 'You can add more later from ' . ($portal ? 'the page of this application' : 'the status page') . '.</p>' . application_documents_html($pdo, $SCH, (string) ($o['ref'] ?? ''), 'upload.php', $o['upload'] ?? []);
        } else {
            unset($steps['documents']);
        }
        $body['terms'] = application_terms_html()
            . '<p>Please check that what you wrote is correct. Press "Finish" to send the application, or "Previous" to go back and change something.</p>'
            . '<div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="acceptTerms" name="acceptTerms" value="1"><label class="custom-control-label" for="acceptTerms">The information is correct and I accept the terms. *</label><div class="invalid-feedback" id="acceptTerms_msg"></div></div>';

        $head = $sections = '';
        $n = 0;
        foreach ($steps as $k => $title) {
            $n++;
            $head .= '<li class="' . ($n === 1 ? 'current' : 'disabled') . '"><a href="#step-' . $k . '" data-step="' . ($n - 1) . '"><span class="step-of">Step ' . $n . ' of ' . count($steps) . '</span><span class="number">' . $n . '.</span> ' . $h($title) . '</a></li>';
            $sections .= '<section class="app-step" id="step-' . $k . '" aria-label="' . $h($title) . '"' . ($n > 1 ? ' hidden' : '') . (['child' => ' data-draft="1"', 'people' => ' data-draft="2"'][$k] ?? '') . '>' . $body[$k] . '</section>';
        }
        $hidden = '';
        foreach ($o['hidden'] ?? [] as $k => $v) {
            $hidden .= '<input type="hidden" name="' . $h($k) . '" value="' . $h($v) . '">';
        }
        $config = json_encode(['draft' => !empty($o['draft']) || !empty($o['start']), 'start' => !empty($o['start']), 'portal' => $portal, 'demo' => application_demo_words(), 'keep' => (string) ($o['keep'] ?? ''), 'status' => (string) ($o['status'] ?? 'application-status.php')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $statusUrl = $h($o['status'] ?? 'application-status.php');
        // Shown in place of the form once it is sent (or was sent before, in another window).
        $sent = '<section class="app-sent" id="appSent" tabindex="-1" aria-live="polite" hidden><h2 id="sentTitle">Application sent</h2><p id="sentIntro">Thank you. The school has your application.</p>'
            . '<div class="app-ref"><span>Your reference number</span><strong id="sentRef"></strong></div><p id="sentKeep"></p>'
            . '<div class="app-pay" id="sentPay" hidden><p>Next, please pay the application fee of <strong>&#8358;<span id="amount"></span></strong> to ' . $h($SCH['bank_sentence'] ?? 'the school')
            . '. This fee is not returned.</p></div><div class="app-nav"><a href="#" class="btn btn-secondary" id="sentDocs" hidden>Add the documents</a><a href="' . $statusUrl . '" class="btn btn-primary app-status-link">See my application</a></div></section>';

        return application_form_css()
            . '<form id="applicationForm" class="app-form" action="save-application.php" method="post" novalidate>' . $hidden
            . '<div class="wizard"><div class="steps"><ul>' . $head . '</ul><div class="app-bar" aria-hidden="true"><span style="width:' . round(100 / max(1, $n)) . '%"></span></div></div><div class="app-steps">' . $sections . '</div></div>'
            . '<p class="app-note text-muted" id="appNote" role="status"></p>'
            . '<div class="app-nav"><button type="button" class="btn btn-secondary" id="appPrev" hidden>Previous</button><button type="button" class="btn btn-primary" id="appNext">Next</button></div></form>'
            . $sent
            . '<script>window.APPLICATION_FORM = ' . $config . ';</script>' . application_form_js();
    }

    function application_terms_html(): string
    {
        return <<<'HTML'
<ol class="app-terms">
  <li><strong>Application submission:</strong> By submitting this application form, you agree to provide accurate and complete information. Any false or misleading information may result in the rejection of your application or termination of enrollment if discovered at a later date.</li>
  <li><strong>Application fee:</strong> A non-refundable application fee is due upon submission of this application. Payment details will be provided upon completion of the form.</li>
  <li><strong>Enrollment process:</strong> Completion of this application does not guarantee admission. Admission decisions are made based on various factors including academic performance, conduct, and availability of space.</li>
  <li><strong>Acceptance:</strong> If your application is accepted, you agree to adhere to the rules, policies, and regulations of the school as outlined in the student handbook. Failure to comply may result in disciplinary action.</li>
  <li><strong>Tuition and fees:</strong> Tuition and fees are subject to change and are payable in accordance with the school's schedule. Failure to pay tuition and fees may result in the withholding of academic records or dismissal from the school.</li>
  <li><strong>Withdrawal:</strong> If you wish to withdraw your application or enrollment, written notice must be provided to the school administration. Refunds, if applicable, will be subject to the school's withdrawal policy.</li>
  <li><strong>Health and safety:</strong> The school reserves the right to require medical examinations and immunizations as deemed necessary for the health and safety of all students. Parents/guardians are responsible for informing the school of any health concerns or conditions.</li>
  <li><strong>Code of conduct:</strong> Students are expected to conduct themselves in a manner that upholds the values and principles of the school community. Any behavior deemed inappropriate or disruptive may result in disciplinary action.</li>
  <li><strong>Privacy:</strong> The information provided in this application will be treated confidentially and used only for the purpose of admission and enrollment at the school. Personal data will be handled in accordance with applicable privacy laws.</li>
  <li><strong>Agreement:</strong> By submitting this application form, you acknowledge that you have read, understood, and agree to abide by the terms and conditions outlined above.</li>
</ol>
HTML;
    }

    function application_form_css(): string
    {
        return <<<'HTML'
<style>
  .app-form .wizard { overflow: visible; }
  .app-form .steps ul { display: flex; gap: .5rem; padding: 0; margin: 0 0 1.5rem; list-style: none; }
  .app-form .wizard > .steps > ul > li { float: none !important; width: auto !important; flex: 1 1 0; min-width: 0; }
  .app-form .wizard > .steps > ul > li a { margin: 0 !important; height: 100%; }
  .app-form .step-of, .app-form .app-bar { display: none; }
  .app-form fieldset { min-width: 0; margin: 0 0 1.5rem; padding: 0; border: 0; }
  .app-form legend { width: auto; margin: 0 0 .5rem; font-size: 1.125rem; font-weight: 600; }
  .app-form .app-terms { padding-left: 1.5rem; }
  .app-form .app-terms { list-style: decimal; }
  .app-form .app-terms li { margin-bottom: .5rem; }
  .app-form .invalid-feedback.is-on { display: block; }
  .app-form .custom-control-input { display: block; }
  .app-form textarea { min-height: 64px; }
  .app-nav { display: flex; justify-content: flex-end; gap: .75rem; }
  .app-note { min-height: 1.5rem; margin: .5rem 0; }
  .app-note.is-bad { color: #b42318 !important; font-weight: 500; }
  .app-form [hidden], .app-nav [hidden], .app-sent[hidden], .app-sent [hidden] { display: none !important; }
  .app-sent:focus { outline: 0; }
  .app-ref { margin: 1rem 0; padding: 1rem; border: 2px dashed var(--accent-line); border-radius: 12px; background: var(--accent-subtle); }
  .app-ref span { display: block; color: var(--text-2); }
  .app-ref strong { font-size: 1.25rem; overflow-wrap: anywhere; user-select: all; }
  @media (max-width: 767.98px) {
    /* A phone shows the step you are on, with its name, and how far you are. */
    .app-form .steps ul { margin-bottom: .5rem; }
    .app-form .wizard > .steps > ul > li:not(.current) { display: none; }
    .app-form .wizard > .steps > ul > li.current a { padding: 0 !important; background: none !important; color: inherit !important; font-size: 1.25rem; font-weight: 600; line-height: 1.3; text-align: left; cursor: default; }
    .app-form .steps .current .step-of { display: block; font-size: .9375rem; font-weight: 400; }
    .app-form .steps .current .number { display: none; }
    .app-form .app-bar { display: block; height: 6px; margin-bottom: 1.5rem; border-radius: 3px; background: var(--border-2, #d5dae1); overflow: hidden; }
    .app-form .app-bar span { display: block; height: 100%; border-radius: 3px; background: var(--accent, #1d4ed8); transition: width .2s; }
    .app-form .form-control { min-height: 44px; font-size: 1rem; }
    .app-nav .btn { flex: 1 1 0; min-height: 48px; }
  }
</style>
HTML;
    }

    function application_form_js(): string
    {
        return <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
  var set = window.APPLICATION_FORM, form = document.getElementById('applicationForm');
  if (!form) return;
  var steps = [].slice.call(form.querySelectorAll('.app-step')), tabs = [].slice.call(form.querySelectorAll('.steps li'));
  var prev = document.getElementById('appPrev'), next = document.getElementById('appNext'), note = document.getElementById('appNote');
  var now = 0, busy = false;

  function say(text, bad) { note.textContent = text || ''; note.classList.toggle('is-bad', !!bad); }
  function show(i, still) {
    now = i;
    steps.forEach(function (s, n) { s.hidden = n !== i; });
    tabs.forEach(function (t, n) { t.className = n === i ? 'current' : (n < i ? 'done' : 'disabled'); });
    form.querySelector('.app-bar span').style.width = 100 * (i + 1) / steps.length + '%';
    prev.hidden = i === 0;
    next.textContent = i === steps.length - 1 ? 'Finish' : 'Next';
    if (!still) { form.scrollIntoView({ block: 'start' }); window.scrollBy(0, -80); }
  }
  function mark(el, text) {
    el.classList.toggle('is-invalid', !!text);
    if (text) el.setAttribute('aria-describedby', el.id + '_msg'); else el.removeAttribute('aria-describedby');
    var msg = document.getElementById(el.id + '_msg');
    if (msg) { msg.textContent = text || ''; msg.classList.toggle('is-on', !!text); }
  }
  /* Opens the step the question is on and puts the message under it. */
  function wrong(id, text) {
    var el = document.getElementById(id), step = el && steps.indexOf(el.closest('.app-step'));
    if (!el || step < 0) { say(text + (el || !id ? '' : ' Please open this page again: the school has changed the form.'), true); return; }
    if (step !== now) show(step, true);
    mark(el, text);
    el.scrollIntoView({ block: 'center' });
    el.focus({ preventScroll: true });
    say('');
  }
  function words(el) {
    var l = form.querySelector('label[for="' + el.id + '"]');
    return l ? l.textContent.replace(/[\s*?]+$/, '') : 'this';
  }
  /* The same rules as on the server (application_check), which has the last word. */
  function problem(el) {
    var v = el.value.trim();
    if (!v) return el.dataset.must ? (el.tagName === 'SELECT' ? 'Please choose: ' : 'Please fill in: ') + words(el) + '.' : '';
    if (v === el.dataset.was) return '';
    if (el.type === 'date' && el.max && v > el.max) return 'This day has not come yet.';
    if (el.type === 'date' && el.min && v < el.min) return 'Please check the year. The child would be more than 25 years old.';
    if (el.type === 'tel' && v.replace(/\D/g, '').length < 7) return 'Please enter a phone number with at least 7 digits.';
    if (el.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Please enter a valid email address.';
    if (el.type === 'number' && !(Number(v) >= 1)) return 'Please enter a number.';
    return '';
  }
  function stepIsFine() {
    var first = null;
    steps[now].querySelectorAll('.form-control').forEach(function (el) {
      if (el.disabled) return;
      var p = el.validity && el.validity.badInput ? 'Please check: ' + words(el) + '.' : problem(el);
      mark(el, p);
      if (p && !first) first = [el.id, p];
    });
    if (!first && steps[now].id === 'step-documents') {
      if (window.APPLICATION_UPLOADS > 0) { say('A file is still being sent. Please wait a moment.', true); return false; }
      var doc = steps[now].querySelector('.app-file[data-must]:not(.is-sent)');
      if (doc) { docMissing(doc.id, 'Please send this document.'); return false; }
    }
    var f = document.getElementById('father_none'), m = document.getElementById('mother_none');
    if (f && steps[now].contains(f) && f.checked && m.checked) { mark(m, 'Please give the details of at least one parent or guardian.'); first = ['mother_none', 'Please give the details of at least one parent or guardian.']; }
    var ok = document.getElementById('acceptTerms');
    if (steps[now].contains(ok) && !ok.checked) first = ['acceptTerms', 'Please tick this box before you send the application.'];
    if (first) wrong(first[0], first[1]);
    return !first;
  }
  function docMissing(id, text) {
    var box = document.getElementById(id), step = box && steps.indexOf(box.closest('.app-step'));
    if (!box) { say(text + ' Please open this page again: the school has changed the form.', true); return; }
    if (step !== now) show(step, true);
    var m = box.querySelector('.app-file-msg');
    m.textContent = text;
    m.classList.add('is-bad');
    box.scrollIntoView({ block: 'center' });
    box.focus({ preventScroll: true });
  }
  function skip(box) {
    box.closest('.app-parent').querySelector('.app-parent-fields').hidden = box.checked;
    box.closest('.app-parent').querySelectorAll('.app-parent-fields .form-control').forEach(function (el) { el.disabled = box.checked; });
  }
  form.querySelectorAll('.app-parent > .custom-control input').forEach(function (box) {
    skip(box);
    box.addEventListener('change', function () { skip(box); mark(document.getElementById('father_none'), ''); mark(document.getElementById('mother_none'), ''); });
  });
  /* The school asks for one parent only: the other part is put away. */
  function onlyOne() {
    var one = form.querySelector('input[name="one_parent"]:checked');
    if (!one) return;
    ['father', 'mother'].forEach(function (k) {
      var box = document.getElementById(k + '_none');
      box.checked = k !== one.value;
      document.getElementById(k).hidden = box.checked;
      skip(box);
    });
  }
  form.querySelectorAll('input[name="one_parent"]').forEach(function (r) { r.addEventListener('change', onlyOne); });
  onlyOne();
  form.addEventListener('input', function (e) { if (e.target.classList.contains('is-invalid')) mark(e.target, ''); });

  /* In the parent portal the answers stay in this browser tab until they are sent. */
  function keep() {
    if (!set.keep) return;
    var all = {};
    form.querySelectorAll('.form-control').forEach(function (el) { if (el.value) all[el.id] = el.value; });
    try { sessionStorage.setItem(set.keep, JSON.stringify(all)); } catch (e) { }
  }
  if (set.keep) {
    try {
      var all = JSON.parse(sessionStorage.getItem(set.keep) || '{}');
      Object.keys(all).forEach(function (id) { var el = document.getElementById(id); if (el && form.contains(el)) el.value = all[id]; });
    } catch (e) { }
    form.addEventListener('input', keep);
    form.addEventListener('change', keep);
  }

  function send(extra, done, failed) {
    if (busy) return;
    busy = true;
    next.disabled = prev.disabled = true;
    var data = new FormData(form);
    if (window.CSRF_TOKEN) data.set('csrf_token', window.CSRF_TOKEN);
    Object.keys(extra).forEach(function (k) { data.set(k, extra[k]); });
    fetch(form.getAttribute('action'), { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': window.CSRF_TOKEN || '' } })
      .then(function (r) { return r.json(); })
      .then(function (r) { free(); done(r); }, function () { free(); failed(); });
    function free() { busy = false; next.disabled = prev.disabled = false; }
  }
  function finished(r, before) {
    form.hidden = true;
    document.querySelectorAll('.app-intro').forEach(function (e) { e.hidden = true; });
    if (before) {
      document.getElementById('sentTitle').textContent = 'This application was sent before';
      document.getElementById('sentIntro').textContent = 'You have sent this application already. You do not need to send it again.';
    }
    document.getElementById('amount').textContent = r.amount || '';
    document.getElementById('sentPay').hidden = !r.amount;
    document.getElementById('sentRef').textContent = r.ref || '';
    document.querySelector('#appSent .app-ref').hidden = !r.ref;
    document.getElementById('sentKeep').textContent = r.mail_to ? 'We have sent this number and what to do next to ' + r.mail_to + '.' + (set.demo || '')
      : (r.ref ? 'Please write this number down or take a picture of this page. We could not send it to you by email, and you need it to follow the application.' : '');
    if (r.status_page) document.querySelectorAll('.app-status-link').forEach(function (a) { a.href = r.status_page; });
    var docs = document.getElementById('sentDocs');
    if (r.docs_page) { docs.href = r.docs_page; docs.hidden = false; }
    var box = document.getElementById('appSent');
    box.hidden = false;
    box.scrollIntoView({ block: 'start' });
    window.scrollBy(0, -80);
    box.focus({ preventScroll: true });
  }
  function refused(r) {
    if (r.code === 'already_submitted') { finished(r, true); return; }
    if (r.token) window.CSRF_TOKEN = r.token;
    var text = r.message || 'Your application could not be sent. Please try again.';
    if (r.field && r.field.indexOf('doc_') === 0) docMissing(r.field, text);
    else if (r.field) wrong(r.field, text); else say(text, true);
  }
  next.addEventListener('click', function () {
    if (busy || !stepIsFine()) return;
    say('');
    if (now < steps.length - 1) {
      if (!set.draft || !steps[now].dataset.draft) { show(now + 1); return; }
      send({ draft: steps[now].dataset.draft }, function (r) {
        if (!r.success) { refused(r); return; }
        if (r.ref && !form.querySelector('input[name="ref"]')) { // the application has a number from now on
          var ref = document.createElement('input');
          ref.type = 'hidden'; ref.name = 'ref'; ref.value = r.ref;
          form.appendChild(ref);
          try { sessionStorage.removeItem(set.keep); set.keep = ''; history.replaceState(null, '', 'apply.php?ref=' + encodeURIComponent(r.ref)); } catch (e) { }
        }
        steps[now].querySelectorAll('.form-control').forEach(function (el) { el.dataset.was = el.value.trim(); });
        show(now + 1);
        say(set.portal ? 'Your answers are saved. You can close this page and go on later from your list of applications.' : 'Your answers are saved. You can close this page and go on later with your reference number.');
      }, function () {
        if (set.start && !form.querySelector('input[name="ref"]')) { say('Your answers could not be saved. Please check your connection and try again.', true); return; }
        show(now + 1);
        say('Your answers could not be saved just now. Please check your connection and keep this page open.', true);
      });
      return;
    }
    send({}, function (r) {
      if (!r.success) { refused(r); return; }
      try { if (set.keep) sessionStorage.removeItem(set.keep); } catch (e) { }
      finished(r, false);
    }, function () { say('Your application could not be sent. Please check your connection and try again. Your answers are still here.', true); });
  });
  prev.addEventListener('click', function () { if (!busy) { say(''); show(now - 1); } });
  form.querySelector('.steps').addEventListener('click', function (e) {
    var a = e.target.closest('a');
    if (!a) return;
    e.preventDefault();
    if (!busy && Number(a.dataset.step) < now) { say(''); show(Number(a.dataset.step)); }
  });
  form.addEventListener('submit', function (e) { e.preventDefault(); next.click(); });
});
</script>
HTML;
    }
}
