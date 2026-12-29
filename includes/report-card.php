<?php
/**
 * The school's own report card format (Assessments > Result format).
 *
 *  - rf_*: formats, the pictures in them, and which format a class uses.
 *  - rc_*: everything a report card can show for a pupil and term, ready to print.
 *
 * A format is a list of blocks placed on the paper in millimetres. The browser draws it (ui/report-card.js),
 * the same way in the builder and on paper. Marks are only read here, with the same rules as the result pages
 * and the broadsheet. Until the school has run Settings > Database update and published a format, rf_ready() or
 * rf_for_class() says so and every page keeps the standard printout.
 */
require_once __DIR__ . '/grading.php';
require_once __DIR__ . '/result-marks.php';
require_once __DIR__ . '/term-days.php';
require_once __DIR__ . '/result-class.php';
require_once __DIR__ . '/result-teacher.php';

const RF_PAPERS = ['A4' => [210, 297], 'A5' => [148, 210], 'Letter' => [216, 279], 'Legal' => [216, 356]];
const RF_FONTS = ['Arial', 'Georgia', 'Times New Roman', 'Verdana', 'Tahoma', 'Trebuchet MS', 'Garamond', 'Courier New'];
const RF_REMARKS = [
    'class_teacher' => "Class teacher's comment",
    'school_head' => "Head of school's comment",
    'primary_head' => "Head of primary's comment",
    'islamiyya_teacher' => "Islamiyya teacher's comment",
    'islamiyya_head' => "Head of Islamiyya's comment",
];

