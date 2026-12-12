<?php
// Academics > Staff: who works at the school. Read-only directory; each name opens staff.php.
// Salary, bank details and sign-in stay in the super-admin HR module.
require_once '../settings.php';
require_once __DIR__ . '/../../includes/staff-files.php';

$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$staff = $pdo->query("SELECT s.id, s.first_name, s.last_name, s.gender, s.email, s.mobile_number, s.status, s.profile_image,
        d.designation, dp.department
    FROM staffs s
    LEFT JOIN designations d ON d.id = s.designation_id
    LEFT JOIN departments dp ON dp.id = COALESCE(s.department_id, d.department_id)
    ORDER BY s.status DESC, s.first_name, s.last_name")->fetchAll(PDO::FETCH_ASSOC);
$active = count(array_filter($staff, fn($s) => (int) $s['status'] === 1));

$pageTitle = 'Staff - Academics';
$sidebarFile = __DIR__ . '/sidebar.php';
require __DIR__ . '/../includes/page-top.php';
?>
<div class="container-fluid">
  <div class="row justify-content-center">
    <div class="col-12">
      <div class="row align-items-center my-3">
        <div class="col">
          <h2 class="page-title mb-0">Staff</h2>
          <p class="text-muted mb-0"><?= $active ?> active<?= count($staff) > $active ? ' &middot; ' . (count($staff) - $active) . ' inactive' : '' ?></p>
        </div>
        <?php if (count($staff) > $active): ?>
        <div class="col-auto">
          <div class="custom-control custom-switch">
            <input type="checkbox" class="custom-control-input" id="showInactive">
            <label class="custom-control-label" for="showInactive">Show inactive</label>
          </div>
        </div>
        <?php endif; ?>
      </div>
      <div class="card shadow">
        <div class="card-body">
          <div class="table-responsive"><table class="table table-hover datatables" id="staffTable">
            <thead>
              <tr><th></th><th>Name</th><th>Designation</th><th>Department</th><th>Phone</th><th>Email</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php foreach ($staff as $s): $on = (int) $s['status'] === 1; ?>
                <tr data-active="<?= $on ? 1 : 0 ?>">
                  <td><a href="staff.php?id=<?= (int) $s['id'] ?>"><img src="<?= $h(staff_photo_src($s)) ?>" alt="" class="rounded-circle" style="width:32px;height:32px;object-fit:cover"></a></td>
                  <td><a href="staff.php?id=<?= (int) $s['id'] ?>"><strong><?= $h(trim($s['first_name'] . ' ' . $s['last_name'])) ?></strong></a></td>
                  <td><?= $h($s['designation'] ?? '') ?></td>
                  <td><?= $h($s['department'] ?? '') ?></td>
                  <td class="text-nowrap"><?= $h($s['mobile_number'] ?? '') ?></td>
                  <td class="text-break"><?= $h($s['email'] ?? '') ?></td>
                  <td><span class="badge badge-<?= $on ? 'success' : 'secondary' ?>"><?= $on ? 'Active' : 'Inactive' ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table></div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php
$extraScripts = <<<'JS'
<script src="../js/jquery.dataTables.min.js"></script>
<script src="../js/dataTables.bootstrap4.min.js"></script>
<script>
  $.fn.dataTable.ext.search.push(function (settings, data, i) {
    if (settings.nTable.id !== 'staffTable' || $('#showInactive').is(':checked')) return true;
    return settings.aoData[i].nTr.getAttribute('data-active') === '1';
  });
  var staffTable = $('#staffTable').DataTable({ pageLength: 25, order: [[1, 'asc']], columnDefs: [{ orderable: false, searchable: false, targets: 0 }] });
  $('#showInactive').on('change', function () { staffTable.draw(); });
</script>
JS;
require __DIR__ . '/../includes/page-bottom.php';
