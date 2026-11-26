<?php
require_once __DIR__ . '/includes/auth.php';
unset($_SESSION['user']);
header('Location: admin-login.php');
exit;
