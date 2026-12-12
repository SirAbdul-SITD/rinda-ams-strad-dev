<?php
/**
 * Super-admin Control Panel (the grid button in the top bar).
 *
 * One copy for every super-admin page. Same tiles, same order everywhere;
 * the module the user is currently in is highlighted and not clickable.
 *
 * Include it anywhere inside <body>:
 *   <?php require __DIR__ . '/../includes/control-panel.php'; ?>
 */

$__cpModules = ['administration', 'academics', 'lms', 'messages', 'shop', 'hr', 'assessments', 'settings'];
$__cpDir     = basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
$__cpCurrent = in_array($__cpDir, $__cpModules, true) ? $__cpDir : '';
// Pages one folder down (any module, or My Account) link up a level.
$__cpPrefix  = in_array($__cpDir, array_merge($__cpModules, ['profile']), true) ? '../' : '';

// [module folder, label, feather icon]
$__cpTiles = [
    ['administration', 'Administration', 'cpu'],
    ['academics',      'Academics',      'user-plus'],
    ['lms',            'E-Learning',     'trello'],
    ['messages',       'Messages',       'mail'],
    ['shop',           'Shop',           'shopping-bag'],
    ['hr',             'HR',             'users'],
    ['assessments',    'Assessments',    'check-circle'],
    ['settings',       'Settings',       'settings'],
];
?>
<style>
  .modal-shortcut .con-item { transition: transform .2s ease, color .2s ease; }
  .modal-shortcut .con-item:hover { transform: scale(1.05); }
  .modal-shortcut .cp-disabled { cursor: default; }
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
            <?php foreach ($__cpRow as [$__cpMod, $__cpLabel, $__cpIcon]): ?>
              <?php if ($__cpMod === null): ?>
                <div class="col-6 text-center cp-disabled" aria-disabled="true" title="Coming soon">
                  <div class="squircle bg-secondary justify-content-center">
                    <i class="fe fe-<?= $__cpIcon ?> fe-32 align-self-center text-muted"></i>
                  </div>
                  <p class="text-muted"><?= $__cpLabel ?></p>
                </div>
              <?php elseif ($__cpMod === $__cpCurrent): ?>
                <div class="col-6 text-center" aria-current="page">
                  <div class="squircle bg-success justify-content-center">
                    <i class="fe fe-<?= $__cpIcon ?> fe-32 align-self-center text-white"></i>
                  </div>
                  <p class="text-success"><?= $__cpLabel ?></p>
                </div>
              <?php else: ?>
                <div class="col-6 text-center con-item">
                  <a href="<?= $__cpPrefix . $__cpMod ?>/index.php" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-<?= $__cpIcon ?> fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text"><?= $__cpLabel ?></p>
                  </a>
                </div>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
