<?php
// Support tickets shared by the parent portal (where parents open them) and
// the super-admin Messages module (where the school answers them).
//
// support_tickets           one row per request
// support_ticket_replies    the conversation, oldest first
//
// Tables are created on first use as well as by the migration, so the
// feature works the moment the code is deployed.
declare(strict_types=1);

require_once __DIR__ . '/table-make.php';

const TICKET_STATUSES = [
    'open'        => ['Open', 'warning'],
    'in_progress' => ['In progress', 'info'],
    'resolved'    => ['Resolved', 'success'],
    'closed'      => ['Closed', 'secondary'],
];
const TICKET_CATEGORIES = [
    'general'   => 'General question',
    'fees'      => 'Fees & payments',
    'results'   => 'Results & report cards',
    'admission' => 'Admissions',
    'services'  => 'Transport, meals & services',
    'portal'    => 'Problem with this portal',
    'other'     => 'Something else',
    'whatsapp'  => 'WhatsApp message',   // made by the WhatsApp webhook, not offered to parents
];
const TICKET_PRIORITIES = ['low' => 'Low', 'normal' => 'Normal', 'high' => 'Urgent'];

function tickets_ensure_tables(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    table_make($pdo, "CREATE TABLE IF NOT EXISTS support_tickets (
        id INT NOT NULL AUTO_INCREMENT,
        requester_type ENUM('parent','staff') NOT NULL DEFAULT 'parent',
        requester_id INT NOT NULL,
        subject VARCHAR(160) NOT NULL,
        category VARCHAR(30) NOT NULL DEFAULT 'general',
        priority ENUM('low','normal','high') NOT NULL DEFAULT 'normal',
        status ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
        last_reply_by ENUM('requester','school') NOT NULL DEFAULT 'requester',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_requester (requester_type, requester_id),
        KEY idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    table_make($pdo, "CREATE TABLE IF NOT EXISTS support_ticket_replies (
        id INT NOT NULL AUTO_INCREMENT,
        ticket_id INT NOT NULL,
        author_type ENUM('parent','staff','school') NOT NULL,
        author_id INT NOT NULL,
        author_name VARCHAR(160) NOT NULL DEFAULT '',
        body TEXT NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_ticket (ticket_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    $done = true;
}

function ticket_ref(int $id): string
{
    return 'T-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

function ticket_status_badge(string $status): string
{
    [$label, $class] = TICKET_STATUSES[$status] ?? [ucfirst($status), 'light'];
    return '<span class="badge badge-' . $class . '">' . htmlspecialchars($label) . '</span>';
}

/** Clean user text: trim, drop control characters, cap the length. */
function ticket_clean(string $s, int $max, bool $multiline = false): string
{
    $s = preg_replace($multiline ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', '', trim($s)) ?? '';
    return mb_substr($s, 0, $max);
}

function ticket_get(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare("SELECT t.*,
            CASE WHEN t.requester_type = 'parent' THEN TRIM(CONCAT(p.firstName, ' ', COALESCE(p.lastName, '')))
                 ELSE TRIM(CONCAT(s.first_name, ' ', s.last_name)) END AS requester_name,
            CASE WHEN t.requester_type = 'parent' THEN p.email ELSE s.email END AS requester_email,
            CASE WHEN t.requester_type = 'parent' THEN p.phoneNumber ELSE s.mobile_number END AS requester_phone
        FROM support_tickets t
        LEFT JOIN parents p ON t.requester_type = 'parent' AND p.id = t.requester_id
        LEFT JOIN staffs s ON t.requester_type = 'staff' AND s.id = t.requester_id
        WHERE t.id = ?");
    $st->execute([$id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function ticket_replies(PDO $pdo, int $ticketId): array
{
    $st = $pdo->prepare('SELECT * FROM support_ticket_replies WHERE ticket_id = ? ORDER BY id');
    $st->execute([$ticketId]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** Send a short plain-text email; never fails the request. */
function ticket_mail(array $SCH, array $to, string $subject, string $body, string $replyTo = ''): void
{
    $to = array_values(array_filter($to, fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
    if (!$to) {
        return;
    }
    $headers = 'From: ' . $SCH['mail_from'] . "\r\n"
        . ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? 'Reply-To: ' . $replyTo . "\r\n" : '')
        . "Content-Type: text/plain; charset=UTF-8\r\n";
    try {
        app_mail(implode(', ', $to), '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    } catch (Throwable $e) {
        error_log('mail failed: ' . $e->getMessage());
    }
}

/**
 * Where the person who asked reads the answer: ['label' => "the parent portal", 'url' => '' or full address].
 * A teacher's request lives in the staff portal, an admin's in the admin portal.
 */
function ticket_asker_portal(PDO $pdo, array $SCH, array $ticket): array
{
    $id = (int) $ticket['id'];
    if ($ticket['requester_type'] !== 'staff') {
        $u = rtrim((string) ($SCH['parent_portal_url'] ?? ''), '/');
        return ['label' => 'the parent portal', 'url' => $u !== '' ? $u . '/dashboard/support.php?id=' . $id : ''];
    }
    $st = $pdo->prepare('SELECT admin FROM staffs WHERE id = ?');
    $st->execute([(int) $ticket['requester_id']]);
    $admin = (int) $st->fetchColumn() === 1;
    $u = rtrim((string) ($SCH['site_url'] ?? ''), '/');
    return ['label' => $admin ? 'the admin portal' : 'the staff portal',
        'url' => $u !== '' ? $u . ($admin ? '/admin/profile/support.php?id=' : '/staffs/academics/support.php?id=') . $id : ''];
}

/** Staff follow their requests through their inbox (and its bell): put the news there, and $title and $text on their phone. Never fails the request. */
function ticket_staff_inbox(PDO $pdo, array $ticket, string $subject, string $body, string $title, string $text): void
{
    if ($ticket['requester_type'] !== 'staff') {
        return;
    }
    try {
        $pdo->prepare('INSERT INTO staff_messages (staff_id, subject, message, email_attempted, email_sent) VALUES (?, ?, ?, 0, 0)')
            ->execute([(int) $ticket['requester_id'], mb_substr($subject, 0, 255), $body]);
        require_once __DIR__ . '/push.php';
        push_staff_inbox($pdo, [$ticket['requester_id']], 'help_answer', $title, $text);
    } catch (PDOException $e) {
        error_log('ticket_staff_inbox: ' . $e->getMessage());
    }
}
