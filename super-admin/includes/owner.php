<?php
// The main super admin account(s): super_admin.type = 'super_admin'.
// Only these accounts may open the system pages (SMS & WhatsApp, AI drafting,
// Backup, Student photos, Database update), and they can't be disabled or have
// their password reset by anyone else. Other super admin accounts
// (type 'admin', 'Super Admin', ...) see those pages greyed out.
//
// The type is read from the database on every request, so changing it in the
// database takes effect on the next page load without signing in again.

/** Is this super_admin.type value the main account type? */
function sa_type_is_owner(?string $type): bool
{
    return strtolower(trim((string) $type)) === 'super_admin';
}

/** Is the given super_admin account (active) a main account? */
function sa_is_owner(PDO $pdo, int $accountId): bool
{
    static $cache = [];
    if ($accountId <= 0 || demo_active()) {
        return false;
    }
    if (!array_key_exists($accountId, $cache)) {
        try {
            $st = $pdo->prepare('SELECT type FROM super_admin WHERE id = ? AND status = 1');
            $st->execute([$accountId]);
            $cache[$accountId] = sa_type_is_owner($st->fetchColumn() ?: '');
        } catch (PDOException $e) {
            error_log('sa_is_owner: ' . $e->getMessage());
            $cache[$accountId] = false;
        }
    }
    return $cache[$accountId];
}

/** The pages only a main account may open (settings/<file>). */
function sa_owner_pages(): array
{
    return ['messaging.php', 'ai.php', 'backup.php', 'photos.php', 'db-update.php'];
}

/** Message shown wherever a restricted page or link appears. */
function sa_owner_only_text(): string
{
    return 'Only the main super admin account can open this.';
}
