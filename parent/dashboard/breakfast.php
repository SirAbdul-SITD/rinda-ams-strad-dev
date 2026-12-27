<?php
require_once('../settings.php');
require_once __DIR__ . '/../includes/own-child.php';
require_once __DIR__ . '/../../includes/service-plans.php';
$page_title = "Breakfast | " . ($SCH['name'] ?? 'Rinda');

// Subscribe only this parent's own children (the student id comes from the form).
if (isset($_POST['breakfast_id'], $_POST['student_id'], $_POST['amount_fare']) && parent_owns_student($pdo, $user_id, $_POST['student_id'])
  && hash_equals((string) ($_SESSION['csrf_token'] ?? ''), (string) ($_POST['csrf_token'] ?? ''))) {

    // Price and option come from the server's quote (subscribe-breakfast-proccess.php),
    // not from the browser, so the amount can't be edited.
    $quote = sub_quote_get('breakfast', $_POST['student_id']);
    if ($quote) {
      service_subscribe($pdo, 'breakfast', $quote, (int) $_POST['student_id'], (int) $user_id, (string) $curr_session, (int) $term);
    }
}
?>
<!doctype html>
<html lang="en">

<?php include('../includes/head.php'); ?>

<body class="vertical  light  ">
    <div class="wrapper">
        <?php include('../includes/header.php'); ?>
        <?php include('../includes/sidebar.php'); ?>
        <main role="main" class="main-content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12">
                        <div class="row">
                            <!-- Small table -->
                            <div class="col-md-12 my-4">
                                <div class="row align-items-center my-3">
                                    <div class="col">
                                        <h3 class="page-title">School Breakfast</h3>
                                    </div>
                                    <div class="col-auto">
                                        <a href="subscribe-breakfast.php">
                                            <button type="button" class="btn btn-primary"><span class="fe fe-plus fe-16 mr-3"></span>Subscribe</button></a>
                                    </div>
                                </div>
                                <div class="card shadow">
                                    <div class="card-body">
                                        <!-- table -->
                                        <table class="table table-borderless table-hover">
                                            <thead>
                                                <tr>

                                                    <th>#</th>
                                                    <th>Dependant</th>
                                                    <th>Plan</th>
                                                    <th>Fee</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php

                                                // The price shown is the one agreed when subscribing (the school's list shows the same).
                        $breakfasts = service_subscriptions($pdo, 'breakfast', (int) $user_id, (string) $curr_session, (int) $term);



                                                if (count($breakfasts) > 0) {
                                                    // Loop through each breakfast and display it in the table
                                                    foreach ($breakfasts as $index => $breakfast) {
                                                        echo "<tr>";
                                                        echo "<td>" . ($index + 1) . "</td>";
                                                        echo "<td>" . htmlspecialchars((string) $breakfast['full_name'], ENT_QUOTES, 'UTF-8') . "</td>";
                                                        echo "<td>" . htmlspecialchars(trim($breakfast['category'] . ' (' . $breakfast['duration'] . ')', ' ()') . ((string) $breakfast['duration'] !== '' ? ')' : ''), ENT_QUOTES, 'UTF-8') . "</td>";
                                                        $formatted_amount = '₦ ' . number_format((float) $breakfast['fee'], 2);
                                                        echo "<td>" . $formatted_amount . "</td>";
                                                        if ($breakfast['status'] == 'Unpaid') {
                                                            echo "<td class='text-danger'>" . htmlspecialchars((string) $breakfast['status'], ENT_QUOTES, 'UTF-8') . "</td>";
                                                        } elseif ($breakfast['status'] == 'Paid') {
                                                            echo "<td class='text-success'>" . htmlspecialchars((string) $breakfast['status'], ENT_QUOTES, 'UTF-8') . "</td>";
                                                        } else {
                                                            echo "<td class='text-muted'>" . htmlspecialchars((string) $breakfast['status'], ENT_QUOTES, 'UTF-8') . "</td>";
                                                        }


                                                        echo "</tr>";
                                                    }
                                                } else {
                                                    // If no breakfasts are found, display a message
                                                    echo "<tr><td colspan='12' class='text-center'>None Subscribed.</td></tr>";
                                                }
                                                ?>


                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div> <!-- customized table -->
                        </div> <!-- end section -->
                    </div> <!-- .col-12 -->
                </div> <!-- .row -->
            </div> <!-- .container-fluid -->
            <?= parent_notif_modal_html($pdo ?? null, $user_id ?? 0) ?>
            <?php require_once __DIR__ . '/../includes/control-panel.php'; ?>
        </main> <!-- main -->
    </div> <!-- .wrapper -->
    <!-- Page-specific scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function () { $('#dataTable-1').DataTable({
            autoWidth: true,
            "lengthMenu": [
                [16, 32, 64, -1],
                [16, 32, 64, "All"]
            ]
        }); });
    </script>
    
    <?php include('../includes/footer.php'); ?>
</body>

</html>