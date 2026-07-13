<?php
include_once __DIR__ . '/../config/database.php';
unset($_SESSION['admin_id'], $_SESSION['admin_name']);
header('Location: login.php');
exit;
?>
