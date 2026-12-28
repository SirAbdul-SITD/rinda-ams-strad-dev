<?php require_once('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=0.1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Products - Shop | <?= htmlspecialchars($SCH['name'] ?? 'Rinda') ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/select2.css">
  <link rel="stylesheet" href="../css/dropzone.css">
  <link rel="stylesheet" href="../css/uppy.min.css">
  <link rel="stylesheet" href="../css/jquery.steps.css">
  <link rel="stylesheet" href="../css/jquery.timepicker.css">
  <link rel="stylesheet" href="../css/quill.snow.css">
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






    .loader {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      text-align: center;
      width: 160px;
      height: 160px
    }

    .logo {
      width: 90px;
      /* Adjust the size of the logo as needed */
      height: 90px;
      /* Adjust the size of the logo as needed */
      border-radius: 50%;
      overflow: hidden;
      position: relative;
    }

    .logo img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .clock {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
    }

    .hand {
      width: 2px;
      /* Adjust the width of the clock hands as needed */
      height: 40px;
      /* Adjust the height of the clock hands as needed */
      background-color: whitesmoke;
      /* Blue color */
      position: absolute;
      top: 50%;
      left: 50%;
      transform-origin: top;
    }

    .hour {
      animation: rotateHour 12s infinite linear;
    }

    .minute {
      height: 30px;
      /* Adjust the height of the minute hand */
      animation: rotateMinute 70s infinite linear;
    }

    @keyframes rotateHour {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
    }

    @keyframes rotateMinute {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
    }

    .dot-flashing {
      display: inline-block;
      width: 10px;
      height: 10px;
      background-color: green;
      /* Blue color */
      border-radius: 50%;
      animation: dot-flashing 1s infinite;
    }

    @keyframes dot-flashing {

      0%,
      10% {
        opacity: 0;
      }

      20% {
        opacity: 1;
      }

      30% {
        opacity: 0;
      }

      40% {
        opacity: 1;
      }

      50% {
        opacity: 0;
      }

      60% {
        opacity: 1;
      }

      70% {
        opacity: 0;
      }

      100% {
        opacity: 1;
      }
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
      <?php
      // Fetch products from the database
      $stmt = $pdo->query("SELECT p.*, c.category_name FROM products p INNER JOIN product_categories c ON p.category_id = c.category_id ORDER BY 
    CASE 
        WHEN p.quantity_available <= 0 THEN 2  -- Show products with no available quantity last
        ELSE 1  -- Show other products first
    END,
    p.id DESC");
      $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

      ?>

      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <!-- Small table -->
            <div>
              <div class="row align-items-center mb-3">
                <div class="col">
                  <h1 class="page-title mb-0">Store</h1>
                </div>
                <div class="col-auto"><a href="orders.php">
                    <button type="button" class="btn btn-primary">
                      <span class="fe fe-shopping-bag fe-16 mr-3"></span>My Orders
                    </button></a>
                </div>
              </div>
              <div class="card shadow">
                <div class="card-body">
                  <div class="row">
                    <!-- Product Cards -->
                    <?php foreach ($products as $product) : ?>
                      <div class="col-md-4 mb-4">
                        <div class="card h-100">
                          <!-- Category Overlay -->
                          <span class="badge badge-primary position-absolute p-1" style="top: 10px; left: 0;   border-top-left-radius: 0px; border-bottom-left-radius: 0px;">
                            <?= htmlspecialchars((string) $product['category_name'], ENT_QUOTES, 'UTF-8') ?>
                          </span>
                          <?php if (trim((string) $product['image_url']) !== ''): ?><img src="<?= htmlspecialchars(school_upload_url($SCH, 'shop/')) ?><?= rawurlencode(basename((string) $product['image_url'])) ?>" class="card-img-top h-60" alt="<?= htmlspecialchars((string) $product['name'], ENT_QUOTES, 'UTF-8') ?>"><?php else: ?><div class="no-photo"><i class="fe fe-shopping-bag" aria-hidden="true"></i></div><?php endif; ?>
                          <div class="card-body d-flex flex-column">
                            <h5 class="card-title">
                              <?= htmlspecialchars((string) $product['name'], ENT_QUOTES, 'UTF-8') ?>
                            </h5>
                            <p class="card-text">
                              <?= htmlspecialchars((string) $product['description'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <div class="d-flex flex-wrap justify-content-between align-items-baseline">
                              <p class="h5 mb-2 mr-2 card-text text-nowrap">
                                <?php $formatted_amount = '₦' . number_format($product['price'], 2);
                                echo $formatted_amount; ?>
                              </p>
                              <?php if ((int) $product['quantity_available'] > 0): ?>
                                <p class="small text-muted text-nowrap mb-2"><?= number_format((int) $product['quantity_available']) ?> left</p>
                              <?php endif; ?>

                            </div>
                            <button class="btn btn-primary mt-auto w-100 edit-product-btn" data-product-id="<?= (int) $product['id'] ?>" data-available-quantity="<?= (int) $product['quantity_available'] ?>" data-product-name="<?= htmlspecialchars((string) $product['name'], ENT_QUOTES, 'UTF-8') ?>" data-product-description="<?= htmlspecialchars((string) $product['description'], ENT_QUOTES, 'UTF-8') ?>" data-product-category-id="<?= htmlspecialchars((string) $product['category_id'], ENT_QUOTES, 'UTF-8') ?>" data-category-name="<?= htmlspecialchars((string) $product['category_name'], ENT_QUOTES, 'UTF-8') ?>" data-available-quantity="<?php echo $product['quantity_available']; ?>" data-product-price="<?php echo $product['price']; ?>" data-product-image="<?= htmlspecialchars((string) $product['image_url'], ENT_QUOTES, 'UTF-8') ?>"<?= (int) $product['quantity_available'] <= 0 ? ' disabled' : '' ?>>
                              <?= (int) $product['quantity_available'] <= 0 ? 'Out of stock' : 'Purchase' ?>
                            </button>
                          </div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                    <?php if (!$products): ?><div class="col-12 text-center text-muted py-5">Nothing is for sale in the store right now.</div><?php endif; ?>

                    <!-- Repeat Product Cards for each product -->
                  </div>
                </div>
              </div>
            </div> <!-- customized table -->
          </div> <!-- end section -->
        </div> <!-- .col-12 -->
      </div>



      <!-- Add Product -->
      <div class="modal fade" id="addModel" tabindex="-1" role="dialog" aria-labelledby="addModelLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="addModelLabel">Add New Product</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <form id="addProductForm">
                <div class="form-group">
                  <label for="add-product-name" class="col-form-label">Product Name: *</label>
                  <input type="text" class="form-control" id="add-product-name" name="add-product-name" required>
                </div>
                <div class="form-group">
                  <label for="add-product-description" class="col-form-label">Product Description:</label>
                  <textarea class="form-control" id="add-product-description" name="add-product-description"></textarea>
                </div>
                <div class="form-group">
                  <label for="add-product-price" class="col-form-label">Price: *</label>
                  <input type="number" class="form-control" id="add-product-price" name="add-product-price" required>
                </div>
                <div class="form-row">
                  <div class="form-group col-6">
                    <label for="add-product-category" class="col-form-label">Select category: *</label>
                    <select id="add-product-category" class="form-control select2 required" required name="add-product-category" required>
                      <?php
                      $query = "SELECT * FROM product_categories ORDER BY `product_categories`.`category_name` ASC";
                      $stmt = $pdo->prepare($query);
                      $stmt->execute();
                      $product_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                      if (count($product_categories) === 0) {
                        echo '<option value="" selected disabled>Nothing added yet</option>';
                      } else {
                        echo "<option value='' id='add-product-category' selected>Change Category</option>";
                        foreach ($product_categories as $category) :
                          $x = $category['category_id'];
                          $y = $category['category_name'];
                          echo "<option value='" . htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars((string) $y, ENT_QUOTES, 'UTF-8') . "</option>";
                        endforeach;
                      }
                      ?>
                    </select>
                  </div>
                  <div class="form-group col-6">
                    <label for="add-product-quantity" class="col-form-label">Stock:</label>
                    <input type="number" class="form-control" id="add-product-quantity" name="add-product-quantity" required>
                  </div>
                </div>
                <div class="form-group">
                  <label for="add-product-image" class="col-form-label">Product Image:</label>
                  <div class="custom-file">
                    <input type="file" class="custom-file-input" id="add-product-image" name="image">
                    <label class="custom-file-label" for="add-product-image">Choose file</label>
                  </div>
                  <img src="" class="img-thumbnail mt-2" id="add-product-thumbnail" style="display: none;" alt="Product Image">
                </div>
              </form>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-primary w-100" id="addProductBtn">Add Product</button>
            </div>
          </div>
        </div>
      </div>

      <script>
        // JavaScript code to update product image
        document.getElementById('add-product-image').addEventListener('change', function() {
          var fileInput = this;
          var imgThumbnail = document.getElementById('add-product-thumbnail');
          if (fileInput.files && fileInput.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
              imgThumbnail.src = e.target.result;
              imgThumbnail.style.display = 'block'; // Display the thumbnail
            };
            reader.readAsDataURL(fileInput.files[0]);
          }
        });
      </script>



      <!-- Edit Product -->
      <div class="modal fade" id="editModel" tabindex="-1" role="dialog" aria-labelledby="editModelLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="editModelLabel">Purchase</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <form id="editProductForm"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group col-12 align-self-center">
                  <img src="" class="img-thumbnail mt-2 col-12" id="edit-product-thumbnail" alt="Product Image" style="align-self: center;">
                </div>
                <div class="form-group col-12 align-self-center">
                  <label for="edit-product-quantity" class="col-form-label">Quantity:</label>
                  <input type="number" class="form-control" id="product-quantity" name="product-quantity" value='1' min="1" step="1" required>
                </div>
                You're about to buy <span id="edit-product-name"></span> at <span id="edit-product-price" class="text-nowrap"></span> each.
                <p class="h5 mt-3 mb-1">Total <span id="order-total" class="text-nowrap" aria-live="polite"></span></p>
                <p class="small text-muted mb-0">Press "Buy" to place your order. You pay the school afterwards.</p>

                <input type="hidden" id="product-id" name="product_id">
                <input type="hidden" id="p-price" name="p-price" required>
                <input type="hidden" id="p-name" name="p-name" required>

              </form>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-primary w-100" id="editProductBtn">Buy <span id="buy-product-name"></span></button>
            </div>
          </div>
        </div>
      </div>



      <!-- RemoveConfirmModal -->
      <div class="modal fade" id="confirmationModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="exampleModalLabel">Confirmation</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              Are you sure you want to delete designation?
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger confirm-remove">Remove</button>
            </div>
          </div>
        </div>
      </div>



      <!-- Loading Modal -->
      <div class="modal" id="loadingModal" tabindex="-1" role="dialog" aria-labelledby="loadingModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
          <div class="card col-12 loader">
            <div class="mt-4" style="align-self: center">
              <div class="logo mb-3">
                <img src="../assets/images/logo.jpg">
                <div class="clock">
                  <div class="hand hour"></div>
                  <div class="hand minute"></div>
                </div>
              </div>
              <strong>Processing <span class="dot-flashing"></span></strong>
            </div>
          </div>
        </div>
      </div>



      <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
    </main> <!-- main -->

  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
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

      // Create the close icon
      var closeIcon = document.createElement('i');
      closeIcon.className = 'fe fe-x'; // You can use any class for the close icon
      closeIcon.style.cursor = 'pointer'; // Change cursor to pointer
      closeIcon.style.marginLeft = '10px'; // Add some space between text and close icon
      closeIcon.onclick = function() {
        popup.remove(); // Remove the popup when clicked
      };
      popup.appendChild(closeIcon);

      document.body.appendChild(popup);

      // Automatically remove the popup after 10 seconds, unless closed manually
      setTimeout(function() {
        if (popup.parentNode) { // Check if popup is still in the DOM
          popup.remove();
        }
      }, 15000);
    }












    function naira(n) {
      return '₦' + Number(n).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function showTotal() {
      var n = parseInt($('#product-quantity').val(), 10);
      $('#order-total').text(naira((n > 0 ? n : 0) * (parseFloat($('#p-price').val()) || 0)));
    }

    $(document).ready(function() {
      $('#product-quantity').on('input change', showTotal);
      // The page was loaded again after an order, so that "left" is right: show the answer now.
      try {
        var placed = sessionStorage.getItem('storeOrder');
        sessionStorage.removeItem('storeOrder');
        if (placed) displayPopup(placed, true);
      } catch (e) { }
      $('.edit-product-btn').click(function() {
        // Get product details from data attributes
        var productId = $(this).data('product-id');
        var productName = $(this).data('product-name');
        var productDescription = $(this).data('product-description');
        var productPrice = $(this).data('product-price');
        var productCategory = $(this).data('product-category-id');
        var productQuantity = $(this).data('available-quantity');
        var productImage = $(this).data('product-image');

        // Set the modal input values with the product details
        $('#product-id').val(productId);
        $('#edit-product-name').text(productName);
        $('#p-name').val(productName); // hidden input: needs a value, not text
        $('#edit-product-description').val(productDescription);
        $('#edit-product-price').text(naira(productPrice));
        $('#p-price').val(productPrice);
        $('#product-quantity').val(1);
        showTotal();
        $('#edit-product-category').val(productCategory);
        $('#product-quantity').attr('max', productQuantity); // no more than what is left
        $('#edit-product-thumbnail').toggle(!!productImage);
        if (productImage) $('#edit-product-thumbnail').attr('src', <?= json_encode(school_upload_url($SCH, 'shop/')) ?> + encodeURIComponent(productImage));

        // Show the edit modal
        $('#editModel').modal('show');
      });
    });


    document.getElementById('editProductBtn').addEventListener('click', function() {
      var form = document.getElementById('editProductForm');
      if (!form.reportValidity()) return; // e.g. more than what is left
      var formData = new FormData(form);

      // Show the loading modal before sending the request
      $('#loadingModal').modal({
        backdrop: 'static',
        keyboard: false
      });

      // AJAX request to send form data
      var xhr = new XMLHttpRequest();
      xhr.open('POST', 'place-order.php', true);

      xhr.onload = function() {
        // Hide the loading modal once the request is completed
        $('#loadingModal').modal('hide');

        if (xhr.status === 200) {
          $('#editModel').modal('hide');
          try {
            sessionStorage.setItem('storeOrder', xhr.responseText);
            location.reload();
          } catch (e) { // no storage: at least the message
            displayPopup(xhr.responseText, true);
          }
        } else {
          // Error
          displayPopup(xhr.responseText || 'The order could not be placed. Please try again.', false);
        }
      };

      xhr.onerror = function() {
        // Hide the loading modal in case of an error
        $('#loadingModal').modal('hide');
        console.error('AJAX request failed');
        displayPopup('The order could not be sent. Check your connection and try again.', false);
      };

      xhr.send(formData);
    });
  </script>




</body>

</html>