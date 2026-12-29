<?php
// Settings > Admissions: which questions of the admission form must be answered, may be left empty, or are not asked,
// and which documents the family is asked for. Used by includes/application-form.php and includes/application-documents.php.
//
// Kept in app_settings as application_rules: JSON {"student_genotype": "no", "doc_birth": "must"} with only what differs
// from the starting values, so a school that never opened this page keeps the form as it always was.
// The child's name, the class and one parent with a phone number are always asked: they are not in these lists.

if (!function_exists('application_rule_groups')) {
    /** [group => [title, explanation, [key => words]]] */
    function application_rule_groups(): array
    {
        return [
            'child' => ['About the child', "The child's name and the class are always asked.", [
                'student_gender' => 'Gender', 'student_dob' => 'Date of birth', 'student_country' => 'Nationality', 'student_state' => 'State of origin',
                'student_origin' => 'Place of origin', 'student_address' => 'Home address', 'student_pos_in_family' => 'Position in the family',
                'student_prev_school' => 'Previous school', 'student_languages' => 'Languages the child can speak']],
            'why' => ['Why they chose the school', '', ['referrer' => 'How they heard about the school', 'rfj' => 'Reasons for joining']],
            'health' => ['Health', '', ['student_genotype' => 'Genotype', 'student_bloodGroup' => 'Blood group', 'student_allergies' => 'Allergies',
                'student_learning_disorder' => 'Learning difficulty', 'student_health_info' => 'Other health information']],
            'likes' => ['Likes and dislikes', '', ['student_likes' => 'Likes', 'student_dislikes' => 'Dislikes']],
            'islamic' => ['Islamic questions', '', ['student_juz_memorised' => 'Juz memorised', 'student_kyh' => 'Know your huruf?', 'student_quran' => "Can blend the Qur'an?"]],
            'parents' => ['Parents and their work', 'The name and phone number of one parent or guardian are always asked. In the parent portal nothing is asked about the parents: the school knows the account.', [
                'second_parent' => 'The second parent', 'parent_email' => 'Email address', 'parent_state' => 'State of origin of the parent',
                'parent_job' => 'Job', 'parent_office' => 'Office address', 'parent_ps' => 'Parenting style at home']],
            'people' => ['Emergency contact and pickup', '', ['emergency' => 'Emergency contact', 'pickup1' => 'First person who may pick the child up',
                'pickup23' => 'Second and third pickup person']],
            'documents' => ['Documents', 'The family sends each one in its own place, and you see its name on the application.', array_combine(
                array_map(static fn($k) => "doc_$k", array_keys(application_document_kinds())), array_column(application_document_kinds(), 0))],
        ];
    }

    /** The documents: [kind => [name, more words for the family, 'picture' when it must be a picture]] */
    function application_document_kinds(): array
    {
        return [
            'birth' => ['Birth certificate', '', ''],
            'photo' => ['Passport photo of the child', 'A clear picture of the face.', 'picture'],
            'result' => ['Last school result', '', ''],
            'immunisation' => ['Immunisation card', '', ''],
            'health' => ['Health records', 'Only from a government or government accredited hospital.', ''],
            'parent_photo' => ['Passport photo of each parent or guardian', '', 'picture'],
            'parent_id' => ["Parents' ID", "Office ID card, driver's licence or international passport of each parent or guardian.", ''],
            'other' => ['Any other document', '', ''],
        ];
    }

    /** What may be chosen for a key: [value => words]. */
    function application_rule_choices(string $key): array
    {
        if ($key === 'second_parent') {
            return ['must' => 'Both parents must be given', 'ask' => 'May be left out', 'no' => 'Ask for one parent only'];
        }
        if ($key === 'doc_other') { // nobody can be made to send a document without a name
            return ['ask' => 'May be sent', 'no' => 'Not asked'];
        }
        return strpos($key, 'doc_') === 0 ? ['must' => 'Must be sent', 'ask' => 'May be sent', 'no' => 'Not asked']
            : ['must' => 'Must be answered', 'ask' => 'May be left empty', 'no' => 'Not asked'];
    }

    /** The starting values: the form as it was before schools could choose. */
    function application_rule_start(bool $firstSchool): array
    {
        $optional = ['student_pos_in_family', 'student_prev_school', 'second_parent', 'parent_state', 'parent_job', 'parent_office', 'parent_ps', 'pickup23'];
        $out = [];
        foreach (application_rule_groups() as $group => [, , $keys]) {
            foreach ($keys as $key => $_) {
                $out[$key] = in_array($key, $optional, true) || $group === 'documents' || ($group === 'islamic' && !$firstSchool) ? 'ask' : 'must';
            }
        }
        return $out;
    }

    /** The rules in use: [key => must|ask|no]. */
    function application_rules(PDO $pdo, array $SCH, bool $again = false): array
    {
        static $rules = null;
        if ($rules === null || $again) {
            $rules = application_rule_start(school_info_is_first_school($SCH['name'] ?? ''));
            $own = json_decode(application_setting($pdo, 'application_rules'), true);
            foreach (is_array($own) ? $own : [] as $k => $v) {
                if (isset($rules[$k]) && is_string($v) && isset(application_rule_choices((string) $k)[$v])) {
                    $rules[$k] = $v;
                }
            }
        }
        return $rules;
    }

    /** The rule a question of the form follows, or '' for one that is always asked. */
    function application_rule_key(string $question): string
    {
        if (preg_match('/^(?:father|mother)_(email|state|job|office|ps)$/', $question, $m)) {
            return 'parent_' . $m[1];
        }
        if (preg_match('/^pickup_[a-z]+([123])$/', $question, $m)) {
            return $m[1] === '1' ? 'pickup1' : 'pickup23';
        }
        if (strpos($question, 'emergency_') === 0) {
            return 'emergency';
        }
        return preg_match('/^(student_(firstName|lastName)|class_id|(father|mother)_\w+)$/', $question) ? '' : $question;
    }

    /** The questions with the school's rules: what is not asked is taken out. */
    function application_rules_apply(array $questions, array $rules): array
    {
        foreach ($questions as $name => $q) {
            $rule = $rules[application_rule_key($name)] ?? '';
            if ($rule === 'no') {
                unset($questions[$name]);
            } elseif ($rule !== '') {
                $questions[$name][3] = $rule === 'must';
            }
        }
        return $questions;
    }

    /**
     * What was sent, with the ticks "No details for this parent" as the school's rule for the second parent wants them.
     * 'must': no part can be skipped. 'no': exactly one part counts, the one that was chosen.
     */
    function application_parents_post(array $questions, array $post, string $second): array
    {
        if (!isset($questions['father_firstName']) || $second === 'ask') {
            return $post;
        }
        unset($post['father_none'], $post['mother_none']);
        if ($second === 'no') {
            $one = $post['one_parent'] ?? '';
            if (!in_array($one, ['father', 'mother'], true)) {
                $one = trim(is_string($post['father_firstName'] ?? null) ? $post['father_firstName'] : '') === '' && !empty($post['mother_firstName']) ? 'mother' : 'father';
            }
            $post[($one === 'father' ? 'mother' : 'father') . '_none'] = '1';
        }
        return $post;
    }
}
