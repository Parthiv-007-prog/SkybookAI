<?php
require_once '../includes/config.php';
unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role']);
header('Location: ' . APP_URL . '/admin/index.php');
exit;