if (!function_exists('rf_ready')) {
    /** The tables are there (false until the school runs Settings > Database update). */
    function rf_ready(PDO $pdo): bool
    {
        static $ok = null;
        if ($ok === null) {
            try {
                foreach (['result_formats', 'result_format_use', 'result_signatures', 'result_rating_items', 'result_ratings'] as $t) {
                    $pdo->query("SELECT 1 FROM $t LIMIT 1");
                }
                $ok = true;
            } catch (PDOException $e) {
                $ok = false;
            }
        }
        return $ok;
    }

    /** What a report card can say about a pupil: key => [label, group]. Also the {words} of a text block. */
    function rc_fields(): array
    {
        return [
            'student_name' => ['Name', 'Pupil'], 'first_name' => ['First name', 'Pupil'], 'last_name' => ['Last name', 'Pupil'],
            'admission_no' => ['Admission No.', 'Pupil'], 'gender' => ['Gender', 'Pupil'], 'dob' => ['Date of birth', 'Pupil'], 'age' => ['Age', 'Pupil'],
            'class' => ['Class', 'Pupil'], 'second_class' => ['Second class', 'Pupil'], 'class_size' => ['Number in class', 'Pupil'],
            'term' => ['Term', 'Term'], 'session' => ['Session', 'Term'], 'term_ends' => ['Term ended', 'Term'], 'next_term' => ['Next term begins', 'Term'],
            'days_opened' => ['Days school opened', 'Term'], 'days_present' => ['Days present', 'Term'], 'days_absent' => ['Days absent', 'Term'],
            'total' => ['Total marks', 'Performance'], 'total_possible' => ['Total obtainable', 'Performance'], 'average' => ['Average', 'Performance'],
            'position' => ['Position', 'Performance'], 'grade' => ['Overall grade', 'Performance'], 'grade_remark' => ['Overall remark', 'Performance'],
            'subjects' => ['Subjects taken', 'Performance'], 'class_average' => ['Class average', 'Performance'],
            'highest_average' => ['Highest average in class', 'Performance'], 'lowest_average' => ['Lowest average in class', 'Performance'],
            'cum_average' => ['Cumulative average', 'Performance'], 'cum_position' => ['Cumulative position', 'Performance'],
            'class_teacher_name' => ['Class teacher', 'Staff'], 'assistant_name' => ['Assistant teacher', 'Staff'],
            'office_held' => ['Office held', 'Other details'], 'award' => ['Award', 'Other details'], 'contributions' => ['Significant contribution', 'Other details'],
            'start_height' => ['Height, start of term', 'Other details'], 'end_height' => ['Height, end of term', 'Other details'],
            'start_weight' => ['Weight, start of term', 'Other details'], 'end_weight' => ['Weight, end of term', 'Other details'],
            'school_name' => ['School name', 'School'], 'school_address' => ['School address', 'School'], 'school_email' => ['School email', 'School'],
            'today' => ['Date printed', 'School'],
        ];
    }

    /** Columns a marks table can have (type:<name> = one assessment by its name). */
    function rc_columns(): array
    {
        return ['subject' => 'Subject', 'n' => 'S/N', 'ca' => 'C.A.s (each)', 'ca_total' => 'C.A. total', 'exam' => 'Exam', 'total' => 'Total',
            'grade' => 'Grade', 'remark' => 'Remark', 'high' => 'Highest in class', 'low' => 'Lowest in class', 'avg' => 'Class average', 'pos' => 'Position',
            't1' => '1st term', 't2' => '2nd term', 't3' => '3rd term', 'cum' => 'Cumulative', 'cum_grade' => 'Cumulative grade'];
    }

    // ------------------------------------------------------------------ the design

    function rf_paper(array $d): array
    {
        [$w, $h] = RF_PAPERS[$d['paper'] ?? 'A4'] ?? RF_PAPERS['A4'];
        return ($d['orient'] ?? '') === 'landscape' ? [$h, $w] : [$w, $h];
    }

    /** A design as it may be stored: only known blocks, options and sizes; anything else is dropped. */
    function rf_clean($d): array
    {
        $d = is_array($d) ? $d : [];
        $num = static fn($v, float $lo, float $hi, float $def): float => is_numeric($v) && is_finite((float) $v) ? round(max($lo, min($hi, (float) $v)), 2) : $def;
        $str = static fn($v, int $max): string => is_string($v) ? mb_substr(mb_scrub(str_replace("\0", '', $v)), 0, $max) : '';
        $pick = static fn($v, array $of, $def) => in_array($v, $of, true) ? $v : $def;
        $col = static fn($v, string $def): string => is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtolower($v) : $def;
        $file = static fn($v): string => is_string($v) && preg_match('/^[a-f0-9]{32}\.(png|jpg)$/', $v) ? $v : '';
        $list = static fn($v): array => is_array($v) ? array_values(array_filter($v, 'is_array')) : [];

        $out = ['v' => 1, 'paper' => $pick($d['paper'] ?? '', array_keys(RF_PAPERS), 'A4'), 'orient' => $pick($d['orient'] ?? '', ['portrait', 'landscape'], 'portrait'),
            'pages' => (int) $num($d['pages'] ?? 1, 1, 2, 1), 'font' => $pick($d['font'] ?? '', RF_FONTS, 'Arial')];
        $t = is_array($d['trace'] ?? null) ? $d['trace'] : [];
        if ($file($t['src'] ?? '') !== '') {
            $out['trace'] = ['src' => $file($t['src']), 'pg' => (int) $num($t['pg'] ?? 0, 0, $out['pages'] - 1, 0), 'x' => $num($t['x'] ?? 0, -400, 400, 0), 'y' => $num($t['y'] ?? 0, -400, 400, 0),
                'w' => $num($t['w'] ?? 210, 20, 900, 210), 'r' => $num($t['r'] ?? 0, -180, 180, 0), 'o' => $num($t['o'] ?? 0.35, 0.05, 1, 0.35)];
        }
        $blocks = [];
        $ids = [];
        foreach (array_slice($list($d['blocks'] ?? null), 0, 200) as $b) {
            $type = $b['t'] ?? '';
            $p = is_array($b['p'] ?? null) ? $b['p'] : [];
            $s = is_array($b['s'] ?? null) ? $b['s'] : [];
            switch ($type) {
                case 'text':
                    $q = ['text' => $str($p['text'] ?? '', 3000)];
                    break;
                case 'details':
                    $f = [];
                    foreach (array_slice($list($p['fields'] ?? null), 0, 40) as $x) {
                        $k = $str($x['k'] ?? '', 60);
                        if (isset(rc_fields()[$k])) {
                            $f[] = ['k' => $k, 'label' => $str($x['label'] ?? '', 80)];
                        }
                    }
                    $q = ['fields' => $f, 'cols' => (int) $num($p['cols'] ?? 2, 1, 6, 2), 'lay' => $pick($p['lay'] ?? '', ['line', 'table', 'stack'], 'line'),
                        'empty' => $pick($p['empty'] ?? '', ['blank', 'dash', 'hide'], 'blank'), 'lc' => $col($p['lc'] ?? '', '#444444'), 'bold' => !empty($p['bold'])];
                    break;
                case 'marks':
                    $c = [];
                    foreach (array_slice($list($p['cols'] ?? null), 0, 24) as $x) {
                        $k = $str($x['k'] ?? '', 60);
                        if (isset(rc_columns()[$k]) || (strpos($k, 'type:') === 0 && trim(substr($k, 5)) !== '')) {
                            $c[] = ['k' => $k, 'label' => $str($x['label'] ?? '', 60), 'w' => $num($x['w'] ?? 0, 0, 100, 0)];
                        }
                    }
                    $q = ['src' => $pick($p['src'] ?? '', ['main', 'second'], 'main'), 'cols' => $c, 'hb' => $col($p['hb'] ?? '', '#1f3a5f'), 'hc' => $col($p['hc'] ?? '', '#ffffff'),
                        'grid' => $pick($p['grid'] ?? '', ['all', 'rows', 'none'], 'all'), 'gc' => $col($p['gc'] ?? '', '#9aa3af'), 'stripe' => !empty($p['stripe']),
                        'sc' => $col($p['sc'] ?? '', '#f3f5f8'), 'skip' => !empty($p['skip']), 'sum' => !empty($p['sum']), 'fill' => !empty($p['fill']), 'up' => !empty($p['up'])];
                    break;
                case 'gradekey':
                    $q = ['lay' => $pick($p['lay'] ?? '', ['row', 'table'], 'row'), 'title' => $str($p['title'] ?? '', 80), 'hb' => $col($p['hb'] ?? '', '#1f3a5f'), 'hc' => $col($p['hc'] ?? '', '#ffffff'), 'gc' => $col($p['gc'] ?? '', '#9aa3af')];
                    break;
                case 'ratings':
                    $q = ['grp' => $str($p['grp'] ?? '', 60), 'title' => $str($p['title'] ?? '', 80), 'show' => $pick($p['show'] ?? '', ['value', 'ticks', 'word'], 'value'),
                        'hb' => $col($p['hb'] ?? '', '#1f3a5f'), 'hc' => $col($p['hc'] ?? '', '#ffffff'), 'gc' => $col($p['gc'] ?? '', '#9aa3af'), 'fill' => !empty($p['fill'])];
                    break;
                case 'ratingkey':
                    $q = ['title' => $str($p['title'] ?? '', 80)];
                    break;
                case 'comment':
                    $q = ['k' => $pick($p['k'] ?? '', array_keys(RF_REMARKS), 'class_teacher'), 'label' => $str($p['label'] ?? '', 120), 'lines' => !empty($p['lines'])];
                    break;
                case 'sign':
                    $q = ['who' => $pick($p['who'] ?? '', ['head', 'teacher', 'second', 'stamp', 'none'], 'none'), 'label' => $str($p['label'] ?? '', 120), 'line' => !empty($p['line']), 'date' => !empty($p['date'])];
                    break;
                case 'image':
                    $q = ['src' => $file($p['src'] ?? ''), 'fit' => $pick($p['fit'] ?? '', ['contain', 'cover', 'fill'], 'contain'), 'o' => $num($p['o'] ?? 1, 0.03, 1, 1)];
                    break;
                case 'logo':
                case 'photo':
                    $q = ['shape' => $pick($p['shape'] ?? '', ['square', 'round'], 'square'), 'o' => $num($p['o'] ?? 1, 0.03, 1, 1)];
                    break;
                case 'line':
                case 'box':
                    $q = ['dash' => !empty($p['dash'])];
                    break;
                default:
                    continue 2;
            }
            $id = is_string($b['id'] ?? null) && preg_match('/^[a-z0-9]{1,12}$/', $b['id']) && !isset($ids[$b['id']]) ? $b['id'] : 'b' . (count($blocks) + 1) . bin2hex(random_bytes(2));
            $ids[$id] = 1;
            $bg = $s['bg'] ?? '';
            $blocks[] = ['id' => $id, 't' => $type, 'pg' => min($out['pages'] - 1, (int) $num($b['pg'] ?? 0, 0, 1, 0)),
                'x' => $num($b['x'] ?? 0, -100, 450, 0), 'y' => $num($b['y'] ?? 0, -100, 450, 0), 'w' => $num($b['w'] ?? 40, 0.5, 450, 40), 'h' => $num($b['h'] ?? 10, 0.5, 450, 10),
                'lock' => !empty($b['lock']), 'p' => $q,
                's' => ['font' => $pick($s['font'] ?? '', RF_FONTS, ''), 'size' => $num($s['size'] ?? 10, 4, 96, 10), 'b' => !empty($s['b']), 'i' => !empty($s['i']), 'u' => !empty($s['u']),
                    'up' => !empty($s['up']), 'al' => $pick($s['al'] ?? '', ['left', 'center', 'right', 'justify'], 'left'), 'va' => $pick($s['va'] ?? '', ['top', 'middle', 'bottom'], 'top'),
                    'c' => $col($s['c'] ?? '', '#111111'), 'bg' => $bg === '' ? '' : $col($bg, ''), 'bc' => $col($s['bc'] ?? '', '#333333'), 'bw' => $num($s['bw'] ?? 0, 0, 6, 0),
                    'r' => $num($s['r'] ?? 0, 0, 40, 0), 'pad' => $num($s['pad'] ?? 0, 0, 20, 0), 'lh' => $num($s['lh'] ?? 1.25, 0.8, 3, 1.25)]];
        }
        $out['blocks'] = $blocks;
        return $out;
    }

    function rf_json(array $d): string
    {
        return (string) json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** JSON for inside a <script>. */
    function rf_js($v): string
    {
        return (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    function rf_get(PDO $pdo, int $id): ?array
    {
        $st = $pdo->prepare('SELECT * FROM result_formats WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** [class => ..., section => ..., all => 0] => format id, published formats only. */
    function rf_uses(PDO $pdo): array
    {
        static $u = null;
        if ($u === null) {
            $u = ['all' => [], 'section' => [], 'class' => []];
            foreach ($pdo->query('SELECT u.scope, u.scope_id, u.format_id FROM result_format_use u INNER JOIN result_formats f ON f.id = u.format_id AND f.live IS NOT NULL') as $r) {
                $u[$r['scope']][(int) $r['scope_id']] = (int) $r['format_id'];
            }
        }
        return $u;
    }

    /** The published format a class prints with, or 0. $own = only one chosen for the class or its section (not the whole school's). */
    function rf_for_class(PDO $pdo, $classId, bool $own = false): int
    {
        if (!rf_ready($pdo)) {
            return 0;
        }
        static $section = null;
        $u = rf_uses($pdo);
        $classId = (int) $classId;
        if (isset($u['class'][$classId])) {
            return $u['class'][$classId];
        }
        if ($section === null) {
            $section = $pdo->query('SELECT id, section_id FROM classes')->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        $s = (int) ($section[$classId] ?? 0);
        return $u['section'][$s] ?? ($own ? 0 : ($u['all'][0] ?? 0));
    }

    // ------------------------------------------------------------------ pictures

    function rf_dir(): string
    {
        return dirname(__DIR__) . '/uploads/result-formats';
    }

    /** Saves a picture (PNG keeps its see-through parts) and returns its file name. Throws a message for the person. */
    function rf_image_save(string $path, int $maxSide = 1600): string
    {
        $i = @getimagesize($path);
        if (!$i || !in_array($i[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            throw new RuntimeException('Please choose a JPG, PNG or WebP picture.');
        }
        if ($i[0] * $i[1] > 50000000) {
            throw new RuntimeException('That picture is too large. Please use one under 50 megapixels.');
        }
        if (!function_exists('imagecreatefromstring')) {
            throw new RuntimeException('This server cannot read pictures (the PHP "gd" extension is off).');
        }
        if (function_exists('ini_set')) {
            @ini_set('memory_limit', '512M');
        }
        $img = @imagecreatefromstring((string) file_get_contents($path));
        if (!$img) {
            throw new RuntimeException('That picture could not be read. Please try another one.');
        }
        if ($i[2] === IMAGETYPE_JPEG) {
            require_once __DIR__ . '/student-photo.php';
            $img = student_photo_orient($img, $path) ?: $img;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $k = min(1, $maxSide / max($w, $h));
        $nw = max(1, (int) round($w * $k));
        $nh = max(1, (int) round($h * $k));
        $png = $i[2] !== IMAGETYPE_JPEG;
        $dst = imagecreatetruecolor($nw, $nh);
        if ($png) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $dir = rf_dir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            throw new RuntimeException('The picture could not be saved: the folder uploads/result-formats is not writable.');
        }
        if (!is_file("$dir/.htaccess")) {
            @file_put_contents("$dir/.htaccess", "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n");
        }
        $name = bin2hex(random_bytes(16)) . ($png ? '.png' : '.jpg');
        if (!($png ? @imagepng($dst, "$dir/$name", 6) : @imagejpeg($dst, "$dir/$name", 88))) {
            throw new RuntimeException('The picture could not be saved: the folder uploads/result-formats is not writable.');
        }
        return $name;
    }

    /** What went wrong with an upload, or null. */
    function rf_upload_error($f): ?string
    {
        require_once __DIR__ . '/staff-files.php';
        return staff_files_check_upload($f, 12 * 1024 * 1024);
    }

    /** One portal's result-image.php. $all = may also open pictures of unpublished designs (people who can edit formats). */
    function rf_image_send(PDO $pdo, bool $all): void
    {
        $f = is_string($_GET['f'] ?? null) ? $_GET['f'] : '';
        $ok = (bool) preg_match('/^[a-f0-9]{32}\.(png|jpg)$/', $f) && rf_ready($pdo);
        if ($ok && !$all) {
            $st = $pdo->prepare('SELECT 1 FROM result_signatures WHERE file = ? UNION SELECT 1 FROM result_formats WHERE live LIKE ? LIMIT 1');
            $st->execute([$f, '%' . $f . '%']);
            $ok = (bool) $st->fetchColumn();
        }
        $path = rf_dir() . '/' . $f;
        if (!$ok || !is_file($path)) {
            http_response_code(404);
            exit;
        }
        session_write_close();
        header('Content-Type: ' . (substr($f, -3) === 'png' ? 'image/png' : 'image/jpeg'));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=86400');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    // ------------------------------------------------------------------ behaviour and skills

    /** The usual lists, used until the school changes them. */
    function rf_rating_defaults(): array
    {
        return ['Behaviour' => ['Punctuality', 'Neatness', 'Politeness', 'Honesty', 'Attentiveness in class', 'Relationship with others', 'Self control', 'Leadership'],
            'Skills' => ['Handwriting', 'Verbal fluency', 'Games and sports', 'Drawing and painting', 'Handling of tools', 'Memorisation']];
    }

    /** Value => meaning, best first. */
    function rf_rating_scale(PDO $pdo): array
    {
        try {
            $v = json_decode((string) $pdo->query("SELECT value FROM app_settings WHERE name = 'result_rating_scale'")->fetchColumn(), true);
        } catch (PDOException $e) {
            $v = null;
        }
        $out = [];
        foreach (is_array($v) ? $v : [] as $r) {
            if (is_array($r) && trim((string) ($r[0] ?? '')) !== '') {
                $out[(string) $r[0]] = (string) ($r[1] ?? '');
            }
        }
        return $out ?: ['5' => 'Excellent', '4' => 'Very good', '3' => 'Good', '2' => 'Fair', '1' => 'Needs improvement'];
    }

    /** Items in use, for one section (0 = every item). */
    function rf_rating_items(PDO $pdo, ?int $sectionId = null): array
    {
        static $all = null;
        if ($all === null) {
            $all = rf_ready($pdo) ? $pdo->query('SELECT id, grp, name, section_id, sort FROM result_rating_items WHERE status = 1 ORDER BY sort, id')->fetchAll(PDO::FETCH_ASSOC) : [];
            $first = [];
            foreach ($all as $r) {
                $first[$r['grp']] = $first[$r['grp']] ?? count($first);
            }
            usort($all, fn($a, $b) => [$first[$a['grp']], $a['sort'], $a['id']] <=> [$first[$b['grp']], $b['sort'], $b['id']]);
        }
        return $sectionId === null ? $all : array_values(array_filter($all, fn($r) => in_array((int) $r['section_id'], [0, $sectionId], true)));
    }

    // ------------------------------------------------------------------ a pupil's report card

    function rc_num($v): string
    {
        return $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    }

    function rc_ordinal(?int $n): string
    {
        if (!$n) {
            return '';
        }
        $s = ['th', 'st', 'nd', 'rd'];
        $v = $n % 100;
        return $n . ($s[($v - 20) % 10] ?? $s[$v] ?? 'th');
    }

    function rc_date($v): string
    {
        $v = trim((string) $v);
        if ($v === '' || strpos($v, '0000') === 0) {
            return '';
        }
        $t = strtotime(preg_match('~^\d{1,2}/\d{1,2}/\d{4}$~', $v) ? str_replace('/', '-', $v) : $v);
        return $t ? date('j F Y', $t) : $v;
    }

    /** Places 1, 2, 2, 4 ... for key => value (null = not placed). */
    function rc_rank(array $values): array
    {
        $values = array_filter($values, fn($v) => $v !== null);
        arsort($values, SORT_NUMERIC);
        $out = [];
        $i = $pos = 0;
        $prev = null;
        foreach ($values as $k => $v) {
            $i++;
            if ($prev === null || abs($v - $prev) > 0.0001) {
                $pos = $i;
                $prev = $v;
            }
            $out[$k] = $pos;
        }
        return $out;
    }

    /** A class's figures for one term, worked out once: the broadsheet's numbers plus places per subject and the year so far. */
    function rc_class_stats(PDO $pdo, int $classId, string $session, int $term): array
    {
        static $cache = [];
        $key = "$classId|$session|$term";
        if (isset($cache[$key])) {
            return $cache[$key];
        }
        require_once dirname(__DIR__) . '/super-admin/assessments/broadsheet-data.php';
        $terms = []; // term => pupil => subject => total
        $now = null;
        for ($t = 1; $t <= $term; $t++) {
            $b = broadsheet_build($pdo, $classId, $session, $t);
            foreach ($b['students'] as $s) {
                // A subject that still waits for its exam mark is not compared, placed or put into the year's average.
                $terms[$t][$s['id']] = $b['waits'] ? array_replace($s['scores'], array_map(fn() => null, $s['no_exam'] + $s['left_out'])) : $s['scores'];
            }
            $now = $b;
        }
        $sub = [];
        foreach ($now['subjects'] ?? [] as $sid => $_) {
            $v = array_filter(array_map(fn($p) => $p[$sid] ?? null, $terms[$term] ?? []), fn($x) => $x !== null);
            $sub[$sid] = ['low' => $v ? min($v) : null, 'avg' => $v ? array_sum($v) / count($v) : null, 'pos' => rc_rank($v)];
        }
        $cum = []; // pupil => subject => average of the terms so far
        foreach ($terms as $t => $pupils) {
            foreach ($pupils as $pid => $scores) {
                foreach ($scores as $sid => $v) {
                    if ($v !== null) {
                        $cum[$pid][$sid][] = $v;
                    }
                }
            }
        }
        $cumAvg = [];
        foreach ($cum as $pid => $subs) {
            $cum[$pid] = array_map(fn($v) => array_sum($v) / count($v), $subs);
            $cumAvg[$pid] = array_sum($cum[$pid]) / count($cum[$pid]);
        }
        $avg = [];
        $pos = [];
        foreach ($now['students'] ?? [] as $s) {
            $avg[$s['id']] = $s['average'];
            $pos[$s['id']] = $s['position'];
        }
        $avg = array_filter($avg, fn($v) => $v !== null);
        // Only pupils with marks this term are placed: one who left after an earlier term takes no place.
        return $cache[$key] = ['terms' => $terms, 'sub' => $sub, 'cum' => $cum, 'cum_avg' => $cumAvg, 'cum_pos' => rc_rank(array_intersect_key($cumAvg, $avg)), 'avg' => $avg, 'pos' => $pos];
    }

    /** The marks table of one class for one pupil; the same rows and sums as the result page. */
    function rc_marks(PDO $pdo, int $studentId, int $classId, string $session, int $term, bool $past, string $who): array
    {
        $scale = grading_scale($pdo, $session, $term);
        $best = grading_best_ca($pdo, $session, $term);
        $st = $pdo->prepare('SELECT m.subject_id, m.mark, t.assessment_id, t.assessment_type FROM assessment_marks m INNER JOIN assessment_types t ON t.assessment_id = m.assessment_id
                              WHERE m.student_id = ? AND m.session = ? AND m.term = ? ORDER BY m.id');
        $st->execute([$studentId, $session, $term]);
        $ca = $exam = $types = [];
        foreach ($st as $m) {
            if ($m['assessment_type'] === null) {
                continue;
            }
            $sid = (int) $m['subject_id'];
            $name = trim((string) $m['assessment_type']);
            $types[$sid][mb_strtolower($name)] = rc_num($m['mark']);
            if (strcasecmp($name, 'Exams') === 0) {
                $exam[$sid] = $exam[$sid] ?? (float) $m['mark'];
            } else {
                $ca[$sid][] = ['id' => (int) $m['assessment_id'], 'name' => $name, 'mark' => (float) $m['mark']];
            }
        }
        $stats = rc_class_stats($pdo, $classId, $session, $term);
        $rows = [];
        $sum = 0.0;
        $n = 0;
        $waits = result_exam_waits($pdo, $classId, $session, $term);
        $zero = absent_is_zero($pdo, $session, $term); // an absent exam (ABS) counts as 0
        $noExam = false; // C.A. marks without the exam mark, in a class that has an exam
        $subjects = result_subjects($pdo, $classId, $session, $term, $studentId);
        $picks = [];
        foreach ($subjects as $s) {
            $picks[(int) $s['id']] = result_ca_pick($ca[(int) $s['id']] ?? [], $best);
        }
        $columns = result_ca_columns($pdo, $classId, $best, array_column($picks, 'marks'));
        foreach ($subjects as $s) {
            $sid = (int) $s['id'];
            $c = $picks[$sid];
            $abs = absent_of($pdo, $studentId, $sid, $session, $term);
            $absExam = $abs['exam'] && !isset($exam[$sid]);
            if ($absExam && $zero) {
                $exam[$sid] = 0.0;
            }
            $has = $c['marks'] || isset($exam[$sid]) || ($zero && $abs['ca']);
            foreach (($absExam ? [0 => 'exams'] : []) + $abs['ca'] as $name) { // for a column of one assessment by its name
                $types[$sid][mb_strtolower($name)] ??= 'ABS';
            }
            $total = $c['sum'] + ($exam[$sid] ?? 0);
            $noExam = $noExam || ($has && !isset($exam[$sid]) && !$absExam && result_types($pdo, $classId)['exam'] !== null);
            $done = $has && !($waits && !isset($exam[$sid]));
            $g = $done ? grade_for($total, $scale) : null;
            $cum = $stats['cum'][$studentId][$sid] ?? null;
            $cg = $cum === null ? null : grade_for($cum, $scale);
            $r = ['subject' => trim((string) $s['subject']), 'ca' => result_ca_absent(result_ca_cells($c['marks'], $columns), $abs['ca'], $columns), 'types' => (object) ($types[$sid] ?? []),
                'has' => $has || $absExam || $abs['ca'], 'left_out' => $absExam && !$done,
                'ca_total' => $c['marks'] ? rc_num($c['sum']) : '', 'exam' => $absExam ? 'ABS' : (isset($exam[$sid]) ? rc_num($exam[$sid]) : ($has ? '—' : '')), 'total' => $has ? rc_num($total) : '',
                'grade' => (string) ($g['grade'] ?? ''), 'remark' => (string) ($g['remark'] ?? ''),
                'high' => isset($stats['sub'][$sid]['low']) ? rc_num(result_highest_score($pdo, $past ? 'subjects' : $who, $classId, $sid, $session, $term, 'Exams', $best)) : '', // empty until somebody has an exam mark
                'low' => rc_num($stats['sub'][$sid]['low'] ?? null), 'avg' => ($a = $stats['sub'][$sid]['avg'] ?? null) === null ? '' : rc_num(round($a, 1)),
                'pos' => rc_ordinal($stats['sub'][$sid]['pos'][$studentId] ?? null), 'cum' => $cum === null ? '' : rc_num(round($cum, 1)), 'cum_grade' => (string) ($cg['grade'] ?? '')];
            for ($t = 1; $t <= 3; $t++) {
                $r["t$t"] = rc_num($stats['terms'][$t][$studentId][$sid] ?? null);
            }
            $rows[] = $r;
            if ($done) {
                $sum += $total;
                $n++;
            }
        }
        $avg = $n ? $sum / $n : null;
        $g = $avg === null ? null : grade_for($avg, $scale);
        return ['rows' => $rows, 'heads' => $columns['heads'], 'no_exam' => $noExam, 'waits' => $noExam && $waits, 'f' => [
            'total' => $n ? rc_num($sum) : '', 'total_possible' => $n ? (string) ($n * 100) : '', 'average' => $avg === null ? '' : rc_num(round($avg, 2)),
            'position' => rc_ordinal($stats['pos'][$studentId] ?? null), 'grade' => (string) ($g['grade'] ?? ''), 'grade_remark' => (string) ($g['remark'] ?? ''), 'subjects' => $n ? (string) $n : '',
            'class_average' => $stats['avg'] ? rc_num(round(array_sum($stats['avg']) / count($stats['avg']), 2)) : '',
            'highest_average' => $stats['avg'] ? rc_num(round(max($stats['avg']), 2)) : '', 'lowest_average' => $stats['avg'] ? rc_num(round(min($stats['avg']), 2)) : '',
            'cum_average' => isset($stats['cum_avg'][$studentId]) ? rc_num(round($stats['cum_avg'][$studentId], 2)) : '', 'cum_position' => rc_ordinal($stats['cum_pos'][$studentId] ?? null),
        ]];
    }

    /** Things that are the same for every card of a term: grade key, rating key, how many C.A.s. */
    function rc_meta(PDO $pdo, $session = null, $term = null): array
    {
        return ['ca' => grading_best_ca($pdo, $session, $term), 'key' => array_map(fn($b) => [grade_range_label($b), (string) $b['grade'], (string) $b['remark']], grading_scale($pdo, $session, $term)),
            'scale' => array_map(fn($k, $v) => [(string) $k, $v], array_keys(rf_rating_scale($pdo)), array_values(rf_rating_scale($pdo)))];
    }

    /**
     * Everything one report card shows. $view: 'main', or 'second' for a card of the pupil's second (e.g. Islamiyyah) class.
     * $o: school (school_info), photos (address of the photo folder), logo (address), image (address of result-image.php)
     * $student must already carry the term's classes (result_apply_term_classes).
     */
    function rc_card(PDO $pdo, array $student, string $session, int $term, bool $past, array $o, string $view = 'main'): array
    {
        $id = (int) $student['id'];
        $first = (int) $student['class_id'];
        $second = (int) ($student['2ndClass_id'] ?? 0);
        $names = [];
        $st = $pdo->prepare('SELECT id, TRIM(class) AS class, section_id FROM classes WHERE id IN (?, ?)');
        $st->execute([$first, $second]);
        $section = [];
        foreach ($st as $c) {
            $names[(int) $c['id']] = $c['class'];
            $section[(int) $c['id']] = (int) $c['section_id'];
        }
        $main = $first ? rc_marks($pdo, $id, $first, $session, $term, $past, 'main') : ['rows' => [], 'heads' => [], 'f' => []];
        $other = $second && $second !== $first ? rc_marks($pdo, $id, $second, $session, $term, $past, 'second') : null;
        $class = $first;
        if ($view === 'second' && $other) {
            [$main, $other, $class] = [$other, null, $second];
        }

        $st = $pdo->prepare('SELECT * FROM result_info WHERE student_id = ? AND session = ? AND term = ?');
        $st->execute([$id, $session, $term]);
        $info = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $dates = [];
        try {
            $st = $pdo->prepare('SELECT t.end_date, (SELECT MIN(n.start_date) FROM academic_terms n WHERE n.start_date > t.end_date) AS next_start FROM academic_terms t WHERE t.session = ? AND t.term_id = ?');
            $st->execute([$session, $term]);
            $dates = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            // no calendar yet
        }
        $dob = trim((string) ($student['dob'] ?? ''));
        $born = rc_date($dob);
        $bt = $born !== '' ? strtotime($born) : false;
        // Age at the end of that term; a past term without dates in the calendar leaves it out.
        $until = !empty($dates['end_date']) ? strtotime($dates['end_date']) : ($past ? 0 : time());
        $opened = term_days_opened($pdo, $session, $term);
        $present = trim((string) ($info['days_present'] ?? ''));
        $sch = $o['school'] ?? [];
        $f = $main['f'] + [
            'student_name' => trim(preg_replace('/\s+/', ' ', $student['firstName'] . ' ' . $student['lastName'])), 'first_name' => trim((string) $student['firstName']), 'last_name' => trim((string) $student['lastName']),
            'admission_no' => (string) $student['admission_no'], 'gender' => ucfirst(strtolower(trim((string) $student['gender']))), 'dob' => $born,
            'age' => $bt && $bt < $until ? (string) date_diff(date_create('@' . $bt), date_create('@' . $until))->y : '',
            'class' => (string) ($names[$class] ?? ''), 'second_class' => $view === 'second' ? '' : (string) ($names[$second] ?? ''),
            'class_size' => (string) ($view === 'second' && !$past ? rc_second_size($pdo, $class) : result_class_size($pdo, $class, $session, $term, $past)),
            'term' => [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'][$term] ?? '', 'session' => $session,
            'term_ends' => rc_date($dates['end_date'] ?? ''), 'next_term' => rc_date($dates['next_start'] ?? ''),
            'days_opened' => $opened ? (string) $opened : '—', 'days_present' => $present,
            'days_absent' => $opened && is_numeric($present) && $present <= $opened ? rc_num($opened - $present) : '',
            'class_teacher_name' => $class ? result_class_teacher_name($pdo, $class, 1, $session, $term, $past) : '',
            'assistant_name' => $class ? result_class_teacher_name($pdo, $class, 2, $session, $term, $past) : '',
            'school_name' => (string) ($o['school_name'] ?? $sch['name'] ?? ''), 'school_address' => (string) ($o['school_address'] ?? ''), 'school_email' => (string) ($sch['email'] ?? ''), 'today' => date('j F Y'),
        ];
        foreach (['office_held', 'award', 'contributions', 'start_height', 'end_height', 'start_weight', 'end_weight'] as $k) {
            $f[$k] = trim((string) ($info[$k] ?? ''));
        }
        $notes = [];
        foreach (RF_REMARKS as $k => $_) {
            $notes[$k] = trim((string) ($info[$k] ?? ''));
        }

        $ratings = [];
        $items = rf_rating_items($pdo, $section[$class] ?? 0);
        $got = $items ? rc_ratings($pdo, [$id], $class, $session, $term)[$id] ?? [] : [];
        $of = array_fill_keys(array_column($items, 'id'), $got);
        // One card for both classes: what only the second class rates is on it too.
        if ($other && !rf_for_class($pdo, $second, true)) {
            $more = array_column(rf_rating_items($pdo, $section[$second] ?? 0), 'id');
            $of += array_fill_keys($more, rc_ratings($pdo, [$id], $second, $session, $term)[$id] ?? []);
        }
        foreach (rf_rating_items($pdo) as $it) {
            if (isset($of[$it['id']])) {
                $ratings[] = [$it['grp'], $it['name'], (string) ($of[$it['id']][$it['id']] ?? '')];
            }
        }

        $img = ['logo' => (string) ($o['logo'] ?? '')];
        require_once __DIR__ . '/person-picture.php';
        $img['photo'] = person_card_picture(trim(($student['firstName'] ?? '') . ' ' . ($student['lastName'] ?? '')), $student['photo'] ?? '', $student['gender'] ?? '', (string) ($o['photos'] ?? ''));
        foreach (rf_signatures($pdo) as $kind => $refs) {
            $file = $kind === 'teacher' ? ($refs[$class] ?? '') : ($refs[0] ?? '');
            $img[$kind] = $file !== '' ? ($o['image'] ?? '') . $file : '';
        }
        return ['id' => $id, 'f' => $f, 'notes' => $notes, 'main' => $main['rows'], 'second' => $other ? $other['rows'] : null, 'no_exam' => !empty($main['no_exam']) || !empty($other['no_exam']), 'waits' => !empty($main['waits']) || !empty($other['waits']), 'heads' => ['main' => $main['heads'], 'second' => $other['heads'] ?? []], 'ratings' => $ratings, 'img' => $img];
    }

    /**
     * pupil => item => rating given in a class. A pupil who changed class during the term keeps the ratings of the
     * earlier class of the same section until the new class rates that item.
     */
    function rc_ratings(PDO $pdo, array $ids, int $classId, string $session, int $term): array
    {
        $out = [];
        if ($ids) {
            $st = $pdo->prepare('SELECT r.student_id, r.item_id, r.rating FROM result_ratings r INNER JOIN classes c ON c.id = r.class_id INNER JOIN classes h ON h.id = ? AND h.section_id = c.section_id
                WHERE r.session = ? AND r.term = ? AND r.student_id IN (' . implode(',', array_map('intval', $ids)) . ') ORDER BY (r.class_id = h.id), r.updated_at, r.id');
            $st->execute([$classId, $session, $term]);
            foreach ($st as $r) {
                $out[(int) $r['student_id']][(int) $r['item_id']] = (string) $r['rating'];
            }
        }
        return $out;
    }

    /** Leaves in a card only what its design prints, so nothing else is in the page a parent opens. */
    function rc_trim(array $c, array $design): array
    {
        $f = ['student_name' => 1];
        $rows = ['main' => [], 'second' => []];
        $notes = $img = $grp = [];
        foreach ($design['blocks'] as $b) {
            $p = $b['p'];
            switch ($b['t']) {
                case 'text':
                    preg_match_all('/\{([a-z0-9_]+)\}/', $p['text'], $m);
                    $f += array_flip($m[1]);
                    break;
                case 'details':
                    $f += array_flip(array_column($p['fields'], 'k'));
                    break;
                case 'marks':
                    $rows[$p['src']] += array_flip(array_column($p['cols'], 'k')) + ['has' => 1];
                    break;
                case 'ratings':
                    $grp[$p['grp']] = 1;
                    break;
                case 'comment':
                    $notes[$p['k']] = 1;
                    break;
                case 'sign':
                    $img[$p['who']] = 1;
                    $f += $p['date'] ? ['today' => 1] : [];
                    break;
                case 'logo':
                case 'photo':
                    $img[$b['t']] = 1;
            }
        }
        $c['f'] = array_intersect_key($c['f'], $f);
        $c['notes'] = (object) array_intersect_key($c['notes'], $notes);
        $c['img'] = (object) array_intersect_key($c['img'], $img);
        $c['ratings'] = isset($grp['']) ? $c['ratings'] : array_values(array_filter($c['ratings'], fn($r) => isset($grp[$r[0]])));
        foreach ($rows as $k => $keys) {
            if ($c[$k] === null || !$keys) {
                $c[$k] = $k === 'main' ? [] : null;
                continue;
            }
            foreach ($c[$k] as &$r) {
                $types = [];
                foreach ((array) $r['types'] as $n => $v) {
                    foreach ($keys as $x => $_) {
                        if (strpos((string) $x, 'type:') === 0 && mb_strtolower(trim(substr($x, 5))) === (string) $n) {
                            $types[$n] = $v;
                        }
                    }
                }
                $r = array_intersect_key($r, $keys) + ['types' => (object) $types];
            }
            unset($r);
        }
        return $c;
    }

    /** Pupils in a second class today (they are counted by their main class elsewhere). */
    function rc_second_size(PDO $pdo, int $classId): int
    {
        $st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE status = 1 AND (class_id = ? OR `2ndClass_id` = ?)');
        $st->execute([$classId, $classId]);
        return (int) $st->fetchColumn();
    }

    /** kind => [class id or 0 => file] */
    function rf_signatures(PDO $pdo): array
    {
        static $s = null;
        if ($s === null) {
            $s = [];
            foreach (rf_ready($pdo) ? $pdo->query('SELECT kind, ref_id, file FROM result_signatures') : [] as $r) {
                $s[$r['kind']][(int) $r['ref_id']] = $r['file'];
            }
        }
        return $s;
    }

    /**
     * The cards to print for some pupils. $onlyClass: printing one class, so a pupil of two classes gets that class's card only.
     * standard = pupils whose class has no format; partly = pupils who only get a card for their second class
     * @return array{designs: array<int, array>, cards: list<array>, standard: list<string>, partly: list<string>}
     */
    function rc_print_set(PDO $pdo, array $ids, string $session, int $term, array $o, int $onlyClass = 0, ?array $ready = null): array
    {
        $out = ['designs' => [], 'cards' => [], 'standard' => [], 'partly' => []];
        $st = $pdo->prepare('SELECT s.*, c.class FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?');
        foreach ($ids as $id) {
            $st->execute([(int) $id]);
            $s = $st->fetch(PDO::FETCH_ASSOC);
            if (!$s) {
                continue;
            }
            $rc = result_term_classes($pdo, $s, $session, $term);
            $s = result_apply_term_classes($s, $rc);
            // A past term can have marks in two classes of one section: printing a class means that class's marks.
            if ($onlyClass && $onlyClass !== (int) $s['class_id'] && $onlyClass !== (int) ($s['2ndClass_id'] ?? 0)) {
                $sec = $pdo->query('SELECT id, section_id FROM classes')->fetchAll(PDO::FETCH_KEY_PAIR);
                $same = !empty($s['2ndClass_id']) && ($sec[$s['2ndClass_id']] ?? 0) === ($sec[$onlyClass] ?? null) && ($sec[$s['class_id']] ?? 0) !== ($sec[$onlyClass] ?? null);
                $s[$same ? '2ndClass_id' : 'class_id'] = $onlyClass;
            }
            $second = (int) ($s['2ndClass_id'] ?? 0);
            $second = $second === (int) $s['class_id'] ? 0 : $second;
            // A second class gets a card of its own when the school chose a format for it or its section.
            $own = $second ? rf_for_class($pdo, $second, true) : 0;
            $want = [];
            if (!($onlyClass && $onlyClass === $second && $own) && ($f = rf_for_class($pdo, $s['class_id']))) {
                $want['main'] = $f;
            }
            if ($own && (!$onlyClass || $onlyClass === $second)) {
                $want['second'] = $own;
            }
            if ($ready && $onlyClass) { // a class without a format of its own (report-card-ready.php)
                $want = [$onlyClass === $second ? 'second' : 'main' => 0];
                $out['designs'][0] = $ready;
            }
            if (!$want) {
                $out['standard'][] = trim($s['firstName'] . ' ' . $s['lastName']);
            } elseif (!$onlyClass && !isset($want['main'])) {
                $out['partly'][] = trim($s['firstName'] . ' ' . $s['lastName']);
            }
            foreach ($want as $view => $f) {
                if (!isset($out['designs'][$f])) {
                    $out['designs'][$f] = rf_clean(json_decode((string) rf_get($pdo, $f)['live'], true));
                }
                $out['cards'][] = ['d' => $f] + rc_card($pdo, $s, $session, $term, !empty($rc['past']), $o, $view);
            }
        }
        return $out;
    }

    /** Made-up pupil for the builder and the ready-made formats, so an empty school can design too. */
    function rc_sample(PDO $pdo, array $o): array
    {
        $scale = grading_scale($pdo);
        $best = grading_best_ca($pdo);
        $row = static function (string $s, int $t) use ($scale, $best): array {
            $ca = array_fill(0, $best, 0);
            $left = (int) round($t * 0.4);
            foreach ($ca as $i => $_) {
                $ca[$i] = intdiv($left, $best) + ($i < $left % $best ? 1 : 0);
            }
            $g = grade_for($t, $scale);
            return ['subject' => $s, 'ca' => array_map('strval', $ca), 'types' => (object) [], 'has' => true, 'ca_total' => (string) $left, 'exam' => (string) ($t - $left), 'total' => (string) $t, 'grade' => (string) ($g['grade'] ?? ''),
                'remark' => (string) ($g['remark'] ?? ''), 'high' => (string) min(100, $t + 7), 'low' => (string) max(0, $t - 31), 'avg' => (string) ($t - 9), 'pos' => rc_ordinal(1 + $t % 7),
                't1' => (string) ($t - 4), 't2' => (string) ($t - 2), 't3' => (string) $t, 'cum' => (string) ($t - 2), 'cum_grade' => (string) ($g['grade'] ?? '')];
        };
        $main = [];
        foreach (['English Language' => 78, 'Mathematics' => 85, 'Basic Science' => 72, 'Social Studies' => 81, 'Civic Education' => 90, 'Computer Studies' => 88, 'Agricultural Science' => 69,
            'Home Economics' => 77, 'Creative Arts' => 83, 'Physical Education' => 92, 'Verbal Reasoning' => 74, 'Quantitative Reasoning' => 80] as $s => $t) {
            $main[] = $row($s, $t);
        }
        $second = [];
        foreach (["Qur'an" => 91, 'Hadith' => 84, 'Arabic' => 76, 'Fiqh' => 82, 'Tauhid' => 88] as $s => $t) {
            $second[] = $row($s, $t);
        }
        $items = rf_ready($pdo) ? rf_rating_items($pdo) : [];
        $ratings = [];
        $vals = array_map('strval', array_keys(rf_rating_scale($pdo)));
        foreach ($items as $i => $it) {
            $ratings[] = [$it['grp'], $it['name'], $vals[$i % min(3, count($vals))]];
        }
        if (!$items) {
            foreach (rf_rating_defaults() as $g => $l) {
                foreach ($l as $i => $n) {
                    $ratings[] = [$g, $n, $vals[$i % min(3, count($vals))]];
                }
            }
        }
        $f = ['student_name' => 'Amina Sample Bello', 'first_name' => 'Amina', 'last_name' => 'Sample Bello', 'admission_no' => 'SMP/2024/0012', 'gender' => 'Female', 'dob' => '14 March 2016', 'age' => '10',
            'class' => 'Primary 4', 'second_class' => 'Islamiyyah 2', 'class_size' => '28', 'term' => 'First Term', 'session' => (string) ($o['session'] ?? date('Y') . '/' . (date('Y') + 1)), 'term_ends' => '12 December ' . date('Y'),
            'next_term' => '6 January ' . (date('Y') + 1), 'days_opened' => '103', 'days_present' => '99', 'days_absent' => '4', 'total' => '969', 'total_possible' => '1200', 'average' => '80.75', 'position' => '3rd',
            'grade' => (string) (grade_for(80.75, $scale)['grade'] ?? ''), 'grade_remark' => (string) (grade_for(80.75, $scale)['remark'] ?? ''), 'subjects' => '12', 'class_average' => '68.4', 'highest_average' => '87.2', 'lowest_average' => '49.8',
            'cum_average' => '78.75', 'cum_position' => '4th', 'class_teacher_name' => 'Mrs. Sample Teacher', 'assistant_name' => 'Mr. Sample Assistant', 'office_held' => 'Class prefect', 'award' => 'Best in Mathematics',
            'contributions' => 'Helped to run the reading club', 'start_height' => '128', 'end_height' => '130', 'start_weight' => '27', 'end_weight' => '28',
            'school_name' => (string) ($o['school_name'] ?? 'Your school'), 'school_address' => (string) ($o['school_address'] ?? ''), 'school_email' => (string) ($o['school']['email'] ?? ''), 'today' => date('j F Y')];
        require_once __DIR__ . '/person-picture.php';
        $img = ['logo' => (string) ($o['logo'] ?? ''), 'photo' => person_picture('', 'female', (string) ($o['photos'] ?? ''))];
        foreach (rf_ready($pdo) ? rf_signatures($pdo) : [] as $kind => $refs) {
            $img[$kind] = $refs ? ($o['image'] ?? '') . reset($refs) : '';
        }
        return ['id' => 0, 'f' => $f, 'notes' => ['class_teacher' => 'Amina is attentive and takes part well in class. She should read more at home during the holiday.', 'school_head' => 'A very good result. Keep it up.',
            'primary_head' => 'Well done, Amina.', 'islamiyya_teacher' => 'Her recitation has improved a lot this term.', 'islamiyya_head' => 'Excellent progress.'], 'main' => $main, 'second' => $second, 'ratings' => $ratings, 'img' => $img];
    }

    /**
     * The Print button of a result page. It opens the school's own format when the pupil's class has one; otherwise it
     * prints this page as before, with a second button when only the second class has a format of its own.
     */
    function rc_print_button(PDO $pdo, $student, $session, $term, string $icon, string $page = 'print-results.php', string $param = 'student'): string
    {
        $now = '<button type="button" onclick="window.print()" class="btn btn-secondary">' . $icon . 'Print</button>';
        if (!is_array($student) || empty($student['id']) || !rf_ready($pdo)) {
            return $now;
        }
        $link = '<a class="btn btn-secondary" href="' . htmlspecialchars($page . '?' . http_build_query([$param => (int) $student['id'], 'session' => (string) $session, 'term' => (int) $term]), ENT_QUOTES, 'UTF-8') . '">' . $icon;
        if (rf_for_class($pdo, $student['class_id'] ?? 0)) {
            return $link . 'Print</a>';
        }
        $second = (int) ($student['2ndClass_id'] ?? 0);
        if (!$second || !rf_for_class($pdo, $second, true)) {
            return $now;
        }
        $st = $pdo->prepare('SELECT TRIM(class) FROM classes WHERE id = ?');
        $st->execute([$second]);
        return $now . ' ' . $link . 'Print ' . htmlspecialchars((string) $st->fetchColumn(), ENT_QUOTES, 'UTF-8') . ' card</a>';
    }
}
