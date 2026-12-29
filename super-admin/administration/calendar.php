<?php
declare(strict_types=1);

require_once '../settings.php';

/**
 * Calendar is filtered to CURRENT session + term (from general_settings in settings.php)
 * - $curr_session (string) and $term (int) must exist from settings.php
 */

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function cleanInput(array $data): array
{
    $out = [];
    foreach ($data as $k => $v) {
        if (is_array($v))
            $out[$k] = cleanInput($v);
        else
            $out[$k] = trim((string) $v);
    }
    return $out;
}

/** The event as it is saved now, with 'to' = the readers it was published to. [] = no such event. */
function eventNow(PDO $pdo, int $id): array
{
    try {
        $st = $pdo->prepare('SELECT title, event_type, start_date, COALESCE(end_date, start_date) AS end_date, start_time, end_time, all_day, is_online, meeting_link, location, description FROM academic_calendar WHERE id = ?');
        $st->execute([$id]);
        if (!($e = $st->fetch(PDO::FETCH_ASSOC))) {
            return [];
        }
        $st = $pdo->prepare('SELECT students, parents, staffs FROM notices WHERE event_id = ? LIMIT 1');
        $st->execute([$id]);
        return $e + ['to' => array_keys(array_filter($st->fetch(PDO::FETCH_ASSOC) ?: []))];
    } catch (Throwable $x) {
        error_log('calendar notice: ' . $x->getMessage());
        return [];
    }
}

/** Tells the readers that an event is new, changed or cancelled. $was, $now: eventNow() before and after. Past events tell nobody. */
function eventTell(PDO $pdo, int $id, array $was, array $now): void
{
    $e = $now ?: $was;
    if (!$e || strtotime($e['end_date'] . ' ' . ($e['all_day'] || !$e['end_time'] ? '23:59:59' : $e['end_time'])) < time()) {
        return;
    }
    require_once __DIR__ . '/../../includes/message-send.php';
    $same = static fn(array $a): array => array_diff_key($a, ['to' => 1, 'event_type' => 1]);
    $changed = $was && $now && $same($was) !== $same($now);
    $day = static fn(string $d): string => date(substr($d, 0, 4) === date('Y') ? 'D j M' : 'D j M Y', strtotime($d));
    $time = static fn(?string $t): string => date('g:ia', strtotime((string) $t));
    $when = $day($e['start_date']) . ($e['end_date'] !== $e['start_date'] ? ' to ' . $day($e['end_date']) : '')
        . (!$e['all_day'] && $e['start_time'] ? ', ' . $time($e['start_time']) . ($e['end_time'] ? ' to ' . $time($e['end_time']) : '') : '');
    $where = $e['is_online'] ? ', online' : (trim((string) $e['location']) !== '' ? ', ' . trim((string) $e['location']) : '');
    $name = $e['event_type'] === 'meeting' ? 'School meeting' : 'School event';
    $old = $was['to'] ?? [];
    $to = $now['to'] ?? [];
    if (!$now) {
        try { // the reminder about tomorrow
            $pdo->prepare("DELETE FROM app_notices WHERE kind = 'school_event_soon' AND read_at IS NULL AND LOCATE(?, body) > 0")->execute([$e['title']]);
        } catch (Throwable $x) {
            // no table yet
        }
        msg_tell_school($pdo, 'school_event', $old, $name . ' cancelled', $e['title'] . ' (' . $when . ') is cancelled.', 'event' . $id);
        return;
    }
    $text = $e['title'] . ': ' . $when . $where . '.';
    // A whole term typed in at once must not ring every phone each time: far ahead only the bell, and phones hear the day before.
    $far = strtotime($e['start_date']) > strtotime('+14 days');
    msg_tell_school($pdo, 'school_event', array_diff($to, $old), 'New ' . strtolower($name), $far ? [$text, ''] : $text, 'event' . $id);
    if ($changed) {
        msg_tell_school($pdo, 'school_event', array_intersect($to, $old), $name . ' changed', $text, 'event' . $id);
    }
    notice_withdraw($pdo, 'school_event', 'event' . $id, array_diff($old, $to));
}

function ensureCsrf(): void
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
}

function requireCsrf(): void
{
    $posted = (string) ($_POST['csrf'] ?? '');
    if ($posted === '' || empty($_SESSION['csrf']) || !hash_equals((string) $_SESSION['csrf'], $posted)) {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Your session expired. Please try again.'];
        keepTyped();
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

/** Not saved: the form opens again with what was typed (in the same shape as edit_event gives an event). */
function keepTyped(): void
{
    if (!in_array($_POST['action'] ?? '', ['add_event', 'update_event'], true)) {
        return;
    }
    $e = ['error' => null];
    foreach (['id', 'title', 'subject', 'event_type', 'start_date', 'end_date', 'start_time', 'end_time', 'location', 'meeting_link', 'description'] as $f) {
        $e[$f] = is_string($_POST[$f] ?? null) ? $_POST[$f] : '';
    }
    foreach (['all_day', 'is_online', 'is_notice'] as $f) {
        $e[$f] = isset($_POST[$f]) ? 1 : 0;
    }
    foreach (['staffs', 'parents', 'students'] as $f) {
        $e[$f] = in_array($f, (array) ($_POST['readers'] ?? []), true) ? 1 : 0;
    }
    $_SESSION['calendar_typed'] = $e;
}

function hasColumn(PDO $pdo, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache))
        return $cache[$key];

    try {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) 
             FROM information_schema.COLUMNS 
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c"
        );
        $stmt->execute([':t' => $table, ':c' => $column]);
        $cache[$key] = ((int) $stmt->fetchColumn() > 0);
        return $cache[$key];
    } catch (Throwable $e) {
        error_log("hasColumn error: " . $e->getMessage());
        $cache[$key] = false;
        return false;
    }
}

ensureCsrf();

$ACTIVE_SESSION = (string) ($curr_session ?? '');
$ACTIVE_TERM = (int) ($term ?? 0); // expects 1..3
if ($ACTIVE_SESSION === '' || !in_array($ACTIVE_TERM, [1, 2, 3], true)) {
    // Fail safe: still render page, but calendar would be "unscoped"
    error_log("Calendar: missing/invalid curr_session or term from settings.php");
}

$AC_HAS_SESSION = hasColumn($pdo, 'academic_calendar', 'session');
$AC_HAS_TERM = hasColumn($pdo, 'academic_calendar', 'term');
$N_HAS_SESSION = hasColumn($pdo, 'notices', 'session');
$N_HAS_TERM = hasColumn($pdo, 'notices', 'term');

