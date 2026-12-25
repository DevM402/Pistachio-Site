<?php
/**
 * admin/logout.php — خروج مدیر
 */
require_once __DIR__ . '/../includes/bootstrap.php';
admin_session_start();
$_SESSION['admin_ns']['user'] = null;
session_regenerate_secure();
$_SESSION['admin_flash'] = ['ok', 'با موفقیت از پنل مدیریت خارج شدید.'];
header('Location: login.php');
exit;
