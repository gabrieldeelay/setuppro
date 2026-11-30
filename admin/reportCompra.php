<?php
// Keep existing receipt links working; authorization is enforced by the PDF route.
$id = (int) ($_GET['id'] ?? 0);
header('Location: orders/tools.php?action=pdf&id=' . $id);
exit;
