<?php
declare(strict_types=1);

// Load config to get school name safely (no auth guard, no DB exit)
require_once __DIR__ . '/../includes/config.php';
$school_name = get_school_name();

// ---- Security headers (safe defaults) ----
header('X-Frame-Options: DENY'); // prevent clickjacking
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

// ---- Session hardening ----
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
  || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

if (session_status() === PHP_SESSION_NONE) {
  // Use secure cookie params where possible
  session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $isHttps,     // only true on HTTPS
    'httponly' => true,
    'samesite' => 'Lax',      // Lax is good for login pages
  ]);

  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');

  session_start();
}

// CSRF token for this login form
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) < 32) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Login | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>

  <link rel="stylesheet" href="css/simplebar.css">
  <link href="overpass-font.css" rel="stylesheet">
  <link rel="stylesheet" href="css/feather.css">
  <link rel="stylesheet" href="css/daterangepicker.css">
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
      box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08);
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
      padding: 10px 16px;
      border-radius: 6px;
      font-size: 14px;
      z-index: 9999;
      display: flex;
      align-items: center;
      color: #fff;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
    }

    .popup.success {
      background-color: #28a745;
    }

    .popup.error {
      background-color: #dc3545;
    }

    .popup-icon {
      margin-right: 8px;
      font-weight: 700;
      line-height: 1;
    }
  </style>
</head>

<body class="light">
  <div class="container-fluid vh-100">
    <div class="row h-100">
      <div class="col-lg-6 login-left d-none d-lg-flex">
        <div>
          <div class="brand-logo mb-4 text-center">
            <a class="navbar-brand mx-auto mt-2 flex-fill text-center" href="./index.php">
              <svg version="1.1" id="logo" class="navbar-brand-img brand-md" xmlns="http://www.w3.org/2000/svg"
                xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 120 120" xml:space="preserve">
                <g>
                  <polygon class="st0" points="78,105 15,105 24,87 87,87   " />
                  <polygon class="st0" points="96,69 33,69 42,51 105,51   " />
                  <polygon class="st0" points="78,33 15,33 24,15 87,15   " />
                </g>
              </svg>
            </a>
          </div>
          <h1>Welcome to Rinda AMS</h1>
          <p>Empowering Education, Empowering You.<br>Sign in to access your dashboard and resources.</p>
        </div>
      </div>

      <div class="col-lg-6 login-right d-flex align-items-center justify-content-center">
        <div class="w-100" style="max-width: 400px;">
          <form id="loginForm" class="mx-auto text-center" method="post" action="validate_login.php" novalidate>
            <a class="navbar-brand mx-auto mt-2 flex-fill text-center d-lg-none mb-4" href="./index.php">
              <svg version="1.1" id="logo" class="navbar-brand-img brand-md" xmlns="http://www.w3.org/2000/svg"
                xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 120 120" xml:space="preserve">
                <g>
                  <polygon class="st0" points="78,105 15,105 24,87 87,87   " />
                  <polygon class="st0" points="96,69 33,69 42,51 105,51   " />
                  <polygon class="st0" points="78,33 15,33 24,15 87,15   " />
                </g>
              </svg>
            </a>

            <input type="hidden" id="csrf_token" name="csrf_token"
              value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="form-group">
              <label for="inputEmail" class="sr-only">Email address</label>
              <input type="email" id="inputEmail" name="email" class="form-control form-control-lg"
                placeholder="Email address" autocomplete="username" inputmode="email" required autofocus>
            </div>

            <div class="form-group">
              <label for="inputPassword" class="sr-only">Password</label>
              <input type="password" id="inputPassword" name="password" class="form-control form-control-lg"
                placeholder="Password" autocomplete="current-password" required>
            </div>

            <div class="checkbox mb-3 text-left">
              <label>
                <input type="checkbox" id="rememberMe" name="remember_me" value="1"> Stay logged in
              </label>
            </div>

            <button id="loginBtn" class="btn btn-lg btn-primary btn-block w-100" type="submit">
              Let me in
            </button>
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
  <script src="js/daterangepicker.js"></script>
  <script src="js/jquery.stickOnScroll.js"></script>
  <script src="js/tinycolor-min.js"></script>
  <script src="js/config.js"></script>
  <script src="js/apps.js"></script>

  <script>
    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var icon = document.createElement('span');
      icon.className = 'popup-icon';
      icon.textContent = success ? 'OK' : 'X';
      popup.appendChild(icon);

      var text = document.createElement('span');
      text.textContent = message;
      popup.appendChild(text);

      document.body.appendChild(popup);

      setTimeout(function () {
        popup.remove();
      }, 5000);
    }

    $(function () {
      var $form = $('#loginForm');
      var $btn = $('#loginBtn');

      $form.on('submit', function (event) {
        event.preventDefault();

        var email = $.trim($('#inputEmail').val() || '');
        var password = $('#inputPassword').val() || '';
        var rememberMe = $('#rememberMe').is(':checked') ? 1 : 0;
        var csrfToken = $('#csrf_token').val();

        if (!email || !password) {
          displayPopup('Please provide both email and password.', false);
          return;
        }

        $btn.prop('disabled', true).text('Signing in...');

        $.ajax({
          type: 'POST',
          url: 'validate_login.php',
          data: {
            email: email,
            password: password,
            remember_me: rememberMe,
            csrf_token: csrfToken
          },
          dataType: 'json'
        })
          .done(function (response) {
            if (response && response.success) {
              displayPopup(response.message || 'Login successful.', true);
              window.location.href = response.redirect_url || 'academics/';
            } else {
              displayPopup((response && response.message) ? response.message : 'Incorrect email or password.', false);
              window.location.href = response.redirect_url
            }
          })
          .fail(function (xhr) {
            var fallbackMessage = 'Unable to process login. Please try again.';
            var message =
              (xhr.responseJSON && xhr.responseJSON.message) ||
              fallbackMessage;

            displayPopup(message, false);
          })
          .always(function () {
            $btn.prop('disabled', false).text('Let me in');
          });
      });
    });
  </script>


  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    gtag('js', new Date());
    gtag('config', 'UA-56159088-1');
  </script>
</body>

</html>