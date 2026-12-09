<?php 
require('../settings.php'); 
$page_title = "Dashboard | " . ($SCH['name'] ?? 'Rinda');
?>
<!doctype html>

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
  <div class="wrapper">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/sidebar.php'); ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center mb-2">
              <div class="col">
                <h2 class="h5 page-title">Good day <?php
                                                    if ($gender == 'Male') {
                                                      echo 'Mr';
                                                    } elseif ($gender == 'Female') {
                                                      echo 'Mrs';
                                                    } ?>
                  <?= $full_name; ?>
                </h2>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 col-xl-6 mb-4">
                <div class="card shadow bg-primary text-white border-0">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-primary-light">
                          <i class="fe fe-16 fe-user text-white mb-0"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-muted mb-0">Dependants</p>
                        <span class="h3 mb-0 text-white">
                          <?php
                          $query = "SELECT * FROM parent_student WHERE parent_id = :user AND status = 1";
                          $stmt = $pdo->prepare($query);
                          $stmt->bindParam(':user', $user_id);
                          $stmt->execute();
                          $my_students = $stmt->fetchAll(PDO::FETCH_ASSOC);

                          if (count($my_students) > 1) {
                            echo count($my_students) . "  <span class='small text-muted'>Dependants In Total</span>";
                          } else {
                            echo count($my_students) . "  <span class='small text-muted'>Dependant</span>";
                          }
                          ?>
                        </span>

                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-6 col-xl-6 mb-4">
                <div class="card shadow border-0">
                  <div class="card-body">
                    <div class="row align-items-center">
                      <div class="col-3 text-center">
                        <span class="circle circle-sm bg-primary">
                          <i class="fe fe-16 fe-book text-white mb-0"></i>
                        </span>
                      </div>
                      <div class="col pr-0">
                        <p class="small text-muted mb-0">Invoices</p>
                        <span class="h3 mb-0">
                          <?php
                          $status = 'Paid';

                          $sql = "SELECT
                          s.id, CONCAT(s.firstName, ' ', s.lastName) AS full_name, 
                          c.class, 
                          i.invoice_ref, 
                          i.type, 
                          i.amount, 
                          i.validity, 
                          i.session, 
                          i.status,
                          CASE WHEN i.term = 1 THEN 'First Term' 
                          WHEN i.term = 2 THEN 'Second Term' 
                          WHEN i.term = 3 THEN 'Third Term' 
                          ELSE '' END AS term, 
                          p.student_id 
                          FROM students s INNER JOIN classes c ON c.id = s.class_id 
                          INNER JOIN  fees_invoices i ON i.student_id = s.id 
                          INNER JOIN parent_student p ON p.student_id = s.id 
                          WHERE s.status = 1 AND i.amount != 0 AND p.status = 1 AND p.parent_id = :user AND (i.session = :session OR i.status != :status) ORDER BY i.term ASC";

                          $stmt = $pdo->prepare($sql);
                          $stmt->bindParam(':user', $user_id);
                          $stmt->bindParam(':session', $curr_session);
                          $stmt->bindParam(':status', $status);
                          $stmt->execute();
                          $my_invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);


                          if (count($my_invoices) > 1) {
                            echo count($my_invoices) . "  <span class='small text-muted'>Invoices</span>";
                          } else {
                            echo count($my_invoices) . "  <span class='small text-primary'>Invoice</span>";
                          };
                          ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>


            </div> <!-- end section -->

            <div class="row">
              <!-- Recent orders -->
              <div class="col-md-8 mb-4">
                <div class="card shadow">
                  <div class="card-body">

                    <!-- table -->
                    <table class="table table-borderless table-hover">
                      <thead>
                        <tr>

                          <th>Photo</th>
                          <th>Admission No.</th>
                          <th>Name</th>
                          <th>Class</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        try {
                          $sql = "SELECT DISTINCT s.firstName, s.id, s.admission_no, s.photo, s.gender, CONCAT(s.firstName, ' ', s.lastName) AS full_name, c.class
                          FROM students s
                          INNER JOIN classes c ON s.class_id = c.id
                          INNER JOIN parent_student p ON p.student_id = s.id
                          WHERE s.status = 1 AND p.parent_id = :user AND p.status = 1";

                          $stmt = $pdo->prepare($sql);
                          $stmt->bindParam(':user', $user_id);
                          $stmt->execute();
                          $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {
                          // Handle database error
                          echo 'Error: ' . $e->getMessage();
                          die();
                        }

                        foreach ($students as $index => $student) : ?>

                          <tr>
                            <form action="student.php" method="post">

                              <td>
                                <span class="avatar avatar-sm mb-2">
                                  <?php
                                  if ($student['photo'] == null) {
                                    if ($student['gender'] == 'female') { ?>
                                      <img src="<?= htmlspecialchars($SCH['site_url']) ?>/uploads/student-profiles/2.jpeg" alt="Profile picture" class="avatar-img rounded-circle">
                                    <?php } else { ?>
                                      <img src="<?= htmlspecialchars($SCH['site_url']) ?>/uploads/student-profiles/1.jpeg" alt="Profile picture" class="avatar-img rounded-circle">
                                    <?php }
                                  } else { ?>
                                    <img src="<?= htmlspecialchars($SCH['site_url']) ?>/uploads/student-profiles/<?= $student['photo'] ?>" alt="Profile picture" class="avatar-img rounded-circle">
                                  <?php } ?>
                                </span>
                              </td>
                              <td>
                                <?= $student['admission_no'] ?>
                              </td>
                              <td>
                                <?= $student['full_name'] ?>
                              </td>
                              <td>
                                <?= $student['class'] ?>
                              </td>


                              <input type="hidden" name="admission_no" value="<?= $student['admission_no'] ?>">
                            </form>
                          </tr>
                        <?php endforeach; ?>

                      </tbody>
                    </table>

                  </div>
                </div>
              </div> <!-- / .col-md-8 -->

              <script>
                const trs = document.querySelectorAll('tr');
                trs.forEach(tr => {
                  tr.addEventListener('click', () => {
                    const form = tr.querySelector('form');
                    form.submit();
                  })
                })
              </script>



              <!-- Recent Activity -->
              <div class="col-md-4">
                <div class="card shadow eq-card timeline">
                  <div class="card-header">
                    <strong class="card-title">Academic Timeline</strong>
                    <a class="float-right small text-muted" href="timeline.php">View all</a>
                  </div>
                  <div class="card-body" data-simplebar>
                    <div class="pb-3 timeline-item item-success">
                      <div class="pl-5">
                        <div class="mb-2 small"><strong>Stories of the sahabas</strong></div>
                        <div class="card d-inline-flex mb-2">
                          <div class="card-body bg-light small py-2 px-3 text-container" style="border-radius: 8px;">
                            <span class="visible-text1"></span>
                            <span class="hidden-text1 collapse"></span>
                            <a href="#" style="text-decoration: none;" class="read-more" data-toggle="collapse" data-target=".hidden-text1">Toggle Text</a>
                          </div>
                        </div>
                        <p class="small text-muted">5th - 30th Aug</p>
                      </div>
                    </div>

                    <!-- <div class="pb-3 timeline-item item-success">
                      <div class="pl-5">
                        <div class="mb-2 small"><strong>Summer lesson</strong></div>
                        <div class="card d-inline-flex mb-2">
                          <div class="card-body bg-light small py-2 px-3 text-container" style="border-radius: 8px;">
                            <span class="visible-text2"></span>
                            <span class="hidden-text2 collapse"></span>
                            <a href="#" style="text-decoration: none;" class="read-more" data-toggle="collapse" data-target=".hidden-text2">Toggle Text</a>
                          </div>
                        </div>
                        <p class="small text-muted">5th - 30th Aug</p>
                      </div>
                    </div> -->

                    <script>
                      const text1 = "Join us for an inspiring event, where we delve into the remarkable lives of the companions of the Prophet Muhammad (peace be upon him). Discover their unwavering faith, courage, and dedication as we share captivating tales that highlight their contributions to Islam and humanity. This event promises to be a journey of reflection and inspiration, perfect for all ages. Don’t miss the chance to learn from the exemplary lives of these noble figures and strengthen your connection to our rich Islamic heritage. Mark your calendars and be part of this enlightening experience!";
                      const visibleText1 = text1.split(" ").slice(0, 15).join(" ");
                      const hiddenText1 = text1.split(" ").slice(15).join(" ");

                      document.querySelector(".visible-text1").innerText = visibleText1;
                      document.querySelector(".hidden-text1").innerText = hiddenText1;

                      const text2 = "Get ready for an enriching experience with our Summer Lesson series! This summer, we invite you to engage in a variety of interactive and educational sessions designed to inspire and empower. Whether you're looking to deepen your knowledge, develop new skills, or simply enjoy a fun learning environment, our summer lessons cater to all interests and age groups. Join us for a season of growth, creativity, and connection as we explore exciting topics and foster a love for learning. Don’t miss out on this opportunity to make the most of your summer—enroll today!";
                      const visibleText2 = text2.split(" ").slice(0, 15).join(" ");
                      const hiddenText2 = text2.split(" ").slice(15).join(" ");

                      document.querySelector(".visible-text2").innerText = visibleText2;
                      document.querySelector(".hidden-text2").innerText = hiddenText2;
                    </script>

                    <script>
                      $(document).ready(function() {
                        $('.read-more').on('click', function(event) {
                          event.preventDefault();
                          var $this = $(this);
                          var target = $($this.data('target'));

                          if (target.hasClass('show')) {
                            target.removeClass('show');
                            $this.text('Toggle');
                          } else {
                            target.addClass('show');
                            $this.text('Toggle');
                          }
                        });
                      });
                    </script>
                  </div>
                  <!-- / .card-body -->
                </div> <!-- / .card -->
              </div> <!-- / .col-md-3 -->
            </div> <!-- end section -->

          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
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
                  <a href="#" style="text-decoration: none;">
                    <div class="squircle bg-success justify-content-center">
                      <i class="fe fe-award fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-success">Dashboard</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../assessments" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-shopping-bag  fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">Shop</p>
                  </a>
                </div>
              </div>
              <div class="row align-items-center">
                <div class="col-6 text-center">
                  <a href="../curriculum" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-user-plus  fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">Application</p>
                  </a>
                </div>
                <div class="col-6 text-center">
                  <a href="../resources" style="text-decoration: none;">
                    <div class="squircle bg-secondary justify-content-center">
                      <i class="fe fe-unlock  fe-32 align-self-center text-white"></i>
                    </div>
                    <p class="text-secondary">My Profile</p>
                  </a>
                </div>
              </div>

            </div>
          </div>
        </div>
      </div>
    </main> <!-- main -->
  </div> <!-- .wrapper -->
  
  <!-- Dashboard-specific scripts -->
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
  <script src="../js/apexcharts.index.js"></script>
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
  </script>
  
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

    // Check for login success session flag
    <?php if (isset($_SESSION['login_success']) && $_SESSION['login_success']): ?>
      displayPopup('Welcome back, <?php echo htmlspecialchars($full_name); ?>! You have successfully logged in.', true);
      <?php unset($_SESSION['login_success']); ?>
    <?php endif; ?>
  </script>

  <?php include('../includes/footer.php'); ?>
</body>

</html>