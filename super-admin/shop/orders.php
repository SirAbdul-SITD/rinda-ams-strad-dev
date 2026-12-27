<?php require_once('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=0.1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>All Orders - Shop | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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

<body class="vertical light">
  <div class="wrapper">
    <?php require __DIR__ . '/../includes/topbar.php'; ?>
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-11">
            <div class="row align-items-center my-3">
              <div class="col-auto col-8">
                <h2 class="h3 mb-3 page-title">Orders</h2>

                <div class="col-md">
                  <ul class="nav nav-pills justify-content-start">
                    <?php
                    // Prepare and execute SQL query to count all orders
                    $stmt_all = $pdo->prepare("SELECT COUNT(*) AS all_count FROM orders");
                    $stmt_all->execute();
                    $all_count = $stmt_all->fetch(PDO::FETCH_ASSOC)['all_count'];



                    // Count orders with "Processing" status
                    $stmt_processing = $pdo->prepare("SELECT COUNT(*) AS processing_count FROM orders WHERE status = 'Processing'");
                    $stmt_processing->execute();
                    $processing_count = $stmt_processing->fetch(PDO::FETCH_ASSOC)['processing_count'];

                    // Count orders with "Completed" status
                    $stmt_completed = $pdo->prepare("SELECT COUNT(*) AS completed_count FROM orders WHERE status = 'Completed'");
                    $stmt_completed->execute();
                    $completed_count = $stmt_completed->fetch(PDO::FETCH_ASSOC)['completed_count'];
                    ?>
                    <!-- Display counts in the navigation -->
                    <li class="nav-item">
                      <a class="nav-link active bg-transparent pr-2 pl-0 text-primary" href="#">All <span
                          class="badge badge-pill bg-primary text-white ml-2"><?php echo $all_count; ?></span></a>
                    </li>

                    <li class="nav-item">
                      <a class="nav-link text-muted px-2" href="#">Processing <span
                          class="badge badge-pill bg-white border text-muted ml-2">
                          <?php echo $processing_count; ?>
                        </span></a>
                    </li>
                    <li class="nav-item">
                      <a class="nav-link text-muted px-2" href="#">Completed <span
                          class="badge badge-pill bg-white border text-muted ml-2">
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
            <table class="table border table-hover bg-white datatables" id="dataTable-1">
              <thead>
                <tr role="row">
                  <th>Order Ref</th>
                  <th>Purchase Date</th>
                  <th>Name</th>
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
                $sql = "SELECT * FROM orders ORDER BY id DESC";

                // Execute the query
                $stmt = $pdo->query($sql);

                // Fetch all rows as an associative array
                $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
                // Loop through each order and populate the table rows
                foreach ($orders as $order) {
                  // Name, phone etc. come from the parent's order form: escape them.
                  $order['id'] = (int) $order['id'];
                  foreach (['order_ref', 'purchase_date', 'name', 'phone', 'total', 'payment', 'status'] as $__k) {
                    $order[$__k . '_h'] = htmlspecialchars((string) ($order[$__k] ?? ''), ENT_QUOTES, 'UTF-8');
                  }
                  echo "<tr>";
                  echo "<td>{$order['order_ref_h']}</td>";
                  echo "<td>{$order['purchase_date_h']}</td>";
                  echo "<td>{$order['name_h']}</td>";
                  echo "<td>{$order['phone_h']}</td>";
                  echo "<td>{$order['total_h']}</td>";
                  echo "<td>{$order['payment_h']}</td>";
                  // Check the status and set the corresponding indicator
                  if ($order['status'] === 'Completed') {
                    echo "<td><span class=\"dot dot-lg bg-success mr-2\"></span> {$order['status_h']}</td>";
                  } else {
                    echo "<td><span class=\"dot dot-lg bg-warning mr-2\"></span> {$order['status_h']}</td>";
                  }

                  echo "<td>
                  <div class=\"dropdown\">
                    <button class=\"btn btn-sm dropdown-toggle more-vertical\" type=\"button\" data-toggle=\"dropdown\"
                      aria-haspopup=\"true\" aria-expanded=\"false\">
                      <span class=\"text-muted sr-only\">Action</span>
                    </button>
                    <div class=\"dropdown-menu dropdown-menu-right\">
                      <a class=\"dropdown-item view-items-link\" data-order-id=\"{$order['id']}\" href=\"#\">View Items</a>
                      <a class=\"dropdown-item change-status-link\" data-order-id=\"{$order['id']}\" href=\"#\">Change label</a>
                      <a class=\"dropdown-item send-receipt-link\" data-order-id=\"{$order['id']}\" href=\"#\">Send Receipt</a>
                    </div>
                  </div>
                </td>";

                  echo "</tr>";
                }
                ?>

              </tbody>
            </table>


            <nav aria-label="Table Paging" class="my-3">
              <ul class="pagination justify-content-end mb-0">
                <li class="page-item"><a class="page-link" href="#">Previous</a></li>
                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                <li class="page-item "><a class="page-link" href="#">2</a></li>
                <li class="page-item"><a class="page-link" href="#">3</a></li>
                <li class="page-item"><a class="page-link" href="#">Next</a></li>
              </ul>
            </nav>
          </div>
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->



      <!-- Change Status Modal -->
      <div class="modal fade" id="changeStatusModal" tabindex="-1" role="dialog"
        aria-labelledby="changeStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="changeStatusModalLabel">Change Order Status</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <form id="changeStatusForm">
                <div class="form-group">
                  <label for="statusSelect">Select Status:</label>
                  <select class="form-control" id="statusSelect" name="status">
                    <option value="Processing">Processing</option>
                    <option value="Completed">Completed</option>
                  </select>
                </div>
                <input type="hidden" id="orderIdInput" name="order_id">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
              </form>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
              <button type="button" class="btn btn-primary" id="saveStatusBtn">Save changes</button>
            </div>
          </div>
        </div>
      </div>



      <!-- Modal for displaying order items -->
      <div class="modal fade" id="orderItemsModal" tabindex="-1" role="dialog" aria-labelledby="orderItemsModalLabel"
        aria-hidden="true">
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
    document.addEventListener("DOMContentLoaded", function () {
      var searchInput = document.getElementById('searchInput');

      searchInput.addEventListener('keyup', function () {
        var searchValue = searchInput.value.trim();

        // Send an AJAX request to fetch search results
        fetchSearchResults(searchValue);
      });
    });

    function fetchSearchResults(searchValue) {
      // Make an AJAX request to fetch search results
      var xhr = new XMLHttpRequest();
      xhr.onreadystatechange = function () {
        if (this.readyState == 4 && this.status == 200) {
          // Update the table with the search results
          updateTable(JSON.parse(this.responseText));
        }
      };
      xhr.open("GET", "search-orders.php?search=" + encodeURIComponent(searchValue), true);
      xhr.send();
    }

    function updateTable(data) {
      var tableBody = document.querySelector("#dataTable-1 tbody");
      tableBody.innerHTML = '';

      // Order fields come from parents: escape before building HTML.
      var esc = function (v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
          return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
      };
      data.forEach(function (order) {
        var newRow = document.createElement('tr');
        newRow.innerHTML = `
            <td>${esc(order.order_ref)}</td>
            <td>${esc(order.purchase_date)}</td>
            <td>${esc(order.name)}</td>
            <td>${esc(order.phone)}</td>
            <td>${esc(order.total)}</td>
            <td>${esc(order.payment)}</td>
            <td><span class="dot dot-lg bg-${order.status === 'Completed' ? 'success' : 'warning'} mr-2"></span> ${esc(order.status)}</td>
            <td>
                <div class="dropdown">
                    <button class="btn btn-sm dropdown-toggle more-vertical" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span class="text-muted sr-only">Action</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item view-items-link" data-order-id="${esc(order.id)}" href="#">View Items</a>
                        <a class="dropdown-item change-status-link" data-order-id="${esc(order.id)}" href="#">Change label</a>
                        <a class="dropdown-item send-receipt-link" data-order-id="${esc(order.id)}" href="#">Send Receipt</a>
                    </div>
                </div>
            </td>
        `;
        tableBody.appendChild(newRow);
      });
    }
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

      setTimeout(function () {
        popup.remove();
      }, 1000);
    }


    // JavaScript code to handle click event of "View Items" link
    $(document).on('click', '.view-items-link', function () {
      var orderId = $(this).data('order-id');

      // AJAX request to fetch order items
      $.ajax({
        url: 'get_order_items.php',
        type: 'POST',
        data: {
          order_id: orderId
        },
        success: function (response) {
          $('#orderItemsList').html(response);
          $('#orderItemsModal').modal('show');
        },
        error: function (xhr, status, error) {
          console.error('Error fetching order items:', error);
        }
      });
    });


    // "Send Receipt": completed orders only (the server checks)
    $(document).on('click', '.send-receipt-link', function (e) {
      e.preventDefault();
      $.post('send-receipt.php', { order_id: $(this).data('order-id') }, function (r) {
        displayPopup(r.message, r.success);
      }, 'json').fail(function () { displayPopup('The receipt could not be sent.', false); });
    });


    // Handle click on "Change status" dropdown item
    // Delegated so rows redrawn by the search box work too.
    $(document).on('click', '.change-status-link', function () {
      // Get the order ID from the data attribute
      var orderId = $(this).data('order-id');

      // Set the order ID in the modal form
      $('#orderIdInput').val(orderId);

      // Show the modal
      $('#changeStatusModal').modal('show');
    });


    // Handle click on "Save changes" button in the modal
    $('#saveStatusBtn').click(function () {
      // Get the form data
      var formData = $('#changeStatusForm').serialize();

      // Send AJAX request to update the status
      $.ajax({
        url: 'update_status.php', // Replace with your PHP file handling the update
        method: 'POST',
        data: formData,
        success: function (response) {
          // Handle success response
          displayPopup(response, true);
          // console.log(response);
          // Close the modal
          $('#changeStatusModal').modal('hide');
          // Optionally, reload or update the page content
          setTimeout(function () {
            location.reload();
          }, 1000);
        },
        error: function (xhr) {
          displayPopup(xhr.responseText || 'Could not update the order status.', false);
        }
      });
    });
  </script>
</body>

</html>