/**
 * Correct overlap logic:
 * event overlaps [rangeStart, rangeEnd] if start_date <= rangeEnd AND coalesce(end_date,start_date) >= rangeStart
 */
function getEvents(PDO $pdo, ?string $rangeStart, ?string $rangeEnd, string $session, int $term, bool $hasSess, bool $hasTerm): array
{
    $sql = "SELECT * FROM academic_calendar WHERE 1=1";
    $params = [];

    if ($hasSess && $session !== '') {
        $sql .= " AND session = :sess";
        $params[':sess'] = $session;
    }
    if ($hasTerm && in_array($term, [1, 2, 3], true)) {
        $sql .= " AND term = :term";
        $params[':term'] = $term;
    }

    if ($rangeStart && $rangeEnd) {
        $sql .= " AND start_date <= :rangeEnd
                  AND COALESCE(end_date, start_date) >= :rangeStart";
        $params[':rangeStart'] = $rangeStart;
        $params[':rangeEnd'] = $rangeEnd;
    }

    $sql .= " ORDER BY start_date, start_time";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $e) {
        error_log("getEvents error: " . $e->getMessage());
        return [];
    }
}

function editEvent(PDO $pdo, int $id, bool $acHasSess, bool $acHasTerm, bool $nHasSess, bool $nHasTerm): void
{
    try {
        $stmt = $pdo->prepare("SELECT * FROM academic_calendar WHERE id = ?");
        $stmt->execute([$id]);
        $event = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$event) {
            throw new Exception('Event not found');
        }

        // If it's a notice, attach audience flags
        if (!empty($event['is_notice'])) {
            $stmt = $pdo->prepare("SELECT students, staffs, parents FROM notices WHERE event_id = ? LIMIT 1");
            $stmt->execute([$id]);
            $notice = $stmt->fetch(PDO::FETCH_ASSOC);

            $event['students'] = (int) ($notice['students'] ?? 0);
            $event['staffs'] = (int) ($notice['staffs'] ?? 0);
            $event['parents'] = (int) ($notice['parents'] ?? 0);
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($event, JSON_UNESCAPED_UNICODE);
        exit();
    } catch (Exception $e) {
        error_log("editEvent error: " . $e->getMessage());
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $e instanceof PDOException ? 'Could not load the event.' : $e->getMessage()]);
        exit();
    }
}

function getTermForDate(PDO $pdo, string $date, ?string $session = null): ?array
{
    $sql = "SELECT `session`, term_id, start_date, end_date
            FROM academic_terms
            WHERE start_date <= :d1 AND end_date >= :d2";

    $params = [
        ':d1' => $date,
        ':d2' => $date,
    ];

    if ($session !== null && $session !== '') {
        $sql .= " AND `session` = :s";
        $params[':s'] = $session;
    }

    $sql .= " ORDER BY start_date DESC LIMIT 1";

    // academic_terms comes from "new database/migrations_cleanup.sql". If that
    // hasn't been run yet, fall back to "no term found" (the page then shows
    // the ISO week number) instead of crashing.
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('calendar: academic_terms lookup failed: ' . $e->getMessage());
        return null;
    }

    return $row ?: null;
}

function calculateTermWeeks(string $startDate, string $endDate): int
{
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);

    $diff = $start->diff($end);
    $days = (int) $diff->days;

    return (int) floor($days / 7) + 1;
}

function calculateTermWeekFromStart(string $date, string $termStartDate): int
{
    $start = new DateTime($termStartDate);
    $current = new DateTime($date);
    $days = (int) $start->diff($current)->days;
    return intdiv($days, 7) + 1;
}

/* ============================
   Handle AJAX GET (edit_event)
   ============================ */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'edit_event') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Invalid event ID']);
        exit();
    }
    editEvent($pdo, $id, $AC_HAS_SESSION, $AC_HAS_TERM, $N_HAS_SESSION, $N_HAS_TERM);
}

