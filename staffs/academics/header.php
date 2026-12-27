<?php
// Header component for staff academic pages
// Usage: include 'header.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title><?= isset($page_title) ? $page_title : 'Rinda AMS' ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .card { border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .card-header { border-radius: 12px 12px 0 0 !important; }
    .popup { position: fixed; top: 20px; right: 20px; padding: 15px 25px; border-radius: 8px; font-size: 14px; z-index: 9999; display: flex; align-items: center; background-color: rgba(0, 10, 5, 0.9); color: #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.2); }
    .popup.success { background-color: #28a745; }
    .popup.error { background-color: #dc3545; }
    .popup i { margin-right: 8px; }
    @media (max-width: 768px) { .desktop { display: none; } }
    @media (min-width: 768px) { .mobile { display: none; } }
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>
<body class="vertical light">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
