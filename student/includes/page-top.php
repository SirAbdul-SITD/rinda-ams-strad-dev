<?php
/**
 * Student page shell. Set $pageTitle (and $extraHead if needed), include this, print the page, then include page-bottom.php.
 * Data must be read and forms answered BEFORE this file, because it starts the page.
 */
require_once __DIR__ . '/../../includes/ui.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="icon" href="../app.php?f=logo">
  <title><?= sp_h($pageTitle) ?> | <?= sp_h($school_name ?: 'Rinda') ?></title>
  <link rel="stylesheet" href="../css/simplebar.css">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/app-light.css">
  <?= $extraHead ?? '' ?>
  <?php rinda_ui_head(); ?>
</head>
<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(['title' => $pageTitle]); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <?= student_flash() ?>
