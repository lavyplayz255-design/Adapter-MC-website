<?php
require_once '../config/config.php';

// Clear admin session variables
unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);
unset($_SESSION['admin_email']);
unset($_SESSION['admin_role']);

// Redirect to admin login
redirect('admin/login.php');
?>
