<?php require_once('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=0.1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>My Orders - Shop | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="../overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/select2.css">
  <link rel="stylesheet" href="../css/dropzone.css">
  <link rel="stylesheet" href="../css/uppy.min.css">
  <link rel="stylesheet" href="../css/jquery.steps.css">
  <link rel="stylesheet" href="../css/jquery.timepicker.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <link rel="stylesheet" href="../css/quill.snow.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>
  <style>
    .card {
      border-radius: 8px;
    }
  </style>
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/sidebar.php'); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col-auto col-8">
                <h2 class="h3 mb-3 page-title">Orders</h2>

                <div class="col-md">
                  <ul class="nav nav-pills justify-content-start">
                    <?php
                    // Prepare and execute SQL query to count all orders
                    $stmt_all = $pdo->prepare("SELECT COUNT(*) AS all_count FROM orders WHERE parent_id = ?");
                    $stmt_all->execute([(int) $user_id]);
                    $all_count = $stmt_all->fetch(PDO::FETCH_ASSOC)['all_count'];



                    // Count orders with "Processing" status
                    $stmt_processing = $pdo->prepare("SELECT COUNT(*) AS processing_count FROM orders WHERE parent_id = ? AND status = 'Processing'");
                    $stmt_processing->execute([(int) $user_id]);
                    $processing_count = $stmt_processing->fetch(PDO::FETCH_ASSOC)['processing_count'];

                    // Count orders with "Completed" status
                    $stmt_completed = $pdo->prepare("SELECT COUNT(*) AS completed_count FROM orders WHERE parent_id = ? AND status = 'Completed'");
                    $stmt_completed->execute([(int) $user_id]);
                    $completed_count = $stmt_completed->fetch(PDO::FETCH_ASSOC)['completed_count'];
                    ?>
                    <!-- Display counts in the navigation -->
                    <li class="nav-item">
                      <a class="nav-link active bg-transparent pr-2 pl-0 text-primary" href="#">All <span class="badge badge-pill bg-primary text-white ml-2"><?php echo $all_count; ?></span></a>
                    </li>

                    <li class="nav-item">
                      <a class="nav-link text-muted px-2" href="#">Processing <span class="badge badge-pill bg-white border text-muted ml-2">
                          <?php echo $processing_count; ?>
                        </span></a>
                    </li>
                    <li class="nav-item">
                      <a class="nav-link text-muted px-2" href="#">Completed <span class="badge badge-pill bg-white border text-muted ml-2">
                          <?php echo $completed_count; ?>
                        </span></a>
                    </li>
                  </ul>
                </div>

              </div>

              <div class="col-auto col-4">
                <input class="form-control" type="search" name="search" id="searchInput" placeholder="Search Orders">
              </div>


            </div>
            <div class="col-md-12">
              <div class="card shadow">
                <div class="card-body">
                  <!-- table -->
                  <table class="table datatables" id="dataTable-1">
                    <thead>
                      <tr>
                        <th>#</th>
                        <th>Order Ref</th>
                        <th>Date</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Action</th>
                      </tr>
                    </thead>
                    <tbody>

                      <?php

                      // Prepare the SQL query
                      $sql = "SELECT * FROM orders WHERE parent_id = :user_id ORDER BY id DESC";
                      $stmt = $pdo->prepare($sql);
                      $stmt->bindParam(':user_id', $user_id);

                      // Execute the query
                      $stmt->execute();

                      // Fetch all rows as an associative array
                      $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
                      // Loop through each order and populate the table rows
                      foreach ($orders as $index => $order) {
                        $order = array_map(fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'), $order);
                        echo "<tr>";
                        echo "<td>" . ($index + 1) . "</td>";
                        echo "<td>{$order['order_ref']}</td>";
                        echo "<td>{$order['purchase_date']}</td>";
                        echo "<td>{$order['name']}</td>";
                        echo "<td>" . ($order['email'] !== '' ? $order['email'] : 'Not Provided') . "</td>";
                        echo "<td>" . ($order['phone'] !== '' ? $order['phone'] : 'Not Provided') . "</td>";
                        echo "<td>₦" . number_format((float) $order['total'], 2) . "</td>";
                        echo "<td>{$order['payment']}</td>";
                        // Check the status and set the corresponding indicator
                        if ($order['status'] === 'Completed') {
                          echo "<td><span class=\"dot dot-lg bg-success mr-2\"></span> {$order['status']}</td>";
                        } else {
                          echo "<td><span class=\"dot dot-lg bg-warning mr-2\"></span> {$order['status']}</td>";
                        }

                        echo "<td>
                  <div class=\"dropdown\">
                    <button class=\"btn btn-sm dropdown-toggle more-vertical\" type=\"button\" data-toggle=\"dropdown\"
                      aria-haspopup=\"true\" aria-expanded=\"false\">
                      <span class=\"text-muted sr-only\">Action</span>
                    </button>
                    <div class=\"dropdown-menu dropdown-menu-right\">
                      <a class=\"dropdown-item view-items-link\" data-order-id=\"{$order['id']}\" href=\"#\">View Items</a>
                    </div>
                  </div>
                </td>";

                        echo "</tr>";
                      }
                      ?>

                    </tbody>
                  </table>
                </div>
              </div>
            </div>


          </div>
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->



      <!-- Modal for displaying order items -->
      <div class="modal fade" id="orderItemsModal" tabindex="-1" role="dialog" aria-labelledby="orderItemsModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="orderItemsModalLabel">Order Items</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body" id="orderItemsList">
              <!-- Order items will be displayed here -->
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
          </div>
        </div>
      </div>


      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
      <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
    </main> <!-- main -->


  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/d3.min.js"></script>
  <script src="../js/topojson.min.js"></script>
  <script src="../js/datamaps.all.min.js"></script>
  <script src="../js/datamaps-zoomto.js"></script>
  <script src="../js/datamaps.custom.js"></script>
  <script src="../js/Chart.min.js"></script>
  <script>
    /* defind global options */
    Chart.defaults.global.defaultFontFamily = base.defaultFontFamily;
    Chart.defaults.global.defaultFontColor = colors.mutedColor;
  </script>
  <script src="../js/gauge.min.js"></script>
  <script src="../js/jquery.sparkline.min.js"></script>
  <script src="../js/apexcharts.min.js"></script>
  <script src="../js/apexcharts.custom.js"></script>
  <script src='../js/jquery.mask.min.js'></script>
  <script src='../js/select2.min.js'></script>
  <script src='../js/jquery.steps.min.js'></script>
  <script src='../js/jquery.validate.min.js'></script>
  <script src='../js/jquery.timepicker.js'></script>
  <script src='../js/dropzone.min.js'></script>
  <script src='../js/uppy.min.js'></script>
  <script src='../js/quill.min.js'></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script>
    $('.select2').select2({
      theme: 'bootstrap4',
    });
    $('.select2-multi').select2({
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
    (function() {
      'use strict';
      window.addEventListener('load', function() {
        // Fetch all the forms we want to apply custom Bootstrap validation styles to
        var forms = document.getElementsByClassName('needs-validation');
        // Loop over them and prevent submission
        var validation = Array.prototype.filter.call(forms, function(form) {
          form.addEventListener('submit', function(event) {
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
    var uptarg = document.getElementById('drag-drop-area');
    if (uptarg) {
      var uppy = Uppy.Core().use(Uppy.Dashboard, {
        inline: true,
        target: uptarg,
        proudlyDisplayPoweredByUppy: false,
        theme: 'dark',
        width: 770,
        height: 210,
        plugins: ['Webcam']
      }).use(Uppy.Tus, {
        endpoint: 'https://master.tus.io/files/'
      });
      uppy.on('complete', (result) => {
        console.log('Upload complete! We’ve uploaded these files:', result.successful)
      });
    }
  </script>
  <script src="../js/apps.js"></script>

  <script>
    // Search: filter this parent's own order rows on the page (there is no server search).
    document.addEventListener("DOMContentLoaded", function() {
      var searchInput = document.getElementById('searchInput');
      if (!searchInput) return;
      searchInput.addEventListener('keyup', function() {
        var q = searchInput.value.trim().toLowerCase();
        document.querySelectorAll('#dataTable-1 tbody tr').forEach(function(tr) {
          tr.style.display = !q || tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
        });
      });
    });
  </script>

  <script>
    // Function to display a popup message
    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var iconClass = success ? 'fe fe-check-circle' : 'fe fe-x-octagon';
      var icon = document.createElement('i');
      icon.className = iconClass;
      popup.appendChild(icon);

      var text = document.createElement('span');
      text.textContent = message;
      popup.appendChild(text);

      document.body.appendChild(popup);

      setTimeout(function() {
        popup.remove();
      }, 1000);
    }


    // JavaScript code to handle click event of "View Items" link
    $(document).on('click', '.view-items-link', function() {
      var orderId = $(this).data('order-id');

      // AJAX request to fetch order items
      $.ajax({
        url: 'get_order_items.php',
        type: 'POST',
        data: {
          order_id: orderId
        },
        success: function(response) {
          $('#orderItemsList').html(response);
          $('#orderItemsModal').modal('show');
        },
        error: function(xhr, status, error) {
          console.error('Error fetching order items:', error);
        }
      });
    });


  </script>
</body>

</html>