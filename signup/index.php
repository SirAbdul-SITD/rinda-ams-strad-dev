<?php
declare(strict_types=1);

// Load config
require_once __DIR__ . '/../includes/config.php';

// ---- Security headers ----
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

// ---- Session hardening ----
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

// CSRF token for this form
if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) < 32) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// School name (safe)
$school_name = get_school_name();

// This page only works for first-time setup: once any super admin exists it is
// closed, so nobody can make themselves an admin from the open internet.
// If the count cannot be read we fail closed.
$existingAccounts = -1;
try {
    $pdo = create_pdo();
    $stmt = $pdo->query("SELECT COUNT(*) FROM super_admin");
    $existingAccounts = (int) $stmt->fetchColumn();
} catch (Throwable $e) {
    error_log('signup/index.php count failed: ' . $e->getMessage());
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Create a super admin account">
    <meta name="author" content="">
    <link rel="icon" href="<?php require_once __DIR__ . '/../includes/school-logo.php'; echo school_logo_src('../super-admin/assets/images/logo.jpg'); ?>">
    <title>Create Super Admin | <?= htmlspecialchars($school_name) ?></title>

    <link rel="stylesheet" href="../super-admin/css/simplebar.css">
    <link href="../super-admin/overpass-font.css" rel="stylesheet">
    <link rel="stylesheet" href="../super-admin/css/feather.css">
    <link rel="stylesheet" href="../super-admin/css/app-light.css" id="lightTheme">
    <link rel="stylesheet" href="../super-admin/css/app-dark.css" id="darkTheme" disabled>

    <style>
        .signup-left {
            background: #0056b3;
            color: #fff;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 2rem;
        }

        .signup-left .brand-logo {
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

        .signup-left h1 {
            font-weight: 700;
            font-size: 2.4rem;
            color: #fff;
            margin-bottom: 0.3rem;
        }

        .signup-left p {
            font-size: 1.1rem;
            opacity: 0.95;
            margin-bottom: 0;
        }

        .signup-right {
            display: flex;
            align-items: center;
            min-height: 100vh;
            background: #f8f9fa;
            padding: 2rem 1rem;
        }

        @media (max-width: 991.98px) {
            .signup-left {
                min-height: 200px;
                padding: 2rem 1rem;
            }

            .signup-right {
                min-height: auto;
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

        .info-banner {
            background: #fff3cd;
            border: 1px solid #ffeeba;
            color: #856404;
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 1rem;
        }
    </style>
</head>

<body class="light">
    <div class="container-fluid vh-100">
        <div class="row h-100">
            <div class="col-lg-6 signup-left d-none d-lg-flex">
                <div>
                    <div class="brand-logo mb-4 text-center">
                        <svg version="1.1" id="logo" class="navbar-brand-img brand-md" xmlns="http://www.w3.org/2000/svg"
                            x="0px" y="0px" viewBox="0 0 120 120" xml:space="preserve">
                            <g>
                                <polygon class="st0" points="78,105 15,105 24,87 87,87" />
                                <polygon class="st0" points="96,69 33,69 42,51 105,51" />
                                <polygon class="st0" points="78,33 15,33 24,15 87,15" />
                            </g>
                        </svg>
                    </div>
                    <h1>Create Super Admin</h1>
                    <p>Set up a new super administrator account for <?= htmlspecialchars($school_name) ?>.</p>
                </div>
            </div>

            <div class="col-lg-6 signup-right d-flex align-items-center justify-content-center">
                <div class="w-100" style="max-width: 460px;">
                    <?php if ($existingAccounts !== 0): ?>
                        <h2 class="h4 mb-3 text-center">Already set up</h2>
                        <p class="text-muted text-center mb-4">This school already has its main account, so new
                            admin accounts can only be added by an existing administrator after signing in.</p>
                        <p class="text-center"><a class="btn btn-primary" href="../super-admin/login.php">Go to sign in</a></p>
                    <?php else: ?>
                    <h2 class="h4 mb-3 text-center">Sign Up</h2>
                    <p class="text-muted text-center mb-4">Create a new super admin account.</p>

                    <form id="signupForm" class="mx-auto" method="post" action="process.php" novalidate>
                        <input type="hidden" id="csrf_token" name="csrf_token"
                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="firstName">First Name</label>
                                <input type="text" id="firstName" name="first_name" class="form-control form-control-lg"
                                    placeholder="First name" required autofocus>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="lastName">Last Name</label>
                                <input type="text" id="lastName" name="last_name" class="form-control form-control-lg"
                                    placeholder="Last name" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputEmail">Email address</label>
                            <input type="email" id="inputEmail" name="email" class="form-control form-control-lg"
                                placeholder="you@example.com" autocomplete="username" required>
                        </div>

                        <div class="form-group">
                            <label for="inputPassword">Password</label>
                            <input type="password" id="inputPassword" name="password" class="form-control form-control-lg"
                                placeholder="At least 8 characters" autocomplete="new-password" required>
                        </div>

                        <div class="form-group">
                            <label for="inputConfirmPassword">Confirm Password</label>
                            <input type="password" id="inputConfirmPassword" name="confirm_password"
                                class="form-control form-control-lg" placeholder="Repeat password"
                                autocomplete="new-password" required>
                        </div>

                        <button id="signupBtn" class="btn btn-lg btn-primary btn-block w-100" type="submit">
                            Create Account
                        </button>

                        <p class="text-center mt-3 mb-0">
                            Already have an account?
                            <a href="../super-admin/login.php">Sign in</a>
                        </p>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="../super-admin/js/jquery.min.js"></script>
    <script src="../super-admin/js/popper.min.js"></script>
    <script src="../super-admin/js/bootstrap.min.js"></script>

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
            var $form = $('#signupForm');
            var $btn = $('#signupBtn');

            $form.on('submit', function (event) {
                event.preventDefault();

                var firstName = $.trim($('#firstName').val() || '');
                var lastName = $.trim($('#lastName').val() || '');
                var email = $.trim($('#inputEmail').val() || '');
                var password = $('#inputPassword').val() || '';
                var confirmPassword = $('#inputConfirmPassword').val() || '';
                var csrfToken = $('#csrf_token').val();

                if (!firstName || !lastName || !email || !password || !confirmPassword) {
                    displayPopup('Please fill in all fields.', false);
                    return;
                }

                if (password.length < 8) {
                    displayPopup('Password must be at least 8 characters.', false);
                    return;
                }

                if (password !== confirmPassword) {
                    displayPopup('Passwords do not match.', false);
                    return;
                }

                $btn.prop('disabled', true).text('Creating account...');

                $.ajax({
                    type: 'POST',
                    url: 'process.php',
                    data: {
                        first_name: firstName,
                        last_name: lastName,
                        email: email,
                        password: password,
                        confirm_password: confirmPassword,
                        csrf_token: csrfToken
                    },
                    dataType: 'json'
                })
                    .done(function (response) {
                        if (response && response.success) {
                            displayPopup(response.message || 'Account created successfully.', true);
                            setTimeout(function () {
                                window.location.href = response.redirect_url || '../super-admin/login.php';
                            }, 900);
                        } else {
                            displayPopup((response && response.message) ? response.message : 'Unable to create account.', false);
                        }
                    })
                    .fail(function (xhr) {
                        var fallbackMessage = 'Unable to process signup. Please try again.';
                        var message =
                            (xhr.responseJSON && xhr.responseJSON.message) ||
                            fallbackMessage;
                        displayPopup(message, false);
                    })
                    .always(function () {
                        $btn.prop('disabled', false).text('Create Account');
                    });
            });
        });
    </script>
</body>

</html>
