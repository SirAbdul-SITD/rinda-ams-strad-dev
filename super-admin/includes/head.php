<?php
require_once __DIR__ . '/../../includes/school-logo.php';
/**
 * Shared super-admin <head> block. Loads settings, auth, and renders
 * the HTML document head plus the opening <body><div class="wrapper">.
 *
 * Usage (at the very top of a page, BEFORE any HTML):
 *   $pageTitle  = 'Fees';
 *   $activePage = 'fees';
 *   require_once __DIR__ . '/../includes/head.php';
 *   require_once __DIR__ . '/../includes/topbar.php';
 *   require_once __DIR__ . '/sidebar.php';            // the module's own sidebar
 *   // <main class="main-content">...</main>
 *   require_once __DIR__ . '/../includes/foot.php';
 */

require_once __DIR__ . '/../settings.php';

$__currentDir = basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? __FILE__));
$__knownModules = ['academics', 'assessments', 'administration', 'hr', 'lms', 'messages', 'shop', 'profile', 'settings'];
$hdPrefix = in_array($__currentDir, $__knownModules, true) ? '../' : '';

$__pageTitle = isset($pageTitle) && $pageTitle !== '' ? (string) $pageTitle : 'Super Admin';
$__schoolName = !empty($school_name) ? $school_name : 'Rinda AMS';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="<?= htmlspecialchars($__schoolName, ENT_QUOTES, 'UTF-8') ?> Super Admin">
  <meta name="author" content="">
  <link rel="icon" href="<?= $hdPrefix ?>assets/images/logo.jpg?v=<?= school_logo_version() ?>">
  <title><?= htmlspecialchars($__pageTitle, ENT_QUOTES, 'UTF-8') ?> | <?= htmlspecialchars($__schoolName, ENT_QUOTES, 'UTF-8') ?></title>

  <link rel="stylesheet" href="<?= $hdPrefix ?>css/simplebar.css">
  <link rel="stylesheet" href="<?= $hdPrefix ?>css/feather.css">
  <link rel="stylesheet" href="<?= $hdPrefix ?>css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="<?= $hdPrefix ?>css/daterangepicker.css">
  <link rel="stylesheet" href="<?= $hdPrefix ?>css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="<?= $hdPrefix ?>css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card { border-radius: 8px; }
    .modal-shortcut .con-item {
      transition: transform 0.2s ease, color 0.2s ease;
    }
    .modal-shortcut .con-item:hover { transform: scale(1.05); }
  </style>
  <?php if (!empty($extraHead)): ?>
    <?= $extraHead ?>
  <?php endif; ?>
</head>
<body class="vertical light">
  <div class="wrapper">
