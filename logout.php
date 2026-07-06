<?php
require_once 'config.php';
require_once 'includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
session_destroy();
header('Location: ' . SITE_URL . '/login');
exit;
