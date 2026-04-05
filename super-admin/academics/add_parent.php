<?php require('../settings.php'); ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Add Parent | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>

  <link rel="stylesheet" href="../css/simplebar.css">
  <link href="../overpass-font.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/select2.css">
  <link rel="stylesheet" href="../css/dropzone.css">
  <link rel="stylesheet" href="../css/uppy.min.css">
  <link rel="stylesheet" href="../css/jquery.steps.css">
  <link rel="stylesheet" href="../css/jquery.timepicker.css">
  <link rel="stylesheet" href="../css/quill.snow.css">
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <link rel="stylesheet" href="../css/app-light.css" id="lightTheme">
  <link rel="stylesheet" href="../css/app-dark.css" id="darkTheme" disabled>

  <style>
    .card {
      border-radius: 8px;
    }

    .modal-shortcut .con-item {
      transition: transform 0.2s ease, color 0.2s ease;
    }

    .modal-shortcut .con-item:hover {
      transform: scale(1.05);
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
      color: #fff;
    }

    .popup i {
      margin-right: 8px;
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

<body class="vertical light">
  <div class="wrapper">
    <nav class="topnav navbar navbar-light">
      <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
        <i class="fe fe-menu navbar-toggler-icon"></i>
      </button>
      <ul class="nav">
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="#" id="modeSwitcher" data-mode="light">
            <i class="fe fe-sun fe-16"></i>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-shortcut">
            <span class="fe fe-grid fe-16"></span>
          </a>
        </li>
        <li class="nav-item nav-notif">
          <a class="nav-link text-muted my-2" href="./#" data-toggle="modal" data-target=".modal-notif">
            <span class="fe fe-bell fe-16"></span>
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="avatar avatar-sm mt-2">
              <?php if ($gender == 'Female') { ?>
                <img src="../../uploads/staff-profiles/2.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } else { ?>
                <img src="../../uploads/staff-profiles/1.jpeg" alt="..." class="avatar-img rounded-circle">
              <?php } ?>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
            <div class="col-12 text-left">
              <p style="padding: 0%; margin: 0%;"><?= $full_name; ?></p>
              <strong><?= $account_type; ?></strong>
            </div>
            <hr width="80%">
            <a class="dropdown-item" href="../profile">Profile</a>
            <a class="dropdown-item" href="../profile/settings.php">Settings</a>
            <a class="dropdown-item" href="../logout.php">Log out</a>
          </div>
        </li>
      </ul>
    </nav>

    <?php include 'sidebar.php'; ?>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="wrapper">
          <div class="align-items-center">
            <form id="registrationForm" class="mx-auto">
              <div class="mx-auto text-center my-4">
                <h2 class="my-3">Add A Parent</h2>
              </div>

              <div class="form-row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="firstName">First Name *</label>
                    <input id="firstName" name="firstName" type="text" class="form-control" required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="lastName">Last Name *</label>
                    <input id="lastName" name="lastName" type="text" class="form-control" required>
                  </div>
                </div>
              </div>

              <div class="form-row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="phoneNumber">Phone Number *</label>
                    <input id="phoneNumber" name="phoneNumber" type="tel" class="form-control" required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input id="email" name="email" type="email" class="form-control" required>
                  </div>
                </div>
              </div>

              <div class="form-row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="address">Current Address</label>
                    <input id="address" name="address" type="text" class="form-control">
                  </div>
                </div>

                <div class="col-md-3">
                  <div class="form-group">
                    <label for="state">Current State</label>
                    <select id="state" name="state" class="form-control">
                      <option value="">Select State</option>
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

                <div class="col-md-3">
                  <div class="form-group">
                    <label for="city">City</label>
                    <select id="city" name="city" class="form-control">
                      <option value="">Select City</option>
                    </select>
                  </div>
                </div>
              </div>

              <div class="form-row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="state_of_origin">State of origin</label>
                    <select id="state_of_origin" name="state_of_origin" class="form-control">
                      <option value="">Select State</option>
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

                <div class="col-md-6">
                  <div class="form-group">
                    <label for="occupation">Job description</label>
                    <input id="occupation" name="occupation" type="text" class="form-control">
                  </div>
                </div>
              </div>

              <div class="form-row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="office_address">Office Address</label>
                    <textarea id="office_address" name="office_address" class="form-control"></textarea>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="ps">Parenting style adopted at home</label>
                    <textarea id="ps" name="ps" class="form-control"></textarea>
                  </div>
                </div>
              </div>

              <button id="submitBtn" class="btn btn-lg btn-success btn-block" type="submit">Add Parent</button>
              <p class="mt-5 mb-3 text-muted text-center">Powered By Rinda AI © 2024</p>
            </form>
          </div>
        </div>
      </div>

      <!-- Notifications modal -->
      <div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="defaultModalLabel">Notifications</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <div class="list-group list-group-flush my-n3">
                <div class="list-group-item bg-transparent">
                  <div class="row align-items-center">
                    <div class="col text-center">
                      <small><strong>You're well up to date</strong></small>
                      <div class="my-0 text-muted small">No notifications available</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-block" data-dismiss="modal" disabled>Clear All</button>
            </div>
          </div>
        </div>
      </div>

      <div class="modal fade modal-shortcut modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
        aria-hidden="true">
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
                <div class="col-6 text-center con-item">
                  <a href="../administration/" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-cpu fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Dashboard</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-success justify-content-center">
                      <i class="fe fe-user-plus fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-success">Academics</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center con-item">
                  <a href="../lms" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-trello fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">E-Learning</p>
                  </a>
                </div>
                <div class="col-6 text-center con-item">
                  <a href="../messages" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-mail fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Messages</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center con-item">
                  <a href="../shop" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-shopping-bag fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Shop</p>
                  </a>
                </div>
                <div class="col-6 text-center con-item">
                  <a href="../hr/" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center text-white">
                      <i class="fe fe-users fe-32 align-self-center"></i>
                    </div>
                    <p class="text-secondary control-panel-text">HR</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center con-item">
                  <a href="../assessments" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-check-circle fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary control-panel-text">Assessments</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-settings fe-32 align-self-center text-muted"></i>
                    </div>
                    <p class="text-muted">Settings</p>
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

    </main>
  </div>

  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src="../js/apps.js"></script>

  <script>
    function displayPopup(message, success) {
      var popup = document.createElement('div');
      popup.className = 'popup ' + (success ? 'success' : 'error');

      var icon = document.createElement('i');
      icon.className = success ? 'fe fe-check-circle' : 'fe fe-x-octagon';
      popup.appendChild(icon);

      var text = document.createElement('span');
      text.textContent = message;
      popup.appendChild(text);

      document.body.appendChild(popup);
      setTimeout(function () { popup.remove(); }, 5000);
    }
  </script>

  <script>
    document.addEventListener('DOMContentLoaded', function () {

      const citiesByState = {
        "FCT": ["Abuja", "Gwagwalada", "Kuje", "Abaji", "Bwari", "Kwali"],
        "Abia": ["Aba", "Umuahia", "Arochukwu", "Ohafia", "Bende", "Isuikwuato", "Umunneochi", "Ikwuano", "Ukwa West", "Ukwa East", "Obingwa", "Osisioma", "Isiala Ngwa North", "Isiala Ngwa South", "Ugwunagbo"],
        "Adamawa": ["Yola", "Jimeta", "Mubi", "Ganye", "Hong", "Gombi", "Numan", "Michika", "Madagali", "Song", "Toungo", "Mayo-Belwa", "Fufure", "Demsa", "Jada", "Guyuk"],
        "Akwa Ibom": ["Uyo", "Eket", "Ikot Ekpene", "Oron", "Ikot Abasi", "Etinan", "Abak", "Ibiono Ibom", "Itu", "Ika", "Uruan", "Ibesikpo Asutan", "Obot Akara", "Ikono", "Essien Udim", "Nsit Atai", "Nsit Ubium", "Ini", "Ukanafun"],
        "Anambra": ["Awka", "Onitsha", "Nnewi", "Aguata", "Njikoka", "Idemili North", "Anaocha", "Dunukofia", "Idemili South", "Oyi", "Orumba North", "Orumba South", "Ekwusigo", "Ogbaru", "Anambra East", "Anambra West", "Ayamelum"],
        "Bauchi": ["Bauchi", "Azare", "Misau", "Jama'are", "Katagum", "Tafawa Balewa", "Dass", "Ganjuwa", "Ningi", "Zaki", "Itas/Gadau", "Toro", "Alkaleri", "Darazo", "Giade", "Warji", "Damban", "Kirfi", "Bogoro", "Shira"],
        "Bayelsa": ["Yenagoa", "Brass", "Sagbama", "Ogbia", "Nembe", "Ekeremor", "Kolokuma/Opokuma", "Southern Ijaw"],
        "Benue": ["Makurdi", "Gboko", "Otukpo", "Katsina-Ala", "Ukum", "Vandeikya", "Gwer East", "Buruku", "Logo", "Kwande", "Agatu", "Guma", "Gwer West", "Tarka", "Oju", "Obi", "Konshisha", "Ado"],
        "Borno": ["Maiduguri", "Jere", "Marte", "Gwoza", "Monguno", "Damboa", "Konduga", "Askira/Uba", "Bama", "Ngala", "Kaga", "Abadam", "Nganzai", "Magumeri", "Kukawa", "Guzamala", "Mobbar"],
        "Cross River": ["Calabar", "Akamkpa", "Ikom", "Obudu", "Ogoja", "Obanliku", "Bekwarra", "Yala", "Boki", "Biase", "Abi", "Etung", "Bakassi", "Yakurr", "Ugep", "Okpoma"],
        "Delta": ["Asaba", "Warri", "Ughelli", "Sapele", "Ozoro", "Agbor", "Effurun", "Koko", "Issele-Uku", "Abraka", "Ogwashi-Uku", "Uvwie", "Orerokpe", "Oleh", "Owa-Oyibu", "Patani"],
        "Ebonyi": ["Abakaliki", "Afikpo", "Onueke", "Izzi", "Ezza", "Ishielu", "Ohaukwu", "Onicha", "Ikwo", "Ezzamgbo"],
        "Edo": ["Benin City", "Auchi", "Uromi", "Ikpoba-Okha", "Igarra", "Ekpoma", "Sabongida-Ora", "Igueben", "Ubiaja"],
        "Ekiti": ["Ado Ekiti", "Ikere Ekiti", "Ikole Ekiti", "Araromi Oke", "Omuo Ekiti", "Ijero Ekiti", "Ode Ekiti", "Ipoti Ekiti", "Igede Ekiti", "Emure Ekiti", "Oye Ekiti", "Ido Ekiti", "Ilawe Ekiti", "Ise Ekiti", "Ikun Ekiti", "Iloro Ekiti"],
        "Enugu": ["Enugu", "Nsukka", "Agbani", "Awgu", "Udi", "Oji River", "Enugu Ezike", "Enugu Ngwo", "Ozalla"],
        "Gombe": ["Gombe", "Kaltungo", "Billiri", "Dukku", "Balanga", "Nafada", "Deba", "Bajoga", "Dadin Kowa"],
        "Imo": ["Owerri", "Okigwe", "Orlu", "Mbaise", "Oguta", "Nkwerre", "Aboh Mbaise", "Isu", "Ngor Okpala", "Obowo", "Ikeduru", "Ohaji/Egbema"],
        "Jigawa": ["Dutse", "Birnin Kudu", "Hadejia", "Kazaure", "Gumel", "Kiyawa", "Gwaram", "Ringim", "Babura", "Kaugama", "Maigatari"],
        "Kaduna": ["Kaduna", "Zaria", "Kafanchan", "Soba", "Jere", "Kaura", "Zangon Kataf", "Kagarko", "Sabon Gari", "Ikara", "Makarfi", "Kudan", "Giwa"],
        "Kano": ["Kano", "Gwale", "Fagge", "Dala", "Nassarawa", "Tarauni", "Kumbotso", "Ungogo", "Dawakin Kudu", "Kura", "Madobi", "Garko", "Rano"],
        "Katsina": ["Katsina", "Daura", "Funtua", "Malumfashi", "Kankia", "Mani", "Dutsin Ma", "Batsari", "Safana", "Danja", "Kafur", "Charanchi"],
        "Kebbi": ["Birnin Kebbi", "Yauri", "Argungu", "Zuru", "Jega", "Dandi", "Aleiro", "Bunza", "Wasagu", "Augie", "Maiyama", "Bagudo"],
        "Kogi": ["Lokoja", "Okene", "Anyigba", "Idah", "Ankpa", "Ogaminana", "Kabba", "Ejule", "Ochadamu", "Isanlu", "Ajaokuta", "Ibaji", "Dekina", "Olamaboro"],
        "Kwara": ["Ilorin", "Offa", "Omu Aran", "Lafiagi", "Kaiama", "Jebba", "Pategi", "Eruwa", "Bode Saadu", "Owode"],
        "Lagos": ["Lagos", "Ikeja", "Lekki", "Victoria Island", "Epe", "Badagry", "Ikorodu", "Ajah", "Surulere", "Apapa", "Mushin", "Yaba", "Ketu", "Agege", "Iyana Ipaja", "Maryland"],
        "Nasarawa": ["Lafia", "Keffi", "Akwanga", "Nasarawa", "Karu", "Toto", "Wamba", "Nasarawa Eggon", "Obi", "Kokona", "Awe"],
        "Niger": ["Minna", "Bida", "Suleja", "Kontagora", "Lapai", "New Bussa", "Wushishi", "Agwara", "Kagara", "Rijau", "Mokwa"],
        "Ogun": ["Abeokuta", "Sagamu", "Ijebu Ode", "Ilaro", "Ota", "Ijebu Igbo", "Ifo", "Ipokia", "Owode", "Odeda", "Idiroko"],
        "Ondo": ["Akure", "Ondo", "Owo", "Ile-Oluji", "Igbara-Oke", "Irele", "Okitipupa", "Igbokoda", "Idanre", "Ikare", "Odigbo"],
        "Osun": ["Osogbo", "Ilesa", "Ife", "Iwo", "Ejigbo", "Ikirun", "Ila Orangun", "Ijebu Jesa", "Ede", "Ilobu", "Oke Ila"],
        "Oyo": ["Ibadan", "Ogbomoso", "Iseyin", "Saki", "Oyo", "Okeho", "Igboho", "Igbo-Ora", "Eruwa", "Ago-Are", "Ibarapa"],
        "Plateau": ["Jos", "Bukuru", "Pankshin", "Shendam", "Langtang", "Mangu", "Barkin Ladi", "Riyom", "Wase", "Bassa", "Qua'an Pan"],
        "Rivers": ["Port Harcourt", "Obio-Akpor", "Bonny", "Degema", "Eleme", "Opobo", "Okrika", "Oyigbo", "Ahoada", "Andoni", "Ikwerre", "Emuoha"],
        "Sokoto": ["Sokoto", "Tambuwal", "Goronyo", "Kware", "Wurno", "Isa", "Gada", "Bodinga", "Gwadabawa", "Dange-Shuni", "Rabah"],
        "Taraba": ["Jalingo", "Wukari", "Bali", "Takum", "Zing", "Gashaka", "Kurmi", "Gassol", "Ibi", "Donga"],
        "Yobe": ["Damaturu", "Nguru", "Potiskum", "Gashua", "Buni Yadi", "Geidam", "Yusufari", "Fika", "Nangere", "Bade", "Bursari"],
        "Zamfara": ["Gusau", "Tsafe", "Talata Mafara", "Anka", "Kaura Namoda", "Maru", "Bakura", "Gummi", "Shinkafi", "Bungudu", "Maradun", "Zurmi"]
      };

      function populateCities(stateSelect, citySelect) {
        const selectedState = stateSelect.value;
        citySelect.innerHTML = "<option value=''>Select City</option>";
        if (selectedState && citiesByState[selectedState]) {
          citiesByState[selectedState].forEach(city => {
            const option = document.createElement("option");
            option.text = city;
            option.value = city;
            citySelect.appendChild(option);
          });
        }
      }

      const stateEl = document.getElementById('state');
      const cityEl = document.getElementById('city');
      stateEl.addEventListener('change', function () { populateCities(stateEl, cityEl); });
      populateCities(stateEl, cityEl);

      const registrationForm = document.getElementById('registrationForm');
      registrationForm.addEventListener('submit', function (event) {
        event.preventDefault();

        const formData = new FormData(registrationForm);

        fetch('register_parent.php', {
          method: 'POST',
          body: formData
        })
          .then(r => r.json())
          .then(res => {
            if (res.success) {
              displayPopup(res.message, true);
              window.location.href = 'parents.php';
            } else {
              displayPopup(res.message || 'Failed to add parent', false);
            }
          })
          .catch(err => {
            console.error(err);
            displayPopup('Network/server error. Try again.', false);
          });
      });
    });
  </script>
</body>

</html>