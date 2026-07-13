<?php
include_once __DIR__ . '/../config/database.php';
include_once __DIR__ . '/../config/helpers.php';

function admin_is_logged_in() {
    return !empty($_SESSION['admin_id']);
}

function require_admin() {
    if (!admin_is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}
?>
