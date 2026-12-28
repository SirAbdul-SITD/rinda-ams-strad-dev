<?php
/**
 * The library, for the school office and the librarians it chose: the book list (add, edit, hide, import), lending to
 * a student, returns, later dates, overdue books and requests from students. No fines and no money.
 *
 * Copies left are always counted from the loans. Lending locks the book's row first, so the last copy goes out once.
 */
declare(strict_types=1);

require_once __DIR__ . '/school-life.php';

const LIBRARY_PER = 40;
/** Rows one file may bring. */
const LIBRARY_IMPORT_MAX = 2000;

function library_allowed(PDO $pdo, array $viewer): bool
{
    return $viewer['office'] || sp_is_librarian($pdo, (int) $viewer['id']);
}

/** Tells students about their book or request. $text also goes to phones: a title is not private. */
function library_tell(PDO $pdo, array $studentIds, string $title, $text, string $ref): void
{
    sp_push($pdo, $studentIds, $title, $text, 'dashboard/library.php', 'library_answer', $ref);
}

/** A book is back or may stay longer: unread lines that ask for it go away. */
function library_not_late(PDO $pdo, array $loan): void
{
    require_once __DIR__ . '/notices.php';
    $st = $pdo->prepare("SELECT 1 FROM library_loans WHERE student_id = ? AND status = 'out' AND due_on < ? LIMIT 1");
    $st->execute([(int) $loan['student_id'], date('Y-m-d')]);
    if (!$st->fetchColumn()) {
        notice_drop($pdo, 'library_late', 'kid' . (int) $loan['student_id']);
    }
}

