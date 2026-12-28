<?php require('../settings.php');
$nowYear = (string) ($curr_session ?? '');
$nowTerm = (int) ($term ?? 0);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link rel="icon" href="../assets/images/logo.jpg">
  <title>Admit New Student - Academics | <?= htmlspecialchars($school_name ?: "Rinda AMS") ?></title>
  <!-- Simple bar CSS -->
  <link rel="stylesheet" href="../css/simplebar.css">
  <!-- Icons CSS -->
  <link rel="stylesheet" href="../css/feather.css">
  <link rel="stylesheet" href="../css/dataTables.bootstrap4.css">
  <!-- Date Range Picker CSS -->
  <link rel="stylesheet" href="../css/daterangepicker.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="../css/app-light.css">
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

<body class="vertical  light  ">
  <div class="wrapper">
    <?php rinda_ui_top(); ?>
    <?php rinda_ui_menu(); ?>

    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="phead">
              <div>
                <h1 class="page-title">Admit New Student</h1>
                <p>Fields marked * must be filled. Everything else can be added later from the student's profile.</p>
              </div>
            </div>

            <div class="alert alert-success" id="admitDone" role="status" hidden>
              <p class="h5 mb-2"><i class="fe fe-check-circle mr-1" aria-hidden="true"></i> <span></span></p>
              <p id="admitDoneMeta"></p>
              <div class="btn-row">
                <a class="btn btn-primary" id="doneProfile">Open profile</a>
                <a class="btn btn-secondary" id="doneParent">Add or link parent</a>
                <a class="btn btn-secondary" id="doneInvoice">Create invoice</a>
                <a class="btn btn-secondary" href="admit_student.php">Admit another</a>
              </div>
            </div>

            <div class="card mb-4" id="admitCard">
              <div class="card-body">
                <form id="example-form" action="admit.php" method="POST">
                  <div id="wizard">


                    <h3>Personal Info</h3>
                    <section>
                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="student_firstName">First Name *</label>
                            <input id="student_firstName" name="student_firstName" type="text"
                              class="form-control required">
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="student_lastName">Last Name *</label>
                            <input id="student_lastName" name="student_lastName" type="text"
                              class="form-control required">
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="student_gender">Gender *</label>
                            <select id="student_gender" name="student_gender" class="form-control required">
                              <option value="">Select Gender</option>
                              <option value="Male">Male</option>
                              <option value="Female">Female</option>
                            </select>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="student_dob">Date of Birth *</label>
                            <input id="student_dob" name="student_dob" type="date" class="form-control required" max="<?= date('Y-m-d') ?>"
                              data-msg-max="The date of birth cannot be in the future.">
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="student_religion">Religion</label>
                            <select id="student_religion" name="student_religion" class="form-control">
                              <option value="">Select Religion</option>
                              <option value="Muslim">Muslim</option>
                              <option value="Christian">Christian</option>
                              <option value="Other">Other</option>
                            </select>
                          </div>
                        </div>
                      </div>

                      <details class="fold" id="moreDetails">
                        <summary>More details (contact, address and health)</summary>
                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="student_phoneNumber">Phone Number</label>
                            <input id="student_phoneNumber" name="student_phoneNumber" type="tel" class="form-control">
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="student_email">Email</label>
                            <input id="student_email" name="student_email" type="email" class="form-control">
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="student_address">Address</label>
                            <input id="student_address" name="student_address" type="text" class="form-control">
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="student_country">Country</label>
                            <select id="student_country" name="student_country" class="form-control">
                              <option value="Nigeria" selected>Nigerian</option>
                              <!-- <option value="other">Other</option> -->
                            </select>
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="student_state">State</label>
                            <select id="student_state" name="student_state" class="form-control">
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
                            <label for="student_city">City</label>
                            <select id="student_city" name="student_city" class="form-control">
                              <option value="">Select City</option>
                            </select>
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="student_bloodGroup">Blood Group</label>
                            <select id="student_bloodGroup" name="student_bloodGroup" class="form-control">
                              <option value="">Select Blood Group</option>
                              <option value="A+">A+</option>
                              <option value="A-">A-</option>
                              <option value="B+">B+</option>
                              <option value="B-">B-</option>
                              <option value="AB+">AB+</option>
                              <option value="AB-">AB-</option>
                              <option value="O+">O+</option>
                              <option value="O-">O-</option>
                            </select>
                          </div>

                        </div>
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="student_height">Height (cm)</label>
                            <input id="student_height" name="student_height" type="number" class="form-control">
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="student_weight">Weight (kg)</label>
                            <input id="student_weight" name="student_weight" type="number" class="form-control">
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="student_disorder">Any Disorder?</label>
                            <textarea id="student_disorder" name="student_disorder" class="form-control"></textarea>
                          </div>
                        </div>
                      </div>
                      </details>
                    </section>


                    <h3>Academic Info</h3>
                    <section>


                      <div class="row">
                        <!-- Academic Information -->
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="join_date">Admission Date *</label>
                            <input id="join_date" name="join_date" type="date" class="form-control required" value="<?= date('Y-m-d') ?>">
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="session">Academic Year *</label>
                            <select id="session" class="form-control required select1" name="session">
                              <?php
                              $query = "SELECT *  FROM sessions";
                              $stmt = $pdo->prepare($query);
                              $stmt->execute();
                              $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

                              if (count($sessions) === 0) {
                                echo '<option value="" selected disabled>No Academic Year Added Yet!</option>';
                              } else {
                                echo "<option value=''>Select Academic Year</option>";
                                foreach ($sessions as $session):
                                  $x = $session['id'];
                                  $y = htmlspecialchars((string) $session['session'], ENT_QUOTES, 'UTF-8');
                                  $on = (string) $session['session'] === $nowYear ? ' selected' : '';
                                  echo "<option value='$y'$on>$y</option>";
                                endforeach;
                              }
                              ?>
                            </select>
                          </div>
                        </div>
                      </div>

                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="term">Term *</label>
                            <select id="term" class="form-control required select1" name="term">
                              <option value="" disabled <?= in_array($nowTerm, [1, 2, 3], true) ? '' : 'selected' ?>>Select Term</option>
                              <?php foreach ([1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'] as $n => $label): ?>
                                <option value="<?= $n ?>" <?= $n === $nowTerm ? 'selected' : '' ?>><?= $label ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                        </div>

                        <div class="col-md-6">
                          <div class="form-group">
                            <label for="class_id">Class *</label>
                            <select id="class_id" class="form-control required select1" name="class_id">
                              <?php
                              $query = "SELECT c.*, s.section FROM classes c INNER JOIN sections s ON c.section_id = s.id  WHERE s.status = 1 AND c.status = 1 ORDER BY c.section_id + 0, c.class";
                              $stmt = $pdo->prepare($query);
                              $stmt->execute();
                              $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

                              if (count($classes) === 0) {
                                echo '<option value="" selected disabled>No class added Yet!</option>';
                              } else {
                                echo "<option value=''>Select Class</option>";
                                foreach ($classes as $class):
                                  $x = (int) $class['id'];
                                  $y = htmlspecialchars((string) $class['class'], ENT_QUOTES, 'UTF-8');
                                  $z = htmlspecialchars((string) $class['section'], ENT_QUOTES, 'UTF-8');
                                  echo "<option value=$x>$y - $z Section</option>";
                                endforeach;
                              }
                              ?>
                            </select>
                          </div>
                        </div>


                      </div>



                      <div class="col-md-4">
                        <div class="form-group mb-3">
                          <p class="mb-3">Multi-class student?</p>
                          <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="customSwitch4" name="class"
                              onchange="toggleClassInfo()">
                            <label class="custom-control-label" for="customSwitch4"><span
                                id="classLabel">No</span></label>
                          </div>
                        </div>
                      </div>
                      <div class="class-info" id="classInfo" style="display: none;">


                        <div class="row">
                          <!-- Academic Information -->
                          <div class="col-md-6">
                            <div class="form-group">
                              <label for="2ndJoin_date">Admission Date *</label>
                              <input id="2ndJoin_date" name="2ndJoin_date" type="date" class="form-control">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                              <label for="2ndSession">Additional Academic Year *</label>
                              <select id="2ndSession" class="form-control select1" name="2ndSession">
                                <?php
                                $query = "SELECT *  FROM sessions";
                                $stmt = $pdo->prepare($query);
                                $stmt->execute();
                                $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                if (count($sessions) === 0) {
                                  echo '<option value="" selected disabled>No Academic Year Added Yet!</option>';
                                } else {
                                  echo "<option value=''>Select Academic Year</option>";
                                  foreach ($sessions as $session):
                                    $x = $session['id'];
                                    $y = htmlspecialchars((string) $session['session'], ENT_QUOTES, 'UTF-8');
                                    echo "<option value='" . (int) $x . "'>$y</option>";
                                  endforeach;
                                }
                                ?>
                              </select>
                            </div>
                          </div>
                        </div>

                        <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                              <label for="2ndTerm">Term *</label>
                              <select id="2ndTerm" class="form-control select1" name="2ndTerm">
                                <option value="" selected disabled>Select Term</option>
                                <option value="1">First Term</option>
                                <option value="2">Second Term</option>
                                <option value="3">Third Term</option>
                              </select>
                            </div>
                          </div>

                          <div class="col-md-6">
                            <div class="form-group">
                              <label for="2ndClass_id">Additional Class *</label>
                              <select id="2ndClass_id" class="form-control select1" name="2ndClass_id">
                                <?php
                                $query = "SELECT c.*, s.section FROM classes c INNER JOIN sections s ON c.section_id = s.id  WHERE s.status = 1 AND c.status = 1 ORDER BY c.section_id + 0, c.class";
                                $stmt = $pdo->prepare($query);
                                $stmt->execute();
                                $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                if (count($classes) === 0) {
                                  echo '<option value="" selected disabled>No class added Yet!</option>';
                                } else {
                                  echo "<option value=''>Select Class</option>";
                                  foreach ($classes as $class):
                                    $x = (int) $class['id'];
                                    $y = htmlspecialchars((string) $class['class'], ENT_QUOTES, 'UTF-8');
                                    $z = htmlspecialchars((string) $class['section'], ENT_QUOTES, 'UTF-8');
                                    echo "<option value=$x>$y - $z Section</option>";
                                  endforeach;
                                }
                                ?>
                              </select>
                            </div>
                          </div>


                        </div>

                        <?php
                        require_once __DIR__ . '/admission-number.php';
                        $new_admission_no = next_admission_no($pdo);
                        ?>
                      </div>
                    </section>




                    <h3>Finish</h3>
                    <section>
                      <p>Check these details, then press Admit student.</p>
                      <div class="recap" id="recap"></div>
                    </section>




                  </div>

                  <input type="hidden" value="<?= htmlspecialchars($new_admission_no) ?>" name="admission_no">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                </form>
              </div> <!-- .card-body -->
            </div> <!-- .card -->
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->

      <!-- Notifications modal -->
      <?php require_once __DIR__ . '/../includes/attention.php'; echo attention_modal_html($pdo ?? null); ?>



    </main> <!-- main -->
  </div> <!-- .wrapper -->
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/ng-cities.js"></script>
  <script src='../js/jquery.validate.min.js'></script>

  <script>
    function toggleClassInfo() {
      var on = document.getElementById('customSwitch4').checked;
      $('#classInfo')[on ? 'slideDown' : 'slideUp']();
      document.getElementById('classLabel').innerText = on ? 'Yes' : 'No';
    }
  </script>
  <script src="../js/apps.js"></script>

  <script src="../js/jquery.steps.min.js"></script>
  <script>
    $(document).ready(function () {


      //Function to display a popup message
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



      var sending = false;

      // A wrong entry in the folded part must be seen before it can be put right.
      function openWrong() {
        var more = document.getElementById('moreDetails'); // looked up here: the wizard rebuilds the form
        if ($(more).find(':input').toArray().some(function (x) { return !x.checkValidity(); })) more.open = true;
      }

      // The last step repeats what was filled in, by step, with a way back to each.
      function recap() {
        var out = $('#recap').empty();
        [['Personal info', '#wizard-p-0'], ['Academic info', '#wizard-p-1']].forEach(function (step, i) {
          var list = $('<dl class="kv">');
          $(step[1]).find(':input[name]').each(function () {
            if (this.type === 'checkbox' || this.name.indexOf('2nd') === 0 && !document.getElementById('customSwitch4').checked) return;
            var v = this.tagName === 'SELECT' ? (this.value ? this.options[this.selectedIndex].text : '') : this.value.trim();
            if (this.type === 'date' && v) v = moment(v).format('D MMMM YYYY');
            if (v) list.append($('<dt>').text($('label[for="' + this.id + '"]').text().replace(/\s*\*$/, '')), $('<dd>').text(v));
          });
          var edit = $('<button type="button" class="btn btn-sm btn-outline-primary">Edit</button>').attr('aria-label', 'Edit ' + step[0]).on('click', function () { $('#wizard-t-' + i).trigger('click'); });
          out.append($('<h3>').text(step[0]).append(edit), list);
        });
      }

      function done(r) {
        var name = $.trim($('#student_firstName').val() + ' ' + $('#student_lastName').val());
        $('#admitDone span').text(name + ' is admitted');
        $('#admitDoneMeta').text('Admission number ' + r.admission_no + ', ' + $('#class_id option:selected').text());
        $('#doneProfile').attr('href', 'student.php?admission_no=' + encodeURIComponent(r.admission_no));
        $('#doneParent').attr('href', 'manage_parents.php?id=' + Number(r.id));
        $('#doneInvoice').attr('href', '../administration/create-invoices.php?' + $.param({ session: $('#session').val(), term: $('#term').val(), class_id: $('#class_id').val() }));
        $('#admitCard, .phead p').remove();
        $('#admitDone').prop('hidden', false);
        window.scrollTo(0, 0);
      }

      $("#wizard").steps({
        headerTag: "h3",
        bodyTag: "section",
        transitionEffect: "slideLeft",
        titleTemplate: '<span class="number">#index#.</span><span class="step-of">Step #index# of 3:</span> #title#',
        labels: { finish: 'Admit student' },
        onStepChanging: function (event, currentIndex, newIndex) {
          if (newIndex < currentIndex) return true;
          if (currentIndex === 0) openWrong();
          form.validate().settings.ignore = ":disabled,:hidden";
          return form.valid();
        },
        onStepChanged: function (event, currentIndex) {
          if (currentIndex === 2) recap();
          var top = $('#admitCard').offset().top - 80;
          if (window.scrollY > top) window.scrollTo(0, top);
        },
        onFinishing: function () {
          return !sending && form.valid();
        },
        onFinished: function () {
          sending = true;
          var button = $('#wizard a[href="#finish"]').addClass('is-busy');
          $.ajax({
            type: form.attr('method'),
            url: form.attr('action'),
            data: form.serialize(),
            dataType: 'json',
            success: function (response) {
              if (response.success) { done(response); return; }
              displayPopup(response.message, false);
            },
            error: function (xhr) {
              var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Could not admit the student. Please try again.';
              displayPopup(msg, false);
            },
            complete: function () { sending = false; button.removeClass('is-busy'); }
          });
        }
      });

      // State / City dropdowns (data + helpers in ../js/ng-cities.js)
      populateStates(document.getElementById("student_state"));
      $('#student_state').on('change', function () {
        populateCities(this, document.getElementById("student_city"));
      });
    });
  </script>
</body>

</html>