/* ============================
   Handle POST actions
   ============================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    requireCsrf();
    $data = cleanInput($_POST);

    $validEventTypes = ['class', 'exam', 'holiday', 'meeting', 'online', 'other'];
    $eventType = in_array(($data['event_type'] ?? ''), $validEventTypes, true) ? $data['event_type'] : 'other';
    if ($eventType === 'online') {
        // An online event is always online. Databases that have not had the
        // latest migration cannot store the 'online' type yet: keep it as a
        // meeting flagged online instead of failing.
        $_POST['is_online'] = '1';
        $typeCol = $pdo->query("SHOW COLUMNS FROM academic_calendar LIKE 'event_type'")->fetch(PDO::FETCH_ASSOC);
        if ($typeCol && stripos((string) $typeCol['Type'], "'online'") === false) {
            $eventType = 'meeting';
        }
    }

    $allDay = isset($_POST['all_day']) ? 1 : 0;
    $isOnline = isset($_POST['is_online']) ? 1 : 0;
    $isNotice = isset($_POST['is_notice']) ? 1 : 0;

    // Notice readers. The form offers Students only while the student portal is on;
    // editing an event leaves an existing notice's students value as it was.
    $students = (isset($_POST['readers']) && is_array($_POST['readers']) && in_array('students', $_POST['readers'], true)) ? 1 : 0;
    $staffs = (isset($_POST['readers']) && is_array($_POST['readers']) && in_array('staffs', $_POST['readers'], true)) ? 1 : 0;
    $parents = (isset($_POST['readers']) && is_array($_POST['readers']) && in_array('parents', $_POST['readers'], true)) ? 1 : 0;

    $start_date = $data['start_date'] ?? '';
    $end_date = ($data['end_date'] ?? '') !== '' ? $data['end_date'] : $start_date;

    try {
        // Dates only matter when adding or editing; delete posts just the id.
        $isDelete = ($data['action'] ?? '') === 'delete_event';
        if (!$isDelete && $start_date === '')
            throw new Exception('Choose a start date.');
        // Basic date validation
        $dt = DateTime::createFromFormat('Y-m-d', $start_date);
        if (!$isDelete && (!$dt || $dt->format('Y-m-d') !== $start_date))
            throw new Exception('Choose a valid start date.');
        if (!$isDelete && $end_date !== '') {
            $dt2 = DateTime::createFromFormat('Y-m-d', $end_date);
            if (!$dt2 || $dt2->format('Y-m-d') !== $end_date)
                throw new Exception('Choose a valid end date.');
        }
        if (!$isDelete) {
            // An old event that already holds an odd value can still be edited in its other fields.
            $old = ($data['action'] ?? '') === 'update_event' ? eventNow($pdo, (int) ($data['id'] ?? 0)) : [];
            $hm = static fn($t): string => substr((string) $t, 0, 5);
            $from = $allDay ? '' : $hm($data['start_time'] ?? '');
            $till = $allDay ? '' : $hm($data['end_time'] ?? '');
            $sameDates = $old && $old['start_date'] === $start_date && $old['end_date'] === $end_date;
            if (($data['title'] ?? '') === '' && (!$old || $old['title'] !== ''))
                throw new Exception('Write a title for the event.');
            if ($end_date < $start_date && !$sameDates)
                throw new Exception('The end date is before the start date.');
            if ($start_date === $end_date && $from !== '' && $till !== '' && $till <= $from
                && !($sameDates && !$old['all_day'] && $hm($old['start_time']) === $from && $hm($old['end_time']) === $till))
                throw new Exception('The end time must be after the start time.');
            if ($isNotice && !$students && !$staffs && !$parents && !($old && !$old['to'] && !empty($pdo->query('SELECT is_notice FROM academic_calendar WHERE id = ' . (int) $data['id'])->fetchColumn())))
                throw new Exception('Choose who can see the notice.');
        }

        require_once __DIR__ . '/../../includes/student-portal.php';
        $portalOn = sp_ready($pdo); // before the transaction: it may make a new table, which would end it
        $pdo->beginTransaction();

        if ($data['action'] === 'add_event') {

            // Build insert with optional session/term
            $cols = "title, subject, event_type, start_date, end_date, start_time, end_time, all_day, is_online, meeting_link, location, description, is_notice";
            $vals = "?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?";
            $args = [
                $data['title'] ?? '',
                ($data['subject'] ?? '') !== '' ? $data['subject'] : null,
                $eventType,
                $start_date,
                $end_date,
                $allDay ? null : (($data['start_time'] ?? '') !== '' ? $data['start_time'] : null),
                $allDay ? null : (($data['end_time'] ?? '') !== '' ? $data['end_time'] : null),
                $allDay,
                $isOnline,
                $isOnline ? (($data['meeting_link'] ?? '') !== '' ? $data['meeting_link'] : null) : null,
                $isOnline ? null : (($data['location'] ?? '') !== '' ? $data['location'] : null),
                ($data['description'] ?? '') !== '' ? $data['description'] : null,
                $isNotice
            ];

            if ($AC_HAS_SESSION) {
                $cols .= ", session";
                $vals .= ", ?";
                $args[] = $ACTIVE_SESSION;
            }
            if ($AC_HAS_TERM) {
                $cols .= ", term";
                $vals .= ", ?";
                $args[] = $ACTIVE_TERM;
            }

            $stmt = $pdo->prepare("INSERT INTO academic_calendar ($cols) VALUES ($vals)");
            $stmt->execute($args);

            $eventId = (int) $pdo->lastInsertId();

            if ($isNotice) {
                $nCols = "title, subject, content, start_date, end_date, students, staffs, parents, posted_by, date_posted, event_id";
                $nVals = "?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?";
                $nArgs = [
                    $data['title'] ?? '',
                    ($data['subject'] ?? '') !== '' ? $data['subject'] : null,
                    $data['description'] ?? '',
                    $start_date,
                    $end_date,
                    $students,
                    $staffs,
                    $parents,
                    $_SESSION['user_name'] ?? 'Admin',
                    $eventId
                ];

                if ($N_HAS_SESSION) {
                    $nCols .= ", session";
                    $nVals .= ", ?";
                    $nArgs[] = $ACTIVE_SESSION;
                }
                if ($N_HAS_TERM) {
                    $nCols .= ", term";
                    $nVals .= ", ?";
                    $nArgs[] = $ACTIVE_TERM;
                }

                $stmt = $pdo->prepare("INSERT INTO notices ($nCols) VALUES ($nVals)");
                $stmt->execute($nArgs);
            }

            $pdo->commit();
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Event added successfully'];
            eventTell($pdo, $eventId, [], eventNow($pdo, $eventId));

        } elseif ($data['action'] === 'update_event') {

            $id = (int) ($data['id'] ?? 0);
            if ($id <= 0)
                throw new Exception('Invalid event ID');

            $was = eventNow($pdo, $id);
            $set = "title = ?, subject = ?, event_type = ?, start_date = ?, end_date = ?, start_time = ?, end_time = ?, all_day = ?, is_online = ?, meeting_link = ?, location = ?, description = ?, is_notice = ?";
            $args = [
                $data['title'] ?? '',
                ($data['subject'] ?? '') !== '' ? $data['subject'] : null,
                $eventType,
                $start_date,
                $end_date,
                $allDay ? null : (($data['start_time'] ?? '') !== '' ? $data['start_time'] : null),
                $allDay ? null : (($data['end_time'] ?? '') !== '' ? $data['end_time'] : null),
                $allDay,
                $isOnline,
                $isOnline ? (($data['meeting_link'] ?? '') !== '' ? $data['meeting_link'] : null) : null,
                $isOnline ? null : (($data['location'] ?? '') !== '' ? $data['location'] : null),
                ($data['description'] ?? '') !== '' ? $data['description'] : null,
                $isNotice
            ];

            // Keep event scoped to current session/term
            if ($AC_HAS_SESSION) {
                $set .= ", session = ?";
                $args[] = $ACTIVE_SESSION;
            }
            if ($AC_HAS_TERM) {
                $set .= ", term = ?";
                $args[] = $ACTIVE_TERM;
            }

            $args[] = $id;

            $stmt = $pdo->prepare("UPDATE academic_calendar SET $set WHERE id = ?");
            $stmt->execute($args);

            if ($isNotice) {
                // Upsert notice
                $stmt = $pdo->prepare("SELECT id FROM notices WHERE event_id = ? LIMIT 1");
                $stmt->execute([$id]);
                $noticeId = (int) $stmt->fetchColumn();

                if ($noticeId > 0) {
                    $nSet = "title = ?, subject = ?, content = ?, start_date = ?, end_date = ?, staffs = ?, parents = ?";
                    $nArgs = [
                        $data['title'] ?? '',
                        ($data['subject'] ?? '') !== '' ? $data['subject'] : null,
                        $data['description'] ?? '',
                        $start_date,
                        $end_date,
                        $staffs,
                        $parents
                    ];
                    if ($portalOn) { // only then the form offers Students
                        $nSet .= ", students = ?";
                        $nArgs[] = $students;
                    }
                    if ($N_HAS_SESSION) {
                        $nSet .= ", session = ?";
                        $nArgs[] = $ACTIVE_SESSION;
                    }
                    if ($N_HAS_TERM) {
                        $nSet .= ", term = ?";
                        $nArgs[] = $ACTIVE_TERM;
                    }
                    $nArgs[] = $id;

                    $stmt = $pdo->prepare("UPDATE notices SET $nSet WHERE event_id = ?");
                    $stmt->execute($nArgs);
                } else {
                    $nCols = "title, subject, content, start_date, end_date, students, staffs, parents, posted_by, date_posted, event_id";
                    $nVals = "?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?";
                    $nArgs = [
                        $data['title'] ?? '',
                        ($data['subject'] ?? '') !== '' ? $data['subject'] : null,
                        $data['description'] ?? '',
                        $start_date,
                        $end_date,
                        $students,
                        $staffs,
                        $parents,
                        $_SESSION['user_name'] ?? 'Admin',
                        $id
                    ];
                    if ($N_HAS_SESSION) {
                        $nCols .= ", session";
                        $nVals .= ", ?";
                        $nArgs[] = $ACTIVE_SESSION;
                    }
                    if ($N_HAS_TERM) {
                        $nCols .= ", term";
                        $nVals .= ", ?";
                        $nArgs[] = $ACTIVE_TERM;
                    }

                    $stmt = $pdo->prepare("INSERT INTO notices ($nCols) VALUES ($nVals)");
                    $stmt->execute($nArgs);
                }
            } else {
                // If it was a notice before, remove it
                $stmt = $pdo->prepare("DELETE FROM notices WHERE event_id = ?");
                $stmt->execute([$id]);
            }

            $pdo->commit();
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Event updated successfully'];
            eventTell($pdo, $id, $was, eventNow($pdo, $id));

        } elseif ($data['action'] === 'delete_event') {

            $id = (int) ($data['id'] ?? 0);
            if ($id <= 0)
                throw new Exception('Invalid event ID');

            $was = eventNow($pdo, $id);
            // Delete notice first, then event
            $stmt = $pdo->prepare("DELETE FROM notices WHERE event_id = ?");
            $stmt->execute([$id]);

            $stmt = $pdo->prepare("DELETE FROM academic_calendar WHERE id = ?");
            $stmt->execute([$id]);

            $pdo->commit();
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Event deleted successfully'];
            eventTell($pdo, $id, $was, []);
        }

    } catch (Throwable $e) {
        if ($pdo->inTransaction())
            $pdo->rollBack();
        error_log("Calendar POST error: " . $e->getMessage());
        $_SESSION['message'] = ['type' => 'error', 'text' => $e instanceof PDOException ? 'Could not save the event. Please try again.' : $e->getMessage()];
        keepTyped();
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

/* ============================
   Compute view dates (week OR month)
   ============================ */