function library_book(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT * FROM library_books WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** A student of the school, whether or not the class uses the portal. */
function library_student(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare("SELECT s.id, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.admission_no, s.photo, s.status, TRIM(c.class) AS class FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?");
    $st->execute([$id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Loans with book and student. $where is written by this file, never by a visitor. */
function library_loans(PDO $pdo, string $where, array $args, string $order, int $limit = 500, int $skip = 0): array
{
    $st = $pdo->prepare("SELECT l.*, b.title, b.copies, b.shelf, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.admission_no, s.photo, TRIM(c.class) AS class,
            (SELECT COUNT(*) FROM library_loans o WHERE o.book_id = l.book_id AND o.status = 'out') AS lent
        FROM library_loans l JOIN library_books b ON b.id = l.book_id LEFT JOIN students s ON s.id = l.student_id LEFT JOIN classes c ON c.id = s.class_id
        WHERE $where ORDER BY $order LIMIT $limit OFFSET $skip");
    $st->execute($args);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** A posted day (Y-m-d) from today to a year ahead, or null. */
function library_day(string $key): ?string
{
    $v = is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v && $v >= date('Y-m-d') && $v <= date('Y-m-d', strtotime('+1 year')) ? $v : null;
}

/** Where the form was sent from: only this page with its own fields. */
function library_here(array $viewer): string
{
    parse_str(ltrim(is_string($_POST['back'] ?? null) ? $_POST['back'] : '', '?'), $q);
    $q = array_filter(array_intersect_key($q, array_flip(['view', 'book', 'student', 'page', 'q', 'category', 'edit', 'new', 'import', 'lend'])), 'is_string');
    return $viewer['self'] . ($q ? '?' . http_build_query($q) : '');
}

/**
 * Lends a book, or hands out one a student asked for ($loanId). Returns why not, or ''.
 * $loan is filled with the student and the title.
 */
function library_lend(PDO $pdo, array $viewer, int $loanId, int $bookId, int $studentId, string $due, array &$loan): string
{
    return life_tx($pdo, static function () use ($pdo, $viewer, $loanId, $bookId, $studentId, $due, &$loan): string {
        if ($loanId) {
            $st = $pdo->prepare('SELECT book_id FROM library_loans WHERE id = ? FOR UPDATE');
            $st->execute([$loanId]);
            $bookId = (int) $st->fetchColumn();
        }
        $st = $pdo->prepare('SELECT id, title, copies, status FROM library_books WHERE id = ? FOR UPDATE');
        $st->execute([$bookId]);
        $b = $st->fetch(PDO::FETCH_ASSOC);
        if (!$b || !$b['status']) {
            return $loanId && !$b ? 'That request is no longer there.' : 'Choose a book from the list.';
        }
        if ($loanId) {
            $st = $pdo->prepare("SELECT student_id FROM library_loans WHERE id = ? AND status = 'asked'");
            $st->execute([$loanId]);
            if (!($studentId = (int) $st->fetchColumn())) {
                return 'That request is no longer waiting.';
            }
        }
        $st = $pdo->prepare("SELECT TRIM(CONCAT(firstName, ' ', lastName)) FROM students WHERE id = ? AND status = 1");
        $st->execute([$studentId]);
        $name = $st->fetchColumn();
        if ($name === false) {
            return $loanId ? 'This student is no longer at the school.' : 'Choose a student from the list.';
        }
        $st = $pdo->prepare("SELECT SUM(status = 'out'), MAX(IF(status = 'asked', id, 0)) FROM library_loans WHERE book_id = ? AND student_id = ? AND status IN ('asked', 'out')");
        $st->execute([$bookId, $studentId]);
        [$has, $asked] = array_map('intval', $st->fetch(PDO::FETCH_NUM));
        if ($has) {
            return $name . ' already has this book.';
        }
        if (life_book_out($pdo, $bookId) >= (int) $b['copies']) {
            return 'Every copy of ' . $b['title'] . ' is out.';
        }
        $by = mb_substr($viewer['name'], 0, 150);
        if ($asked) { // the request becomes the loan
            $pdo->prepare("UPDATE library_loans SET status = 'out', borrowed_on = ?, due_on = ?, handled_by = ? WHERE id = ?")->execute([date('Y-m-d'), $due, $by, $asked]);
        } else {
            $pdo->prepare("INSERT INTO library_loans (book_id, student_id, status, borrowed_on, due_on, handled_by) VALUES (?, ?, 'out', ?, ?, ?)")->execute([$bookId, $studentId, date('Y-m-d'), $due, $by]);
        }
        $loan = ['student' => $studentId, 'name' => $name, 'title' => $b['title'], 'book' => $bookId, 'asked' => (bool) $asked];
        return '';
    });
}

function library_ui_post(PDO $pdo, array $viewer): void
{
    if (!library_allowed($pdo, $viewer)) {
        sp_back('index.php', 'Only the librarian can do that.', 'danger');
    }
    $do = (string) ($_POST['do'] ?? '');
    $here = library_here($viewer);
    $id = life_id($_POST, 'id');
    try {
        if ($do === 'save') {
            library_save($pdo, $viewer, $id);
        }
        if ($do === 'hide' || $do === 'show') {
            $here = $viewer['self'] . '?book=' . $id;
            $waiting = $do === 'hide' ? library_loans($pdo, "l.book_id = ? AND l.status = 'asked'", [$id], 'l.id') : [];
            $why = life_tx($pdo, static function () use ($pdo, $id, $do): string {
                $st = $pdo->prepare('SELECT id FROM library_books WHERE id = ? FOR UPDATE');
                $st->execute([$id]);
                if (!$st->fetchColumn()) {
                    return 'That book is no longer there.';
                }
                if ($do === 'hide' && life_book_out($pdo, $id)) {
                    return 'Copies of this book are still with students. Take them back first.';
                }
                $pdo->prepare('UPDATE library_books SET status = ? WHERE id = ?')->execute([$do === 'show' ? 1 : 0, $id]);
                if ($do === 'hide') {
                    $pdo->prepare("UPDATE library_loans SET status = 'cancelled' WHERE book_id = ? AND status = 'asked'")->execute([$id]);
                }
                return '';
            });
            if ($why === '') {
                sp_log($pdo, $viewer, $do === 'hide' ? 'Library book hidden' : 'Library book shown', 'book #' . $id);
                if ($waiting) {
                    library_tell($pdo, array_column($waiting, 'student_id'), 'Library request', $waiting[0]['title'] . ' is not available now, so your request was closed.', 'book' . $id);
                    library_asked_none($pdo);
                }
            }
            sp_back($here, $why ?: ($do === 'hide' ? 'The book is hidden. Its history is kept.' : 'The book is in the list again.'), $why ? 'danger' : 'success');
        }
        if ($do === 'lend' || $do === 'approve') {
            $due = library_day('due');
            if ($do === 'lend') {
                $here = $viewer['self'] . '?lend=1&book=' . life_id($_POST, 'book') . '&student=' . life_id($_POST, 'student');
            }
            if (!$due) {
                sp_back($here, 'Choose a return date from today up to a year ahead.', 'danger');
            }
            $loan = [];
            $why = library_lend($pdo, $viewer, $do === 'approve' ? $id : 0, life_id($_POST, 'book'), life_id($_POST, 'student'), $due, $loan);
            if ($why !== '') {
                sp_back($here, $why, 'danger');
            }
            if ($loan['asked']) { // also when the request was answered with the Lend form
                library_tell($pdo, [$loan['student']], 'Your book is ready', 'Collect ' . $loan['title'] . ' from the library. Bring it back by ' . date('D j M', strtotime($due)) . '.', 'book' . $loan['book']);
                library_asked_none($pdo);
            }
            sp_log($pdo, $viewer, 'Library book lent', $loan['title'] . ', student #' . $loan['student']);
            sp_back($do === 'approve' ? $here : $viewer['self'] . '?student=' . $loan['student'], $loan['title'] . ' is lent to ' . $loan['name'] . ' until ' . date('D j M', strtotime($due)) . '.' . ($do === 'approve' ? ' The student is told to collect it.' : ''));
        }
        if ($do === 'return') {
            $st = $pdo->prepare("UPDATE library_loans SET status = 'returned', returned_on = ?, handled_by = ? WHERE id = ? AND status = 'out'");
            $st->execute([date('Y-m-d'), mb_substr($viewer['name'], 0, 150), $id]);
            if (!$st->rowCount()) {
                sp_back($here, 'That book was already returned.', 'warning');
            }
            $l = library_loans($pdo, 'l.id = ?', [$id], 'l.id')[0];
            $st = $pdo->prepare("SELECT COUNT(*) FROM library_loans WHERE book_id = ? AND status = 'asked'");
            $st->execute([(int) $l['book_id']]);
            $wait = (int) $st->fetchColumn();
            library_not_late($pdo, $l);
            notice_drop($pdo, 'library_answer', 'book' . (int) $l['book_id'], 'student', [$l['student_id']]);
            sp_log($pdo, $viewer, 'Library book returned', $l['title'] . ', student #' . $l['student_id']);
            sp_back($here, $l['title'] . ' is back.' . ($wait ? ' ' . life_n($wait, 'student is', 'students are') . ' waiting for it: see Requests.' : ''));
        }
        if ($do === 'extend') {
            $due = library_day('due');
            $st = $pdo->prepare("UPDATE library_loans SET due_on = ? WHERE id = ? AND status = 'out'");
            if ($due) {
                $st->execute([$due, $id]);
                if ($st->rowCount() && ($l = library_loans($pdo, 'l.id = ?', [$id], 'l.id')[0] ?? null)) {
                    library_tell($pdo, [$l['student_id']], 'New return date', 'Bring ' . $l['title'] . ' back by ' . date('D j M', strtotime($due)) . '.', 'book' . $l['book_id']);
                    library_not_late($pdo, $l);
                }
            }
            sp_back($here, !$due ? 'Choose a return date from today up to a year ahead.' : 'The book is due ' . date('D j M', strtotime($due)) . '.', $due ? 'success' : 'danger');
        }
        if ($do === 'cancel') {
            $st = $pdo->prepare("UPDATE library_loans SET status = 'cancelled', handled_by = ? WHERE id = ? AND status = 'asked'");
            $st->execute([mb_substr($viewer['name'], 0, 150), $id]);
            if ($st->rowCount() && ($l = library_loans($pdo, 'l.id = ?', [$id], 'l.id')[0] ?? null)) {
                library_tell($pdo, [$l['student_id']], 'Library request', ['You cannot have ' . $l['title'] . ' this time. Ask the library if you want to know more.', 'There is an answer to your library request.'], 'book' . $l['book_id']);
                library_asked_none($pdo);
            }
            sp_back($here, $st->rowCount() ? 'The request was cancelled. The student is told.' : 'That request is no longer waiting.', $st->rowCount() ? 'success' : 'warning');
        }
        if ($do === 'read_file') {
            library_import_read($pdo, $viewer);
        }
        if ($do === 'import' || $do === 'import_stop') {
            library_import_save($pdo, $viewer, $do === 'import');
        }
    } catch (PDOException $e) {
        error_log('library: ' . $e->getMessage());
        sp_back($here, 'That could not be saved. Please try again.', 'danger');
    }
    sp_back($here, 'Nothing was changed.', 'warning');
}

/** Digits and X only; '' when it cannot be an ISBN (Excel turns long numbers into 9.78E+12). */
function library_isbn(string $v): string
{
    $v = strtoupper(preg_replace('/[\s-]+/', '', $v));
    return preg_match('/^[0-9X]{8,13}$/', $v) ? $v : '';
}

function library_save(PDO $pdo, array $viewer, int $id): void
{
    $form = $viewer['self'] . ($id ? '?edit=' . $id : '?new=1');
    $copies = is_string($_POST['copies'] ?? null) ? trim($_POST['copies']) : '';
    $isbn = life_text('isbn', 30);
    $row = [life_text('title', 255), life_text('author', 200) ?: null, life_text('category', 80) ?: null, library_isbn($isbn) ?: null, life_text('shelf', 40) ?: null, life_text('about', 3000, true) ?: null, (int) $copies];
    $wrong = $row[0] === '' ? 'Write the title of the book.' : (!ctype_digit($copies) || (int) $copies > 10000 ? 'Copies must be a number.' : ($isbn !== '' && !$row[3] ? 'An ISBN has 10 or 13 figures. Leave it empty if you are not sure.' : ''));
    if ($wrong === '' && $row[6] < 1) {
        $st = $pdo->prepare('SELECT copies FROM library_books WHERE id = ?'); // an old book with 0 copies can still be edited
        $st->execute([$id]);
        if (($had = $st->fetchColumn()) === false || (int) $had !== 0) {
            $wrong = 'The school needs at least 1 copy.' . ($id ? ' For a book that is lost, open the book and choose "Hide".' : '');
        }
    }
    if ($wrong === '' && !$id) {
        $pdo->prepare('INSERT INTO library_books (title, author, category, isbn, shelf, about, copies, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)')->execute(array_merge($row, [date('Y-m-d H:i:s')]));
        $id = (int) $pdo->lastInsertId();
        sp_log($pdo, $viewer, 'Library book added', $row[0]);
        sp_back($viewer['self'] . (empty($_POST['another']) ? '?book=' . $id : '?new=1'), $row[0] . ' is in the library.');
    }
    if ($wrong === '') {
        $wrong = life_tx($pdo, static function () use ($pdo, $id, $row): string {
            $st = $pdo->prepare('SELECT id FROM library_books WHERE id = ? FOR UPDATE');
            $st->execute([$id]);
            if (!$st->fetchColumn()) {
                return 'That book is no longer there.';
            }
            $out = life_book_out($pdo, $id);
            if ($row[6] < $out) {
                return life_n($out, 'copy is', 'copies are') . ' with students now, so there must be at least that many.';
            }
            $pdo->prepare('UPDATE library_books SET title = ?, author = ?, category = ?, isbn = ?, shelf = ?, about = ?, copies = ? WHERE id = ?')->execute(array_merge($row, [$id]));
            return '';
        });
    }
    if ($wrong !== '') {
        $_SESSION['library_typed'] = ['at' => time()] + array_intersect_key($_POST, array_flip(['title', 'author', 'category', 'isbn', 'shelf', 'about', 'copies']));
        sp_back($form, $wrong . ' Nothing was saved.', 'danger');
    }
    sp_log($pdo, $viewer, 'Library book changed', $row[0]);
    sp_back($viewer['self'] . '?book=' . $id, 'Saved.');
}

// ---------- Import ----------

/** What makes two rows the same book. */
function library_key(string $title, string $author): string
{
    return mb_strtolower(preg_replace('/\s+/u', ' ', trim($title) . '|' . trim($author)));
}

/** Books already in the list: [keys, ISBNs]. */
function library_known(PDO $pdo): array
{
    $keys = $isbns = [];
    foreach ($pdo->query('SELECT title, author, isbn FROM library_books') as $b) {
        $keys[library_key($b['title'], (string) $b['author'])] = true;
        if ($b['isbn']) {
            $isbns[$b['isbn']] = true;
        }
    }
    return [$keys, $isbns];
}

/** Reads the file and keeps what it found for the preview. Nothing is saved yet. */
function library_import_read(PDO $pdo, array $viewer): void
{
    $form = $viewer['self'] . '?import=1';
    $f = $_FILES['file'] ?? null;
    if (!is_array($f) || !is_int($f['error'] ?? null) || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        sp_back($form, ($f['error'] ?? null) === UPLOAD_ERR_NO_FILE ? 'Choose a file first.' : 'The file did not arrive. Please try again.', 'danger');
    }
    if ($f['size'] > 3 * 1048576) {
        sp_back($form, 'The file is larger than 3 MB. Split it into smaller files.', 'danger');
    }
    require_once __DIR__ . '/spreadsheet.php';
    try {
        $rows = sheet_read($f['tmp_name'], (string) $f['name']);
    } catch (RuntimeException $e) {
        sp_back($form, $e->getMessage(), 'danger');
    }
    $names = ['title' => ['title', 'booktitle', 'book', 'name'], 'author' => ['author', 'authors', 'writer'], 'category' => ['category', 'subject', 'kind', 'genre'], 'isbn' => ['isbn', 'isbn10', 'isbn13'],
        'shelf' => ['shelf', 'location'], 'copies' => ['copies', 'quantity', 'qty', 'numberofcopies'], 'about' => ['about', 'description', 'summary']];
    $at = [];
    foreach (array_shift($rows) ?? [] as $i => $cell) {
        $cell = preg_replace('/[^a-z0-9]/', '', strtolower($cell));
        foreach ($names as $k => $list) {
            if (!isset($at[$k]) && in_array($cell, $list, true)) {
                $at[$k] = $i;
            }
        }
    }
    if (!isset($at['title'])) {
        sp_back($form, 'The first line must name the columns, and one of them must be Title. Use the example file to start.', 'danger');
    }
    if (count($rows) > LIBRARY_IMPORT_MAX) {
        sp_back($form, 'The file has ' . number_format(count($rows)) . ' rows. Bring in up to ' . number_format(LIBRARY_IMPORT_MAX) . ' at a time.', 'danger');
    }
    [$keys, $isbns] = library_known($pdo);
    $good = $bad = [];
    foreach ($rows as $n => $r) {
        $cell = static fn(string $k, int $max): string => isset($at[$k]) ? trim(mb_substr((string) ($r[$at[$k]] ?? ''), 0, $max)) : '';
        $b = ['title' => $cell('title', 255), 'author' => $cell('author', 200), 'category' => $cell('category', 80), 'isbn' => library_isbn($cell('isbn', 30)), 'shelf' => $cell('shelf', 40), 'about' => $cell('about', 3000)];
        $copies = $cell('copies', 12);
        $key = library_key($b['title'], $b['author']);
        $why = '';
        if ($b['title'] === '') {
            $why = 'No title';
        } elseif ($copies !== '' && (!preg_match('/^\d{1,5}(\.0+)?$/', $copies) || (int) $copies < 1 || (int) $copies > 10000)) {
            $why = 'Copies is not a number from 1 up: ' . $copies;
        } elseif (isset($keys[$key]) || ($b['isbn'] !== '' && isset($isbns[$b['isbn']]))) {
            $why = 'Already in the list, or twice in this file';
        }
        if ($why !== '') {
            $bad[] = [$n + 2, $b['title'], $why];
            continue;
        }
        $keys[$key] = true;
        if ($b['isbn'] !== '') {
            $isbns[$b['isbn']] = true;
        }
        $b['copies'] = $copies === '' ? 1 : (int) $copies;
        $b['odd'] = $cell('isbn', 30) !== '' && $b['isbn'] === '';
        $good[] = $b;
    }
    if (!$good && !$bad) {
        sp_back($form, 'The file has no books under its first line.', 'danger');
    }
    $_SESSION['library_import'] = ['at' => time(), 'good' => $good, 'bad' => $bad, 'file' => mb_substr((string) $f['name'], 0, 100)];
    header('Location: ' . $form);
    exit;
}

function library_import_save(PDO $pdo, array $viewer, bool $save): void
{
    $kept = $_SESSION['library_import'] ?? null;
    unset($_SESSION['library_import']);
    if (!$save) {
        sp_back($viewer['self'] . '?import=1', 'Nothing was added.', 'info');
    }
    if (!is_array($kept) || !$kept['good'] || $kept['at'] < time() - 3600) {
        sp_back($viewer['self'] . '?import=1', 'Choose the file again. Nothing was added.', 'warning');
    }
    $n = 0;
    life_tx($pdo, static function () use ($pdo, $kept, &$n): string {
        $n = 0;
        [$keys, $isbns] = library_known($pdo); // someone may have added books since the preview
        $st = $pdo->prepare('INSERT INTO library_books (title, author, category, isbn, shelf, about, copies, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)');
        foreach ($kept['good'] as $b) {
            if (isset($keys[library_key($b['title'], $b['author'])]) || ($b['isbn'] !== '' && isset($isbns[$b['isbn']]))) {
                continue;
            }
            $st->execute([$b['title'], $b['author'] ?: null, $b['category'] ?: null, $b['isbn'] ?: null, $b['shelf'] ?: null, $b['about'] ?: null, $b['copies'], date('Y-m-d H:i:s')]);
            $n++;
        }
        return '';
    });
    sp_log($pdo, $viewer, 'Library books imported', life_n($n, 'book'));
    sp_back($viewer['self'], life_n($n, 'book was', 'books were') . ' added.');
}

// ---------- Pages ----------

function library_ui_html(PDO $pdo, array $viewer): string
{
    if (!library_allowed($pdo, $viewer)) {
        header('Location: index.php');
        exit;
    }
    if (isset($_GET['find'])) {
        library_find($pdo);
    }
    if (isset($_GET['example'])) {
        require_once __DIR__ . '/spreadsheet.php';
        sheet_download('library-books.csv', ['Title', 'Author', 'Kind', 'ISBN', 'Shelf', 'Copies', 'About'], [['Things Fall Apart', 'Chinua Achebe', 'Novels', '', 'B2', '4', 'Okonkwo and his village as the world around them changes.']]);
        exit;
    }
    $css = life_css();
    if (($id = life_id($_GET, 'edit')) && ($b = library_book($pdo, $id))) {
        return $css . library_form($pdo, $viewer, $b);
    }
    if (isset($_GET['new'])) {
        return $css . library_form($pdo, $viewer, null);
    }
    if (isset($_GET['import'])) {
        return $css . library_import_page($viewer);
    }
    if (isset($_GET['lend'])) {
        return $css . library_lend_page($pdo, $viewer);
    }
    if (($id = life_id($_GET, 'book')) && ($b = library_book($pdo, $id))) {
        return $css . library_book_page($pdo, $viewer, $b);
    }
    if (($id = life_id($_GET, 'student')) && ($s = library_student($pdo, $id))) {
        return $css . library_student_page($pdo, $viewer, $s);
    }
    return $css . library_lists($pdo, $viewer);
}

/** Answers the two search boxes of the lending page. */
function library_find(PDO $pdo): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $q = is_string($_GET['find']) ? trim(mb_substr($_GET['find'], 0, 80)) : '';
    $out = [];
    if (mb_strlen($q) >= 2 && ($_GET['of'] ?? '') === 'book') {
        foreach (life_books($pdo, $q, '', false, 1, 12)[0] as $b) {
            $free = max(0, (int) $b['copies'] - (int) $b['lent']);
            $out[] = ['id' => (int) $b['id'], 'name' => $b['title'], 'sub' => implode(' · ', array_filter([$b['author'], $free ? $free . ' in the library' : 'All copies are out']))];
        }
    } elseif (mb_strlen($q) >= 2) {
        $where = $args = [];
        foreach (array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 5) as $w) {
            $where[] = "CONCAT_WS(' ', s.firstName, s.lastName, s.admission_no) LIKE ?";
            $args[] = '%' . addcslashes($w, '%_\\') . '%';
        }
        $st = $pdo->prepare("SELECT s.id, TRIM(CONCAT(s.firstName, ' ', s.lastName)) AS name, s.admission_no, TRIM(c.class) AS class FROM students s LEFT JOIN classes c ON c.id = s.class_id
            WHERE s.status = 1 AND " . implode(' AND ', $where) . ' ORDER BY s.firstName, s.lastName, s.id LIMIT 12');
        $st->execute($args);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $out[] = ['id' => (int) $s['id'], 'name' => $s['name'], 'sub' => implode(' · ', array_filter([$s['class'], $s['admission_no']]))];
        }
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function library_back_field(): string
{
    return '<input type="hidden" name="back" value="' . sp_h((string) ($_SERVER['QUERY_STRING'] ?? '')) . '">';
}

/** One loan that is out: open it to take the book back or change the date. $by: 'student' or 'book', whichever the page does not say already. */
function library_out_row(array $viewer, array $l, string $by): string
{
    $id = (int) $l['id'];
    $self = sp_h($viewer['self']);
    [$text, $tone] = life_due((string) $l['due_on']);
    $who = $l['name'] ?: 'Former student';
    $name = $by === 'student' ? $who : $l['title'];
    $sub = $by === 'student' ? implode(' · ', array_filter([$l['class'], $by === 'student' && !isset($_GET['book']) ? $l['title'] : ''])) : 'Since ' . date('j M', strtotime((string) $l['borrowed_on']));
    $later = date('Y-m-d', max(strtotime('today'), strtotime((string) $l['due_on'])) + LIFE_LOAN_DAYS * 86400 + 7200);
    return '<details class="fold life-in"><summary><span class="row-main"><strong>' . sp_h($name) . '</strong><small class="d-block text-muted">' . sp_h($sub) . '</small></span><span class="badge badge-' . $tone . ' ml-auto">' . $text . '</span></summary>'
        . '<p class="text-muted">Lent ' . date('j M Y', strtotime((string) $l['borrowed_on'])) . ', due ' . date('j M Y', strtotime((string) $l['due_on'])) . ' · <a href="' . $self . ($by === 'student' ? '?student=' . (int) $l['student_id'] . '">All books of this student' : '?book=' . (int) $l['book_id'] . '">About the book') . '</a></p>'
        . '<div class="d-flex flex-wrap align-items-end" style="gap:.75rem 1.5rem">' . life_form('return', ['id' => $id], library_back_field() . '<button class="btn btn-primary">Book is back</button>')
        . life_form('extend', ['id' => $id], library_back_field() . '<label for="due' . $id . '">New return date</label><div class="d-flex" style="gap:.5rem"><input class="form-control" type="date" id="due' . $id . '" name="due" required min="' . date('Y-m-d') . '" value="' . $later . '"><button class="btn btn-secondary">Extend</button></div>') . '</div></details>';
}

function library_asked_row(array $viewer, array $l): string
{
    $id = (int) $l['id'];
    $free = max(0, (int) $l['copies'] - (int) $l['lent']);
    return '<details class="fold life-in"><summary><span class="row-main"><strong>' . sp_h($l['title']) . '</strong><small class="d-block text-muted">' . sp_h($l['name'] ? $l['name'] . ' · ' . $l['class'] : 'Former student') . ' · asked ' . date('j M', strtotime((string) $l['asked_at'])) . '</small></span><span class="badge badge-'
        . ($free ? 'success ml-auto">' . $free . ' in the library' : 'secondary ml-auto">All out') . '</span></summary><p class="text-muted">' . ($l['shelf'] ? 'Shelf ' . sp_h($l['shelf']) . ' · ' : '') . '<a href="' . sp_h($viewer['self']) . '?student=' . (int) $l['student_id'] . '">All books of this student</a></p>'
        . '<div class="d-flex flex-wrap align-items-end" style="gap:.75rem 1.5rem">' . ($free ? life_form('approve', ['id' => $id], library_back_field() . '<label for="due' . $id . '">Return date</label><div class="d-flex" style="gap:.5rem"><input class="form-control" type="date" id="due' . $id . '" name="due" required min="' . date('Y-m-d')
            . '" value="' . date('Y-m-d', strtotime('+' . LIFE_LOAN_DAYS . ' days')) . '"><button class="btn btn-primary">Approve</button></div>') : '<p class="mb-0">It can be approved when a copy comes back.</p>')
        . life_form('cancel', ['id' => $id], library_back_field() . '<button class="btn btn-secondary">Cancel the request</button>', 'Cancel this request of ' . $l['name'] . '?') . '</div></details>';
}

function library_lists(PDO $pdo, array $viewer): string
{
    require_once dirname(__DIR__) . '/super-admin/includes/dash.php';
    $self = sp_h($viewer['self']);
    $today = date('Y-m-d');
    $n = $pdo->query("SELECT (SELECT COUNT(*) FROM library_books WHERE status = 1) AS books, COALESCE(SUM(l.status = 'out'), 0) AS lent, COALESCE(SUM(l.status = 'out' AND l.due_on < '$today'), 0) AS late, COALESCE(SUM(l.status = 'asked'), 0) AS asked
        FROM library_loans l WHERE l.status IN ('out', 'asked')")->fetch(PDO::FETCH_ASSOC);
    $view = in_array($_GET['view'] ?? '', ['out', 'late', 'asked'], true) ? $_GET['view'] : 'books';
    $add = '<a class="btn btn-secondary" href="' . $self . '?import=1">Import</a><a class="btn btn-secondary" href="' . $self . '?new=1">Add a book</a>';
    $out = '<div class="phead"><div><h1 class="page-title">Library</h1><p>Students look for books and ask for them in the student portal.</p></div><div class="phead-actions">' . $add
        . ($n['books'] ? '<a class="btn btn-primary" href="' . $self . '?lend=1">Lend a book</a>' : '') . '</div></div><div class="stats is-4">'
        . dash_kpi('Books', number_format((int) $n['books']), 'Titles in the list', 'book', 'info', $viewer['self']) . dash_kpi('Out now', number_format((int) $n['lent']), 'With students', 'bookmark', 'info', $viewer['self'] . '?view=out')
        . dash_kpi('Late', number_format((int) $n['late']), $n['late'] ? 'Past the return date' : 'Nothing is late', 'clock', $n['late'] ? 'danger' : 'info', $viewer['self'] . '?view=late')
        . dash_kpi('Requests', number_format((int) $n['asked']), $n['asked'] ? 'Waiting for an answer' : 'Nothing is waiting', 'inbox', $n['asked'] ? 'warning' : 'info', $viewer['self'] . '?view=asked') . '</div>';
    $page = max(1, life_id($_GET, 'page'));

    if ($view !== 'books') {
        $where = ['out' => "l.status = 'out'", 'late' => "l.status = 'out' AND l.due_on < '$today'", 'asked' => "l.status = 'asked'"][$view];
        $rows = library_loans($pdo, $where, [], $view === 'asked' ? 'l.asked_at, l.id' : 'l.due_on, l.id', LIBRARY_PER, ($page - 1) * LIBRARY_PER);
        $out .= '<section class="block"><header class="block-head"><h2>' . ['out' => 'Out now', 'late' => 'Late', 'asked' => 'Requests'][$view] . '</h2><a href="' . $self . '">All books</a></header>';
        if (!$rows) {
            $out .= ui_empty(['out' => 'No books are out', 'late' => 'Nothing is late', 'asked' => 'No requests'][$view], ['out' => 'Books you lend show here until they come back.', 'late' => 'Books past their return date show here.', 'asked' => 'When a student asks for a book, it shows here.'][$view], 'check-circle');
        }
        foreach ($rows as $l) {
            $out .= $view === 'asked' ? library_asked_row($viewer, $l) : library_out_row($viewer, $l, 'student');
        }
        return $out . '</section>' . life_pager($page, (int) $n[['out' => 'lent', 'late' => 'late', 'asked' => 'asked'][$view]], LIBRARY_PER, ['view' => $view]);
    }

    $q = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 80)) : '';
    $hidden = isset($_GET['hidden']);
    $category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
    [$books, $total] = life_books($pdo, $q, $category, $hidden, $page, LIBRARY_PER);
    $anyHidden = (bool) $pdo->query('SELECT EXISTS (SELECT 1 FROM library_books WHERE status = 0)')->fetchColumn();
    if ($n['books'] || $hidden) {
        $out .= library_search_form($pdo, $q, $category, $hidden ? '<input type="hidden" name="hidden" value="1">' : '');
    }
    $out .= '<section class="block"><header class="block-head"><h2>' . ($hidden ? 'Hidden books' : ($q !== '' || $category !== '' ? life_n($total, 'book') . ' found' : 'Books')) . '</h2>'
        . ($hidden ? '<a href="' . $self . '">All books</a>' : ($anyHidden ? '<a href="' . $self . '?hidden=1">Hidden books</a>' : '')) . '</header>';
    if (!$books) {
        return $out . ($q !== '' || $category !== '' || $hidden || $n['books'] ? ui_empty('No book found', 'Try fewer words, or only the author.', 'search') : ui_empty('No books yet', 'Add them one by one, or bring in a list from Excel.', 'book', '<a class="btn btn-primary" href="' . $self . '?import=1">Import a list</a> <a class="btn btn-secondary" href="' . $self . '?new=1">Add a book</a>')) . '</section>';
    }
    $out .= '<ul class="rows">';
    foreach ($books as $b) {
        $free = max(0, (int) $b['copies'] - (int) $b['lent']);
        $out .= '<li class="is-link"><span class="row-ico"><i class="fe fe-book" aria-hidden="true"></i></span><span class="row-main"><a class="stretched-link text-reset" href="' . $self . '?book=' . (int) $b['id'] . '"><strong>' . sp_h($b['title']) . '</strong></a><small>'
            . sp_h(implode(' · ', array_filter([$b['author'], $b['category'], $b['shelf'] ? 'Shelf ' . $b['shelf'] : '']))) . '</small></span><span class="badge badge-' . ($free ? 'success' : 'secondary') . '">' . $free . ' of ' . (int) $b['copies'] . ' in</span></li>';
    }
    return $out . '</ul></section>' . life_pager($page, $total, LIBRARY_PER, array_filter(['q' => $q, 'category' => $category, 'hidden' => $hidden ? '1' : '']));
}

function library_search_form(PDO $pdo, string $q, string $category, string $extra = ''): string
{
    $options = '<option value="">Every kind</option>';
    foreach (life_categories($pdo) as $c) {
        $options .= '<option' . ($c === $category ? ' selected' : '') . '>' . sp_h($c) . '</option>';
    }
    return '<form method="get" class="filters" role="search">' . $extra . '<div style="flex:1 1 16rem"><label for="q">Search</label><input class="form-control" type="search" id="q" name="q" maxlength="80" placeholder="Title, author or ISBN" value="' . sp_h($q) . '"></div>'
        . '<div><label for="category">Kind</label><select class="form-control" id="category" name="category">' . $options . '</select></div><button class="btn btn-secondary">Search</button></form>';
}

function library_book_page(PDO $pdo, array $viewer, array $b): string
{
    $id = (int) $b['id'];
    $self = sp_h($viewer['self']);
    $lent = library_loans($pdo, "l.book_id = ? AND l.status = 'out'", [$id], 'l.due_on, l.id');
    $asked = library_loans($pdo, "l.book_id = ? AND l.status = 'asked'", [$id], 'l.asked_at, l.id');
    $past = library_loans($pdo, "l.book_id = ? AND l.status = 'returned'", [$id], 'l.returned_on DESC, l.id DESC', 20);
    $free = max(0, (int) $b['copies'] - count($lent));
    $out = '<div class="phead"><div><h1 class="page-title">' . sp_h($b['title']) . '</h1><p>' . sp_h(implode(' · ', array_filter([$b['author'], $free . ' of ' . (int) $b['copies'] . ' in the library']))) . '</p></div><div class="phead-actions"><a class="btn btn-secondary" href="' . $self . '">All books</a><a class="btn btn-secondary" href="' . $self . '?edit=' . $id . '">Edit</a>'
        . ($b['status'] && $free ? '<a class="btn btn-primary" href="' . $self . '?lend=1&amp;book=' . $id . '">Lend it</a>' : '') . '</div></div>';
    if (!$b['status']) {
        $out .= '<div class="alert alert-warning">This book is hidden. Students do not see it.</div>';
    }
    if ($asked) {
        $out .= '<section class="block"><header class="block-head"><h2>Requests</h2></header>' . implode('', array_map(static fn($l) => library_asked_row($viewer, $l), $asked)) . '</section>';
    }
    $out .= '<section class="block"><header class="block-head"><h2>Who has it</h2></header>' . ($lent ? implode('', array_map(static fn($l) => library_out_row($viewer, $l, 'student'), $lent)) : '<p class="text-muted life-in">No copy is out.</p>') . '</section>';
    $facts = array_filter(['Kind' => $b['category'], 'Shelf' => $b['shelf'], 'ISBN' => $b['isbn'], 'About' => $b['about']]);
    if ($facts) {
        $out .= '<section class="block"><header class="block-head"><h2>About the book</h2></header><dl class="kv life-in pb-3">';
        foreach ($facts as $k => $v) {
            $out .= '<dt>' . $k . '</dt><dd class="life-text font-weight-normal">' . sp_h($v) . '</dd>';
        }
        $out .= '</dl></section>';
    }
    if ($past) {
        $out .= '<section class="block"><header class="block-head"><h2>Returned before</h2></header><ul class="rows">';
        foreach ($past as $l) {
            $out .= '<li><span class="row-main"><strong>' . sp_h($l['name'] ?: 'Former student') . '</strong><small>' . sp_h($l['class']) . '</small></span><small class="text-muted">' . date('j M Y', strtotime((string) $l['returned_on'])) . '</small></li>';
        }
        $out .= '</ul></section>';
    }
    return $out . '<section class="block"><header class="block-head"><h2>' . ($b['status'] ? 'Hide this book' : 'Show this book again') . '</h2></header><div class="block-body"><p>' . ($b['status'] ? 'For a book that is lost or no longer lent. Its history is kept, and requests that wait for it are cancelled.' : 'Students can find it and ask for it again.') . '</p>'
        . life_form($b['status'] ? 'hide' : 'show', ['id' => $id], '<button class="btn btn-secondary">' . ($b['status'] ? 'Hide' : 'Show') . '</button>', $b['status'] ? 'Hide ' . $b['title'] . '?' : '') . '</div></section>';
}

function library_student_page(PDO $pdo, array $viewer, array $s): string
{
    $id = (int) $s['id'];
    $self = sp_h($viewer['self']);
    $lent = library_loans($pdo, "l.student_id = ? AND l.status = 'out'", [$id], 'l.due_on, l.id');
    $asked = library_loans($pdo, "l.student_id = ? AND l.status = 'asked'", [$id], 'l.asked_at, l.id');
    $past = library_loans($pdo, "l.student_id = ? AND l.status = 'returned'", [$id], 'l.returned_on DESC, l.id DESC', 50);
    $out = '<div class="phead"><div><h1 class="page-title">' . sp_h($s['name']) . '</h1><p>' . sp_h(implode(' · ', array_filter([$s['class'], $s['admission_no']]))) . '</p></div><div class="phead-actions"><a class="btn btn-secondary" href="' . $self . '">All books</a>'
        . ((int) $s['status'] === 1 ? '<a class="btn btn-primary" href="' . $self . '?lend=1&amp;student=' . $id . '">Lend a book</a>' : '') . '</div></div>'
        . '<section class="block"><header class="block-head"><h2>Has now</h2></header>' . ($lent ? implode('', array_map(static fn($l) => library_out_row($viewer, $l, 'book'), $lent)) : ui_empty('No books at the moment', '', 'book')) . '</section>';
    if ($asked) {
        $out .= '<section class="block"><header class="block-head"><h2>Asked for</h2></header>' . implode('', array_map(static fn($l) => library_asked_row($viewer, $l), $asked)) . '</section>';
    }
    if ($past) {
        $out .= '<section class="block"><header class="block-head"><h2>Returned</h2></header><ul class="rows">';
        foreach ($past as $l) {
            $out .= '<li><span class="row-main"><strong>' . sp_h($l['title']) . '</strong><small>Lent ' . date('j M Y', strtotime((string) $l['borrowed_on'])) . '</small></span><small class="text-muted">' . date('j M Y', strtotime((string) $l['returned_on'])) . '</small></li>';
        }
        $out .= '</ul></section>';
    }
    return $out;
}

function library_lend_page(PDO $pdo, array $viewer): string
{
    $b = library_book($pdo, life_id($_GET, 'book'));
    $b = $b && $b['status'] ? $b : null;
    $s = library_student($pdo, life_id($_GET, 'student'));
    $s = $s && (int) $s['status'] === 1 ? $s : null;
    $box = static fn(string $of, string $label, string $hint, ?array $now, string $name) => '<div class="form-group" data-find="' . $of . '"><label for="find-' . $of . '">' . $label . '</label><input class="form-control" type="search" id="find-' . $of . '" maxlength="80" placeholder="' . $hint . '" value="' . sp_h($name) . '" aria-controls="found-' . $of . '">'
        . '<input type="hidden" name="' . $of . '" value="' . (int) ($now['id'] ?? 0) . '"><div class="life-found" id="found-' . $of . '" aria-live="polite"></div></div>';
    $GLOBALS['spScripts'] = ($GLOBALS['spScripts'] ?? '') . <<<'JS'
<script>
document.querySelectorAll('[data-find]').forEach(function (box) {
  var of = box.dataset.find, input = box.querySelector('input[type=search]'), id = box.querySelector('input[type=hidden]'), list = box.querySelector('.life-found'), wait, asked = 0;
  function check() { input.setCustomValidity(+id.value ? '' : 'Search, then choose one from the list.'); }
  function say(t) { list.textContent = ''; var p = document.createElement('p'); p.textContent = t; list.appendChild(p); }
  input.addEventListener('input', function () {
    id.value = 0; check(); clearTimeout(wait);
    var q = input.value.trim(), n = ++asked;
    if (q.length < 2) { list.textContent = ''; return; }
    wait = setTimeout(function () {
      fetch('?find=' + encodeURIComponent(q) + '&of=' + of, {credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}}).then(function (r) { if (!r.ok) { throw r; } return r.json(); }).then(function (rows) {
        if (n !== asked) { return; }
        if (!rows.length) { say('Nothing found.'); return; }
        list.textContent = '';
        rows.forEach(function (x) {
          var b = document.createElement('button'), s = document.createElement('small');
          b.type = 'button'; b.textContent = x.name; s.textContent = x.sub; b.appendChild(s);
          b.addEventListener('click', function () { asked++; id.value = x.id; input.value = x.name + (x.sub ? ' (' + x.sub + ')' : ''); list.textContent = ''; check(); });
          list.appendChild(b);
        });
      }).catch(function () { if (n === asked) { say('The search did not work. Please try again.'); } });
    }, 250);
  });
  input.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !+id.value) { e.preventDefault(); var first = list.querySelector('button'); if (first) { first.click(); } } });
  check();
});
</script>
JS;
    return '<div class="phead"><div><h1 class="page-title">Lend a book</h1></div></div><section class="block"><div class="block-body pt-4">'
        . life_form('lend', [], library_back_field() . $box('student', 'Student', 'Name or admission number', $s, $s ? $s['name'] . ' (' . $s['class'] . ')' : '') . $box('book', 'Book', 'Title, author or ISBN', $b, $b ? $b['title'] : '')
            . '<div class="form-group" style="max-width:16rem"><label for="due">Return date</label><input class="form-control" type="date" id="due" name="due" required min="' . date('Y-m-d') . '" value="' . date('Y-m-d', strtotime('+' . LIFE_LOAN_DAYS . ' days')) . '"></div>'
            . '<div class="form-actions"><a class="btn btn-secondary" href="' . sp_h($viewer['self']) . '">Cancel</a><button class="btn btn-primary">Lend it</button></div>', '', 'd-block') . '</div></section>';
}

function library_form(PDO $pdo, array $viewer, ?array $b): string
{
    $v = $b ?? ['id' => 0, 'title' => '', 'author' => '', 'category' => '', 'isbn' => '', 'shelf' => '', 'about' => '', 'copies' => 1];
    $typed = $_SESSION['library_typed'] ?? null;
    unset($_SESSION['library_typed']);
    if (is_array($typed) && $typed['at'] > time() - 300) {
        foreach (['title', 'author', 'category', 'isbn', 'shelf', 'about', 'copies'] as $k) {
            $v[$k] = is_string($typed[$k] ?? null) ? $typed[$k] : $v[$k];
        }
    }
    $f = static fn(string $k, string $label, int $max, string $attr = '') => '<div class="form-group col-md-6"><label for="' . $k . '">' . $label . '</label><input class="form-control" id="' . $k . '" name="' . $k . '" maxlength="' . $max . '" value="' . sp_h($v[$k]) . '"' . $attr . '></div>';
    $kinds = implode('', array_map(static fn($c) => '<option>' . sp_h($c) . '</option>', life_categories($pdo)));
    return '<div class="phead"><div><h1 class="page-title">' . ($b ? 'Edit the book' : 'Add a book') . '</h1></div></div><section class="block"><div class="block-body pt-4">'
        . life_form('save', ['id' => (int) $v['id']], '<div class="form-row">' . $f('title', 'Title', 255, ' required') . $f('author', 'Author', 200) . $f('category', 'Kind', 80, ' list="kinds" placeholder="For example Novels"') . $f('isbn', 'ISBN (may be empty)', 20) . $f('shelf', 'Shelf', 40)
            . $f('copies', 'Copies the school has', 5, ' type="number" inputmode="numeric" min="' . ($b && (int) $b['copies'] === 0 ? 0 : 1) . '" max="10000" required') . '</div><datalist id="kinds">' . $kinds . '</datalist><div class="form-group"><label for="about">About the book (may be empty)</label><textarea class="form-control" id="about" name="about" maxlength="3000" rows="3">' . sp_h($v['about']) . '</textarea></div>'
            . '<div class="form-actions"><a class="btn btn-secondary" href="' . sp_h($viewer['self'] . ($b ? '?book=' . (int) $b['id'] : '')) . '">Cancel</a>' . ($b ? '' : '<button class="btn btn-secondary" name="another" value="1">Save and add</button>') . '<button class="btn btn-primary">Save</button></div>', '', 'd-block') . '</div></section>';
}

function library_import_page(array $viewer): string
{
    $self = sp_h($viewer['self']);
    $kept = $_SESSION['library_import'] ?? null;
    $out = '<div class="phead"><div><h1 class="page-title">Import books</h1><p>Bring in a list from Excel. You see every book before it is added.</p></div><div class="phead-actions"><a class="btn btn-secondary" href="' . $self . '">All books</a></div></div>';
    if (!is_array($kept) || $kept['at'] < time() - 3600) {
        unset($_SESSION['library_import']);
        return $out . '<section class="block"><header class="block-head"><h2>Choose the file</h2><a href="' . $self . '?example=1">Example file</a></header><div class="block-body"><p>A .csv or .xlsx file with one book on each line. The first line names the columns: Title, Author, Kind, ISBN, Shelf, Copies, About. Only Title is needed.</p>'
            . '<form method="post" enctype="multipart/form-data">' . sp_token() . '<input type="hidden" name="do" value="read_file"><input type="hidden" name="back" value="import=1"><div class="form-group" style="max-width:30rem"><label for="file">File</label><input class="form-control" type="file" id="file" name="file" accept=".csv,.xlsx" required></div><button class="btn btn-primary">Check the file</button></form></div></section>';
    }
    $n = count($kept['good']);
    $out .= '<section class="block"><header class="block-head"><h2>' . ($n ? life_n($n, 'book') . ' ready to add' : 'Nothing to add') . '</h2><p>' . sp_h($kept['file']) . '</p></header><div class="block-body btn-row">'
        . ($n ? life_form('import', [], '<button class="btn btn-primary">Add ' . life_n($n, 'book') . '</button>') : '') . life_form('import_stop', [], '<button class="btn btn-secondary">Choose another file</button>') . '</div>';
    if ($n) {
        $out .= '<ul class="rows">';
        foreach (array_slice($kept['good'], 0, 200) as $b) {
            $out .= '<li><span class="row-main"><strong>' . sp_h($b['title']) . '</strong><small>' . sp_h(implode(' · ', array_filter([$b['author'], $b['category'], $b['shelf'] !== '' ? 'Shelf ' . $b['shelf'] : '', $b['isbn'] !== '' ? 'ISBN ' . $b['isbn'] : '']))) . '</small>'
                . ($b['odd'] ? '<small class="text-warning">The ISBN could not be read and is left out.</small>' : '') . '</span><span class="row-end">' . life_n($b['copies'], 'copy', 'copies') . '</span></li>';
        }
        $out .= '</ul>' . ($n > 200 ? '<p class="text-muted life-in pt-3 border-top">and ' . ($n - 200) . ' more</p>' : '');
    }
    $out .= '</section>';
    if ($kept['bad']) {
        $m = count($kept['bad']);
        $out .= '<section class="block"><header class="block-head"><h2>' . life_n($m, 'line') . ' left out</h2></header><ul class="rows">';
        foreach (array_slice($kept['bad'], 0, 200) as [$line, $title, $why]) {
            $out .= '<li><span class="row-main"><strong>' . sp_h($title !== '' ? $title : 'Line ' . $line) . '</strong><small>Line ' . (int) $line . ' · ' . sp_h($why) . '</small></span></li>';
        }
        $out .= '</ul>' . ($m > 200 ? '<p class="text-muted life-in pt-3 border-top">and ' . ($m - 200) . ' more</p>' : '') . '</section>';
    }
    return $out;
}
