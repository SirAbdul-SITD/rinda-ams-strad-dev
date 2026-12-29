<?php
// Settings > Promotions: how long after a promotion it can be undone. The rule itself is in includes/promotion-undo.php.
declare(strict_types=1);

$pageTitle  = 'Promotions';
$activePage = 'promotion-settings';

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/activity-log.php';
require_once __DIR__ . '/../../includes/promotion-undo.php';

$csrf = $_SESSION['csrf_token'];
$words = static fn(int $d): string => $d ? 'For ' . $d . ' days' : 'No limit';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = static function (string $type, string $msg): void {
        $_SESSION['promotion_settings_flash'] = [$type, $msg];
        header('Location: promotions.php');
        exit;
    };
    $text = static fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    if (!hash_equals($csrf, $text('csrf_token'))) {
        $back('danger', 'Your session expired. Please try again.');
    }
    if (!ctype_digit($text('days')) || !in_array((int) $text('days'), PROMOTION_UNDO_DAYS, true)) {
        $back('danger', 'Choose one of the answers.');
    }
    $days = (int) $text('days');
    try {
        if (!promotion_undo_set($pdo, $days, (int) $text('was'))) {
            $back('warning', 'Not saved. Somebody else has changed this since you opened the page. This is how it is now.');
        }
        if ($days !== (int) $text('was')) {
            activity_log($pdo, 'super-admin', (int) $user_id, (string) $full_name, 'Promotion settings changed', 'settings/promotions.php', 'A promotion can be undone: ' . lcfirst($words($days)));
        }
        $back('success', $days ? "Saved. A promotion can be undone for $days days after it was made." : 'Saved. The latest promotion can be undone at any time.');
    } catch (PDOException $e) {
        error_log('promotion settings: ' . $e->getMessage());
        $back('danger', 'Could not save. Please try again.');
    }
}

$flash = $_SESSION['promotion_settings_flash'] ?? null;
unset($_SESSION['promotion_settings_flash']);
$now = promotion_undo_days($pdo);
require_once __DIR__ . '/../includes/head.php';
rinda_ui_top();
rinda_ui_menu();
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="phead"><div><h1 class="page-title">Promotions</h1><p>How long the latest promotion can be undone.</p></div></div>
    <?php if ($flash): ?><div class="alert alert-<?= htmlspecialchars($flash[0]) ?>" role="status"><?= htmlspecialchars($flash[1]) ?></div><?php endif; ?>
    <section class="block">
      <header class="block-head"><h2>Undo of a promotion</h2></header>
      <div class="block-body">
        <p>Undo puts all students back in their old class. That is right on the day itself. Weeks later there are marks, attendance and invoices in the new classes, and those do not move back. Promote Students always shows how many there are before it undoes anything.</p>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
          <input type="hidden" name="was" value="<?= $now ?>">
          <fieldset class="mb-3">
            <legend class="h6">A promotion can be undone</legend>
            <?php foreach (in_array($now, PROMOTION_UNDO_DAYS, true) ? PROMOTION_UNDO_DAYS : array_merge(PROMOTION_UNDO_DAYS, [$now]) as $d): ?>
            <div class="custom-control custom-radio" style="min-height:44px;padding-top:.6rem">
              <input type="radio" class="custom-control-input" id="days<?= $d ?>" name="days" value="<?= $d ?>"<?= $d === $now ? ' checked' : '' ?>>
              <label class="custom-control-label" for="days<?= $d ?>"><?= $words($d) ?><?= $d === 14 ? ' <span class="text-muted">(suggested)</span>' : '' ?><?= $d === 0 ? ' <span class="text-muted">(how it was until now)</span>' : '' ?></label>
            </div>
            <?php endforeach; ?>
          </fieldset>
          <button type="submit" class="btn btn-primary">Save</button>
        </form>
      </div>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';
