<?php
/**
 * The bell panel for people who work at the school (staff and admin portals): the latest
 * messages the school sent them and what is new (includes/notices.php). Opening it marks them as read.
 */
require_once __DIR__ . '/notices.php';

if (!function_exists('staff_bell_html')) {
    /** Messages of the school as lines: in the bell and on the notifications page. $openUrl: page that shows one message, ending in "id=". */
    function staff_bell_rows(array $msgs, string $openUrl): string
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $list = '';
        foreach ($msgs as $m) {
            $list .= '<a class="list-group-item list-group-item-action bg-transparent" href="' . $h($openUrl . (int) $m['id']) . '"><div class="d-flex" style="gap:.75rem">'
                . '<span class="row-ico' . ($m['is_read'] ? '' : ' is-accent') . '"><i class="fe fe-mail" aria-hidden="true"></i></span><div class="row-main">'
                . '<strong>' . $h($m['subject']) . '</strong><small>' . $h(mb_strimwidth(trim((string) preg_replace('/\s+/', ' ', (string) $m['message'])), 0, 140, '…')) . '</small>'
                . '<small>' . $h(date('j M Y, g:ia', strtotime((string) $m['created_at']))) . '</small></div></div></a>';
        }
        return $list;
    }

    /** The bell's messages for the notifications page, also those read already (opening the bell marks them as read). */
    function staff_message_rows(PDO $pdo, int $staffId, string $openUrl): string
    {
        try {
            $st = $pdo->prepare('SELECT id, subject, message, is_read, created_at FROM staff_messages WHERE staff_id = ? ORDER BY created_at DESC, id DESC LIMIT 8');
            $st->execute([$staffId]);
            return staff_bell_rows($st->fetchAll(PDO::FETCH_ASSOC), $openUrl);
        } catch (Throwable $e) {
            error_log('staff bell: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * @param string $openUrl page that shows one message, ending in "id="
     * @param string $allUrl  page with every message
     * @param string $readUrl address that marks everything as read
     */
    function staff_bell_html($pdo, int $staffId, string $openUrl, string $allUrl, string $readUrl): string
    {
        $h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $msgs = [];
        $unread = 0;
        if ($pdo instanceof PDO && $staffId > 0) {
            try {
                $st = $pdo->prepare('SELECT id, subject, message, is_read, created_at FROM staff_messages WHERE staff_id = ? ORDER BY created_at DESC, id DESC LIMIT 8');
                $st->execute([$staffId]);
                $msgs = $st->fetchAll(PDO::FETCH_ASSOC);
                $st = $pdo->prepare('SELECT COUNT(*) FROM staff_messages WHERE staff_id = ? AND is_read = 0');
                $st->execute([$staffId]);
                $unread = (int) $st->fetchColumn();
            } catch (Throwable $e) {
                error_log('staff bell: ' . $e->getMessage());
            }
        }
        $portal = ui_here()['portal'];
        $list = notice_bell_rows($pdo, $portal, $staffId);
        $unread += $pdo instanceof PDO ? count(notice_unread($pdo, $portal, $staffId)) : 0;
        $list .= staff_bell_rows($msgs, $openUrl);
        if ($list === '') {
            $list = '<div class="empty"><span class="empty-ico"><i class="fe fe-bell" aria-hidden="true"></i></span><h3>You\'re all caught up</h3><p>Messages from the school will show here.</p></div>';
        }
        return '<div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="staffNotifLabel" aria-hidden="true"'
            . ' data-unread="' . $unread . '" data-read-url="' . $h($readUrl) . '" data-token="' . $h($_SESSION['csrf_token'] ?? '') . '">'
            . '<div class="modal-dialog modal-sm" role="document"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="staffNotifLabel">Notifications</h5>'
            . '<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>'
            . '<div class="modal-body"><div class="list-group list-group-flush my-n3">' . $list . '</div></div>'
            . '<div class="modal-footer"><a href="' . $h($allUrl) . '" class="btn btn-secondary btn-block">See all messages</a><a href="' . $h(ui_here()['prefix'] . notice_page($portal)) . '" class="btn btn-link btn-block">All notifications</a></div></div></div></div>';
    }
}
