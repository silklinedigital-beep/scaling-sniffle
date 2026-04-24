<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
unset($_SESSION['admin_logged_in'], $_SESSION['admin_username']);
header('Location: ' . SITE_URL . '/admin/index.php'); exit;
