<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';

session_destroy();
setFlashMessage('success', 'You have been logged out successfully');
redirect('login.php');
exit();
?>