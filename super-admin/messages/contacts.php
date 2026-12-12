<?php
// Messages > Contacts: parents, teachers, staff or students, searchable, with a
// link to each person's record and "Send message". The four *-contacts.php pages
// set $contactsAudience and include this file.
declare(strict_types=1);

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/messaging.php';

$audience = $contactsAudience ?? (string) ($_GET['to'] ?? 'parents');
if (!isset(MESSAGE_AUDIENCES[$audience])) {
    $audience = 'parents';
}
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$search = trim((string) ($_GET['search'] ?? ''));
$per = 24;
$page = max(1, (int) ($_GET['page'] ?? 1));
$like = '%' . addcslashes($search, '%_\\') . '%';

switch ($audience) {
    case 'parents':
        $from = 'FROM parents x WHERE x.status = 1';
        $match = ['x.firstName', 'x.lastName', "CONCAT(x.firstName, ' ', x.lastName)", 'x.email', 'x.phoneNumber', 'x.occupation'];
        $select = "SELECT x.id, CONCAT(x.firstName, ' ', x.lastName) AS name, x.email, x.phoneNumber AS phone, x.occupation AS extra,
                   (SELECT COUNT(*) FROM parent_student ps WHERE ps.parent_id = x.id AND ps.status = 1) AS kids";
        $order = 'x.firstName, x.lastName';
        break;
    case 'students':
        $from = 'FROM students x LEFT JOIN classes c ON c.id = x.class_id WHERE x.status = 1';
        $match = ['x.firstName', 'x.lastName', "CONCAT(x.firstName, ' ', x.lastName)", 'x.admission_no', 'x.email', 'c.class'];
        $select = "SELECT x.id, CONCAT(x.firstName, ' ', x.lastName) AS name, x.email, x.phoneNumber AS phone, x.admission_no, c.class AS extra";
        $order = 'x.firstName, x.lastName';
        break;
    default: // teachers, staff
        $cond = message_teacher_condition();
        $from = 'FROM staffs s LEFT JOIN designations d ON d.id = s.designation_id WHERE s.status = 1 AND '
            . ($audience === 'teachers' ? $cond : "NOT $cond");
        $match = ['s.first_name', 's.last_name', "CONCAT(s.first_name, ' ', s.last_name)", 's.email', 's.mobile_number', 'd.designation'];
        $select = "SELECT s.id, CONCAT(s.first_name, ' ', s.last_name) AS name, s.email, s.mobile_number AS phone, d.designation AS extra";
        $order = 's.first_name, s.last_name';
}
$where = '';
$args = [];
if ($search !== '') {
    $where = ' AND (' . implode(' OR ', array_map(fn($c) => "$c LIKE ?", $match)) . ')';
    $args = array_fill(0, count($match), $like);
}

$rows = [];
$total = 0;
$error = '';
try {
    $st = $pdo->prepare("SELECT COUNT(*) $from$where");
    $st->execute($args);
    $total = (int) $st->fetchColumn();
    $pages = max(1, (int) ceil($total / $per));
    $page = min($page, $pages);
    $st = $pdo->prepare("$select $from$where ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per));
    $st->execute($args);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('contacts.php: ' . $e->getMessage());
    $error = 'Could not load the contacts.';
    $pages = 1;
}
$profile = function (array $r) use ($audience, $h): string {
    return match ($audience) {
        'parents' => '../academics/parent.php?parent_id=' . (int) $r['id'],
        'students' => '../academics/student.php?admission_no=' . rawurlencode((string) $r['admission_no']),
        default => '../hr/staff.php?id=' . (int) $r['id'],
    };
};
$file = ['parents' => 'parent-contacts.php', 'teachers' => 'teacher-contacts.php', 'staff' => 'staff-contacts.php', 'students' => 'student-contacts.php'][$audience];

$pageTitle  = MESSAGE_AUDIENCES[$audience]['label'] . ' contacts';
$activePage = 'contacts';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/sidebar.php';
?>
<main role="main" class="main-content">
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-12 col-xl-10">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
          <h2 class="h4 mb-2 mr-3"><?= $h(MESSAGE_AUDIENCES[$audience]['label']) ?> contacts <small class="text-muted">(<?= $total ?>)</small></h2>
          <a href="compose.php?to=<?= $h($audience) ?>" class="btn btn-primary btn-sm mb-2"><span class="fe fe-send mr-1"></span> Message all <?= $h(strtolower(MESSAGE_AUDIENCES[$audience]['label'])) ?></a>
        </div>
        <form method="get" class="form-row mb-3" action="<?= $h($file) ?>">
          <div class="col-sm-8 col-md-6 mb-2">
            <input type="search" name="search" value="<?= $h($search) ?>" class="form-control form-control-sm" placeholder="Search by name, email, phone<?= $audience === 'students' ? ', admission number or class' : '' ?>" aria-label="Search contacts">
          </div>
          <div class="col-auto mb-2"><button class="btn btn-sm btn-outline-primary">Search</button>
            <?php if ($search !== ''): ?><a href="<?= $h($file) ?>" class="btn btn-sm btn-link">Clear</a><?php endif; ?></div>
        </form>
        <?php if ($error): ?><div class="alert alert-danger"><?= $h($error) ?></div><?php endif; ?>
        <div class="card shadow mb-4">
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead><tr><th>Name</th><th><?= $audience === 'parents' ? 'Occupation' : ($audience === 'students' ? 'Class' : 'Designation') ?></th><th>Email</th><th>Phone</th><th class="text-right">Actions</th></tr></thead>
              <tbody>
                <?php if (!$rows): ?>
                  <tr><td colspan="5" class="text-center text-muted py-4"><?= $search !== '' ? 'Nobody matches your search.' : 'No active contacts.' ?></td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                  <tr>
                    <td><strong><?= $h($r['name']) ?></strong>
                      <?php if ($audience === 'parents'): ?><small class="d-block text-muted"><?= (int) $r['kids'] ?> child<?= (int) $r['kids'] === 1 ? '' : 'ren' ?></small><?php endif; ?>
                      <?php if ($audience === 'students' && $r['admission_no']): ?><small class="d-block text-muted"><?= $h($r['admission_no']) ?></small><?php endif; ?>
                    </td>
                    <td class="small"><?= $h($r['extra'] ?: '—') ?></td>
                    <td class="small"><?= $r['email'] ? '<a href="mailto:' . $h($r['email']) . '">' . $h($r['email']) . '</a>' : '—' ?></td>
                    <td class="small text-nowrap"><?= $r['phone'] ? '<a href="tel:' . $h(preg_replace('/[^\d+]/', '', (string) $r['phone'])) . '">' . $h($r['phone']) . '</a>' : '—' ?></td>
                    <td class="text-right text-nowrap">
                      <a class="btn btn-sm btn-outline-secondary" href="<?= $h($profile($r)) ?>">Profile</a>
                      <a class="btn btn-sm btn-primary" href="compose.php?to=<?= $h($audience) ?>&amp;ids=<?= (int) $r['id'] ?>"><span class="fe fe-mail"></span> Send message</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php if ($pages > 1): ?>
          <nav aria-label="Pages"><ul class="pagination pagination-sm flex-wrap">
            <?php for ($i = max(1, $page - 4); $i <= min($pages, $page + 4); $i++): ?>
              <li class="page-item<?= $i === $page ? ' active' : '' ?>"><a class="page-link" href="<?= $h($file . '?' . http_build_query(['search' => $search, 'page' => $i])) ?>"><?= $i ?></a></li>
            <?php endfor; ?>
          </ul></nav>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../includes/foot.php';
