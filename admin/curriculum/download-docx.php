<?php
// Kept so old links work: downloads go through ../resources/file.php, which checks access.
header('Location: ../resources/file.php?id=' . (int) ($_GET['id'] ?? $_POST['id'] ?? 0) . '&download=1');
exit;
