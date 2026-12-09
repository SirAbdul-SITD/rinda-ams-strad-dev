<?php
// Kept so old links work: downloads go through file.php, which checks access.
header('Location: file.php?id=' . (int) ($_GET['id'] ?? $_POST['id'] ?? 0) . '&download=1');
exit;
