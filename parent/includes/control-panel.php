<?php
// Parent portal shortcut panel (opened by the grid icon in the top bar).
// Only parent pages; the old copies linked to admin modules that parents
// don't have.
$__cpCur = basename($_SERVER['PHP_SELF'] ?? '');
$__cpTiles = [
  ['index.php', 'home', 'Dashboard', ['index.php', 'students.php', 'student.php']],
  ['past-results.php', 'award', 'Results', ['past-results.php', 'results.php']],
  ['invoices.php', 'file-text', 'Invoices', ['invoices.php', 'invoice.php', 'receipt.php']],
  ['messages.php', 'mail', 'Messages', ['messages.php']],
  ['assignments.php', 'book-open', 'Homework', ['assignments.php', 'materials.php']],
  ['store.php', 'shopping-bag', 'Store', ['store.php', 'orders.php']],
];
?>
<div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="parentShortcutLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="parentShortcutLabel">Shortcuts</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body px-5">
        <div class="row align-items-center">
          <?php foreach ($__cpTiles as [$href, $icon, $label, $match]): $on = in_array($__cpCur, $match, true); ?>
            <div class="col-6 text-center">
              <a href="<?= $href ?>" style="text-decoration: none;">
                <div class="squircle <?= $on ? 'bg-success' : 'bg-secondary' ?> justify-content-center">
                  <i class="fe fe-<?= $icon ?> fe-32 align-self-center text-white"></i>
                </div>
                <p class="<?= $on ? 'text-success' : 'text-secondary' ?>"><?= $label ?></p>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>
