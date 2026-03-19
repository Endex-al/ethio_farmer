<?php
session_start();
session_unset(); // All session variables are cleared
session_destroy(); // The session itself is destroyed
header("Location: index.php");
exit();
?>