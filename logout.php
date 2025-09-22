<?php
session_start();
session_unset();
session_destroy();
header('Location: coffee_home.php');
exit;

?>
