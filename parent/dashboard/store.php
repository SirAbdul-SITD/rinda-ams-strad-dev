<?php require_once('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=0.1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Products - Shop | Grithal Academy</title>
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
</head>

<body class="vertical  light  ">
  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <!--<form class="form-inline mr-auto searchform text-muted">-->
      <!--  <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"-->
      <!--    placeholder="Type something..." aria-label="Search">-->
      <!--</form>-->
      <ul class="nav">
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="#" id="modeSwitcher" data-mode="light">
            <i class="fe fe-sun fe-16"></i>
          </a>
        </li>
        <!-- <li class="nav-item">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-shortcut">
            <span class="fe fe-grid fe-16"></span>
          </a>
        </li> -->
        <li class="nav-item nav-notif">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-notif">
            <span class="fe fe-bell fe-16"></span>

          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <?php
              if ($photo != null) { ?>
                <img src="<?= htmlspecialchars($SCH['site_url']) ?>/uploads/parent-profiles/<?= $photo ?>" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="<?= htmlspecialchars($SCH['site_url']) ?>/uploads/parent-profiles/placeholder.png" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class=" col-12 text-left">
              <p style="padding: 0%; margin: 0%;">
                <?= $full_name; ?>
              </p>
              <strong>
                <?= $account_type; ?>
              </strong>
            </div>
            <hr width="80%">
            <!-- <a class="dropdown-item" href="../profile">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a> -->
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>
    <aside class="sidebar-left border-right bg-white shadow" id="leftSidebar" data-simplebar>
      <a href="#" class="btn collapseSidebar toggle-btn d-lg-none text-muted ml-2 mt-3" data-toggle="toggle">
        <i class="fe fe-x"><span class="sr-only"></span></i>
      </a>
      <nav class="vertnav navbar navbar-light">
        <!-- nav bar -->
        <div class="w-100 mb-4 d-flex">
          <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="./index.php">
            <span class="avatar avatar-sm mt-2">
              <img src="../assets/images/logo.jpg" size="20" alt="..." class="avatar-img rounded-circle">
            </span>
          </a>
        </div>

        <!-- Dashboard -->
        <p class="text-muted nav-heading mt-4 mb-1">
          <span>Dashboard</span>
        </p>
        <ul class="navbar-nav flex-fill w-100 mb-2">
          <li class="nav-item">
            <a class="nav-link" href="index.php">
              <i class="fe fe-codesandbox fe-16"></i>
              <span class="ml-3 item-text">Dashboard</span>
              </i>
            </a>
          </li>

          <li class="nav-item">
            <a class="nav-link" href="invoices.php">
              <i class="fe fe-dollar-sign  fe-16"></i>
              <span class="ml-3 item-text">Invoices</span>
              </i>
            </a>
          </li>

          <!-- Admission -->
          <p class="text-muted nav-heading mt-4 mb-1">
            <span>Extras</span>
          </p>
          <ul class="navbar-nav flex-fill w-100 mb-2">



            <li class="nav-item">
              <a class="nav-link" href="breakfast.php">
                <i class="fe fe-coffee  fe-16"></i>
                <span class="ml-3 item-text">Breakfast</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link" href="lunch.php">
                <i class="fe fe-slack  fe-16"></i>
                <span class="ml-3 item-text">Lunch</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link" href="shuttle.php">
                <i class="fe fe-truck  fe-16"></i>
                <span class="ml-3 item-text">Shuttle</span>
                </i>
              </a>
            </li>



            <li class="nav-item">
              <a class="nav-link" href="iep.php">
                <i class="fe fe-briefcase  fe-16"></i>
                <span class="ml-3 item-text">IEP</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link" href="shadow.php">
                <i class="fe fe-award  fe-16"></i>
                <span class="ml-3 item-text">Shadow</span>
                </i>
              </a>
            </li>


          </ul>

          <!-- Store -->
          <p class="text-muted nav-heading mt-4 mb-1">
            <span>Store</span>
          </p>
          <ul class="navbar-nav flex-fill w-100 mb-2">
            <li class="nav-item active">
              <a class="nav-link text-primary" href="#">
                <i class="fe fe-shopping-cart fe-16"></i>
                <span class="ml-3 item-text">Store</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link" href="orders.php">
                <i class="fe fe-shopping-bag  fe-16"></i>
                <span class="ml-3 item-text">Orders</span>
                </i>
              </a>
            </li>


          </ul>

          <!-- Extra -->
          <p class="text-muted nav-heading mt-4 mb-1">
            <span>Infomation</span>
          </p>
          <ul class="navbar-nav flex-fill w-100 mb-2">
            <li class="nav-item">
              <a class="nav-link" href="application.php">
                <i class="fe fe-mail fe-16"></i>
                <span class="ml-3 item-text">Application</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link" href="past-results.php">
                <i class="fe fe-file-text  fe-16"></i>
                <span class="ml-3 item-text">Results</span>
                </i>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="timeline.php">
                <i class="fe fe-mail fe-16"></i>
                <span class="ml-3 item-text">Events</span>
                </i>
              </a>
            </li>


            <!-- <li class="nav-item">
              <a class="nav-link" href="disable-student.php">
                <i class="fe fe-mail fe-16"></i>
                <span class="ml-3 item-text">Messages</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link" href="disable-student.php">
                <i class="fe fe-help-circle  fe-16"></i>
                <span class="ml-3 item-text">Make Enquiry</span>
                </i>
              </a>
            </li>

            <li class="nav-item">
              <a class="nav-link" href="disable-student.php">
                <i class="fe fe-frown fe-16"></i>
                <span class="ml-3 item-text">Send Complaints</span>
                </i>
              </a>
            </li>  -->

            <li class="nav-item">
              <a class="nav-link" href="#">
                <i class="fe fe-info fe-16"></i>
                <span class="ml-3 item-text">About Grithal</span>
                </i>
              </a>
            </li>

          </ul>
      </nav>
    </aside>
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
          <div class="col-11">
            <!-- Small table -->
            <div class="col-md-12 my-4">
              <div class="row align-items-center my-3">
                <div class="col">
                  <h2 class="h4 mb-1">Shop Products</h2>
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
                            <?php echo $product['category_name']; ?>
                          </span>
                          <img src="<?= htmlspecialchars(school_upload_url($SCH, 'shop/')) ?><?= rawurlencode(basename((string) $product['image_url'])) ?>" class="card-img-top h-60" alt="Product Image">
                          <div class="card-body d-flex flex-column">
                            <h5 class="card-title">
                              <?php echo $product['name']; ?>
                            </h5>
                            <p class="card-text">
                              <?php echo $product['description']; ?>
                            </p>
                            <div class="row">
                              <p class="col-6 h5 mb-2 card-text">
                                <?php $formatted_amount = '₦' . number_format($product['price'], 2);
                                echo $formatted_amount; ?>
                              </p>

                            </div>
                            <button class="btn btn-primary mt-auto w-100 edit-product-btn" data-product-id="<?php echo $product['id']; ?>" data-product-name="<?php echo htmlspecialchars($product['name']); ?>" data-product-description="<?php echo htmlspecialchars($product['description']); ?>" data-product-category-id="<?php echo $product['category_id']; ?>" data-category-name="<?php echo $product['category_name']; ?>" data-available-quantity="<?php echo $product['quantity_available']; ?>" data-product-price="<?php echo $product['price']; ?>" data-product-image="<?php echo $product['image_url']; ?>">
                              Purchase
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
                        echo '<option value="" selected disabled>None added Yet!</option>';
                      } else {
                        echo "<option value='' id='add-product-category' selected>Change Category</option>";
                        foreach ($product_categories as $category) :
                          $x = $category['category_id'];
                          $y = $category['category_name'];
                          echo "<option value=$x>$y</option>";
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
              <h5 class="modal-title" id="editModelLabel">Purcase</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <form id="editProductForm">
                <div class="form-group col-12 align-self-center">
                  <img src="" class="img-thumbnail mt-2 col-12" id="edit-product-thumbnail" alt="Product Image" style="align-self: center;">
                </div>
                <div class="form-group col-12 align-self-center">
                  <label for="edit-product-quantity" class="col-form-label">Stock:</label>
                  <input type="number" class="form-control" id="product-quantity" name="product-quantity" value='1' required>
                </div>
                You're about to purcase <span id="edit-product-name"></span> at ₦<span id="edit-product-price"></span>/1. Click on the "Buy" button to proceed with your order.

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
      <div class="modal fade" id="loadingModal" tabindex="-1" role="dialog" aria-labelledby="loadingModalTitle" aria-hidden="true">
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



      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5> <button type="button" class="close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span> </button>
            </div>
            <div class="modal-body">
              <div class="list-group list-group-flush my-n3">
                <div class="list-group-item bg-transparent">
                  <div class="row align-items-center">
                    <div class="col text-center"> <small><strong>You're well up to date</strong></small>
                      <div class="my-0 text-muted small">No notifications available</div>
                    </div>
                  </div>
                </div>
              </div> <!-- / .list-group -->
            </div>
            <div class="modal-footer"> <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal" disabled>Clear All</button> </div>
          </div>
        </div>
      </div>
      <div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Control Panel</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body px-5">
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../administration/" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center">
                      <i class="fe fe-cpu fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-primary">Dashboard</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../academics/" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center">
                      <i class="fe fe-user-plus fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-primary">Academics</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../lms" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center">
                      <i class="fe fe-trello fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-primary">E-Learning</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../messages" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center">
                      <i class="fe fe-mail fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-primary">Messages</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../shop" style="text-decoration: none;">
                    <div class="squircle bg-success justify-content-center">
                      <i class="fe fe-shopping-bag fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-success">Shop</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../hr/" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center text-white">
                      <i class="fe fe-users fe-32 align-self-center"></i>
                    </div>
                    <p class="text-primary">HR</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../assessments" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center">
                      <i class="fe fe-check-circle fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-primary">Assessments</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-primary justify-content-center">
                      <i class="fe fe-settings fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-primary">Settings</p>
                  </a>
                </div>
              </div>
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
  <!-- Global site tag (gtag.js) - Google Analytics -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=UA-56159088-1"></script>
  <script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
      dataLayer.push(arguments);
    }
    gtag('js', new Date());
    gtag('config', 'UA-56159088-1');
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





    document.getElementById('addProductBtn').addEventListener('click', function() {
      var form = document.getElementById('addProductForm');
      var formData = new FormData(form);

      // AJAX request to send form data
      var xhr = new XMLHttpRequest();
      xhr.open('POST', 'add_product.php', true);
      xhr.onload = function() {
        if (xhr.status === 200) {
          // Success
          console.log(xhr.responseText);
          // Optionally, close the modal or display a success message
          $('#addModel').modal('hide');
          // Refresh the product list or perform any other necessary action
        } else {
          // Error
          console.error('Error occurred while adding product');
        }
      };
      xhr.onerror = function() {
        console.error('AJAX request failed');
      };
      xhr.send(formData);
    });






    $(document).ready(function() {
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
        $('#p-name').text(productName);
        $('#edit-product-description').val(productDescription);
        $('#edit-product-price').text(productPrice);
        $('#p-price').val(productPrice);
        $('#edit-product-category').val(productCategory);
        $('#edit-product-quantity').val(productQuantity);
        $('#edit-product-thumbnail').attr('src', <?= json_encode(school_upload_url($SCH, 'shop/')) ?> + encodeURIComponent(productImage));

        // Show the edit modal
        $('#editModel').modal('show');
      });
    });


    document.getElementById('editProductBtn').addEventListener('click', function() {
      var form = document.getElementById('editProductForm');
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
          // Success
          displayPopup(xhr.responseText, true);
          // Optionally, close the edit modal or display a success message
          $('#editModel').modal('hide');
        } else {
          // Error
          displayPopup('Error occurred while updating product', false);
        }
      };

      xhr.onerror = function() {
        // Hide the loading modal in case of an error
        $('#loadingModal').modal('hide');
        console.error('AJAX request failed');
        displayPopup('AJAX request failed', false);
      };

      xhr.send(formData);
    });
  </script>




</body>

</html>