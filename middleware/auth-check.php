<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';

function requireLogin() {
    if (!isLoggedIn()) {
        setFlashMessage('danger', 'Please login to access this page');
        redirect('../auth/login.php');
        exit();
    }
}

function requireGuest() {
    if (isLoggedIn()) {
        redirect('../dashboard/dashboard.php');
        exit();
    }
}
?>