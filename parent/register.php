<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="logo.jpg">
  <title>Rinda AMS - Rinda AMS</title>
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

    .register-container {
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
      overflow-y: auto;
    }

    .register-form {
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
      background-color: #fff;
    }

    .form-control:focus {
      outline: none;
      border-color: #1A66E0;
      box-shadow: 0 0 0 2px rgba(26, 102, 224, 0.2);
    }

    .form-control::placeholder {
      color: #999;
    }

    /* Fix dropdown option text visibility with maximum specificity */
    select.form-control option,
    .form-control option,
    select option {
      color: #000000 !important;
      background-color: #ffffff !important;
      padding: 8px 12px !important;
      font-size: 16px !important;
      font-weight: normal !important;
      text-shadow: none !important;
      opacity: 1 !important;
      visibility: visible !important;
      display: block !important;
    }

    select.form-control option:hover,
    .form-control option:hover,
    select option:hover {
      background-color: #f8f9fa !important;
      color: #000000 !important;
    }

    select.form-control option:checked,
    select.form-control option:selected,
    .form-control option:checked,
    .form-control option:selected,
    select option:checked,
    select option:selected {
      background-color: #1A66E0 !important;
      color: #ffffff !important;
    }

    /* Ensure select dropdown has proper styling */
    select.form-control,
    select {
      appearance: none !important;
      -webkit-appearance: none !important;
      -moz-appearance: none !important;
      background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 4 5"><path fill="%23666" d="M2 0L0 2h4zm0 5L0 3h4z"/></svg>') !important;
      background-repeat: no-repeat !important;
      background-position: right 15px center !important;
      background-size: 12px !important;
      padding-right: 40px !important;
      color: #000000 !important;
      background-color: #ffffff !important;
    }

    /* Force override any conflicting styles */
    * select option {
      color: #000000 !important;
      background: #ffffff !important;
    }

    /* Additional fallback for webkit browsers */
    select::-webkit-scrollbar {
      width: 8px;
    }

    select::-webkit-scrollbar-track {
      background: #f1f1f1;
    }

    select::-webkit-scrollbar-thumb {
      background: #888;
      border-radius: 4px;
    }

    .form-row {
      display: flex;
      gap: 15px;
      margin-bottom: 25px;
      margin-top: 15px;
    }

    .form-row .form-group {
      flex: 1;
      margin-bottom: 0;
      margin-top: 0;
    }

    .step {
      display: none;
    }

    .step.active {
      display: block;
    }

    .btn {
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
      margin-top: 20px;
    }

    .btn:hover {
      background-color: #1557c0;
    }

    .btn-secondary {
      background-color: #6c757d;
    }

    .btn-secondary:hover {
      background-color: #5a6268;
    }

    .btn-group {
      display: flex;
      gap: 15px;
      margin-top: 20px;
    }

    .btn-group .btn {
      flex: 1;
      margin-top: 0;
    }

    .login-link {
      text-align: center;
      margin-top: 30px;
    }

    .login-link a {
      text-decoration: none;
    }

    .footer-text {
      text-align: center;
      color: #999;
      font-size: 12px;
      margin-top: 40px;
    }

    .password-section {
      background-color: #f9f9f9;
      padding: 25px;
      border-radius: 8px;
      margin: 30px 0;
    }

    #message {
      font-size: 12px;
      margin-top: 8px;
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
      .register-container {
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
      
      .form-row {
        flex-direction: column;
        gap: 0;
      }
    }

    /* Final overrides for dropdown visibility */
    body select option,
    html select option {
      color: #000 !important;
      background-color: #fff !important;
      font-size: 16px !important;
    }

    /* Ensure dropdowns are not affected by any theme CSS */
    .register-form select option {
      color: #000000 !important;
      background: #ffffff !important;
      opacity: 1 !important;
    }

    /* Browser-specific fixes */
    select option:not(:checked) {
      background-color: white !important;
      color: black !important;
    }
  </style>
</head>

