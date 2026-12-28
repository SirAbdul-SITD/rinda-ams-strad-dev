<?php require('../settings.php') ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Question Bank - Assessment | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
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
  </style>
  <?php require_once __DIR__ . '/../../includes/ui.php'; rinda_ui_head(); ?>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row">
              <!-- Small table -->
              <div class="col-md-12 my-4">
                <h2 class="h4 mb-1">Question Bank</h2>
                <p class="mb-3">Welcome to our Question Bank – a hub of knowledge and exploration. Dive in and discover
                  a world of learning across various subjects. Let your curiosity guide you through our rich collection
                  of past questions, each a gateway to new insights and understanding.</p>
                <div class="card shadow">
                  <div class="card-body">

                    <!-- table -->
                    <table class="table datatables" id="dataTable-1">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th>From</th>
                          <th>Question</th>
                          <th>Answer</th>
                          <th>Subject</th>
                          <th>Class</th>
                          <th>Copy</th>
                        </tr>
                      </thead>
                      <tbody>
                        <!-- Row 1 -->
                        <?php
                        // Assuming you have already established a database connection
                        
                        $query = "SELECT * FROM question_bank";
                        $stmt = $pdo->query($query);

                        $qe = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
                        // DataTables shows its own "no data" message, so an empty table has no rows here.
                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                          echo "<tr>";
                          echo "<td>" . $qe($row['id']) . "</td>";
                          echo "<td>" . $qe($row['source']) . "</td>";
                          echo "<td>" . $qe($row['question']) . "</td>";
                          echo "<td>" . $qe($row['answer']) . "</td>";
                          echo "<td>" . $qe($row['subject']) . "</td>";
                          echo "<td>" . $qe($row['class']) . "</td>";
                          echo "<td><button class='btn btn-sm copy-icon' data-question='" . $qe($row['question']) . "' title='Copy Question'><i class='fe fe-copy fe-24'></i></button></td>";
                          echo "</tr>";
                        }
                        ?>


                      </tbody>
                    </table>



                  </div>
                </div>
              </div> <!-- customized table -->
            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <?php include __DIR__ . '/../csrf-js.php'; ?>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script>
    $('#dataTable-1').DataTable({
      autoWidth: true,
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ]
    });
  </script>
  <script src="../js/apps.js"></script>

  <script>
    //Function to display a popup message
    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var iconClass = success ? 'fa fa-check-circle' : 'fa fa-times-circle';
      var icon = document.createElement('i');
      icon.className = iconClass;
      popup.appendChild(icon);

      var text = document.createElement('span');
      text.textContent = message;
      popup.appendChild(text);

      document.body.appendChild(popup);

      setTimeout(function () {
        popup.remove();
      }, 2000);
    }


    document.querySelectorAll('.copy-icon').forEach(function (button) {
      button.addEventListener('click', function () {
        var row = this.closest('tr');
        var question = row.querySelector('td:nth-child(3)').textContent;
        navigator.clipboard.writeText(question)
          .then(function () {
            displayPopup("Copied! Question: " + question, true);
          })
          .catch(function (error) {
            console.error('Error copying to clipboard: ', error);
          });
      });
    });
  </script>

</body>

</html>