<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="favicon.ico">
  <title>Login - Rinda AMS</title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="css/simplebar.css">
  <!-- Fonts CSS -->
  <link href="overpass-font.css" rel="stylesheet">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="css/feather.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="css/app-dark.css" id="darkTheme" disabled>
  <style>
    .login-left {
      background: #0056b3;
      color: #fff;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
    }
    .login-left .brand-logo {
      width: 90px;
      height: 90px;
      margin-bottom: 1.5rem;
      border-radius: 50%;
      background: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 4px 24px rgba(0,0,0,0.08);
    }
    .login-left h1 {
      font-weight: 700;
      font-size: 2.7rem;
      color: #fff;
      margin-bottom: 0.3rem;
    }
    .login-left p {
      font-size: 1.2rem;
      opacity: 0.95;
      margin-bottom: 0;
    }
    .login-right {
      display: flex;
      align-items: center;
      min-height: 100vh;
      background: #f8f9fa;
    }
    @media (max-width: 991.98px) {
      .login-left {
        min-height: 200px;
        padding: 2rem 1rem;
      }
      .login-right {
        min-height: auto;
        padding: 2rem 1rem;
      }
    }
    .popup {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 15px 25px;
      border-radius: 8px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      background-color: rgba(0, 10, 5, 0.9);
      color: #fff;
      box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }
    .popup.success {
      background-color: #28a745;
      color: #fff;
    }
    .popup.error {
      background-color: #dc3545;
      color: white;
    }
    .popup i {
      margin-right: 8px;
    }
  </style>
</head>

<body class="light ">
  <div class="container-fluid vh-100">
    <div class="row h-100">
      <!-- Left Side: Brand & Welcome -->
      <div class="col-lg-6 login-left d-none d-lg-flex">
        <div>
          <div class="brand-logo mb-4 text-center">
            <!-- <img src="../assets/images/logo.jpg" alt="Brand Logo" style="width: 70px; height: 70px; border-radius: 50%;"> -->
            <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="./index.php">
              <svg version="1.1" id="logo" class="navbar-brand-img brand-md" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 120 120" xml:space="preserve">
                <g>
                  <polygon class="st0" points="78,105 15,105 24,87 87,87 	" />
                  <polygon class="st0" points="96,69 33,69 42,51 105,51 	" />
                  <polygon class="st0" points="78,33 15,33 24,15 87,15 	" />
                </g>
              </svg>
            </a>
          </div>
          <h1>Welcome to Rinda AMS</h1>
          <p>Empowering Education, Empowering You.<br>Sign in to access your dashboard and resources.</p>
        </div>
      </div>
      <!-- Right Side: Login Form -->
      <div class="col-lg-6 login-right d-flex align-items-center justify-content-center">
        <div class="w-100" style="max-width: 400px;">
          <form class="mx-auto text-center">
            <a class="navbar-brand mx-auto mt-2 flex-fill text-center d-lg-none mb-4" href="./index.php">
              <img src="../assets/images/logo.jpg" alt="Brand Logo" style="width: 60px; height: 60px; border-radius: 50%;">
            </a>
            <h1 class="h5 mb-3"></h1>
            <div class="form-group">
              <label for="inputEmail" class="sr-only">Email address</label>
              <input type="email" id="inputEmail" class="form-control form-control-lg" placeholder="Email address" required autofocus>
            </div>
            <div class="form-group">
              <label for="inputPassword" class="sr-only">Password</label>
              <input type="password" id="inputPassword" class="form-control form-control-lg" placeholder="Password" required>
            </div>
            <div class="checkbox mb-3 text-left">
              <label>
                <input type="checkbox" value="remember-me"> Stay logged in </label>
            </div>
            <button class="btn btn-lg btn-primary btn-block w-100" type="submit">Let me in</button>
          </form>
        </div>
      </div>
    </div>
  </div>
  <script src="js/jquery.min.js"></script>
  <script src="js/popper.min.js"></script>
  <script src="js/moment.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <script src="js/simplebar.min.js"></script>
  <script src='js/daterangepicker.js'></script>
  <script src='js/jquery.stickOnScroll.js'></script>
  <script src="js/tinycolor-min.js"></script>
  <script src="js/config.js"></script>
  <script src="js/apps.js"></script>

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

      setTimeout(function() {
        popup.remove();
      }, 5000);
    }




    document.addEventListener('DOMContentLoaded', function() {
      const loginForm = document.querySelector('form');

      loginForm.addEventListener('submit', function(event) {
        event.preventDefault();

        const email = document.getElementById('inputEmail').value;
        const password = document.getElementById('inputPassword').value;

        // AJAX request to validate credentials
        $.ajax({
          type: 'POST',
          url: window.location.origin + '/strad/staffs/validate_login.php', // Use absolute path
          data: {
            email: email,
            password: password
          },
          dataType: 'json',
          beforeSend: function() {
            console.log('Sending AJAX request to:', window.location.origin + '/strad/staffs/validate_login.php');
            console.log('Email:', email);
            console.log('Password length:', password.length);
          },
          success: function(response) {
            console.log('Success response:', response);
            if (response.success) {
              displayPopup(response.message, true);

              // Redirect to index.php
              window.location.href = response.redirect_url;
            } else {
              displayPopup(response.message, false); // Show error message if login fails
            }
          },
          error: function(xhr, status, error) {
            console.error('AJAX Error:', status, error);
            console.error('Response Text:', xhr.responseText);
            console.error('Status Code:', xhr.status);
            console.error('Response Headers:', xhr.getAllResponseHeaders());
            
            // Check if the response contains a successful JSON response despite the error
            if (xhr.status === 200) {
              try {
                var response = JSON.parse(xhr.responseText);
                if (response.success) {
                  console.log('Success response found in error callback:', response);
                  displayPopup(response.message, true);
                  // Redirect to the specified URL
                  window.location.href = response.redirect_url;
                  return;
                }
              } catch(e) {
                console.log('Could not parse response as JSON');
              }
            }
            
            // Try to parse response if it's JSON
            try {
              var response = JSON.parse(xhr.responseText);
              displayPopup(response.message || 'Login failed. Please try again.', false);
            } catch(e) {
              displayPopup('Login failed. Please try again.', false);
            }
          }
        });
      });
    });
  </script>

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
</body>

</html>