$currentDate = new DateTime();

$monthOffset = isset($_GET['month']) ? (int) $_GET['month'] : 0;
$weekOffset = isset($_GET['week']) ? (int) $_GET['week'] : 0;

// If month navigation exists, use month mode; otherwise week mode.
if (isset($_GET['month'])) {
    $currentDate->modify($monthOffset . ' months');
} else {
    $currentDate->modify($weekOffset . ' weeks');
}

$focusDate = $currentDate->format('Y-m-d');

// Keep calendar scoped to current school session if you want:
$termRow = getTermForDate($pdo, $focusDate, $curr_session ?? null);

$termStartDate = null;
$termEndDate = null;
$currentTermWeek = null;
$currentTermId = null;
$currentSession = $curr_session ?? null;

if ($termRow) {
    $termStartDate = $termRow['start_date'];
    $termEndDate = $termRow['end_date'];
    $currentTermWeek = calculateTermWeekFromStart($focusDate, $termStartDate);

    $currentTermId = (int) $termRow['term_id'];
    $currentSession = $termRow['session'];
}

// First/last day of week for the 14-day grid
$firstDayOfWeek = clone $currentDate;
$firstDayOfWeek->modify('this week'); // Mon as start in many locales

$lastDayOfWeek = clone $firstDayOfWeek;
$lastDayOfWeek->modify('+6 days');

/**
 * IMPLEMENTATION:
 * - term duration shows in weeks (not months)
 * - when outside defined term, still show: session • term • week number (range)
 */
$termWeeks = 0;
if (!empty($termStartDate) && !empty($termEndDate)) {
    $termWeeks = calculateTermWeeks((string) $termStartDate, (string) $termEndDate);
}

$viewSession = ($currentSession !== null && $currentSession !== '') ? (string) $currentSession : $ACTIVE_SESSION;
$viewTermId = ($currentTermId !== null && in_array((int) $currentTermId, [1, 2, 3], true)) ? (int) $currentTermId : $ACTIVE_TERM;
$viewTermLabel = ['', 'First Term', 'Second Term', 'Third Term'][$viewTermId] ?? ('Term ' . $viewTermId);
$viewWeekNumber = ($currentTermWeek !== null) ? (int) $currentTermWeek : (int) $currentDate->format('W'); // fallback: ISO week number

// Data pulls (scoped to the CURRENT VIEWING session/term for display)
$SCOPED_SESSION = $viewSession;
$SCOPED_TERM = $viewTermId;

$todayStr = (new DateTime())->format('Y-m-d');
$todayEvents = getEvents($pdo, $todayStr, $todayStr, $SCOPED_SESSION, $SCOPED_TERM, $AC_HAS_SESSION, $AC_HAS_TERM);
$monthEvents = getEvents($pdo, $currentDate->format('Y-m-01'), $currentDate->format('Y-m-t'), $SCOPED_SESSION, $SCOPED_TERM, $AC_HAS_SESSION, $AC_HAS_TERM);

// 14-day grid period
$gridEnd = clone $firstDayOfWeek;
$gridEnd->modify('+13 days');
$periodEvents = getEvents($pdo, $firstDayOfWeek->format('Y-m-d'), $gridEnd->format('Y-m-d'), $SCOPED_SESSION, $SCOPED_TERM, $AC_HAS_SESSION, $AC_HAS_TERM);

