<?php
/**
 * Admin portal Control Panel (the grid button in the top bar).
 *
 * One copy for every admin page: same tiles, same order everywhere. The module
 * the user is in is highlighted; every tile opens that module's dashboard.
 *
 * Include it anywhere inside <body> of a page one folder below admin/:
 *   <?php require __DIR__ . '/../includes/control-panel.php'; ?>
 */

$__cpScript = basename($_SERVER['SCRIPT_FILENAME'] ?? '');
$__cpDir = basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
// E-learning pages that live in the academics folder.
$__cpElearning = ['curriculum.php', 'nigerian-curriculum.php', 'lesson-notes.php', 'scheme.php', 'assignments.php',
    'assignment-file.php', 'view-content.php', 'view-plan.php'];
$__cpCurrent = match (true) {
    $__cpDir === 'resources', $__cpDir === 'curriculum', in_array($__cpScript, $__cpElearning, true) => 'resources',
    in_array($__cpDir, ['academics', 'assessments', 'profile'], true) => $__cpDir,
    default => '',
};
$__cpPrefix = $__cpDir === 'admin' ? '' : '../';

// [module folder, label, feather icon]
$__cpTiles = [
    ['academics', 'Academics', 'award'],
    ['assessments', 'Assessments', 'check-square'],
    ['resources', 'E-learning', 'archive'],
    ['profile', 'Profile', 'user'],
];
?>
<style>
  .modal-shortcut .con-item { transition: transform .2s ease; display: block; }
  .modal-shortcut .con-item:hover { transform: scale(1.05); text-decoration: none; }
</style>
<div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="controlPanelLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="controlPanelLabel">Control Panel</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body px-5">
        <?php foreach (array_chunk($__cpTiles, 2) as $__cpRow): ?>
          <div class="row align-items-center">
            <?php foreach ($__cpRow as [$__cpMod, $__cpLabel, $__cpIcon]): $__cpOn = $__cpMod === $__cpCurrent; ?>
              <div class="col-6 text-center">
                <a href="<?= $__cpPrefix . $__cpMod ?>/index.php" class="con-item"<?= $__cpOn ? ' aria-current="page"' : '' ?>>
                  <div class="squircle <?= $__cpOn ? 'bg-success' : 'bg-secondary' ?> justify-content-center">
                    <i class="fe fe-<?= $__cpIcon ?> fe-32 align-self-center text-white"></i>
                  </div>
                  <p class="<?= $__cpOn ? 'text-success' : 'text-secondary' ?>"><?= $__cpLabel ?></p>
                </a>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
