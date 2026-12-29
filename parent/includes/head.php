<?php
// Default page title if not set
if (!isset($page_title)) {
    $page_title = "Dashboard | " . ($SCH['name'] ?? 'Rinda');
}
?>
<head>
<?php
/* $page_light = true, set before this file: a page without tables to search, date boxes or an old side bar. It leaves those
   styles (here) and scripts (footer.php) out, takes the shorter theme style and small pictures, and so opens faster on slow internet. */
$page_light = !empty($page_light);
require_once __DIR__ . '/../../includes/ui.php';
?>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="<?= $page_light ? ui_e(ui_logo_url()) : '../assets/images/logo.jpg' ?>">
  <title><?= htmlspecialchars((string) $page_title, ENT_QUOTES, 'UTF-8') ?></title>
<?php if ($page_light): ?>
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/app-page.css?v=<?= (int) @filemtime(__DIR__ . '/../css/app-page.css') ?>">
<?php else: ?>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
<?php endif; ?>
  <style>
    .card {
      border-radius: 8px;
    }

    .popup {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 10px 20px;
      border-radius: 5px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      background-color: rgba(0, 10, 5, 0.8);
      /* Background color with opacity */
      color: #fff;
    }

    .popup.success {
      background-color: #4CAF50;
      color: #fff;
    }

    .popup.error {
      background-color: #F44336;
      color: white;
    }

    .popup i {
      margin-right: 5px;
    }

    .hidden-text1 {
      overflow: hidden;
      transition: height 0.5s ease-in-out;
    }

    @media (max-width: 768px) {
      .desktop {
        display: none;
        min-width: 720px;
      }
    }

    @media (min-width: 768px) {
      .mobile {
        display: none;
        min-width: 720px;
      }
    }
  </style>
  <?php rinda_ui_head(); ?>
</head>
