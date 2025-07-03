<?php
require('../settings.php');
$class = isset($_GET['class']) ? $_GET['class'] : null;
?>
<!doctype html>
<html lang="en">

    <?php include 'header.php'; ?>
    <?php include 'sidebar.php'; ?>
    <main role="main" class="main-content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-12">
            <div class="row align-items-center my-3">
              <div class="col">
                <h2 class="page-title">Curriculum</h2>
              </div>
            </div>
            <?php if (!$class): ?>
              <div class="card select-class-form">
                <div class="card-body">
                  <h5 class="card-title mb-3">Select a Class to View Curriculum</h5>
                  <form method="get" action="">
                    <div class="form-group">
                      <label for="classSelect">Class</label>
                      <select class="form-control" id="classSelect" name="class" required>
                        <option value="">-- Select Class --</option>
                        <?php foreach ($classList as $c): ?>
                          <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <button type="submit" class="btn btn-primary">View Curriculum</button>
                  </form>
                </div>
              </div>
            <?php else: ?>
              <div class="row">
                <!-- Striped rows -->
                <div class="col-md-12 my-4">
                  <h2 class="h4 mb-1">Curriculum</h2>
                  <p class="mb-4"></p>
                  <div class="card shadow">
                    <div class="card-body">
                      <h5 class="card-title">
                        <?= $class ?>
                      </h5>
                      <p class="card-text">Choose a subject to view its curriculum</p>
                      <div class="toolbar row mb-3">
                        <div class="col">
                          <form class="form-inline">
                            <div class="form-row">
                              <div class="form-group col-auto ml-3">
                                <label class="my-1 mr-2 sr-only" for="subjectSelect">Status</label>
                                <?php
                                // Fetch subjects for the selected class
                                if ($class) {
                                  $query = "SELECT DISTINCT subject FROM curriculums WHERE class = ?";
                                  $statement = $pdo->prepare($query);
                                  $statement->execute([$class]);
                                echo '<select class="custom-select my-1 mr-sm-2" id="subjectSelect">';
                                echo '<option selected>Choose Subject...</option>';
                                while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                                    echo '<option value="' . htmlspecialchars($row['subject']) . '">' . htmlspecialchars($row['subject']) . '</option>';
                                }
                                echo '</select>';
                                } else {
                                  echo '<select class="custom-select my-1 mr-sm-2" id="subjectSelect" disabled><option>Select a class first</option></select>';
                                }
                                ?>
                              </div>


                            </div>
                          </form>
                        </div>
                        <div class="col ml-auto">
                          <div class="dropdown float-right">
                            <div class="form-group col-auto">
                              <label for="search" class="sr-only">Search</label>
                              <input type="text" class="form-control" id="search" value="" placeholder="Search Topics" oninput="filterTopics()">
                            </div>
                          </div>
                        </div>
                      </div>
                      <table class="table table-bordered id">
                        <thead>
                          <tr role="row">
                            <th>ID</th>
                            <th>Topic</th>
                            <th>Lesson Plan</th>
                            <th>Lesson Content</th>
                          </tr>
                        </thead>
                        <tbody id="tableBody">
                          <!-- The table body will be populated dynamically using JavaScript -->
                        </tbody>
                      </table>
                      <nav aria-label="Table Paging" class="mb-0 text-muted">
                        <ul class="pagination justify-content-end mb-0">
                          <li class="page-item"><a class="page-link" href="#">Previous</a></li>
                          <li class="page-item"><a class="page-link" href="#">1</a></li>
                          <li class="page-item"><a class="page-link" href="#">2</a></li>
                          <li class="page-item"><a class="page-link" href="#">3</a></li>
                          <li class="page-item"><a class="page-link" href="#">Next</a></li>
                        </ul>
                      </nav>
                    </div>
                  </div>
                </div>
              </div> <!-- end section --> <!-- end section -->
            <?php endif; ?>
          </div> <!-- .col-12 -->
        </div> <!-- .row -->
      </div> <!-- .container-fluid -->
     <?php include 'footer.php'; ?>

  <?php if ($class == 'Primary 1') { ?>
    <script>
      // Function to populate the table based on the selected subject
      function populateTable(selectedSubject) {
        var tableBody = document.getElementById("tableBody");
        tableBody.innerHTML = '';

        if (selectedSubject in primaryOne) {
          for (var theme in primaryOne[selectedSubject]) {
            var subjectName = selectedSubject; //
            var subjectName = selectedSubject; //
            // Add row for theme
            var themeRow = document.createElement("tr");
            themeRow.setAttribute("role", "group");
            themeRow.setAttribute("class", "bg-light");
            themeRow.innerHTML = '<td colspan="10"><strong>Theme: ' + primaryOne[selectedSubject][theme]["Topic"] + '</strong></td>';
            tableBody.appendChild(themeRow);

            // Add rows for content
            for (var i = 0; i < primaryOne[selectedSubject][theme]["Content"].length; i++) {
              var contentRow = document.createElement("tr");
              contentRow.innerHTML =
                '<td>' + (i + 1) + '</td>' +
                '<td>' + primaryOne[selectedSubject][theme]["Content"][i] + '</td>' +
                '<td><a href="view-content.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Primary 1') + '">View Content</a></td>' +
                '<td><a href="view-plan.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Primary 1') + '">View Plan</a></td>';
              tableBody.appendChild(contentRow);
            }
          }
        }
      }


      // Function to filter topics based on the search input
      function filterTopics() {
        var searchInput = document.getElementById("search").value.toLowerCase();
        var tableBody = document.getElementById("tableBody");
        var rows = tableBody.getElementsByTagName("tr");

        for (var i = 0; i < rows.length; i++) {
          var topicCell = rows[i].getElementsByTagName("td")[1];
          if (topicCell) {
            var topicText = topicCell.textContent || topicCell.innerText;
            if (topicText.toLowerCase().indexOf(searchInput) > -1) {
              rows[i].style.display = "";
            } else {
              rows[i].style.display = "none";
            }
          }
        }
      }

      // Add event listener for subject selection
      document.getElementById("subjectSelect").addEventListener("change", function() {
        var selectedSubject = this.value;
        populateTable(selectedSubject);
      });

      // Initial population of the table
      populateTable("Arabic"); // Default subject (you can change this as needed)
    </script>

  <?php } elseif ($class == 'Primary 2') { ?>

    <script>
      // Function to populate the table based on the selected subject
      function populateTable(selectedSubject) {
        var tableBody = document.getElementById("tableBody");
        tableBody.innerHTML = ''; // Clear existing content

        if (selectedSubject in primaryTwo) {
          for (var theme in primaryTwo[selectedSubject]) {
            var subjectName = selectedSubject; //
            // Add row for theme
            var themeRow = document.createElement("tr");
            themeRow.setAttribute("role", "group");
            themeRow.setAttribute("class", "bg-light");
            themeRow.innerHTML = '<td colspan="10"><strong>Theme: ' + primaryTwo[selectedSubject][theme]["Topic"] + '</strong></td>';
            tableBody.appendChild(themeRow);

            // Add rows for content
            for (var i = 0; i < primaryTwo[selectedSubject][theme]["Content"].length; i++) {
              var contentRow = document.createElement("tr");
              contentRow.innerHTML =
                '<td>' + (i + 1) + '</td>' +
                '<td>' + primaryTwo[selectedSubject][theme]["Content"][i] + '</td>' +
                '<td><a href="view-content.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Primary 2') + '">View Content</a></td>' +
                '<td><a href="view-plan.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Primary 2') + '">View Plan</a></td>';
              tableBody.appendChild(contentRow);
            }
          }
        }
      }


      // Function to filter topics based on the search input
      function filterTopics() {
        var searchInput = document.getElementById("search").value.toLowerCase();
        var tableBody = document.getElementById("tableBody");
        var rows = tableBody.getElementsByTagName("tr");

        for (var i = 0; i < rows.length; i++) {
          var topicCell = rows[i].getElementsByTagName("td")[1];
          if (topicCell) {
            var topicText = topicCell.textContent || topicCell.innerText;
            if (topicText.toLowerCase().indexOf(searchInput) > -1) {
              rows[i].style.display = "";
            } else {
              rows[i].style.display = "none";
            }
          }
        }
      }

      // Add event listener for subject selection
      document.getElementById("subjectSelect").addEventListener("change", function() {
        var selectedSubject = this.value;
        populateTable(selectedSubject);
      });

      // Initial population of the table
      populateTable("Arabic"); // Default subject (you can change this as needed)
    </script>

  <?php } elseif ($class == 'Primary 3') { ?>

    <script>
      // Function to populate the table based on the selected subject
      function populateTable(selectedSubject) {
        var tableBody = document.getElementById("tableBody");
        tableBody.innerHTML = ''; // Clear existing content

        if (selectedSubject in primaryThree) {
          for (var theme in primaryThree[selectedSubject]) {
            var subjectName = selectedSubject; //
            // Add row for theme
            var themeRow = document.createElement("tr");
            themeRow.setAttribute("role", "group");
            themeRow.setAttribute("class", "bg-light");
            themeRow.innerHTML = '<td colspan="10"><strong>Theme: ' + primaryThree[selectedSubject][theme]["Topic"] + '</strong></td>';
            tableBody.appendChild(themeRow);

            // Add rows for content
            for (var i = 0; i < primaryThree[selectedSubject][theme]["Content"].length; i++) {
              var contentRow = document.createElement("tr");
              contentRow.innerHTML =
                '<td>' + (i + 1) + '</td>' +
                '<td>' + primaryThree[selectedSubject][theme]["Content"][i] + '</td>' +
                '<td><a href="view-content.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Primary 3') + '">View Content</a></td>' +
                '<td><a href="view-plan.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Primary 3') + '">View Plan</a></td>';
              tableBody.appendChild(contentRow);
            }
          }
        }
      }


      // Function to filter topics based on the search input
      function filterTopics() {
        var searchInput = document.getElementById("search").value.toLowerCase();
        var tableBody = document.getElementById("tableBody");
        var rows = tableBody.getElementsByTagName("tr");

        for (var i = 0; i < rows.length; i++) {
          var topicCell = rows[i].getElementsByTagName("td")[1];
          if (topicCell) {
            var topicText = topicCell.textContent || topicCell.innerText;
            if (topicText.toLowerCase().indexOf(searchInput) > -1) {
              rows[i].style.display = "";
            } else {
              rows[i].style.display = "none";
            }
          }
        }
      }

      // Add event listener for subject selection
      document.getElementById("subjectSelect").addEventListener("change", function() {
        var selectedSubject = this.value;
        populateTable(selectedSubject);
      });

      // Initial population of the table
      populateTable("Arabic"); // Default subject (you can change this as needed)
    </script>

  <?php } elseif ($class == 'Primary 4') { ?>

    <script>
      // Function to populate the table based on the selected subject
      function populateTable(selectedSubject) {
        var tableBody = document.getElementById("tableBody");
        tableBody.innerHTML = ''; // Clear existing content

        if (selectedSubject in primaryFour) {
          for (var theme in primaryFour[selectedSubject]) {
            var subjectName = selectedSubject; //
            // Add row for theme
            var themeRow = document.createElement("tr");
            themeRow.setAttribute("role", "group");
            themeRow.setAttribute("class", "bg-light");
            themeRow.innerHTML = '<td colspan="10"><strong>Theme: ' + primaryFour[selectedSubject][theme]["Topic"] + '</strong></td>';
            tableBody.appendChild(themeRow);

            // Add rows for content
            for (var i = 0; i < primaryFour[selectedSubject][theme]["Content"].length; i++) {
              var contentRow = document.createElement("tr");
              contentRow.innerHTML =
                '<td>' + (i + 1) + '</td>' +
                '<td>' + primaryFour[selectedSubject][theme]["Content"][i] + '</td>' +
                '<td><a href="view-content.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Primary 4') + '">View Content</a></td>' +
                '<td><a href="view-plan.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Primary 4') + '">View Plan</a></td>';
              tableBody.appendChild(contentRow);
            }
          }
        }
      }


      // Function to filter topics based on the search input
      function filterTopics() {
        var searchInput = document.getElementById("search").value.toLowerCase();
        var tableBody = document.getElementById("tableBody");
        var rows = tableBody.getElementsByTagName("tr");

        for (var i = 0; i < rows.length; i++) {
          var topicCell = rows[i].getElementsByTagName("td")[1];
          if (topicCell) {
            var topicText = topicCell.textContent || topicCell.innerText;
            if (topicText.toLowerCase().indexOf(searchInput) > -1) {
              rows[i].style.display = "";
            } else {
              rows[i].style.display = "none";
            }
          }
        }
      }

      // Add event listener for subject selection
      document.getElementById("subjectSelect").addEventListener("change", function() {
        var selectedSubject = this.value;
        populateTable(selectedSubject);
      });

      // Initial population of the table
      populateTable("Arabic"); // Default subject (you can change this as needed)
    </script>

  <?php } elseif ($class == 'Primary 5') { ?>

    <script>
      // Function to populate the table based on the selected subject
      function populateTable(selectedSubject) {
        var tableBody = document.getElementById("tableBody");
        tableBody.innerHTML = ''; // Clear existing content

        if (selectedSubject in primaryFive) {
          for (var theme in primaryFive[selectedSubject]) {
            var subjectName = selectedSubject; //
            // Add row for theme
            var themeRow = document.createElement("tr");
            themeRow.setAttribute("role", "group");
            themeRow.setAttribute("class", "bg-light");
            themeRow.innerHTML = '<td colspan="10"><strong>Theme: ' + primaryFive[selectedSubject][theme]["Topic"] + '</strong></td>';
            tableBody.appendChild(themeRow);

            // Add rows for content
            for (var i = 0; i < primaryFive[selectedSubject][theme]["Content"].length; i++) {
              var contentRow = document.createElement("tr");
              contentRow.innerHTML =
                '<td>' + (i + 1) + '</td>' +
                '<td>' + primaryFive[selectedSubject][theme]["Content"][i] + '</td>' +
                '<td><a href="view-content.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Primary 5') + '">View Content</a></td>' +
                '<td><a href="view-plan.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Primary 5') + '">View Plan</a></td>';
              tableBody.appendChild(contentRow);
            }
          }
        }
      }


      // Function to filter topics based on the search input
      function filterTopics() {
        var searchInput = document.getElementById("search").value.toLowerCase();
        var tableBody = document.getElementById("tableBody");
        var rows = tableBody.getElementsByTagName("tr");

        for (var i = 0; i < rows.length; i++) {
          var topicCell = rows[i].getElementsByTagName("td")[1];
          if (topicCell) {
            var topicText = topicCell.textContent || topicCell.innerText;
            if (topicText.toLowerCase().indexOf(searchInput) > -1) {
              rows[i].style.display = "";
            } else {
              rows[i].style.display = "none";
            }
          }
        }
      }

      // Add event listener for subject selection
      document.getElementById("subjectSelect").addEventListener("change", function() {
        var selectedSubject = this.value;
        populateTable(selectedSubject);
      });

      // Initial population of the table
      populateTable("Arabic"); // Default subject (you can change this as needed)
    </script>

  <?php } elseif ($class == 'Primary 6') { ?>

    <script>
      // Function to populate the table based on the selected subject
      function populateTable(selectedSubject) {
        var tableBody = document.getElementById("tableBody");
        tableBody.innerHTML = ''; // Clear existing content

        if (selectedSubject in primarySix) {
          for (var theme in primarySix[selectedSubject]) {
            var subjectName = selectedSubject; //
            // Add row for theme
            var themeRow = document.createElement("tr");
            themeRow.setAttribute("role", "group");
            themeRow.setAttribute("class", "bg-light");
            themeRow.innerHTML = '<td colspan="10"><strong>Theme: ' + primarySix[selectedSubject][theme]["Topic"] + '</strong></td>';
            tableBody.appendChild(themeRow);

            // Add rows for content
            for (var i = 0; i < primarySix[selectedSubject][theme]["Content"].length; i++) {
              var contentRow = document.createElement("tr");
              contentRow.innerHTML =
                '<td>' + (i + 1) + '</td>' +
                '<td>' + primarySix[selectedSubject][theme]["Content"][i] + '</td>' +
                '<td><a href="view-content.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Primary 6') + '">View Content</a></td>' +
                '<td><a href="view-plan.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Primary 6') + '">View Plan</a></td>';
              tableBody.appendChild(contentRow);
            }
          }
        }
      }


      // Function to filter topics based on the search input
      function filterTopics() {
        var searchInput = document.getElementById("search").value.toLowerCase();
        var tableBody = document.getElementById("tableBody");
        var rows = tableBody.getElementsByTagName("tr");

        for (var i = 0; i < rows.length; i++) {
          var topicCell = rows[i].getElementsByTagName("td")[1];
          if (topicCell) {
            var topicText = topicCell.textContent || topicCell.innerText;
            if (topicText.toLowerCase().indexOf(searchInput) > -1) {
              rows[i].style.display = "";
            } else {
              rows[i].style.display = "none";
            }
          }
        }
      }

      // Add event listener for subject selection
      document.getElementById("subjectSelect").addEventListener("change", function() {
        var selectedSubject = this.value;
        populateTable(selectedSubject);
      });

      // Initial population of the table
      populateTable("Arabic"); // Default subject (you can change this as needed)
    </script>

  <?php } elseif ($class == 'Jss 1') { ?>

    <script>
      // Function to populate the table based on the selected subject
      function populateTable(selectedSubject) {
        var tableBody = document.getElementById("tableBody");
        tableBody.innerHTML = ''; // Clear existing content

        if (selectedSubject in jss1) {
          for (var theme in jss1[selectedSubject]) {
            var subjectName = selectedSubject; //
            // Add row for theme
            var themeRow = document.createElement("tr");
            themeRow.setAttribute("role", "group");
            themeRow.setAttribute("class", "bg-light");
            themeRow.innerHTML = '<td colspan="10"><strong>Theme: ' + jss1[selectedSubject][theme]["Topic"] + '</strong></td>';
            tableBody.appendChild(themeRow);

            // Add rows for content
            for (var i = 0; i < jss1[selectedSubject][theme]["Content"].length; i++) {
              var contentRow = document.createElement("tr");
              contentRow.innerHTML =
                '<td>' + (i + 1) + '</td>' +
                '<td>' + jss1[selectedSubject][theme]["Content"][i] + '</td>' +
                '<td><a href="view-content.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Jss 1') + '">View Content</a></td>' +
                '<td><a href="view-plan.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Jss 1') + '">View Plan</a></td>';
              tableBody.appendChild(contentRow);
            }
          }
        }
      }


      // Function to filter topics based on the search input
      function filterTopics() {
        var searchInput = document.getElementById("search").value.toLowerCase();
        var tableBody = document.getElementById("tableBody");
        var rows = tableBody.getElementsByTagName("tr");

        for (var i = 0; i < rows.length; i++) {
          var topicCell = rows[i].getElementsByTagName("td")[1];
          if (topicCell) {
            var topicText = topicCell.textContent || topicCell.innerText;
            if (topicText.toLowerCase().indexOf(searchInput) > -1) {
              rows[i].style.display = "";
            } else {
              rows[i].style.display = "none";
            }
          }
        }
      }

      // Add event listener for subject selection
      document.getElementById("subjectSelect").addEventListener("change", function() {
        var selectedSubject = this.value;
        populateTable(selectedSubject);
      });

      // Initial population of the table
      populateTable("Arabic"); // Default subject (you can change this as needed)
    </script>

  <?php } elseif ($class == 'Jss 2') { ?>

    <script>
      // Function to populate the table based on the selected subject
      function populateTable(selectedSubject) {
        var tableBody = document.getElementById("tableBody");
        tableBody.innerHTML = ''; // Clear existing content

        if (selectedSubject in jss2) {
          for (var theme in jss2[selectedSubject]) {
            var subjectName = selectedSubject; //
            // Add row for theme
            var themeRow = document.createElement("tr");
            themeRow.setAttribute("role", "group");
            themeRow.setAttribute("class", "bg-light");
            themeRow.innerHTML = '<td colspan="10"><strong>Theme: ' + jss2[selectedSubject][theme]["Topic"] + '</strong></td>';
            tableBody.appendChild(themeRow);

            // Add rows for content
            for (var i = 0; i < jss2[selectedSubject][theme]["Content"].length; i++) {
              var contentRow = document.createElement("tr");
              contentRow.innerHTML =
                '<td>' + (i + 1) + '</td>' +
                '<td>' + jss2[selectedSubject][theme]["Content"][i] + '</td>' +
                '<td><a href="view-content.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Jss 2') + '">View Content</a></td>' +
                '<td><a href="view-plan.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Jss 2') + '">View Plan</a></td>';
              tableBody.appendChild(contentRow);
            }
          }
        }
      }


      // Function to filter topics based on the search input
      function filterTopics() {
        var searchInput = document.getElementById("search").value.toLowerCase();
        var tableBody = document.getElementById("tableBody");
        var rows = tableBody.getElementsByTagName("tr");

        for (var i = 0; i < rows.length; i++) {
          var topicCell = rows[i].getElementsByTagName("td")[1];
          if (topicCell) {
            var topicText = topicCell.textContent || topicCell.innerText;
            if (topicText.toLowerCase().indexOf(searchInput) > -1) {
              rows[i].style.display = "";
            } else {
              rows[i].style.display = "none";
            }
          }
        }
      }

      // Add event listener for subject selection
      document.getElementById("subjectSelect").addEventListener("change", function() {
        var selectedSubject = this.value;
        populateTable(selectedSubject);
      });

      // Initial population of the table
      populateTable("Arabic"); // Default subject (you can change this as needed)
    </script>

  <?php } elseif ($class == 'Jss 3') { ?>

    <script>
      // Function to populate the table based on the selected subject
      function populateTable(selectedSubject) {
        var tableBody = document.getElementById("tableBody");
        tableBody.innerHTML = ''; // Clear existing content

        if (selectedSubject in jss3) {
          for (var theme in jss3[selectedSubject]) {
            var subjectName = selectedSubject; //
            // Add row for theme
            var themeRow = document.createElement("tr");
            themeRow.setAttribute("role", "group");
            themeRow.setAttribute("class", "bg-light");
            themeRow.innerHTML = '<td colspan="10"><strong>Theme: ' + jss3[selectedSubject][theme]["Topic"] + '</strong></td>';
            tableBody.appendChild(themeRow);

            // Add rows for content
            for (var i = 0; i < jss3[selectedSubject][theme]["Content"].length; i++) {
              var contentRow = document.createElement("tr");
              contentRow.innerHTML =
                '<td>' + (i + 1) + '</td>' +
                '<td>' + jss3[selectedSubject][theme]["Content"][i] + '</td>' +
                '<td><a href="view-content.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Jss 3') + '">View Content</a></td>' +
                '<td><a href="view-plan.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('Jss 3') + '">View Plan</a></td>';
              tableBody.appendChild(contentRow);
            }
          }
        }
      }


      // Function to filter topics based on the search input
      function filterTopics() {
        var searchInput = document.getElementById("search").value.toLowerCase();
        var tableBody = document.getElementById("tableBody");
        var rows = tableBody.getElementsByTagName("tr");

        for (var i = 0; i < rows.length; i++) {
          var topicCell = rows[i].getElementsByTagName("td")[1];
          if (topicCell) {
            var topicText = topicCell.textContent || topicCell.innerText;
            if (topicText.toLowerCase().indexOf(searchInput) > -1) {
              rows[i].style.display = "";
            } else {
              rows[i].style.display = "none";
            }
          }
        }
      }

      // Add event listener for subject selection
      document.getElementById("subjectSelect").addEventListener("change", function() {
        var selectedSubject = this.value;
        populateTable(selectedSubject);
      });

      // Initial population of the table
      populateTable("Arabic"); // Default subject (you can change this as needed)
    </script>

  <?php } elseif ($class == 'SSS 1') { ?>

    <script>
      // Function to populate the table based on the selected subject
      function populateTable(selectedSubject) {
        var tableBody = document.getElementById("tableBody");
        tableBody.innerHTML = ''; // Clear existing content

        if (selectedSubject in sss1) {
          for (var theme in sss1[selectedSubject]) {
            var subjectName = selectedSubject; //
            // Add row for theme
            var themeRow = document.createElement("tr");
            themeRow.setAttribute("role", "group");
            themeRow.setAttribute("class", "bg-light");
            themeRow.innerHTML = '<td colspan="10"><strong>Theme: ' + sss1[selectedSubject][theme]["Topic"] + '</strong></td>';
            tableBody.appendChild(themeRow);

            // Add rows for content
            for (var i = 0; i < sss1[selectedSubject][theme]["Content"].length; i++) {
              var contentRow = document.createElement("tr");
              contentRow.innerHTML =
                '<td>' + (i + 1) + '</td>' +
                '<td>' + sss1[selectedSubject][theme]["Content"][i] + '</td>' +
                '<td><a href="view-content.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('SSS 1') + '">View Content</a></td>' +
                '<td><a href="view-plan.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('SSS 1') + '">View Plan</a></td>';
              tableBody.appendChild(contentRow);
            }
          }
        }
      }


      // Function to filter topics based on the search input
      function filterTopics() {
        var searchInput = document.getElementById("search").value.toLowerCase();
        var tableBody = document.getElementById("tableBody");
        var rows = tableBody.getElementsByTagName("tr");

        for (var i = 0; i < rows.length; i++) {
          var topicCell = rows[i].getElementsByTagName("td")[1];
          if (topicCell) {
            var topicText = topicCell.textContent || topicCell.innerText;
            if (topicText.toLowerCase().indexOf(searchInput) > -1) {
              rows[i].style.display = "";
            } else {
              rows[i].style.display = "none";
            }
          }
        }
      }

      // Add event listener for subject selection
      document.getElementById("subjectSelect").addEventListener("change", function() {
        var selectedSubject = this.value;
        populateTable(selectedSubject);
      });

      // Initial population of the table
      populateTable("Arabic"); // Default subject (you can change this as needed)
    </script>

  <?php } elseif ($class == 'SSS 2') { ?>

    <script>
      // Function to populate the table based on the selected subject
      function populateTable(selectedSubject) {
        var tableBody = document.getElementById("tableBody");
        tableBody.innerHTML = ''; // Clear existing content

        if (selectedSubject in sss2) {
          for (var theme in sss2[selectedSubject]) {
            var subjectName = selectedSubject; //
            // Add row for theme
            var themeRow = document.createElement("tr");
            themeRow.setAttribute("role", "group");
            themeRow.setAttribute("class", "bg-light");
            themeRow.innerHTML = '<td colspan="10"><strong>Theme: ' + sss2[selectedSubject][theme]["Topic"] + '</strong></td>';
            tableBody.appendChild(themeRow);

            // Add rows for content
            for (var i = 0; i < sss2[selectedSubject][theme]["Content"].length; i++) {
              var contentRow = document.createElement("tr");
              contentRow.innerHTML =
                '<td>' + (i + 1) + '</td>' +
                '<td>' + sss2[selectedSubject][theme]["Content"][i] + '</td>' +
                '<td><a href="view-content.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('SSS 2') + '">View Content</a></td>' +
                '<td><a href="view-plan.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('SSS 2') + '">View Plan</a></td>';
              tableBody.appendChild(contentRow);
            }
          }
        }
      }


      // Function to filter topics based on the search input
      function filterTopics() {
        var searchInput = document.getElementById("search").value.toLowerCase();
        var tableBody = document.getElementById("tableBody");
        var rows = tableBody.getElementsByTagName("tr");

        for (var i = 0; i < rows.length; i++) {
          var topicCell = rows[i].getElementsByTagName("td")[1];
          if (topicCell) {
            var topicText = topicCell.textContent || topicCell.innerText;
            if (topicText.toLowerCase().indexOf(searchInput) > -1) {
              rows[i].style.display = "";
            } else {
              rows[i].style.display = "none";
            }
          }
        }
      }

      // Add event listener for subject selection
      document.getElementById("subjectSelect").addEventListener("change", function() {
        var selectedSubject = this.value;
        populateTable(selectedSubject);
      });

      // Initial population of the table
      populateTable("Arabic"); // Default subject (you can change this as needed)
    </script>

  <?php } elseif ($class == 'SSS 3') { ?>

    <script>
      // Function to populate the table based on the selected subject
      function populateTable(selectedSubject) {
        var tableBody = document.getElementById("tableBody");
        tableBody.innerHTML = ''; // Clear existing content

        if (selectedSubject in sss3) {
          for (var theme in sss3[selectedSubject]) {
            var subjectName = selectedSubject; //
            // Add row for theme
            var themeRow = document.createElement("tr");
            themeRow.setAttribute("role", "group");
            themeRow.setAttribute("class", "bg-light");
            themeRow.innerHTML = '<td colspan="10"><strong>Theme: ' + sss3[selectedSubject][theme]["Topic"] + '</strong></td>';
            tableBody.appendChild(themeRow);

            // Add rows for content
            for (var i = 0; i < sss3[selectedSubject][theme]["Content"].length; i++) {
              var contentRow = document.createElement("tr");
              contentRow.innerHTML =
                '<td>' + (i + 1) + '</td>' +
                '<td>' + sss3[selectedSubject][theme]["Content"][i] + '</td>' +
                '<td><a href="view-content.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('SSS 3') + '">View Content</a></td>' +
                '<td><a href="view-plan.php?subtopic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Content"][i]) + '&topic=' + encodeURIComponent(primaryOne[selectedSubject][theme]["Topic"]) + '&subject=' + encodeURIComponent(subjectName) + '&class=' + encodeURIComponent('SSS 3') + '">View Plan</a></td>';
              tableBody.appendChild(contentRow);
            }
          }
        }
      }


      // Function to filter topics based on the search input
      function filterTopics() {
        var searchInput = document.getElementById("search").value.toLowerCase();
        var tableBody = document.getElementById("tableBody");
        var rows = tableBody.getElementsByTagName("tr");

        for (var i = 0; i < rows.length; i++) {
          var topicCell = rows[i].getElementsByTagName("td")[1];
          if (topicCell) {
            var topicText = topicCell.textContent || topicCell.innerText;
            if (topicText.toLowerCase().indexOf(searchInput) > -1) {
              rows[i].style.display = "";
            } else {
              rows[i].style.display = "none";
            }
          }
        }
      }

      // Add event listener for subject selection
      document.getElementById("subjectSelect").addEventListener("change", function() {
        var selectedSubject = this.value;
        populateTable(selectedSubject);
      });

      // Initial population of the table
      populateTable("Arabic"); // Default subject (you can change this as needed)
    </script>

  <?php } ?>
  <script src="../js/jquery.min.js"></script>
  <script src="../js/popper.min.js"></script>
  <script src="../js/moment.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/simplebar.min.js"></script>
  <script src='../js/daterangepicker.js'></script>
  <script src='../js/jquery.stickOnScroll.js'></script>
  <script src="../js/tinycolor-min.js"></script>
  <script src="../js/config.js"></script>
  <script src='../js/jquery.dataTables.min.js'></script>
  <script src='../js/dataTables.bootstrap4.min.js'></script>
  <script src="../js/apps.js"></script>
  <script src="../lms/curriculum.js"></script>
  <script>
    // Remove or disable all delete actions in curriculum.js for staff
  </script>
</body>

</html>