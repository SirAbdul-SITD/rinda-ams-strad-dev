<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="logo.jpg">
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
    body {
      margin: 0;
      padding: 0;
      font-family: 'Overpass', sans-serif;
      height: 100vh;
      overflow: hidden;
    }

    .login-container {
      display: flex;
      height: 100vh;
      width: 100%;
    }

    .left-section {
      flex: 1;
      background-color: #1A66E0;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      padding: 40px;
      color: white;
    }

    .logo-circle {
      width: 80px;
      height: 80px;
      background-color: white;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 30px;
    }

    .logo-icon {
      width: 40px;
      height: 30px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .logo-line {
      height: 4px;
      background-color: #1A66E0;
      border-radius: 2px;
    }

    .welcome-text {
      text-align: center;
      max-width: 400px;
    }

    .welcome-text h1 {
      font-size: 2.5rem;
      font-weight: bold;
      margin-bottom: 20px;
      line-height: 1.2;
    }

    .welcome-text p {
      font-size: 1.1rem;
      line-height: 1.6;
      opacity: 0.9;
    }

    .right-section {
      flex: 1;
      background-color: #F8F8F8;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px;
    }

    .login-form {
      width: 100%;
      max-width: 500px;
    }

    .form-logo {
      text-align: center;
      margin-bottom: 30px;
    }

    .form-logo img {
      width: 60px;
      height: 60px;
      border-radius: 50%;
    }

    .form-title {
      text-align: center;
      font-size: 1.5rem;
      font-weight: 600;
      color: #333;
      margin-bottom: 40px;
      margin-top: 20px;
    }

    .form-group {
      margin-bottom: 25px;
      margin-top: 15px;
    }

    .form-control {
      width: 100%;
      padding: 18px 20px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 16px;
      transition: border-color 0.3s ease;
      box-sizing: border-box;
      color: #000;
    }

    .form-control:focus {
      outline: none;
      border-color: #1A66E0;
      box-shadow: 0 0 0 2px rgba(26, 102, 224, 0.2);
    }

    .form-control::placeholder {
      color: #999;
    }

    .checkbox-group {
      display: flex;
      align-items: center;
      margin-bottom: 30px;
      margin-top: 10px;
    }

    .checkbox-group input[type="checkbox"] {
      margin-right: 10px;
      width: 18px;
      height: 18px;
    }

    .checkbox-group label {
      color: #666;
      font-size: 14px;
    }

    .login-btn {
      width: 100%;
      padding: 18px;
      background-color: #1A66E0;
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.3s ease;
      margin-top: 10px;
    }

    .login-btn:hover {
      background-color: #1557c0;
    }

    .additional-links {
      margin-top: 40px;
      display: flex;
      gap: 15px;
    }

    .additional-links a {
      flex: 1;
      text-decoration: none;
    }

    .additional-btn {
      width: 100%;
      padding: 15px;
      background-color: #1A66E0;
      color: white;
      border: none;
      border-radius: 6px;
      font-size: 14px;
      cursor: pointer;
      transition: background-color 0.3s ease;
    }

    .additional-btn:hover {
      background-color: #1557c0;
    }

    .footer-text {
      text-align: center;
      color: #999;
      font-size: 12px;
      margin-top: 40px;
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
      .login-container {
        flex-direction: column;
      }
      
      .left-section {
        flex: none;
        height: 200px;
        padding: 20px;
      }
      
      .welcome-text h1 {
        font-size: 1.8rem;
      }
      
      .welcome-text p {
        font-size: 1rem;
      }
      
      .right-section {
        flex: 1;
        padding: 20px;
      }
    }
  </style>
</head>

<body>
  <div class="login-container">
    <!-- Left Section - Blue Background -->
    <div class="left-section">
      <!-- <div class="logo-circle">
        <div class="logo-icon">
          <div class="logo-line"></div>
          <div class="logo-line"></div>
          <div class="logo-line"></div>
        </div>
      </div> -->
      <div class="welcome-text">
        <h1>Welcome to Rinda AMS</h1>
        <p>Empowering Education, Empowering You.<br>Sign in to access your dashboard and resources.</p>
      </div>
    </div>

    <!-- Right Section - White Background -->
    <div class="right-section">
      <div class="login-form">
        <div class="form-logo">
          <img src="logo.jpg" alt="Rinda AMS Logo">
        </div>
        <h2 class="form-title">Sign in</h2>
        
        <form>
          <div class="form-group">
            <input type="email" id="inputEmail" class="form-control" placeholder="Email address" required autofocus>
          </div>
          <div class="form-group">
            <input type="password" id="inputPassword" class="form-control" placeholder="Password" required>
          </div>
          <div class="checkbox-group">
            <input type="checkbox" id="remember-me" value="remember-me">
            <label for="remember-me">Stay logged in</label>
          </div>
          <button class="login-btn" type="submit">Let me in</button>
        </form>

        <div class="additional-links">
          <a href="forgot-password.php">
            <button class="additional-btn" type="button">Reset Password</button>
          </a>
          <a href="register.php">
            <button class="additional-btn" type="button">Create Account</button>
          </a>
        </div>

        <p class="footer-text">Powered By STRAD Africa © 2024</p>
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
          url: 'validate_login.php', // Update with your PHP file for validating login
          data: {
            email: email,
            password: password
          },
          dataType: 'json',
          success: function(response) {
            if (response.success) {
              displayPopup(response.message, true);

              // Redirect to index.php
              window.location.href = response.redirect_url;
            } else {
              displayPopup(response.message, false); // Show error message if login fails
            }
          },
          error: function(xhr, status, error) {
            console.error(xhr.responseText); // Log any errors to the console
            displayPopup(response.message, false); // Show generic error message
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