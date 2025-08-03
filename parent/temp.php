<!-- <!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Button Click Show/Hide</title>
<style>
  .active {
    display: block;
  }
  .hidden {
    display: none;
  }
</style>
</head>
<body>

<ul class="nav nav-pills justify-content-start">
  <li class="nav-item">
    <a class="nav-link active bg-transparent pr-2 pl-0 text-primary" href="#" onclick="showContent('administration')">Administration <span class="badge badge-pill bg-primary text-white ml-2">164</span></a>
  </li>
  <li class="nav-item">
    <a class="nav-link text-muted px-2" href="#" onclick="showContent('teachers')">Teachers <span class="badge badge-pill bg-white border text-muted ml-2">64</span></a>
  </li>
  <li class="nav-item">
    <a class="nav-link text-muted px-2" href="#" onclick="showContent('notifications')">Notifications <span class="badge badge-pill bg-white border text-muted ml-2">48</span></a>
  </li>
</ul>

<div class="content" id="administration" style="display: block;">
  <h2>Administration Content</h2>
  <p>This is the Administration content.</p>
</div>
<div class="content hidden" id="teachers">
  <h2>Teachers Content</h2>
  <p>This is the Teachers content.</p>
</div>
<div class="content hidden" id="notifications">
  <h2>Notifications Content</h2>
  <p>This is the Notifications content.</p>
</div>

<script>
  function showContent(id) {
    const contents = document.querySelectorAll('.content');
    contents.forEach(content => {
      if (content.id === id) {
        content.classList.add('active');
        content.classList.remove('hidden');
      } else {
        content.classList.remove('active');
        content.classList.add('hidden');
      }
    });
  }
</script>

</body>
</html> -->



<!DOCTYPE html>
<html lang='en'>

<head>
  <meta charset='UTF-8'>
  <meta name='viewport' content='width=device-width, initial-scale=1.0'>
  <style>
    body {
      font-family: Arial, sans-serif;
      background-color: #f4f4f4;
      color: #333;
    }

    .container {
      background-color: #ffffff;
      padding: 20px;
      margin: 20px auto;
      border-radius: 8px;
      box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
      max-width: 600px;
    }

    .header {
      text-align: center;
      padding-bottom: 20px;
      border-bottom: 1px solid #dddddd;
    }

    .content {
      margin-top: 20px;
    }

    .content p {
      line-height: 1.6;
    }

    .footer {
      margin-top: 30px;
      padding-top: 20px;
      border-top: 1px solid #dddddd;
      text-align: center;
      font-size: 0.9em;
      color: #666666;
    }
  </style>
</head>

<body>
  <div class='container'>
    <div class='header'>
      <h1>Account Created Successfully</h1>
    </div>
    <div class='content'>
      <p>We are delighted to inform you that your account has been successfully created on the Grithall Academy School Portal.</p>
      <p>Please use your email address as the username and your complete phone number as the password.</p>
      <p><strong>Username:</strong> $email</p>
      <p><strong>Password:</strong> $maskedPhoneNumber</p>
      <p>You can log in to the portal by clicking the button below:</p>
      <p><a href='https://parent.grithallacademy.com.ng/login.php' class='button' style="border-radius: 8px; background-color: #556B2F; color: #fff;">Login to Portal</a></p>
      <p>On your dashboard, you will be able to manage your children's fees and view their results.</p>
      <p>For security reasons, please do not share your login details with anyone. If you have any questions, feel free to contact our support team.</p>
    </div>

    <div class='footer'>
      <p>Thank you,<br>
        The GHA Rinda AMS Team</p>
      <p>This is an automated message. Please do not reply to this email.</p>
    </div>
  </div>
</body>

</html>

