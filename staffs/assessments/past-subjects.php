<?php require('../settings.php');
if (isset($_POST['session']) && isset($_POST['term'])) {
  $session = $_POST['session'];
  $term = $_POST['term'];

  if ($term == 1) {
    $term_name = 'First Term';
  } elseif ($term == 2) {
    $term_name = 'Second Term';
  } elseif ($term == 3) {
    $term_name = 'Third Term';
  }
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Modify Past Assessments - Assessments | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="page-title">Assigned Subjects</h2>
                <p class="mb-3">The following subjects are assigned to you, Please select a subject to update assessment
                  marks for <?= htmlspecialchars((string) $term_name, ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars((string) $session, ENT_QUOTES, 'UTF-8') ?> Session</p>
              </div>
            </div>




            <div class="row my-4">



              <!-- Small table -->
              <div class="col-md-12">
                <div class="card shadow">
                  <div class="card-body">
                    <?php
                    $query = "SELECT s.*, c.class, COALESCE(NULLIF(TRIM(CONCAT(u.first_name, ' ', u.last_name)), ''),
                           (SELECT TRIM(CONCAT(t.first_name, ' ', t.last_name)) FROM assigned_subjects x INNER JOIN staffs t ON t.id = x.teacher_id
                             WHERE x.subject_id = s.id ORDER BY x.id LIMIT 1)) AS teacher_name 
                    FROM subjects s 
                    INNER JOIN classes c ON s.class_id = c.id 
                    LEFT JOIN staffs u ON u.id = s.assigned
                    WHERE c.status = 1
                      AND (s.status = 1 OR s.id IN (SELECT m.subject_id FROM assessment_marks m WHERE m.session = :psession AND m.term = :pterm)) AND (s.class_id IN (SELECT ac.class_id FROM assigned_classes ac WHERE ac.teacher_id = :me)
                           OR s.assigned = :me2
                           OR s.id IN (SELECT asub.subject_id FROM assigned_subjects asub WHERE asub.teacher_id = :me3))
                    ORDER BY s.class_id ASC";

                    $stmt = $pdo->prepare($query);
                    // Class teachers see every subject of their class; other teachers only the
                    // subjects assigned to them (on the subject, or in assigned_subjects).
                    $stmt->bindValue(':me', (int) $user_id, PDO::PARAM_INT);
                    $stmt->bindValue(':me2', (int) $user_id, PDO::PARAM_INT);
                    $stmt->bindValue(':me3', (int) $user_id, PDO::PARAM_INT);
                    // Subjects switched off since still show when they have marks that term.
                    $stmt->bindValue(':psession', (string) $session);
                    $stmt->bindValue(':pterm', (string) $term);
                    $stmt->execute();
                    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);


                    if (count($subjects) === 0) {
                      echo '<p class="text-center">None added Yet!</p>';
                    } else {
                      ?>
                      <!-- table -->
                      <table class="table datatables" id="dataTable-1">
                        <thead>
                          <tr>
                            <th>#</th>
                            <th>Subject</th>
                            <th>Class</th>

                            <th>Action</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php
                          foreach ($subjects as $index => $subject): ?>
                            <tr data-id="<?= $subject['id']; ?>">
                              <td>
                                <?= $index + 1; ?>
                              </td>
                              <td class="editable-field" data-field="subject" data-id="<?= $subject['id']; ?>">
                                <span>
                                  <?= htmlspecialchars((string) $subject['subject'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <div class="input-group" style="display: none;">
                                  <input type="text" class="form-control" value="<?= htmlspecialchars((string) $subject['subject'], ENT_QUOTES, 'UTF-8') ?>">
                                  <div class="input-group-append">
                                    <button class="btn btn-danger cancel-button" type="button"><span
                                        class="fe fe-x-circle "></span></button>
                                    <button class="btn btn-success save-button" type="button"><span
                                        class="fe fe-check-circle "></span></button>
                                  </div>
                                </div>
                              </td>
                              <td>
                                <?= htmlspecialchars((string) $subject['class'], ENT_QUOTES, 'UTF-8') ?>
                              </td>
                              <td>
                                <form action="past-subject-assessment.php" method="POST">
                                  <input type="hidden" name="subject" value="<?= $subject['id']; ?>">
                                  <input type="hidden" name="session" value="<?= htmlspecialchars((string) $session, ENT_QUOTES, 'UTF-8') ?>">
                                  <input type="hidden" name="term" value="<?= htmlspecialchars((string) $term, ENT_QUOTES, 'UTF-8') ?>">
                                  <button type="submit" class="btn  w-100 btn-primary"><i
                                      class="fe fe-check-circle fe-16"></i> Process subject assessment</button>
                                </form>

                              </td>
                            </tr>
                          <?php endforeach ?>
                        </tbody>
                      </table>
                    <?php } ?>
                  </div>


                </div>
              </div> <!-- simple table -->



            </div> <!-- end section -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->




    </main> <!-- main -->

  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/select2.min.js'></script>
  <script src='../js/jquery.timepicker.js'></script>
  <script src='../js/jquery.mask.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script src='../js/jquery.validate.min.js'></script>

  <script>
    if ($.fn.select2) $('.select2').select2({
      theme: 'bootstrap4',
    });
    if ($.fn.select2) $('.select2-multi').select2({
      multiple: true,
      theme: 'bootstrap4',
    });
    $('.drgpicker').daterangepicker({
      singleDatePicker: true,
      timePicker: false,
      showDropdowns: true,
      locale: {
        format: 'MM/DD/YYYY'
      }
    });
    $('.time-input').timepicker({
      'scrollDefault': 'now',
      'zindex': '9999' /* fix modal open */
    });
    /** date range picker */
    if ($('.datetimes').length) {
      $('.datetimes').daterangepicker({
        timePicker: true,
        startDate: moment().startOf('hour'),
        endDate: moment().startOf('hour').add(32, 'hour'),
        locale: {
          format: 'M/DD hh:mm A'
        }
      });
    }
    var start = moment().subtract(29, 'days');
    var end = moment();

    function cb(start, end) {
      $('#reportrange span').html(start.format('MMMM D, YYYY') + ' - ' + end.format('MMMM D, YYYY'));
    }
    $('#reportrange').daterangepicker({
      startDate: start,
      endDate: end,
      ranges: {
        'Today': [moment(), moment()],
        'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
        'Last 7 Days': [moment().subtract(6, 'days'), moment()],
        'Last 30 Days': [moment().subtract(29, 'days'), moment()],
        'This Month': [moment().startOf('month'), moment().endOf('month')],
        'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
      }
    }, cb);
    cb(start, end);
    $('.input-placeholder').mask("00/00/0000", {
      placeholder: "__/__/____"
    });
    $('.input-zip').mask('00000-000', {
      placeholder: "____-___"
    });
    $('.input-money').mask("#.##0,00", {
      reverse: true
    });
    $('.input-phoneus').mask('(000) 000-0000');
    $('.input-mixed').mask('AAA 000-S0S');
    $('.input-ip').mask('0ZZ.0ZZ.0ZZ.0ZZ', {
      translation: {
        'Z': {
          pattern: /[0-9]/,
          optional: true
        }
      },
      placeholder: "___.___.___.___"
    });
    // editor
    var editor = document.getElementById('editor');
    if (editor) {
      var toolbarOptions = [
        [{
          'font': []
        }],
        [{
          'header': [1, 2, 3, 4, 5, 6, false]
        }],
        ['bold', 'italic', 'underline', 'strike'],
        ['blockquote', 'code-block'],
        [{
          'header': 1
        },
        {
          'header': 2
        }
        ],
        [{
          'list': 'ordered'
        },
        {
          'list': 'bullet'
        }
        ],
        [{
          'script': 'sub'
        },
        {
          'script': 'super'
        }
        ],
        [{
          'indent': '-1'
        },
        {
          'indent': '+1'
        }
        ], // outdent/indent
        [{
          'direction': 'rtl'
        }], // text direction
        [{
          'color': []
        },
        {
          'background': []
        }
        ], // dropdown with defaults from theme
        [{
          'align': []
        }],
        ['clean'] // remove formatting button
      ];
      var quill = new Quill(editor, {
        modules: {
          toolbar: toolbarOptions
        },
        theme: 'snow'
      });
    }
    // Example starter JavaScript for disabling form submissions if there are invalid fields
    (function () {
      'use strict';
      window.addEventListener('load', function () {
        // Fetch all the forms we want to apply custom Bootstrap validation styles to
        var forms = document.getElementsByClassName('needs-validation');
        // Loop over them and prevent submission
        var validation = Array.prototype.filter.call(forms, function (form) {
          form.addEventListener('submit', function (event) {
            if (form.checkValidity() === false) {
              event.preventDefault();
              event.stopPropagation();
            }
            form.classList.add('was-validated');
          }, false);
        });
      }, false);
    })();
  </script>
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
</body>

</html>