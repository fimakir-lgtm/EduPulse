<?php
require_once 'config.php';
require_once 'includes/auth_functions.php';

logout();
header('Location: index.php');
exit();
?>