// "All Events": the term being viewed, by its dates (or by the event's own term, where the table has one).
// ?show=all, or a term without dates in Settings: every event there is, and the title says so.
$showAll = ($_GET['show'] ?? '') === 'all';
$allFrom = $allTo = null;
if (!$showAll && !$AC_HAS_TERM) {
    [$allFrom, $allTo] = [$termStartDate, $termEndDate];
    if (!$allFrom) { // the day being viewed is between two terms: the running term's dates
        try {
            $st = $pdo->prepare('SELECT start_date, end_date FROM academic_terms WHERE `session` = ? AND term_id = ? LIMIT 1');
            $st->execute([$viewSession, $viewTermId]);
            [$allFrom, $allTo] = $st->fetch(PDO::FETCH_NUM) ?: [null, null];
        } catch (PDOException $e) {
            // no table of terms yet
        }
    }
    $showAll = !$allFrom || !$allTo;
}
$allTitle = $showAll ? 'every date' : $viewSession . ' • ' . $viewTermLabel;
$allEvents = getEvents($pdo, $allFrom, $allTo, $SCOPED_SESSION, $SCOPED_TERM, $AC_HAS_SESSION && !$showAll, $AC_HAS_TERM && !$showAll);
$allLink = '?' . http_build_query(array_filter(['week' => $_GET['week'] ?? null, 'month' => $_GET['month'] ?? null], 'is_numeric')
    + (($_GET['show'] ?? '') === 'all' ? [] : ['show' => 'all']));

/**
 * IMPLEMENTATION:
 * - modal popup list for events under a clicked type in "All Events"
 */
