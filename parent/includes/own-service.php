<?php
// School services a parent takes for a child (breakfast, lunch, shuttle, IEP, shadow teacher):
// the words, the pop-up that asks before subscribing, and the message after it. The five list
// pages and their subscribe pages share these. Prices and saving stay in includes/service-plans.php.
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/service-plans.php';
require_once __DIR__ . '/../../includes/service-pay.php';

if (!function_exists('parent_service')) {
    /** name: page title. about: one line under it. thing: how it reads in a sentence. take: "None of your children ... this term". */
    function parent_service(string $kind): array
    {
        return [
            'breakfast' => ['name' => 'Breakfast', 'about' => 'Breakfast at school for your children this term.', 'thing' => 'breakfast', 'take' => 'take breakfast', 'icon' => 'coffee'],
            'lunch' => ['name' => 'Lunch', 'about' => 'Lunch at school for your children this term.', 'thing' => 'lunch', 'take' => 'take lunch', 'icon' => 'sun'],
            'shuttle' => ['name' => 'School shuttle', 'about' => 'The school bus that brings your child to school or takes them home.', 'thing' => 'the school shuttle', 'take' => 'use the shuttle', 'icon' => 'truck'],
            'iep' => ['name' => 'Learning support plan (IEP)', 'about' => 'A learning plan made for one child who needs extra support.', 'thing' => 'a learning support plan', 'take' => 'have a learning support plan', 'icon' => 'star'],
            'shadow' => ['name' => 'Support teacher (Shadow)', 'about' => 'A teacher who stays with one child in class and helps them.', 'thing' => 'a support teacher', 'take' => 'have a support teacher', 'icon' => 'user-check'],
        ][$kind];
    }

    /** Keep a message for the list page and go there, so that a refresh never sends the form again. */
    function parent_service_back(string $kind, bool $ok, string $text, int $studentId = 0, bool $howToPay = false): void
    {
        $kept = $_SESSION['service_flash'] ?? null;
        // A second tap on Subscribe arrives after the first one was saved: the parent still sees that it was.
        if ($ok || !$kept || !$kept['ok'] || $kept['kind'] !== $kind || $kept['student'] !== $studentId || time() - $kept['at'] > 10) {
            $_SESSION['service_flash'] = ['kind' => $kind, 'ok' => $ok, 'text' => $text, 'student' => $studentId, 'pay' => $howToPay, 'at' => time()];
        }
        header('Location: ' . $kind . '.php', true, 303);
        exit;
    }

    /** After the price was agreed and saved ($saved), or was already there. */
    function parent_service_result(PDO $pdo, string $kind, int $studentId, bool $saved, string $session, int $term): void
    {
        $st = $pdo->prepare("SELECT TRIM(CONCAT(firstName, ' ', lastName)) FROM students WHERE id = ?");
        $st->execute([$studentId]);
        $name = (string) $st->fetchColumn();
        if (!$saved) {
            parent_service_back($kind, false, "$name already has " . parent_service($kind)['thing'] . '. Nothing was added.', $studentId, true);
        }
        parent_service_tell_office($pdo, $kind, $name, $session, $term);
        $mine = array_filter(service_charges($pdo, ['students' => [$studentId], 'session' => $session, 'term' => $term]), fn($c) => $c['kind'] === $kind);
        $new = end($mine); // rows come in the order they were saved
        parent_service_back($kind, true, "$name now has " . parent_service($kind)['thing']
            . ($new && $new['plan'] !== '' ? ' (' . $new['plan'] . ')' : '') . '.'
            . ($new && $new['owed'] > 0 ? ' Please pay ₦' . number_format($new['owed'], 2) . '.' : ''), $studentId, true);
    }

    /** A new sign-up, for the super admins. One line for each service, however many sign up. */
    function parent_service_tell_office(PDO $pdo, string $kind, string $child, string $session, int $term): void
    {
        require_once __DIR__ . '/../../includes/notices.php';
        try {
            $st = $pdo->prepare('SELECT COUNT(*) FROM `' . $kind . "_members` m INNER JOIN students s ON s.id = m.student_id AND s.status = 1 WHERE m.session = ? AND m.term = ? AND m.status = 'Unpaid'");
            $st->execute([$session, $term]);
            $n = (int) $st->fetchColumn();
            // A learning support plan or support teacher says something about the child: open the page to see who.
            $text = in_array($kind, ['iep', 'shadow'], true) ? 'A parent signed a child up for a school service.' : $child . ' was signed up for ' . parent_service($kind)['thing'] . '.';
            notice_owners($pdo, 'service_new', 'New service request', [$text . ($n > 1 ? ' ' . $n . ' sign-ups this term are not paid yet.' : ''), 'A parent signed a child up for a school service.'],
                'administration/' . $kind . '-membership.php', $kind);
        } catch (Throwable $e) {
            error_log('parent_service_tell_office: ' . $e->getMessage());
        }
    }

    /** The message kept by parent_service_back(), shown once. */
    function parent_service_flash(string $kind): string
    {
        $f = $_SESSION['service_flash'] ?? null;
        if (!$f || $f['kind'] !== $kind) {
            return '';
        }
        unset($_SESSION['service_flash']);
        return '<div class="alert alert-' . ($f['ok'] ? 'success' : 'warning') . '" role="status">' . ui_e($f['text'])
            . ($f['pay'] ? ' <a href="invoice.php?child=' . (int) $f['student'] . '">See how to pay</a>' : '') . '</div>';
    }

    /** The heading of a list page, with its Subscribe button and any message. */
    function parent_service_head(string $kind): string
    {
        $s = parent_service($kind);
        return '<div class="phead"><div><h1 class="page-title">' . ui_e($s['name']) . '</h1><p>' . ui_e($s['about']) . '</p></div>'
            . '<div class="phead-actions"><a class="btn btn-primary" href="subscribe-' . $kind . '.php"><i class="fe fe-plus" aria-hidden="true"></i> Subscribe</a></div></div>'
            . parent_service_flash($kind);
    }

    function parent_service_empty(string $kind): string
    {
        $s = parent_service($kind);
        return '<section class="block">' . ui_empty('None of your children ' . $s['take'] . ' this term', 'Tap Subscribe to choose a child and see the price. You pay after that.', $s['icon'],
            '<a class="btn btn-primary" href="subscribe-' . $kind . '.php">Subscribe</a>') . '</section>';
    }

    function parent_service_badge(string $status): string
    {
        $tone = strncasecmp($status, 'Paid', 4) === 0 ? 'success' : ($status === 'Unpaid' ? 'danger' : 'warning');
        return '<span class="badge badge-' . $tone . '">' . ui_e($status) . '</span>';
    }

    /** The child's name cell. On a phone the closed card shows the name and the status in colour. */
    function parent_service_child(string $name, string $status): string
    {
        return '<td>' . ui_e($name) . ' <span class="d-md-none">' . parent_service_badge($status) . '</span></td>';
    }

    /** The status cell, with the way to pay while something is owed, and the receipt. $row: the subscription (id, fee, paid_amount, status). */
    function parent_service_status(string $status, int $studentId, string $kind = '', array $row = []): string
    {
        $now = $row ? service_state($row) : ['paid' => 0.0, 'owed' => $status === 'Unpaid' ? 1.0 : 0.0];
        return '<td>' . ($now['paid'] > 0 && $now['owed'] > 0 ? '<small class="d-block mb-1">' . ui_e(fee_money($now['paid']) . ' paid, ' . fee_money($now['owed']) . ' to pay') . '</small>' : '')
            . '<div class="btn-row align-items-center">' . parent_service_badge($status)
            . ($now['owed'] > 0 || $status === 'Unpaid' ? '<a class="btn btn-sm btn-outline-primary" href="invoice.php?child=' . $studentId . '">How to pay</a>' : '')
            . ($now['paid'] > 0 ? '<a class="btn btn-sm btn-outline-primary" href="service-receipt.php?kind=' . $kind . '&amp;id=' . (int) $row['id'] . '" target="_blank" rel="noopener">Receipt</a>' : '')
            . '</div></td>';
    }

    /**
     * The pop-up of a subscribe page: the price, and a clear way out, before anything is saved.
     * $fields are the hidden fields the page's script fills in and the list page reads.
     */
    function parent_service_sheet(string $kind, array $fields): string
    {
        global $SCH;
        $s = parent_service($kind);
        $out = '<div class="modal fade" id="successModal" tabindex="-1" role="dialog" aria-labelledby="successModalTitle" aria-hidden="true">'
            . '<div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content"><div class="modal-header">'
            . '<h5 class="modal-title" id="successModalTitle">' . ui_e($s['name']) . '</h5>'
            . '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>'
            . '<form id="proceed-new" method="POST" action="' . $kind . '.php"><input type="hidden" name="csrf_token" value="' . ui_e($_SESSION['csrf_token'] ?? '') . '">'
            . '<div class="modal-body"><span class="stat-label">Price for <span id="student_name"></span></span>'
            . '<strong class="stat-value" id="amount"></strong>'
            . '<p class="mt-3 mb-0">Nothing is saved until you tap Subscribe. You can pay after subscribing, ' . (!empty($SCH['bank_set']) ? 'to ' : 'into ') . ui_e($SCH['bank_sentence']) . '.</p></div>';
        foreach ($fields as $f) {
            $out .= '<input type="hidden" name="' . $f . '" id="' . $f . '" required>';
        }
        return $out . '<div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>'
            . '<button type="submit" class="btn btn-primary">Subscribe</button></div></form></div></div></div>';
    }
}