<body>
  <div class="register-container">
    <!-- Left Section - Blue Background -->
    <div class="left-section">
      <div class="logo-circle">
        <div class="logo-icon">
          <div class="logo-line"></div>
          <div class="logo-line"></div>
          <div class="logo-line"></div>
        </div>
      </div>
      <div class="welcome-text">
        <h1>Welcome to Rinda AMS</h1>
        <p>Empowering Education, Empowering You.<br>Create your account to get started.</p>
      </div>
    </div>

    <!-- Right Section - White Background -->
    <div class="right-section">
      <div class="register-form">
        <div class="form-logo">
          <img src="logo.jpg" alt="Rinda AMS Logo">
        </div>
        <h2 class="form-title">Register</h2>
        
        <form id="registrationForm" action="your_action_url" method="POST">
          <!-- Step 1: Basic Information -->
          <div class="step active" id="step1">
            <div class="form-group">
              <select id="role" name="role" class="form-control" required style="color: #000 !important; background-color: #fff !important;">
                <option value="" selected disabled style="color: #999 !important; background-color: #fff !important;">Select Parent Role</option>
                <option value="Father" style="color: #000 !important; background-color: #fff !important;">Father</option>
                <option value="Mother" style="color: #000 !important; background-color: #fff !important;">Mother</option>
                <option value="Guardian" style="color: #000 !important; background-color: #fff !important;">Guardian</option>
              </select>
            </div>

            <div class="form-row">
              <div class="form-group">
                <input id="firstName" name="firstName" type="text" class="form-control" placeholder="First Name" required>
              </div>
              <div class="form-group">
                <input id="lastName" name="lastName" type="text" class="form-control" placeholder="Last Name" required>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <input id="number" name="number" type="tel" class="form-control" placeholder="Phone Number" required>
              </div>
              <div class="form-group">
                <input id="email" name="email" type="email" class="form-control" placeholder="Email Address" required>
              </div>
            </div>

            <div class="btn-group">
              <button type="button" class="btn btn-secondary" onclick="prevStep()" style="display: none;">Previous</button>
              <button type="button" class="btn" onclick="nextStep()">Next</button>
            </div>
          </div>

          <!-- Step 2: Address Information -->
          <div class="step" id="step2">
            <div class="form-group">
              <input id="address" name="address" type="text" class="form-control" placeholder="Current Address" required>
            </div>

            <div class="form-row">
              <div class="form-group">
                <select id="state" name="state" class="form-control" required>
                  <option value="">Select Current State</option>
                  <option value="FCT">FCT</option>
                  <option value="Abia">Abia</option>
                  <option value="Adamawa">Adamawa</option>
                  <option value="Akwa Ibom">Akwa Ibom</option>
                  <option value="Anambra">Anambra</option>
                  <option value="Bauchi">Bauchi</option>
                  <option value="Bayelsa">Bayelsa</option>
                  <option value="Benue">Benue</option>
                  <option value="Borno">Borno</option>
                  <option value="Cross River">Cross River</option>
                  <option value="Delta">Delta</option>
                  <option value="Ebonyi">Ebonyi</option>
                  <option value="Edo">Edo</option>
                  <option value="Ekiti">Ekiti</option>
                  <option value="Enugu">Enugu</option>
                  <option value="Gombe">Gombe</option>
                  <option value="Imo">Imo</option>
                  <option value="Jigawa">Jigawa</option>
                  <option value="Kaduna">Kaduna</option>
                  <option value="Kano">Kano</option>
                  <option value="Katsina">Katsina</option>
                  <option value="Kebbi">Kebbi</option>
                  <option value="Kogi">Kogi</option>
                  <option value="Kwara">Kwara</option>
                  <option value="Lagos">Lagos</option>
                  <option value="Nasarawa">Nasarawa</option>
                  <option value="Niger">Niger</option>
                  <option value="Ogun">Ogun</option>
                  <option value="Ondo">Ondo</option>
                  <option value="Osun">Osun</option>
                  <option value="Oyo">Oyo</option>
                  <option value="Plateau">Plateau</option>
                  <option value="Rivers">Rivers</option>
                  <option value="Sokoto">Sokoto</option>
                  <option value="Taraba">Taraba</option>
                  <option value="Yobe">Yobe</option>
                  <option value="Zamfara">Zamfara</option>
                </select>
              </div>
              <div class="form-group">
                <select id="state_of_origin" name="state_of_origin" class="form-control" required>
                  <option value="">Select State of Origin</option>
                  <option value="FCT">FCT</option>
                  <option value="Abia">Abia</option>
                  <option value="Adamawa">Adamawa</option>
                  <option value="Akwa Ibom">Akwa Ibom</option>
                  <option value="Anambra">Anambra</option>
                  <option value="Bauchi">Bauchi</option>
                  <option value="Bayelsa">Bayelsa</option>
                  <option value="Benue">Benue</option>
                  <option value="Borno">Borno</option>
                  <option value="Cross River">Cross River</option>
                  <option value="Delta">Delta</option>
                  <option value="Ebonyi">Ebonyi</option>
                  <option value="Edo">Edo</option>
                  <option value="Ekiti">Ekiti</option>
                  <option value="Enugu">Enugu</option>
                  <option value="Gombe">Gombe</option>
                  <option value="Imo">Imo</option>
                  <option value="Jigawa">Jigawa</option>
                  <option value="Kaduna">Kaduna</option>
                  <option value="Kano">Kano</option>
                  <option value="Katsina">Katsina</option>
                  <option value="Kebbi">Kebbi</option>
                  <option value="Kogi">Kogi</option>
                  <option value="Kwara">Kwara</option>
                  <option value="Lagos">Lagos</option>
                  <option value="Nasarawa">Nasarawa</option>
                  <option value="Niger">Niger</option>
                  <option value="Ogun">Ogun</option>
                  <option value="Ondo">Ondo</option>
                  <option value="Osun">Osun</option>
                  <option value="Oyo">Oyo</option>
                  <option value="Plateau">Plateau</option>
                  <option value="Rivers">Rivers</option>
                  <option value="Sokoto">Sokoto</option>
                  <option value="Taraba">Taraba</option>
                  <option value="Yobe">Yobe</option>
                  <option value="Zamfara">Zamfara</option>
                </select>
              </div>
            </div>

            <div class="btn-group">
              <button type="button" class="btn btn-secondary" onclick="prevStep()">Previous</button>
              <button type="button" class="btn" onclick="nextStep()">Next</button>
            </div>
          </div>

          <!-- Step 3: Work Information -->
          <div class="step" id="step3">
            <div class="form-row">
              <div class="form-group">
                <input id="job_description" name="occupation" type="text" class="form-control" placeholder="Job Description" required>
              </div>
              <div class="form-group">
                <input id="office_address" name="office_address" type="text" class="form-control" placeholder="Office Address" required>
              </div>
            </div>

            <div class="form-group">
              <input id="ps" name="ps" type="text" class="form-control" placeholder="Parenting Style Adopted at Home (Optional)">
            </div>

            <div class="btn-group">
              <button type="button" class="btn btn-secondary" onclick="prevStep()">Previous</button>
              <button type="button" class="btn" onclick="nextStep()">Next</button>
            </div>
          </div>

          <!-- Step 4: Password -->
          <div class="step" id="step4">
            <div class="password-section">
              <div class="form-row">
                <div class="form-group">
                  <input type="password" class="form-control" id="inputPassword5" name="password" placeholder="New Password" oninput="validatePassword1()" required>
                </div>
                <div class="form-group">
                  <input type="password" class="form-control" id="inputPassword6" name="confirm_password" placeholder="Confirm Password" oninput="validatePassword2()" required>
                </div>
              </div>
              <p id="message"></p>
            </div>

            <div class="btn-group">
              <button type="button" class="btn btn-secondary" onclick="prevStep()">Previous</button>
              <button type="submit" class="btn" id="submitBtn">Sign up</button>
            </div>
          </div>
        </form>

        <div class="login-link">
          <a href="login.php">
            <button class="btn" type="button">I already have an account</button>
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
    let currentStep = 1;
    const totalSteps = 4;

    function showStep(step) {
      // Hide all steps
      document.querySelectorAll('.step').forEach(s => s.classList.remove('active'));
      // Show current step
      document.getElementById('step' + step).classList.add('active');
      
      // Update button visibility
      const prevBtn = document.querySelector('.btn-secondary');
      if (prevBtn) {
        prevBtn.style.display = step === 1 ? 'none' : 'inline-block';
      }
    }

    function nextStep() {
      if (currentStep < totalSteps) {
        currentStep++;
        showStep(currentStep);
      }
    }

    function prevStep() {
      if (currentStep > 1) {
        currentStep--;
        showStep(currentStep);
      }
    }

    function validatePassword1() {
      const password = document.getElementById('inputPassword5').value;
      const message = document.getElementById('message');

      // Password requirements: Minimum 8 characters, at least one number
      const passwordPattern = /^(?=.*\d)(?=.*[a-zA-Z]).{8,}$/;

      if (!password.match(passwordPattern)) {
        message.innerText = "Password must meet the requirements: Minimum 8 characters, and at least one number";
        message.style.color = "red";
      } else {
        message.innerText = "Passwords meet the requirements";
        message.style.color = "green";
      }
    }

    function validatePassword2() {
      const password = document.getElementById('inputPassword5').value;
      const confirmPassword = document.getElementById('inputPassword6').value;
      const message = document.getElementById('message');

      // Password requirements: Minimum 8 characters, at least one number
      const passwordPattern = /^(?=.*\d)(?=.*[a-zA-Z]).{8,}$/;

      if (password !== confirmPassword) {
        message.innerText = "Passwords do not match";
        message.style.color = "red";
      } else if (!password.match(passwordPattern)) {
        message.innerText = "Passwords match but do not meet the requirements: Minimum 8 characters, and at least one number";
        message.style.color = "red";
      } else {
        message.innerText = "Passwords match and meet the requirements";
        message.style.color = "green";
      }
    }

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
      const registrationForm = document.getElementById('registrationForm');
      const submitBtn = document.getElementById('submitBtn');

      // Add event listener to form submission
      registrationForm.addEventListener('submit', function(event) {
        event.preventDefault(); // Prevent default form submission

        // Gather form data
        const formData = new FormData(registrationForm);

        // Send AJAX request
        fetch('register_parent.php', {
            method: 'POST',
            body: formData
          })
          .then(response => response.json())
          .then(response => {
            // Handle response
            if (response.success) {
              displayPopup(response.message, true);
              window.location.href = 'login.php';
            } else {
              displayPopup(response.message, false); // Show error message
            }
          })
          .catch(error => {
            console.error('Error:', error);
            displayPopup(response.message, false);
          });
      });
    });

    // Aggressive dropdown fix function
    function forceFixDropdowns() {
      console.log('Fixing dropdowns...');
      
      // Remove any conflicting CSS classes that might be causing issues
      const allStylesheets = document.querySelectorAll('link[rel="stylesheet"]');
      
      // Get all select elements
      const selects = document.querySelectorAll('select');
      console.log('Found', selects.length, 'select elements');
      
      selects.forEach((select, index) => {
        console.log('Fixing select', index, select.id);
        
        // Force inline styles on select element
        select.setAttribute('style', 'color: #000000 !important; background-color: #ffffff !important; border: 1px solid #ddd !important; padding: 18px 20px !important; font-size: 16px !important;');
        
        // Get and fix all options
        const options = select.querySelectorAll('option');
        console.log('Found', options.length, 'options in select', index);
        
        options.forEach((option, optIndex) => {
          // Force inline styles on each option
          option.setAttribute('style', 'color: #000000 !important; background-color: #ffffff !important; display: block !important; opacity: 1 !important; visibility: visible !important; font-size: 16px !important;');
          console.log('Fixed option', optIndex, ':', option.textContent);
        });
        
        // Add event listeners
        select.addEventListener('change', function(e) {
          console.log('Select changed:', this.id, 'value:', this.value);
          this.setAttribute('style', 'color: #000000 !important; background-color: #ffffff !important; border: 1px solid #ddd !important; padding: 18px 20px !important; font-size: 16px !important;');
        });
        
        select.addEventListener('focus', function(e) {
          console.log('Select focused:', this.id);
          this.setAttribute('style', 'color: #000000 !important; background-color: #ffffff !important; border: 1px solid #ddd !important; padding: 18px 20px !important; font-size: 16px !important;');
        });
        
        select.addEventListener('click', function(e) {
          console.log('Select clicked:', this.id);
          // Re-apply styles to options when dropdown is opened
          setTimeout(() => {
            const opts = this.querySelectorAll('option');
            opts.forEach(opt => {
              opt.setAttribute('style', 'color: #000000 !important; background-color: #ffffff !important; display: block !important; opacity: 1 !important; visibility: visible !important; font-size: 16px !important;');
            });
          }, 10);
        });
      });
    }

    // Run multiple times to ensure it works
    document.addEventListener('DOMContentLoaded', function() {
      console.log('DOM loaded, fixing dropdowns...');
      forceFixDropdowns();
    });
    
    // Run after page load
    window.addEventListener('load', function() {
      console.log('Window loaded, fixing dropdowns...');
      forceFixDropdowns();
    });
    
    // Run with delays
    setTimeout(forceFixDropdowns, 100);
    setTimeout(forceFixDropdowns, 500);
    setTimeout(forceFixDropdowns, 1000);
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