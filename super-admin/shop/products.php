<?php require_once('../settings.php'); require_once __DIR__ . '/product-image.php'; require_once __DIR__ . '/sizes-form.php'; ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=0.1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Products - Shop | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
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

<body class="vertical light">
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
      $sizes = shop_sizes($pdo, array_column($products, 'id'));

      ?>

      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <!-- Small table -->
            <div>
              <div class="phead">
                <div>
                  <h1 class="page-title">Products</h1>
                </div>
                <div class="phead-actions">
                  <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addModel">
                    <span class="fe fe-plus fe-16 mr-2"></span>New product
                  </button>
                </div>
              </div>
              <div class="card shadow">
                <div class="card-body">
                  <div class="row">
                    <!-- Product Cards -->
                    <?php foreach ($products as $product): ?>
                      <div class="col-md-4 mb-4">
                        <div class="card h-100">
                          <!-- Category Overlay -->
                          <span class="badge badge-primary position-absolute p-1"
                            style="top: 10px; left: 0;   border-top-left-radius: 0px; border-bottom-left-radius: 0px;">
                            <?= htmlspecialchars((string) $product['category_name']) ?>
                          </span>
                          <img src="<?= htmlspecialchars(shop_image_url($product['image_url'])) ?>"
                            class="card-img-top h-60" alt="Product Image">
                          <div class="card-body d-flex flex-column">
                            <h5 class="card-title">
                              <?= htmlspecialchars((string) $product['name']) ?>
                            </h5>
                            <p class="card-text">
                              <?= htmlspecialchars((string) $product['description']) ?>
                            </p>
                            <div class="row">
                              <p class="col-6 h5 mb-2 card-text">
                                <?= '₦' . number_format((float) $product['price'], 2) ?>
                              </p>
                              <p class="col-6  mb-2 card-text">
                                <?php echo $product['quantity_available'] . ' In Stock'; ?>
                              </p>
                            </div>
                            <?php if (isset($sizes[(int) $product['id']])): ?>
                              <p class="small text-muted"><?= htmlspecialchars(implode(', ', array_map(static fn($z) => $z['label'] . ': ' . $z['quantity'], $sizes[(int) $product['id']]))) ?></p>
                            <?php endif; ?>
                            <button class="btn btn-primary mt-auto w-100 edit-product-btn"
                              data-product-id="<?php echo $product['id']; ?>"
                              data-product-name="<?php echo htmlspecialchars($product['name']); ?>"
                              data-product-description="<?php echo htmlspecialchars($product['description']); ?>"
                              data-product-category-id="<?php echo $product['category_id']; ?>"
                              data-category-name="<?= htmlspecialchars((string) $product['category_name']) ?>"
                              data-available-quantity="<?php echo $product['quantity_available']; ?>"
                              data-sizes="<?= htmlspecialchars((string) json_encode($sizes[(int) $product['id']] ?? [])) ?>"
                              data-product-price="<?php echo $product['price']; ?>"
                              data-product-image="<?= htmlspecialchars(shop_image_url($product['image_url'])) ?>">
                              Edit Product
                            </button>
                          </div>
                        </div>
                      </div>
                    <?php endforeach; ?>

                    <!-- Repeat Product Cards for each product -->
                  </div>
                </div>
              </div>
            </div> <!-- customized table -->
          </div> <!-- end section -->
        </div> <!-- .col-12 -->
      </div>



      <!-- Add Product -->
      <div class="modal fade" id="addModel" tabindex="-1" role="dialog" aria-labelledby="addModelLabel"
        aria-hidden="true">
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
                    <select id="add-product-category" class="form-control select2 required" required
                      name="add-product-category" required>
                      <?php
                      $query = "SELECT * FROM product_categories ORDER BY `product_categories`.`category_name` ASC";
                      $stmt = $pdo->prepare($query);
                      $stmt->execute();
                      $product_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                      if (count($product_categories) === 0) {
                        echo '<option value="" selected disabled>Nothing added yet</option>';
                      } else {
                        echo "<option value='' id='add-product-category' selected>Change Category</option>";
                        foreach ($product_categories as $category):
                          $x = $category['category_id'];
                          $y = $category['category_name'];
                          echo '<option value="' . (int) $x . '">' . htmlspecialchars((string) $y, ENT_QUOTES, 'UTF-8') . '</option>';
                        endforeach;
                      }
                      ?>
                    </select>
                  </div>
                  <div class="form-group col-6">
                    <label for="add-product-quantity" class="col-form-label">Stock:</label>
                    <input type="number" class="form-control" id="add-product-quantity" name="add-product-quantity"
                      required>
                  </div>
                </div>
                <?= shop_sizes_form('add') ?>
                <div class="form-group">
                  <label for="add-product-image" class="col-form-label">Product Image:</label>
                  <div class="custom-file">
                    <input type="file" class="custom-file-input" id="add-product-image" name="image">
                    <label class="custom-file-label" for="add-product-image">Choose file</label>
                  </div>
                  <img src="" class="img-thumbnail mt-2" id="add-product-thumbnail" style="display: none;"
                    alt="Product Image">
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
        document.getElementById('add-product-image').addEventListener('change', function () {
          var fileInput = this;
          var imgThumbnail = document.getElementById('add-product-thumbnail');
          if (fileInput.files && fileInput.files[0]) {
            var reader = new FileReader();
            reader.onload = function (e) {
              imgThumbnail.src = e.target.result;
              imgThumbnail.style.display = 'block'; // Display the thumbnail
            };
            reader.readAsDataURL(fileInput.files[0]);
          }
        });
      </script>



      <!-- Edit Product -->
      <div class="modal fade" id="editModel" tabindex="-1" role="dialog" aria-labelledby="editModelLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="editModelLabel">Edit Product</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <form id="editProductForm">
                <div class="form-group">
                  <label for="edit-product-name" class="col-form-label">Product Name: *</label>
                  <input type="text" class="form-control" id="edit-product-name" name="edit-product-name" required>
                </div>
                <div class="form-group">
                  <label for="edit-product-description" class="col-form-label">Product Description:</label>
                  <textarea class="form-control" id="edit-product-description"
                    name="edit-product-description"></textarea>
                </div>
                <div class="form-group">
                  <label for="edit-product-price" class="col-form-label">Price: *</label>
                  <input type="number" class="form-control" id="edit-product-price" name="edit-product-price" required>
                </div>
                <div class="form-row">
                  <div class="form-group col-6">
                    <label for="edit-categories" class="col-form-label">Select category: *</label>
                    <select id="edit-categories" class="form-control select2 required" required name="edit-category"
                      required>
                      <?php
                      $query = "SELECT * FROM product_categories ORDER BY `product_categories`.`category_name` ASC";
                      $stmt = $pdo->prepare($query);
                      $stmt->execute();
                      $product_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                      if (count($product_categories) === 0) {
                        echo '<option value="" selected disabled>Nothing added yet</option>';
                      } else {
                        echo "<option value='' id='edit-product-category' selected>Change Category</option>";
                        foreach ($product_categories as $category):
                          $x = $category['category_id'];
                          $y = $category['category_name'];
                          echo '<option value="' . (int) $x . '">' . htmlspecialchars((string) $y, ENT_QUOTES, 'UTF-8') . '</option>';
                        endforeach;
                      }
                      ?>
                    </select>
                  </div>
                  <div class="form-group col-6">
                    <label for="edit-product-quantity" class="col-form-label">Stock:</label>
                    <input type="hidden" id="edit-product-quantity-was" name="edit-product-quantity-was">
                    <input type="number" class="form-control" id="edit-product-quantity" name="edit-product-quantity"
                      required>
                  </div>
                </div>
                <?= shop_sizes_form('edit') ?>
                <div class="form-group">
                  <label for="edit-product-image" class="col-form-label">Product Image:</label>
                  <div class="custom-file">
                    <input type="file" class="custom-file-input" id="edit-product-image" name="image">
                    <label class="custom-file-label" for="edit-product-image">Choose file</label>
                  </div>
                  <img src="" class="img-thumbnail mt-2" id="edit-product-thumbnail" alt="Product Image">
                </div>
                <input type="hidden" id="edit-product-id" name="product_id">
              </form>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-danger" id="deleteProductBtn">Delete</button>
              <button type="button" class="btn btn-primary flex-fill" id="editProductBtn">Save changes</button>
            </div>
          </div>
        </div>
      </div>

      <script>
        // JavaScript code to update product image
        document.getElementById('edit-product-image').addEventListener('change', function () {
          var fileInput = this;
          var imgThumbnail = document.getElementById('edit-product-thumbnail');
          if (fileInput.files && fileInput.files[0]) {
            var reader = new FileReader();
            reader.onload = function (e) {
              imgThumbnail.src = e.target.result;
            };
            reader.readAsDataURL(fileInput.files[0]);
          }
        });
      </script>





      <!-- RemoveConfirmModal -->
      <div class="modal fade" id="confirmationModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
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
      }, 5000);
    }




    <?= shop_sizes_js() ?>

    // Add / edit / delete all answer with JSON {success, message}
    function sendProduct(url, formData, modal) {
      $.ajax({ url: url, type: 'POST', data: formData, processData: false, contentType: false, dataType: 'json' })
        .done(function (r) {
          displayPopup(r.message, r.success);
          if (r.success) { $(modal).modal('hide'); setTimeout(function () { location.reload(); }, 1000); }
        })
        .fail(function (x) { if (!x.getResponseHeader('X-Rinda-Demo')) displayPopup((x.responseJSON && x.responseJSON.message) || 'Could not reach the server. Please try again.', false); });
    }
    document.getElementById('addProductBtn').addEventListener('click', function () {
      sendProduct('add_product.php', new FormData(document.getElementById('addProductForm')), '#addModel');
    });

    $(document).ready(function () {
      $('.edit-product-btn').click(function () {
        // Get product details from data attributes
        var productId = $(this).data('product-id');
        var productName = $(this).data('product-name');
        var productDescription = $(this).data('product-description');
        var productPrice = $(this).data('product-price');
        var productCategory = $(this).data('product-category-id');
        var productQuantity = $(this).data('available-quantity');
        var productImage = $(this).data('product-image');

        // Set the modal input values with the product details
        $('#edit-product-id').val(productId);
        $('#edit-product-name').val(productName);
        $('#edit-product-description').val(productDescription);
        $('#edit-product-price').val(productPrice);
        $('#edit-categories').val(String(productCategory)).trigger('change');
        $('#edit-product-quantity, #edit-product-quantity-was').val(productQuantity);
        shopSizesFill($(this).data('sizes'));
        $('#edit-product-thumbnail').attr('src', productImage);
        $('#edit-product-image').val('');

        // Show the edit modal
        $('#editModel').modal('show');
      });
    });


    document.getElementById('editProductBtn').addEventListener('click', function () {
      sendProduct('update_product.php', new FormData(document.getElementById('editProductForm')), '#editModel');
    });
    document.getElementById('deleteProductBtn').addEventListener('click', function () {
      if (!confirm('Delete ' + $('#edit-product-name').val() + '? This cannot be undone.')) return;
      var fd = new FormData(); fd.append('product_id', $('#edit-product-id').val());
      sendProduct('delete_product.php', fd, '#editModel');
    });
  </script>




</body>

</html>