$eventTypes = ['class', 'exam', 'holiday', 'meeting', 'online', 'other'];
$typeBuckets = [];
foreach ($eventTypes as $t) {
    $typeBuckets[$t] = [];
}
foreach ($allEvents as $ev) {
    $t = (string) ($ev['event_type'] ?? 'other');
    if (!isset($typeBuckets[$t])) {
        $typeBuckets[$t] = [];
    }
    $typeBuckets[$t][] = [
        'id' => (int) ($ev['id'] ?? 0),
        'title' => (string) ($ev['title'] ?? ''),
        'start_date' => (string) ($ev['start_date'] ?? ''),
        'end_date' => (string) ($ev['end_date'] ?? ''),
        'all_day' => (int) ($ev['all_day'] ?? 0),
        'start_time' => (string) ($ev['start_time'] ?? ''),
        'end_time' => (string) ($ev['end_time'] ?? ''),
    ];
}

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="icon" href="../assets/images/logo.jpg">
    <title>Academic Calendar - Admin | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>

    <link rel="stylesheet" href="../css/simplebar.css">
    <link rel="stylesheet" href="../css/app-light.css">
    <link rel="stylesheet" href="../css/feather.css">

  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical light">
    <div class="wrapper">
        <?php rinda_ui_top(); ?>

        <?php $activePage = 'calendar';
        rinda_ui_menu(); ?>

        <main role="main" class="main-content">
            <div class="container-fluid">

                <?php
                $typedEvent = $_SESSION['calendar_typed'] ?? null;
                unset($_SESSION['calendar_typed']);
                if ($typedEvent) { // said in the form, which opens again
                    $typedEvent['error'] = (string) ($_SESSION['message']['text'] ?? '');
                    unset($_SESSION['message']);
                }
                ?>
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-<?= e($_SESSION['message']['type'] === 'error' ? 'danger' : $_SESSION['message']['type']) ?> alert-dismissible fade show"
                        role="alert">
                        <?= e($_SESSION['message']['text']) ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <?php unset($_SESSION['message']); ?>
                <?php endif; ?>

                <div class="row justify-content-center">
                    <div class="col-12">

                        <div class="row align-items-center mb-4">
                            <div class="col">
                                <h2 class="page-title">Academic Calendar</h2>
                                <div class="text-muted small">
                                    Showing: <strong><?= e($ACTIVE_SESSION) ?></strong> •
                                    <strong><?= e($term_name ?? ('Term ' . $ACTIVE_TERM)) ?></strong>
                                </div>
                            </div>
                            <div class="col-auto">
                                <button type="button" class="btn btn-primary" data-toggle="modal"
                                    data-target="#eventModal">
                                    <i class="fe fe-plus"></i> Add Event
                                </button>
                            </div>
                        </div>

                        <!-- 14-day grid -->
                        <div class="calendar-container">
                            <div class="calendar-header">
                                <h3 class="calendar-title">
                                    <?= e($viewSession) ?> •
                                    <?= e($viewTermLabel) ?> •
                                    Week <?= (int) $viewWeekNumber ?>
                                    (<?= $firstDayOfWeek->format('M j') ?> -
                                    <?= $lastDayOfWeek->format('M j, Y') ?>)
                                </h3>

                                <div class="calendar-nav">
                                    <button class="btn btn-ico" id="prevWeek" title="Previous Week" aria-label="Previous week">
                                        <i class="fe fe-chevron-left"></i>
                                    </button>
                                    <button class="btn btn-ico" id="nextWeek" title="Next Week" aria-label="Next week">
                                        <i class="fe fe-chevron-right"></i>
                                    </button>
                                </div>

                                <div class="term-info">
                                    <span>Term Duration: <?= (int) $termWeeks ?> weeks</span>
                                    <?php if (!empty($termStartDate) && !empty($termEndDate)): ?>
                                        <span class="term-period">
                                            (<?= date('M j, Y', strtotime($termStartDate)) ?> -
                                            <?= date('M j, Y', strtotime($termEndDate)) ?>)
                                        </span>
                                    <?php endif; ?>
                                </div>

                            </div>

                            <div class="calendar-week">
                                <div class="calendar-day-header">Mon</div>
                                <div class="calendar-day-header">Tue</div>
                                <div class="calendar-day-header">Wed</div>
                                <div class="calendar-day-header">Thu</div>
                                <div class="calendar-day-header">Fri</div>
                                <div class="calendar-day-header">Sat</div>
                                <div class="calendar-day-header">Sun</div>
                            </div>

                            <div class="calendar-days">
                                <?php
                                $today = new DateTime();
                                $todayFormatted = $today->format('Y-m-d');

                                for ($i = 0; $i < 14; $i++) {
                                    $day = clone $firstDayOfWeek;
                                    $day->add(new DateInterval("P{$i}D"));
                                    $dayNumber = $day->format('j');
                                    $dayFormatted = $day->format('Y-m-d');
                                    $isToday = $dayFormatted === $todayFormatted;
                                    $isPast = $day < $today && !$isToday;

                                    $dayEvents = array_filter($periodEvents, function ($event) use ($dayFormatted) {
                                        try {
                                            $s = (string) ($event['start_date'] ?? '');
                                            $e = (string) ($event['end_date'] ?? '');
                                            $eventStart = new DateTime($s);
                                            $eventEnd = $e !== '' ? new DateTime($e) : $eventStart;
                                            return ($eventStart->format('Y-m-d') <= $dayFormatted) && ($eventEnd->format('Y-m-d') >= $dayFormatted);
                                        } catch (Throwable $t) {
                                            return false;
                                        }
                                    });

                                    echo '<div class="calendar-day' . ($isToday ? ' today' : '') . ($isPast ? ' past-day' : '') . '" data-day="' . e(date('D j M', strtotime($dayFormatted))) . '">';
                                    echo '<div class="day-number' . ($isToday ? ' today-circle' : '') . '">' . e($dayNumber) . '</div>';

                                    foreach ($dayEvents as $event) {
                                        $eventType = (string) ($event['event_type'] ?? 'other');
                                        $eventClass = 'event-' . $eventType;

                                        $eventStart = new DateTime((string) $event['start_date']);
                                        $isUpcoming = $eventStart > $today;

                                        echo '<div class="event-item ' . e($eventClass) . ($isUpcoming ? ' upcoming-event' : '') . '" data-id="' . (int) $event['id'] . '">';
                                        echo '<div class="event-title">' . e($event['title'] ?? '') . '</div>';

                                        if ((int) ($event['all_day'] ?? 0) !== 1 && !empty($event['start_time'])) {
                                            echo '<div class="event-time">' . e(date('g:i a', strtotime((string) $event['start_time'])));
                                            if (!empty($event['end_time'])) {
                                                echo ' - ' . e(date('g:i a', strtotime((string) $event['end_time'])));
                                            }
                                            echo '</div>';
                                        } else {
                                            echo '<div class="event-time">All day</div>';
                                        }

                                        echo '</div>';
                                    }

                                    if (count($dayEvents) > 0) {
                                        echo '<div class="event-count-badge">' . e((string) count($dayEvents)) . '</div>';
                                    }

                                    echo '</div>';
                                }
                                ?>
                            </div>
                        </div>

                        <!-- All Events summary (CURRENT VIEWING TERM ONLY) -->
                        <div class="calendar-container">
                            <h3 class="month-title">All Events (<?= e($allTitle) ?>)</h3>
                            <?php if (!$showAll || ($_GET['show'] ?? '') === 'all'): ?>
                                <p class="small mb-2"><a href="<?= e($allLink) ?>"><?= $showAll ? 'Show only this term' : 'Show every date' ?></a></p>
                            <?php endif; ?>

                            <div
                                class="event-kinds">
                                <?php
                                foreach ($eventTypes as $type) {
                                    $typeEvents = array_filter($allEvents, fn($ev) => ($ev['event_type'] ?? '') === $type);
                                    if (!empty($typeEvents)) {
                                        echo '<div class="event-item event-' . e($type) . ' event-type-summary" data-type="' . e($type) . '">';
                                        echo e(ucfirst($type)) . ' (' . e((string) count($typeEvents)) . ')';
                                        echo '</div>';
                                    }
                                }
                                ?>
                            </div>
                        </div>

                        <!-- Current Month list -->
                        <div class="calendar-container">
                            <h3 class="month-title"><?= e($currentDate->format('F Y')) ?></h3>

                            <ul class="event-list">
                                <?php
                                if (empty($monthEvents)) {
                                    echo '<li class="event-list-item">No events scheduled for this month</li>';
                                } else {
                                    foreach ($monthEvents as $event) {
                                        $eventDate = new DateTime((string) $event['start_date']);
                                        $type = (string) ($event['event_type'] ?? 'other');

                                        echo '<li class="event-list-item" data-id="' . (int) $event['id'] . '">';
                                        echo '<div class="event-date">' . e($eventDate->format('M j')) . '</div>';
                                        echo '<div class="event-title">' . e($event['title'] ?? '') .
                                            ' <span class="event-type type-' . e($type) . '">' . e(ucfirst($type)) . '</span></div>';

                                        if ((int) ($event['all_day'] ?? 0) !== 1 && !empty($event['start_time'])) {
                                            $timeDisplay = date('g:i a', strtotime((string) $event['start_time']));
                                            if (!empty($event['end_time'])) {
                                                $timeDisplay .= ' - ' . date('g:i a', strtotime((string) $event['end_time']));
                                            }
                                            echo '<div class="event-time">' . e($timeDisplay) . '</div>';
                                        } else {
                                            echo '<div class="event-time">All day</div>';
                                        }

                                        echo '<div class="event-actions">';
                                        echo '<button class="btn btn-sm btn-outline-primary edit-event" data-id="' . (int) $event['id'] . '"><i class="fe fe-edit"></i></button> ';
                                        echo '<button class="btn btn-sm btn-outline-danger delete-event" data-id="' . (int) $event['id'] . '" data-name="' . e($event['title'] ?? '') . '" aria-label="Delete"><i class="fe fe-trash"></i></button>';
                                        echo '</div>';

                                        echo '</li>';
                                    }
                                }
                                ?>
                            </ul>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Event Type Modal (All Events popup) -->
            <div class="modal fade" id="typeModal" tabindex="-1" role="dialog" aria-labelledby="typeModalLabel"
                aria-hidden="true">
                <div class="modal-dialog modal-lg" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="typeModalLabel">Events</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="text-muted small mb-3">
                                <?= e(ucfirst($allTitle)) ?>
                            </div>
                            <div id="typeModalList" class="list-group"></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Event Modal -->
            <div class="modal fade" id="eventModal" tabindex="-1" role="dialog" aria-labelledby="eventModalLabel"
                aria-hidden="true">
                <div class="modal-dialog modal-lg" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="eventModalLabel">Add New Event</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>

                        <form id="eventForm" method="post">
                            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                            <input type="hidden" name="action" id="formAction" value="add_event">
                            <input type="hidden" name="id" id="eventId" value="">

                            <div class="modal-body">
                                <div class="alert alert-danger d-none" role="alert" id="eventError"></div>
                                <div class="alert alert-light small mb-3">
                                    This calendar shows <strong><?= e($ACTIVE_SESSION) ?></strong> •
                                    <strong><?= e($term_name ?? ('Term ' . $ACTIVE_TERM)) ?></strong>.
                                    New events will be saved into the current academic year and term.
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-8">
                                        <label for="eventTitle">Event Title*</label>
                                        <input type="text" class="form-control" id="eventTitle" name="title" required>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label for="eventType">Event Type*</label>
                                        <select class="form-control" id="eventType" name="event_type" required>
                                            <option value="class">Class</option>
                                            <option value="exam">Exam</option>
                                            <option value="holiday">Holiday</option>
                                            <option value="meeting">Meeting</option>
                                            <option value="online">Online Event</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="eventSubject">Subject</label>
                                    <input type="text" class="form-control" id="eventSubject" name="subject"
                                        placeholder="Enter subject (optional)">
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="startDate">Start Date*</label>
                                        <input type="date" class="form-control" id="startDate" name="start_date"
                                            required>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="endDate">End Date</label>
                                        <input type="date" class="form-control" id="endDate" name="end_date">
                                    </div>
                                </div>

                                <div class="form-row" id="timeFields">
                                    <div class="form-group col-md-6">
                                        <label for="startTime">Start Time</label>
                                        <input type="time" class="form-control" id="startTime" name="start_time">
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="endTime">End Time</label>
                                        <input type="time" class="form-control" id="endTime" name="end_time">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="allDayEvent"
                                            name="all_day">
                                        <label class="custom-control-label" for="allDayEvent">All Day Event</label>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="isOnlineEvent"
                                            name="is_online">
                                        <label class="custom-control-label" for="isOnlineEvent">Online Event</label>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="isNotice"
                                            name="is_notice">
                                        <label class="custom-control-label" for="isNotice">Add to Notice Board</label>
                                    </div>
                                </div>

                                <div class="form-group" id="noticeReadersGroup" style="display:none;">
                                    <label>Notice Readers*</label>
                                    <div class="d-flex align-items-center">
                                        <div class="form-check mr-4">
                                            <input type="checkbox" class="form-check-input" name="readers[]"
                                                value="staffs" id="staffsCheck">
                                            <label class="form-check-label" for="staffsCheck">Staff</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="readers[]"
                                                value="parents" id="parentsCheck">
                                            <label class="form-check-label" for="parentsCheck">Parents</label>
                                        </div>
                                        <?php require_once __DIR__ . '/../../includes/student-portal.php'; if (sp_ready($pdo)): ?>
                                        <div class="form-check ml-4">
                                            <input type="checkbox" class="form-check-input" name="readers[]"
                                                value="students" id="studentsCheck">
                                            <label class="form-check-label" for="studentsCheck">Students</label>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <small class="form-text text-muted">Select at least one reader group</small>
                                </div>

                                <div class="form-group" id="meetingLinkGroup" style="display:none;">
                                    <label for="meetingLink">Meeting Link*</label>
                                    <input type="url" class="form-control" id="meetingLink" name="meeting_link"
                                        placeholder="https://meet.google.com/abc-xyz-123">
                                </div>

                                <div class="form-group" id="locationGroup">
                                    <label for="eventLocation">Location</label>
                                    <input type="text" class="form-control" id="eventLocation" name="location"
                                        placeholder="Building/Room Number">
                                </div>

                                <div class="form-group">
                                    <label for="eventDescription">Description</label>
                                    <textarea class="form-control" id="eventDescription" name="description"
                                        rows="3"></textarea>
                                </div>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Save Event</button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>

            <!-- Delete Modal -->
            <div class="modal fade" id="deleteModal" data-ask-modal="[type=submit]" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel"
                aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteModalLabel">Confirm Deletion</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>

                        <form id="deleteForm" method="post">
                            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                            <input type="hidden" name="action" value="delete_event">
                            <input type="hidden" name="id" id="deleteEventId" value="">
                            <div class="modal-body">
                                Are you sure you want to delete this event? This action cannot be undone.
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger">Delete Event</button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>

        </main>
    </div>

    <?php require_once('noty-module.php'); ?>

    <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
    <script src="../js/simplebar.min.js"></script>
    <script src="../js/moment.min.js"></script>

    <script>
        // Events bucket for "All Events" type modal (CURRENT VIEWING term only)
        const TYPE_BUCKETS = <?= json_encode($typeBuckets, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        function formatEventLine(ev) {
            const sd = ev.start_date ? moment(ev.start_date, 'YYYY-MM-DD') : null;
            const ed = ev.end_date ? moment(ev.end_date, 'YYYY-MM-DD') : null;

            let datePart = '';
            if (sd && ed && ev.end_date && ev.end_date !== ev.start_date) {
                datePart = sd.format('MMM D') + ' - ' + ed.format('MMM D, YYYY');
            } else if (sd) {
                datePart = sd.format('MMM D, YYYY');
            }

            let timePart = '';
            if (parseInt(ev.all_day || 0, 10) === 1) {
                timePart = 'All day';
            } else if (ev.start_time) {
                timePart = moment(ev.start_time, 'HH:mm:ss').isValid()
                    ? moment(ev.start_time, 'HH:mm:ss').format('h:mm a')
                    : ev.start_time;
                if (ev.end_time) {
                    const et = moment(ev.end_time, 'HH:mm:ss').isValid()
                        ? moment(ev.end_time, 'HH:mm:ss').format('h:mm a')
                        : ev.end_time;
                    timePart += ' - ' + et;
                }
            }

            return { datePart, timePart };
        }

        $(document).ready(function () {

            // Notice readers toggle
            $('#isNotice').change(function () {
                if ($(this).is(':checked')) {
                    $('#noticeReadersGroup').show();
                } else {
                    $('#noticeReadersGroup').hide();
                    $('input[name="readers[]"]').prop('checked', false);
                }
            });

            // Online event toggle
            $('#isOnlineEvent').change(function () {
                if ($(this).is(':checked')) {
                    $('#meetingLinkGroup').show();
                    $('#meetingLink').prop('required', true);
                    $('#locationGroup').hide();
                } else {
                    $('#meetingLinkGroup').hide();
                    $('#meetingLink').prop('required', false);
                    $('#locationGroup').show();
                }
            });

            // All day toggle
            $('#allDayEvent').change(function () {
                if ($(this).is(':checked')) {
                    $('#timeFields').hide();
                } else {
                    $('#timeFields').show();
                }
            });

            // Form submission: say what is wrong while everything typed is still there
            let loaded = null; // the times and dates an old event already had
            function wrong(text) {
                $('#eventError').text(text).toggleClass('d-none', !text);
                if (text) $('#eventError')[0].scrollIntoView({ block: 'nearest' });
            }
            function when() {
                return [$('#startDate').val(), $('#endDate').val() || $('#startDate').val(), $('#allDayEvent').is(':checked') ? '' : $('#startTime').val().slice(0, 5),
                    $('#allDayEvent').is(':checked') ? '' : $('#endTime').val().slice(0, 5)];
            }
            $('#eventForm').on('submit', function (e) {
                const [sd, ed, st, et] = when();
                let text = '';
                if (JSON.stringify([sd, ed, st, et]) !== loaded) {
                    if (ed < sd) text = 'The end date is before the start date.';
                    else if (ed === sd && st && et && et <= st) text = 'The end time must be after the start time.';
                }
                wrong(text);
                if (text) { e.preventDefault(); return false; }
                if ($('#isNotice').is(':checked')) {
                    const selectedReaders = $('input[name="readers[]"]:checked').length;
                    if (selectedReaders === 0) {
                        wrong('Choose who can see the notice.');
                        e.preventDefault();
                        return false;
                    }
                }
                return true;
            });

            // Reset modal on close (important to avoid aria-hidden focus warning)
            $('#eventModal').on('hidden.bs.modal', function () {
                document.activeElement && document.activeElement.blur();
                $('#eventForm')[0].reset();
                wrong('');
                loaded = null;
                $('#formAction').val('add_event');
                $('#eventId').val('');
                $('#eventModalLabel').text('Add New Event');
                $('#timeFields').show();
                $('#meetingLinkGroup').hide();
                $('#locationGroup').show();
                $('#noticeReadersGroup').hide();
                $('#meetingLink').prop('required', false);
                $('#startDate').val(moment().format('YYYY-MM-DD'));
            });

            $('#typeModal').on('hidden.bs.modal', function () {
                document.activeElement && document.activeElement.blur();
                $('#typeModalList').empty();
            });

            // Default start date
            $('#startDate').val(moment().format('YYYY-MM-DD'));

            // Edit event
            $(document).on('click', '.edit-event', function () { openEvent($(this).data('id')); });
            function openEvent(eventId) {
                $('#eventModalLabel').text('Loading...');
                $('#eventModal').modal('show');

                $.ajax({
                    url: 'calendar.php?action=edit_event&id=' + eventId,
                    method: 'GET',
                    dataType: 'json',
                    success: function (event) {
                        if (event.error) {
                            alert(event.error);
                            $('#eventModal').modal('hide');
                            return;
                        }

                        fillEvent(event);
                        loaded = JSON.stringify(when());
                        $('#formAction').val('update_event');
                        $('#eventModalLabel').text('Edit Event');
                    },
                    error: function () {
                        alert('Error loading event details. Please try again.');
                        $('#eventModal').modal('hide');
                    }
                });
            }

            function fillEvent(event) {
                $('#eventId').val(event.id);
                $('#eventTitle').val(event.title);
                $('#eventSubject').val(event.subject);
                $('#eventType').val(event.event_type);
                $('#startDate').val(event.start_date);
                $('#endDate').val(event.end_date);
                $('#startTime').val(event.start_time);
                $('#endTime').val(event.end_time);
                $('#eventLocation').val(event.location);
                $('#meetingLink').val(event.meeting_link);
                $('#eventDescription').val(event.description);

                if (parseInt(event.all_day) === 1) {
                    $('#allDayEvent').prop('checked', true);
                    $('#timeFields').hide();
                } else {
                    $('#allDayEvent').prop('checked', false);
                    $('#timeFields').show();
                }

                if (parseInt(event.is_online) === 1) {
                    $('#isOnlineEvent').prop('checked', true);
                    $('#meetingLinkGroup').show();
                    $('#meetingLink').prop('required', true);
                    $('#locationGroup').hide();
                } else {
                    $('#isOnlineEvent').prop('checked', false);
                    $('#meetingLinkGroup').hide();
                    $('#meetingLink').prop('required', false);
                    $('#locationGroup').show();
                }

                if (parseInt(event.is_notice) === 1) {
                    $('#isNotice').prop('checked', true);
                    $('#noticeReadersGroup').show();
                    $('#staffsCheck').prop('checked', parseInt(event.staffs) === 1);
                    $('#parentsCheck').prop('checked', parseInt(event.parents) === 1);
                    $('#studentsCheck').prop('checked', parseInt(event.students) === 1);
                } else {
                    $('#isNotice').prop('checked', false);
                    $('#noticeReadersGroup').hide();
                    $('#staffsCheck,#parentsCheck,#studentsCheck').prop('checked', false);
                }
            }

            // Not saved: open the form again as it was typed
            const TYPED = <?= json_encode($typedEvent, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            if (TYPED) {
                fillEvent(TYPED);
                if (TYPED.id) {
                    loaded = JSON.stringify(when()); // the server knows what the old event held
                    $('#formAction').val('update_event');
                    $('#eventModalLabel').text('Edit Event');
                }
                $('#eventModal').modal('show').one('shown.bs.modal', function () { wrong(TYPED.error); });
            }

            // Delete event
            $(document).on('click', '.delete-event', function () {
                const eventId = $(this).data('id');
                $('#deleteEventId').val(eventId);
                $('#deleteModal .modal-body').text('Delete the event "' + this.dataset.name + '"? Its notice on the notice board goes too. This cannot be undone.');
                $('#deleteModal').modal('show');
            });

            // All Events type click -> modal
            $(document).on('click', '.event-type-summary', function () {
                const type = $(this).data('type') || 'other';
                const list = TYPE_BUCKETS[type] || [];
                const nice = type.charAt(0).toUpperCase() + type.slice(1);

                $('#typeModalLabel').text(nice + ' Events (' + list.length + ')');

                const $wrap = $('#typeModalList');
                $wrap.empty();

                if (!list.length) {
                    $wrap.append('<div class="text-muted small">No events found.</div>');
                    $('#typeModal').modal('show');
                    return;
                }

                list.forEach(function (ev) {
                    const parts = formatEventLine(ev);
                    const subtitle = (parts.datePart ? parts.datePart : '') + (parts.timePart ? (' • ' + parts.timePart) : '');

                    const item = `
                        <a href="javascript:void(0)" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center type-modal-edit" data-id="${ev.id}">
                            <div>
                                <div style="font-weight:600;">${$('<div>').text(ev.title || '').html()}</div>
                                <div class="text-muted small">${$('<div>').text(subtitle).html()}</div>
                            </div>
                            <span class="fe fe-edit text-muted"></span>
                        </a>
                    `;
                    $wrap.append(item);
                });

                $('#typeModal').modal('show');
            });

            // Click in type modal -> open edit modal
            $(document).on('click', '.type-modal-edit', function () {
                const id = $(this).data('id');
                $('#typeModal').modal('hide');
                openEvent(id); // also an event of another month
            });

            // Week navigation
            $('#prevWeek').click(function () {
                const url = new URL(window.location.href);
                const w = parseInt(url.searchParams.get('week') || '0', 10);
                url.searchParams.delete('month');
                url.searchParams.set('week', w - 1);
                window.location.href = url.toString();
            });

            $('#nextWeek').click(function () {
                const url = new URL(window.location.href);
                const w = parseInt(url.searchParams.get('week') || '0', 10);
                url.searchParams.delete('month');
                url.searchParams.set('week', w + 1);
                window.location.href = url.toString();
            });

        });
    </script>
</body>

</html>