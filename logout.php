<?php
include 'includes/db.php';
include 'includes/auth.php';

$auth_instance->logout();
header('Location: /scooter-rental/');
?>
